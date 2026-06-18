<?php
/*
Plugin Name: OneFor Payment Gateway
Description: OneFor QR payment gateway for WooCommerce (In development stage not ready for production use)
Author: Flamur Shala
Version: 1.0.0
*/

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Wait for WooCommerce
 */
add_action( 'plugins_loaded', 'onefor_init_gateway', 20 );

function onefor_init_gateway() {

    // ❌ Stop if WooCommerce is not active
    if ( ! class_exists( 'WC_Payment_Gateway' ) ) {
        return;
    }

    // ✅ Load gateway class safely
    require_once plugin_dir_path( __FILE__ ) . 'class-wc-gateway-onefor.php';

    require_once( plugin_dir_path( __FILE__ ) . 'onefor-webhook.php' );

    // ✅ Register gateway
    add_filter( 'woocommerce_payment_gateways', function ( $methods ) {
        $methods[] = 'WC_Gateway_OneFor';
        return $methods;
    });
}