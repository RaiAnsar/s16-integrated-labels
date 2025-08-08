=== MediaTronixs Integrated Labels ===
Contributors: mediatronixs
Tags: woocommerce, shipping, labels, dhl, invoice, pdf, integration
Requires at least: 5.0
Tested up to: 6.4
Requires PHP: 7.4
Stable tag: 1.0.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Streamline your order fulfillment with integrated shipping labels and invoices in one professional document.

== Description ==

MediaTronixs Integrated Labels revolutionizes order processing by combining DHL shipping labels with WebToffee invoice data into a single, professional printable document. Say goodbye to separate printing operations and hello to 60% faster order fulfillment.

**Key Features:**

🎯 **One-Click Label Generation** - Generate integrated labels directly from WooCommerce order admin
📄 **Multiple Template Formats** - A4 standard, 6×4 thermal, and S8 integrated label formats
🚀 **60% Time Reduction** - Eliminate separate invoice and shipping label printing
💰 **Cost Savings** - Reduce material costs with integrated label sheets
🔧 **Non-Intrusive Design** - Works alongside existing plugins without modification
📱 **Professional Appearance** - Consistent branded documents for better customer experience

**Supported Integrations:**

* **DHL for WooCommerce** - Seamless DHL shipping label integration
* **WebToffee Invoice Addon** - Complete invoice data extraction and formatting
* **WooCommerce Orders** - Native order management integration

**Template Options:**

1. **A4 Standard Label (210×297mm)** - Complete invoice with shipping section
2. **6×4 Thermal Label (152×102mm)** - Compact side-by-side design for thermal printers
3. **S8 Integrated Label** - Compatible with cheap-integrated-labels.co.uk sheets

**Perfect For:**

* E-commerce businesses using DHL shipping
* Companies wanting to streamline order fulfillment
* Businesses looking to reduce printing costs
* Organizations requiring professional documentation
* Warehouse operations seeking efficiency improvements

== Installation ==

**Automatic Installation:**

1. Log in to your WordPress admin dashboard
2. Navigate to Plugins → Add New
3. Search for "MediaTronixs Integrated Labels"
4. Click "Install Now" and then "Activate"

**Manual Installation:**

1. Download the plugin zip file
2. Upload to `/wp-content/plugins/mt-integrated-labels/`
3. Activate the plugin through the 'Plugins' menu in WordPress

**Configuration:**

1. Ensure DHL for WooCommerce and WebToffee Invoice Addon are installed and active
2. Navigate to WooCommerce → Settings → Integrated Labels
3. Configure your template preferences and company branding
4. Start generating integrated labels from any WooCommerce order!

== Frequently Asked Questions ==

= Do I need specific plugins for this to work? =

Yes, this plugin requires:
- WooCommerce (5.0 or higher)
- DHL for WooCommerce plugin
- WebToffee Invoice Addon

= What label formats are supported? =

The plugin supports three formats:
- A4 Standard (210×297mm) - Professional documents
- 6×4 Thermal (152×102mm) - Thermal printer compatible
- S8 Integrated Label - Cost-effective integrated sheets

= Can I customize the label templates? =

Yes! You can:
- Upload your company logo
- Customize colors and branding
- Choose default template format
- Adjust layout spacing and margins

= Does this modify my existing plugins? =

No, this plugin uses a non-intrusive design that works alongside your existing DHL and WebToffee plugins without any modifications.

= What printers are supported? =

The plugin generates PDF files that work with:
- Standard office printers (A4 format)
- Thermal label printers (6×4 format)
- Integrated label sheet printers (S8 format)

= Can I process multiple orders at once? =

Yes! The plugin includes bulk processing functionality to generate labels for multiple orders simultaneously.

= Is there a way to automatically generate labels? =

You can configure automatic label generation when orders reach specific statuses, or generate them manually with one-click buttons.

= What happens to my data if I uninstall the plugin? =

The plugin includes a complete uninstall process that removes all data, settings, and files. Order metadata can optionally be preserved.

== Screenshots ==

1. **Order Admin Integration** - One-click label generation buttons in WooCommerce order admin
2. **Template Selection** - Choose from A4, 6×4, or S8 integrated label formats
3. **A4 Integrated Label** - Professional document combining invoice and shipping data
4. **6×4 Thermal Label** - Compact format perfect for thermal printers
5. **Settings Page** - Easy configuration of templates, branding, and preferences
6. **Bulk Processing** - Generate labels for multiple orders simultaneously

== Changelog ==

= 1.0.0 =
* Initial release
* A4, 6×4, and S8 template support
* DHL for WooCommerce integration
* WebToffee Invoice Addon integration
* One-click label generation
* Bulk processing functionality
* Professional admin interface
* Complete settings management
* Multi-format PDF generation
* Company branding customization

== Upgrade Notice ==

= 1.0.0 =
Initial release of MediaTronixs Integrated Labels. Streamline your order fulfillment with professional integrated labels combining shipping and invoice data.

== Technical Requirements ==

**Server Requirements:**
* PHP 7.4 or higher
* WordPress 5.0 or higher
* MySQL 5.7 or MariaDB 10.3
* 256MB PHP memory limit (for PDF generation)
* 50MB disk space

**Plugin Dependencies:**
* WooCommerce 5.0+
* DHL for WooCommerce (any recent version)
* WebToffee Invoice Addon (any recent version)

**Browser Support:**
* Chrome 70+
* Firefox 65+
* Safari 12+
* Edge 79+

== Support ==

For support, documentation, and feature requests:

* **Documentation:** Visit our comprehensive setup guide
* **Support Forum:** WordPress.org support forum
* **Feature Requests:** Contact us for custom development

**Professional Services:**
We offer professional installation, customization, and integration services for businesses requiring specialized setups.

== Privacy Policy ==

This plugin:
* Does not collect or transmit personal data outside your WordPress installation
* Stores order and label data locally in your WordPress database
* Generated PDF files are stored temporarily and can be automatically cleaned up
* All processing happens on your server with no external API calls
* Respects WordPress privacy and data handling standards

== Credits ==

**Development Team:**
MediaTronixs Development Team

**Third-Party Libraries:**
* TCPDF - PDF generation library
* WordPress standards and APIs
* WooCommerce integration APIs

**Special Thanks:**
* DHL for WooCommerce plugin developers
* WebToffee Invoice Addon team
* WordPress community for standards and best practices

== Advanced Configuration ==

**Constants for wp-config.php:**

```php
// Remove order metadata during uninstall (use with caution)
define( 'MT_INTEGRATED_LABELS_REMOVE_ORDER_META', false );

// Enable debug logging
define( 'MT_INTEGRATED_LABELS_DEBUG', true );

// Increase memory limit for PDF generation
define( 'MT_INTEGRATED_LABELS_MEMORY_LIMIT', '512M' );
```

**Hooks for Developers:**

```php
// Customize template data before processing
add_filter( 'mt_integrated_labels_template_data', 'custom_template_data' );

// Hook into label generation process
add_action( 'mt_integrated_labels_after_generation', 'custom_post_generation' );

// Modify PDF generation options
add_filter( 'mt_integrated_labels_pdf_options', 'custom_pdf_options' );
```

**Custom Template Development:**
Developers can create custom label templates by following our template API documentation and placing template files in the appropriate plugin directory.

== Performance Notes ==

* PDF generation requires adequate server memory (256MB minimum)
* Bulk processing is optimized with batch processing and progress tracking
* Template data is cached for improved performance
* Large PDF files are automatically cleaned up to prevent disk space issues
* Database queries are optimized for minimal server impact

== Compliance ==

This plugin follows:
* WordPress Coding Standards
* WooCommerce Development Guidelines
* PHP-FIG Standards (PSR-1, PSR-2, PSR-4)
* GDPR compliance for data handling
* WordPress Security Standards