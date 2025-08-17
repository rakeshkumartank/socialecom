<?php
/**
 * REST API controller class.
 *
 * @package WC_AI_Chat_Assistant
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}

class WC_AI_Chat_API {

	/**
	 * The single instance of the class.
	 * @var WC_AI_Chat_API
	 */
	private static $_instance = null;

	/**
	 * The namespace for our REST API.
	 * @var string
	 */
	protected $namespace = 'wc-ai-chat/v1';

	/**
	 * Main WC_AI_Chat_API Instance.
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
		add_action( 'rest_api_init', array( $this, 'register_routes' ) );
	}

	/**
	 * Register the REST API routes.
	 */
	public function register_routes() {
		// Endpoint for processing a chat message
		register_rest_route(
			$this->namespace,
			'/chat',
			array(
				'methods'             => WP_REST_Server::CREATABLE,
				'callback'            => array( $this, 'process_chat_message' ),
				'permission_callback' => array( $this, 'permissions_check' ),
				'args'                => array(
					'message'         => array(
						'required'          => true,
						'type'              => 'string',
						'sanitize_callback' => 'sanitize_textarea_field',
					),
					'conversation_id' => array(
						'required'          => false,
						'type'              => 'integer',
						'sanitize_callback' => 'absint',
					),
				),
			)
		);

		// Other endpoints for conversations will be added here.
		register_rest_route(
			$this->namespace,
			'/conversations',
			array(
				'methods'             => WP_REST_Server::READABLE,
				'callback'            => array( $this, 'get_conversations' ),
				'permission_callback' => array( $this, 'permissions_check' ),
			)
		);

		register_rest_route(
			$this->namespace,
			'/conversations/(?P<id>\d+)',
			array(
				array(
					'methods'             => WP_REST_Server::READABLE,
					'callback'            => array( $this, 'get_conversation_messages' ),
					'permission_callback' => array( $this, 'permissions_check' ),
				),
				array(
					'methods'             => WP_REST_Server::DELETABLE,
					'callback'            => array( $this, 'delete_conversation' ),
					'permission_callback' => array( $this, 'permissions_check' ),
				),
			)
		);
	}

	/**
	 * Check if the user has permission to access the endpoint.
	 *
	 * @return bool
	 */
	public function permissions_check() {
		return WC_AI_Chat_Security::instance()->can_user( 'manage_woocommerce' );
	}

	/**
	 * Process a chat message.
	 *
	 * @param WP_REST_Request $request The REST request object.
	 * @return WP_REST_Response
	 */
	public function process_chat_message( WP_REST_Request $request ) {
		$user_id         = get_current_user_id();
		$message         = $request->get_param( 'message' );
		$conversation_id = $request->get_param( 'conversation_id' );
		$db              = WC_AI_Chat_Database::instance();

		// If no conversation ID, create a new one.
		if ( empty( $conversation_id ) ) {
			// Create a title from the first few words of the message.
			$title           = wp_trim_words( $message, 6, '...' );
			$conversation_id = $db->create_conversation( $user_id, $title );
			if ( ! $conversation_id ) {
				return new WP_REST_Response( array( 'success' => false, 'message' => 'Could not create conversation.' ), 500 );
			}
		}

		// Save the user's message.
		$db->add_message( $conversation_id, 'user', $message );

		// Prepare messages for OpenAI. We need to send the history for context.
		$history_messages = $db->get_messages( $conversation_id );
		$openai_messages = array();
		// System prompt can be added here later for more control.
		// $openai_messages[] = ['role' => 'system', 'content' => 'You are a helpful WooCommerce assistant.'];
		foreach ( $history_messages as $msg ) {
			$openai_messages[] = array(
				'role'    => $msg->sender,
				'content' => $msg->content,
			);
		}

		// Call OpenAI.
		$openai_response = WC_AI_Chat_OpenAI::instance()->generate_response( $openai_messages );

		if ( is_wp_error( $openai_response ) ) {
			return new WP_REST_Response( array( 'success' => false, 'message' => $openai_response->get_error_message() ), 500 );
		}

		// Save the assistant's response.
		$db->add_message( $conversation_id, 'assistant', $openai_response );

		return new WP_REST_Response(
			array(
				'success'         => true,
				'message'         => $openai_response,
				'conversation_id' => $conversation_id,
			),
			200
		);
	}

	/**
	 * Get all conversations for the current user.
	 *
	 * @param WP_REST_Request $request The REST request object.
	 * @return WP_REST_Response
	 */
	public function get_conversations( WP_REST_Request $request ) {
		$user_id = get_current_user_id();
		$conversations = WC_AI_Chat_Database::instance()->get_conversations( $user_id );
		return new WP_REST_Response( $conversations, 200 );
	}

	/**
	 * Get messages for a specific conversation.
	 *
	 * @param WP_REST_Request $request The REST request object.
	 * @return WP_REST_Response
	 */
	public function get_conversation_messages( WP_REST_Request $request ) {
		$conversation_id = (int) $request['id'];
		// A proper permission check should also verify the user owns this conversation.
		$messages = WC_AI_Chat_Database::instance()->get_messages( $conversation_id );
		return new WP_REST_Response( $messages, 200 );
	}

	/**
	 * Delete a conversation.
	 *
	 * @param WP_REST_Request $request The REST request object.
	 * @return WP_REST_Response
	 */
	public function delete_conversation( WP_REST_Request $request ) {
		$conversation_id = (int) $request['id'];
		$user_id = get_current_user_id();
		$deleted = WC_AI_Chat_Database::instance()->delete_conversation( $conversation_id, $user_id );

		if ( ! $deleted ) {
			return new WP_REST_Response( array( 'success' => false, 'message' => 'Could not delete conversation or permission denied.' ), 403 );
		}

		return new WP_REST_Response( array( 'success' => true ), 200 );
	}
}
