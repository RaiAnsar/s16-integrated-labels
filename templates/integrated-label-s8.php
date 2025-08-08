<?php
/**
 * S8 Integrated Label Template
 *
 * This template combines WebToffee invoice data with DHL shipping label
 * in S8 format (99×139mm) compatible with cheap-integrated-labels.co.uk
 *
 * @package MT_Integrated_Labels
 * @since   1.0.0
 */

// Exit if accessed directly.
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}
?>

<div class="mt-integrated-label mt-label-s8">
    <!-- Compact Header -->
    <div class="mt-header">
        <div class="mt-document-refs">
            <span class="mt-invoice-ref">INV: {{invoice_number}}</span>
            <span class="mt-order-ref">ORD: {{order_number}}</span>
        </div>
        <div class="mt-service-info">
            <span class="mt-dhl-service">{{dhl_service_type}}</span>
        </div>
    </div>

    <!-- Customer Information -->
    <div class="mt-customer">
        <div class="mt-customer-name">{{customer_first_name}} {{customer_last_name}}</div>
        <?php if ( ! empty( $customer_company ) ) : ?>
            <div class="mt-customer-company">{{customer_company}}</div>
        <?php endif; ?>
        <div class="mt-customer-contact">{{customer_email}}</div>
    </div>

    <!-- Shipping Address -->
    <div class="mt-shipping-address">
        <div class="mt-address-header">SHIP TO:</div>
        <div class="mt-address-lines">
            <div class="mt-address-name">{{shipping_first_name}} {{shipping_last_name}}</div>
            <?php if ( ! empty( $shipping_company ) ) : ?>
                <div class="mt-address-company">{{shipping_company}}</div>
            <?php endif; ?>
            <div class="mt-address-line1">{{shipping_address_1}}</div>
            <?php if ( ! empty( $shipping_address_2 ) ) : ?>
                <div class="mt-address-line2">{{shipping_address_2}}</div>
            <?php endif; ?>
            <div class="mt-address-city">{{shipping_city}}, {{shipping_postcode}}</div>
            <div class="mt-address-country">{{shipping_country}}</div>
        </div>
    </div>

    <!-- Tracking Section -->
    <div class="mt-tracking">
        <div class="mt-tracking-header">TRACKING</div>
        <div class="mt-tracking-number">{{dhl_tracking_number}}</div>
        <?php if ( ! empty( $dhl_barcode_data ) ) : ?>
            <div class="mt-barcode-mini">||||| ||||| |||||</div>
        <?php endif; ?>
    </div>

    <!-- Total and Payment -->
    <div class="mt-financial">
        <div class="mt-total-display">
            <span class="mt-total-label">TOTAL:</span>
            <span class="mt-total-amount">{{order_total}}</span>
        </div>
        <div class="mt-payment-method">{{payment_method}}</div>
    </div>

    <!-- Company Info -->
    <div class="mt-company-footer">
        <div class="mt-company-name">{{company_name}}</div>
        <?php if ( ! empty( $company_logo ) ) : ?>
            <div class="mt-company-logo-tiny">
                <img src="{{company_logo}}" alt="{{company_name}}" />
            </div>
        <?php endif; ?>
    </div>

    <!-- Date and Status -->
    <div class="mt-footer">
        <div class="mt-date-generated">{{current_date}}</div>
        <div class="mt-order-status">{{order_status}}</div>
    </div>
</div>

<style>
.mt-integrated-label.mt-label-s8 {
    font-family: Arial, sans-serif;
    font-size: 8px;
    line-height: 1.1;
    color: #000;
    width: 99mm;
    height: 139mm;
    margin: 0;
    padding: 2mm;
    box-sizing: border-box;
    border: 1px solid #000;
    display: flex;
    flex-direction: column;
    justify-content: space-between;
}

/* Header Section */
.mt-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding-bottom: 3px;
    border-bottom: 1px solid #000;
    margin-bottom: 4px;
}

.mt-document-refs {
    display: flex;
    flex-direction: column;
    gap: 1px;
}

.mt-invoice-ref,
.mt-order-ref {
    font-size: 8px;
    font-weight: bold;
}

.mt-service-info {
    text-align: right;
}

.mt-dhl-service {
    font-size: 7px;
    color: #d40511;
    font-weight: bold;
}

/* Customer Section */
.mt-customer {
    margin-bottom: 6px;
    padding: 2px;
    background-color: #f8f8f8;
    border: 1px solid #ddd;
}

.mt-customer-name {
    font-weight: bold;
    font-size: 9px;
    margin-bottom: 1px;
}

.mt-customer-company {
    font-size: 7px;
    margin-bottom: 1px;
}

.mt-customer-contact {
    font-size: 6px;
    color: #666;
}

/* Shipping Address */
.mt-shipping-address {
    margin-bottom: 6px;
    flex: 1;
}

.mt-address-header {
    font-size: 7px;
    font-weight: bold;
    color: #666;
    margin-bottom: 2px;
}

.mt-address-lines {
    border: 2px solid #000;
    padding: 3px;
    background-color: #fff;
}

.mt-address-name {
    font-weight: bold;
    font-size: 10px;
    margin-bottom: 1px;
}

.mt-address-company {
    font-size: 8px;
    margin-bottom: 1px;
}

.mt-address-line1,
.mt-address-line2 {
    font-size: 9px;
    margin-bottom: 1px;
}

.mt-address-city {
    font-size: 9px;
    font-weight: bold;
    margin-bottom: 1px;
}

.mt-address-country {
    font-size: 8px;
    color: #333;
}

/* Tracking Section */
.mt-tracking {
    text-align: center;
    margin-bottom: 6px;
    background-color: #f0f0f0;
    padding: 3px;
    border: 1px solid #333;
}

.mt-tracking-header {
    font-size: 6px;
    font-weight: bold;
    margin-bottom: 1px;
}

.mt-tracking-number {
    font-size: 11px;
    font-weight: bold;
    letter-spacing: 1px;
    margin-bottom: 2px;
}

.mt-barcode-mini {
    font-family: "Courier New", monospace;
    font-size: 10px;
    letter-spacing: 0.5px;
}

/* Financial Section */
.mt-financial {
    text-align: center;
    margin-bottom: 6px;
    padding: 3px;
    background-color: #e8f4f8;
    border: 1px solid #2c3e50;
}

.mt-total-display {
    margin-bottom: 2px;
}

.mt-total-label {
    font-size: 8px;
    font-weight: bold;
}

.mt-total-amount {
    font-size: 12px;
    font-weight: bold;
    margin-left: 3px;
}

.mt-payment-method {
    font-size: 6px;
    color: #666;
}

/* Company Footer */
.mt-company-footer {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 4px;
    padding: 2px;
    background-color: #f5f5f5;
    border-top: 1px solid #ddd;
}

.mt-company-name {
    font-size: 8px;
    font-weight: bold;
    color: #2c3e50;
}

.mt-company-logo-tiny img {
    max-width: 30px;
    max-height: 15px;
}

/* Footer */
.mt-footer {
    display: flex;
    justify-content: space-between;
    font-size: 6px;
    color: #666;
    padding-top: 2px;
    border-top: 1px solid #ccc;
}

.mt-date-generated {
    font-size: 6px;
}

.mt-order-status {
    font-size: 6px;
    font-weight: bold;
    text-transform: uppercase;
}

/* Print Optimizations */
@media print {
    .mt-integrated-label.mt-label-s8 {
        margin: 0;
        padding: 1.5mm;
        border: none;
        page-break-inside: avoid;
    }
    
    .mt-customer,
    .mt-address-lines,
    .mt-tracking,
    .mt-financial,
    .mt-company-footer {
        background-color: transparent !important;
        -webkit-print-color-adjust: exact;
        print-color-adjust: exact;
    }
    
    .mt-address-lines {
        border: 2px solid #000 !important;
    }
    
    .mt-tracking {
        border: 1px solid #333 !important;
    }
    
    .mt-financial {
        border: 1px solid #2c3e50 !important;
    }
}

/* High-DPI Display Adjustments */
@media (min-resolution: 300dpi) {
    .mt-integrated-label.mt-label-s8 {
        font-size: 9px;
    }
    
    .mt-tracking-number {
        font-size: 12px;
    }
    
    .mt-total-amount {
        font-size: 13px;
    }
}

/* Compact Mode for Very Small Printers */
@media (max-width: 99mm) {
    .mt-integrated-label.mt-label-s8 {
        padding: 1mm;
        font-size: 7px;
    }
    
    .mt-address-name {
        font-size: 9px;
    }
    
    .mt-tracking-number {
        font-size: 10px;
    }
    
    .mt-total-amount {
        font-size: 11px;
    }
}
</style>