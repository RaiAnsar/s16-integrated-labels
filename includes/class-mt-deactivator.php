<?php
/**
 * Plugin Deactivator Class for MediaTronixs Integrated Labels
 *
 * Handles plugin deactivation tasks including cleanup of cron events,
 * temporary files, and database cleanup.
 *
 * @package MT_Integrated_Labels
 * @since   1.0.0
 */

// Exit if accessed directly.
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * MT_Deactivator Class.
 *
 * Handles plugin deactivation procedures.
 */
class MT_Deactivator {

    /**
     * Plugin deactivation handler.
     *
     * @since 1.0.0
     */
    public static function deactivate() {
        try {
            // Clear scheduled cron events
            self::clear_cron_events();
            
            // Cleanup temporary files
            self::cleanup_temp_files();
            
            // Clear cached data
            self::cleanup_cache();
            
            // Remove user capabilities (optional - uncomment if needed)
            // self::remove_capabilities();
            
            // Flush rewrite rules
            flush_rewrite_rules();
            
            // Set deactivation flag
            update_option( 'mt_integrated_labels_deactivated', current_time( 'mysql' ) );
            
            // Log successful deactivation
            error_log( '[MT-Labels] Plugin deactivated successfully on ' . site_url() );
            
        } catch ( Exception $e ) {
            // Log error but don't block deactivation
            error_log( '[MT-Labels] Deactivation warning: ' . $e->getMessage() );
        }
    }

    /**
     * Clear all scheduled cron events.
     *
     * @since 1.0.0
     */
    private static function clear_cron_events() {
        $cron_hooks = array(
            'mt_integrated_labels_cleanup',
            'mt_integrated_labels_logs_cleanup',
            'mt_integrated_labels_cache_cleanup',
            'mt_extract_invoice_data_delayed'
        );

        foreach ( $cron_hooks as $hook ) {
            $timestamp = wp_next_scheduled( $hook );
            while ( $timestamp ) {
                wp_unschedule_event( $timestamp, $hook );
                $timestamp = wp_next_scheduled( $hook );
            }
        }

        // Clear all instances of our hooks
        wp_clear_scheduled_hook( 'mt_integrated_labels_cleanup' );
        wp_clear_scheduled_hook( 'mt_integrated_labels_logs_cleanup' );
        wp_clear_scheduled_hook( 'mt_integrated_labels_cache_cleanup' );
        wp_clear_scheduled_hook( 'mt_extract_invoice_data_delayed' );
    }

    /**
     * Cleanup temporary files and directories.
     *
     * @since 1.0.0
     */
    private static function cleanup_temp_files() {
        $upload_dir = wp_upload_dir();
        $base_dir = $upload_dir['basedir'] . '/mt-integrated-labels';
        
        if ( ! is_dir( $base_dir ) ) {
            return;
        }

        $directories_to_clean = array(
            $base_dir . '/cache',
            $base_dir . '/temp'
        );

        $cleaned_files = 0;
        
        foreach ( $directories_to_clean as $dir ) {
            if ( is_dir( $dir ) ) {
                $cleaned_files += self::clean_directory_contents( $dir );
            }
        }

        // Log cleanup results
        if ( $cleaned_files > 0 ) {
            error_log( "[MT-Labels] Cleaned {$cleaned_files} temporary files during deactivation." );
        }
    }

    /**
     * Clean contents of a directory without removing the directory itself.
     *
     * @since 1.0.0
     * @param string $dir Directory path to clean.
     * @return int Number of files cleaned.
     */
    private static function clean_directory_contents( $dir ) {
        if ( ! is_dir( $dir ) ) {
            return 0;
        }

        $files = glob( $dir . '/*' );
        $cleaned_count = 0;

        foreach ( $files as $file ) {
            if ( is_file( $file ) ) {
                // Only delete files older than 1 hour to avoid conflicts
                if ( ( time() - filemtime( $file ) ) > 3600 ) {
                    if ( unlink( $file ) ) {
                        $cleaned_count++;
                    }
                }
            }
        }

        return $cleaned_count;
    }

    /**
     * Cleanup cached data and database cache.
     *
     * @since 1.0.0
     */
    private static function cleanup_cache() {
        global $wpdb;

        // Clear our custom cache table
        $cache_table = $wpdb->prefix . 'mt_integrated_labels_cache';
        
        if ( $wpdb->get_var( "SHOW TABLES LIKE '$cache_table'" ) === $cache_table ) {
            $deleted_rows = $wpdb->query( "DELETE FROM $cache_table" );
            if ( $deleted_rows > 0 ) {
                error_log( "[MT-Labels] Cleared {$deleted_rows} cache entries from database." );
            }
        }

        // Clear WordPress transients
        $transients = array(
            'mt_integrated_labels_dependencies',
            'mt_integrated_labels_templates',
            'mt_integrated_labels_settings_cache'
        );

        foreach ( $transients as $transient ) {
            delete_transient( $transient );
        }

        // Clear any object cache if available
        if ( function_exists( 'wp_cache_flush' ) ) {
            wp_cache_flush();
        }
    }

    /**
     * Remove custom capabilities (optional).
     *
     * @since 1.0.0
     */
    private static function remove_capabilities() {
        $roles = array( 'administrator', 'shop_manager' );
        $capabilities = array(
            'generate_integrated_labels',
            'manage_integrated_labels'
        );

        foreach ( $roles as $role_name ) {
            $role = get_role( $role_name );
            if ( $role ) {
                foreach ( $capabilities as $cap ) {
                    $role->remove_cap( $cap );
                }
            }
        }
    }

    /**
     * Cleanup options (only if complete removal is needed).
     *
     * @since 1.0.0
     * @param bool $remove_settings Whether to remove all settings.
     */
    public static function cleanup_options( $remove_settings = false ) {
        if ( ! $remove_settings ) {
            return;
        }

        // Remove main options
        delete_option( 'mt_integrated_labels_options' );
        delete_option( 'mt_integrated_labels_version' );
        delete_option( 'mt_integrated_labels_activated' );
        delete_option( 'mt_integrated_labels_deactivated' );
        
        // Remove warning flags
        delete_option( 'mt_integrated_labels_dhl_warning' );
        delete_option( 'mt_integrated_labels_webtoffee_warning' );
        delete_option( 'mt_integrated_labels_show_activation_notice' );

        // Remove any user meta related to the plugin
        global $wpdb;
        $wpdb->query(
            $wpdb->prepare(
                "DELETE FROM {$wpdb->usermeta} WHERE meta_key LIKE %s",
                'mt_integrated_labels_%'
            )
        );

        // Remove any order meta (use with extreme caution)
        // $wpdb->query(
        //     $wpdb->prepare(
        //         "DELETE FROM {$wpdb->postmeta} WHERE meta_key LIKE %s",
        //         '_mt_%'
        //     )
        // );
    }

    /**
     * Complete removal of plugin data (use only for uninstall).
     *
     * @since 1.0.0
     */
    public static function uninstall() {
        // Only run during actual uninstall
        if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
            return;
        }

        try {
            // Clear all cron events
            self::clear_cron_events();
            
            // Remove all files and directories
            self::remove_plugin_directories();
            
            // Remove database tables
            self::remove_database_tables();
            
            // Remove all options
            self::cleanup_options( true );
            
            // Remove capabilities
            self::remove_capabilities();
            
            // Log uninstall
            error_log( '[MT-Labels] Plugin uninstalled completely on ' . site_url() );
            
        } catch ( Exception $e ) {
            error_log( '[MT-Labels] Uninstall error: ' . $e->getMessage() );
        }
    }

    /**
     * Remove plugin directories completely.
     *
     * @since 1.0.0
     */
    private static function remove_plugin_directories() {
        $upload_dir = wp_upload_dir();
        $base_dir = $upload_dir['basedir'] . '/mt-integrated-labels';
        
        if ( is_dir( $base_dir ) ) {
            self::recursive_delete( $base_dir );
        }
    }

    /**
     * Recursively delete a directory and all its contents.
     *
     * @since 1.0.0
     * @param string $dir Directory path to delete.
     */
    private static function recursive_delete( $dir ) {
        if ( ! is_dir( $dir ) ) {
            return;
        }

        $files = array_diff( scandir( $dir ), array( '.', '..' ) );

        foreach ( $files as $file ) {
            $file_path = $dir . DIRECTORY_SEPARATOR . $file;
            if ( is_dir( $file_path ) ) {
                self::recursive_delete( $file_path );
            } else {
                unlink( $file_path );
            }
        }

        rmdir( $dir );
    }

    /**
     * Remove custom database tables.
     *
     * @since 1.0.0
     */
    private static function remove_database_tables() {
        global $wpdb;

        $tables = array(
            $wpdb->prefix . 'mt_integrated_labels_logs',
            $wpdb->prefix . 'mt_integrated_labels_cache'
        );

        foreach ( $tables as $table ) {
            if ( $wpdb->get_var( "SHOW TABLES LIKE '$table'" ) === $table ) {
                $wpdb->query( "DROP TABLE IF EXISTS $table" );
            }
        }
    }

    /**
     * Reset plugin to initial state (keeping settings).
     *
     * @since 1.0.0
     */
    public static function reset() {
        // Clear caches and temporary files but keep settings
        self::cleanup_temp_files();
        self::cleanup_cache();
        
        // Clear only temporary options
        delete_option( 'mt_integrated_labels_activated' );
        delete_option( 'mt_integrated_labels_deactivated' );
        delete_option( 'mt_integrated_labels_dhl_warning' );
        delete_option( 'mt_integrated_labels_webtoffee_warning' );
        
        error_log( '[MT-Labels] Plugin reset to initial state.' );
    }

    /**
     * Check if safe to deactivate (no pending operations).
     *
     * @since 1.0.0
     * @return bool True if safe to deactivate.
     */
    public static function is_safe_to_deactivate() {
        // Check for any pending cron jobs
        $pending_jobs = wp_get_scheduled_event( 'mt_extract_invoice_data_delayed' );
        if ( $pending_jobs ) {
            return false;
        }

        // Check for active PDF generation processes
        $upload_dir = wp_upload_dir();
        $temp_dir = $upload_dir['basedir'] . '/mt-integrated-labels/temp';
        
        if ( is_dir( $temp_dir ) ) {
            $recent_files = glob( $temp_dir . '/*' );
            foreach ( $recent_files as $file ) {
                // If file is less than 5 minutes old, consider it active
                if ( ( time() - filemtime( $file ) ) < 300 ) {
                    return false;
                }
            }
        }

        return true;
    }

    /**
     * Display admin notice before deactivation.
     *
     * @since 1.0.0
     */
    public static function deactivation_notice() {
        if ( ! self::is_safe_to_deactivate() ) {
            echo '<div class="notice notice-warning">';
            echo '<p><strong>' . __( 'MediaTronixs Integrated Labels:', 'mt-integrated-labels' ) . '</strong> ';
            echo __( 'There are pending operations. Please wait before deactivating.', 'mt-integrated-labels' );
            echo '</p></div>';
        }
    }
}

// Hook for deactivation notice
add_action( 'admin_notices', array( 'MT_Deactivator', 'deactivation_notice' ) );