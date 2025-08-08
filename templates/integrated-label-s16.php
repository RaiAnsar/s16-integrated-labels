<?php
/**
 * S16 Template - TCPDF Compatible with 80px images and better layout
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

// Handle order data
if ( isset( $template_data ) && isset( $template_data['order'] ) ) {
    $order = $template_data['order'];
    $order_id = $order->get_id();
} elseif ( ! isset( $order_id ) ) {
    global $order_id;
    if ( ! $order_id ) return;
}

if ( ! isset( $order ) || ! $order ) {
    $order = wc_get_order( $order_id );
}
if ( ! $order ) return;

// Get CDON order ID from meta fields
$cdon_order_id = get_post_meta( $order_id, '_cdon_order_number', true );
if ( empty( $cdon_order_id ) ) {
    $cdon_order_id = get_post_meta( $order_id, '_ced_cdon_order_id', true );
}
if ( empty( $cdon_order_id ) ) {
    $cdon_order_id = get_post_meta( $order_id, 'ced_cdon_purchase_id', true );
}

// Get DHL tracking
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

// Format shipping address on 1-2 lines
$ship_name = $order->get_shipping_first_name() . ' ' . $order->get_shipping_last_name();
$ship_address_parts = array();

// Add address line 1
if ( $order->get_shipping_address_1() ) {
    $ship_address_parts[] = $order->get_shipping_address_1();
}
// Add address line 2 if exists
if ( $order->get_shipping_address_2() ) {
    $ship_address_parts[] = $order->get_shipping_address_2();
}
// Add city and postcode
if ( $order->get_shipping_city() ) {
    $ship_address_parts[] = $order->get_shipping_city() . ' ' . $order->get_shipping_postcode();
}
// Add country
$country = $order->get_shipping_country();
$country_name = isset( WC()->countries->countries[ $country ] ) ? WC()->countries->countries[ $country ] : $country;
$ship_address_parts[] = $country_name;

// Join with commas
$ship_address_line = implode(', ', $ship_address_parts);

$items = $order->get_items();
?>

<!-- Header with 30/70 split using table -->
<table style="width: 100%; margin-bottom: 10px;">
    <tr>
        <td style="width: 30%; vertical-align: top; padding: 0;">
            <strong>Order:</strong> #<?php echo esc_html( $order->get_order_number() ); ?><br/>
            <strong>Date:</strong> <?php echo esc_html( $order->get_date_created()->format( 'd-m-Y' ) ); ?><br/>
            <strong>CDON:</strong> <?php echo $cdon_order_id ? esc_html( $cdon_order_id ) : '-'; ?>
        </td>
        <td style="width: 70%; vertical-align: top; background-color: #f5f5f5; padding: 5px;">
            <strong>Ship To:</strong><br/>
            <?php echo esc_html( $ship_name ); ?><br/>
            <?php echo esc_html( $ship_address_line ); ?>
        </td>
    </tr>
</table>

<!-- Products Table with proper column widths -->
<table style="width: 100%; border-collapse: collapse; margin-bottom: 10px;">
    <thead>
        <tr style="background-color: #e0e0e0;">
            <th style="border: 1px solid #999; padding: 5px; text-align: center; width: 15%;">Image</th>
            <th style="border: 1px solid #999; padding: 5px; text-align: left; width: 70%;">Product</th>
            <th style="border: 1px solid #999; padding: 5px; text-align: center; width: 15%;">Quantity</th>
        </tr>
    </thead>
    <tbody>
        <?php 
        foreach ( $items as $item ) : 
            $product = $item->get_product();
            if ( ! $product ) continue;
        ?>
        <tr>
            <td style="border: 1px solid #ccc; padding: 5px; text-align: center; width: 15%; vertical-align: middle;">
                <?php 
                $image_id = $product->get_image_id();
                if ( $image_id ) {
                    $image_url = wp_get_attachment_image_url( $image_id, 'thumbnail' );
                    if ( $image_url ) {
                        // 80px height, auto width for proper aspect ratio
                        echo '<img src="' . esc_url( $image_url ) . '" height="80" style="max-width: 100px;" />';
                    }
                }
                ?>
            </td>
            <td style="border: 1px solid #ccc; padding: 5px; width: 70%; vertical-align: middle;">
                <?php echo esc_html( $item->get_name() ); ?>
                <?php if ( $product->get_sku() ) : ?>
                    <br/><span style="color:#666; font-size: 8pt;">SKU: <?php echo esc_html( $product->get_sku() ); ?></span>
                <?php endif; ?>
            </td>
            <td style="border: 1px solid #ccc; padding: 5px; text-align: center; vertical-align: middle; width: 15%;">
                <strong style="font-size: 16pt; font-weight: bold;"><?php echo esc_html( $item->get_quantity() ); ?></strong>
            </td>
        </tr>
        <?php endforeach; ?>
    </tbody>
</table>

<!-- DHL Section -->
<div style="border-top: 2px dashed #999; padding-top: 10px; text-align: center;">
    <?php if ( $dhl_label_image ) : ?>
        <img src="<?php echo $dhl_label_image; ?>" style="max-width: 100%; max-height: 300px;" />
    <?php elseif ( $dhl_tracking ) : ?>
        <div style="border: 2px solid #d40511; padding: 20px; display: inline-block;">
            <h2 style="color: #d40511;">DHL Express Worldwide</h2>
            <p style="font-size: 14pt;">Tracking: <strong><?php echo esc_html( $dhl_tracking ); ?></strong></p>
        </div>
    <?php else : ?>
        <div style="border: 2px dashed #999; padding: 20px; display: inline-block;">
            <h2 style="color: #999;">DHL Label Pending</h2>
        </div>
    <?php endif; ?>
</div>