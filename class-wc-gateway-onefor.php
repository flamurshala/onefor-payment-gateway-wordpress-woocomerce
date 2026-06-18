<?php
/**
 * Class WC_Gateway_ONEFOR file.
 *
 * @package WooCommerce\Gateways
 */

// use Automattic\WooCommerce\Enums\OrderStatus;
// use Automattic\WooCommerce\Internal\Admin\Settings\Utils as SettingsUtils;

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}

/**
 * Bank Transfer Payment Gateway.
 *
 * Provides a Bank Transfer Payment Gateway. Based on code by Mike Pepper.
 *
 * @class       WC_Gateway_ONEFOR
 * @extends     WC_Payment_Gateway
 * @version     2.1.0
 * @package     WooCommerce\Classes\Payment
 */
 
 
 if ( ! class_exists( 'WC_Payment_Gateway' ) ) {
    return;
}


class WC_Gateway_OneFor extends WC_Payment_Gateway {
    
        public string $onefor_environment = '';
    public string $onefor_merchant_id = '';
    public string $onefor_api_token = '';
    public bool   $onefor_live_enabled = false;
    public string $onefor_webhook_user = '';
    public string $onefor_webhook_pass = '';


	/**
	 * Unique ID for this gateway.
	 *
	 * @var string
	 */
	const ID = 'onefor';

	/**
	 * Array of locales
	 *
	 * @var array
	 */
	public $locale;

	/**
	 * Gateway instructions that will be added to the thank you page and emails.
	 *
	 * @var string
	 */
	public $instructions;

	/**
	 * Account details.
	 *
	 * @var array
	 */
	public $account_details;

	/**
	 * Constructor for the gateway.
	 */
	public function __construct() {

		$this->id                 = self::ID;
		$this->icon               = apply_filters( 'woocommerce_bacs_icon', '' );
		$this->has_fields         = false;
		$this->method_title       = __( 'OneFor', 'onefor' );
		$this->method_description = __('Pay using OneFor QR code.', 'onefor');

		// Load the settings.
		$this->init_form_fields();
		$this->init_settings();
		
		$this->onefor_environment  = $this->get_option( 'onefor_environment', 'staging' );
$this->onefor_merchant_id  = $this->get_option( 'onefor_merchant_id' );
$this->onefor_api_token    = $this->get_option( 'onefor_api_token' );
$this->onefor_live_enabled = ( 'yes' === $this->get_option( 'onefor_live_enabled' ) );

$this->onefor_webhook_user = $this->get_option( 'onefor_webhook_user' );
$this->onefor_webhook_pass = $this->get_option( 'onefor_webhook_pass' );



		// Define user set variables.
		$this->title        = $this->get_option( 'title' );
		$this->description  = $this->get_option( 'description' );
		$this->instructions = $this->get_option( 'instructions' );

		// BACS account fields shown on the thanks page and in emails.
		$this->account_details = get_option(
			'woocommerce_bacs_accounts',
			array(
				array(
					'account_name'   => $this->get_option( 'account_name' ),
					'account_number' => $this->get_option( 'account_number' ),
					'sort_code'      => $this->get_option( 'sort_code' ),
					'bank_name'      => $this->get_option( 'bank_name' ),
					'iban'           => $this->get_option( 'iban' ),
					'bic'            => $this->get_option( 'bic' ),
				),
			)
		);

		// Actions.
		add_action( 'woocommerce_update_options_payment_gateways_' . $this->id, array( $this, 'process_admin_options' ) );
		add_action( 'woocommerce_update_options_payment_gateways_' . $this->id, array( $this, 'save_account_details' ) );
		add_action( 'woocommerce_thankyou_' . $this->id, array( $this, 'thankyou_page' ) );
		add_action( 'woocommerce_receipt_' . $this->id, array( $this, 'receipt_page' ) );



		// Customer Emails.
		add_action( 'woocommerce_email_before_order_table', array( $this, 'email_instructions' ), 10, 3 );
	}

	/**
	 * Initialise Gateway Settings Form Fields.
	 */
	public function init_form_fields() {

		$this->form_fields = array(
			'enabled'         => array(
				'title'   => __( 'Enable/Disable', 'woocommerce' ),
				'type'    => 'checkbox',
				'label'   => __( 'Enable bank transfer', 'woocommerce' ),
				'default' => 'no',
			),
			'title'           => array(
				'title'       => __( 'Title', 'woocommerce' ),
				'type'        => 'safe_text',
				'description' => __( 'This controls the title which the user sees during checkout.', 'woocommerce' ),
				'default'     => __( 'OneFor', 'onefor' ),
				'desc_tip'    => true,
			),
			'description'     => array(
				'title'       => __( 'Description', 'woocommerce' ),
				'type'        => 'textarea',
				'description' => __( 'Payment method description that the customer will see on your checkout.', 'woocommerce' ),
				'default'     => __( 'Make your payment directly into our bank account. Please use your Order ID as the payment reference. Your order will not be shipped until the funds have cleared in our account.', 'woocommerce' ),
				'desc_tip'    => true,
			),
			'instructions'    => array(
				'title'       => __( 'Instructions', 'woocommerce' ),
				'type'        => 'textarea',
				'description' => __( 'Instructions that will be added to the thank you page and emails.', 'woocommerce' ),
				'default'     => '',
				'desc_tip'    => true,
			),
			
			'onefor_environment' => array(
    'title'       => __( 'OneFor Environment', 'onefor' ),
    'type'        => 'select',
    'description' => __( 'Choose OneFor API environment.', 'onefor' ),
    'default'     => 'staging',
    'options'     => array(
        'staging'    => __( 'Staging (Testing)', 'onefor' ),
        'production' => __( 'Production (Live)', 'onefor' ),
    ),
    'desc_tip'    => true,
),

'onefor_merchant_id' => array(
    'title'       => __( 'OneFor Merchant ID', 'onefor' ),
    'type'        => 'text',
    'description' => __( 'Your OneFor merchant identifier.', 'onefor' ),
    'default'     => '',
    'desc_tip'    => true,
),

'onefor_api_token' => array(
    'title'       => __( 'OneFor API Token', 'onefor' ),
    'type'        => 'password',
    'description' => __( 'Secret API token provided by OneFor.', 'onefor' ),
    'default'     => '',
    'desc_tip'    => true,
),

'onefor_live_enabled' => array(
    'title'       => __( 'Enable Live API Calls', 'onefor' ),
    'type'        => 'checkbox',
    'label'       => __( 'Enable real OneFor API requests', 'onefor' ),
    'default'     => 'no',
),
'onefor_webhook_user' => array(
    'title'       => __( 'Webhook Username', 'onefor' ),
    'type'        => 'text',
    'description' => __( 'Basic Auth username for OneFor webhook.', 'onefor' ),
    'default'     => '',
    'desc_tip'    => true,
),

'onefor_webhook_pass' => array(
    'title'       => __( 'Webhook Password', 'onefor' ),
    'type'        => 'password',
    'description' => __( 'Basic Auth password for OneFor webhook.', 'onefor' ),
    'default'     => '',
    'desc_tip'    => true,
),
'account_details' => array(
				'type' => 'account_details',
			),


		);

	}

	/**
	 * Generate account details html.
	 *
	 * @return string
	 */
	public function generate_account_details_html() {

		ob_start();

		$country = WC()->countries->get_base_country();
		$locale  = $this->get_country_locale();

		// Get sortcode label in the $locale array and use appropriate one.
		$sortcode = isset( $locale[ $country ]['sortcode']['label'] ) ? $locale[ $country ]['sortcode']['label'] : __( 'Sort code', 'woocommerce' );

		?>
		<tr valign="top">
			<th scope="row" class="titledesc">
				<label>
					<?php esc_html_e( 'Account details:', 'woocommerce' ); ?>
					<?php echo wp_kses_post( wc_help_tip( __( 'These account details will be displayed within the order thank you page and confirmation email.', 'woocommerce' ) ) ); ?>
				</label>
			</th>
			<td class="forminp" id="bacs_accounts">
				<div class="wc_input_table_wrapper">
					<table class="widefat wc_input_table sortable" cellspacing="0">
						<thead>
							<tr>
								<th class="sort">&nbsp;</th>
								<th><?php esc_html_e( 'Account name', 'woocommerce' ); ?></th>
								<th><?php esc_html_e( 'Account number', 'woocommerce' ); ?></th>
								<th><?php esc_html_e( 'Bank name', 'woocommerce' ); ?></th>
								<th><?php echo esc_html( $sortcode ); ?></th>
								<th><?php esc_html_e( 'IBAN', 'woocommerce' ); ?></th>
								<th><?php esc_html_e( 'BIC / Swift', 'woocommerce' ); ?></th>
							</tr>
						</thead>
						<tbody class="accounts">
							<?php
							$i = -1;
							if ( $this->account_details ) {
								foreach ( $this->account_details as $account ) {
									$i++;

									echo '<tr class="account">
										<td class="sort"></td>
										<td><input type="text" value="' . esc_attr( wp_unslash( $account['account_name'] ) ) . '" name="bacs_account_name[' . esc_attr( $i ) . ']" /></td>
										<td><input type="text" value="' . esc_attr( $account['account_number'] ) . '" name="bacs_account_number[' . esc_attr( $i ) . ']" /></td>
										<td><input type="text" value="' . esc_attr( wp_unslash( $account['bank_name'] ) ) . '" name="bacs_bank_name[' . esc_attr( $i ) . ']" /></td>
										<td><input type="text" value="' . esc_attr( $account['sort_code'] ) . '" name="bacs_sort_code[' . esc_attr( $i ) . ']" /></td>
										<td><input type="text" value="' . esc_attr( $account['iban'] ) . '" name="bacs_iban[' . esc_attr( $i ) . ']" /></td>
										<td><input type="text" value="' . esc_attr( $account['bic'] ) . '" name="bacs_bic[' . esc_attr( $i ) . ']" /></td>
									</tr>';
								}
							}
							?>
						</tbody>
						<tfoot>
							<tr>
								<th colspan="7"><a href="#" class="add button"><?php esc_html_e( '+ Add account', 'woocommerce' ); ?></a> <a href="#" class="remove_rows button"><?php esc_html_e( 'Remove selected account(s)', 'woocommerce' ); ?></a></th>
							</tr>
						</tfoot>
					</table>
				</div>
				<script type="text/javascript">
					jQuery(function() {
						jQuery('#bacs_accounts').on( 'click', 'a.add', function(){

							var size = jQuery('#bacs_accounts').find('tbody .account').length;

							jQuery('<tr class="account">\
									<td class="sort"></td>\
									<td><input type="text" name="bacs_account_name[' + size + ']" /></td>\
									<td><input type="text" name="bacs_account_number[' + size + ']" /></td>\
									<td><input type="text" name="bacs_bank_name[' + size + ']" /></td>\
									<td><input type="text" name="bacs_sort_code[' + size + ']" /></td>\
									<td><input type="text" name="bacs_iban[' + size + ']" /></td>\
									<td><input type="text" name="bacs_bic[' + size + ']" /></td>\
								</tr>').appendTo('#bacs_accounts table tbody');

							return false;
						});
					});
				</script>
			</td>
		</tr>
		<?php
		return ob_get_clean();

	}

	/**
	 * Save account details table.
	 */
	public function save_account_details() {

		$accounts = array();

		// phpcs:disable WordPress.Security.NonceVerification.Missing -- Nonce verification already handled in WC_Admin_Settings::save()
		if ( isset( $_POST['bacs_account_name'] ) && isset( $_POST['bacs_account_number'] ) && isset( $_POST['bacs_bank_name'] )
			 && isset( $_POST['bacs_sort_code'] ) && isset( $_POST['bacs_iban'] ) && isset( $_POST['bacs_bic'] ) ) {

			$account_names   = wc_clean( wp_unslash( $_POST['bacs_account_name'] ) );
			$account_numbers = wc_clean( wp_unslash( $_POST['bacs_account_number'] ) );
			$bank_names      = wc_clean( wp_unslash( $_POST['bacs_bank_name'] ) );
			$sort_codes      = wc_clean( wp_unslash( $_POST['bacs_sort_code'] ) );
			$ibans           = wc_clean( wp_unslash( $_POST['bacs_iban'] ) );
			$bics            = wc_clean( wp_unslash( $_POST['bacs_bic'] ) );

			foreach ( $account_names as $i => $name ) {
				if ( ! isset( $account_names[ $i ] ) ) {
					continue;
				}

				$accounts[] = array(
					'account_name'   => $account_names[ $i ],
					'account_number' => $account_numbers[ $i ],
					'bank_name'      => $bank_names[ $i ],
					'sort_code'      => $sort_codes[ $i ],
					'iban'           => $ibans[ $i ],
					'bic'            => $bics[ $i ],
				);
			}
		}
		// phpcs:enable

		do_action( 'woocommerce_update_option', array( 'id' => 'woocommerce_bacs_accounts' ) );
		update_option( 'woocommerce_bacs_accounts', $accounts );
	}

	/**
	 * Output for the order received page.
	 *
	 * @param int $order_id Order ID.
	 */
	public function thankyou_page( $order_id ) {

		if ( $this->instructions ) {
			echo wp_kses_post( wpautop( wptexturize( wp_kses_post( $this->instructions ) ) ) );
		}
		$this->bank_details( $order_id );

	}

	/**
	 * Add content to the WC emails.
	 *
	 * @param WC_Order $order Order object.
	 * @param bool     $sent_to_admin Sent to admin.
	 * @param bool     $plain_text Email format: plain text or HTML.
	 */
	public function email_instructions( $order, $sent_to_admin, $plain_text = false ) {
		if ( ! $sent_to_admin && self::ID === $order->get_payment_method() ) {
			/**
			 * Filter the email instructions order status.
			 *
			 * @since 7.4
			 *
			 * @param string $terms The order status.
			 * @param object $order The order object.
			 */
			$instructions_order_status = apply_filters( 'woocommerce_bacs_email_instructions_order_status', 'on-hold'
, $order );
			if ( $order->has_status( $instructions_order_status ) ) {
				if ( $this->instructions ) {
					echo wp_kses_post( wpautop( wptexturize( $this->instructions ) ) . PHP_EOL );
				}
				$this->bank_details( $order->get_id() );
			}
		}
	}

	/**
	 * Get bank details and place into a list format.
	 *
	 * @param int $order_id Order ID.
	 */
	private function bank_details( $order_id = '' ) {

		if ( empty( $this->account_details ) ) {
			return;
		}

		// Get order and store in $order.
		$order = wc_get_order( $order_id );

		// Get the order country and country $locale.
		$country = $order->get_billing_country();
		$locale  = $this->get_country_locale();

		// Get sortcode label in the $locale array and use appropriate one.
		$sortcode = isset( $locale[ $country ]['sortcode']['label'] ) ? $locale[ $country ]['sortcode']['label'] : __( 'Sort code', 'woocommerce' );

		$bacs_accounts = apply_filters( 'woocommerce_bacs_accounts', $this->account_details, $order_id );

		if ( ! empty( $bacs_accounts ) ) {
			$account_html = '';
			$has_details  = false;

			foreach ( $bacs_accounts as $bacs_account ) {
				$bacs_account = (object) $bacs_account;

				if ( $bacs_account->account_name ) {
					$account_html .= '<h3 class="wc-bacs-bank-details-account-name">' . wp_kses_post( wp_unslash( $bacs_account->account_name ) ) . ':</h3>' . PHP_EOL;
				}

				$account_html .= '<ul class="wc-bacs-bank-details order_details bacs_details">' . PHP_EOL;

				// BACS account fields shown on the thanks page and in emails.
				$account_fields = apply_filters(
					'woocommerce_bacs_account_fields',
					array(
						'bank_name'      => array(
							'label' => __( 'Bank', 'woocommerce' ),
							'value' => $bacs_account->bank_name,
						),
						'account_number' => array(
							'label' => __( 'Account number', 'woocommerce' ),
							'value' => $bacs_account->account_number,
						),
						'sort_code'      => array(
							'label' => $sortcode,
							'value' => $bacs_account->sort_code,
						),
						'iban'           => array(
							'label' => __( 'IBAN', 'woocommerce' ),
							'value' => $bacs_account->iban,
						),
						'bic'            => array(
							'label' => __( 'BIC', 'woocommerce' ),
							'value' => $bacs_account->bic,
						),
					),
					$order_id
				);

				foreach ( $account_fields as $field_key => $field ) {
					if ( ! empty( $field['value'] ) ) {
						$account_html .= '<li class="' . esc_attr( $field_key ) . '">' . wp_kses_post( $field['label'] ) . ': <strong>' . wp_kses_post( wptexturize( $field['value'] ) ) . '</strong></li>' . PHP_EOL;
						$has_details   = true;
					}
				}

				$account_html .= '</ul>';
			}

			if ( $has_details ) {
				echo '<section class="woocommerce-bacs-bank-details"><h2 class="wc-bacs-bank-details-heading">' . esc_html__( 'Our bank details', 'woocommerce' ) . '</h2>' . wp_kses_post( PHP_EOL . $account_html ) . '</section>';
			}
		}

	}

	/**
	 * Process the payment and return the result.
	 *
	 * @param int $order_id Order ID.
	 * @return array
	 */
public function process_payment( $order_id ) {

    $order = wc_get_order( $order_id );

    // Mark order as pending / awaiting OneFor payment
    $order->update_status( 'pending', __( 'Awaiting OneFor payment', 'onefor' ) );

    // Reduce stock
    wc_reduce_stock_levels( $order_id );

    // Empty cart
    WC()->cart->empty_cart();

    // Redirect customer to the order pay page
    return array(
        'result'   => 'success',
        'redirect' => $order->get_checkout_payment_url( true ),
    );
}


	/**
	 * Get country locale if localized.
	 *
	 * @return array
	 */
	public function get_country_locale() {

		if ( empty( $this->locale ) ) {

			// Locale information to be used - only those that are not 'Sort Code'.
			$this->locale = apply_filters(
				'woocommerce_get_bacs_locale',
				array(
					'AU' => array(
						'sortcode' => array(
							'label' => __( 'BSB', 'woocommerce' ),
						),
					),
					'CA' => array(
						'sortcode' => array(
							'label' => __( 'Bank transit number', 'woocommerce' ),
						),
					),
					'IN' => array(
						'sortcode' => array(
							'label' => __( 'IFSC', 'woocommerce' ),
						),
					),
					'IT' => array(
						'sortcode' => array(
							'label' => __( 'Branch sort', 'woocommerce' ),
						),
					),
					'NZ' => array(
						'sortcode' => array(
							'label' => __( 'Bank code', 'woocommerce' ),
						),
					),
					'SE' => array(
						'sortcode' => array(
							'label' => __( 'Bank code', 'woocommerce' ),
						),
					),
					'US' => array(
						'sortcode' => array(
							'label' => __( 'Routing number', 'woocommerce' ),
						),
					),
					'ZA' => array(
						'sortcode' => array(
							'label' => __( 'Branch code', 'woocommerce' ),
						),
					),
				)
			);

		}

		return $this->locale;

	}
	
	private function get_onefor_api_base_url() {

    if ( 'production' === $this->onefor_environment ) {
        return 'https://api.app.onefor.com/core';
    }

    return 'https://api.staging.app.onefor.com/core';
}

	
private function create_onefor_session( WC_Order $order ) {

    // Fallback mock session (default)
    $mock_session_id = 'OF_' . $order->get_id() . '_' . time();

    // Do not call real API unless explicitly enabled
    if ( ! $this->onefor_live_enabled ) {
        return array(
            'session_id' => $mock_session_id,
            'mode'       => 'mock',
        );
    }
    
    // Live mode enabled but credentials missing → fail safely
if ( empty( $this->onefor_merchant_id ) || empty( $this->onefor_api_token ) ) {

    // wc_get_logger()->error(
    //     'OneFor live mode enabled but credentials are missing.',
    //     array( 'source' => 'onefor' )
    // );

    return array(
        'session_id' => $mock_session_id,
        'error'      => 'missing_credentials',
    );
}


    $endpoint = $this->get_onefor_api_base_url() . '/epay/session';

    $payload = array(
        'merchantId' => $this->onefor_merchant_id,
        'amount'     => (int) round( $order->get_total() * 100 ), // cents
        'currency'   => $order->get_currency(),
        'reference'  => (string) $order->get_id(),
        'expiresAt'  => gmdate( 'c', time() + 8 * MINUTE_IN_SECONDS ),
    );

    $args = array(
        'method'  => 'POST',
        'timeout' => 30,
        'headers' => array(
            'Content-Type'  => 'application/json',
            'Authorization' => 'Bearer ' . $this->onefor_api_token,
        ),
        'body'    => wp_json_encode( $payload ),
    );

    $response = wp_remote_post( $endpoint, $args );

    if ( is_wp_error( $response ) ) {
        // wc_get_logger()->error(
        //     'OneFor API error: ' . $response->get_error_message(),
        //     array( 'source' => 'onefor' )
        // );

        return array(
            'session_id' => $mock_session_id,
            'error'      => 'api_error',
        );
    }

    $status = wp_remote_retrieve_response_code( $response );
    $raw_body = wp_remote_retrieve_body( $response );
$body     = json_decode( $raw_body, true );

// wc_get_logger()->error(
//     'OneFor API invalid response. Status: ' . $status . ' Body: ' . $raw_body,
//     array( 'source' => 'onefor' )
// );



    if ( 200 !== $status || empty( $body['sessionId'] ) ) {
        wc_get_logger()->error(
            'OneFor API invalid response: ' . wp_json_encode( $body ),
            array( 'source' => 'onefor' )
        );

        return array(
            'session_id' => $mock_session_id,
            'error'      => 'invalid_response',
        );
    }

    return array(
        'session_id' => $body['sessionId'],
        'mode'       => 'live',
    );
}



	
public function receipt_page( $order_id ) {

    $order = wc_get_order( $order_id );
    if ( ! $order ) {
        echo '<p>Invalid order.</p>';
        return;
    }

    // Create OneFor session only once
    $session_id = $order->get_meta( '_onefor_session_id' );

    if ( empty( $session_id ) ) {
        $session = $this->create_onefor_session( $order );
        
        if ( ! empty( $session['error'] ) && 'missing_credentials' === $session['error'] ) {
    wc_print_notice(
        __( 'Payment service is temporarily unavailable. Please try again later or contact support.', 'onefor' ),
        'error'
    );
}


        if ( ! empty( $session['session_id'] ) ) {
            $session_id = $session['session_id'];
            $order->update_meta_data( '_onefor_session_id', $session_id );
            $order->save();
        }
    }

$pay_url = 'https://web.staging.app.onefor.com/web/merchant?sessionId=' . rawurlencode( $session_id );

echo '<h2>Pay with OneFor</h2>';
echo '<p>Order ID: ' . esc_html( $order_id ) . '</p>';

echo '<div class="onefor-payment-box" style="margin-top:20px;">';

/* Desktop QR */
echo '<div class="onefor-desktop" style="display:none;text-align:center;">';
echo '<p>Scan QR code with OneFor app</p>';
echo '<img src="https://api.qrserver.com/v1/create-qr-code/?size=260x260&data=' . esc_url( $pay_url ) . '" alt="OneFor QR Code">';
echo '</div>';

/* Mobile button */
echo '<div class="onefor-mobile" style="display:none;text-align:center;">';
echo '<a href="' . esc_url( $pay_url ) . '" style="display:inline-block;padding:14px 22px;background:#000;color:#fff;text-decoration:none;border-radius:6px;font-size:16px;">Pay with OneFor</a>';
echo '</div>';

echo '</div>';

/* Device detection */
echo '
<script>
(function(){
    var isMobile = /Android|iPhone|iPad|iPod/i.test(navigator.userAgent);
    document.querySelector(isMobile ? ".onefor-mobile" : ".onefor-desktop").style.display = "block";
})();
</script>
';

}



	/**
	 * Get the settings URL for the gateway.
	 *
	 * @return string The settings page URL for the gateway.
	 */
	// public function get_settings_url() {
	// 	$should_use_react_settings_page = $this->is_reactified_settings_page();

	// 	// We must not include both the path and the section query parameter, as this can cause weird behavior.
	// 	return SettingsUtils::wc_payments_settings_url(
	// 		$should_use_react_settings_page ? '/' . WC_Settings_Payment_Gateways::OFFLINE_SECTION_NAME . '/' . $this->id : null,
	// 		$should_use_react_settings_page ? array() : array( 'section' => $this->id )
	// 	);
	// }

	/**
	 * Check if the BACS settings page is reactified.
	 *
	 * @return bool Whether the BACS settings page is reactified or not.
	 */
	// private function is_reactified_settings_page(): bool {
	// 	// Search for a WC_Settings_Payment_Gateways instance in the settings pages.
	// 	$payments_settings_page = null;
	// 	foreach ( WC_Admin_Settings::get_settings_pages() as $settings_page ) {
	// 		if ( $settings_page instanceof WC_Settings_Payment_Gateways ) {
	// 			$payments_settings_page = $settings_page;
	// 			break;
	// 		}
	// 	}
	// 	// If no instance found, default to reactified.
	// 	if ( empty( $payments_settings_page ) ) {
	// 		return true;
	// 	}

	// 	return $payments_settings_page->should_render_react_section( WC_Settings_Payment_Gateways::BACS_SECTION_NAME );
	// }
}


add_action( 'rest_api_init', function () {
    register_rest_route( 'onefor/v1', '/webhook', array(
        'methods'  => 'POST',
        'callback' => 'onefor_handle_webhook',
    ) );
});




// function onefor_handle_webhook( $request ){
    
// if ( ! $request instanceof WP_REST_Request ) {
//     return new WP_REST_Response(
//         array( 'success' => false, 'message' => 'Invalid request object' ),
//         400
//     );
// }



//     /* -------------------------
//      * BASIC AUTH (DOCS)
//      * ------------------------- */
//     $settings = get_option( 'woocommerce_onefor_settings', array() );

//     $auth_header = '';

//     if ( isset( $_SERVER['HTTP_AUTHORIZATION'] ) ) {
//         $auth_header = $_SERVER['HTTP_AUTHORIZATION'];
//     } elseif ( isset( $_SERVER['REDIRECT_HTTP_AUTHORIZATION'] ) ) {
//         $auth_header = $_SERVER['REDIRECT_HTTP_AUTHORIZATION'];
//     }

//     if ( stripos( $auth_header, 'basic ' ) !== 0 ) {
//         return new WP_REST_Response(
//             array( 'success' => false, 'message' => 'Missing Authorization header' ),
//             401
//         );
//     }

//     $decoded = base64_decode( substr( $auth_header, 6 ) );
//     if ( ! $decoded || strpos( $decoded, ':' ) === false ) {
//         return new WP_REST_Response(
//             array( 'success' => false, 'message' => 'Invalid Authorization header' ),
//             401
//         );
//     }

//     list( $user, $pass ) = explode( ':', $decoded, 2 );

//     if (
//         empty( $settings['onefor_webhook_user'] ) ||
//         empty( $settings['onefor_webhook_pass'] ) ||
//         $user !== $settings['onefor_webhook_user'] ||
//         $pass !== $settings['onefor_webhook_pass']
//     ) {
//         return new WP_REST_Response(
//             array( 'success' => false, 'message' => 'Unauthorized' ),
//             401
//         );
//     }

//     /* -------------------------
//      * JSON PAYLOAD
//      * ------------------------- */
//     $data = json_decode( $request->get_body(), true );

//     if ( ! is_array( $data ) ) {
//         return new WP_REST_Response(
//             array( 'success' => false, 'message' => 'Invalid JSON' ),
//             400
//         );
//     }

//     $order_id   = isset( $data['order_id'] ) ? absint( $data['order_id'] ) : 0;
//     $session_id = isset( $data['session_id'] ) ? sanitize_text_field( $data['session_id'] ) : '';
//     $is_paid    = ! empty( $data['is_paid'] );

//     if ( ! $order_id && ! $session_id ) {
//         return new WP_REST_Response(
//             array( 'success' => false, 'message' => 'Missing order_id or session_id' ),
//             400
//         );
//     }

//     /* -------------------------
//      * FIND ORDER (BOTH MODES)
//      * ------------------------- */
//     if ( $order_id ) {
//         $order = wc_get_order( $order_id );
//     } else {
//         $query = new WC_Order_Query( array(
//             'limit'      => 1,
//             'meta_key'   => '_onefor_session_id',
//             'meta_value' => $session_id,
//         ) );
//         $orders = $query->get_orders();
//         $order  = ! empty( $orders ) ? $orders[0] : false;
//     }

//     if ( ! $order ) {
//         return new WP_REST_Response(
//             array( 'success' => false, 'message' => 'Order not found' ),
//             404
//         );
//     }

//     /* -------------------------
//      * PAYMENT CONFIRMATION
//      * ------------------------- */
//     if ( $is_paid && ! $order->is_paid() ) {
//         if ( $session_id ) {
//             $order->update_meta_data( '_onefor_session_id', $session_id );
//         }

//         $order->payment_complete();
//         $order->add_order_note( 'OneFor payment confirmed via webhook.' );
//         $order->save();
//     }

//     return new WP_REST_Response(
//         array( 'success' => true, 'message' => '' ),
//         200
//     );
// }