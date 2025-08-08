<?php
/**
 * Plugin Name: MediaTronixs Integrated Labels
 * Plugin URI:  https://mediatronixs.com/integrated-labels
 * Description: Integrates DHL shipping labels with packing slips into single printable documents. Supports A4, 6x4, S8, and S16 label formats for efficient order processing.
 * Version:     1.0.0
 * Author:      MediaTronixs Development Team
 * Author URI:  https://mediatronixs.com
 * License:     GPL-2.0+
 * License URI: http://www.gnu.org/licenses/gpl-2.0.txt
 * Text Domain: mt-integrated-labels
 * Domain Path: /languages
 * Requires at least: 6.0
 * Tested up to: 6.8
 * Requires PHP: 8.3
 * WC requires at least: 8.0
 * WC tested up to: 10.0
 * Network: false
 */

// Exit if accessed directly.
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

// PHP version check for PHP 8.3 requirements
if ( version_compare( PHP_VERSION, '8.3', '<' ) ) {
    add_action( 'admin_notices', function() {
        echo '<div class="notice notice-error"><p>';
        printf(
            /* translators: %s: Current PHP version */
            esc_html__( 'MediaTronixs Integrated Labels requires PHP 8.3 or higher. You are running PHP %s. Please upgrade your PHP version.', 'mt-integrated-labels' ),
            esc_html( PHP_VERSION )
        );
        echo '</p></div>';
    } );
    return;
}

// Define plugin constants.
define( 'MT_INTEGRATED_LABELS_VERSION', '1.0.0' );
define( 'MT_INTEGRATED_LABELS_PLUGIN_FILE', __FILE__ );
define( 'MT_INTEGRATED_LABELS_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
define( 'MT_INTEGRATED_LABELS_PLUGIN_URL', plugin_dir_url( __FILE__ ) );
define( 'MT_INTEGRATED_LABELS_INCLUDES_DIR', MT_INTEGRATED_LABELS_PLUGIN_DIR . 'includes/' );
define( 'MT_INTEGRATED_LABELS_TEMPLATES_DIR', MT_INTEGRATED_LABELS_PLUGIN_DIR . 'templates/' );
define( 'MT_INTEGRATED_LABELS_ASSETS_URL', MT_INTEGRATED_LABELS_PLUGIN_URL . 'assets/' );

/**
 * Check for required dependencies before plugin initialization.
 *
 * @return bool True if all dependencies are met, false otherwise.
 */
function mt_integrated_labels_check_dependencies() {
    $missing_plugins = array();
    
    // Check for WooCommerce
    if ( ! class_exists( 'WooCommerce' ) ) {
        $missing_plugins[] = array(
            'name' => 'WooCommerce',
            'slug' => 'woocommerce',
            'file' => 'woocommerce/woocommerce.php'
        );
    }
    
    // Check for DHL plugin (updated to match actual DHL plugin class)
    if ( ! class_exists( 'PR_DHL_WC' ) && ! function_exists( 'pr_dhl_woocommerce_init' ) ) {
        $missing_plugins[] = array(
            'name' => 'DHL for WooCommerce',
            'slug' => 'dhl-for-woocommerce',
            'file' => 'dhl-for-woocommerce/pr-dhl-woocommerce.php'
        );
    }
    
    // WebToffee is no longer required - we build our own packing slip
    
    if ( ! empty( $missing_plugins ) ) {
        add_action( 'admin_notices', function() use ( $missing_plugins ) {
            mt_integrated_labels_display_dependency_notice( $missing_plugins );
        } );
        return false;
    }
    
    return true;
}

/**
 * Display admin notice for missing plugin dependencies.
 *
 * @param array $missing_plugins Array of missing plugin information.
 */
function mt_integrated_labels_display_dependency_notice( $missing_plugins ) {
    $class = 'notice notice-error is-dismissible';
    $message = __( 'MediaTronixs Integrated Labels requires the following plugins to be installed and active:', 'mt-integrated-labels' );
    
    echo '<div class="' . esc_attr( $class ) . '">';
    echo '<p><strong>' . esc_html( $message ) . '</strong></p>';
    echo '<ul>';
    
    foreach ( $missing_plugins as $plugin ) {
        echo '<li>' . esc_html( $plugin['name'] ) . '</li>';
    }
    
    echo '</ul>';
    echo '<p>' . esc_html__( 'Please install and activate these plugins before using MediaTronixs Integrated Labels.', 'mt-integrated-labels' ) . '</p>';
    echo '</div>';
}

/**
 * Plugin activation hook.
 * Checks dependencies and creates necessary database tables/options.
 */
function mt_integrated_labels_activate() {
    // Check dependencies during activation
    if ( ! mt_integrated_labels_check_dependencies() ) {
        deactivate_plugins( plugin_basename( __FILE__ ) );
        wp_die( 
            esc_html__( 'MediaTronixs Integrated Labels cannot be activated. Please ensure WooCommerce and DHL for WooCommerce plugins are installed and active.', 'mt-integrated-labels' ),
            esc_html__( 'Plugin Activation Error', 'mt-integrated-labels' ),
            array( 'back_link' => true )
        );
    }
    
    // Set default options
    $default_options = array(
        'default_template' => 'a4',
        'auto_generate' => 'no',
        'include_branding' => 'yes',
        'pdf_quality' => 'high',
        'cache_enabled' => 'yes',
        'log_level' => 'error'
    );
    
    add_option( 'mt_integrated_labels_options', $default_options );
    
    // Create log table if it doesn't exist
    mt_integrated_labels_create_log_table();
    
    // Log activation
    error_log( 'MediaTronixs Integrated Labels v' . MT_INTEGRATED_LABELS_VERSION . ' activated successfully.' );
}

/**
 * Plugin deactivation hook.
 * Performs cleanup tasks.
 */
function mt_integrated_labels_deactivate() {
    // Clear any scheduled events
    wp_clear_scheduled_hook( 'mt_integrated_labels_cleanup' );
    
    // Clear transients and cache
    delete_transient( 'mt_integrated_labels_cache' );
    
    // Log deactivation
    error_log( 'MediaTronixs Integrated Labels deactivated.' );
}

/**
 * Create log table for plugin activities.
 */
function mt_integrated_labels_create_log_table() {
    global $wpdb;
    
    $table_name = $wpdb->prefix . 'mt_integrated_labels_log';
    
    $charset_collate = $wpdb->get_charset_collate();
    
    $sql = "CREATE TABLE $table_name (
        id mediumint(9) NOT NULL AUTO_INCREMENT,
        order_id bigint(20) NOT NULL,
        label_type varchar(20) NOT NULL,
        status varchar(20) NOT NULL,
        message text,
        created_at datetime DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (id),
        KEY order_id (order_id),
        KEY status (status),
        KEY created_at (created_at)
    ) $charset_collate;";
    
    require_once( ABSPATH . 'wp-admin/includes/upgrade.php' );
    dbDelta( $sql );
}

/**
 * Initialize the plugin.
 * Loads required files and initializes the main plugin class.
 */
function mt_integrated_labels_init() {
    // Check dependencies before initialization
    if ( ! mt_integrated_labels_check_dependencies() ) {
        return;
    }
    
    // Load text domain for internationalization
    load_plugin_textdomain( 
        'mt-integrated-labels', 
        false, 
        dirname( plugin_basename( __FILE__ ) ) . '/languages' 
    );
    
    // Load helper functions first
    require_once MT_INTEGRATED_LABELS_INCLUDES_DIR . 'helpers.php';
    
    // Load required files
    require_once MT_INTEGRATED_LABELS_INCLUDES_DIR . 'class-mt-integrated-labels.php';
    require_once MT_INTEGRATED_LABELS_INCLUDES_DIR . 'class-mt-dhl-connector.php';
    require_once MT_INTEGRATED_LABELS_INCLUDES_DIR . 'class-mt-invoice-connector.php';
    require_once MT_INTEGRATED_LABELS_INCLUDES_DIR . 'class-mt-template-manager.php';
    require_once MT_INTEGRATED_LABELS_INCLUDES_DIR . 'class-mt-pdf-generator.php';
    require_once MT_INTEGRATED_LABELS_INCLUDES_DIR . 'class-mt-admin-interface.php';
    require_once MT_INTEGRATED_LABELS_INCLUDES_DIR . 'class-mt-settings.php';
    
    // Initialize the main plugin class
    MT_Integrated_Labels::get_instance();
}

/**
 * Get plugin option with default fallback.
 *
    $settings = new MT_Settings();
 * @param string $key     The option key.
 * @param mixed  $default Default value if option doesn't exist.
 * @return mixed The option value or default.
 */
function mt_integrated_labels_get_option( $key, $default = null ) {
    $options = get_option( 'mt_integrated_labels_options', array() );
    return isset( $options[ $key ] ) ? $options[ $key ] : $default;
}

/**
 * Update plugin option.
 *
 * @param string $key   The option key.
 * @param mixed  $value The option value.
 * @return bool True if option was updated, false otherwise.
 */
function mt_integrated_labels_update_option( $key, $value ) {
    $options = get_option( 'mt_integrated_labels_options', array() );
    $options[ $key ] = $value;
    return update_option( 'mt_integrated_labels_options', $options );
}

/**
 * Log plugin activities.
 *
 * @param int    $order_id    WooCommerce order ID.
 * @param string $label_type  Type of label (a4, 6x4, s8).
 * @param string $status      Status (success, error, warning).
 * @param string $message     Log message.
 */
function mt_integrated_labels_log( $order_id, $label_type, $status, $message ) {
    global $wpdb;
    
    $log_level = mt_integrated_labels_get_option( 'log_level', 'error' );
    
    // Check if we should log this level
    $log_levels = array( 'error' => 1, 'warning' => 2, 'info' => 3, 'debug' => 4 );
    $current_level = isset( $log_levels[ $log_level ] ) ? $log_levels[ $log_level ] : 1;
    $message_level = isset( $log_levels[ $status ] ) ? $log_levels[ $status ] : 1;
    
    if ( $message_level > $current_level ) {
        return;
    }
    
    $table_name = $wpdb->prefix . 'mt_integrated_labels_log';
    
    $wpdb->insert(
        $table_name,
        array(
            'order_id'   => absint( $order_id ),
            'label_type' => sanitize_text_field( $label_type ),
            'status'     => sanitize_text_field( $status ),
            'message'    => sanitize_textarea_field( $message )
        ),
        array( '%d', '%s', '%s', '%s' )
    );
    
    // Also log to WordPress error log for critical errors
    if ( 'error' === $status ) {
        error_log( "MT Integrated Labels Error (Order #{$order_id}): {$message}" );
    }
}

/**
 * Check if plugin is compatible with current environment.
 *
 * @return bool True if compatible, false otherwise.
 */
function mt_integrated_labels_is_compatible() {
    // Check PHP version
    if ( version_compare( PHP_VERSION, '8.3', '<' ) ) {
        return false;
    }
    
    // Check WordPress version
    if ( version_compare( get_bloginfo( 'version' ), '6.0', '<' ) ) {
        return false;
    }
    
    // Check WooCommerce version if active
    if ( defined( 'WC_VERSION' ) ) {
        if ( version_compare( WC_VERSION, '8.0', '<' ) ) {
            return false;
        }
    }
    
    return true;
}

/**
 * Display compatibility notice if environment is not supported.
 */
function mt_integrated_labels_compatibility_notice() {
    $class = 'notice notice-error';
    $message = __( 'MediaTronixs Integrated Labels requires PHP 8.3+, WordPress 6.0+, and WooCommerce 8.0+ to function properly.', 'mt-integrated-labels' );
    
    printf( '<div class="%1$s"><p>%2$s</p></div>', esc_attr( $class ), esc_html( $message ) );
}

// Register activation and deactivation hooks
register_activation_hook( __FILE__, 'mt_integrated_labels_activate' );
register_deactivation_hook( __FILE__, 'mt_integrated_labels_deactivate' );

// Declare HPOS (High Performance Order Storage) compatibility
add_action( 'before_woocommerce_init', function() {
    if ( class_exists( \Automattic\WooCommerce\Utilities\FeaturesUtil::class ) ) {
        \Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'custom_order_tables', __FILE__, true );
        \Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'orders_cache', __FILE__, true );
    }
} );

// Check compatibility before initialization
if ( ! mt_integrated_labels_is_compatible() ) {
    add_action( 'admin_notices', 'mt_integrated_labels_compatibility_notice' );
    return;
}

// Initialize plugin after all plugins are loaded
add_action( 'plugins_loaded', 'mt_integrated_labels_init', 20 );

// Add plugin action links
add_filter( 'plugin_action_links_' . plugin_basename( __FILE__ ), function( $links ) {
    $settings_link = '<a href="' . admin_url( 'admin.php?page=mt-integrated-labels' ) . '">' . 
                     esc_html__( 'Settings', 'mt-integrated-labels' ) . '</a>';
    array_unshift( $links, $settings_link );
    return $links;
} );

// Add plugin row meta
add_filter( 'plugin_row_meta', function( $links, $file ) {
    if ( plugin_basename( __FILE__ ) === $file ) {
        $row_meta = array(
            'docs' => '<a href="https://mediatronixs.com/docs/integrated-labels" target="_blank">' . 
                      esc_html__( 'Documentation', 'mt-integrated-labels' ) . '</a>',
            'support' => '<a href="https://mediatronixs.com/support" target="_blank">' . 
                         esc_html__( 'Support', 'mt-integrated-labels' ) . '</a>',
        );
        return array_merge( $links, $row_meta );
    }
    return $links;
}, 10, 2 );