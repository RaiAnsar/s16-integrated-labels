<?php
/**
 * Main plugin class for MediaTronixs Integrated Labels
 *
 * @package MT_Integrated_Labels
 * @since 1.0.0
 */

// Exit if accessed directly.
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Main MT_Integrated_Labels class.
 */
class MT_Integrated_Labels {

    /**
     * Single instance of the class.
     *
     * @var MT_Integrated_Labels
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
     * @return MT_Integrated_Labels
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
        add_action( 'init', array( $this, 'init' ) );
        add_action( 'woocommerce_loaded', array( $this, 'woocommerce_loaded' ) );
    }

    /**
     * Initialize the plugin.
     */
    public function init() {
        // Load components
        $this->load_components();
        
        // Initialize admin interface if in admin
        if ( is_admin() ) {
            MT_Admin_Interface::get_instance();
        }
    }

    /**
     * Initialize WooCommerce integration.
     */
    public function woocommerce_loaded() {
        // Initialize DHL connector
        if ( $this->is_dhl_plugin_active() ) {
            MT_DHL_Connector::get_instance();
        }

        // Initialize invoice connector
        if ( $this->is_webtoffee_plugin_active() ) {
            MT_Invoice_Connector::get_instance();
        }
    }
    
    /**
     * Check if DHL for WooCommerce plugin is active.
     *
     * @return bool
     */
    private function is_dhl_plugin_active() {
        // Check multiple indicators for DHL plugin
        return class_exists( 'PR_DHL_WC' ) 
            || class_exists( 'PR_Shipping_DHL' ) 
            || defined( 'PR_DHL_PLUGIN_DIR_URL' )
            || defined( 'PR_DHL_VERSION' );
    }
    
    /**
     * Check if WebToffee Invoice plugin is active.
     *
     * @return bool
     */
    private function is_webtoffee_plugin_active() {
        // Check multiple indicators for WebToffee plugin
        $checks = array(
            defined( 'WT_PKLIST_INVOICE_ADDON_VERSION' ),
            defined( 'WF_PKLIST_VERSION' ),
            defined( 'WT_PKLIST_VERSION' ),
            class_exists( 'Wf_Woocommerce_Packing_List' ),
            class_exists( 'Wt_Pklist_Common' ),
            class_exists( 'Wf_Woocommerce_Packing_List_Invoice' )
        );
        
        // Return true if any check passes
        return in_array( true, $checks, true );
    }

    /**
     * Load plugin components.
     */
    private function load_components() {
        // Template manager - not a singleton
        new MT_Template_Manager();
        
        // PDF generator - not a singleton
        new MT_PDF_Generator();
        
        // Settings - singleton
        MT_Integrated_Labels_Settings::get_instance();
    }

    /**
     * Get plugin version.
     *
     * @return string
     */
    public function get_version() {
        return MT_INTEGRATED_LABELS_VERSION;
    }

    /**
     * Get plugin path.
     *
     * @return string
     */
    public function get_plugin_path() {
        return MT_INTEGRATED_LABELS_PLUGIN_DIR;
    }

    /**
     * Get plugin URL.
     *
     * @return string
     */
    public function get_plugin_url() {
        return MT_INTEGRATED_LABELS_PLUGIN_URL;
    }
    
    /**
     * Generate integrated label for an order.
     *
     * @param int    $order_id Order ID.
     * @param string $template Template type.
     * @return array|false Result array or false on failure.
     */
    public function generate_integrated_label( $order_id, $template = 'a4' ) {
        // Use HPOS-compatible method to get order
        $order = wc_get_order( $order_id );
        if ( ! $order ) {
            return false;
        }
        
        // Get template manager and generate label
        $template_manager = new MT_Template_Manager();
        $html_content = $template_manager->render_integrated_label( $order_id, $template );
        
        if ( ! $html_content ) {
            return false;
        }
        
        // Generate PDF
        $pdf_generator = new MT_PDF_Generator();
        $options = array(
            'template' => $template,
            'order_id' => $order_id,
            'quality' => MT_Integrated_Labels_Settings::get_instance()->get_setting( 'pdf_quality', 'high' )
        );
        
        $result = $pdf_generator->generate_pdf( $html_content, $options );
        
        if ( $result ) {
            // Update order meta using HPOS-compatible method
            $order->update_meta_data( '_mt_integrated_label_generated', current_time( 'mysql' ) );
            $order->update_meta_data( '_mt_integrated_label_format', $template );
            $order->save();
        }
        
        return $result;
    }
}