<?php
/**
 * Settings management for MediaTronixs Integrated Labels
 *
 * @package MT_Integrated_Labels
 * @since 1.0.0
 */

// Exit if accessed directly.
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * MT_Integrated_Labels_Settings class.
 */
class MT_Integrated_Labels_Settings {

    /**
     * Single instance of the class.
     *
     * @var MT_Integrated_Labels_Settings
     */
    private static $instance = null;

    /**
     * Settings option key.
     *
     * @var string
     */
    private $option_key = 'mt_integrated_labels_settings';

    /**
     * Default settings.
     *
     * @var array
     */
    private $defaults = array(
        'default_template' => 'a4',
        'auto_generate' => 'no',
        'include_branding' => 'yes',
        'pdf_quality' => 'high',
        'cache_enabled' => 'yes',
        'log_level' => 'error',
        'enable_a4' => 'yes',
        'enable_6x4' => 'yes',
        'enable_s8' => 'yes',
        'enable_s16' => 'yes',
        'dhl_label_selection' => 'latest',
        'invoice_selection' => 'latest'
    );

    /**
     * Constructor.
     */
    private function __construct() {
        $this->init_hooks();
    }

    /**
     * Get class instance.
     *
     * @return MT_Integrated_Labels_Settings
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
        add_action( 'admin_init', array( $this, 'register_settings' ) );
        // Menu is handled by admin interface class
    }

    /**
     * Register plugin settings.
     */
    public function register_settings() {
        register_setting(
            'mt_integrated_labels_settings',
            $this->option_key,
            array(
                'sanitize_callback' => array( $this, 'sanitize_settings' )
            )
        );
    }

    /**
     * Add admin menu.
     */
    public function add_admin_menu() {
        add_submenu_page(
            'woocommerce',
            __( 'Integrated Labels Settings', 'mt-integrated-labels' ),
            __( 'Label Settings', 'mt-integrated-labels' ),
            'manage_woocommerce',
            'mt-integrated-labels',
            array( $this, 'settings_page' )
        );
    }

    /**
     * Display settings page.
     */
    public function settings_page() {
        $settings = $this->get_settings();
        ?>
        <div class="wrap">
            <h1><?php echo esc_html( get_admin_page_title() ); ?></h1>
            
            <form method="post" action="options.php">
                <?php settings_fields( 'mt_integrated_labels_settings' ); ?>
                
                <table class="form-table">
                    <tr>
                        <th scope="row">
                            <label for="default_template"><?php esc_html_e( 'Default Template', 'mt-integrated-labels' ); ?></label>
                        </th>
                        <td>
                            <select name="<?php echo esc_attr( $this->option_key ); ?>[default_template]" id="default_template">
                                <option value="a4" <?php selected( $settings['default_template'], 'a4' ); ?>><?php esc_html_e( 'A4 Format', 'mt-integrated-labels' ); ?></option>
                                <option value="6x4" <?php selected( $settings['default_template'], '6x4' ); ?>><?php esc_html_e( '6×4 Format', 'mt-integrated-labels' ); ?></option>
                                <option value="s8" <?php selected( $settings['default_template'], 's8' ); ?>><?php esc_html_e( 'S8 Format', 'mt-integrated-labels' ); ?></option>
                                <option value="s16" <?php selected( $settings['default_template'], 's16' ); ?>><?php esc_html_e( 'S16 Format', 'mt-integrated-labels' ); ?></option>
                            </select>
                            <p class="description"><?php esc_html_e( 'Choose the default template format for integrated labels.', 'mt-integrated-labels' ); ?></p>
                        </td>
                    </tr>
                    
                    <tr>
                        <th scope="row">
                            <label for="auto_generate"><?php esc_html_e( 'Auto Generate', 'mt-integrated-labels' ); ?></label>
                        </th>
                        <td>
                            <input type="checkbox" name="<?php echo esc_attr( $this->option_key ); ?>[auto_generate]" id="auto_generate" value="yes" <?php checked( $settings['auto_generate'], 'yes' ); ?>>
                            <label for="auto_generate"><?php esc_html_e( 'Automatically generate integrated labels when both DHL and invoice data are available', 'mt-integrated-labels' ); ?></label>
                        </td>
                    </tr>
                    
                    <tr>
                        <th scope="row">
                            <label for="include_branding"><?php esc_html_e( 'Include Branding', 'mt-integrated-labels' ); ?></label>
                        </th>
                        <td>
                            <input type="checkbox" name="<?php echo esc_attr( $this->option_key ); ?>[include_branding]" id="include_branding" value="yes" <?php checked( $settings['include_branding'], 'yes' ); ?>>
                            <label for="include_branding"><?php esc_html_e( 'Include company branding and logo in integrated labels', 'mt-integrated-labels' ); ?></label>
                        </td>
                    </tr>
                    
                    <tr>
                        <th scope="row">
                            <label for="pdf_quality"><?php esc_html_e( 'PDF Quality', 'mt-integrated-labels' ); ?></label>
                        </th>
                        <td>
                            <select name="<?php echo esc_attr( $this->option_key ); ?>[pdf_quality]" id="pdf_quality">
                                <option value="low" <?php selected( $settings['pdf_quality'], 'low' ); ?>><?php esc_html_e( 'Low (Faster)', 'mt-integrated-labels' ); ?></option>
                                <option value="medium" <?php selected( $settings['pdf_quality'], 'medium' ); ?>><?php esc_html_e( 'Medium', 'mt-integrated-labels' ); ?></option>
                                <option value="high" <?php selected( $settings['pdf_quality'], 'high' ); ?>><?php esc_html_e( 'High (Better Quality)', 'mt-integrated-labels' ); ?></option>
                            </select>
                            <p class="description"><?php esc_html_e( 'Higher quality results in larger file sizes but better print quality.', 'mt-integrated-labels' ); ?></p>
                        </td>
                    </tr>
                    
                    <tr>
                        <th scope="row">
                            <?php esc_html_e( 'Enabled Label Formats', 'mt-integrated-labels' ); ?>
                        </th>
                        <td>
                            <fieldset>
                                <label>
                                    <input type="checkbox" name="<?php echo esc_attr( $this->option_key ); ?>[enable_a4]" value="yes" <?php checked( $settings['enable_a4'], 'yes' ); ?>>
                                    <?php esc_html_e( 'Enable A4 Format', 'mt-integrated-labels' ); ?>
                                </label><br>
                                <label>
                                    <input type="checkbox" name="<?php echo esc_attr( $this->option_key ); ?>[enable_6x4]" value="yes" <?php checked( $settings['enable_6x4'], 'yes' ); ?>>
                                    <?php esc_html_e( 'Enable 6×4 Format', 'mt-integrated-labels' ); ?>
                                </label><br>
                                <label>
                                    <input type="checkbox" name="<?php echo esc_attr( $this->option_key ); ?>[enable_s8]" value="yes" <?php checked( $settings['enable_s8'], 'yes' ); ?>>
                                    <?php esc_html_e( 'Enable S8 Format', 'mt-integrated-labels' ); ?>
                                </label><br>
                                <label>
                                    <input type="checkbox" name="<?php echo esc_attr( $this->option_key ); ?>[enable_s16]" value="yes" <?php checked( $settings['enable_s16'], 'yes' ); ?>>
                                    <?php esc_html_e( 'Enable S16 Format', 'mt-integrated-labels' ); ?>
                                </label>
                            </fieldset>
                            <p class="description"><?php esc_html_e( 'Choose which label formats to enable for your store.', 'mt-integrated-labels' ); ?></p>
                        </td>
                    </tr>
                    
                    <tr>
                        <th scope="row">
                            <label for="dhl_label_selection"><?php esc_html_e( 'DHL Label Selection', 'mt-integrated-labels' ); ?></label>
                        </th>
                        <td>
                            <select name="<?php echo esc_attr( $this->option_key ); ?>[dhl_label_selection]" id="dhl_label_selection">
                                <option value="latest" <?php selected( $settings['dhl_label_selection'], 'latest' ); ?>><?php esc_html_e( 'Latest DHL Label', 'mt-integrated-labels' ); ?></option>
                                <option value="select" <?php selected( $settings['dhl_label_selection'], 'select' ); ?>><?php esc_html_e( 'Select from Available Labels', 'mt-integrated-labels' ); ?></option>
                                <option value="all" <?php selected( $settings['dhl_label_selection'], 'all' ); ?>><?php esc_html_e( 'Include All Labels', 'mt-integrated-labels' ); ?></option>
                            </select>
                            <p class="description"><?php esc_html_e( 'Choose how to handle multiple DHL labels for an order.', 'mt-integrated-labels' ); ?></p>
                        </td>
                    </tr>
                    
                    <tr>
                        <th scope="row">
                            <label for="invoice_selection"><?php esc_html_e( 'Invoice Selection', 'mt-integrated-labels' ); ?></label>
                        </th>
                        <td>
                            <select name="<?php echo esc_attr( $this->option_key ); ?>[invoice_selection]" id="invoice_selection">
                                <option value="latest" <?php selected( $settings['invoice_selection'], 'latest' ); ?>><?php esc_html_e( 'Latest Invoice', 'mt-integrated-labels' ); ?></option>
                                <option value="select" <?php selected( $settings['invoice_selection'], 'select' ); ?>><?php esc_html_e( 'Select from Available Invoices', 'mt-integrated-labels' ); ?></option>
                                <option value="all" <?php selected( $settings['invoice_selection'], 'all' ); ?>><?php esc_html_e( 'Include All Invoices', 'mt-integrated-labels' ); ?></option>
                            </select>
                            <p class="description"><?php esc_html_e( 'Choose how to handle multiple WebToffee invoices for an order.', 'mt-integrated-labels' ); ?></p>
                        </td>
                    </tr>
                </table>
                
                <?php submit_button(); ?>
            </form>
        </div>
        <?php
    }

    /**
     * Sanitize settings input.
     *
     * @param array $input Raw input data.
     * @return array Sanitized settings.
     */
    public function sanitize_settings( $input ) {
        $sanitized = array();
        
        // Default template
        $sanitized['default_template'] = in_array( $input['default_template'], array( 'a4', '6x4', 's8', 's16' ) ) ? $input['default_template'] : 'a4';
        
        // Auto generate
        $sanitized['auto_generate'] = isset( $input['auto_generate'] ) ? 'yes' : 'no';
        
        // Include branding
        $sanitized['include_branding'] = isset( $input['include_branding'] ) ? 'yes' : 'no';
        
        // PDF quality
        $sanitized['pdf_quality'] = in_array( $input['pdf_quality'], array( 'low', 'medium', 'high' ) ) ? $input['pdf_quality'] : 'high';
        
        // Cache enabled
        // Testing mode
        $sanitized["testing_mode"] = isset( $input["testing_mode"] ) ? "yes" : "no";

        $sanitized['cache_enabled'] = isset( $input['cache_enabled'] ) ? 'yes' : 'no';
        
        // Log level
        $sanitized['log_level'] = in_array( $input['log_level'], array( 'error', 'warning', 'info', 'debug' ) ) ? $input['log_level'] : 'error';
        
        // Enable format settings
        $sanitized['enable_a4'] = isset( $input['enable_a4'] ) ? 'yes' : 'no';
        $sanitized['enable_6x4'] = isset( $input['enable_6x4'] ) ? 'yes' : 'no';
        $sanitized['enable_s8'] = isset( $input['enable_s8'] ) ? 'yes' : 'no';
        $sanitized['enable_s16'] = isset( $input['enable_s16'] ) ? 'yes' : 'no';
        
        // DHL label selection
        $sanitized['dhl_label_selection'] = in_array( $input['dhl_label_selection'], array( 'latest', 'select', 'all' ) ) ? $input['dhl_label_selection'] : 'latest';
        
        // Invoice selection
        $sanitized['invoice_selection'] = in_array( $input['invoice_selection'], array( 'latest', 'select', 'all' ) ) ? $input['invoice_selection'] : 'latest';
        
        return $sanitized;
    }

    /**
     * Get all settings.
     *
     * @return array Settings array.
     */
    public function get_settings() {
        $settings = get_option( $this->option_key, array() );
        return wp_parse_args( $settings, $this->defaults );
    }

    /**
     * Get specific setting.
     *
     * @param string $key Setting key.
     * @param mixed  $default Default value.
     * @return mixed Setting value.
     */
    public function get_setting( $key, $default = null ) {
        $settings = $this->get_settings();
        
        if ( isset( $settings[ $key ] ) ) {
            return $settings[ $key ];
        }
        
        return $default !== null ? $default : ( isset( $this->defaults[ $key ] ) ? $this->defaults[ $key ] : null );
    }

    /**
     * Update specific setting.
     *
     * @param string $key Setting key.
     * @param mixed  $value Setting value.
     * @return bool True if updated successfully.
     */
    public function update_setting( $key, $value ) {
        $settings = $this->get_settings();
        $settings[ $key ] = $value;
        
        return update_option( $this->option_key, $settings );
    }

    /**
     * Reset settings to defaults.
     *
     * @return bool True if reset successfully.
     */
    public function reset_settings() {
        return update_option( $this->option_key, $this->defaults );
    }
}