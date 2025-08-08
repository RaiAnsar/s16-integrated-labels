<?php
/**
 * WebToffee Invoice Connector Class for MediaTronixs Integrated Labels
 *
 * Handles integration with WebToffee Invoice Addon to extract invoice data.
 *
 * @package MT_Integrated_Labels
 * @since   1.0.0
 */

// Exit if accessed directly.
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * MT_Invoice_Connector Class.
 *
 * Connects to WebToffee Invoice plugin and extracts invoice data.
 */
class MT_Invoice_Connector {

    /**
     * Constructor.
     *
     * @since 1.0.0
     */
    public function __construct() {
        $this->init_hooks();
    }

    /**
     * Initialize WordPress hooks.
     *
     * @since 1.0.0
     */
    private function init_hooks() {
        // WebToffee plugin hooks - using available hooks and direct integration methods
        add_action( 'wt_pklist_invoice_generated', array( $this, 'handle_invoice_generation' ), 10, 2 );
        add_action( 'wt_invoice_created', array( $this, 'handle_invoice_generation' ), 10, 2 );
        
        // Order meta updates that might indicate invoice creation
        add_action( 'update_post_meta', array( $this, 'handle_meta_update' ), 10, 4 );
        
        // WooCommerce order status changes that might trigger invoice processing
        add_action( 'woocommerce_order_status_changed', array( $this, 'handle_order_status_change' ), 10, 3 );
        
        // Add method to check for existing invoices periodically
        add_action( 'wp_loaded', array( $this, 'init_invoice_checker' ) );
    }

    /**
     * Handle WebToffee invoice generation event.
     *
     * @since 1.0.0
     * @param int   $order_id      WooCommerce Order ID.
     * @param array $invoice_data  Invoice data from WebToffee.
     */
    public function handle_invoice_generation( $order_id, $invoice_data = null ) {
        try {
            if ( ! $order_id ) {
                throw new Exception( 'Invalid order ID provided.' );
            }

            $this->log( 'info', 'WebToffee invoice generation detected.', $order_id );

            // Store invoice creation timestamp
            update_post_meta( $order_id, '_mt_invoice_created', current_time( 'mysql' ) );
            
            // Extract and store invoice data if provided
            if ( $invoice_data && is_array( $invoice_data ) ) {
                $this->process_invoice_data( $order_id, $invoice_data );
            } else {
                // Try to extract data from order meta if not provided directly
                $this->extract_invoice_data_from_order( $order_id );
            }

            // Trigger integration event
            do_action( 'mt_integrated_labels_invoice_processed', $order_id, $invoice_data );

        } catch ( Exception $e ) {
            $this->log( 'error', 'Invoice generation handling failed: ' . $e->getMessage(), $order_id );
        }
    }

    /**
     * Handle order meta updates to detect invoice creation.
     *
     * @since 1.0.0
     * @param int    $meta_id    ID of the metadata entry.
     * @param int    $object_id  Object ID (Order ID).
     * @param string $meta_key   Meta key.
     * @param mixed  $meta_value Meta value.
     */
    public function handle_meta_update( $meta_id, $object_id, $meta_key, $meta_value ) {
        // Check if this is an order and if the meta key is invoice-related
        if ( 'shop_order' !== get_post_type( $object_id ) ) {
            return;
        }

        $invoice_meta_keys = array(
            '_wt_invoice_number',
            '_invoice_number',
            '_wt_invoice_url',
            '_invoice_url',
            '_wt_invoice_created',
            '_invoice_generated'
        );

        if ( in_array( $meta_key, $invoice_meta_keys, true ) && ! empty( $meta_value ) ) {
            $this->log( 'info', "WebToffee invoice meta update detected: {$meta_key}", $object_id );
            $this->extract_invoice_data_from_order( $object_id );
        }
    }

    /**
     * Handle order status changes.
     *
     * @since 1.0.0
     * @param int    $order_id   Order ID.
     * @param string $old_status Old status.
     * @param string $new_status New status.
     */
    public function handle_order_status_change( $order_id, $old_status, $new_status ) {
        // Check if status change might trigger invoice generation
        $trigger_statuses = array( 'processing', 'completed', 'shipped' );
        
        if ( in_array( $new_status, $trigger_statuses, true ) ) {
            // Delay extraction slightly to allow WebToffee plugin to process
            wp_schedule_single_event( time() + 30, 'mt_extract_invoice_data_delayed', array( $order_id ) );
        }
    }

    /**
     * Process and store WebToffee invoice data.
     *
     * @since 1.0.0
     * @param int   $order_id      Order ID.
     * @param array $invoice_data  Raw invoice data from WebToffee plugin.
     */
    private function process_invoice_data( $order_id, $invoice_data ) {
        try {
            $processed_data = array(
                'invoice_number'   => $this->extract_invoice_number( $invoice_data ),
                'invoice_url'      => $this->extract_invoice_url( $invoice_data ),
                'invoice_date'     => $this->extract_invoice_date( $invoice_data ),
                'customer_data'    => $this->extract_customer_data( $invoice_data ),
                'order_items'      => $this->extract_order_items( $invoice_data ),
                'totals'           => $this->extract_totals( $invoice_data ),
                'styling'          => $this->extract_styling( $invoice_data ),
                'branding'         => $this->extract_branding( $invoice_data ),
                'template_data'    => $this->extract_template_data( $invoice_data ),
                'raw_data'         => $invoice_data,
                'processed_at'     => current_time( 'mysql' )
            );

            // Store processed data
            update_post_meta( $order_id, '_mt_invoice_processed_data', $processed_data );
            
            $this->log( 'info', 'WebToffee invoice data processed and stored.', $order_id );

        } catch ( Exception $e ) {
            $this->log( 'error', 'Failed to process invoice data: ' . $e->getMessage(), $order_id );
        }
    }

    /**
     * Extract invoice data from order metadata.
     *
     * @since 1.0.0
     * @param int $order_id Order ID.
     */
    private function extract_invoice_data_from_order( $order_id ) {
        try {
            $order = wc_get_order( $order_id );
            if ( ! $order ) {
                throw new Exception( 'Invalid order.' );
            }

            $invoice_data = array(
                'invoice_number'   => $this->get_invoice_number_from_order( $order ),
                'invoice_url'      => $this->get_invoice_url_from_order( $order ),
                'invoice_date'     => $this->get_invoice_date_from_order( $order ),
                'customer_data'    => $this->get_customer_data_from_order( $order ),
                'order_items'      => $this->get_order_items_from_order( $order ),
                'totals'           => $this->get_totals_from_order( $order ),
                'styling'          => $this->get_styling_from_order( $order ),
                'template_type'    => $this->get_template_type_from_order( $order ),
                'extracted_at'     => current_time( 'mysql' )
            );

            // Only store if we have meaningful data
            if ( $invoice_data['invoice_number'] || $invoice_data['invoice_url'] ) {
                update_post_meta( $order_id, '_mt_invoice_extracted_data', $invoice_data );
                $this->log( 'info', 'Invoice data extracted from order metadata.', $order_id );
            } else {
                $this->log( 'warning', 'No meaningful invoice data found in order metadata.', $order_id );
            }

        } catch ( Exception $e ) {
            $this->log( 'error', 'Failed to extract invoice data from order: ' . $e->getMessage(), $order_id );
        }
    }

    /**
     * Get invoice data for integrated label generation.
     *
     * @since 1.0.0
     * @param WC_Order $order Order object.
     * @return array|false Invoice data or false on failure.
     */
    public function get_invoice_data( $order ) {
        try {
            if ( ! is_a( $order, 'WC_Order' ) ) {
                throw new Exception( 'Invalid order object.' );
            }

            $order_id = $order->get_id();

            // Try to get processed data first
            $processed_data = get_post_meta( $order_id, '_mt_invoice_processed_data', true );
            if ( $processed_data && is_array( $processed_data ) ) {
                return $this->format_invoice_data( $order, $processed_data );
            }

            // Try extracted data
            $extracted_data = get_post_meta( $order_id, '_mt_invoice_extracted_data', true );
            if ( $extracted_data && is_array( $extracted_data ) ) {
                return $this->format_invoice_data( $order, $extracted_data );
            }

            // Last resort: extract data on demand
            $this->extract_invoice_data_from_order( $order_id );
            $extracted_data = get_post_meta( $order_id, '_mt_invoice_extracted_data', true );
            if ( $extracted_data && is_array( $extracted_data ) ) {
                return $this->format_invoice_data( $order, $extracted_data );
            }

            $this->log( 'warning', 'No invoice data available.', $order_id );
            return false;

        } catch ( Exception $e ) {
            $this->log( 'error', 'Failed to get invoice data: ' . $e->getMessage(), $order->get_id() );
            return false;
        }
    }

    /**
     * Format invoice data for template consumption.
     *
     * @since 1.0.0
     * @param WC_Order $order        Order object.
     * @param array    $invoice_data Raw invoice data.
     * @return array Formatted invoice data.
     */
    private function format_invoice_data( $order, $invoice_data ) {
        $formatted = array(
            'invoice_number'    => $invoice_data['invoice_number'] ?? $order->get_order_number(),
            'invoice_date'      => $invoice_data['invoice_date'] ?? $order->get_date_created()->format( 'Y-m-d' ),
            'invoice_url'       => $invoice_data['invoice_url'] ?? '',
            'customer_data'     => $invoice_data['customer_data'] ?? $this->get_customer_data_from_order( $order ),
            'order_items'       => $invoice_data['order_items'] ?? $this->get_order_items_from_order( $order ),
            'totals'            => $invoice_data['totals'] ?? $this->get_totals_from_order( $order ),
            'billing_address'   => $this->get_billing_address( $order ),
            'shipping_address'  => $this->get_shipping_address( $order ),
            'payment_method'    => $order->get_payment_method_title(),
            'order_notes'       => $this->get_order_notes( $order ),
            'styling'           => $invoice_data['styling'] ?? $this->get_default_styling(),
            'branding'          => $invoice_data['branding'] ?? $this->get_company_branding(),
            'template_type'     => $invoice_data['template_type'] ?? 'standard',
            'currency'          => $order->get_currency(),
            'order_date'        => $order->get_date_created()->format( 'Y-m-d H:i:s' )
        );

        return apply_filters( 'mt_integrated_labels_invoice_data', $formatted, $order, $invoice_data );
    }

    /**
     * Extract invoice number from various data sources.
     *
     * @since 1.0.0
     * @param array $data Invoice data.
     * @return string Invoice number.
     */
    private function extract_invoice_number( $data ) {
        $possible_keys = array( 'invoice_number', 'number', 'invoice_id', 'id' );
        
        foreach ( $possible_keys as $key ) {
            if ( isset( $data[ $key ] ) && ! empty( $data[ $key ] ) ) {
                return sanitize_text_field( $data[ $key ] );
            }
        }
        
        return '';
    }

    /**
     * Extract invoice URL from data.
     *
     * @since 1.0.0
     * @param array $data Invoice data.
     * @return string Invoice URL.
     */
    private function extract_invoice_url( $data ) {
        $possible_keys = array( 'invoice_url', 'url', 'pdf_url', 'download_url' );
        
        foreach ( $possible_keys as $key ) {
            if ( isset( $data[ $key ] ) && ! empty( $data[ $key ] ) ) {
                return esc_url_raw( $data[ $key ] );
            }
        }
        
        return '';
    }

    /**
     * Extract invoice date from data.
     *
     * @since 1.0.0
     * @param array $data Invoice data.
     * @return string Invoice date.
     */
    private function extract_invoice_date( $data ) {
        $possible_keys = array( 'invoice_date', 'date', 'created_date', 'generated_date' );
        
        foreach ( $possible_keys as $key ) {
            if ( isset( $data[ $key ] ) && ! empty( $data[ $key ] ) ) {
                return sanitize_text_field( $data[ $key ] );
            }
        }
        
        return current_time( 'Y-m-d' );
    }

    /**
     * Extract customer data from invoice data.
     *
     * @since 1.0.0
     * @param array $data Invoice data.
     * @return array Customer data.
     */
    private function extract_customer_data( $data ) {
        return isset( $data['customer'] ) && is_array( $data['customer'] ) ? $data['customer'] : array();
    }

    /**
     * Extract order items from invoice data.
     *
     * @since 1.0.0
     * @param array $data Invoice data.
     * @return array Order items.
     */
    private function extract_order_items( $data ) {
        return isset( $data['items'] ) && is_array( $data['items'] ) ? $data['items'] : array();
    }

    /**
     * Extract totals from invoice data.
     *
     * @since 1.0.0
     * @param array $data Invoice data.
     * @return array Totals data.
     */
    private function extract_totals( $data ) {
        return isset( $data['totals'] ) && is_array( $data['totals'] ) ? $data['totals'] : array();
    }

    /**
     * Extract styling information from invoice data.
     *
     * @since 1.0.0
     * @param array $data Invoice data.
     * @return array Styling data.
     */
    private function extract_styling( $data ) {
        return isset( $data['styling'] ) && is_array( $data['styling'] ) ? $data['styling'] : array();
    }

    /**
     * Extract branding information from invoice data.
     *
     * @since 1.0.0
     * @param array $data Invoice data.
     * @return array Branding data.
     */
    private function extract_branding( $data ) {
        return isset( $data['branding'] ) && is_array( $data['branding'] ) ? $data['branding'] : array();
    }

    /**
     * Extract template data from invoice data.
     *
     * @since 1.0.0
     * @param array $data Invoice data.
     * @return array Template data.
     */
    private function extract_template_data( $data ) {
        return isset( $data['template'] ) && is_array( $data['template'] ) ? $data['template'] : array();
    }

    /**
     * Get invoice number from order metadata.
     *
     * @since 1.0.0
     * @param WC_Order $order Order object.
     * @return string Invoice number.
     */
    private function get_invoice_number_from_order( $order ) {
        $invoice_meta_keys = array(
            '_wt_invoice_number',
            '_invoice_number',
            '_wt_sequence_number'
        );

        foreach ( $invoice_meta_keys as $key ) {
            $number = $order->get_meta( $key );
            if ( ! empty( $number ) ) {
                return $number;
            }
        }

        // Fallback to order number
        return $order->get_order_number();
    }

    /**
     * Get invoice URL from order metadata.
     *
     * @since 1.0.0
     * @param WC_Order $order Order object.
     * @return string Invoice URL.
     */
    private function get_invoice_url_from_order( $order ) {
        $url_meta_keys = array(
            '_wt_invoice_url',
            '_invoice_url',
            '_wt_pdf_url'
        );

        foreach ( $url_meta_keys as $key ) {
            $url = $order->get_meta( $key );
            if ( ! empty( $url ) ) {
                return $url;
            }
        }

        return '';
    }

    /**
     * Get invoice date from order metadata.
     *
     * @since 1.0.0
     * @param WC_Order $order Order object.
     * @return string Invoice date.
     */
    private function get_invoice_date_from_order( $order ) {
        $date_meta_keys = array(
            '_wt_invoice_date',
            '_invoice_date',
            '_wt_invoice_created'
        );

        foreach ( $date_meta_keys as $key ) {
            $date = $order->get_meta( $key );
            if ( ! empty( $date ) ) {
                return $date;
            }
        }

        // Fallback to order date
        return $order->get_date_created()->format( 'Y-m-d' );
    }

    /**
     * Get customer data from order.
     *
     * @since 1.0.0
     * @param WC_Order $order Order object.
     * @return array Customer data.
     */
    private function get_customer_data_from_order( $order ) {
        return array(
            'id'         => $order->get_customer_id(),
            'email'      => $order->get_billing_email(),
            'first_name' => $order->get_billing_first_name(),
            'last_name'  => $order->get_billing_last_name(),
            'company'    => $order->get_billing_company(),
            'phone'      => $order->get_billing_phone()
        );
    }

    /**
     * Get order items from order.
     *
     * @since 1.0.0
     * @param WC_Order $order Order object.
     * @return array Order items.
     */
    private function get_order_items_from_order( $order ) {
        $items = array();
        
        foreach ( $order->get_items() as $item_id => $item ) {
            $product = $item->get_product();
            $items[] = array(
                'name'       => $item->get_name(),
                'quantity'   => $item->get_quantity(),
                'total'      => $item->get_total(),
                'sku'        => $product ? $product->get_sku() : '',
                'price'      => $product ? $product->get_price() : 0,
                'meta_data'  => $item->get_formatted_meta_data()
            );
        }
        
        return $items;
    }

    /**
     * Get totals from order.
     *
     * @since 1.0.0
     * @param WC_Order $order Order object.
     * @return array Order totals.
     */
    private function get_totals_from_order( $order ) {
        return array(
            'subtotal'       => $order->get_subtotal(),
            'discount_total' => $order->get_discount_total(),
            'shipping_total' => $order->get_shipping_total(),
            'tax_total'      => $order->get_total_tax(),
            'total'          => $order->get_total(),
            'currency'       => $order->get_currency()
        );
    }

    /**
     * Get styling from order or default.
     *
     * @since 1.0.0
     * @param WC_Order $order Order object.
     * @return array Styling data.
     */
    private function get_styling_from_order( $order ) {
        // Try to get custom styling from order meta
        $styling = $order->get_meta( '_wt_invoice_styling' );
        if ( ! empty( $styling ) && is_array( $styling ) ) {
            return $styling;
        }

        return $this->get_default_styling();
    }

    /**
     * Get template type from order metadata.
     *
     * @since 1.0.0
     * @param WC_Order $order Order object.
     * @return string Template type.
     */
    private function get_template_type_from_order( $order ) {
        $template_meta_keys = array(
            '_wt_invoice_template',
            '_invoice_template'
        );

        foreach ( $template_meta_keys as $key ) {
            $template = $order->get_meta( $key );
            if ( ! empty( $template ) ) {
                return $template;
            }
        }

        return 'standard';
    }

    /**
     * Get billing address from order.
     *
     * @since 1.0.0
     * @param WC_Order $order Order object.
     * @return array Billing address.
     */
    private function get_billing_address( $order ) {
        return array(
            'first_name' => $order->get_billing_first_name(),
            'last_name'  => $order->get_billing_last_name(),
            'company'    => $order->get_billing_company(),
            'address_1'  => $order->get_billing_address_1(),
            'address_2'  => $order->get_billing_address_2(),
            'city'       => $order->get_billing_city(),
            'state'      => $order->get_billing_state(),
            'postcode'   => $order->get_billing_postcode(),
            'country'    => $order->get_billing_country(),
            'email'      => $order->get_billing_email(),
            'phone'      => $order->get_billing_phone()
        );
    }

    /**
     * Get shipping address from order.
     *
     * @since 1.0.0
     * @param WC_Order $order Order object.
     * @return array Shipping address.
     */
    private function get_shipping_address( $order ) {
        return array(
            'first_name' => $order->get_shipping_first_name(),
            'last_name'  => $order->get_shipping_last_name(),
            'company'    => $order->get_shipping_company(),
            'address_1'  => $order->get_shipping_address_1(),
            'address_2'  => $order->get_shipping_address_2(),
            'city'       => $order->get_shipping_city(),
            'state'      => $order->get_shipping_state(),
            'postcode'   => $order->get_shipping_postcode(),
            'country'    => $order->get_shipping_country()
        );
    }

    /**
     * Get order notes.
     *
     * @since 1.0.0
     * @param WC_Order $order Order object.
     * @return array Order notes.
     */
    private function get_order_notes( $order ) {
        $notes = wc_get_order_notes( array(
            'order_id' => $order->get_id(),
            'limit'    => 10
        ) );

        $formatted_notes = array();
        foreach ( $notes as $note ) {
            $formatted_notes[] = array(
                'content'    => $note->content,
                'date_added' => $note->date_created->format( 'Y-m-d H:i:s' ),
                'added_by'   => $note->added_by
            );
        }

        return $formatted_notes;
    }

    /**
     * Get default styling configuration.
     *
     * @since 1.0.0
     * @return array Default styling.
     */
    private function get_default_styling() {
        return array(
            'primary_color'   => '#2c3e50',
            'secondary_color' => '#3498db',
            'font_family'     => 'Arial, sans-serif',
            'font_size'       => '12px',
            'line_height'     => '1.4',
            'border_color'    => '#ddd',
            'background'      => '#ffffff'
        );
    }

    /**
     * Get company branding information.
     *
     * @since 1.0.0
     * @return array Company branding.
     */
    private function get_company_branding() {
        return array(
            'company_name' => get_option( 'blogname' ),
            'logo_url'     => mt_integrated_labels_get_option( 'company_logo', '' ),
            'address'      => array(
                'line1'    => get_option( 'woocommerce_store_address' ),
                'line2'    => get_option( 'woocommerce_store_address_2' ),
                'city'     => get_option( 'woocommerce_store_city' ),
                'postcode' => get_option( 'woocommerce_store_postcode' ),
                'country'  => get_option( 'woocommerce_default_country' )
            ),
            'contact'      => array(
                'email' => get_option( 'admin_email' ),
                'phone' => get_option( 'woocommerce_store_phone' )
            )
        );
    }

    /**
     * Log messages with context.
     *
     * @since 1.0.0
     * @param string $level    Log level.
     * @param string $message  Log message.
     * @param int    $order_id Order ID.
     */
    private function log( $level, $message, $order_id = 0 ) {
        if ( function_exists( 'mt_integrated_labels_log' ) ) {
            mt_integrated_labels_log( $order_id, 'invoice', $level, $message );
        }
    }

    /**
     * Initialize invoice checker for existing orders.
     *
     * @since 1.0.0
     */
    public function init_invoice_checker() {
        // Only run this in admin context
        if ( ! is_admin() ) {
            return;
        }

        // Check if we're on an order page and can extract invoice data
        if ( isset( $_GET['post'] ) && 'shop_order' === get_post_type( $_GET['post'] ) ) {
            $order_id = absint( $_GET['post'] );
            $this->check_and_extract_existing_invoice( $order_id );
        }
    }

    /**
     * Check for existing invoice data and extract if not already stored.
     *
     * @since 1.0.0
     * @param int $order_id Order ID.
     */
    private function check_and_extract_existing_invoice( $order_id ) {
        // Skip if we already have invoice data
        $existing_data = get_post_meta( $order_id, '_mt_invoice_data', true );
        if ( ! empty( $existing_data ) ) {
            return;
        }

        // Try to extract invoice data from WebToffee meta or generate it
        $this->extract_invoice_data_from_order( $order_id );
    }

    /**
     * Check if WebToffee Invoice plugin is available and properly configured.
     *
     * @since 1.0.0
     * @return bool True if WebToffee is available.
     */
    public function is_webtoffee_available() {
        return defined( 'WT_PKLIST_INVOICE_ADDON_VERSION' ) || 
               defined( 'WF_PKLIST_VERSION' ) || 
               defined( 'WT_PKLIST_VERSION' ) ||
               class_exists( 'Wf_Woocommerce_Packing_List' );
    }

    /**
     * Get WebToffee plugin version.
     *
     * @since 1.0.0
     * @return string WebToffee plugin version.
     */
    public function get_webtoffee_version() {
        if ( defined( 'WT_PKLIST_INVOICE_ADDON_VERSION' ) ) {
            return WT_PKLIST_INVOICE_ADDON_VERSION;
        }
        
        // Try to get from plugin data
        if ( function_exists( 'get_plugin_data' ) ) {
            $plugin_file = WP_PLUGIN_DIR . '/wt-woocommerce-invoice-addon/wt-woocommerce-invoice-addon.php';
            if ( file_exists( $plugin_file ) ) {
                $plugin_data = get_plugin_data( $plugin_file );
                return $plugin_data['Version'] ?? 'Unknown';
            }
        }
        
        return 'Unknown';
    }
    
    /**
     * Get singleton instance.
     *
     * @since 1.0.0
     * @return MT_Invoice_Connector
     */
    public static function get_instance() {
        static $instance = null;
        if ( null === $instance ) {
            $instance = new self();
        }
        return $instance;
    }
    
    /**
     * Get order invoice data.
     *
     * @since 1.0.0
     * @param int $order_id Order ID.
     * @return array Invoice data.
     */
    public function get_order_invoice_data( $order_id ) {
        $order = wc_get_order( $order_id );
        if ( ! $order ) {
            return array();
        }
        
        $invoice_data = $this->get_invoice_data( $order );
        if ( ! $invoice_data ) {
            // Return minimal default data
            return array(
                'invoice_number' => $order->get_order_number(),
                'invoice_date' => $order->get_date_created()->format( 'Y-m-d' ),
                'invoice_url' => '',
                'customer_data' => $this->get_customer_data_from_order( $order ),
                'order_items' => $this->get_order_items_from_order( $order ),
                'totals' => $this->get_totals_from_order( $order )
            );
        }
        
        return $invoice_data;
    }
}