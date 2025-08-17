<div class="wrap wc-ai-chat-wrap">
    <h1><?php echo esc_html( get_admin_page_title() ); ?></h1>

    <div class="wc-ai-chat-container">

        <!-- Conversations Sidebar -->
        <div class="wc-ai-chat-sidebar">
            <div class="wc-ai-chat-sidebar-header">
                <h2><?php esc_html_e( 'Conversations', 'wc-ai-chat-assistant' ); ?></h2>
                <button class="button button-primary new-conversation-btn"><?php esc_html_e( 'New Chat', 'wc-ai-chat-assistant' ); ?></button>
            </div>
            <div class="wc-ai-chat-history">
                <!-- Conversation list will be populated here by JavaScript -->
                <p><?php esc_html_e( 'Loading history...', 'wc-ai-chat-assistant' ); ?></p>
            </div>
             <div class="wc-ai-chat-sidebar-footer">
                <a href="<?php echo esc_url(admin_url('admin.php?page=wc-ai-chat-settings')); ?>"><?php esc_html_e( 'Settings', 'wc-ai-chat-assistant' ); ?></a>
            </div>
        </div>

        <!-- Main Chat Area -->
        <div class="wc-ai-chat-main">
            <div class="wc-ai-chat-messages">
                <!-- Messages will be populated here by JavaScript -->
                <div class="welcome-message">
                    <h2><?php esc_html_e( 'WooCommerce AI Chat Assistant', 'wc-ai-chat-assistant' ); ?></h2>
                    <p><?php esc_html_e( 'Ask me anything about your store data!', 'wc-ai-chat-assistant' ); ?></p>
                </div>
            </div>
            <div class="wc-ai-chat-form-container">
                <form id="wc-ai-chat-form">
                    <textarea id="wc-ai-chat-message-input" placeholder="<?php esc_attr_e( 'Type your question here...', 'wc-ai-chat-assistant' ); ?>" rows="3"></textarea>
                    <button type="submit" class="button button-primary" id="wc-ai-chat-submit-btn"><?php esc_html_e( 'Send', 'wc-ai-chat-assistant' ); ?></button>
                </form>
            </div>
        </div>

    </div>
</div>
