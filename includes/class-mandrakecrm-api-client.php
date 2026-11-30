<?php
/**
 * MandrakeCRM API Client
 *
 * Handles communication with MandrakeCRM services.
 *
 * @package    MandrakeCRM
 * @subpackage MandrakeCRM/includes
 * @author     MandrakeCRM <hello@mandrakecrm.com>
 * @copyright  2024-2026 MandrakeCRM
 * @license    GPL-2.0-or-later
 * @link       https://www.mandrakecrm.com
 * @since      2.0.0
 */

defined( 'ABSPATH' ) || exit;

/**
 * API Client class.
 *
 * @since 2.0.0
 */
class MandrakeCRM_API_Client {

	/**
	 * Get the configured API token.
	 *
	 * @since 2.0.0
	 * @return string The API token.
	 */
	public static function get_token() {
		return get_option( 'mandrakecrm_token', '' );
	}

	/**
	 * Headers for a call to the MandrakeCRM API: the given ones plus x-region.
	 *
	 * The API runs in the region closest to the caller unless x-region names one. Its database is in
	 * sa-east-1, so a store whose server is far from it (e.g. in Virginia) paid every database query of
	 * the call across the continent: the transactional email took ~5 s and sometimes hit the plugin's
	 * 15 s timeout. MANDRAKECRM_API_REGION (default sa-east-1, can be defined in wp-config.php) sets the
	 * region; empty sends no header. Only lowercase letters, digits and hyphens are kept.
	 *
	 * @since 3.31
	 * @param array $headers Request headers.
	 * @return array Headers with x-region.
	 */
	public static function api_headers( array $headers ) {
		$region = defined( 'MANDRAKECRM_API_REGION' ) ? preg_replace( '/[^a-z0-9-]/', '', strtolower( (string) MANDRAKECRM_API_REGION ) ) : '';
		if ( '' !== $region ) {
			$headers['x-region'] = $region;
		}

		return $headers;
	}

	/**
	 * Verify if the token is valid.
	 *
	 * @since 2.0.0
	 * @param string $token Optional. Token to verify. Default null uses stored token.
	 * @return array Result with valid status and store info.
	 */
	public static function verify_token( $token = null ) {
		if ( null === $token ) {
			$token = self::get_token();
		}

		if ( empty( $token ) ) {
			return array(
				'valid' => false,
				'error' => 'Token is empty',
			);
		}

		$response = wp_remote_get(
			MANDRAKECRM_API_BASE . '/store-plugin-status?token=' . urlencode( $token ),
			array(
				'timeout' => 15,
				'headers' => self::api_headers(
					array(
						'Content-Type' => 'application/json',
						'Origin'       => home_url(),
					)
				),
			)
		);

		if ( is_wp_error( $response ) ) {
			return array(
				'valid' => false,
				'error' => $response->get_error_message(),
			);
		}

		$code = wp_remote_retrieve_response_code( $response );
		$body = json_decode( wp_remote_retrieve_body( $response ), true );

		if ( 200 !== $code || empty( $body ) ) {
			return array(
				'valid' => false,
				'error' => 'Invalid response from server',
			);
		}

		if ( ! empty( $body['valid'] ) && class_exists( 'MandrakeCRM_Checkout' ) ) {
			MandrakeCRM_Checkout::update_store_name( $body );
		}

		return $body;
	}

	/**
	 * Sync plugin status with MandrakeCRM.
	 *
	 * @since 2.0.0
	 * @return bool True on success, false on failure.
	 */
	public static function sync_status() {
		$token = self::get_token();

		if ( empty( $token ) ) {
			return false;
		}

		// Resolve WooCommerce my-account URLs so the backend can build customer-facing links
		// honoring the merchant's localized/customized slugs (e.g. /minha-conta/pedidos/).
		$myaccount_url = '';
		$orders_url    = '';
		if ( function_exists( 'wc_get_page_permalink' ) ) {
			$myaccount_url = (string) wc_get_page_permalink( 'myaccount' );
		}
		if ( function_exists( 'wc_get_account_endpoint_url' ) ) {
			$orders_url = (string) wc_get_account_endpoint_url( 'orders' );
		}

		$payload = array(
			'token'          => $token,
			'action'         => 'heartbeat',
			'plugin_version' => MANDRAKECRM_VERSION,
			'wp_version'     => get_bloginfo( 'version' ),
			'wc_version'     => defined( 'WC_VERSION' ) ? WC_VERSION : null,
			'php_version'    => PHP_VERSION,
			'site_url'       => home_url(),
			'features'       => array(
				'transactional_emails' => get_option( 'mandrakecrm_transactional_emails', '0' ) === '1',
				'widget_leads'         => get_option( 'mandrakecrm_widget_option', '0' ) === '1',
				'utm_tracking'         => true,
				'marketing_optin'      => true,
				'abandoned_cart'       => get_option( 'mandrakecrm_abandoned_cart', '0' ) === '1',
				'whatsapp_optin'       => get_option( 'mandrakecrm_whatsapp_optin', '1' ) === '1',
				'agent_cart'           => true, // 3.28: signed cart links (?mandrake_cart=).
				'agent_quote'          => true, // 3.29: signed Store API quotes (X-Mandrake-Agent) are not abandoned carts.
				'agent_shipping_quote' => true, // 3.29: signed shipping quote endpoint (POST mandrakecrm/v1/agent/shipping-quote).
				'agent_identity'       => true, // 3.30: signed identity of the logged-in customer (GET mandrakecrm/v1/agent/identity).
				'agent_cart_add'       => true, // 3.30: signed cart links can add to the cart ("m":"add") instead of replacing it.
				'merlin_site'          => true, // 3.30: chat reference cookie saved on the order; widget.js cached per plugin version.
				'store_settings_push'  => true, // 3.32: signed settings notice (POST mandrakecrm/v1/settings) and checkout consent proof metas.
				'cashback_identity'    => true, // 3.34: signed identity of the logged-in customer for the cashback balance (GET mandrakecrm/v1/cashback/identity).
			),
			'account_urls'   => array(
				'myaccount' => $myaccount_url,
				'orders'    => $orders_url,
			),
		);

		$response = wp_remote_post(
			MANDRAKECRM_API_BASE . '/store-plugin-status',
			array(
				'timeout' => 15,
				'headers' => self::api_headers(
					array(
						'Content-Type' => 'application/json',
						'Origin'       => home_url(),
					)
				),
				'body'    => wp_json_encode( $payload ),
			)
		);

		if ( is_wp_error( $response ) ) {
			return false;
		}

		$code = wp_remote_retrieve_response_code( $response );
		$body = json_decode( wp_remote_retrieve_body( $response ), true );

		// Validate HTTP status code
		if ( 200 !== $code ) {
			return false;
		}

		// CRITICAL: Validate response.success in body (not just HTTP 200)
		if ( empty( $body ) || ! isset( $body['success'] ) || true !== $body['success'] ) {
			return false;
		}

		if ( class_exists( 'MandrakeCRM_Checkout' ) ) {
			MandrakeCRM_Checkout::update_store_name( $body );
		}

		return true;
	}

	/**
	 * Notify MandrakeCRM of plugin deactivation.
	 *
	 * @since 2.0.0
	 * @return bool True on success, false on failure.
	 */
	public static function notify_deactivation() {
		$token = self::get_token();

		if ( empty( $token ) ) {
			return false;
		}

		$payload = array(
			'token'  => $token,
			'action' => 'deactivate',
		);

		$response = wp_remote_post(
			MANDRAKECRM_API_BASE . '/store-plugin-status',
			array(
				'timeout' => 5,
				'headers' => self::api_headers(
					array(
						'Content-Type' => 'application/json',
						'Origin'       => home_url(),
					)
				),
				'body'    => wp_json_encode( $payload ),
			)
		);

		if ( is_wp_error( $response ) ) {
			return false;
		}

		$code = wp_remote_retrieve_response_code( $response );
		$body = json_decode( wp_remote_retrieve_body( $response ), true );

		// Validate HTTP status code
		if ( 200 !== $code ) {
			return false;
		}

		// CRITICAL: Validate response.success in body
		if ( empty( $body ) || ! isset( $body['success'] ) || true !== $body['success'] ) {
			return false;
		}

		return true;
	}

	/**
	 * Notify MandrakeCRM of integration disconnection.
	 *
	 * @since 2.0.0
	 * @return bool True on success, false on failure.
	 */
	public static function notify_disconnection() {
		$token = self::get_token();

		if ( empty( $token ) ) {
			return false;
		}

		$payload = array(
			'token'  => $token,
			'action' => 'disconnect',
		);

		$response = wp_remote_post(
			MANDRAKECRM_API_BASE . '/store-plugin-status',
			array(
				'timeout' => 5,
				'headers' => self::api_headers(
					array(
						'Content-Type' => 'application/json',
						'Origin'       => home_url(),
					)
				),
				'body'    => wp_json_encode( $payload ),
			)
		);

		if ( is_wp_error( $response ) ) {
			return false;
		}

		$code = wp_remote_retrieve_response_code( $response );
		$body = json_decode( wp_remote_retrieve_body( $response ), true );

		// Validate HTTP status code
		if ( 200 !== $code ) {
			return false;
		}

		// CRITICAL: Validate response.success in body
		if ( empty( $body ) || ! isset( $body['success'] ) || true !== $body['success'] ) {
			return false;
		}

		return true;
	}

	/**
	 * Send transactional email via MandrakeCRM.
	 *
	 * @since 2.0.0
	 * @param string $email_type Email type identifier.
	 * @param string $recipient  Recipient email address.
	 * @param string $name       Recipient name.
	 * @param array  $data       Additional email data.
	 * @return bool True on success, false on failure.
	 */
	public static function send_email( $email_type, $recipient, $name, $data = array() ) {
		$result = self::send_email_result( $email_type, $recipient, $name, $data );

		return $result['success'];
	}

	/**
	 * Send transactional email via MandrakeCRM and return what the API answered.
	 *
	 * Success means HTTP 200 and body.success === true; a duplicate the API did not send again
	 * (body.suppressed) is a success too. Anything else is a failure with a code: the API's own
	 * error code (e.g. CONFIG_DISABLED when the store turned the email off in MandrakeCRM), or
	 * NO_TOKEN, HTTP_ERROR (WP_Error, e.g. a timeout), HTTP_<status> or INVALID_RESPONSE.
	 *
	 * @since 3.27
	 * @param string $email_type Email type identifier.
	 * @param string $recipient  Recipient email address.
	 * @param string $name       Recipient name.
	 * @param array  $data       Additional email data.
	 * @return array {
	 *     @type bool   $success    Whether MandrakeCRM took the email (sent or already sent).
	 *     @type bool   $suppressed Whether it was a duplicate MandrakeCRM did not send again.
	 *     @type string $code       Error code ('' on success).
	 *     @type int    $http_code  HTTP status (0 when the request failed).
	 * }
	 */
	public static function send_email_result( $email_type, $recipient, $name, $data = array() ) {
		$result = array(
			'success'    => false,
			'suppressed' => false,
			'code'       => '',
			'http_code'  => 0,
		);

		$token = self::get_token();

		if ( empty( $token ) ) {
			$result['code'] = 'NO_TOKEN';
			return $result;
		}

		$payload = array_merge(
			array(
				'token' => $token,
				'type'  => $email_type,
				'email' => $recipient,
				'name'  => $name,
			),
			$data
		);

		$response = wp_remote_post(
			MANDRAKECRM_API_BASE . '/store-send-transactional',
			array(
				'timeout' => 15,
				'headers' => self::api_headers(
					array(
						'Content-Type'  => 'application/json',
						'Authorization' => 'Bearer eyJhbGciOiJIUzI1NiIsInR5cCI6IkpXVCJ9.eyJpc3MiOiJzdXBhYmFzZSIsInJlZiI6InB6ampmZWNua2lhYW5pd3RseWRyIiwicm9sZSI6ImFub24iLCJpYXQiOjE3NTIyODkxMDYsImV4cCI6MjA2Nzg2NTEwNn0.C8fNmSEvZ1RTtfeVnXwPZLQzE9NRNMa5dbdo0mtfFso',
						'Origin'        => home_url(),
					)
				),
				'body'    => wp_json_encode( $payload ),
			)
		);

		if ( is_wp_error( $response ) ) {
			$result['code'] = 'HTTP_ERROR';
			return $result;
		}

		$code = (int) wp_remote_retrieve_response_code( $response );
		$body = json_decode( wp_remote_retrieve_body( $response ), true );

		$result['http_code'] = $code;

		// The API also explains errors sent with another status (e.g. 403 ORIGIN_MISMATCH).
		$api_code = ( is_array( $body ) && isset( $body['error']['code'] ) && is_string( $body['error']['code'] ) )
			? $body['error']['code']
			: '';

		// Validate HTTP status code
		if ( 200 !== $code ) {
			$result['code'] = '' !== $api_code ? $api_code : 'HTTP_' . $code;
			return $result;
		}

		// CRITICAL: Validate response.success in body (not just HTTP 200)
		if ( empty( $body ) || ! is_array( $body ) || ! isset( $body['success'] ) || true !== $body['success'] ) {
			$result['code'] = '' !== $api_code ? $api_code : 'INVALID_RESPONSE';
			return $result;
		}

		$result['success']    = true;
		$result['suppressed'] = ! empty( $body['suppressed'] );

		// 3.37: MandrakeCRM answered, so the connection works: the "API Connection Issue" notice counts
		// failures in a row (MandrakeCRM_Emails::record_api_failure()), not every failure of the week, and
		// it goes away by itself once the API answers again.
		if ( false !== get_transient( 'mandrakecrm_email_failures' ) ) {
			delete_transient( 'mandrakecrm_email_failures' );
			delete_transient( 'mandrakecrm_show_api_failure_notice' );
		}

		return $result;
	}
}
