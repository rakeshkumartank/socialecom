<?php
/**
 * OpenAI service class.
 *
 * @package WC_AI_Chat_Assistant
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}

class WC_AI_Chat_OpenAI {

	/**
	 * The single instance of the class.
	 * @var WC_AI_Chat_OpenAI
	 */
	private static $_instance = null;

	/**
	 * The API key.
	 * @var string
	 */
	private $api_key;

	/**
	 * The API model.
	 * @var string
	 */
	private $model;

	/**
	 * Main WC_AI_Chat_OpenAI Instance.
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
		// We'll get settings from the options table, which will be saved by the Admin class later.
		$options = get_option( 'wc_ai_chat_assistant_settings', array() );
		$this->api_key = ! empty( $options['openai_api_key'] ) ? WC_AI_Chat_Security::instance()->decrypt( $options['openai_api_key'] ) : '';
		$this->model   = ! empty( $options['openai_model'] ) ? $options['openai_model'] : 'gpt-3.5-turbo';
	}

	/**
	 * Generate a response from OpenAI.
	 *
	 * @param array $messages The conversation messages array.
	 * @return string|WP_Error The response text or a WP_Error on failure.
	 */
	public function generate_response( $messages ) {
		if ( empty( $this->api_key ) ) {
			return new WP_Error( 'api_key_missing', __( 'OpenAI API key is not set.', 'wc-ai-chat-assistant' ) );
		}

		$api_url = 'https://api.openai.com/v1/chat/completions';

		$headers = array(
			'Authorization' => 'Bearer ' . $this->api_key,
			'Content-Type'  => 'application/json',
		);

		$body = array(
			'model'    => $this->model,
			'messages' => $messages,
		);

		$response = wp_remote_post(
			$api_url,
			array(
				'headers' => $headers,
				'body'    => json_encode( $body ),
				'timeout' => 60, // seconds
			)
		);

		if ( is_wp_error( $response ) ) {
			return $response;
		}

		$response_code = wp_remote_retrieve_response_code( $response );
		$response_body = wp_remote_retrieve_body( $response );
		$result        = json_decode( $response_body, true );

		if ( 200 !== $response_code ) {
			$error_message = isset( $result['error']['message'] ) ? $result['error']['message'] : __( 'Unknown API error.', 'wc-ai-chat-assistant' );
			return new WP_Error( 'api_error', $error_message );
		}

		return $result['choices'][0]['message']['content'];
	}

	/**
	 * Test the API connection.
	 *
	 * @return bool|WP_Error True on success, WP_Error on failure.
	 */
	public function test_api_connection() {
		if ( empty( $this->api_key ) ) {
			return new WP_Error( 'api_key_missing', __( 'OpenAI API key is not set.', 'wc-ai-chat-assistant' ) );
		}

		$api_url = 'https://api.openai.com/v1/models';
		$headers = array( 'Authorization' => 'Bearer ' . $this->api_key );
		$response = wp_remote_get( $api_url, array( 'headers' => $headers ) );

		if ( is_wp_error( $response ) ) {
			return $response;
		}

		if ( 200 !== wp_remote_retrieve_response_code( $response ) ) {
			return new WP_Error( 'api_error', __( 'Invalid API key or connection issue.', 'wc-ai-chat-assistant' ) );
		}

		return true;
	}

	// Placeholder for token estimation logic.
	public function estimate_tokens( $text ) {
		// A simple approximation: 1 token ~= 4 chars in English
		return round( strlen( $text ) / 4 );
	}
}
