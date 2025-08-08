<?php
/**
 * Helper Functions for MediaTronixs Integrated Labels
 *
 * This file contains utility functions for settings, logging, data formatting,
 * and WordPress integration for the MT Integrated Labels plugin.
 *
 * @package MT_Integrated_Labels
 * @since   1.0.0
 */

// Exit if accessed directly.
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

// Note: mt_integrated_labels_get_option and mt_integrated_labels_update_option
// are defined in the main plugin file mt-integrated-labels.php

/**
 * Log messages with order context.
 *
 * @since 1.0.0
 * @param int    $order_id Order ID for context.
 * @param string $component Component that is logging (e.g., 'dhl', 'invoice', 'template').
 * @param string $level     Log level (info, warning, error).
 * @param string $message   Log message.
 */
function mt_integrated_labels_log_message( $order_id, $component, $level, $message ) {
    // Only log if WP_DEBUG is enabled or if it's an error
    if ( ! defined( 'WP_DEBUG' ) || ( ! WP_DEBUG && 'error' !== $level ) ) {
        return;
    }

    $context = '';
    if ( $order_id ) {
        $context = "[Order:{$order_id}] ";
    }

    $log_message = sprintf(
        '[MT-Labels] %s[%s] %s: %s',
        $context,
        strtoupper( $component ),
        strtoupper( $level ),
        $message
    );

    // Use WooCommerce logger if available
    if ( function_exists( 'wc_get_logger' ) ) {
        $logger = wc_get_logger();
        $logger->log( $level, $log_message, array( 'source' => 'mt-integrated-labels' ) );
    } else {
        // Fallback to error_log
        error_log( $log_message );
    }
}

/**
 * Check if both DHL and invoice data are available for an order.
 *
 * @since 1.0.0
 * @param int $order_id Order ID to check.
 * @return array Status array with dhl_ready, invoice_ready, and both_ready flags.
 */
function mt_integrated_labels_check_order_readiness( $order_id ) {
    $dhl_data = get_post_meta( $order_id, '_mt_dhl_processed_data', true );
    $invoice_data = get_post_meta( $order_id, '_mt_invoice_processed_data', true );
    
    // Also check extracted data as fallback
    if ( empty( $dhl_data ) ) {
        $dhl_data = get_post_meta( $order_id, '_mt_dhl_extracted_data', true );
    }
    
    if ( empty( $invoice_data ) ) {
        $invoice_data = get_post_meta( $order_id, '_mt_invoice_extracted_data', true );
    }

    $dhl_ready = ! empty( $dhl_data ) && is_array( $dhl_data );
    $invoice_ready = ! empty( $invoice_data ) && is_array( $invoice_data );

    return array(
        'dhl_ready'    => $dhl_ready,
        'invoice_ready' => $invoice_ready,
        'both_ready'   => $dhl_ready && $invoice_ready,
        'order_id'     => $order_id
    );
}

/**
 * Format currency amount for display.
 *
 * @since 1.0.0
 * @param float  $amount   Amount to format.
 * @param string $currency Currency code.
 * @return string Formatted currency amount.
 */
function mt_integrated_labels_format_currency( $amount, $currency = '' ) {
    if ( empty( $currency ) ) {
        $currency = get_woocommerce_currency();
    }

    return wc_price( $amount, array( 'currency' => $currency ) );
}

/**
 * Sanitize template format.
 *
 * @since 1.0.0
 * @param string $format Template format to sanitize.
 * @return string Sanitized template format.
 */
function mt_integrated_labels_sanitize_template_format( $format ) {
    $allowed_formats = array( 'a4', '6x4', 's8' );
    $format = sanitize_text_field( $format );
    
    return in_array( $format, $allowed_formats, true ) ? $format : 'a4';
}

/**
 * Get default template format based on order data.
 *
 * @since 1.0.0
 * @param WC_Order $order Order object.
 * @return string Default template format.
 */
function mt_integrated_labels_get_default_template( $order = null ) {
    $default = mt_integrated_labels_get_option( 'default_template', 'a4' );
    
    if ( ! $order ) {
        return $default;
    }

    // Check for order-specific preference
    $order_preference = $order->get_meta( '_mt_preferred_label_format' );
    if ( ! empty( $order_preference ) ) {
        return mt_integrated_labels_sanitize_template_format( $order_preference );
    }

    // Use international format for non-UK orders
    if ( 'GB' !== $order->get_shipping_country() ) {
        return 'a4';
    }

    // Use A4 for high-value orders
    if ( $order->get_total() > 100 ) {
        return 'a4';
    }

    return $default;
}

/**
 * Get human-readable template name.
 *
 * @since 1.0.0
 * @param string $format Template format code.
 * @return string Human-readable template name.
 */
function mt_integrated_labels_get_template_name( $format ) {
    $names = array(
        'a4'  => __( 'A4 Standard Label', 'mt-integrated-labels' ),
        '6x4' => __( '6×4 Thermal Label', 'mt-integrated-labels' ),
        's8'  => __( 'S8 Integrated Label', 'mt-integrated-labels' )
    );

    return isset( $names[ $format ] ) ? $names[ $format ] : $format;
}

/**
 * Check if user can generate labels.
 *
 * @since 1.0.0
 * @param int $user_id User ID to check (default: current user).
 * @return bool True if user can generate labels.
 */
function mt_integrated_labels_user_can_generate( $user_id = 0 ) {
    if ( ! $user_id ) {
        $user_id = get_current_user_id();
    }

    return user_can( $user_id, 'edit_shop_orders' );
}

/**
 * Get order status display name.
 *
 * @since 1.0.0
 * @param string $status Order status.
 * @return string Display name for status.
 */
function mt_integrated_labels_get_order_status_name( $status ) {
    if ( function_exists( 'wc_get_order_status_name' ) ) {
        return wc_get_order_status_name( $status );
    }

    $statuses = array(
        'pending'    => __( 'Pending payment', 'mt-integrated-labels' ),
        'processing' => __( 'Processing', 'mt-integrated-labels' ),
        'on-hold'    => __( 'On hold', 'mt-integrated-labels' ),
        'completed'  => __( 'Completed', 'mt-integrated-labels' ),
        'cancelled'  => __( 'Cancelled', 'mt-integrated-labels' ),
        'refunded'   => __( 'Refunded', 'mt-integrated-labels' ),
        'failed'     => __( 'Failed', 'mt-integrated-labels' )
    );

    return isset( $statuses[ $status ] ) ? $statuses[ $status ] : $status;
}

/**
 * Generate unique filename for PDF.
 *
 * @since 1.0.0
 * @param int    $order_id Order ID.
 * @param string $format   Template format.
 * @param string $suffix   Optional suffix.
 * @return string Generated filename.
 */
function mt_integrated_labels_generate_filename( $order_id, $format, $suffix = '' ) {
    $timestamp = current_time( 'Y-m-d-H-i-s' );
    $filename = "integrated-label-{$order_id}-{$format}-{$timestamp}";
    
    if ( ! empty( $suffix ) ) {
        $filename .= "-{$suffix}";
    }
    
    return $filename . '.pdf';
}

/**
 * Clean up old temporary files.
 *
 * @since 1.0.0
 * @param int $max_age Maximum age in seconds (default: 24 hours).
 */
function mt_integrated_labels_cleanup_temp_files( $max_age = 86400 ) {
    $upload_dir = wp_upload_dir();
    $cache_dir = $upload_dir['basedir'] . '/mt-integrated-labels/cache/';
    
    if ( ! is_dir( $cache_dir ) ) {
        return;
    }

    $files = glob( $cache_dir . '*.pdf' );
    $deleted_count = 0;

    foreach ( $files as $file ) {
        if ( is_file( $file ) && ( time() - filemtime( $file ) ) > $max_age ) {
            if ( unlink( $file ) ) {
                $deleted_count++;
                
                // Also try to delete corresponding .meta file
                $meta_file = str_replace( '.pdf', '.meta', $file );
                if ( file_exists( $meta_file ) ) {
                    unlink( $meta_file );
                }
            }
        }
    }

    if ( $deleted_count > 0 ) {
        mt_integrated_labels_log_message( 0, 'cleanup', 'info', "Cleaned up {$deleted_count} temporary files." );
    }
}

/**
 * Format file size for display.
 *
 * @since 1.0.0
 * @param int $bytes File size in bytes.
 * @return string Formatted file size.
 */
function mt_integrated_labels_format_file_size( $bytes ) {
    if ( $bytes >= 1073741824 ) {
        return number_format( $bytes / 1073741824, 2 ) . ' GB';
    } elseif ( $bytes >= 1048576 ) {
        return number_format( $bytes / 1048576, 2 ) . ' MB';
    } elseif ( $bytes >= 1024 ) {
        return number_format( $bytes / 1024, 2 ) . ' KB';
    } else {
        return $bytes . ' B';
    }
}

/**
 * Get plugin version.
 *
 * @since 1.0.0
 * @return string Plugin version.
 */
function mt_integrated_labels_get_version() {
    if ( defined( 'MT_INTEGRATED_LABELS_VERSION' ) ) {
        return MT_INTEGRATED_LABELS_VERSION;
    }

    // Try to get from plugin file
    $plugin_data = get_file_data( MT_INTEGRATED_LABELS_PLUGIN_FILE, array( 'Version' => 'Version' ) );
    return isset( $plugin_data['Version'] ) ? $plugin_data['Version'] : '1.0.0';
}

/**
 * Get dependency check details.
 *
 * @since 1.0.0
 * @return array Array of dependency check results.
 */
function mt_integrated_labels_get_dependency_details() {
    $dependencies = array(
        'woocommerce' => array(
            'name'    => 'WooCommerce',
            'check'   => class_exists( 'WooCommerce' ),
            'version' => defined( 'WC_VERSION' ) ? WC_VERSION : 'Unknown'
        ),
        'dhl_plugin' => array(
            'name'    => 'DHL for WooCommerce',
            'check'   => class_exists( 'PR_DHL_WC' ) || defined( 'PR_DHL_VERSION' ),
            'version' => defined( 'PR_DHL_VERSION' ) ? PR_DHL_VERSION : 'Unknown'
        ),
        'webtoffee' => array(
            'name'    => 'WebToffee Invoice Addon',
            'check'   => class_exists( 'Wt_Woocommerce_Invoice_Addon' ) || defined( 'WT_WOOCOMMERCE_INVOICE_ADDON_VERSION' ),
            'version' => defined( 'WT_WOOCOMMERCE_INVOICE_ADDON_VERSION' ) ? WT_WOOCOMMERCE_INVOICE_ADDON_VERSION : 'Unknown'
        )
    );

    return $dependencies;
}

/**
 * Display admin notice.
 *
 * @since 1.0.0
 * @param string $message Notice message.
 * @param string $type    Notice type (success, error, warning, info).
 */
function mt_integrated_labels_admin_notice( $message, $type = 'info' ) {
    $allowed_types = array( 'success', 'error', 'warning', 'info' );
    if ( ! in_array( $type, $allowed_types, true ) ) {
        $type = 'info';
    }

    add_action( 'admin_notices', function() use ( $message, $type ) {
        printf(
            '<div class="notice notice-%s is-dismissible"><p><strong>%s:</strong> %s</p></div>',
            esc_attr( $type ),
            esc_html__( 'MediaTronixs Integrated Labels', 'mt-integrated-labels' ),
            esc_html( $message )
        );
    } );
}

/**
 * Delayed extraction of invoice data (used by cron).
 *
 * @since 1.0.0
 * @param int $order_id Order ID.
 */
function mt_extract_invoice_data_delayed( $order_id ) {
    if ( ! $order_id ) {
        return;
    }

    $order = wc_get_order( $order_id );
    if ( ! $order ) {
        return;
    }

    // Try to get invoice connector and extract data
    if ( class_exists( 'MT_Invoice_Connector' ) ) {
        $invoice_connector = new MT_Invoice_Connector();
        $invoice_connector->extract_invoice_data_from_order( $order_id );
    }
}

// Register the delayed extraction action
add_action( 'mt_extract_invoice_data_delayed', 'mt_extract_invoice_data_delayed' );

/**
 * Schedule cleanup of temporary files.
 *
 * @since 1.0.0
 */
function mt_integrated_labels_schedule_cleanup() {
    if ( ! wp_next_scheduled( 'mt_integrated_labels_cleanup' ) ) {
        wp_schedule_event( time(), 'daily', 'mt_integrated_labels_cleanup' );
    }
}

/**
 * Unschedule cleanup of temporary files.
 *
 * @since 1.0.0
 */
function mt_integrated_labels_unschedule_cleanup() {
    $timestamp = wp_next_scheduled( 'mt_integrated_labels_cleanup' );
    if ( $timestamp ) {
        wp_unschedule_event( $timestamp, 'mt_integrated_labels_cleanup' );
    }
}

// Register cleanup action
add_action( 'mt_integrated_labels_cleanup', 'mt_integrated_labels_cleanup_temp_files' );