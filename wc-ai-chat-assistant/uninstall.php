<?php
/**
 * WooCommerce AI Chat Assistant Uninstall
 *
 * @package WC_AI_Chat_Assistant
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

global $wpdb;

// Delete options.
$wpdb->query( "DELETE FROM {$wpdb->options} WHERE option_name LIKE 'wc_ai_chat_assistant_%';" );

// Delete tables.
$wpdb->query( "DROP TABLE IF EXISTS {$wpdb->prefix}wc_ai_conversations" );
$wpdb->query( "DROP TABLE IF EXISTS {$wpdb->prefix}wc_ai_messages" );
$wpdb->query( "DROP TABLE IF EXISTS {$wpdb->prefix}wc_ai_message_data" );
