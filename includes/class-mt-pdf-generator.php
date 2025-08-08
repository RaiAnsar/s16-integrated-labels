<?php
/**
 * PDF Generator Class for MediaTronixs Integrated Labels
 *
 * Handles PDF generation from HTML templates with support for multiple formats.
 *
 * @package MT_Integrated_Labels
 * @since   1.0.0
 */

// Exit if accessed directly.
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * MT_PDF_Generator Class.
 *
 * Generates PDFs from HTML templates for integrated labels.
 */
class MT_PDF_Generator {

    /**
     * PDF library instance.
     *
     * @var object
     */
    private $pdf_lib = null;

    /**
     * Cache directory for PDF files.
     *
     * @var string
     */
    private $cache_dir;

    /**
     * Uploads directory info.
     *
     * @var array
     */
    private $uploads_dir;

    /**
     * Cache expiration time in seconds.
     *
     * @var int
     */
    private $cache_time = 3600; // 1 hour

    /**
     * Supported PDF formats and their dimensions.
     *
     * @var array
     */
    private $supported_formats = array(
        'a4'  => array( 210, 297, 'mm' ),  // A4 format
        '6x4' => array( 152, 102, 'mm' ),  // 6x4 inch thermal
        's8'  => array( 99, 139, 'mm' ),   // S8 integrated label
        's16' => array( 210, 148.5, 'mm' ) // S16 integrated label (A5 size)
    );

    /**
     * Constructor.
     *
     * @since 1.0.0
     */
    public function __construct() {
        $this->init_filesystem();
        $this->setup_cache_directory();
        $this->init_pdf_library();
    }

    /**
     * Initialize WordPress filesystem.
     *
     * @since 1.0.0
     */
    private function init_filesystem() {
        global $wp_filesystem;

        if ( ! function_exists( 'WP_Filesystem' ) ) {
            require_once ABSPATH . 'wp-admin/includes/file.php';
        }

        WP_Filesystem();

        $this->uploads_dir = wp_upload_dir();
    }

    /**
     * Set up cache directory for PDF files.
     *
     * @since 1.0.0
     */
    private function setup_cache_directory() {
        $this->cache_dir = $this->uploads_dir['basedir'] . '/mt-integrated-labels/cache/';

        if ( ! file_exists( $this->cache_dir ) ) {
            wp_mkdir_p( $this->cache_dir );
            
            // Create .htaccess to protect cache directory
            $htaccess_content = "Order deny,allow\nDeny from all\n";
            file_put_contents( $this->cache_dir . '.htaccess', $htaccess_content );
            
            $this->log( 'info', 'PDF cache directory created: ' . $this->cache_dir );
        }
    }

    /**
     * Initialize PDF library (TCPDF).
     *
     * @since 1.0.0
     */
    private function init_pdf_library() {
        try {
            // Check if TCPDF is available via a plugin or theme
            if ( ! class_exists( 'TCPDF' ) ) {
                // Check common plugin locations
                $tcpdf_paths = array(
                    MT_INTEGRATED_LABELS_PLUGIN_DIR . 'lib/tcpdf/tcpdf.php',
                    WP_PLUGIN_DIR . '/dhl-for-woocommerce/lib/PDFMerger/tcpdf/tcpdf.php',
                    WP_PLUGIN_DIR . '/woocommerce/includes/libraries/tcpdf/tcpdf.php',
                    WP_PLUGIN_DIR . '/woocommerce-pdf-invoices-packing-slips/includes/tcpdf/tcpdf.php',
                    WP_PLUGIN_DIR . '/print-invoices-packing-slip-labels-for-woocommerce/includes/libs/tcpdf/tcpdf.php',
                );
                
                foreach ( $tcpdf_paths as $path ) {
                    if ( file_exists( $path ) ) {
                        require_once $path;
                        break;
                    }
                }
            }

            if ( ! class_exists( 'TCPDF' ) ) {
                // Log the issue but don't throw exception - we'll handle PDF generation differently
                mt_integrated_labels_log( 0, 'pdf', 'warning', 'TCPDF library not found. PDF generation may be limited.' );
                $this->pdf_library = 'none';
                return false;
            }

            $this->log( 'info', 'PDF library initialized successfully.' );
            return true;

        } catch ( Exception $e ) {
            $this->log( 'error', 'Failed to initialize PDF library: ' . $e->getMessage() );
            return false;
        }
    }

    /**
     * Generate PDF from HTML content.
     *
     * @since 1.0.0
     * @param string $html_content HTML content to convert to PDF.
     * @param array  $options      PDF generation options.
     * @return array|false PDF result array or false on failure.
     */
    public function generate_pdf( $html_content, $options = array() ) {
        try {
            if ( empty( $html_content ) ) {
                throw new InvalidArgumentException( 'HTML content cannot be empty.' );
            }

            // Parse options
            $options = $this->parse_pdf_options( $options );

            // Generate cache key
            $cache_key = $this->generate_cache_key( $html_content, $options );

            // Check for cached PDF
            $cached_result = $this->get_cached_pdf( $cache_key );
            if ( $cached_result ) {
                $this->log( 'info', 'Serving cached PDF: ' . $cache_key );
                return $cached_result;
            }

            // Create new PDF
            $pdf_result = $this->create_pdf( $html_content, $options, $cache_key );

            if ( $pdf_result ) {
                $this->log( 'info', 'PDF generated successfully: ' . $pdf_result['filename'] );
                return $pdf_result;
            }

            throw new RuntimeException( 'PDF generation failed.' );

        } catch ( Exception $e ) {
            $this->log( 'error', 'PDF generation error: ' . $e->getMessage() );
            return false;
        }
    }

    /**
     * Parse PDF generation options.
     *
     * @since 1.0.0
     * @param array $options Raw options.
     * @return array Parsed options with defaults.
     */
    private function parse_pdf_options( $options ) {
        $defaults = array(
            'template'    => 'a4',
            'order_id'    => 0,
            'filename'    => '',
            'quality'     => mt_integrated_labels_get_option( 'pdf_quality', 'high' ),
            'orientation' => 'P', // Portrait
            'margins'     => array( 10, 10, 10, 10 ), // top, right, bottom, left
            'font_size'   => 12,
            'font_family' => 'Arial',
            'compress'    => true,
            'metadata'    => array()
        );

        $options = wp_parse_args( $options, $defaults );

        // Validate template format
        if ( ! isset( $this->supported_formats[ $options['template'] ] ) ) {
            $options['template'] = 'a4';
        }

        // Generate filename if not provided
        if ( empty( $options['filename'] ) ) {
            $options['filename'] = $this->generate_filename( $options );
        }

        return $options;
    }

    /**
     * Generate cache key for PDF.
     *
     * @since 1.0.0
     * @param string $content HTML content.
     * @param array  $options PDF options.
     * @return string Cache key.
     */
    private function generate_cache_key( $content, $options ) {
        $key_data = array(
            'content' => md5( $content ),
            'options' => $options,
            'version' => MT_INTEGRATED_LABELS_VERSION
        );

        return md5( wp_json_encode( $key_data ) );
    }

    /**
     * Get cached PDF if it exists and is valid.
     *
     * @since 1.0.0
     * @param string $cache_key Cache key.
     * @return array|false Cached PDF result or false if not found/invalid.
     */
    private function get_cached_pdf( $cache_key ) {
        $cache_file = $this->cache_dir . $cache_key . '.pdf';
        $cache_meta_file = $this->cache_dir . $cache_key . '.meta';

        if ( ! file_exists( $cache_file ) || ! file_exists( $cache_meta_file ) ) {
            return false;
        }

        // Check if cache is still valid
        if ( ( time() - filemtime( $cache_file ) ) > $this->cache_time ) {
            $this->delete_cached_files( $cache_key );
            return false;
        }

        // Read cache metadata
        $meta_content = file_get_contents( $cache_meta_file );
        $meta_data = json_decode( $meta_content, true );

        if ( ! $meta_data ) {
            $this->delete_cached_files( $cache_key );
            return false;
        }

        return array(
            'file_path' => $cache_file,
            'url'       => $this->get_cache_url( $cache_key . '.pdf' ),
            'filename'  => $meta_data['filename'],
            'size'      => filesize( $cache_file ),
            'created'   => $meta_data['created'],
            'cached'    => true
        );
    }

    /**
     * Create PDF from HTML content.
     *
     * @since 1.0.0
     * @param string $html_content HTML content.
     * @param array  $options      PDF options.
     * @param string $cache_key    Cache key.
     * @return array|false PDF result or false on failure.
     */
    private function create_pdf( $html_content, $options, $cache_key ) {
        try {
            // Initialize TCPDF
            $pdf = $this->init_tcpdf( $options );

            // Set document properties
            $this->set_pdf_properties( $pdf, $options );

            // Add page
            $pdf->AddPage( $options['orientation'] );

            // Set margins
            $margins = $options['margins'];
            $pdf->SetMargins( $margins[3], $margins[0], $margins[1] ); // left, top, right
            $pdf->SetAutoPageBreak( true, $margins[2] ); // bottom margin

            // Set font
            $pdf->SetFont( $options['font_family'], '', $options['font_size'] );

            // Convert relative URLs to absolute
            $html_content = $this->process_html_content( $html_content );

            // Write HTML content
            $pdf->writeHTML( $html_content, true, false, true, false, '' );

            // Generate file paths
            $cache_file = $this->cache_dir . $cache_key . '.pdf';
            $cache_meta_file = $this->cache_dir . $cache_key . '.meta';

            // Output to file
            $pdf->Output( $cache_file, 'F' );

            // Create metadata
            $meta_data = array(
                'filename'    => $options['filename'],
                'template'    => $options['template'],
                'order_id'    => $options['order_id'],
                'created'     => current_time( 'mysql' ),
                'cache_key'   => $cache_key,
                'options'     => $options
            );

            file_put_contents( $cache_meta_file, wp_json_encode( $meta_data ) );

            return array(
                'file_path' => $cache_file,
                'url'       => $this->get_cache_url( $cache_key . '.pdf' ),
                'filename'  => $options['filename'],
                'size'      => filesize( $cache_file ),
                'created'   => $meta_data['created'],
                'cached'    => false
            );

        } catch ( Exception $e ) {
            throw new RuntimeException( 'PDF creation failed: ' . $e->getMessage() );
        }
    }

    /**
     * Initialize TCPDF with format-specific settings.
     *
     * @since 1.0.0
     * @param array $options PDF options.
     * @return TCPDF TCPDF instance.
     */
    private function init_tcpdf( $options ) {
        $format = $this->supported_formats[ $options['template'] ];
        
        // Create custom page size array for TCPDF
        $page_format = array( $format[0], $format[1] );

        $pdf = new TCPDF( $options['orientation'], $format[2], $page_format, true, 'UTF-8', false );

        // Set compression
        if ( $options['compress'] ) {
            $pdf->SetCompression( true );
        }

        // Disable header and footer for labels
        $pdf->setPrintHeader( false );
        $pdf->setPrintFooter( false );

        return $pdf;
    }

    /**
     * Set PDF document properties.
     *
     * @since 1.0.0
     * @param TCPDF $pdf     TCPDF instance.
     * @param array $options PDF options.
     */
    private function set_pdf_properties( $pdf, $options ) {
        $metadata = wp_parse_args( $options['metadata'], array(
            'title'    => 'MediaTronixs Integrated Label',
            'author'   => get_option( 'blogname' ),
            'subject'  => 'Integrated Shipping Label and Invoice',
            'creator'  => 'MediaTronixs Integrated Labels Plugin',
            'keywords' => 'shipping, invoice, label, DHL, MediaTronixs'
        ) );

        $pdf->SetTitle( $metadata['title'] );
        $pdf->SetAuthor( $metadata['author'] );
        $pdf->SetSubject( $metadata['subject'] );
        $pdf->SetCreator( $metadata['creator'] );
        $pdf->SetKeywords( $metadata['keywords'] );
    }

    /**
     * Process HTML content for PDF generation.
     *
     * @since 1.0.0
     * @param string $html HTML content.
     * @return string Processed HTML content.
     */
    private function process_html_content( $html ) {
        // Convert relative URLs to absolute URLs
        $site_url = site_url();
        $html = str_replace( 'src="/', 'src="' . $site_url . '/', $html );
        $html = str_replace( 'href="/', 'href="' . $site_url . '/', $html );

        // Add CSS for better PDF rendering
        $css = $this->get_pdf_css();
        $html = '<style>' . $css . '</style>' . $html;

        return $html;
    }

    /**
     * Get CSS for PDF rendering.
     *
     * @since 1.0.0
     * @return string CSS styles.
     */
    private function get_pdf_css() {
        return '
        body { 
            font-family: Arial, sans-serif; 
            font-size: 12px; 
            line-height: 1.4; 
            color: #333; 
        }
        .mt-integrated-label { 
            width: 100%; 
            height: 100%; 
        }
        .mt-label-a4 { 
            padding: 10px; 
        }
        .mt-label-6x4 { 
            padding: 5px; 
            font-size: 10px; 
        }
        .mt-label-s8 { 
            padding: 3px; 
            font-size: 9px; 
        }
        .mt-label-s16 { 
            padding: 5px; 
            font-size: 10px; 
        }
        h1, h2, h3, h4, h5, h6 { 
            margin: 0 0 10px 0; 
            color: #2c3e50; 
        }
        p { 
            margin: 0 0 8px 0; 
        }
        table { 
            width: 100%; 
            border-collapse: collapse; 
            margin: 10px 0; 
        }
        th, td { 
            border: 1px solid #ddd; 
            padding: 5px; 
            text-align: left; 
        }
        th { 
            background-color: #f5f5f5; 
            font-weight: bold; 
        }
        .barcode { 
            text-align: center; 
            margin: 10px 0; 
        }
        .invoice-section { 
            border-bottom: 2px solid #ddd; 
            padding-bottom: 10px; 
            margin-bottom: 10px; 
        }
        .shipping-section { 
            padding-top: 10px; 
        }
        ';
    }

    /**
     * Generate filename for PDF.
     *
     * @since 1.0.0
     * @param array $options PDF options.
     * @return string Generated filename.
     */
    private function generate_filename( $options ) {
        $timestamp = current_time( 'Y-m-d-H-i-s' );
        $order_id = $options['order_id'] ? $options['order_id'] : 'unknown';
        $template = $options['template'];

        return "integrated-label-{$order_id}-{$template}-{$timestamp}.pdf";
    }

    /**
     * Get cache URL for a file.
     *
     * @since 1.0.0
     * @param string $filename Cache filename.
     * @return string Cache file URL.
     */
    private function get_cache_url( $filename ) {
        return $this->uploads_dir['baseurl'] . '/mt-integrated-labels/cache/' . $filename;
    }

    /**
     * Delete cached files.
     *
     * @since 1.0.0
     * @param string $cache_key Cache key.
     */
    private function delete_cached_files( $cache_key ) {
        $files = array(
            $this->cache_dir . $cache_key . '.pdf',
            $this->cache_dir . $cache_key . '.meta'
        );

        foreach ( $files as $file ) {
            if ( file_exists( $file ) ) {
                unlink( $file );
            }
        }
    }

    /**
     * Add barcode to PDF content (placeholder for future implementation).
     *
     * @since 1.0.0
     * @param string $barcode_data Barcode data.
     * @param string $type         Barcode type.
     * @param array  $position     Position array (x, y, width, height).
     * @return string Barcode HTML.
     */
    public function generate_barcode_html( $barcode_data, $type = 'CODE128', $position = array() ) {
        // This is a placeholder - in a real implementation, you would use a barcode library
        $barcode_html = sprintf(
            '<div class="barcode" style="font-family: monospace; font-size: 10px; border: 1px solid #000; padding: 5px; text-align: center;">
                <div style="font-size: 6px;">%s</div>
                <div style="margin-top: 2px;">%s</div>
            </div>',
            esc_html( $type ),
            esc_html( $barcode_data )
        );

        return $barcode_html;
    }

    /**
     * Clean up old cache files.
     *
     * @since 1.0.0
     * @param int $max_age Maximum age in seconds (default: 24 hours).
     */
    public function cleanup_cache( $max_age = 86400 ) {
        try {
            $files = glob( $this->cache_dir . '*' );
            $deleted_count = 0;

            foreach ( $files as $file ) {
                if ( is_file( $file ) && ( time() - filemtime( $file ) ) > $max_age ) {
                    unlink( $file );
                    $deleted_count++;
                }
            }

            $this->log( 'info', "Cache cleanup completed. Deleted {$deleted_count} files." );

        } catch ( Exception $e ) {
            $this->log( 'error', 'Cache cleanup failed: ' . $e->getMessage() );
        }
    }

    /**
     * Get cache statistics.
     *
     * @since 1.0.0
     * @return array Cache statistics.
     */
    public function get_cache_stats() {
        try {
            $files = glob( $this->cache_dir . '*.pdf' );
            $total_files = count( $files );
            $total_size = 0;

            foreach ( $files as $file ) {
                if ( is_file( $file ) ) {
                    $total_size += filesize( $file );
                }
            }

            return array(
                'total_files' => $total_files,
                'total_size'  => $total_size,
                'cache_dir'   => $this->cache_dir,
                'cache_time'  => $this->cache_time
            );

        } catch ( Exception $e ) {
            $this->log( 'error', 'Failed to get cache stats: ' . $e->getMessage() );
            return array();
        }
    }

    /**
     * Clear all cache files.
     *
     * @since 1.0.0
     * @return bool True on success, false on failure.
     */
    public function clear_cache() {
        try {
            $files = glob( $this->cache_dir . '*' );
            $deleted_count = 0;

            foreach ( $files as $file ) {
                if ( is_file( $file ) && basename( $file ) !== '.htaccess' ) {
                    unlink( $file );
                    $deleted_count++;
                }
            }

            $this->log( 'info', "Cache cleared. Deleted {$deleted_count} files." );
            return true;

        } catch ( Exception $e ) {
            $this->log( 'error', 'Failed to clear cache: ' . $e->getMessage() );
            return false;
        }
    }

    /**
     * Get supported PDF formats.
     *
     * @since 1.0.0
     * @return array Supported formats.
     */
    public function get_supported_formats() {
        return array_keys( $this->supported_formats );
    }

    /**
     * Check if format is supported.
     *
     * @since 1.0.0
     * @param string $format Format to check.
     * @return bool True if supported, false otherwise.
     */
    public function is_format_supported( $format ) {
        return isset( $this->supported_formats[ $format ] );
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
            mt_integrated_labels_log( 0, 'pdf', $level, $message );
        }
    }

    /**
     * Generate bulk labels in a single PDF file.
     *
     * @since 1.0.0
     * @param array  $order_ids Order IDs to process.
     * @param string $template Template format.
     * @return array Result array with success status and file path.
     */
    public function generate_bulk_labels( $order_ids, $template = 'a4' ) {
        try {
            if ( empty( $order_ids ) ) {
                throw new Exception( 'No order IDs provided for bulk generation.' );
            }

            // Initialize PDF
            if ( ! $this->init_pdf_library() ) {
                throw new Exception( 'PDF library not available.' );
            }

            // Get format dimensions
            if ( ! isset( $this->supported_formats[ $template ] ) ) {
                $template = 'a4';
            }
            $format = $this->supported_formats[ $template ];
            $page_format = array( $format[0], $format[1] );
            
            // Create new PDF instance with proper format
            $pdf = new TCPDF( 'P', $format[2], $page_format, true, 'UTF-8', false );
            
            // Set document properties
            $pdf->SetCreator( 'MediaTronixs Integrated Labels' );
            $pdf->SetAuthor( get_bloginfo( 'name' ) );
            $pdf->SetTitle( 'Bulk Integrated Labels - ' . date('Y-m-d') );
            $pdf->SetSubject( 'Bulk order labels for ' . count( $order_ids ) . ' orders' );

            // Remove default header/footer
            $pdf->setPrintHeader( false );
            $pdf->setPrintFooter( false );

            // Set default font
            $pdf->SetFont( 'helvetica', '', 10 );
            
            // Set margins based on template
            if ( $template === 's16' || $template === 's8' ) {
                $pdf->SetMargins( 5, 5, 5 );
                $pdf->SetAutoPageBreak( true, 5 );
            } else {
                $pdf->SetMargins( 10, 10, 10 );
                $pdf->SetAutoPageBreak( true, 10 );
            }

            $template_manager = new MT_Template_Manager();
            $successful_labels = 0;

            foreach ( $order_ids as $order_id ) {
                try {
                    $order = wc_get_order( $order_id );
                    if ( ! $order ) {
                        $this->log( 'warning', "Order #{$order_id} not found, skipping." );
                        continue;
                    }

                    // Get template content
                    $html_content = $template_manager->render_integrated_label( $order_id, $template );
                    
                    if ( empty( $html_content ) ) {
                        $this->log( 'warning', "No content generated for order #{$order_id}, skipping." );
                        continue;
                    }

                    // Determine page orientation based on template
                    $orientation = ( $template === '6x4' ) ? 'L' : 'P';
                    
                    // Add new page for this label with correct format
                    $pdf->AddPage( $orientation, $page_format );

                    // Process and write HTML content
                    $processed_html = $this->process_html_content( $html_content );
                    
                    $pdf->writeHTML( $processed_html, true, false, true, false, '' );
                    
                    $successful_labels++;
                    
                } catch ( Exception $e ) {
                    $this->log( 'error', "Failed to add order #{$order_id} to bulk PDF: " . $e->getMessage() );
                }
            }

            if ( $successful_labels === 0 ) {
                throw new Exception( 'No labels were successfully generated.' );
            }

            // Ensure cache directory exists
            if ( ! file_exists( $this->cache_dir ) ) {
                wp_mkdir_p( $this->cache_dir );
                chmod( $this->cache_dir, 0777 );
            }
            
            // Generate filename
            $filename = 'bulk-labels-' . $template . '-' . date('Y-m-d-His') . '.pdf';
            $file_path = $this->cache_dir . $filename;

            // Output PDF to file
            $pdf->Output( $file_path, 'F' );

            $this->log( 'info', "Bulk PDF generated successfully with {$successful_labels} labels." );

            return array(
                'success' => true,
                'file' => $file_path,
                'filename' => $filename,
                'count' => $successful_labels,
                'size' => filesize( $file_path )
            );

        } catch ( Exception $e ) {
            $this->log( 'error', 'Bulk PDF generation failed: ' . $e->getMessage() );
            return array(
                'success' => false,
                'error' => $e->getMessage()
            );
        }
    }
}