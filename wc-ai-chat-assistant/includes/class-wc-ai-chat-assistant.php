<?php
/**
 * Main plugin class.
 *
 * @package WC_AI_Chat_Assistant
 */

// We are not using namespaces here to simplify manual includes.
if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}

class WC_AI_Chat_Assistant {

	/**
	 * The single instance of the class.
	 * @var WC_AI_Chat_Assistant
	 */
	private static $_instance = null;

	/**
	 * Main WC_AI_Chat_Assistant Instance.
	 */
	public static function instance() {
		if ( is_null( self::$_instance ) ) {
			self::$_instance = new self();
		}
		return self::$_instance;
	}

	/**
	 * Cloning is forbidden.
	 */
	public function __clone() {
		_doing_it_wrong( __FUNCTION__, esc_html__( 'Cloning is forbidden.', 'wc-ai-chat-assistant' ), '1.0.0' );
	}

	/**
	 * Unserializing instances of this class is forbidden.
	 */
	public function __wakeup() {
		_doing_it_wrong( __FUNCTION__, esc_html__( 'Unserializing instances of this class is forbidden.', 'wc-ai-chat-assistant' ), '1.0.0' );
	}

	/**
	 * Constructor.
	 */
	private function __construct() {
		$this->includes();
		$this->init_hooks();
		$this->init_classes();
		$this->init_cli();
	}

	/**
	 * Include required files.
	 */
	private function includes() {
		require_once WC_AI_CHAT_ASSISTANT_PATH . 'includes/class-wc-ai-chat-database.php';
		require_once WC_AI_CHAT_ASSISTANT_PATH . 'includes/class-wc-ai-chat-security.php';
		require_once WC_AI_CHAT_ASSISTANT_PATH . 'includes/class-wc-ai-chat-openai.php';
		require_once WC_AI_CHAT_ASSISTANT_PATH . 'includes/class-wc-ai-chat-api.php';
		require_once WC_AI_CHAT_ASSISTANT_PATH . 'admin/class-wc-ai-chat-admin.php';
		require_once WC_AI_CHAT_ASSISTANT_PATH . 'admin/class-wc-ai-chat-widget.php';

		if ( defined( 'WP_CLI' ) && WP_CLI ) {
			require_once WC_AI_CHAT_ASSISTANT_PATH . 'includes/class-wc-ai-chat-cli.php';
		}
	}

	/**
	 * Initialize classes.
	 */
	private function init_classes() {
		WC_AI_Chat_Database::instance();
		WC_AI_Chat_Security::instance();
		WC_AI_Chat_OpenAI::instance();
		WC_AI_Chat_API::instance();
		WC_AI_Chat_Admin::instance();
		WC_AI_Chat_Widget::instance();
	}

	/**
	 * Initialize CLI commands.
	 */
	private function init_cli() {
		if ( defined( 'WP_CLI' ) && WP_CLI ) {
			WC_AI_Chat_CLI::instance();
		}
	}

	/**
	 * Initialize hooks.
	 */
	private function init_hooks() {
		add_action( 'init', array( $this, 'load_textdomain' ) );
	}

	/**
	 * Load plugin textdomain.
	 */
	public function load_textdomain() {
		load_plugin_textdomain( 'wc-ai-chat-assistant', false, dirname( plugin_basename( WC_AI_CHAT_ASSISTANT_FILE ) ) . '/languages/' );
	}

	/**
	 * Plugin activation hook.
	 */
	public static function activate() {
		// Since this is a static method, we need to ensure the DB class is loaded.
		require_once WC_AI_CHAT_ASSISTANT_PATH . 'includes/class-wc-ai-chat-database.php';

		// Get the database instance and create tables.
		$database = WC_AI_Chat_Database::instance();
		$database->create_tables();

		// Set a transient for admin notices or other post-activation logic.
		set_transient( 'wc_ai_chat_assistant_activated', true, 30 );
	}

	/**
	 * Plugin deactivation hook.
	 */
	public static function deactivate() {
		// Placeholder.
	}
}
