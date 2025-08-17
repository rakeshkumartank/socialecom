<div class="wrap">
	<h1><?php echo esc_html( get_admin_page_title() ); ?></h1>
	<form action="options.php" method="post">
		<?php
		// output security fields for the registered setting "wc_ai_chat_assistant_settings"
		settings_fields( 'wc_ai_chat_assistant_settings' );

		// output the sections and fields for the page "wc_ai_chat_assistant_settings"
		do_settings_sections( 'wc_ai_chat_assistant_settings' );

		// output save settings button
		submit_button( __( 'Save Settings', 'wc-ai-chat-assistant' ) );
		?>
	</form>
</div>
