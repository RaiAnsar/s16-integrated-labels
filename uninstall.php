<?php
/**
 * MediaTronixs Integrated Labels - Uninstall Script
 *
 * This file is executed when the plugin is uninstalled from WordPress.
 * It handles complete removal of all plugin data, settings, and files.
 *
 * @package MT_Integrated_Labels
 * @since   1.0.0
 */

// Exit if accessed directly or not during uninstall
if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
    exit;
}

// Ensure we're in the correct context
if ( ! current_user_can( 'activate_plugins' ) ) {
    return;
}

// Check if the plugin file exists
if ( ! file_exists( plugin_dir_path( __FILE__ ) . 'mt-integrated-labels.php' ) ) {
    return;
}

/**
 * Complete plugin uninstall procedure
 */
try {
    // Include the deactivator class for cleanup methods
    require_once plugin_dir_path( __FILE__ ) . 'includes/class-mt-deactivator.php';

    // Log the uninstall process start
    error_log( '[MT-Labels] Starting complete plugin uninstall on ' . site_url() );

    // 1. Clear all scheduled cron events
    mt_uninstall_clear_cron_events();

    // 2. Remove all plugin files and directories
    mt_uninstall_remove_files();

    // 3. Remove all database tables
    mt_uninstall_remove_database_tables();

    // 4. Remove all options and settings
    mt_uninstall_remove_options();

    // 5. Remove user capabilities
    mt_uninstall_remove_capabilities();

    // 6. Remove order metadata (optional - with confirmation)
    if ( defined( 'MT_INTEGRATED_LABELS_REMOVE_ORDER_META' ) && MT_INTEGRATED_LABELS_REMOVE_ORDER_META ) {
        mt_uninstall_remove_order_metadata();
    }

    // 7. Clean up WordPress transients and cache
    mt_uninstall_clean_cache();

    // Final log entry
    error_log( '[MT-Labels] Plugin uninstall completed successfully on ' . site_url() );

} catch ( Exception $e ) {
    error_log( '[MT-Labels] Uninstall error: ' . $e->getMessage() );
    
    // Don't fail silently - log the error but continue
    if ( defined( 'WP_DEBUG' ) && WP_DEBUG ) {
        error_log( '[MT-Labels] Uninstall stack trace: ' . $e->getTraceAsString() );
    }
}

/**
 * Clear all scheduled cron events
 */
function mt_uninstall_clear_cron_events() {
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
        
        // Clear all instances
        wp_clear_scheduled_hook( $hook );
    }
}

/**
 * Remove all plugin files and directories
 */
function mt_uninstall_remove_files() {
    $upload_dir = wp_upload_dir();
    $base_dir = $upload_dir['basedir'] . '/mt-integrated-labels';
    
    if ( is_dir( $base_dir ) ) {
        mt_uninstall_recursive_delete( $base_dir );
    }

    // Also clean any files in wp-content/uploads that might have been created
    $upload_files = glob( $upload_dir['basedir'] . '/integrated-label-*.pdf' );
    foreach ( $upload_files as $file ) {
        if ( is_file( $file ) ) {
            unlink( $file );
        }
    }
}

/**
 * Recursively delete a directory and all its contents
 */
function mt_uninstall_recursive_delete( $dir ) {
    if ( ! is_dir( $dir ) ) {
        return false;
    }

    $files = array_diff( scandir( $dir ), array( '.', '..' ) );

    foreach ( $files as $file ) {
        $file_path = $dir . DIRECTORY_SEPARATOR . $file;
        if ( is_dir( $file_path ) ) {
            mt_uninstall_recursive_delete( $file_path );
        } else {
            unlink( $file_path );
        }
    }

    return rmdir( $dir );
}

/**
 * Remove all custom database tables
 */
function mt_uninstall_remove_database_tables() {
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
 * Remove all plugin options and settings
 */
function mt_uninstall_remove_options() {
    // Main plugin options
    delete_option( 'mt_integrated_labels_options' );
    delete_option( 'mt_integrated_labels_version' );
    delete_option( 'mt_integrated_labels_activated' );
    delete_option( 'mt_integrated_labels_deactivated' );
    
    // Warning and notice flags
    delete_option( 'mt_integrated_labels_dhl_warning' );
    delete_option( 'mt_integrated_labels_webtoffee_warning' );
    delete_option( 'mt_integrated_labels_show_activation_notice' );
    
    // Settings cache and temporary options
    delete_option( 'mt_integrated_labels_settings_cache' );
    delete_option( 'mt_integrated_labels_temp_settings' );
    
    // Migration and upgrade flags
    delete_option( 'mt_integrated_labels_migration_complete' );
    delete_option( 'mt_integrated_labels_db_version' );
    
    // Performance and debug options
    delete_option( 'mt_integrated_labels_performance_data' );
    delete_option( 'mt_integrated_labels_error_log' );

    // Site-specific options (multisite)
    if ( is_multisite() ) {
        delete_site_option( 'mt_integrated_labels_network_options' );
        delete_site_option( 'mt_integrated_labels_network_version' );
    }

    // Remove any options that might have been created with dynamic names
    global $wpdb;
    $wpdb->query(
        $wpdb->prepare(
            "DELETE FROM {$wpdb->options} WHERE option_name LIKE %s",
            'mt_integrated_labels_%'
        )
    );

    // For multisite, clean site options too
    if ( is_multisite() ) {
        $wpdb->query(
            $wpdb->prepare(
                "DELETE FROM {$wpdb->sitemeta} WHERE meta_key LIKE %s",
                'mt_integrated_labels_%'
            )
        );
    }
}

/**
 * Remove user capabilities
 */
function mt_uninstall_remove_capabilities() {
    $roles = array( 'administrator', 'shop_manager', 'editor' );
    $capabilities = array(
        'generate_integrated_labels',
        'manage_integrated_labels',
        'edit_integrated_labels',
        'delete_integrated_labels'
    );

    foreach ( $roles as $role_name ) {
        $role = get_role( $role_name );
        if ( $role ) {
            foreach ( $capabilities as $cap ) {
                $role->remove_cap( $cap );
            }
        }
    }

    // Remove any user meta related to the plugin
    global $wpdb;
    $wpdb->query(
        $wpdb->prepare(
            "DELETE FROM {$wpdb->usermeta} WHERE meta_key LIKE %s",
            'mt_integrated_labels_%'
        )
    );
}

/**
 * Remove order metadata (use with caution)
 * This is optional and only runs if specifically enabled
 */
function mt_uninstall_remove_order_metadata() {
    global $wpdb;

    // Only remove if explicitly enabled via constant
    if ( ! defined( 'MT_INTEGRATED_LABELS_REMOVE_ORDER_META' ) || ! MT_INTEGRATED_LABELS_REMOVE_ORDER_META ) {
        return;
    }

    // Remove order meta data created by the plugin
    $meta_keys_to_remove = array(
        '_mt_dhl_processed_data',
        '_mt_dhl_extracted_data',
        '_mt_invoice_processed_data',
        '_mt_invoice_extracted_data',
        '_mt_integrated_label_generated',
        '_mt_integrated_label_file',
        '_mt_preferred_label_format',
        '_mt_label_generation_history',
        '_mt_last_label_generated',
        '_mt_label_download_count'
    );

    foreach ( $meta_keys_to_remove as $meta_key ) {
        $wpdb->query(
            $wpdb->prepare(
                "DELETE FROM {$wpdb->postmeta} WHERE meta_key = %s",
                $meta_key
            )
        );
    }

    // Remove any meta keys that start with our prefix
    $wpdb->query(
        $wpdb->prepare(
            "DELETE FROM {$wpdb->postmeta} WHERE meta_key LIKE %s",
            '_mt_integrated_labels_%'
        )
    );
}

/**
 * Clean up WordPress transients and cache
 */
function mt_uninstall_clean_cache() {
    // Remove transients
    $transients = array(
        'mt_integrated_labels_dependencies',
        'mt_integrated_labels_templates',
        'mt_integrated_labels_settings_cache',
        'mt_integrated_labels_system_status',
        'mt_integrated_labels_plugin_compatibility'
    );

    foreach ( $transients as $transient ) {
        delete_transient( $transient );
        delete_site_transient( $transient );
    }

    // Remove any transients that might have been created with dynamic names
    global $wpdb;
    $wpdb->query(
        $wpdb->prepare(
            "DELETE FROM {$wpdb->options} WHERE option_name LIKE %s OR option_name LIKE %s",
            '_transient_mt_integrated_labels_%',
            '_transient_timeout_mt_integrated_labels_%'
        )
    );

    // For multisite
    if ( is_multisite() ) {
        $wpdb->query(
            $wpdb->prepare(
                "DELETE FROM {$wpdb->sitemeta} WHERE meta_key LIKE %s OR meta_key LIKE %s",
                '_site_transient_mt_integrated_labels_%',
                '_site_transient_timeout_mt_integrated_labels_%'
            )
        );
    }

    // Clear object cache if available
    if ( function_exists( 'wp_cache_flush' ) ) {
        wp_cache_flush();
    }

    // Clear any plugin-specific cache
    if ( function_exists( 'wp_cache_delete_group' ) ) {
        wp_cache_delete_group( 'mt_integrated_labels' );
    }
}

/**
 * Cleanup log files if any were created outside the database
 */
function mt_uninstall_cleanup_log_files() {
    $log_locations = array(
        WP_CONTENT_DIR . '/debug.log',
        WP_CONTENT_DIR . '/uploads/wc-logs/',
        ini_get( 'error_log' )
    );

    // This is informational only - we don't actually clean other plugins' log files
    // Just clean up any specific log files we might have created
    $upload_dir = wp_upload_dir();
    $log_files = glob( $upload_dir['basedir'] . '/mt-integrated-labels-*.log' );
    
    foreach ( $log_files as $log_file ) {
        if ( is_file( $log_file ) ) {
            unlink( $log_file );
        }
    }
}

/**
 * Final verification that everything was cleaned up
 */
function mt_uninstall_verify_cleanup() {
    global $wpdb;
    
    $remaining_items = array();
    
    // Check for remaining options
    $options = $wpdb->get_results(
        $wpdb->prepare(
            "SELECT option_name FROM {$wpdb->options} WHERE option_name LIKE %s",
            'mt_integrated_labels_%'
        )
    );
    
    if ( ! empty( $options ) ) {
        $remaining_items['options'] = count( $options );
    }

    // Check for remaining tables
    $tables = $wpdb->get_results(
        "SHOW TABLES LIKE '{$wpdb->prefix}mt_integrated_labels_%'"
    );
    
    if ( ! empty( $tables ) ) {
        $remaining_items['tables'] = count( $tables );
    }

    // Log any remaining items
    if ( ! empty( $remaining_items ) ) {
        error_log( '[MT-Labels] Uninstall incomplete - remaining items: ' . print_r( $remaining_items, true ) );
    }

    return empty( $remaining_items );
}

// Run final verification
mt_uninstall_verify_cleanup();

// Clear any final caches
wp_cache_flush();