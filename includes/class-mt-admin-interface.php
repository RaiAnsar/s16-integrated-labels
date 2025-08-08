<?php
/**
 * Admin Interface Class for MediaTronixs Integrated Labels
 *
 * Handles WordPress admin interface integration and WooCommerce order management.
 *
 * @package MT_Integrated_Labels
 * @since   1.0.0
 */

// Exit if accessed directly.
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * MT_Admin_Interface Class.
 *
 * Manages admin interface for integrated label generation.
 */
class MT_Admin_Interface {

    /**
     * Single instance of the class.
     *
     * @var MT_Admin_Interface|null
     */
    private static $instance = null;

    /**
     * Plugin slug for menu and settings.
     *
     * @var string
     */
    private $plugin_slug = 'mt-integrated-labels';

    /**
     * Required capability to access plugin features.
     *
     * @var string
     */
    private $capability = 'edit_shop_orders';

    /**
     * Constructor.
     *
     * @since 1.0.0
     */
    private function __construct() {
        $this->init_hooks();
    }

    /**
     * Get class instance.
     *
     * @return MT_Admin_Interface
     */
    public static function get_instance() {
        if ( null === self::$instance ) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    /**
     * Initialize WordPress hooks.
     *
     * @since 1.0.0
     */
    private function init_hooks() {
        // Admin menu and pages
        add_action( 'admin_menu', array( $this, 'add_admin_menu' ) );
        add_action( 'admin_init', array( $this, 'register_settings' ) );

        // WooCommerce order integration
        // Commented out to avoid duplicate buttons - using column buttons instead
        // add_action( 'woocommerce_admin_order_actions_end', array( $this, 'add_order_action_buttons' ) );
        add_filter( 'woocommerce_admin_order_actions', array( $this, 'add_order_actions' ) );
        add_action( 'woocommerce_process_shop_order_meta', array( $this, 'process_order_actions' ), 50, 2 );

        // WooCommerce bulk actions integration - Support both legacy and HPOS
        add_filter( 'bulk_actions-edit-shop_order', array( $this, 'add_bulk_actions' ), 20 );
        add_filter( 'bulk_actions-woocommerce_page_wc-orders', array( $this, 'add_bulk_actions' ), 20 );
        add_filter( 'handle_bulk_actions-edit-shop_order', array( $this, 'handle_bulk_actions' ), 20, 3 );
        add_filter( 'handle_bulk_actions-woocommerce_page_wc-orders', array( $this, 'handle_bulk_actions' ), 20, 3 );
        add_action( 'admin_notices', array( $this, 'bulk_action_admin_notice' ) );

        // Admin scripts and styles
        add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_admin_assets' ) );

        // AJAX handlers with enhanced security
        add_action( 'wp_ajax_mt_generate_integrated_label', array( $this, 'ajax_generate_label' ) );
        add_action( 'wp_ajax_mt_bulk_generate_labels', array( $this, 'ajax_bulk_generate_labels' ) );
        add_action( 'wp_ajax_mt_get_label_status', array( $this, 'ajax_get_label_status' ) );
        add_action( 'wp_ajax_mt_clear_cache', array( $this, 'ajax_clear_cache' ) );
        add_action( 'wp_ajax_mt_download_bulk_labels', array( $this, 'ajax_download_bulk_labels' ) );

        // Admin notices
        add_action( 'admin_notices', array( $this, 'show_admin_notices' ) );

        // Order list customization - Support both legacy and HPOS
        add_filter( 'manage_edit-shop_order_columns', array( $this, 'add_order_list_column' ) );
        add_filter( 'manage_woocommerce_page_wc-orders_columns', array( $this, 'add_order_list_column' ) );
        add_action( 'manage_shop_order_posts_custom_column', array( $this, 'populate_order_list_column' ), 10, 2 );
        add_action( 'manage_woocommerce_page_wc-orders_custom_column', array( $this, 'populate_order_list_column' ), 10, 2 );
    }

    /**
     * Add admin menu pages.
     *
     * @since 1.0.0
     */
    public function add_admin_menu() {
        // Single main page with tabs
        add_submenu_page(
            'woocommerce',
            __( 'Integrated Labels', 'mt-integrated-labels' ),
            __( 'Integrated Labels', 'mt-integrated-labels' ),
            $this->capability,
            $this->plugin_slug,
            array( $this, 'render_main_page' )
        );
    }

    /**
     * Register plugin settings.
     *
     * @since 1.0.0
     */
    public function register_settings() {
        register_setting(
            $this->plugin_slug . '_settings',
            'mt_integrated_labels_options',
            array( $this, 'sanitize_settings' )
        );

        // General settings section
        add_settings_section(
            'general_settings',
            __( 'General Settings', 'mt-integrated-labels' ),
            array( $this, 'general_settings_callback' ),
            $this->plugin_slug
        );

        // Template settings
        add_settings_field(
            'default_template',
            __( 'Default Template', 'mt-integrated-labels' ),
            array( $this, 'default_template_callback' ),
            $this->plugin_slug,
            'general_settings'
        );

        add_settings_field(
            'auto_generate',
            __( 'Auto Generate Labels', 'mt-integrated-labels' ),
            array( $this, 'auto_generate_callback' ),
            $this->plugin_slug,
            'general_settings'
        );

        // PDF settings section
        add_settings_section(
            'pdf_settings',
            __( 'PDF Settings', 'mt-integrated-labels' ),
            array( $this, 'pdf_settings_callback' ),
            $this->plugin_slug
        );

        add_settings_field(
            'pdf_quality',
            __( 'PDF Quality', 'mt-integrated-labels' ),
            array( $this, 'pdf_quality_callback' ),
            $this->plugin_slug,
            'pdf_settings'
        );

        // Branding settings section
        add_settings_section(
            'branding_settings',
            __( 'Branding Settings', 'mt-integrated-labels' ),
            array( $this, 'branding_settings_callback' ),
            $this->plugin_slug
        );

        add_settings_field(
            'company_logo',
            __( 'Company Logo', 'mt-integrated-labels' ),
            array( $this, 'company_logo_callback' ),
            $this->plugin_slug,
            'branding_settings'
        );
    }

    /**
     * Enqueue admin assets.
     *
     * @since 1.0.0
     * @param string $hook_suffix Current admin page.
     */
    public function enqueue_admin_assets( $hook_suffix ) {
        // Only load on relevant pages
        if ( ! $this->is_plugin_page( $hook_suffix ) ) {
            return;
        }

        // Enqueue scripts
        wp_enqueue_script(
            'mt-integrated-labels-admin',
            MT_INTEGRATED_LABELS_ASSETS_URL . 'js/admin-scripts.js',
            array( 'jquery', 'wp-util' ),
            MT_INTEGRATED_LABELS_VERSION,
            true
        );

        // Enqueue styles
        wp_enqueue_style(
            'mt-integrated-labels-admin',
            MT_INTEGRATED_LABELS_ASSETS_URL . 'css/admin-styles.css',
            array(),
            MT_INTEGRATED_LABELS_VERSION
        );

        // Localize script
        wp_localize_script( 'mt-integrated-labels-admin', 'mtIntegratedLabels', array(
            'ajaxurl'    => admin_url( 'admin-ajax.php' ),
            'nonce'      => wp_create_nonce( 'mt_integrated_labels_nonce' ),
            'strings'    => array(
                'generating'       => __( 'Generating label...', 'mt-integrated-labels' ),
                'success'          => __( 'Label generated successfully!', 'mt-integrated-labels' ),
                'error'            => __( 'Error generating label.', 'mt-integrated-labels' ),
                'bulk_processing'  => __( 'Processing bulk labels...', 'mt-integrated-labels' ),
                'bulk_complete'    => __( 'Bulk processing completed.', 'mt-integrated-labels' ),
                'confirm_cache'    => __( 'Are you sure you want to clear the cache?', 'mt-integrated-labels' ),
                'cache_cleared'    => __( 'Cache cleared successfully.', 'mt-integrated-labels' )
            ),
            'templates'  => array( 'a4', '6x4', 's8', 's16' ),
            'debug'      => defined( 'WP_DEBUG' ) && WP_DEBUG
        ) );
    }

    /**
     * Check if current page is a plugin page.
     *
     * @since 1.0.0
     * @param string $hook_suffix Hook suffix.
     * @return bool True if plugin page, false otherwise.
     */
    private function is_plugin_page( $hook_suffix ) {
        $plugin_pages = array(
            'woocommerce_page_' . $this->plugin_slug,
            'woocommerce_page_' . $this->plugin_slug . '-bulk',
            'woocommerce_page_' . $this->plugin_slug . '-logs',
            'post.php',
            'edit.php'
        );

        if ( in_array( $hook_suffix, $plugin_pages, true ) ) {
            return true;
        }

        // Check if editing WooCommerce orders
        if ( 'post.php' === $hook_suffix || 'edit.php' === $hook_suffix ) {
            $screen = get_current_screen();
            return $screen && 'shop_order' === $screen->post_type;
        }

        return false;
    }

    /**
     * Add order action buttons to WooCommerce order admin.
     *
     * @since 1.0.0
     * @param WC_Order $order Order object.
     */
    public function add_order_action_buttons( $order ) {
        if ( ! $this->can_generate_label( $order ) ) {
            return;
        }

        echo '<div class="mt-integrated-labels-actions">';
        
        foreach ( array( 'a4', '6x4', 's8' ) as $template ) {
            printf(
                '<button type="button" class="button mt-generate-label" data-order-id="%d" data-template="%s">%s</button>',
                esc_attr( $order->get_id() ),
                esc_attr( $template ),
                esc_html( sprintf( __( 'Generate %s Label', 'mt-integrated-labels' ), strtoupper( $template ) ) )
            );
        }

        echo '</div>';
    }

    /**
     * Add order actions to dropdown.
     *
     * @since 1.0.0
     * @param array $actions Existing actions.
     * @return array Modified actions.
     */
    public function add_order_actions( $actions ) {
        $actions['mt_generate_a4_label'] = __( 'Generate A4 Integrated Label', 'mt-integrated-labels' );
        $actions['mt_generate_6x4_label'] = __( 'Generate 6x4 Integrated Label', 'mt-integrated-labels' );
        $actions['mt_generate_s8_label'] = __( 'Generate S8 Integrated Label', 'mt-integrated-labels' );
        $actions['mt_generate_s16_label'] = __( 'Generate S16 Integrated Label', 'mt-integrated-labels' );

        return $actions;
    }

    /**
     * Process order actions.
     *
     * @since 1.0.0
     * @param int $order_id Order ID.
     * @param WC_Order $order Order object.
     */
    public function process_order_actions( $order_id, $order ) {
        $action = wc_clean( $_POST['wc_order_action'] ?? '' );

        if ( strpos( $action, 'mt_generate_' ) === 0 && strpos( $action, '_label' ) !== false ) {
            $template = str_replace( array( 'mt_generate_', '_label' ), '', $action );
            
            try {
                $result = MT_Integrated_Labels::get_instance()->generate_integrated_label( $order_id, $template );
                
                if ( $result ) {
                    $order->add_order_note( sprintf(
                        __( 'Integrated label generated: %s format', 'mt-integrated-labels' ),
                        strtoupper( $template )
                    ) );
                } else {
                    throw new Exception( __( 'Label generation failed', 'mt-integrated-labels' ) );
                }

            } catch ( Exception $e ) {
                $order->add_order_note( sprintf(
                    __( 'Label generation failed: %s', 'mt-integrated-labels' ),
                    $e->getMessage()
                ) );
            }
        }
    }

    /**
     * Add column to order list.
     *
     * @since 1.0.0
     * @param array $columns Existing columns.
     * @return array Modified columns.
     */
    public function add_order_list_column( $columns ) {
        $columns['mt_integrated_labels'] = __( 'Labels', 'mt-integrated-labels' );
        return $columns;
    }

    /**
     * Populate order list column.
     *
     * @since 1.0.0
     * @param string $column Column name.
     * @param int    $order_id Order ID.
     */
    public function populate_order_list_column( $column, $order_id ) {
        if ( 'mt_integrated_labels' === $column ) {
            $order = wc_get_order( $order_id );
            
            if ( $this->can_generate_label( $order ) ) {
                $settings = MT_Integrated_Labels_Settings::get_instance()->get_settings();
                echo '<div class="mt-label-actions">';
                
                if ( 'yes' === $settings['enable_a4'] ) {
                    printf(
                        '<button class="button button-small mt-generate-label" data-order-id="%d" data-template="a4">A4</button>',
                        esc_attr( $order_id )
                    );
                }
                
                if ( 'yes' === $settings['enable_6x4'] ) {
                    printf(
                        '<button class="button button-small mt-generate-label" data-order-id="%d" data-template="6x4">6×4</button>',
                        esc_attr( $order_id )
                    );
                }
                
                if ( 'yes' === $settings['enable_s8'] ) {
                    printf(
                        '<button class="button button-small mt-generate-label" data-order-id="%d" data-template="s8">S8</button>',
                        esc_attr( $order_id )
                    );
                }
                
                if ( 'yes' === $settings['enable_s16'] ) {
                    printf(
                        '<button class="button button-small mt-generate-label" data-order-id="%d" data-template="s16">S16</button>',
                        esc_attr( $order_id )
                    );
                }
                
                echo '</div>';
            } else {
                echo '<span class="mt-label-status">' . esc_html__( 'Not ready', 'mt-integrated-labels' ) . '</span>';
            }
        }
    }

    /**
     * Check if label can be generated for order.
     *
     * @since 1.0.0
     * @param WC_Order $order Order object.
     * @return bool True if label can be generated, false otherwise.
     */
    private function can_generate_label( $order ) {
        if ( ! is_a( $order, 'WC_Order' ) ) {
            return false;
        }

        // Check order status
        $allowed_statuses = array( 'processing', 'completed', 'shipped' );
        if ( ! in_array( $order->get_status(), $allowed_statuses, true ) ) {
            return false;
        }

        // Check shipping address
        if ( empty( $order->get_shipping_address_1() ) ) {
            return false;
        }

        return true;
    }

    /**
     * AJAX handler for generating integrated labels.
     *
     * @since 1.0.0
     */
    public function ajax_generate_label() {
        // Enhanced security checks
        if ( ! wp_doing_ajax() ) {
            wp_die( 'Direct access not allowed.' );
        }
        
        // Verify nonce with proper error handling
        if ( ! isset( $_POST['nonce'] ) || ! wp_verify_nonce( $_POST['nonce'], 'mt_integrated_labels_nonce' ) ) {
            wp_send_json_error( array( 'message' => __( 'Security check failed.', 'mt-integrated-labels' ) ) );
        }

        // Verify user capabilities
        if ( ! current_user_can( $this->capability ) ) {
            wp_send_json_error( array( 'message' => __( 'Insufficient permissions.', 'mt-integrated-labels' ) ) );
        }

        // Validate and sanitize input with PHP 8.3 null coalescing
        $order_id = isset( $_POST['order_id'] ) ? absint( $_POST['order_id'] ) : 0;
        $template = isset( $_POST['template'] ) ? sanitize_key( $_POST['template'] ) : 'a4';
        
        // Additional validation
        if ( ! $order_id ) {
            wp_send_json_error( array( 'message' => __( 'Invalid order ID.', 'mt-integrated-labels' ) ) );
        }
        
        // Validate template type
        $allowed_templates = array( 'a4', '6x4', 's8', 's16' );
        if ( ! in_array( $template, $allowed_templates, true ) ) {
            $template = 'a4';
        }
        
        // Check if order exists and user can access it
        $order = wc_get_order( $order_id );
        if ( ! $order ) {
            wp_send_json_error( array( 'message' => __( 'Order not found.', 'mt-integrated-labels' ) ) );
        }
        
        // Additional permission check for order access
        if ( ! current_user_can( 'edit_shop_order', $order_id ) ) {
            wp_send_json_error( array( 'message' => __( 'You do not have permission to access this order.', 'mt-integrated-labels' ) ) );
        }

        try {
            $result = MT_Integrated_Labels::get_instance()->generate_integrated_label( $order_id, $template );
            
            if ( $result && isset( $result['url'] ) && isset( $result['filename'] ) ) {
                // Sanitize output
                wp_send_json_success( array(
                    'message'      => __( 'Label generated successfully!', 'mt-integrated-labels' ),
                    'download_url' => esc_url( $result['url'] ),
                    'filename'     => sanitize_file_name( $result['filename'] )
                ) );
            } else {
                wp_send_json_error( array( 'message' => __( 'Failed to generate label. Please check order data and try again.', 'mt-integrated-labels' ) ) );
            }

        } catch ( Exception $e ) {
            // Log the error for debugging
            error_log( 'MT Integrated Labels Error: ' . $e->getMessage() );
            wp_send_json_error( array( 'message' => __( 'An error occurred while generating the label. Please check order data and try again.', 'mt-integrated-labels' ) ) );
        }
    }

    /**
     * AJAX handler for bulk label generation.
     *
     * @since 1.0.0
     */
    public function ajax_bulk_generate_labels() {
        // Enhanced security checks
        if ( ! wp_doing_ajax() ) {
            wp_die( 'Direct access not allowed.' );
        }
        
        // Verify nonce
        if ( ! isset( $_POST['nonce'] ) || ! wp_verify_nonce( $_POST['nonce'], 'mt_integrated_labels_nonce' ) ) {
            wp_send_json_error( array( 'message' => __( 'Security check failed.', 'mt-integrated-labels' ) ) );
        }

        // Verify user capabilities
        if ( ! current_user_can( $this->capability ) ) {
            wp_send_json_error( array( 'message' => __( 'Insufficient permissions.', 'mt-integrated-labels' ) ) );
        }

        // Validate and sanitize input
        $raw_order_ids = isset( $_POST['order_ids'] ) && is_array( $_POST['order_ids'] ) ? $_POST['order_ids'] : array();
        $order_ids = array_map( 'absint', $raw_order_ids );
        $order_ids = array_filter( $order_ids ); // Remove any zeros
        
        $template = isset( $_POST['template'] ) ? sanitize_key( $_POST['template'] ) : 'a4';
        
        // Validate template
        $allowed_templates = array( 'a4', '6x4', 's8', 's16' );
        if ( ! in_array( $template, $allowed_templates, true ) ) {
            $template = 'a4';
        }
        
        // Limit bulk operations to prevent server overload
        $max_bulk_orders = apply_filters( 'mt_integrated_labels_max_bulk_orders', 50 );
        if ( count( $order_ids ) > $max_bulk_orders ) {
            wp_send_json_error( array( 
                'message' => sprintf( 
                    __( 'Too many orders selected. Maximum allowed: %d', 'mt-integrated-labels' ), 
                    $max_bulk_orders 
                ) 
            ) );
        }

        $results = array(
            'success' => array(),
            'failed'  => array(),
            'skipped' => array()
        );

        foreach ( $order_ids as $order_id ) {
            // Verify user can access each order
            if ( ! current_user_can( 'edit_shop_order', $order_id ) ) {
                $results['skipped'][] = $order_id;
                continue;
            }
            
            try {
                $result = MT_Integrated_Labels::get_instance()->generate_integrated_label( $order_id, $template );
                if ( $result ) {
                    $results['success'][] = $order_id;
                } else {
                    $results['failed'][] = $order_id;
                }
            } catch ( Exception $e ) {
                error_log( 'MT Integrated Labels Bulk Error for Order ' . $order_id . ': ' . $e->getMessage() );
                $results['failed'][] = $order_id;
            }
        }

        $message_parts = array();
        $message_parts[] = sprintf( __( 'Success: %d', 'mt-integrated-labels' ), count( $results['success'] ) );
        $message_parts[] = sprintf( __( 'Failed: %d', 'mt-integrated-labels' ), count( $results['failed'] ) );
        
        if ( ! empty( $results['skipped'] ) ) {
            $message_parts[] = sprintf( __( 'Skipped: %d', 'mt-integrated-labels' ), count( $results['skipped'] ) );
        }

        wp_send_json_success( array(
            'message' => __( 'Bulk generation completed.', 'mt-integrated-labels' ) . ' ' . implode( ', ', $message_parts ),
            'results' => $results
        ) );
    }

    /**
     * AJAX handler for getting label generation status.
     *
     * @since 1.0.0
     */
    public function ajax_get_label_status() {
        // Enhanced security checks
        if ( ! wp_doing_ajax() ) {
            wp_die( 'Direct access not allowed.' );
        }
        
        // Verify nonce
        if ( ! isset( $_POST['nonce'] ) || ! wp_verify_nonce( $_POST['nonce'], 'mt_integrated_labels_nonce' ) ) {
            wp_send_json_error( array( 'message' => __( 'Security check failed.', 'mt-integrated-labels' ) ) );
        }

        // Verify user capabilities
        if ( ! current_user_can( $this->capability ) ) {
            wp_send_json_error( array( 'message' => __( 'Insufficient permissions.', 'mt-integrated-labels' ) ) );
        }

        // Validate input
        $order_id = isset( $_POST['order_id'] ) ? absint( $_POST['order_id'] ) : 0;
        
        if ( ! $order_id ) {
            wp_send_json_error( array( 'message' => __( 'Invalid order ID.', 'mt-integrated-labels' ) ) );
        }
        
        // Check order access permission
        if ( ! current_user_can( 'edit_shop_order', $order_id ) ) {
            wp_send_json_error( array( 'message' => __( 'You do not have permission to access this order.', 'mt-integrated-labels' ) ) );
        }
        
        $order = wc_get_order( $order_id );

        if ( ! $order ) {
            wp_send_json_error( array( 'message' => __( 'Order not found.', 'mt-integrated-labels' ) ) );
        }

        // Use HPOS-compatible meta access
        $status = array(
            'can_generate' => $this->can_generate_label( $order ),
            'dhl_ready'    => ! empty( $order->get_meta( '_mt_dhl_label_data' ) ),
            'invoice_ready' => ! empty( $order->get_meta( '_mt_invoice_data' ) )
        );

        wp_send_json_success( $status );
    }

    /**
     * AJAX handler for clearing cache.
     *
     * @since 1.0.0
     */
    public function ajax_clear_cache() {
        // Enhanced security checks
        if ( ! wp_doing_ajax() ) {
            wp_die( 'Direct access not allowed.' );
        }
        
        // Verify nonce
        if ( ! isset( $_POST['nonce'] ) || ! wp_verify_nonce( $_POST['nonce'], 'mt_integrated_labels_nonce' ) ) {
            wp_send_json_error( array( 'message' => __( 'Security check failed.', 'mt-integrated-labels' ) ) );
        }

        // Only administrators can clear cache
        if ( ! current_user_can( 'manage_options' ) ) {
            wp_send_json_error( array( 'message' => __( 'Insufficient permissions. Only administrators can clear cache.', 'mt-integrated-labels' ) ) );
        }

        try {
            $pdf_generator = MT_PDF_Generator::get_instance();
            
            if ( ! method_exists( $pdf_generator, 'clear_cache' ) ) {
                wp_send_json_error( array( 'message' => __( 'Cache clearing not available.', 'mt-integrated-labels' ) ) );
            }
            
            $result = $pdf_generator->clear_cache();

            if ( $result ) {
                // Log cache clearing action
                if ( function_exists( 'mt_integrated_labels_log' ) ) {
                    mt_integrated_labels_log( 0, 'cache', 'info', 'Cache cleared by user ID: ' . get_current_user_id() );
                }
                
                wp_send_json_success( array( 
                    'message' => __( 'Cache cleared successfully.', 'mt-integrated-labels' ),
                    'timestamp' => current_time( 'mysql' )
                ) );
            } else {
                wp_send_json_error( array( 'message' => __( 'Failed to clear cache. Please check file permissions.', 'mt-integrated-labels' ) ) );
            }
        } catch ( Exception $e ) {
            error_log( 'MT Integrated Labels Cache Clear Error: ' . $e->getMessage() );
            wp_send_json_error( array( 'message' => __( 'An error occurred while clearing cache.', 'mt-integrated-labels' ) ) );
        }
    }

    /**
     * Render main settings page.
     *
     * @since 1.0.0
     */
    public function render_main_page() {
        if ( ! current_user_can( $this->capability ) ) {
            return;
        }

        $current_tab = isset( $_GET['tab'] ) ? sanitize_text_field( $_GET['tab'] ) : 'dashboard';
        ?>
        <div class="wrap">
            <h1><?php esc_html_e( 'MediaTronixs Integrated Labels', 'mt-integrated-labels' ); ?></h1>
            
            <nav class="nav-tab-wrapper">
                <a href="?page=<?php echo $this->plugin_slug; ?>" class="nav-tab <?php echo $current_tab === 'dashboard' ? 'nav-tab-active' : ''; ?>">
                    <?php esc_html_e( 'Dashboard', 'mt-integrated-labels' ); ?>
                </a>
                <a href="?page=<?php echo $this->plugin_slug; ?>&tab=settings" class="nav-tab <?php echo $current_tab === 'settings' ? 'nav-tab-active' : ''; ?>">
                    <?php esc_html_e( 'Settings', 'mt-integrated-labels' ); ?>
                </a>
                <a href="?page=<?php echo $this->plugin_slug; ?>&tab=bulk" class="nav-tab <?php echo $current_tab === 'bulk' ? 'nav-tab-active' : ''; ?>">
                    <?php esc_html_e( 'Bulk Generation', 'mt-integrated-labels' ); ?>
                </a>
                <a href="?page=<?php echo $this->plugin_slug; ?>&tab=logs" class="nav-tab <?php echo $current_tab === 'logs' ? 'nav-tab-active' : ''; ?>">
                    <?php esc_html_e( 'Logs', 'mt-integrated-labels' ); ?>
                </a>
            </nav>
            
            <div class="mt-admin-content">
                <?php
                switch ( $current_tab ) {
                    case 'settings':
                        $this->render_settings_tab();
                        break;
                    case 'bulk':
                        $this->render_bulk_tab();
                        break;
                    case 'logs':
                        $this->render_logs_tab();
                        break;
                    default:
                        $this->render_dashboard_tab();
                        break;
                }
                ?>
            </div>
        </div>
        <?php
    }

    /**
     * Render dashboard tab.
     *
     * @since 1.0.0
     */
    private function render_dashboard_tab() {
        ?>
        <div class="mt-dashboard">
            <div class="mt-stats-grid">
                <div class="mt-stat-box">
                    <h3><?php esc_html_e( 'Labels Generated Today', 'mt-integrated-labels' ); ?></h3>
                    <p class="mt-stat-number"><?php echo $this->get_today_label_count(); ?></p>
                </div>
                <div class="mt-stat-box">
                    <h3><?php esc_html_e( 'Total Labels', 'mt-integrated-labels' ); ?></h3>
                    <p class="mt-stat-number"><?php echo $this->get_total_label_count(); ?></p>
                </div>
                <div class="mt-stat-box">
                    <h3><?php esc_html_e( 'System Status', 'mt-integrated-labels' ); ?></h3>
                    <p class="mt-stat-status"><?php echo $this->get_system_status(); ?></p>
                </div>
            </div>
            
            <div class="mt-quick-actions">
                <h2><?php esc_html_e( 'Quick Actions', 'mt-integrated-labels' ); ?></h2>
                <a href="?page=<?php echo $this->plugin_slug; ?>&tab=bulk" class="button button-primary">
                    <?php esc_html_e( 'Bulk Generate Labels', 'mt-integrated-labels' ); ?>
                </a>
                <a href="?page=<?php echo $this->plugin_slug; ?>&tab=settings" class="button">
                    <?php esc_html_e( 'Configure Settings', 'mt-integrated-labels' ); ?>
                </a>
            </div>
            
            <div class="mt-system-info">
                <h2><?php esc_html_e( 'System Information', 'mt-integrated-labels' ); ?></h2>
                <?php $this->render_system_info(); ?>
            </div>
        </div>
        <?php
    }
    
    /**
     * Render settings tab.
     *
     * @since 1.0.0
     */
    private function render_settings_tab() {
        // Use the settings class to render the settings page content
        MT_Integrated_Labels_Settings::get_instance()->settings_page();
    }

    /**
     * Render bulk processing tab.
     *
     * @since 1.0.0
     */
    private function render_bulk_tab() {
        ?>
        <div class="mt-bulk-interface">
            <div class="mt-order-selection">
                <h2><?php esc_html_e( 'Select Orders', 'mt-integrated-labels' ); ?></h2>
                <?php $this->render_order_selection(); ?>
            </div>

            <div class="mt-bulk-actions">
                <h2><?php esc_html_e( 'Bulk Actions', 'mt-integrated-labels' ); ?></h2>
                <?php $this->render_bulk_actions(); ?>
            </div>

            <div class="mt-progress-tracker">
                <h2><?php esc_html_e( 'Progress', 'mt-integrated-labels' ); ?></h2>
                <div id="mt-bulk-progress" style="display:none;">
                    <div class="progress-bar">
                        <div class="progress-fill"></div>
                    </div>
                    <div class="progress-text"></div>
                </div>
            </div>
        </div>
        <?php
    }

    /**
     * Render logs tab.
     *
     * @since 1.0.0
     */
    private function render_logs_tab() {
        ?>
        <div class="wrap">
            <h1><?php esc_html_e( 'Label Generation Logs', 'mt-integrated-labels' ); ?></h1>
            
            <div class="mt-logs-interface">
                <?php $this->render_logs_table(); ?>
            </div>
        </div>
        <?php
    }

    /**
     * Show admin notices.
     *
     * @since 1.0.0
     */
    public function show_admin_notices() {
        // Implementation for admin notices
    }

    /**
     * Sanitize settings before saving.
     *
     * @since 1.0.0
     * @param array $input Raw input data.
     * @return array Sanitized data.
     */
    public function sanitize_settings( $input ) {
        $sanitized = array();

        if ( isset( $input['default_template'] ) ) {
            $sanitized['default_template'] = in_array( $input['default_template'], array( 'a4', '6x4', 's8' ), true ) 
                ? $input['default_template'] 
                : 'a4';
        }

        if ( isset( $input['auto_generate'] ) ) {
            $sanitized['auto_generate'] = 'yes' === $input['auto_generate'] ? 'yes' : 'no';
        }

        if ( isset( $input['pdf_quality'] ) ) {
            $sanitized['pdf_quality'] = in_array( $input['pdf_quality'], array( 'low', 'medium', 'high' ), true )
                ? $input['pdf_quality']
                : 'high';
        }

        if ( isset( $input['company_logo'] ) ) {
            $sanitized['company_logo'] = esc_url_raw( $input['company_logo'] );
        }

        return $sanitized;
    }

    // Settings callback methods

    public function general_settings_callback() {
        echo '<p>' . esc_html__( 'Configure general settings for integrated label generation.', 'mt-integrated-labels' ) . '</p>';
    }

    public function default_template_callback() {
        $options = get_option( 'mt_integrated_labels_options', array() );
        $value = $options['default_template'] ?? 'a4';
        ?>
        <select name="mt_integrated_labels_options[default_template]">
            <option value="a4" <?php selected( $value, 'a4' ); ?>>A4</option>
            <option value="6x4" <?php selected( $value, '6x4' ); ?>>6×4</option>
            <option value="s8" <?php selected( $value, 's8' ); ?>>S8</option>
        </select>
        <p class="description"><?php esc_html_e( 'Default template format for label generation.', 'mt-integrated-labels' ); ?></p>
        <?php
    }

    public function auto_generate_callback() {
        $options = get_option( 'mt_integrated_labels_options', array() );
        $value = $options['auto_generate'] ?? 'no';
        ?>
        <label>
            <input type="checkbox" name="mt_integrated_labels_options[auto_generate]" value="yes" <?php checked( $value, 'yes' ); ?> />
            <?php esc_html_e( 'Automatically generate labels when orders are processed', 'mt-integrated-labels' ); ?>
        </label>
        <?php
    }

    public function pdf_settings_callback() {
        echo '<p>' . esc_html__( 'Configure PDF generation settings.', 'mt-integrated-labels' ) . '</p>';
    }

    public function pdf_quality_callback() {
        $options = get_option( 'mt_integrated_labels_options', array() );
        $value = $options['pdf_quality'] ?? 'high';
        ?>
        <select name="mt_integrated_labels_options[pdf_quality]">
            <option value="low" <?php selected( $value, 'low' ); ?>><?php esc_html_e( 'Low', 'mt-integrated-labels' ); ?></option>
            <option value="medium" <?php selected( $value, 'medium' ); ?>><?php esc_html_e( 'Medium', 'mt-integrated-labels' ); ?></option>
            <option value="high" <?php selected( $value, 'high' ); ?>><?php esc_html_e( 'High', 'mt-integrated-labels' ); ?></option>
        </select>
        <p class="description"><?php esc_html_e( 'PDF quality affects file size and generation time.', 'mt-integrated-labels' ); ?></p>
        <?php
    }

    public function branding_settings_callback() {
        echo '<p>' . esc_html__( 'Configure branding and appearance settings.', 'mt-integrated-labels' ) . '</p>';
    }

    public function company_logo_callback() {
        $options = get_option( 'mt_integrated_labels_options', array() );
        $value = $options['company_logo'] ?? '';
        ?>
        <input type="url" name="mt_integrated_labels_options[company_logo]" value="<?php echo esc_url( $value ); ?>" class="regular-text" />
        <p class="description"><?php esc_html_e( 'URL to your company logo image.', 'mt-integrated-labels' ); ?></p>
        <?php
    }

    // Render helper methods for pages

    private function render_system_info() {
        // Implementation for system info display
        echo '<p>' . esc_html__( 'System information will be displayed here.', 'mt-integrated-labels' ) . '</p>';
    }

    private function render_cache_info() {
        // Implementation for cache info display
        echo '<p>' . esc_html__( 'Cache information will be displayed here.', 'mt-integrated-labels' ) . '</p>';
    }

    private function render_order_selection() {
        // Implementation for order selection interface
        echo '<p>' . esc_html__( 'Order selection interface will be displayed here.', 'mt-integrated-labels' ) . '</p>';
    }

    private function render_bulk_actions() {
        // Implementation for bulk actions interface
        echo '<p>' . esc_html__( 'Bulk actions interface will be displayed here.', 'mt-integrated-labels' ) . '</p>';
    }

    private function render_logs_table() {
        // Implementation for logs table
        echo '<p>' . esc_html__( 'Logs table will be displayed here.', 'mt-integrated-labels' ) . '</p>';
    }
    
    /**
     * Get today's label count.
     *
     * @since 1.0.0
     * @return int Count of labels generated today.
     */
    private function get_today_label_count() {
        global $wpdb;
        
        $today = current_time( 'Y-m-d' );
        
        // Check if HPOS is enabled
        if ( class_exists( '\Automattic\WooCommerce\Utilities\OrderUtil' ) && \Automattic\WooCommerce\Utilities\OrderUtil::custom_orders_table_usage_is_enabled() ) {
            // HPOS-compatible query
            $table_name = $wpdb->prefix . 'wc_orders_meta';
            $count = $wpdb->get_var( $wpdb->prepare(
                "SELECT COUNT(*) FROM {$table_name} 
                WHERE meta_key = '_mt_integrated_label_generated' 
                AND DATE(meta_value) = %s",
                $today
            ) );
        } else {
            // Legacy query
            $count = $wpdb->get_var( $wpdb->prepare(
                "SELECT COUNT(*) FROM {$wpdb->postmeta} 
                WHERE meta_key = '_mt_integrated_label_generated' 
                AND DATE(meta_value) = %s",
                $today
            ) );
        }
        
        return absint( $count );
    }
    
    /**
     * Get total label count.
     *
     * @since 1.0.0
     * @return int Total count of generated labels.
     */
    private function get_total_label_count() {
        global $wpdb;
        
        // Check if HPOS is enabled
        if ( class_exists( '\Automattic\WooCommerce\Utilities\OrderUtil' ) && \Automattic\WooCommerce\Utilities\OrderUtil::custom_orders_table_usage_is_enabled() ) {
            // HPOS-compatible query
            $table_name = $wpdb->prefix . 'wc_orders_meta';
            $count = $wpdb->get_var(
                "SELECT COUNT(*) FROM {$table_name} 
                WHERE meta_key = '_mt_integrated_label_generated'"
            );
        } else {
            // Legacy query
            $count = $wpdb->get_var(
                "SELECT COUNT(*) FROM {$wpdb->postmeta} 
                WHERE meta_key = '_mt_integrated_label_generated'"
            );
        }
        
        return absint( $count );
    }
    
    /**
     * Get system status.
     *
     * @since 1.0.0
     * @return string System status text.
     */
    private function get_system_status() {
        // Check if required plugins are active
        $dhl_active = class_exists( 'PR_DHL_WC' ) || function_exists( 'pr_dhl_woocommerce_init' );
        
        if ( $dhl_active ) {
            return '<span style="color: green;">' . esc_html__( 'All systems operational', 'mt-integrated-labels' ) . '</span>';
        } else {
            return '<span style="color: red;">' . esc_html__( 'Missing: DHL for WooCommerce', 'mt-integrated-labels' ) . '</span>';
        }
    }

    /**
     * Add bulk actions to WooCommerce orders page.
     *
     * @since 1.0.0
     * @param array $actions Existing bulk actions.
     * @return array Modified bulk actions.
     */
    public function add_bulk_actions( $actions ) {
        // Debug logging
        if ( defined( 'WP_DEBUG' ) && WP_DEBUG ) {
            error_log( 'MT Integrated Labels: Adding bulk actions to WooCommerce orders' );
        }
        
        // Get settings to check which formats are enabled
        $settings = MT_Integrated_Labels_Settings::get_instance()->get_settings();
        
        // Only add bulk actions for enabled formats
        if ( 'yes' === $settings['enable_a4'] ) {
            $actions['mt_generate_labels_a4'] = __( 'Generate A4 Integrated Labels', 'mt-integrated-labels' );
        }
        
        if ( 'yes' === $settings['enable_6x4'] ) {
            $actions['mt_generate_labels_6x4'] = __( 'Generate 6×4 Integrated Labels', 'mt-integrated-labels' );
        }
        
        if ( 'yes' === $settings['enable_s8'] ) {
            $actions['mt_generate_labels_s8'] = __( 'Generate S8 Integrated Labels', 'mt-integrated-labels' );
        }
        
        if ( 'yes' === $settings['enable_s16'] ) {
            $actions['mt_generate_labels_s16'] = __( 'Generate S16 Integrated Labels', 'mt-integrated-labels' );
        }
        
        $actions['mt_download_existing_labels'] = __( 'Download Existing Labels (ZIP)', 'mt-integrated-labels' );
        
        return $actions;
    }

    /**
     * Handle bulk actions for integrated label generation.
     *
     * @since 1.0.0
     * @param string $redirect_to Redirect URL.
     * @param string $doaction Action being performed.
     * @param array  $post_ids Selected order IDs.
     * @return string Modified redirect URL.
     */
    public function handle_bulk_actions( $redirect_to, $doaction, $post_ids ) {
        // Check if it's our action
        if ( ! in_array( $doaction, array( 
            'mt_generate_labels_a4', 
            'mt_generate_labels_6x4', 
            'mt_generate_labels_s8',
            'mt_generate_labels_s16',
            'mt_download_existing_labels'
        ), true ) ) {
            return $redirect_to;
        }

        // Check user permissions
        if ( ! current_user_can( $this->capability ) ) {
            return $redirect_to;
        }

        // Validate order IDs
        $valid_order_ids = array();
        foreach ( $post_ids as $post_id ) {
            $order = wc_get_order( $post_id );
            if ( $order ) {
                $valid_order_ids[] = $post_id;
            }
        }

        if ( empty( $valid_order_ids ) ) {
            $redirect_to = add_query_arg( 'mt_bulk_error', 'no_valid_orders', $redirect_to );
            return $redirect_to;
        }

        // Handle download existing labels
        if ( 'mt_download_existing_labels' === $doaction ) {
            return $this->handle_bulk_download( $redirect_to, $valid_order_ids );
        }

        // Determine template format
        $template = 'a4';
        if ( 'mt_generate_labels_6x4' === $doaction ) {
            $template = '6x4';
        } elseif ( 'mt_generate_labels_s8' === $doaction ) {
            $template = 's8';
        } elseif ( 'mt_generate_labels_s16' === $doaction ) {
            $template = 's16';
        }

        // Process labels immediately and create single PDF
        $bulk_pdf_file = $this->generate_bulk_pdf( $valid_order_ids, $template );
        
        if ( $bulk_pdf_file ) {
            // Store PDF file path for download
            set_transient( 'mt_bulk_download_' . get_current_user_id(), $bulk_pdf_file, HOUR_IN_SECONDS );
            $redirect_to = add_query_arg( array(
                'mt_bulk_download' => 'ready',
                'mt_download_count' => count( $valid_order_ids )
            ), $redirect_to );
        } else {
            $redirect_to = add_query_arg( 'mt_bulk_error', 'generation_failed', $redirect_to );
        }

        return $redirect_to;
    }

    /**
     * Generate bulk PDF with all labels in a single file.
     *
     * @since 1.0.0
     * @param array  $order_ids Order IDs to process.
     * @param string $template Template format.
     * @return string|false Path to generated PDF file or false on failure.
     */
    private function generate_bulk_pdf( $order_ids, $template ) {
        $pdf_generator = new MT_PDF_Generator();
        
        try {
            // Generate bulk PDF with all orders
            $result = $pdf_generator->generate_bulk_labels( $order_ids, $template );
            
            if ( $result['success'] && ! empty( $result['file'] ) ) {
                // Store metadata for each order using HPOS-compatible method
                foreach ( $order_ids as $order_id ) {
                    $order = wc_get_order( $order_id );
                    if ( $order ) {
                        $order->update_meta_data( '_mt_integrated_label_bulk', 'yes' );
                        $order->update_meta_data( '_mt_integrated_label_format', $template );
                        $order->update_meta_data( '_mt_integrated_label_generated', current_time( 'mysql' ) );
                        $order->save();
                    }
                }
                
                return $result['file'];
            }
        } catch ( Exception $e ) {
            mt_integrated_labels_log( 0, 'bulk', 'error', 'Failed to generate bulk PDF: ' . $e->getMessage() );
        }
        
        return false;
    }

    /**
     * Schedule bulk label generation.
     *
     * @since 1.0.0
     * @param array  $order_ids Order IDs to process.
     * @param string $template Template format.
     * @return string|false Batch ID or false on failure.
     */
    private function schedule_bulk_generation( $order_ids, $template ) {
        $batch_id = uniqid( 'mt_bulk_' );
        $batch_data = array(
            'order_ids' => $order_ids,
            'template' => $template,
            'created' => current_time( 'mysql' ),
            'status' => 'pending',
            'processed' => 0,
            'total' => count( $order_ids ),
            'results' => array()
        );

        // Store batch data
        set_transient( 'mt_bulk_batch_' . $batch_id, $batch_data, DAY_IN_SECONDS );

        // Schedule immediate processing
        wp_schedule_single_event( time(), 'mt_process_bulk_generation', array( $batch_id ) );

        return $batch_id;
    }

    /**
     * Handle bulk download of existing labels.
     *
     * @since 1.0.0
     * @param string $redirect_to Redirect URL.
     * @param array  $order_ids Order IDs.
     * @return string Modified redirect URL.
     */
    private function handle_bulk_download( $redirect_to, $order_ids ) {
        $existing_labels = array();
        
        foreach ( $order_ids as $order_id ) {
            $label_file = get_post_meta( $order_id, '_mt_integrated_label_file', true );
            if ( $label_file && file_exists( $label_file ) ) {
                $existing_labels[ $order_id ] = $label_file;
            }
        }

        if ( empty( $existing_labels ) ) {
            $redirect_to = add_query_arg( 'mt_bulk_error', 'no_existing_labels', $redirect_to );
            return $redirect_to;
        }

        // Create ZIP file
        $zip_file = $this->create_labels_zip( $existing_labels );
        
        if ( $zip_file ) {
            // Store zip file path for download
            set_transient( 'mt_bulk_download_' . get_current_user_id(), $zip_file, HOUR_IN_SECONDS );
            $redirect_to = add_query_arg( array(
                'mt_bulk_download' => 'ready',
                'mt_download_count' => count( $existing_labels )
            ), $redirect_to );
        } else {
            $redirect_to = add_query_arg( 'mt_bulk_error', 'zip_creation_failed', $redirect_to );
        }

        return $redirect_to;
    }

    /**
     * Create ZIP file with multiple labels.
     *
     * @since 1.0.0
     * @param array $label_files Array of order_id => file_path.
     * @return string|false ZIP file path or false on failure.
     */
    private function create_labels_zip( $label_files ) {
        if ( ! class_exists( 'ZipArchive' ) ) {
            return false;
        }

        $upload_dir = wp_upload_dir();
        $zip_filename = 'integrated-labels-' . current_time( 'Y-m-d-H-i-s' ) . '.zip';
        $zip_path = $upload_dir['basedir'] . '/mt-integrated-labels/temp/' . $zip_filename;

        // Ensure directory exists
        wp_mkdir_p( dirname( $zip_path ) );

        $zip = new ZipArchive();
        if ( $zip->open( $zip_path, ZipArchive::CREATE ) !== TRUE ) {
            return false;
        }

        foreach ( $label_files as $order_id => $file_path ) {
            if ( file_exists( $file_path ) ) {
                $filename = 'order-' . $order_id . '-label.pdf';
                $zip->addFile( $file_path, $filename );
            }
        }

        $zip->close();

        return file_exists( $zip_path ) ? $zip_path : false;
    }

    /**
     * Display admin notices for bulk actions.
     *
     * @since 1.0.0
     */
    public function bulk_action_admin_notice() {
        $screen = get_current_screen();
        
        if ( ! $screen ) {
            return;
        }
        
        // Support both legacy and HPOS screens
        $valid_screens = array( 'edit-shop_order', 'woocommerce_page_wc-orders' );
        
        if ( ! in_array( $screen->id, $valid_screens, true ) ) {
            return;
        }

        // Success messages
        if ( ! empty( $_REQUEST['mt_bulk_action'] ) && ! empty( $_REQUEST['mt_processed'] ) ) {
            $action = sanitize_text_field( $_REQUEST['mt_bulk_action'] );
            $processed = absint( $_REQUEST['mt_processed'] );
            
            $template_names = array(
                'mt_generate_labels_a4' => 'A4',
                'mt_generate_labels_6x4' => '6×4',
                'mt_generate_labels_s8' => 'S8'
            );
            
            $template = isset( $template_names[ $action ] ) ? $template_names[ $action ] : 'Unknown';
            
            printf(
                '<div class="notice notice-success is-dismissible"><p>%s</p></div>',
                sprintf(
                    __( 'Bulk generation started for %d orders using %s template. Processing in background...', 'mt-integrated-labels' ),
                    $processed,
                    $template
                )
            );
        }

        // Download ready
        if ( ! empty( $_REQUEST['mt_bulk_download'] ) && $_REQUEST['mt_bulk_download'] === 'ready' ) {
            $count = ! empty( $_REQUEST['mt_download_count'] ) ? absint( $_REQUEST['mt_download_count'] ) : 0;
            $download_url = wp_nonce_url(
                admin_url( 'admin-ajax.php?action=mt_download_bulk_labels' ),
                'mt_download_bulk_labels'
            );
            
            printf(
                '<div class="notice notice-success is-dismissible"><p>%s <a href="%s" class="button button-primary">%s</a></p></div>',
                sprintf(
                    __( 'PDF file ready with %d labels.', 'mt-integrated-labels' ),
                    $count
                ),
                esc_url( $download_url ),
                __( 'Download PDF', 'mt-integrated-labels' )
            );
        }

        // Error messages
        if ( ! empty( $_REQUEST['mt_bulk_error'] ) ) {
            $error = sanitize_text_field( $_REQUEST['mt_bulk_error'] );
            $messages = array(
                'no_valid_orders' => __( 'No valid orders selected for label generation.', 'mt-integrated-labels' ),
                'scheduling_failed' => __( 'Failed to schedule bulk label generation.', 'mt-integrated-labels' ),
                'no_existing_labels' => __( 'No existing labels found for selected orders.', 'mt-integrated-labels' ),
                'zip_creation_failed' => __( 'Failed to create ZIP file for download.', 'mt-integrated-labels' ),
                'generation_failed' => __( 'Failed to generate labels. Please check order data and try again.', 'mt-integrated-labels' )
            );
            
            $message = isset( $messages[ $error ] ) ? $messages[ $error ] : __( 'An unknown error occurred.', 'mt-integrated-labels' );
            
            printf(
                '<div class="notice notice-error is-dismissible"><p>%s</p></div>',
                esc_html( $message )
            );
        }
    }

    /**
     * AJAX handler for bulk label download.
     *
     * @since 1.0.0
     */
    public function ajax_download_bulk_labels() {
        // Verify nonce
        if ( ! wp_verify_nonce( $_REQUEST['_wpnonce'], 'mt_download_bulk_labels' ) ) {
            wp_die( __( 'Security check failed.', 'mt-integrated-labels' ) );
        }

        // Check permissions
        if ( ! current_user_can( $this->capability ) ) {
            wp_die( __( 'Insufficient permissions.', 'mt-integrated-labels' ) );
        }

        // Get PDF file path
        $pdf_file = get_transient( 'mt_bulk_download_' . get_current_user_id() );
        
        if ( ! $pdf_file || ! file_exists( $pdf_file ) ) {
            wp_die( __( 'Download file not found or expired.', 'mt-integrated-labels' ) );
        }

        // Send file
        header( 'Content-Type: application/pdf' );
        header( 'Content-Disposition: attachment; filename="bulk-labels-' . date('Y-m-d-His') . '.pdf"' );
        header( 'Content-Length: ' . filesize( $pdf_file ) );
        
        readfile( $pdf_file );
        
        // Clean up temporary file
        unlink( $pdf_file );
        delete_transient( 'mt_bulk_download_' . get_current_user_id() );
        
        exit;
    }
}