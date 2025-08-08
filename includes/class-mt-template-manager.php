<?php
/**
 * Template Manager Class for MediaTronixs Integrated Labels
 *
 * Handles template loading, caching, and rendering for different label formats.
 *
 * @package MT_Integrated_Labels
 * @since   1.0.0
 */

// Exit if accessed directly.
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * MT_Template_Manager Class.
 *
 * Manages templates for integrated label generation.
 */
class MT_Template_Manager {

    /**
     * Template cache.
     *
     * @var array
     */
    private $cache = array();

    /**
     * Template directory path.
     *
     * @var string
     */
    private $template_dir;

    /**
     * Supported template formats.
     *
     * @var array
     */
    private $supported_formats = array( 'a4', '6x4', 's8', 's16' );

    /**
     * Constructor.
     *
     * @since 1.0.0
     */
    public function __construct() {
        $this->template_dir = MT_INTEGRATED_LABELS_TEMPLATES_DIR;
        $this->init_hooks();
        $this->register_templates();
    }

    /**
     * Initialize WordPress hooks.
     *
     * @since 1.0.0
     */
    private function init_hooks() {
        add_action( 'init', array( $this, 'flush_template_cache' ) );
        add_filter( 'mt_integrated_labels_template_data', array( $this, 'filter_template_data' ), 10, 3 );
    }

    /**
     * Register templates with WordPress.
     *
     * @since 1.0.0
     */
    public function register_templates() {
        foreach ( $this->supported_formats as $format ) {
            try {
                $this->load_template_to_cache( $format );
            } catch ( Exception $e ) {
                $this->log( 'error', 'Failed to register template: ' . $format . ' - ' . $e->getMessage() );
            }
        }
    }

    /**
     * Load template file into cache.
     *
     * @since 1.0.0
     * @param string $format Template format.
     * @throws Exception If template file not found or invalid format.
     */
    private function load_template_to_cache( $format ) {
        if ( ! in_array( $format, $this->supported_formats, true ) ) {
            throw new InvalidArgumentException( "Unsupported template format: {$format}" );
        }

        $template_path = $this->get_template_path( $format );
        
        if ( ! file_exists( $template_path ) ) {
            // Try to create default template if it doesn't exist
            $this->create_default_template( $format );
        }

        if ( ! file_exists( $template_path ) ) {
            throw new RuntimeException( "Template file not found: {$template_path}" );
        }

        // Load template with output buffering to capture any PHP output
        ob_start();
        error_log("MT Loading template: " . $template_path); include $template_path;
        $template_content = ob_get_clean();

        if ( false === $template_content ) {
            throw new RuntimeException( "Failed to load template: {$template_path}" );
        }

        $this->cache[ $format ] = $template_content;
        $this->log( 'info', "Template loaded and cached: {$format}" );
    }

    /**
     * Get template file path for a given format.
     *
     * @since 1.0.0
     * @param string $format Template format.
     * @return string Template file path.
     */
    private function get_template_path( $format ) {
        $template_name = $this->get_template_filename( $format );
        return $this->template_dir . $template_name;
    }

    /**
     * Get template filename for a given format.
     *
     * @since 1.0.0
     * @param string $format Template format.
     * @return string Template filename.
     */
    private function get_template_filename( $format ) {
        $format = sanitize_file_name( $format );
        return "integrated-label-{$format}.php";
    }

    /**
     * Render template with provided data.
     *
     * @since 1.0.0
     * @param string $format      Template format (a4, 6x4, s8, s16).
     * @param array  $template_data Template data including order, DHL, and invoice data.
     * @return string|false Rendered template HTML or false on failure.
     */
    public function render_template( $format, $template_data = array() ) {
        try {
            if ( ! in_array( $format, $this->supported_formats, true ) ) {
                throw new InvalidArgumentException( "Unsupported template format: {$format}" );
            }

            // Validate template data
            $this->validate_template_data( $template_data );

            // Get template path
            $template_path = $this->get_template_path( $format );
            if ( ! file_exists( $template_path ) ) {
                throw new RuntimeException( "Template file not found: {$template_path}" );
            }

            // Prepare template variables
            $variables = $this->prepare_template_variables( $template_data );

            // Extract variables for use in template
            extract( $variables );

            // Load template with output buffering
            ob_start();
            error_log("MT Loading template: " . $template_path); include $template_path;
            $rendered_html = ob_get_clean();

            if ( false === $rendered_html ) {
                throw new RuntimeException( "Failed to render template: {$format}" );
            }

            // Apply post-processing filters
            $rendered_html = apply_filters( 'mt_integrated_labels_rendered_template', $rendered_html, $format, $template_data );

            $this->log( 'info', "Template rendered successfully: {$format}" );

            return $rendered_html;

        } catch ( Exception $e ) {
            $this->log( 'error', 'Template rendering failed: ' . $e->getMessage() );
            return false;
        }
    }

    /**
     * Get template content from cache or load it.
     *
     * @since 1.0.0
     * @param string $format Template format.
     * @return string Template content.
     * @throws Exception If template cannot be loaded.
     */
    private function get_template_content( $format ) {
        if ( ! isset( $this->cache[ $format ] ) ) {
            $this->load_template_to_cache( $format );
        }

        if ( ! isset( $this->cache[ $format ] ) ) {
            throw new RuntimeException( "Failed to load template content for format: {$format}" );
        }

        return $this->cache[ $format ];
    }

    /**
     * Validate template data structure.
     *
     * @since 1.0.0
     * @param array $template_data Template data to validate.
     * @throws InvalidArgumentException If data structure is invalid.
     */
    private function validate_template_data( $template_data ) {
        if ( ! is_array( $template_data ) ) {
            throw new InvalidArgumentException( 'Template data must be an array.' );
        }

        $required_keys = array( 'order', 'dhl_data', 'invoice_data' );
        foreach ( $required_keys as $key ) {
            if ( ! isset( $template_data[ $key ] ) ) {
                throw new InvalidArgumentException( "Missing required template data key: {$key}" );
            }
        }

        // Validate order object
        if ( ! is_a( $template_data['order'], 'WC_Order' ) ) {
            throw new InvalidArgumentException( 'Order must be a valid WC_Order object.' );
        }

        // Validate data arrays
        if ( ! is_array( $template_data['dhl_data'] ) || ! is_array( $template_data['invoice_data'] ) ) {
            throw new InvalidArgumentException( 'DHL and invoice data must be arrays.' );
        }
    }

    /**
     * Prepare template variables from provided data.
     *
     * @since 1.0.0
     * @param array $template_data Template data.
     * @return array Prepared variables for template substitution.
     */
    private function prepare_template_variables( $template_data ) {
        $order = $template_data['order'];
        $dhl_data = $template_data['dhl_data'];
        $invoice_data = $template_data['invoice_data'];

        $variables = array(
            // Order variables
            'order_id'           => $order->get_id(),
            'order_number'       => $order->get_order_number(),
            'order_date'         => $order->get_date_created()->format( 'Y-m-d' ),
            'order_time'         => $order->get_date_created()->format( 'H:i:s' ),
            'order_status'       => $order->get_status(),
            'order_total'        => $order->get_formatted_order_total(),
            'order_currency'     => $order->get_currency(),
            'payment_method'     => $order->get_payment_method_title(),

            // Customer variables
            'customer_first_name'     => $order->get_billing_first_name(),
            'customer_last_name'      => $order->get_billing_last_name(),
            'customer_company'        => $order->get_billing_company(),
            'customer_email'          => $order->get_billing_email(),
            'customer_phone'          => $order->get_billing_phone(),

            // Billing address variables
            'billing_address_1'       => $order->get_billing_address_1(),
            'billing_address_2'       => $order->get_billing_address_2(),
            'billing_city'            => $order->get_billing_city(),
            'billing_state'           => $order->get_billing_state(),
            'billing_postcode'        => $order->get_billing_postcode(),
            'billing_country'         => $order->get_billing_country(),

            // Shipping address variables
            'shipping_first_name'     => $order->get_shipping_first_name(),
            'shipping_last_name'      => $order->get_shipping_last_name(),
            'shipping_company'        => $order->get_shipping_company(),
            'shipping_address_1'      => $order->get_shipping_address_1(),
            'shipping_address_2'      => $order->get_shipping_address_2(),
            'shipping_city'           => $order->get_shipping_city(),
            'shipping_state'          => $order->get_shipping_state(),
            'shipping_postcode'       => $order->get_shipping_postcode(),
            'shipping_country'        => $order->get_shipping_country(),

            // DHL variables
            'dhl_tracking_number'     => $dhl_data['tracking_number'] ?? '',
            'dhl_service_type'        => $dhl_data['service_type'] ?? '',
            'dhl_barcode_data'        => $dhl_data['barcode_data'] ?? '',
            'dhl_label_url'           => $dhl_data['label_url'] ?? '',
            'dhl_delivery_date'       => $dhl_data['delivery_date'] ?? '',
            'dhl_shipping_cost'       => $dhl_data['shipping_cost'] ?? '',

            // Invoice variables
            'invoice_number'          => $invoice_data['invoice_number'] ?? '',
            'invoice_date'            => $invoice_data['invoice_date'] ?? '',
            'invoice_url'             => $invoice_data['invoice_url'] ?? '',

            // Company/branding variables
            'company_name'            => get_option( 'blogname' ),
            'company_logo'            => mt_integrated_labels_get_option( 'company_logo', '' ),
            'company_address'         => get_option( 'woocommerce_store_address', '21 Cambridge Road' ),
            'company_city'            => get_option( 'woocommerce_store_city', 'North Harrow, London' ),
            'company_postcode'        => get_option( 'woocommerce_store_postcode', 'HA2 7LA' ),
            'company_country'         => 'United Kingdom (UK)',
            'company_email'           => get_option( 'admin_email' ),
            'company_phone'           => get_option( 'woocommerce_store_phone' ),
            
            // Additional variables for packing slip
            'billing_name'            => $order->get_billing_first_name() . ' ' . $order->get_billing_last_name(),
            'shipping_name'           => $order->get_shipping_first_name() . ' ' . $order->get_shipping_last_name(),
            'billing_phone'           => $order->get_billing_phone(),
            'total_weight'            => $this->calculate_total_weight( $order ),

            // Current date/time
            'current_date'            => current_time( 'Y-m-d' ),
            'current_time'            => current_time( 'H:i:s' ),
            'current_datetime'        => current_time( 'Y-m-d H:i:s' ),
            
            // Customer note
            'customer_note'           => $order->get_customer_note()
        );

        // Add order items as structured data
        $variables['order_items'] = $this->prepare_order_items( $order );

        // Add totals breakdown
        $variables['order_totals'] = $this->prepare_order_totals( $order );

        // Merge with additional invoice and DHL data
        $variables = array_merge( $variables, $dhl_data, $invoice_data );

        // Apply filters to allow customization
        return apply_filters( 'mt_integrated_labels_template_variables', $variables, $template_data );
    }

    /**
     * Prepare order items for template use.
     *
     * @since 1.0.0
     * @param WC_Order $order Order object.
     * @return array Formatted order items.
     */
    private function prepare_order_items( $order ) {
        $items = array();

        foreach ( $order->get_items() as $item_id => $item ) {
            $product = $item->get_product();
            
            // Calculate unit price
            $unit_price = $item->get_subtotal() / $item->get_quantity();
            
            // Get product image
            $image_url = '';
            if ( $product ) {
                $image_id = $product->get_image_id();
                if ( $image_id ) {
                    $image_url = wp_get_attachment_image_url( $image_id, 'thumbnail' );
                }
            }
            
            $items[] = array(
                'name'          => $item->get_name(),
                'quantity'      => $item->get_quantity(),
                'price'         => wc_price( $unit_price ),
                'total'         => $item->get_total(),
                'sku'           => $product ? $product->get_sku() : '',
                'weight'        => $product ? $product->get_weight() : '',
                'dimensions'    => $product ? sprintf( '%s x %s x %s', 
                    $product->get_length(), 
                    $product->get_width(), 
                    $product->get_height() 
                ) : '',
                'meta_data'     => $item->get_formatted_meta_data( '_', true ),
                'image_url'     => $image_url
            );
        }

        return $items;
    }

    /**
     * Prepare order totals for template use.
     *
     * @since 1.0.0
     * @param WC_Order $order Order object.
     * @return array Formatted order totals.
     */
    private function prepare_order_totals( $order ) {
        return array(
            'subtotal'          => wc_price( $order->get_subtotal() ),
            'discount_total'    => wc_price( $order->get_discount_total() ),
            'shipping_total'    => wc_price( $order->get_shipping_total() ),
            'tax_total'         => wc_price( $order->get_total_tax() ),
            'total'             => $order->get_formatted_order_total(),
            'currency_symbol'   => get_woocommerce_currency_symbol( $order->get_currency() )
        );
    }
    
    /**
     * Calculate total weight of order items.
     *
     * @since 1.0.0
     * @param WC_Order $order Order object.
     * @return float Total weight in kg.
     */
    private function calculate_total_weight( $order ) {
        $total_weight = 0;
        
        foreach ( $order->get_items() as $item ) {
            $product = $item->get_product();
            if ( $product && $product->get_weight() ) {
                // Weight is typically in grams in WooCommerce
                $item_weight = floatval( $product->get_weight() ) * $item->get_quantity();
                $total_weight += $item_weight;
            }
        }
        
        // Convert grams to kg
        return round( $total_weight / 1000, 2 );
    }

    /**
     * Substitute template variables in content.
     *
     * @since 1.0.0
     * @param string $content   Template content.
     * @param array  $variables Variables to substitute.
     * @return string Content with substituted variables.
     */
    private function substitute_template_variables( $content, $variables ) {
        foreach ( $variables as $key => $value ) {
            if ( is_array( $value ) ) {
                // Handle array variables (like order_items)
                $content = $this->substitute_array_variable( $content, $key, $value );
            } else {
                // Handle simple variables
                $placeholder = '{{' . $key . '}}';
                $content = str_replace( $placeholder, esc_html( $value ), $content );
            }
        }

        return $content;
    }

    /**
     * Substitute array variables in template content.
     *
     * @since 1.0.0
     * @param string $content Template content.
     * @param string $key     Variable key.
     * @param array  $value   Array value.
     * @return string Content with substituted array variables.
     */
    private function substitute_array_variable( $content, $key, $value ) {
        // Simple array handling - convert to JSON for basic display
        $placeholder = '{{' . $key . '}}';
        $json_value = wp_json_encode( $value, JSON_PRETTY_PRINT );
        return str_replace( $placeholder, esc_html( $json_value ), $content );
    }

    /**
     * Ensure responsive design for template output.
     *
     * @since 1.0.0
     * @param string $content Template content.
     * @param string $format  Template format.
     * @return string Content with responsive design elements.
     */
    private function ensure_responsive_design( $content, $format ) {
        $responsive_classes = array(
            'mt-integrated-label',
            'mt-label-' . $format,
            'mt-responsive-label'
        );

        $css_classes = implode( ' ', $responsive_classes );
        
        $wrapper = sprintf(
            '<div class="%s" data-format="%s">%s</div>',
            esc_attr( $css_classes ),
            esc_attr( $format ),
            $content
        );

        return $wrapper;
    }

    /**
     * Add custom template support.
     *
     * @since 1.0.0
     * @param string $format           Template format.
     * @param string $template_content Template content.
     * @return bool True on success, false on failure.
     */
    public function add_custom_template( $format, $template_content ) {
        try {
            if ( ! in_array( $format, $this->supported_formats, true ) ) {
                throw new InvalidArgumentException( "Unsupported template format: {$format}" );
            }

            if ( empty( $template_content ) ) {
                throw new InvalidArgumentException( 'Template content cannot be empty.' );
            }

            $this->cache[ $format ] = $template_content;
            $this->log( 'info', "Custom template added: {$format}" );

            return true;

        } catch ( Exception $e ) {
            $this->log( 'error', 'Failed to add custom template: ' . $e->getMessage() );
            return false;
        }
    }

    /**
     * Dynamic template selection based on order data.
     *
     * @since 1.0.0
     * @param array $template_data Template data including order information.
     * @return string Selected template format.
     */
    public function select_template_format( $template_data ) {
        $order = $template_data['order'] ?? null;
        
        if ( ! is_a( $order, 'WC_Order' ) ) {
            return mt_integrated_labels_get_option( 'default_template', 'a4' );
        }

        // Priority-based selection logic
        $order_total = $order->get_total();
        $shipping_country = $order->get_shipping_country();
        $order_meta = $order->get_meta( '_mt_preferred_label_format' );

        // Use order meta preference if set
        if ( ! empty( $order_meta ) && in_array( $order_meta, $this->supported_formats, true ) ) {
            return $order_meta;
        }

        // International orders get A4 format
        if ( 'GB' !== $shipping_country ) {
            return 'a4';
        }

        // High-value orders get A4 format
        if ( $order_total > 100 ) {
            return 'a4';
        }

        // Default selection from settings
        return mt_integrated_labels_get_option( 'default_template', '6x4' );
    }

    /**
     * Create default template if it doesn't exist.
     *
     * @since 1.0.0
     * @param string $format Template format.
     */
    private function create_default_template( $format ) {
        $template_path = $this->get_template_path( $format );
        $default_content = $this->get_default_template_content( $format );

        // Ensure template directory exists
        if ( ! file_exists( $this->template_dir ) ) {
            wp_mkdir_p( $this->template_dir );
        }

        // Write default template
        file_put_contents( $template_path, $default_content );
        $this->log( 'info', "Default template created: {$format}" );
    }

    /**
     * Get default template content for a format.
     *
     * @since 1.0.0
     * @param string $format Template format.
     * @return string Default template content.
     */
    private function get_default_template_content( $format ) {
        switch ( $format ) {
            case 'a4':
                return $this->get_default_a4_template();
            case '6x4':
                return $this->get_default_6x4_template();
            case 's8':
                return $this->get_default_s8_template();
            case 's16':
                return $this->get_default_s16_template();
            default:
                return '<div class="mt-label">Default template for ' . esc_html( $format ) . '</div>';
        }
    }

    /**
     * Get default A4 template content.
     *
     * @since 1.0.0
     * @return string A4 template content.
     */
    private function get_default_a4_template() {
        return '
        <div class="mt-a4-template">
            <div class="invoice-section">
                <h2>Invoice #{{invoice_number}}</h2>
                <p>Date: {{invoice_date}}</p>
                <p>Order: {{order_number}}</p>
                <div class="customer-info">
                    <h3>Bill To:</h3>
                    <p>{{customer_first_name}} {{customer_last_name}}</p>
                    <p>{{billing_address_1}}</p>
                    <p>{{billing_city}}, {{billing_postcode}}</p>
                </div>
                <div class="order-items">{{order_items}}</div>
                <div class="totals">Total: {{order_total}}</div>
            </div>
            <div class="shipping-section">
                <h3>Shipping Label</h3>
                <p>Tracking: {{dhl_tracking_number}}</p>
                <p>Service: {{dhl_service_type}}</p>
                <div class="shipping-address">
                    <h4>Ship To:</h4>
                    <p>{{shipping_first_name}} {{shipping_last_name}}</p>
                    <p>{{shipping_address_1}}</p>
                    <p>{{shipping_city}}, {{shipping_postcode}}</p>
                </div>
            </div>
        </div>';
    }

    /**
     * Get default 6x4 template content.
     *
     * @since 1.0.0
     * @return string 6x4 template content.
     */
    private function get_default_6x4_template() {
        return '
        <div class="mt-6x4-template">
            <div class="left-section">
                <h3>Invoice {{invoice_number}}</h3>
                <p>{{order_number}}</p>
                <p>{{customer_first_name}} {{customer_last_name}}</p>
                <p>Total: {{order_total}}</p>
            </div>
            <div class="right-section">
                <h3>{{dhl_service_type}}</h3>
                <p>{{dhl_tracking_number}}</p>
                <div class="ship-to">
                    <p>{{shipping_first_name}} {{shipping_last_name}}</p>
                    <p>{{shipping_address_1}}</p>
                    <p>{{shipping_city}} {{shipping_postcode}}</p>
                </div>
            </div>
        </div>';
    }

    /**
     * Get default S8 template content.
     *
     * @since 1.0.0
     * @return string S8 template content.
     */
    private function get_default_s8_template() {
        return '
        <div class="mt-s8-template">
            <div class="header">
                <span class="invoice">INV: {{invoice_number}}</span>
                <span class="order">ORD: {{order_number}}</span>
            </div>
            <div class="customer">
                <p>{{customer_first_name}} {{customer_last_name}}</p>
                <p>{{shipping_address_1}}</p>
                <p>{{shipping_city}} {{shipping_postcode}}</p>
            </div>
            <div class="tracking">
                <p>{{dhl_tracking_number}}</p>
                <p>{{dhl_service_type}}</p>
            </div>
            <div class="total">{{order_total}}</div>
        </div>';
    }

    /**
     * Get default S16 template content.
     *
     * @since 1.0.0
     * @return string S16 template content.
     */
    private function get_default_s16_template() {
        return '
        <div class="mt-s16-template">
            <div class="top-section">
                <div class="invoice-header">
                    <h2>Invoice #{{invoice_number}}</h2>
                    <p>Order: {{order_number}} | Date: {{invoice_date}}</p>
                </div>
                <div class="customer-section">
                    <div class="billing">
                        <h4>Bill To:</h4>
                        <p>{{customer_first_name}} {{customer_last_name}}</p>
                        <p>{{billing_address_1}}</p>
                        <p>{{billing_city}}, {{billing_postcode}}</p>
                    </div>
                    <div class="shipping">
                        <h4>Ship To:</h4>
                        <p>{{shipping_first_name}} {{shipping_last_name}}</p>
                        <p>{{shipping_address_1}}</p>
                        <p>{{shipping_city}}, {{shipping_postcode}}</p>
                    </div>
                </div>
                <div class="order-details">
                    <p>Items: {{order_items}}</p>
                    <p class="total">Total: {{order_total}}</p>
                </div>
            </div>
            <div class="bottom-section">
                <div class="shipping-label">
                    <h3>{{dhl_service_type}}</h3>
                    <p>Tracking: {{dhl_tracking_number}}</p>
                    <div class="barcode">{{dhl_barcode_data}}</div>
                </div>
            </div>
        </div>';
    }

    /**
     * Optimize template performance.
     *
     * @since 1.0.0
     */
    public function optimize_performance() {
        try {
            foreach ( $this->cache as $format => $template ) {
                $this->cache[ $format ] = $this->minify_html( $template );
            }
            $this->log( 'info', 'Template performance optimization completed.' );
        } catch ( Exception $e ) {
            $this->log( 'error', 'Template optimization failed: ' . $e->getMessage() );
        }
    }

    /**
     * Minify HTML content.
     *
     * @since 1.0.0
     * @param string $html HTML content.
     * @return string Minified HTML.
     */
    private function minify_html( $html ) {
        // Remove comments
        $html = preg_replace( '/<!--.*?-->/s', '', $html );
        
        // Remove whitespace between tags
        $html = preg_replace( '/>\s+</', '><', $html );
        
        // Remove leading/trailing whitespace
        $html = trim( $html );
        
        return $html;
    }

    /**
     * Flush template cache.
     *
     * @since 1.0.0
     */
    public function flush_template_cache() {
        if ( isset( $_GET['mt_flush_template_cache'] ) && current_user_can( 'manage_options' ) ) {
            $this->cache = array();
            $this->log( 'info', 'Template cache flushed.' );
        }
    }

    /**
     * Filter template data before rendering.
     *
     * @since 1.0.0
     * @param array  $data    Template data.
     * @param string $format  Template format.
     * @param array  $context Additional context.
     * @return array Filtered template data.
     */
    public function filter_template_data( $data, $format, $context ) {
        // Allow plugins to modify template data
        return $data;
    }

    /**
     * Get supported template formats.
     *
     * @since 1.0.0
     * @return array Supported formats.
     */
    public function get_supported_formats() {
        return $this->supported_formats;
    }

    /**
     * Check if template format is supported.
     *
     * @since 1.0.0
     * @param string $format Template format.
     * @return bool True if supported, false otherwise.
     */
    public function is_format_supported( $format ) {
        return in_array( $format, $this->supported_formats, true );
    }

    /**
     * Log messages with context.
     *
     * @since 1.0.0
     * @param string $level   Log level.
     * @param string $message Log message.
     */
    private function log( $level, $message ) {
        if ( function_exists( 'mt_integrated_labels_log' ) ) {
            mt_integrated_labels_log( 0, 'template', $level, $message );
        }
    }
    
    /**
     * Render integrated label for an order.
     *
     * @since 1.0.0
     * @param int    $order_id Order ID.
     * @param string $template Template format.
     * @return string|false Rendered HTML or false on failure.
     */
    public function render_integrated_label( $order_id, $template = 'a4' ) {
        try {
            // Get order
            $order = wc_get_order( $order_id );
            if ( ! $order ) {
                throw new Exception( "Order #{$order_id} not found." );
            }
            
            // Get DHL data
            $dhl_connector = MT_DHL_Connector::get_instance();
            $dhl_data = $dhl_connector->get_order_label_data( $order_id );
            
            // Get invoice data
            $invoice_connector = MT_Invoice_Connector::get_instance();
            $invoice_data = $invoice_connector->get_order_invoice_data( $order_id );
            
            // Prepare template data
            $template_data = array(
                'order' => $order,
                'dhl_data' => $dhl_data ?: array(),
                'invoice_data' => $invoice_data ?: array()
            );
            
            // Render template
            return $this->render_template( $template, $template_data );
            
        } catch ( Exception $e ) {
            $this->log( 'error', 'Failed to render integrated label: ' . $e->getMessage() );
            return false;
        }
    }
}