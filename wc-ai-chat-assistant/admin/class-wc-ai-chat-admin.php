<?php
/**
 * Admin UI class.
 *
 * @package WC_AI_Chat_Assistant
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}

class WC_AI_Chat_Admin {

	/**
	 * The single instance of the class.
	 * @var WC_AI_Chat_Admin
	 */
	private static $_instance = null;

	/**
	 * Main WC_AI_Chat_Admin Instance.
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
		add_action( 'admin_menu', array( $this, 'add_admin_menu' ) );
		add_action( 'admin_init', array( $this, 'register_settings' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_scripts' ) );
	}

	/**
	 * Enqueue scripts and styles.
	 */
	public function enqueue_scripts( $hook ) {
		// Only load on our plugin's pages.
		$pages = array(
			'woocommerce_page_wc-ai-chat',
			'ai-chat_page_wc-ai-chat-settings',
		);
		if ( ! in_array( $hook, $pages, true ) ) {
			// A small correction for submenu pages of a custom parent
			if ( strpos($hook, 'wc-ai-chat') === false) {
				return;
			}
		}

		// Enqueue styles
		wp_enqueue_style( 'wc-ai-chat-admin-css', WC_AI_CHAT_ASSISTANT_URL . 'assets/css/admin.css', array(), WC_AI_CHAT_ASSISTANT_VERSION );

		// Enqueue scripts
		wp_enqueue_script( 'chart-js', 'https://cdn.jsdelivr.net/npm/chart.js', array(), '4.4.1', true );
		wp_enqueue_script( 'wc-ai-chat-admin-js', WC_AI_CHAT_ASSISTANT_URL . 'assets/js/admin.js', array( 'jquery', 'chart-js' ), WC_AI_CHAT_ASSISTANT_VERSION, true );

		// Localize script to pass data
		wp_localize_script(
			'wc-ai-chat-admin-js',
			'wc_ai_chat_params',
			array(
				'api_url' => esc_url_raw( rest_url( 'wc-ai-chat/v1/' ) ),
				'nonce'   => wp_create_nonce( 'wp_rest' ),
				'i18n'    => array(
					'noConversations'  => __( 'No conversations yet.', 'wc-ai-chat-assistant' ),
					'errorLoading'     => __( 'Error loading history.', 'wc-ai-chat-assistant' ),
					'loadingMessages'  => __( 'Loading messages...', 'wc-ai-chat-assistant' ),
					'welcomeTitle'     => __( 'WooCommerce AI Chat Assistant', 'wc-ai-chat-assistant' ),
					'welcomeMessage'   => __( 'Ask me anything about your store data!', 'wc-ai-chat-assistant' ),
					'errorMessage'     => __( 'An unexpected error occurred.', 'wc-ai-chat-assistant' ),
					'errorLoadingMessages' => __( 'Error loading messages.', 'wc-ai-chat-assistant' ),
				),
			)
		);
	}

	/**
	 * Add the admin menu pages.
	 */
	public function add_admin_menu() {
		add_submenu_page(
			'woocommerce',
			__( 'AI Chat Assistant', 'wc-ai-chat-assistant' ),
			__( 'AI Chat', 'wc-ai-chat-assistant' ),
			'manage_woocommerce',
			'wc-ai-chat', // This is our main page slug
			array( $this, 'render_chat_page' )
		);

		add_submenu_page(
			'wc-ai-chat', // Parent slug is the main page slug
			__( 'Settings', 'wc-ai-chat-assistant' ),
			__( 'Settings', 'wc-ai-chat-assistant' ),
			'manage_woocommerce',
			'wc-ai-chat-settings',
			array( $this, 'render_settings_page' )
		);
	}

	/**
	 * Render the main chat page.
	 */
	public function render_chat_page() {
		require_once WC_AI_CHAT_ASSISTANT_PATH . 'admin/views/view-chat-page.php';
	}

	/**
	 * Render the settings page.
	 */
	public function render_settings_page() {
		require_once WC_AI_CHAT_ASSISTANT_PATH . 'admin/views/view-settings-page.php';
	}

	/**
	 * Register plugin settings.
	 */
	public function register_settings() {
		register_setting(
			'wc_ai_chat_assistant_settings',
			'wc_ai_chat_assistant_settings',
			array( $this, 'sanitize_settings' )
		);

		add_settings_section(
			'wc_ai_chat_openai_section',
			__( 'OpenAI API Settings', 'wc-ai-chat-assistant' ),
			'__return_false',
			'wc_ai_chat_assistant_settings'
		);

		add_settings_field(
			'openai_api_key',
			__( 'OpenAI API Key', 'wc-ai-chat-assistant' ),
			array( $this, 'render_api_key_field' ),
			'wc_ai_chat_assistant_settings',
			'wc_ai_chat_openai_section'
		);
	}

	/**
	 * Render the API key field.
	 */
	public function render_api_key_field() {
		$options = get_option( 'wc_ai_chat_assistant_settings', array() );
		$key_value = ! empty( $options['openai_api_key'] ) ? WC_AI_Chat_Security::instance()->decrypt( $options['openai_api_key'] ) : '';
		?>
		<input type="password" name="wc_ai_chat_assistant_settings[openai_api_key]" value="<?php echo esc_attr( $key_value ); ?>" class="regular-text">
		<p class="description"><?php esc_html_e( 'Enter your OpenAI API key. It will be stored encrypted.', 'wc-ai-chat-assistant' ); ?></p>
		<?php
	}

	/**
	 * Sanitize settings.
	 */
	public function sanitize_settings( $input ) {
		$sanitized_input = array();
		$options = get_option( 'wc_ai_chat_assistant_settings' );

		if ( ! empty( $input['openai_api_key'] ) ) {
			$sanitized_input['openai_api_key'] = WC_AI_Chat_Security::instance()->encrypt( sanitize_text_field( $input['openai_api_key'] ) );
		} elseif ( isset( $options['openai_api_key'] ) ) {
			$sanitized_input['openai_api_key'] = $options['openai_api_key'];
		}
		return $sanitized_input;
	}
}
