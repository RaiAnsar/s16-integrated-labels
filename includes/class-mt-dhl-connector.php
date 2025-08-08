<?php
/**
 * DHL Plugin Connector for MediaTronixs Integrated Labels
 *
 * @package MT_Integrated_Labels
 * @since 1.0.0
 */

// Exit if accessed directly.
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * MT_DHL_Connector class.
 */
class MT_DHL_Connector {

    /**
     * Single instance of the class.
     *
     * @var MT_DHL_Connector
     */
    private static $instance = null;

    /**
     * Constructor.
     */
    private function __construct() {
        $this->init_hooks();
    }

    /**
     * Get class instance.
     *
     * @return MT_DHL_Connector
     */
    public static function get_instance() {
        if ( null === self::$instance ) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    /**
     * Initialize WordPress hooks.
     */
    private function init_hooks() {
        // Hook into order meta updates to detect DHL label creation
        add_action( 'added_order_item_meta', array( $this, 'detect_dhl_label_via_meta' ), 10, 4 );
        add_action( 'updated_order_item_meta', array( $this, 'detect_dhl_label_via_meta' ), 10, 4 );
        
        // Hook into post meta updates for order-level tracking
        add_action( 'added_post_meta', array( $this, 'detect_dhl_label_via_post_meta' ), 10, 4 );
        add_action( 'updated_post_meta', array( $this, 'detect_dhl_label_via_post_meta' ), 10, 4 );
        
        // Alternative HPOS-compatible hooks
        add_action( 'woocommerce_order_after_set_meta', array( $this, 'detect_dhl_label_hpos' ), 10, 4 );
        
        // Add meta box to order edit page (with HPOS support)
        add_action( 'add_meta_boxes', array( $this, 'add_dhl_meta_box' ) );
        add_action( 'add_meta_boxes_woocommerce_page_wc-orders', array( $this, 'add_dhl_meta_box_hpos' ) );
        
        // Monitor order status changes
        add_action( 'woocommerce_order_status_changed', array( $this, 'check_for_dhl_label_on_status_change' ), 10, 3 );
    }

    /**
     * Detect DHL label creation via order item meta.
     *
     * @param int    $meta_id    Meta ID.
     * @param int    $item_id    Order item ID.
     * @param string $meta_key   Meta key.
     * @param mixed  $meta_value Meta value.
     */
    public function detect_dhl_label_via_meta( $meta_id, $item_id, $meta_key, $meta_value ) {
        // Check for DHL-related meta keys
        $dhl_meta_keys = array(
            '_pr_dhl_tracking_number',
            '_pr_shipment_dhl_label_tracking',
            '_dhl_tracking_number',
            '_tracking_number'
        );
        
        if ( in_array( $meta_key, $dhl_meta_keys, true ) && ! empty( $meta_value ) ) {
            $order_id = $this->get_order_id_from_item( $item_id );
            if ( $order_id ) {
                $this->handle_dhl_label_created( $order_id );
            }
        }
    }
    
    /**
     * Detect DHL label creation via post meta.
     *
     * @param int    $meta_id    Meta ID.
     * @param int    $object_id  Post ID.
     * @param string $meta_key   Meta key.
     * @param mixed  $meta_value Meta value.
     */
    public function detect_dhl_label_via_post_meta( $meta_id, $object_id, $meta_key, $meta_value ) {
        // Check if this is an order
        if ( 'shop_order' !== get_post_type( $object_id ) ) {
            return;
        }
        
        // Check for DHL-related meta keys
        $dhl_meta_keys = array(
            '_pr_dhl_tracking_number',
            '_pr_shipment_dhl_label_tracking',
            '_pr_dhl_label_url',
            '_pr_dhl_handover_note',
            '_dhl_label_created',
            '_dhl_intraship_tracking_number'
        );
        
        if ( in_array( $meta_key, $dhl_meta_keys, true ) && ! empty( $meta_value ) ) {
            $this->handle_dhl_label_created( $object_id );
        }
    }
    
    /**
     * Detect DHL label creation for HPOS.
     *
     * @param WC_Order $order       Order object.
     * @param string   $meta_key    Meta key.
     * @param mixed    $meta_value  Meta value.
     * @param bool     $is_internal Whether the meta key is internal.
     */
    public function detect_dhl_label_hpos( $order, $meta_key, $meta_value, $is_internal ) {
        if ( $is_internal ) {
            return;
        }
        
        // Check for DHL-related meta keys
        $dhl_meta_keys = array(
            '_pr_dhl_tracking_number',
            '_pr_shipment_dhl_label_tracking',
            '_pr_dhl_label_url',
            '_pr_dhl_handover_note',
            '_dhl_label_created',
            '_dhl_intraship_tracking_number'
        );
        
        if ( in_array( $meta_key, $dhl_meta_keys, true ) && ! empty( $meta_value ) ) {
            $this->handle_dhl_label_created( $order->get_id() );
        }
    }
    
    /**
     * Check for DHL label when order status changes.
     *
     * @param int    $order_id   Order ID.
     * @param string $old_status Old status.
     * @param string $new_status New status.
     */
    public function check_for_dhl_label_on_status_change( $order_id, $old_status, $new_status ) {
        // Check when order moves to processing or completed
        if ( in_array( $new_status, array( 'processing', 'completed' ), true ) ) {
            // Check if DHL data exists
            $order = wc_get_order( $order_id );
            if ( $order ) {
                $tracking = $this->get_tracking_number( $order );
                if ( $tracking && ! $this->has_dhl_data( $order_id ) ) {
                    $this->handle_dhl_label_created( $order_id );
                }
            }
        }
    }
    
    /**
     * Get order ID from order item.
     *
     * @param int $item_id Order item ID.
     * @return int|false Order ID or false if not found.
     */
    private function get_order_id_from_item( $item_id ) {
        global $wpdb;
        
        $order_id = $wpdb->get_var( $wpdb->prepare(
            "SELECT order_id FROM {$wpdb->prefix}woocommerce_order_items WHERE order_item_id = %d",
            $item_id
        ) );
        
        return $order_id ? absint( $order_id ) : false;
    }

    /**
     * Handle DHL label creation.
     *
     * @param int $order_id Order ID.
     */
    public function handle_dhl_label_created( $order_id ) {
        // Extract DHL label information
        $dhl_data = $this->extract_dhl_data( $order_id );
        
        if ( ! empty( $dhl_data ) ) {
            // Store DHL data for later use
            update_post_meta( $order_id, '_mt_dhl_label_data', $dhl_data );
            
            // Log the event
            mt_integrated_labels_log( $order_id, 'dhl', 'info', 'DHL label data extracted and stored' );
            
            // Check if we can generate integrated label
            $this->check_integrated_label_readiness( $order_id );
        }
    }

    /**
     * Add DHL meta box for HPOS.
     *
     * @param string $screen_id Screen ID.
     */
    public function add_dhl_meta_box_hpos( $screen_id ) {
        add_meta_box(
            'mt-dhl-label-info',
            __( 'DHL Label Information', 'mt-integrated-labels' ),
            array( $this, 'display_dhl_meta_box_hpos' ),
            $screen_id,
            'side',
            'default'
        );
    }

    /**
     * Display DHL meta box content for HPOS.
     *
     * @param WC_Order $order Order object.
     */
    public function display_dhl_meta_box_hpos( $order ) {
        if ( ! is_a( $order, 'WC_Order' ) ) {
            return;
        }
        
        $order_id = $order->get_id();
        $dhl_data = $order->get_meta( '_mt_dhl_label_data' );

        if ( empty( $dhl_data ) ) {
            echo '<p>' . esc_html__( 'No DHL label data available.', 'mt-integrated-labels' ) . '</p>';
            return;
        }

        echo '<table class="form-table">';
        
        if ( ! empty( $dhl_data['tracking_number'] ) ) {
            echo '<tr>';
            echo '<th>' . esc_html__( 'Tracking Number:', 'mt-integrated-labels' ) . '</th>';
            echo '<td>' . esc_html( $dhl_data['tracking_number'] ) . '</td>';
            echo '</tr>';
        }

        if ( ! empty( $dhl_data['shipping_service'] ) ) {
            echo '<tr>';
            echo '<th>' . esc_html__( 'Service:', 'mt-integrated-labels' ) . '</th>';
            echo '<td>' . esc_html( $dhl_data['shipping_service'] ) . '</td>';
            echo '</tr>';
        }

        if ( ! empty( $dhl_data['weight'] ) ) {
            echo '<tr>';
            echo '<th>' . esc_html__( 'Weight:', 'mt-integrated-labels' ) . '</th>';
            echo '<td>' . esc_html( $dhl_data['weight'] ) . '</td>';
            echo '</tr>';
        }

        echo '</table>';

        if ( ! empty( $dhl_data['label_url'] ) ) {
            echo '<p><a href="' . esc_url( $dhl_data['label_url'] ) . '" target="_blank" class="button">' . esc_html__( 'View DHL Label', 'mt-integrated-labels' ) . '</a></p>';
        }
    }

    /**
     * Extract DHL data from order and label information.
     *
     * @param int   $order_id Order ID.
     * @param array $label_data Label data (optional).
     * @return array Extracted DHL data.
     */
    private function extract_dhl_data( $order_id, $label_data = array() ) {
        $order = wc_get_order( $order_id );
        
        if ( ! $order ) {
            return array();
        }

        $dhl_data = array(
            'order_id' => $order_id,
            'tracking_number' => '',
            'label_url' => '',
            'barcode_data' => '',
            'shipping_service' => '',
            'weight' => '',
            'dimensions' => array(),
            'customs_data' => array(),
            'created_at' => current_time( 'mysql' )
        );

        // Extract tracking number from various sources
        $tracking_number = $this->get_tracking_number( $order, $label_data );
        if ( $tracking_number ) {
            $dhl_data['tracking_number'] = $tracking_number;
        }

        // Extract label URL
        $label_url = $this->get_label_url( $order, $label_data );
        if ( $label_url ) {
            $dhl_data['label_url'] = $label_url;
        }

        // Extract shipping service
        $shipping_service = $this->get_shipping_service( $order );
        if ( $shipping_service ) {
            $dhl_data['shipping_service'] = $shipping_service;
        }

        // Extract package data
        $package_data = $this->get_package_data( $order, $label_data );
        if ( ! empty( $package_data ) ) {
            $dhl_data = array_merge( $dhl_data, $package_data );
        }

        return $dhl_data;
    }

    /**
     * Get tracking number from order or label data.
     *
     * @param WC_Order $order Order object.
     * @param array    $label_data Label data.
     * @return string Tracking number.
     */
    private function get_tracking_number( $order, $label_data = array() ) {
        // Try to get from label data first
        if ( ! empty( $label_data['tracking_number'] ) ) {
            return $label_data['tracking_number'];
        }

        // Get DHL label tracking data from the standard meta key
        $dhl_label_tracking = $order->get_meta( '_pr_shipment_dhl_label_tracking' );
        if ( ! empty( $dhl_label_tracking['tracking_number'] ) ) {
            return $dhl_label_tracking['tracking_number'];
        }

        // Try alternative meta keys
        $alt_keys = array(
            '_pr_dhl_tracking_number',
            '_dhl_tracking_number',
            '_tracking_number',
            'dhl_tracking_number'
        );

        foreach ( $alt_keys as $key ) {
            $tracking = $order->get_meta( $key );
            if ( $tracking ) {
                return $tracking;
            }
        }

        return '';
    }

    /**
     * Get label URL from order or label data.
     *
     * @param WC_Order $order Order object.
     * @param array    $label_data Label data.
     * @return string Label URL.
     */
    private function get_label_url( $order, $label_data = array() ) {
        // Try to get from label data
        if ( ! empty( $label_data['label_url'] ) ) {
            return $label_data['label_url'];
        }

        // Get DHL label tracking data from the standard meta key
        $dhl_label_tracking = $order->get_meta( '_pr_shipment_dhl_label_tracking' );
        if ( ! empty( $dhl_label_tracking['label_path'] ) ) {
            // Convert file path to URL
            $upload_dir = wp_upload_dir();
            $label_url = str_replace( $upload_dir['basedir'], $upload_dir['baseurl'], $dhl_label_tracking['label_path'] );
            return $label_url;
        }

        // Try alternative meta keys
        $label_url = $order->get_meta( '_pr_dhl_label_url' );
        if ( $label_url ) {
            return $label_url;
        }

        return '';
    }

    /**
     * Get shipping service information.
     *
     * @param WC_Order $order Order object.
     * @return string Shipping service.
     */
    private function get_shipping_service( $order ) {
        $shipping_methods = $order->get_shipping_methods();
        
        foreach ( $shipping_methods as $shipping_method ) {
            $method_id = $shipping_method->get_method_id();
            
            if ( strpos( $method_id, 'dhl' ) !== false ) {
                return $shipping_method->get_method_title();
            }
        }

        return '';
    }

    /**
     * Get package data (weight, dimensions, customs).
     *
     * @param WC_Order $order Order object.
     * @param array    $label_data Label data.
     * @return array Package data.
     */
    private function get_package_data( $order, $label_data = array() ) {
        $package_data = array();

        // Get DHL label tracking data for service info
        $dhl_label_tracking = $order->get_meta( '_pr_shipment_dhl_label_tracking' );
        
        // Extract service type from DHL label data
        if ( ! empty( $dhl_label_tracking['dhl_product'] ) ) {
            $package_data['service_type'] = $this->format_service_name( $dhl_label_tracking['dhl_product'] );
        }

        // Get DHL label items for weight
        $dhl_label_items = $order->get_meta( '_pr_shipment_dhl_label_items' );
        if ( ! empty( $dhl_label_items['pr_dhl_weight'] ) ) {
            $package_data['weight'] = $dhl_label_items['pr_dhl_weight'];
            $package_data['dhl_weight'] = $dhl_label_items['pr_dhl_weight'];
        } else {
            // Fallback to order meta
            $weight = $order->get_meta( '_pr_dhl_weight' );
            if ( $weight ) {
                $package_data['weight'] = $weight;
            }
        }

        // Calculate total weight if not set
        if ( empty( $package_data['weight'] ) ) {
            $total_weight = 0;
            foreach ( $order->get_items() as $item ) {
                $product = $item->get_product();
                if ( $product && $product->get_weight() ) {
                    $total_weight += floatval( $product->get_weight() ) * $item->get_quantity();
                }
            }
            if ( $total_weight > 0 ) {
                // Convert grams to kg
                $package_data['total_weight'] = $total_weight / 1000;
            }
        }

        // Dimensions
        $length = $order->get_meta( '_pr_dhl_length' );
        $width = $order->get_meta( '_pr_dhl_width' );
        $height = $order->get_meta( '_pr_dhl_height' );

        if ( $length || $width || $height ) {
            $package_data['dimensions'] = array(
                'length' => $length,
                'width' => $width,
                'height' => $height
            );
        }

        // Customs data for international shipments
        $customs_value = $order->get_meta( '_pr_dhl_customs_value' );
        $customs_description = $order->get_meta( '_pr_dhl_customs_description' );

        if ( $customs_value || $customs_description ) {
            $package_data['customs_data'] = array(
                'value' => $customs_value,
                'description' => $customs_description,
                'currency' => $order->get_currency()
            );
        }

        return $package_data;
    }

    /**
     * Format DHL service name for display.
     *
     * @param string $service_code DHL service code.
     * @return string Formatted service name.
     */
    private function format_service_name( $service_code ) {
        $service_names = array(
            'V01PAK' => 'DHL Paket',
            'V01PRIO' => 'DHL Paket PRIO',
            'V62WP' => 'DHL Warenpost',
            'V66WPI' => 'DHL Warenpost International',
            'V53WPAK' => 'DHL Europaket',
            'V54EPAK' => 'DHL Paket International',
            'V55PAK' => 'DHL Paket Connect',
            'V82PARCEL' => 'DHL Parcel International Direct',
            'V86PARCEL' => 'DHL Parcel Connect',
            'V87PARCEL' => 'DHL Parcel International Direct Plus'
        );
        
        return isset( $service_names[ $service_code ] ) ? $service_names[ $service_code ] : $service_code;
    }

    /**
     * Check if label data is from DHL.
     *
     * @param array $label_data Label data.
     * @return bool True if DHL label.
     */
    private function is_dhl_label( $label_data ) {
        if ( empty( $label_data ) ) {
            return false;
        }

        // Check for DHL-specific indicators
        $dhl_indicators = array( 'dhl', 'pr_dhl', 'deutsche_post' );

        foreach ( $dhl_indicators as $indicator ) {
            if ( isset( $label_data['carrier'] ) && strpos( strtolower( $label_data['carrier'] ), $indicator ) !== false ) {
                return true;
            }
            
            if ( isset( $label_data['service'] ) && strpos( strtolower( $label_data['service'] ), $indicator ) !== false ) {
                return true;
            }
        }

        return false;
    }

    /**
     * Check if integrated label can be generated.
     *
     * @param int $order_id Order ID.
     */
    private function check_integrated_label_readiness( $order_id ) {
        $dhl_data = get_post_meta( $order_id, '_mt_dhl_label_data', true );
        $invoice_data = get_post_meta( $order_id, '_mt_invoice_data', true );

        if ( ! empty( $dhl_data ) && ! empty( $invoice_data ) ) {
            // Both DHL and invoice data available
            update_post_meta( $order_id, '_mt_integrated_label_ready', 'yes' );
            
            // Auto-generate if enabled
            $settings = MT_Integrated_Labels_Settings::get_instance();
            if ( $settings->get_setting( 'auto_generate' ) === 'yes' ) {
                do_action( 'mt_auto_generate_integrated_label', $order_id );
            }
        }
    }

    /**
     * Add DHL meta box to order edit page.
     */
    public function add_dhl_meta_box() {
        add_meta_box(
            'mt-dhl-label-info',
            __( 'DHL Label Information', 'mt-integrated-labels' ),
            array( $this, 'display_dhl_meta_box' ),
            'shop_order',
            'side',
            'default'
        );
    }

    /**
     * Display DHL meta box content.
     *
     * @param WP_Post $post Order post object.
     */
    public function display_dhl_meta_box( $post ) {
        $order_id = $post->ID;
        $dhl_data = get_post_meta( $order_id, '_mt_dhl_label_data', true );

        if ( empty( $dhl_data ) ) {
            echo '<p>' . esc_html__( 'No DHL label data available.', 'mt-integrated-labels' ) . '</p>';
            return;
        }

        echo '<table class="form-table">';
        
        if ( ! empty( $dhl_data['tracking_number'] ) ) {
            echo '<tr>';
            echo '<th>' . esc_html__( 'Tracking Number:', 'mt-integrated-labels' ) . '</th>';
            echo '<td>' . esc_html( $dhl_data['tracking_number'] ) . '</td>';
            echo '</tr>';
        }

        if ( ! empty( $dhl_data['shipping_service'] ) ) {
            echo '<tr>';
            echo '<th>' . esc_html__( 'Service:', 'mt-integrated-labels' ) . '</th>';
            echo '<td>' . esc_html( $dhl_data['shipping_service'] ) . '</td>';
            echo '</tr>';
        }

        if ( ! empty( $dhl_data['weight'] ) ) {
            echo '<tr>';
            echo '<th>' . esc_html__( 'Weight:', 'mt-integrated-labels' ) . '</th>';
            echo '<td>' . esc_html( $dhl_data['weight'] ) . '</td>';
            echo '</tr>';
        }

        echo '</table>';

        if ( ! empty( $dhl_data['label_url'] ) ) {
            echo '<p><a href="' . esc_url( $dhl_data['label_url'] ) . '" target="_blank" class="button">' . esc_html__( 'View DHL Label', 'mt-integrated-labels' ) . '</a></p>';
        }
    }

    /**
     * Get DHL data for order.
     *
     * @param int $order_id Order ID.
     * @return array DHL data.
     */
    public function get_dhl_data( $order_id ) {
        return get_post_meta( $order_id, '_mt_dhl_label_data', true );
    }

    /**
     * Check if DHL data exists for order.
     *
     * @param int $order_id Order ID.
     * @return bool True if DHL data exists.
     */
    public function has_dhl_data( $order_id ) {
        $dhl_data = $this->get_dhl_data( $order_id );
        return ! empty( $dhl_data );
    }
    
    /**
     * Get order label data for template generation.
     *
     * @since 1.0.0
     * @param int $order_id Order ID.
     * @return array Label data.
     */
    public function get_order_label_data( $order_id ) {
        $dhl_data = $this->get_dhl_data( $order_id );
        
        if ( $dhl_data && is_array( $dhl_data ) ) {
            return $dhl_data;
        }
        
        // Try to extract DHL data if not already stored
        $this->extract_dhl_data_from_order( $order_id );
        $dhl_data = $this->get_dhl_data( $order_id );
        
        if ( $dhl_data && is_array( $dhl_data ) ) {
            return $dhl_data;
        }
        
        // Return minimal default data
        $order = wc_get_order( $order_id );
        if ( ! $order ) {
            return array();
        }
        
        return array(
            'tracking_number' => '',
            'service_type' => 'DHL Express',
            'barcode_data' => '',
            'label_url' => '',
            'delivery_date' => '',
            'shipping_cost' => $order->get_shipping_total()
        );
    }
    
    /**
     * Extract DHL data from order and store it.
     *
     * @since 1.0.0
     * @param int $order_id Order ID.
     * @return bool True if data was extracted, false otherwise.
     */
    private function extract_dhl_data_from_order( $order_id ) {
        try {
            $order = wc_get_order( $order_id );
            if ( ! $order ) {
                return false;
            }
            
            // Extract DHL data using existing method
            $dhl_data = $this->extract_dhl_data( $order_id );
            
            if ( ! empty( $dhl_data ) ) {
                // Store the extracted data
                update_post_meta( $order_id, '_mt_dhl_label_data', $dhl_data );
                
                // Log the extraction
                mt_integrated_labels_log( $order_id, 'dhl', 'info', 'DHL data extracted and stored' );
                
                // Check if we can generate integrated label
                $this->check_integrated_label_readiness( $order_id );
                
                return true;
            }
            
            return false;
            
        } catch ( Exception $e ) {
            mt_integrated_labels_log( $order_id, 'dhl', 'error', 'Failed to extract DHL data: ' . $e->getMessage() );
            return false;
        }
    }
}