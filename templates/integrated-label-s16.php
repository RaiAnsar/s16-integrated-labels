<?php
/**
 * S16 Integrated Label Template - Perfect Layout
 * Single page per order with optimized space usage
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

// Handle order data from different sources
if ( isset( $template_data ) && isset( $template_data['order'] ) ) {
    $order = $template_data['order'];
    $order_id = $order->get_id();
} elseif ( ! isset( $order_id ) ) {
    global $order_id;
    if ( ! $order_id ) {
        return;
    }
}

// Get the order object
if ( ! isset( $order ) || ! $order ) {
    $order = wc_get_order( $order_id );
}
if ( ! $order ) {
    return;
}

// Get CDON order ID from notes
$cdon_order_id = '';
$order_notes = wc_get_order_notes( array( 'order_id' => $order_id ) );
foreach ( $order_notes as $note ) {
    if ( strpos( $note->content, 'CDON Order ID:' ) !== false ) {
        preg_match( '/CDON Order ID:\s*(\d+)/', $note->content, $matches );
        if ( isset( $matches[1] ) ) {
            $cdon_order_id = $matches[1];
            break;
        }
    }
}

// Get DHL tracking number
$dhl_tracking = '';
$tracking_data = get_post_meta( $order_id, '_pr_shipment_dhl_label_tracking', true );
if ( is_array( $tracking_data ) && isset( $tracking_data['tracking_number'] ) ) {
    $dhl_tracking = $tracking_data['tracking_number'];
} elseif ( ! empty( $tracking_data ) && is_string( $tracking_data ) ) {
    $dhl_tracking = $tracking_data;
}

if ( empty( $dhl_tracking ) ) {
    $dhl_tracking = get_post_meta( $order_id, 'pr_dhl_dp_item_barcode', true );
}

// Get DHL label image
$dhl_label_image = '';
if ( $dhl_tracking ) {
    $upload_dir = wp_upload_dir();
    $dhl_pdf_path = $upload_dir['basedir'] . '/woocommerce_dhl_label/dhl-label-' . $dhl_tracking . '.pdf';
    
    if ( file_exists( $dhl_pdf_path ) ) {
        $temp_image = sys_get_temp_dir() . '/dhl-' . $order_id . '-' . uniqid() . '.png';
        
        $command = sprintf(
            'convert -density 150 "%s[0]" -quality 90 -background white -alpha remove "%s" 2>&1',
            $dhl_pdf_path,
            $temp_image
        );
        
        exec( $command, $output, $return_var );
        
        if ( $return_var === 0 && file_exists( $temp_image ) ) {
            $image_data = file_get_contents( $temp_image );
            $dhl_label_image = 'data:image/png;base64,' . base64_encode( $image_data );
            @unlink( $temp_image );
        }
    }
}

// Get items
$items = $order->get_items();
?>

<style type="text/css">
    @page { 
        size: A4;
        margin: 0;
    }
    
    * { 
        margin: 0; 
        padding: 0; 
        box-sizing: border-box; 
    }
    
    body { 
        font-family: Arial, helvetica, sans-serif;
        margin: 0;
        padding: 0;
        font-size: 10pt;
    }
    
    .page { 
        width: 210mm; 
        height: 297mm;
        padding: 8mm;
        page-break-before: auto;
        page-break-after: always;
        page-break-inside: avoid;
        position: relative;
    }
    
    /* Header section with 30/70 split */
    .header-section {
        display: table;
        width: 100%;
        margin-bottom: 5mm;
        border-bottom: 1px solid #ddd;
        padding-bottom: 3mm;
    }
    
    .header-left {
        display: table-cell;
        width: 30%;
        vertical-align: top;
        font-size: 10pt;
        line-height: 1.5;
    }
    
    .header-right {
        display: table-cell;
        width: 70%;
        vertical-align: top;
        padding-left: 5mm;
    }
    
    .order-info-line {
        margin-bottom: 1mm;
    }
    
    .ship-to-box {
        background: #f8f8f8;
        padding: 3mm;
        border-radius: 2mm;
    }
    
    .ship-to-title {
        font-weight: bold;
        font-size: 11pt;
        margin-bottom: 2mm;
    }
    
    .ship-to-address {
        font-size: 10pt;
        line-height: 1.4;
    }
    
    /* Products table */
    .products-section {
        margin-bottom: 5mm;
    }
    
    .products-table { 
        width: 100%;
        border-collapse: collapse;
        font-size: 10pt;
    }
    
    .products-table th { 
        background: #e8e8e8;
        border: 1px solid #ccc;
        padding: 2mm;
        font-weight: bold;
        text-align: center;
    }
    
    .products-table th.product-header {
        text-align: center;
    }
    
    .products-table td { 
        border: 1px solid #ddd;
        padding: 2mm;
        vertical-align: middle;
    }
    
    .products-table td.col-image { 
        width: 15%;
        text-align: center;
    }
    
    .products-table td.col-product { 
        width: 70%;
        padding-left: 3mm;
    }
    
    .products-table td.col-qty { 
        width: 15%;
        text-align: center;
        font-weight: bold;
        font-size: 12pt;
    }
    
    .product-image {
        max-width: 50px;
        max-height: 50px;
        width: auto;
        height: auto;
        object-fit: contain;
        display: inline-block;
    }
    
    .product-name {
        font-size: 10pt;
    }
    
    .product-sku {
        font-size: 8pt;
        color: #666;
        margin-top: 1mm;
    }
    
    /* DHL Label section */
    .dhl-section {
        margin-top: 5mm;
        page-break-inside: avoid;
    }
    
    .dhl-separator {
        border-top: 2px dashed #999;
        margin-bottom: 5mm;
    }
    
    .dhl-label-container {
        max-width: 152mm;
        max-height: 102mm;
        margin: 0 auto;
        text-align: center;
    }
    
    .dhl-label-container img {
        max-width: 100%;
        max-height: 100mm;
        width: auto;
        height: auto;
    }
    
    .dhl-fallback {
        border: 2px solid #d40511;
        padding: 8mm;
        text-align: center;
        max-width: 152mm;
        margin: 0 auto;
    }
    
    .dhl-pending {
        border: 2px dashed #999;
        padding: 8mm;
        text-align: center;
        max-width: 152mm;
        margin: 0 auto;
    }
    
    /* Prevent page breaks */
    @media print {
        .page {
            page-break-inside: avoid;
            page-break-after: always;
        }
        
        .header-section,
        .products-section,
        .dhl-section {
            page-break-inside: avoid;
        }
        
        .products-table {
            page-break-inside: avoid;
        }
    }
</style>

<div class="page">
    <!-- Header with 30/70 split -->
    <div class="header-section">
        <div class="header-left">
            <div class="order-info-line"><strong>Order:</strong> #<?php echo esc_html( $order->get_order_number() ); ?></div>
            <div class="order-info-line"><strong>Date:</strong> <?php echo esc_html( $order->get_date_created()->format( 'd-m-Y' ) ); ?></div>
            <?php if ( $cdon_order_id ) : ?>
                <div class="order-info-line"><strong>CDON:</strong> <?php echo esc_html( $cdon_order_id ); ?></div>
            <?php endif; ?>
        </div>
        <div class="header-right">
            <div class="ship-to-box">
                <div class="ship-to-title">Ship To:</div>
                <div class="ship-to-address">
                    <?php echo esc_html( $order->get_shipping_first_name() . ' ' . $order->get_shipping_last_name() ); ?><br/>
                    <?php echo esc_html( $order->get_shipping_address_1() ); ?>
                    <?php if ( $order->get_shipping_address_2() ) : ?>
                        , <?php echo esc_html( $order->get_shipping_address_2() ); ?>
                    <?php endif; ?><br/>
                    <?php echo esc_html( $order->get_shipping_city() . ', ' . $order->get_shipping_postcode() ); ?><br/>
                    <?php 
                    $shipping_country = $order->get_shipping_country();
                    echo esc_html( isset( WC()->countries->countries[ $shipping_country ] ) ? WC()->countries->countries[ $shipping_country ] : $shipping_country ); 
                    ?>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Products Table -->
    <div class="products-section">
        <table class="products-table">
            <thead>
                <tr>
                    <th>Image</th>
                    <th class="product-header">Product</th>
                    <th>Quantity</th>
                </tr>
            </thead>
            <tbody>
                <?php 
                $row_count = 0;
                $max_rows = 12; // Limit to ensure it fits on page
                foreach ( $items as $item_id => $item ) : 
                    if ( $row_count >= $max_rows ) break;
                    $product = $item->get_product();
                    if ( ! $product ) continue;
                    $row_count++;
                ?>
                <tr>
                    <td class="col-image">
                        <?php 
                        $image_id = $product->get_image_id();
                        if ( $image_id ) {
                            $image_url = wp_get_attachment_image_url( $image_id, 'thumbnail' );
                            if ( $image_url ) {
                                echo '<img src="' . esc_url( $image_url ) . '" class="product-image" alt="" />';
                            } else {
                                echo '-';
                            }
                        } else {
                            echo '-';
                        }
                        ?>
                    </td>
                    <td class="col-product">
                        <div class="product-name"><?php echo esc_html( $item->get_name() ); ?></div>
                        <?php if ( $product->get_sku() ) : ?>
                            <div class="product-sku">SKU: <?php echo esc_html( $product->get_sku() ); ?></div>
                        <?php endif; ?>
                    </td>
                    <td class="col-qty"><?php echo esc_html( $item->get_quantity() ); ?></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    
    <!-- DHL Label Section -->
    <div class="dhl-section">
        <div class="dhl-separator"></div>
        <?php if ( $dhl_label_image ) : ?>
            <div class="dhl-label-container">
                <img src="<?php echo $dhl_label_image; ?>" alt="DHL Label" />
            </div>
        <?php elseif ( $dhl_tracking ) : ?>
            <div class="dhl-fallback">
                <h2 style="color: #d40511; margin-bottom: 3mm;">DHL Express Worldwide</h2>
                <p style="font-size: 14pt; margin: 3mm 0;">
                    Tracking: <strong><?php echo esc_html( $dhl_tracking ); ?></strong>
                </p>
            </div>
        <?php else : ?>
            <div class="dhl-pending">
                <h2 style="color: #999; margin-bottom: 3mm;">DHL Label Pending</h2>
                <p style="color: #666;">Label will be generated when order is processed</p>
            </div>
        <?php endif; ?>
    </div>
</div>