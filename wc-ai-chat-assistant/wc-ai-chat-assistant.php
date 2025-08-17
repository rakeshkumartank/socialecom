<?php
/**
 * Plugin Name:         WooCommerce AI Chat Assistant
 * Plugin URI:          https://example.com/
 * Description:         Integrates an OpenAI-powered chat assistant into the WooCommerce admin dashboard to help store admins with their data.
 * Version:             1.0.0
 * Author:              Jules
 * Author URI:          https://example.com/
 * License:             GPL-2.0-or-later
 * License URI:         http://www.gnu.org/licenses/gpl-2.0.txt
 * Text Domain:         wc-ai-chat-assistant
 * Domain Path:         /languages
 *
 * Requires at least: 5.8
 * Requires PHP:      7.4
 * WC requires at least: 6.0
 * WC tested up to: 8.4
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}

// Define plugin constants.
define( 'WC_AI_CHAT_ASSISTANT_VERSION', '1.0.0' );
define( 'WC_AI_CHAT_ASSISTANT_FILE', __FILE__ );
define( 'WC_AI_CHAT_ASSISTANT_PATH', plugin_dir_path( WC_AI_CHAT_ASSISTANT_FILE ) );
define( 'WC_AI_CHAT_ASSISTANT_URL', plugin_dir_url( WC_AI_CHAT_ASSISTANT_FILE ) );

// Include the main plugin class.
require_once WC_AI_CHAT_ASSISTANT_PATH . 'includes/class-wc-ai-chat-assistant.php';

/**
 * The main function to load the plugin.
 *
 * @return \WC_AI_Chat_Assistant|null
 */
function wc_ai_chat_assistant() {
	if ( ! class_exists( 'WooCommerce' ) ) {
		add_action( 'admin_notices', function() {
			?>
			<div class="notice notice-error is-dismissible">
				<p>
					<?php
					esc_html_e( 'WooCommerce AI Chat Assistant requires WooCommerce to be activated to function. Please install and activate WooCommerce.', 'wc-ai-chat-assistant' );
					?>
				</p>
			</div>
			<?php
		} );
		return null;
	}

	return \WC_AI_Chat_Assistant::instance();
}

// Kick off the plugin.
add_action( 'plugins_loaded', 'wc_ai_chat_assistant' );

// Register activation and deactivation hooks.
register_activation_hook( __FILE__, array( 'WC_AI_Chat_Assistant', 'activate' ) );
register_deactivation_hook( __FILE__, array( 'WC_AI_Chat_Assistant', 'deactivate' ) );
