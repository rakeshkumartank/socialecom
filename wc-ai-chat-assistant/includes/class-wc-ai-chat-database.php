<?php
/**
 * Database handler class.
 *
 * @package WC_AI_Chat_Assistant
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}

class WC_AI_Chat_Database {

	/**
	 * The single instance of the class.
	 * @var WC_AI_Chat_Database
	 */
	private static $_instance = null;

	/**
	 * Table names.
	 * @var array
	 */
	public $tables;

	/**
	 * Main WC_AI_Chat_Database Instance.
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
		global $wpdb;
		$this->tables = array(
			'conversations' => $wpdb->prefix . 'wc_ai_conversations',
			'messages'      => $wpdb->prefix . 'wc_ai_messages',
			'message_data'  => $wpdb->prefix . 'wc_ai_message_data',
		);
	}

	/**
	 * Create the database tables.
	 */
	public function create_tables() {
		global $wpdb;

		$charset_collate = $wpdb->get_charset_collate();
		require_once ABSPATH . 'wp-admin/includes/upgrade.php';

		$sql = "
		CREATE TABLE {$this->tables['conversations']} (
			conversation_id BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
			user_id BIGINT(20) UNSIGNED NOT NULL,
			title VARCHAR(255) NOT NULL,
			created_at DATETIME NOT NULL DEFAULT '0000-00-00 00:00:00',
			updated_at DATETIME NOT NULL DEFAULT '0000-00-00 00:00:00',
			PRIMARY KEY (conversation_id),
			KEY user_id (user_id)
		) $charset_collate;

		CREATE TABLE {$this->tables['messages']} (
			message_id BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
			conversation_id BIGINT(20) UNSIGNED NOT NULL,
			sender ENUM('user', 'assistant') NOT NULL,
			content TEXT NOT NULL,
			created_at DATETIME NOT NULL DEFAULT '0000-00-00 00:00:00',
			PRIMARY KEY (message_id),
			KEY conversation_id (conversation_id)
		) $charset_collate;

		CREATE TABLE {$this->tables['message_data']} (
			data_id BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
			message_id BIGINT(20) UNSIGNED NOT NULL,
			data_key VARCHAR(255) NOT NULL,
			data_value LONGTEXT NOT NULL,
			PRIMARY KEY (data_id),
			KEY message_id (message_id)
		) $charset_collate;
		";

		dbDelta( $sql );
	}

	/**
	 * Create a new conversation.
	 *
	 * @param int $user_id The user ID.
	 * @param string $title The conversation title.
	 * @return int|false The new conversation ID or false on failure.
	 */
	public function create_conversation( $user_id, $title ) {
		global $wpdb;
		$result = $wpdb->insert(
			$this->tables['conversations'],
			array(
				'user_id'    => $user_id,
				'title'      => $title,
				'created_at' => current_time( 'mysql' ),
				'updated_at' => current_time( 'mysql' ),
			),
			array( '%d', '%s', '%s', '%s' )
		);
		return $result ? $wpdb->insert_id : false;
	}

	/**
	 * Add a message to a conversation.
	 *
	 * @param int    $conversation_id The conversation ID.
	 * @param string $sender          'user' or 'assistant'.
	 * @param string $content         The message content.
	 * @return int|false The new message ID or false on failure.
	 */
	public function add_message( $conversation_id, $sender, $content ) {
		global $wpdb;
		$wpdb->insert(
			$this->tables['messages'],
			array(
				'conversation_id' => $conversation_id,
				'sender'          => $sender,
				'content'         => $content,
				'created_at'      => current_time( 'mysql' ),
			),
			array( '%d', '%s', '%s', '%s' )
		);
		// Also update the conversation's updated_at timestamp.
		$wpdb->update(
			$this->tables['conversations'],
			array( 'updated_at' => current_time( 'mysql' ) ),
			array( 'conversation_id' => $conversation_id ),
			array( '%s' ),
			array( '%d' )
		);
		return $wpdb->insert_id;
	}

	/**
	 * Get conversations for a user.
	 *
	 * @param int $user_id The user ID.
	 * @return array An array of conversation objects.
	 */
	public function get_conversations( $user_id ) {
		global $wpdb;
		return $wpdb->get_results(
			$wpdb->prepare(
				"SELECT * FROM {$this->tables['conversations']} WHERE user_id = %d ORDER BY updated_at DESC",
				$user_id
			)
		);
	}

	/**
	 * Get messages for a conversation.
	 *
	 * @param int $conversation_id The conversation ID.
	 * @return array An array of message objects.
	 */
	public function get_messages( $conversation_id ) {
		global $wpdb;
		return $wpdb->get_results(
			$wpdb->prepare(
				"SELECT * FROM {$this->tables['messages']} WHERE conversation_id = %d ORDER BY created_at ASC",
				$conversation_id
			)
		);
	}

	/**
	 * Delete a conversation and its messages.
	 *
	 * @param int $conversation_id The conversation ID.
	 * @param int $user_id The user ID to verify ownership.
	 * @return bool True on success, false on failure.
	 */
	public function delete_conversation( $conversation_id, $user_id ) {
		global $wpdb;
		// First, verify the user owns this conversation.
		$owner = $wpdb->get_var(
			$wpdb->prepare(
				"SELECT user_id FROM {$this->tables['conversations']} WHERE conversation_id = %d",
				$conversation_id
			)
		);

		if ( (int) $owner !== $user_id ) {
			return false; // User does not own this conversation.
		}

		// Delete messages from the conversation.
		$wpdb->delete( $this->tables['messages'], array( 'conversation_id' => $conversation_id ), array( '%d' ) );

		// Delete the conversation itself.
		$wpdb->delete( $this->tables['conversations'], array( 'conversation_id' => $conversation_id ), array( '%d' ) );

		return true;
	}
}
