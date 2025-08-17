<?php
/**
 * Security helper class.
 *
 * @package WC_AI_Chat_Assistant
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}

class WC_AI_Chat_Security {

	/**
	 * The single instance of the class.
	 * @var WC_AI_Chat_Security
	 */
	private static $_instance = null;

	/**
	 * The encryption key.
	 * @var string
	 */
	private $encryption_key;

	/**
	 * The encryption method.
	 * @var string
	 */
	private const ENCRYPTION_METHOD = 'aes-256-cbc';

	/**
	 * Main WC_AI_Chat_Security Instance.
	 */
	public static function instance() {
		if ( is_null( self::$_instance ) ) {
			self::$_instance = new self();
		}
		return self::$_instance;
	}

	/**
	 * Constructor.
	 */
	private function __construct() {
		$this->encryption_key = $this->get_or_create_encryption_key();
	}

	/**
	 * Get the encryption key from the DB or generate a new one.
	 *
	 * @return string The encryption key.
	 */
	private function get_or_create_encryption_key() {
		$key = get_option( 'wc_ai_chat_assistant_encryption_key' );
		if ( ! $key ) {
			$key = openssl_random_pseudo_bytes( 32 );
			update_option( 'wc_ai_chat_assistant_encryption_key', base64_encode( $key ) );
		} else {
			$key = base64_decode( $key );
		}
		// For highest security, developers can be instructed to move this key
		// to wp-config.php as: define('WC_AI_CHAT_ENCRYPTION_KEY', '...');
		if ( defined( 'WC_AI_CHAT_ENCRYPTION_KEY' ) ) {
			$key = WC_AI_CHAT_ENCRYPTION_KEY;
		}
		return $key;
	}

	/**
	 * Encrypt a value.
	 *
	 * @param string $value The value to encrypt.
	 * @return string|false The encrypted string or false on failure.
	 */
	public function encrypt( $value ) {
		$iv_length = openssl_cipher_iv_length( self::ENCRYPTION_METHOD );
		$iv        = openssl_random_pseudo_bytes( $iv_length );
		$encrypted = openssl_encrypt( $value, self::ENCRYPTION_METHOD, $this->encryption_key, 0, $iv );

		if ( false === $encrypted ) {
			return false;
		}

		return base64_encode( $iv . $encrypted );
	}

	/**
	 * Decrypt a value.
	 *
	 * @param string $encrypted_value The value to decrypt.
	 * @return string|false The decrypted string or false on failure.
	 */
	public function decrypt( $encrypted_value ) {
		$decoded = base64_decode( $encrypted_value );
		$iv_length = openssl_cipher_iv_length( self::ENCRYPTION_METHOD );
		$iv        = substr( $decoded, 0, $iv_length );
		$encrypted = substr( $decoded, $iv_length );

		return openssl_decrypt( $encrypted, self::ENCRYPTION_METHOD, $this->encryption_key, 0, $iv );
	}

	/**
	 * Create a nonce.
	 *
	 * @param string $action The nonce action.
	 * @return string The nonce.
	 */
	public function create_nonce( $action = 'wp_rest' ) {
		return wp_create_nonce( $action );
	}

	/**
	 * Verify a nonce.
	 *
	 * @param string $nonce The nonce to verify.
	 * @param string $action The nonce action.
	 * @return bool True if the nonce is valid, false otherwise.
	 */
	public function verify_nonce( $nonce, $action = 'wp_rest' ) {
		return wp_verify_nonce( $nonce, $action );
	}

	/**
	 * Check if the current user has the required capability.
	 *
	 * @param string $capability The capability to check. Defaults to 'manage_woocommerce'.
	 * @return bool True if the user has the capability, false otherwise.
	 */
	public function can_user( $capability = 'manage_woocommerce' ) {
		return current_user_can( $capability );
	}
}
