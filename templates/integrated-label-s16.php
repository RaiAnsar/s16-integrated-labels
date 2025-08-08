<?php
/**
 * S16 Integrated Label Template - Clean Optimized Version
 * One page per order with compact layout
 */

if ( \! defined( 'ABSPATH' ) ) {
    exit;
}

// Get the order object
$order = wc_get_order( $order_id );
if ( \! $order ) {
    return;
}

// Get DHL tracking number
$dhl_tracking = '';
$tracking_data = get_post_meta( $order_id, '_pr_shipment_dhl_label_tracking', true );
if ( is_array( $tracking_data ) && isset( $tracking_data['tracking_number'] ) ) {
    $dhl_tracking = $tracking_data['tracking_number'];
} elseif ( \! empty( $tracking_data ) && is_string( $tracking_data ) ) {
    $dhl_tracking = $tracking_data;
}

if ( empty( $dhl_tracking ) ) {
    $dhl_tracking = get_post_meta( $order_id, 'pr_dhl_dp_item_barcode', true );
}

// Get DHL label PDF and convert to base64 image
$dhl_label_image = '';
if ( $dhl_tracking ) {
    $upload_dir = wp_upload_dir();
    $dhl_pdf_path = $upload_dir['basedir'] . '/woocommerce_dhl_label/dhl-label-' . $dhl_tracking . '.pdf';
    
    if ( file_exists( $dhl_pdf_path ) ) {
        $temp_image = sys_get_temp_dir() . '/dhl-' . $order_id . '-' . uniqid() . '.png';
        
        // Convert with proper dimensions for label area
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
    * { margin: 0; padding: 0; box-sizing: border-box; }
    body { font-family: helvetica, arial, sans-serif; }
    .page { width: 210mm; height: 297mm; padding: 8mm; }
    
    /* Header section */
    .order-header {
        margin-bottom: 5mm;
        font-size: 10pt;
    }
    
    .order-header strong {
        font-weight: bold;
    }
    
    /* Ship to section */
    .ship-to {
        background: #f8f9fa;
        padding: 3mm;
        border-radius: 2mm;
        margin-bottom: 5mm;
        font-size: 9pt;
    }
    
    .ship-to h3 {
        font-size: 10pt;
        margin-bottom: 2mm;
        color: #333;
    }
    
    /* Products table - compact */
    .products-table { 
        margin-bottom: 5mm; 
        font-size: 9pt; 
        width: 100%; 
        border-collapse: collapse;
    }
    
    .products-table th { 
        background: #f0f0f0;
        border: 1px solid #ddd;
        padding: 2mm;
        text-align: left;
        font-weight: bold;
        font-size: 9pt;
    }
    
    .products-table td { 
        border: 1px solid #e9ecef; 
        padding: 2mm;
        vertical-align: middle;
    }
    
    /* Column widths */
    .col-image { width: 60px; text-align: center \!important; }
    .col-product { width: auto; }
    .col-qty { width: 50px; text-align: center \!important; font-weight: bold; }
    
    .product-image {
        max-width: 50px;
        max-height: 50px;
        width: auto;
        height: auto;
        object-fit: contain;
    }
    
    /* DHL label section */
    .dhl-section { 
        margin-top: 5mm;
    }
    
    .dhl-label-image { 
        max-width: 100%;
        max-height: 120mm;
        width: auto;
        height: auto;
    }
    
    /* Ensure single page */
    @media print {
        .page { page-break-after: always; }
    }
</style>

<div class="page">
    <\!-- Order Header -->
    <div class="order-header">
        <strong>Order:</strong> #<?php echo esc_html( $order->get_order_number() ); ?><br/>
        <strong>Date:</strong> <?php echo esc_html( $order->get_date_created()->format( 'd-m-Y' ) ); ?>
    </div>
    
    <\!-- Ship To -->
    <div class="ship-to">
        <h3>Ship To:</h3>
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
    
    <\!-- Products Table -->
    <table class="products-table">
        <thead>
            <tr>
                <th class="col-image">Image</th>
                <th class="col-product">Product</th>
                <th class="col-qty">Quantity</th>
            </tr>
        </thead>
        <tbody>
            <?php 
            $max_rows = 8; // Limit rows to ensure it fits
            $row_count = 0;
            foreach ( $items as $item_id => $item ) : 
                if ( $row_count >= $max_rows ) break;
                $product = $item->get_product();
                if ( \! $product ) continue;
                $row_count++;
            ?>
            <tr>
                <td class="col-image">
                    <?php 
                    $image_id = $product->get_image_id();
                    if ( $image_id ) {
                        $image_url = wp_get_attachment_image_url( $image_id, 'thumbnail' );
                        if ( $image_url ) {
                            echo '<img src="' . esc_url( $image_url ) . '" class="product-image" />';
                        } else {
                            echo '<span style="color: #999; font-size: 7pt;">No image</span>';
                        }
                    } else {
                        echo '<span style="color: #999; font-size: 7pt;">No image</span>';
                    }
                    ?>
                </td>
                <td class="col-product">
                    <?php echo esc_html( $item->get_name() ); ?>
                    <?php if ( $product->get_sku() ) : ?>
                        <span style="color: #666; font-size: 7pt;"><br/>SKU: <?php echo esc_html( $product->get_sku() ); ?></span>
                    <?php endif; ?>
                </td>
                <td class="col-qty"><?php echo esc_html( $item->get_quantity() ); ?></td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
    
    <\!-- DHL Label Section -->
    <div class="dhl-section">
        <?php if ( $dhl_label_image ) : ?>
            <img src="<?php echo $dhl_label_image; ?>" class="dhl-label-image" />
        <?php elseif ( $dhl_tracking ) : ?>
            <div style="padding: 5mm; text-align: center; border: 2px solid #d40511;">
                <h2 style="color: #d40511; margin-bottom: 3mm;">DHL Express Worldwide</h2>
                <p style="font-size: 14pt; margin: 3mm 0;">
                    Tracking: <strong><?php echo esc_html( $dhl_tracking ); ?></strong>
                </p>
                <div style="margin-top: 5mm; font-size: 9pt;">
                    <strong>TO:</strong> <?php echo esc_html( $order->get_shipping_first_name() . ' ' . $order->get_shipping_last_name() ); ?>, 
                    <?php echo esc_html( $order->get_shipping_city() . ', ' . $order->get_shipping_postcode() . ', ' . $order->get_shipping_country() ); ?>
                </div>
            </div>
        <?php else : ?>
            <div style="padding: 10mm; text-align: center; border: 2px dashed #999;">
                <h2 style="color: #999;">DHL Label Pending</h2>
                <p style="font-size: 9pt; color: #666;">Label will be generated when order is processed</p>
            </div>
        <?php endif; ?>
    </div>
</div>
