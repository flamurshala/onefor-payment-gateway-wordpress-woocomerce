<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

add_action( 'rest_api_init', function () {
    register_rest_route( 'onefor/v1', '/webhook', array(
        'methods'  => 'POST',
        'callback' => 'onefor_handle_webhook',
    ) );
});

function onefor_handle_webhook( WP_REST_Request $request ) {

    // Get settings using the correct option key
    $settings = get_option( 'woocommerce_onefor_settings', array() );

    /* ---------- BASIC AUTH (DOCS) ---------- */
    $auth = '';

    if ( isset( $_SERVER['HTTP_AUTHORIZATION'] ) ) {
        $auth = $_SERVER['HTTP_AUTHORIZATION'];
    } elseif ( isset( $_SERVER['REDIRECT_HTTP_AUTHORIZATION'] ) ) {
        $auth = $_SERVER['REDIRECT_HTTP_AUTHORIZATION'];
    }

    if ( empty( $auth ) || stripos( $auth, 'basic ' ) !== 0 ) {
        error_log( 'OneFor Webhook: Missing or invalid Authorization header' );
        return new WP_REST_Response( array(
            'success' => false,
            'message' => 'Missing Authorization header',
        ), 401 );
    }

    $decoded = base64_decode( substr( $auth, 6 ) );
    if ( ! $decoded || strpos( $decoded, ':' ) === false ) {
        error_log( 'OneFor Webhook: Failed to decode Authorization header' );
        return new WP_REST_Response( array(
            'success' => false,
            'message' => 'Invalid Authorization header',
        ), 401 );
    }

    list( $user, $pass ) = explode( ':', $decoded, 2 );

    // Debug log the incoming credentials and stored credentials
    error_log( 'OneFor Webhook: Received user=' . $user );
    error_log( 'OneFor Webhook: Stored settings=' . json_encode( $settings ) );

    if (
        empty( $settings['onefor_webhook_user'] ) ||
        empty( $settings['onefor_webhook_pass'] ) ||
        $user !== $settings['onefor_webhook_user'] ||
        $pass !== $settings['onefor_webhook_pass']
    ) {
        error_log( 'OneFor Webhook: Credentials mismatch. Expected user=' . ( $settings['onefor_webhook_user'] ?? 'NOT SET' ) );
        return new WP_REST_Response( array(
            'success' => false,
            'message' => 'Unauthorized',
        ), 401 );
    }

    /* ---------- PAYLOAD ---------- */
    $data = json_decode( $request->get_body(), true );

    if ( ! is_array( $data ) ) {
        error_log( 'OneFor Webhook: Invalid JSON payload' );
        return new WP_REST_Response( array(
            'success' => false,
            'message' => 'Invalid JSON',
        ), 400 );
    }

    $order_id   = isset( $data['order_id'] ) ? absint( $data['order_id'] ) : 0;
    $session_id = isset( $data['session_id'] ) ? sanitize_text_field( $data['session_id'] ) : '';
    $is_paid    = ! empty( $data['is_paid'] );

    if ( ! $order_id && ! $session_id ) {
        error_log( 'OneFor Webhook: Missing order_id or session_id' );
        return new WP_REST_Response( array(
            'success' => false,
            'message' => 'Missing order_id or session_id',
        ), 400 );
    }

    /* ---------- FIND ORDER ---------- */
    if ( $order_id ) {
        $order = wc_get_order( $order_id );
    } else {
        $query = new WC_Order_Query( array(
            'limit'      => 1,
            'meta_key'   => '_onefor_session_id',
            'meta_value' => $session_id,
        ) );
        $orders = $query->get_orders();
        $order  = $orders ? $orders[0] : false;
    }

    if ( ! $order ) {
        error_log( 'OneFor Webhook: Order not found. order_id=' . $order_id . ', session_id=' . $session_id );
        return new WP_REST_Response( array(
            'success' => false,
            'message' => 'Order not found',
        ), 404 );
    }

    /* ---------- COMPLETE ORDER ---------- */
    if ( $is_paid && ! $order->is_paid() ) {
        if ( $session_id ) {
            $order->update_meta_data( '_onefor_session_id', $session_id );
        }

        $order->payment_complete();
        $order->add_order_note( 'OneFor payment confirmed via webhook.' );
        $order->save();
        error_log( 'OneFor Webhook: Order ' . $order_id . ' marked as paid' );
    }

    return new WP_REST_Response( array(
        'success' => true,
        'message' => '',
    ), 200 );
}
