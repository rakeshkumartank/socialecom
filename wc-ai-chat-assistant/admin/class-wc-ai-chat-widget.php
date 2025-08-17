<?php
/**
 * Dashboard Widget class.
 *
 * @package WC_AI_Chat_Assistant
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}

class WC_AI_Chat_Widget {

	/**
	 * The single instance of the class.
	 * @var WC_AI_Chat_Widget
	 */
	private static $_instance = null;

	/**
	 * Main WC_AI_Chat_Widget Instance.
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
		add_action( 'wp_dashboard_setup', array( $this, 'register_widget' ) );
	}

	/**
	 * Register the dashboard widget.
	 */
	public function register_widget() {
		// First, check if the user wants the widget enabled.
		// We'll add this setting later. For now, we assume it's on.
		wp_add_dashboard_widget(
			'wc_ai_chat_dashboard_widget',
			__( 'WooCommerce AI Assistant', 'wc-ai-chat-assistant' ),
			array( $this, 'render_widget_content' )
		);
	}

	/**
	 * Render the widget content.
	 */
	public function render_widget_content() {
		$stats = $this->get_today_stats();
		?>
		<div class="wc-ai-chat-widget">
			<h4><?php esc_html_e( "Today's Stats", 'wc-ai-chat-assistant' ); ?></h4>
			<div class="wc-ai-chat-widget-stats">
				<p><strong><?php esc_html_e( 'Net Sales:', 'wc-ai-chat-assistant' ); ?></strong> <?php echo wp_kses_post( wc_price( $stats['sales'] ) ); ?></p>
				<p><strong><?php esc_html_e( 'Orders:', 'wc-ai-chat-assistant' ); ?></strong> <?php echo esc_html( $stats['orders'] ); ?></p>
			</div>
			<hr>
			<h4><?php esc_html_e( 'Ask a quick question', 'wc-ai-chat-assistant' ); ?></h4>
			<form action="<?php echo esc_url( admin_url( 'admin.php' ) ); ?>" method="get">
				<input type="hidden" name="page" value="wc-ai-chat">
				<textarea name="question" style="width: 100%;" rows="3" placeholder="<?php esc_attr_e( 'e.g., How many products are out of stock?', 'wc-ai-chat-assistant' ); ?>"></textarea>
				<button type="submit" class="button button-primary" style="margin-top: 5px;"><?php esc_html_e( 'Go to AI Chat', 'wc-ai-chat-assistant' ); ?></button>
			</form>
		</div>
		<?php
	}

	/**
	 * Get today's sales and order count.
	 *
	 * @return array
	 */
	private function get_today_stats() {
		$today = gmdate( 'Y-m-d' );
		$orders = wc_get_orders(
			array(
				'date_created' => $today,
				'status'       => array( 'wc-completed', 'wc-processing', 'wc-on-hold' ),
				'limit'        => -1,
			)
		);

		$total_sales = 0;
		$order_count = count( $orders );

		foreach ( $orders as $order ) {
			$total_sales += $order->get_total();
		}

		return array(
			'sales'  => $total_sales,
			'orders' => $order_count,
		);
	}
}
