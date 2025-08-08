<?php
/**
 * Plugin Activator Class for MediaTronixs Integrated Labels
 *
 * Handles plugin activation tasks including database setup, default settings,
 * and system requirements checking.
 *
 * @package MT_Integrated_Labels
 * @since   1.0.0
 */

// Exit if accessed directly.
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * MT_Activator Class.
 *
 * Handles plugin activation procedures.
 */
class MT_Activator {

    /**
     * Plugin activation handler.
     *
     * @since 1.0.0
     */
    public static function activate() {
        try {
            // Check system requirements
            self::check_system_requirements();
            
            // Check plugin dependencies
            self::check_plugin_dependencies();
            
            // Create necessary directories
            self::create_directories();
            
            // Set default options
            self::set_default_options();
            
            // Create database tables if needed
            self::create_database_tables();
            
            // Schedule cron events
            self::schedule_cron_events();
            
            // Flush rewrite rules
            flush_rewrite_rules();
            
            // Set activation flag
            update_option( 'mt_integrated_labels_activated', current_time( 'mysql' ) );
            update_option( 'mt_integrated_labels_version', MT_INTEGRATED_LABELS_VERSION );
            
            // Log successful activation
            error_log( '[MT-Labels] Plugin activated successfully on ' . site_url() );
            
        } catch ( Exception $e ) {
            // Log error and deactivate plugin
            error_log( '[MT-Labels] Activation failed: ' . $e->getMessage() );
            deactivate_plugins( plugin_basename( MT_INTEGRATED_LABELS_PLUGIN_FILE ) );
            wp_die( 
                sprintf(
                    __( 'MediaTronixs Integrated Labels activation failed: %s', 'mt-integrated-labels' ),
                    $e->getMessage()
                )
            );
        }
    }

    /**
     * Check if system meets minimum requirements.
     *
     * @since 1.0.0
     * @throws Exception If requirements are not met.
     */
    private static function check_system_requirements() {
        // Check PHP version
        if ( version_compare( PHP_VERSION, '7.4', '<' ) ) {
            throw new Exception( 
                sprintf( 
                    __( 'PHP version 7.4 or higher is required. You are running %s.', 'mt-integrated-labels' ),
                    PHP_VERSION 
                )
            );
        }

        // Check WordPress version
        global $wp_version;
        if ( version_compare( $wp_version, '5.0', '<' ) ) {
            throw new Exception(
                sprintf(
                    __( 'WordPress version 5.0 or higher is required. You are running %s.', 'mt-integrated-labels' ),
                    $wp_version
                )
            );
        }

        // Check if required PHP extensions are loaded
        $required_extensions = array( 'gd', 'mbstring', 'json' );
        foreach ( $required_extensions as $extension ) {
            if ( ! extension_loaded( $extension ) ) {
                throw new Exception(
                    sprintf(
                        __( 'Required PHP extension "%s" is not loaded.', 'mt-integrated-labels' ),
                        $extension
                    )
                );
            }
        }

        // Check memory limit
        $memory_limit = wp_convert_hr_to_bytes( ini_get( 'memory_limit' ) );
        $min_memory = 128 * 1024 * 1024; // 128MB
        if ( $memory_limit < $min_memory ) {
            throw new Exception(
                sprintf(
                    __( 'Minimum memory limit of 128MB required. Current limit: %s', 'mt-integrated-labels' ),
                    ini_get( 'memory_limit' )
                )
            );
        }
    }

    /**
     * Check if required plugins are active.
     *
     * @since 1.0.0
     * @throws Exception If required plugins are missing.
     */
    private static function check_plugin_dependencies() {
        // Check WooCommerce
        if ( ! class_exists( 'WooCommerce' ) ) {
            throw new Exception( __( 'WooCommerce plugin is required and must be active.', 'mt-integrated-labels' ) );
        }

        // Check WooCommerce version
        if ( defined( 'WC_VERSION' ) && version_compare( WC_VERSION, '5.0', '<' ) ) {
            throw new Exception(
                sprintf(
                    __( 'WooCommerce version 5.0 or higher is required. You are running %s.', 'mt-integrated-labels' ),
                    WC_VERSION
                )
            );
        }

        // Check for DHL plugin (warn but don't fail)
        if ( ! class_exists( 'PR_DHL_WC' ) && ! defined( 'PR_DHL_VERSION' ) ) {
            update_option( 'mt_integrated_labels_dhl_warning', true );
        }

        // Check for WebToffee plugin (warn but don't fail)
        if ( ! class_exists( 'Wt_Woocommerce_Invoice_Addon' ) && ! defined( 'WT_WOOCOMMERCE_INVOICE_ADDON_VERSION' ) ) {
            update_option( 'mt_integrated_labels_webtoffee_warning', true );
        }
    }

    /**
     * Create necessary directories for the plugin.
     *
     * @since 1.0.0
     * @throws Exception If directories cannot be created.
     */
    private static function create_directories() {
        $upload_dir = wp_upload_dir();
        $base_dir = $upload_dir['basedir'] . '/mt-integrated-labels';
        
        $directories = array(
            $base_dir,
            $base_dir . '/cache',
            $base_dir . '/logs',
            $base_dir . '/temp'
        );

        foreach ( $directories as $dir ) {
            if ( ! wp_mkdir_p( $dir ) ) {
                throw new Exception(
                    sprintf(
                        __( 'Failed to create directory: %s', 'mt-integrated-labels' ),
                        $dir
                    )
                );
            }

            // Create .htaccess file to protect directory
            $htaccess_file = $dir . '/.htaccess';
            if ( ! file_exists( $htaccess_file ) ) {
                $htaccess_content = "Order deny,allow\nDeny from all\n";
                if ( false === file_put_contents( $htaccess_file, $htaccess_content ) ) {
                    error_log( '[MT-Labels] Warning: Could not create .htaccess in ' . $dir );
                }
            }

            // Create index.php file to prevent directory listing
            $index_file = $dir . '/index.php';
            if ( ! file_exists( $index_file ) ) {
                $index_content = "<?php\n// Silence is golden.\n";
                if ( false === file_put_contents( $index_file, $index_content ) ) {
                    error_log( '[MT-Labels] Warning: Could not create index.php in ' . $dir );
                }
            }
        }
    }

    /**
     * Set default plugin options.
     *
     * @since 1.0.0
     */
    private static function set_default_options() {
        $default_options = array(
            'default_template'    => 'a4',
            'auto_generate'       => 'no',
            'pdf_quality'         => 'high',
            'company_logo'        => '',
            'cache_enabled'       => 'yes',
            'cache_timeout'       => 3600,
            'log_level'           => 'error',
            'bulk_batch_size'     => 10,
            'pdf_compression'     => 'yes',
            'template_caching'    => 'yes'
        );

        // Only set options if they don't already exist
        $existing_options = get_option( 'mt_integrated_labels_options', array() );
        $merged_options = wp_parse_args( $existing_options, $default_options );
        
        update_option( 'mt_integrated_labels_options', $merged_options );
    }

    /**
     * Create custom database tables if needed.
     *
     * @since 1.0.0
     */
    private static function create_database_tables() {
        global $wpdb;

        $charset_collate = $wpdb->get_charset_collate();

        // Create logs table for better logging than files
        $logs_table = $wpdb->prefix . 'mt_integrated_labels_logs';
        
        $sql = "CREATE TABLE IF NOT EXISTS $logs_table (
            id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
            order_id bigint(20) unsigned DEFAULT 0,
            component varchar(50) NOT NULL DEFAULT '',
            level varchar(20) NOT NULL DEFAULT 'info',
            message text NOT NULL,
            context longtext DEFAULT NULL,
            created_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            KEY order_id (order_id),
            KEY component (component),
            KEY level (level),
            KEY created_at (created_at)
        ) $charset_collate;";

        require_once ABSPATH . 'wp-admin/includes/upgrade.php';
        dbDelta( $sql );

        // Check if table was created successfully
        if ( $wpdb->get_var( "SHOW TABLES LIKE '$logs_table'" ) !== $logs_table ) {
            error_log( '[MT-Labels] Warning: Failed to create logs table' );
        }

        // Create cache table for better performance
        $cache_table = $wpdb->prefix . 'mt_integrated_labels_cache';
        
        $sql = "CREATE TABLE IF NOT EXISTS $cache_table (
            cache_key varchar(64) NOT NULL,
            cache_data longtext NOT NULL,
            expires_at datetime NOT NULL,
            created_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (cache_key),
            KEY expires_at (expires_at)
        ) $charset_collate;";

        dbDelta( $sql );

        // Check if table was created successfully
        if ( $wpdb->get_var( "SHOW TABLES LIKE '$cache_table'" ) !== $cache_table ) {
            error_log( '[MT-Labels] Warning: Failed to create cache table' );
        }
    }

    /**
     * Schedule cron events for maintenance tasks.
     *
     * @since 1.0.0
     */
    private static function schedule_cron_events() {
        // Schedule daily cleanup
        if ( ! wp_next_scheduled( 'mt_integrated_labels_cleanup' ) ) {
            wp_schedule_event( time(), 'daily', 'mt_integrated_labels_cleanup' );
        }

        // Schedule weekly logs cleanup
        if ( ! wp_next_scheduled( 'mt_integrated_labels_logs_cleanup' ) ) {
            wp_schedule_event( time(), 'weekly', 'mt_integrated_labels_logs_cleanup' );
        }

        // Schedule cache cleanup every 6 hours
        if ( ! wp_next_scheduled( 'mt_integrated_labels_cache_cleanup' ) ) {
            wp_schedule_event( time(), 'mt_every_six_hours', 'mt_integrated_labels_cache_cleanup' );
        }
    }

    /**
     * Create custom cron schedules.
     *
     * @since 1.0.0
     * @param array $schedules Existing cron schedules.
     * @return array Modified schedules.
     */
    public static function add_cron_schedules( $schedules ) {
        if ( ! isset( $schedules['mt_every_six_hours'] ) ) {
            $schedules['mt_every_six_hours'] = array(
                'interval' => 6 * HOUR_IN_SECONDS,
                'display'  => __( 'Every 6 Hours', 'mt-integrated-labels' )
            );
        }

        if ( ! isset( $schedules['mt_every_fifteen_minutes'] ) ) {
            $schedules['mt_every_fifteen_minutes'] = array(
                'interval' => 15 * MINUTE_IN_SECONDS,
                'display'  => __( 'Every 15 Minutes', 'mt-integrated-labels' )
            );
        }

        return $schedules;
    }

    /**
     * Create capabilities for the plugin.
     *
     * @since 1.0.0
     */
    private static function create_capabilities() {
        // Get roles that should have label generation capabilities
        $roles = array( 'administrator', 'shop_manager' );

        foreach ( $roles as $role_name ) {
            $role = get_role( $role_name );
            if ( $role ) {
                $role->add_cap( 'generate_integrated_labels' );
                $role->add_cap( 'manage_integrated_labels' );
            }
        }
    }

    /**
     * Check if plugin can be upgraded from previous version.
     *
     * @since 1.0.0
     */
    public static function maybe_upgrade() {
        $current_version = get_option( 'mt_integrated_labels_version', '0.0.0' );
        
        if ( version_compare( $current_version, MT_INTEGRATED_LABELS_VERSION, '<' ) ) {
            self::upgrade_from_version( $current_version );
            update_option( 'mt_integrated_labels_version', MT_INTEGRATED_LABELS_VERSION );
        }
    }

    /**
     * Handle version-specific upgrades.
     *
     * @since 1.0.0
     * @param string $from_version Version upgrading from.
     */
    private static function upgrade_from_version( $from_version ) {
        // This will handle future version upgrades
        if ( version_compare( $from_version, '1.0.0', '<' ) ) {
            // Initial release - no upgrade needed
            return;
        }

        // Future version upgrades can be added here
        // Example:
        // if ( version_compare( $from_version, '1.1.0', '<' ) ) {
        //     // Upgrade tasks for version 1.1.0
        // }
    }

    /**
     * Set up admin notices for warnings.
     *
     * @since 1.0.0
     */
    public static function admin_notices() {
        // DHL plugin warning
        if ( get_option( 'mt_integrated_labels_dhl_warning' ) ) {
            echo '<div class="notice notice-warning is-dismissible">';
            echo '<p><strong>' . __( 'MediaTronixs Integrated Labels:', 'mt-integrated-labels' ) . '</strong> ';
            echo __( 'DHL for WooCommerce plugin is not detected. DHL shipping integration will not be available.', 'mt-integrated-labels' );
            echo '</p></div>';
            delete_option( 'mt_integrated_labels_dhl_warning' );
        }

        // WebToffee plugin warning
        if ( get_option( 'mt_integrated_labels_webtoffee_warning' ) ) {
            echo '<div class="notice notice-warning is-dismissible">';
            echo '<p><strong>' . __( 'MediaTronixs Integrated Labels:', 'mt-integrated-labels' ) . '</strong> ';
            echo __( 'WebToffee Invoice Addon is not detected. Invoice integration will not be available.', 'mt-integrated-labels' );
            echo '</p></div>';
            delete_option( 'mt_integrated_labels_webtoffee_warning' );
        }

        // Success activation notice
        if ( get_option( 'mt_integrated_labels_show_activation_notice' ) ) {
            echo '<div class="notice notice-success is-dismissible">';
            echo '<p><strong>' . __( 'MediaTronixs Integrated Labels activated successfully!', 'mt-integrated-labels' ) . '</strong> ';
            echo sprintf(
                __( 'Visit the <a href="%s">settings page</a> to configure your integrated labels.', 'mt-integrated-labels' ),
                admin_url( 'admin.php?page=mt-integrated-labels' )
            );
            echo '</p></div>';
            delete_option( 'mt_integrated_labels_show_activation_notice' );
        }
    }
}

// Hook for adding custom cron schedules
add_filter( 'cron_schedules', array( 'MT_Activator', 'add_cron_schedules' ) );

// Hook for admin notices
add_action( 'admin_notices', array( 'MT_Activator', 'admin_notices' ) );