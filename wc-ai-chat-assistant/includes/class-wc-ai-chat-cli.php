<?php
/**
 * WP-CLI command class.
 *
 * @package WC_AI_Chat_Assistant
 */

if ( ! defined( 'ABSPATH' ) || ! ( defined( 'WP_CLI' ) && WP_CLI ) ) {
	return;
}

class WC_AI_Chat_CLI {

	/**
	 * The single instance of the class.
	 * @var WC_AI_Chat_CLI
	 */
	private static $_instance = null;

	/**
	 * Main WC_AI_Chat_CLI Instance.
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
		WP_CLI::add_command( 'wc-ai-chat', array( $this, 'register_commands' ) );
	}

	/**
	 * Register the CLI subcommands.
	 *
	 * @param array $args
	 * @param array $assoc_args
	 */
	public function register_commands( $args, $assoc_args ) {
		WP_CLI::add_command( 'wc-ai-chat test-api', array( $this, 'test_api' ), array(
			'shortdesc' => 'Tests the connection to the OpenAI API using the saved API key.',
			'synopsis'  => '',
		) );
	}

	/**
	 * WP-CLI command to test the API connection.
	 *
	 * ## EXAMPLES
	 *
	 *     wp wc-ai-chat test-api
	 *
	 */
	public function test_api() {
		WP_CLI::line( 'Testing OpenAI API connection...' );

		// Ensure other classes are loaded
		require_once WC_AI_CHAT_ASSISTANT_PATH . 'includes/class-wc-ai-chat-security.php';
		require_once WC_AI_CHAT_ASSISTANT_PATH . 'includes/class-wc-ai-chat-openai.php';

		$result = WC_AI_Chat_OpenAI::instance()->test_api_connection();

		if ( is_wp_error( $result ) ) {
			WP_CLI::error( 'Test failed: ' . $result->get_error_message() );
		} else {
			WP_CLI::success( 'API connection successful!' );
		}
	}
}
