<?php
/**
 * Tests for OneFor Webhook Handler
 */
// Load WordPress test library
require_once( getenv( 'WP_TESTS_DIR' ) . '/includes/functions.php' );

// Load your webhook file
require_once( dirname( __DIR__ ) . '/onefor-webhook.php' );

// Start WordPress
require_once( getenv( 'WP_TESTS_DIR' ) . '/includes/bootstrap.php' );

// Load WooCommerce
require_once( WP_CONTENT_DIR . '/plugins/woocommerce/woocommerce.php' );
class Test_OneFor_Webhook extends \PHPUnit\Framework\TestCase {

    public function setUp(): void {
        parent::setUp();
        // Set up test webhook credentials
        update_option( 'woocommerce_onefor_settings', array(
            'onefor_webhook_user' => 'kickkicktick.api',
            'onefor_webhook_pass' => 'NJuecrj1ohItYL8v6TnyI7C8JiXmnGT9',
        ) );
    }

    public function test_webhook_missing_authorization_header() {
        $request = new WP_REST_Request( 'POST', '/onefor/v1/webhook' );
        $request->set_body( json_encode( array(
            'order_id' => 123,
            'is_paid'  => true,
        ) ) );

        $response = onefor_handle_webhook( $request );
        $this->assertEquals( 401, $response->get_status() );
        $this->assertEquals( 'Missing Authorization header', $response->get_data()['message'] );
    }

    public function test_webhook_invalid_authorization_header() {
        $_SERVER['HTTP_AUTHORIZATION'] = 'Bearer invalid_token';
        
        $request = new WP_REST_Request( 'POST', '/onefor/v1/webhook' );
        $request->set_body( json_encode( array(
            'order_id' => 123,
            'is_paid'  => true,
        ) ) );

        $response = onefor_handle_webhook( $request );
        $this->assertEquals( 401, $response->get_status() );

        unset( $_SERVER['HTTP_AUTHORIZATION'] );
    }

    public function test_webhook_invalid_basic_auth_format() {
        $_SERVER['HTTP_AUTHORIZATION'] = 'Basic invalid_base64!!!';
        
        $request = new WP_REST_Request( 'POST', '/onefor/v1/webhook' );
        $request->set_body( json_encode( array(
            'order_id' => 123,
            'is_paid'  => true,
        ) ) );

        $response = onefor_handle_webhook( $request );
        $this->assertEquals( 401, $response->get_status() );

        unset( $_SERVER['HTTP_AUTHORIZATION'] );
    }

    public function test_webhook_incorrect_credentials() {
        $wrong_pair = 'wronguser:wrongpass';
        $encoded = base64_encode( $wrong_pair );
        $_SERVER['HTTP_AUTHORIZATION'] = 'Basic ' . $encoded;
        
        $request = new WP_REST_Request( 'POST', '/onefor/v1/webhook' );
        $request->set_body( json_encode( array(
            'order_id' => 123,
            'is_paid'  => true,
        ) ) );

        $response = onefor_handle_webhook( $request );
        $this->assertEquals( 401, $response->get_status() );
        $this->assertEquals( 'Unauthorized', $response->get_data()['message'] );

        unset( $_SERVER['HTTP_AUTHORIZATION'] );
    }

    public function test_webhook_valid_credentials() {
        $pair = 'kickkicktick.api:NJuecrj1ohItYL8v6TnyI7C8JiXmnGT9';
        $encoded = base64_encode( $pair );
        $_SERVER['HTTP_AUTHORIZATION'] = 'Basic ' . $encoded;
        
        $request = new WP_REST_Request( 'POST', '/onefor/v1/webhook' );
        $request->set_body( json_encode( array(
            'order_id' => 999,
            'is_paid'  => true,
        ) ) );

        $response = onefor_handle_webhook( $request );
        // Should pass auth, fail on missing order
        $this->assertEquals( 404, $response->get_status() );

        unset( $_SERVER['HTTP_AUTHORIZATION'] );
    }

    public function test_webhook_invalid_json() {
        $pair = 'kickkicktick.api:NJuecrj1ohItYL8v6TnyI7C8JiXmnGT9';
        $encoded = base64_encode( $pair );
        $_SERVER['HTTP_AUTHORIZATION'] = 'Basic ' . $encoded;
        
        $request = new WP_REST_Request( 'POST', '/onefor/v1/webhook' );
        $request->set_body( 'invalid json {' );

        $response = onefor_handle_webhook( $request );
        $this->assertEquals( 400, $response->get_status() );
        $this->assertEquals( 'Invalid JSON', $response->get_data()['message'] );

        unset( $_SERVER['HTTP_AUTHORIZATION'] );
    }

    public function test_webhook_missing_order_id_and_session_id() {
        $pair = 'kickkicktick.api:NJuecrj1ohItYL8v6TnyI7C8JiXmnGT9';
        $encoded = base64_encode( $pair );
        $_SERVER['HTTP_AUTHORIZATION'] = 'Basic ' . $encoded;
        
        $request = new WP_REST_Request( 'POST', '/onefor/v1/webhook' );
        $request->set_body( json_encode( array(
            'is_paid' => true,
        ) ) );

        $response = onefor_handle_webhook( $request );
        $this->assertEquals( 400, $response->get_status() );
        $this->assertEquals( 'Missing order_id or session_id', $response->get_data()['message'] );

        unset( $_SERVER['HTTP_AUTHORIZATION'] );
    }

    public function test_webhook_order_not_found() {
        $pair = 'kickkicktick.api:NJuecrj1ohItYL8v6TnyI7C8JiXmnGT9';
        $encoded = base64_encode( $pair );
        $_SERVER['HTTP_AUTHORIZATION'] = 'Basic ' . $encoded;
        
        $request = new WP_REST_Request( 'POST', '/onefor/v1/webhook' );
        $request->set_body( json_encode( array(
            'order_id' => 99999,
            'is_paid'  => true,
        ) ) );

        $response = onefor_handle_webhook( $request );
        $this->assertEquals( 404, $response->get_status() );
        $this->assertEquals( 'Order not found', $response->get_data()['message'] );

        unset( $_SERVER['HTTP_AUTHORIZATION'] );
    }

    public function test_webhook_completes_order_payment() {
        // Create a test order
        $order = wc_create_order();
        $order_id = $order->get_id();

        $pair = 'kickkicktick.api:NJuecrj1ohItYL8v6TnyI7C8JiXmnGT9';
        $encoded = base64_encode( $pair );
        $_SERVER['HTTP_AUTHORIZATION'] = 'Basic ' . $encoded;
        
        $request = new WP_REST_Request( 'POST', '/onefor/v1/webhook' );
        $request->set_body( json_encode( array(
            'order_id' => $order_id,
            'session_id' => 'OF_' . $order_id . '_123456',
            'is_paid'  => true,
        ) ) );

        $response = onefor_handle_webhook( $request );
        $this->assertEquals( 200, $response->get_status() );

        // Verify order is marked as paid
        $order->get_data_store()->read( $order );
        $this->assertTrue( $order->is_paid() );

        unset( $_SERVER['HTTP_AUTHORIZATION'] );
    }

    public function tearDown(): void {
        delete_option( 'woocommerce_onefor_settings' );
        parent::tearDown();
    }
}