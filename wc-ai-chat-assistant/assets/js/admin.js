jQuery(document).ready(function ($) {
    'use strict';

    // App state
    let currentConversationId = null;
    let isLoading = false;

    // Selectors
    const historyContainer = $('.wc-ai-chat-history');
    const messagesContainer = $('.wc-ai-chat-messages');
    const chatForm = $('#wc-ai-chat-form');
    const messageInput = $('#wc-ai-chat-message-input');
    const newConversationBtn = $('.new-conversation-btn');

    /**
     * Renders the list of conversations in the sidebar.
     * @param {array} conversations - Array of conversation objects.
     */
    function renderConversations(conversations) {
        const list = $('<ul></ul>');
        if (conversations && conversations.length > 0) {
            conversations.forEach(convo => {
                const item = $(`<li data-id="${convo.conversation_id}">${escapeHtml(convo.title)}</li>`);
                if (convo.conversation_id == currentConversationId) {
                    item.addClass('active');
                }
                list.append(item);
            });
        } else {
            list.append(`<li>${wc_ai_chat_params.i18n.noConversations}</li>`);
        }
        historyContainer.html(list);
    }

    /**
     * Loads conversations from the API and renders them.
     */
    function loadConversations() {
        $.ajax({
            url: wc_ai_chat_params.api_url + 'conversations',
            method: 'GET',
            beforeSend: function (xhr) {
                xhr.setRequestHeader('X-WP-Nonce', wc_ai_chat_params.nonce);
            },
            success: function (response) {
                renderConversations(response);
            },
            error: function (err) {
                console.error('Error loading conversations:', err);
                historyContainer.html(`<p>${wc_ai_chat_params.i18n.errorLoading}</p>`);
            }
        });
    }

    /**
     * Renders messages in the main chat window.
     * @param {array} messages - Array of message objects.
     */
    function renderMessages(messages) {
        messagesContainer.html('');
        if (messages && messages.length > 0) {
            messages.forEach(msg => {
                appendMessage(msg.sender, msg.content);
            });
        } else {
            // Show welcome message if no messages
            messagesContainer.html(`<div class="welcome-message"><h2>${wc_ai_chat_params.i18n.welcomeTitle}</h2><p>${wc_ai_chat_params.i18n.welcomeMessage}</p></div>`);
        }
        scrollToBottom();
    }

    /**
     * Appends a single message to the chat window.
     * @param {string} sender - 'user' or 'assistant'.
     * @param {string} content - The message content (HTML).
     */
    function appendMessage(sender, content) {
        const messageDiv = $(`<div class="message ${sender}"></div>`);
        // A simple markdown-to-html for code blocks
        content = content.replace(/```([\s\S]*?)```/g, '<pre><code>$1</code></pre>');
        messageDiv.html(content);
        messagesContainer.append(messageDiv);

        // Placeholder for chart rendering
        checkForChart(messageDiv);
    }

    /**
     * Scrolls the message container to the bottom.
     */
    function scrollToBottom() {
        messagesContainer.scrollTop(messagesContainer[0].scrollHeight);
    }

    /**
     * Handles sending a message to the API.
     * @param {string} message - The user's message.
     */
    function sendMessage(message) {
        if (isLoading) return;
        isLoading = true;

        appendMessage('user', escapeHtml(message));
        scrollToBottom();
        messageInput.val('').prop('disabled', true);

        // Add a loading indicator
        messagesContainer.append('<div class="message assistant typing-indicator">...</div>');
        scrollToBottom();

        $.ajax({
            url: wc_ai_chat_params.api_url + 'chat',
            method: 'POST',
            beforeSend: function (xhr) {
                xhr.setRequestHeader('X-WP-Nonce', wc_ai_chat_params.nonce);
            },
            data: JSON.stringify({
                message: message,
                conversation_id: currentConversationId
            }),
            contentType: 'application/json',
            success: function (response) {
                $('.typing-indicator').remove();
                if (response.success) {
                    appendMessage('assistant', response.message);
                    if (currentConversationId !== response.conversation_id) {
                        currentConversationId = response.conversation_id;
                        loadConversations(); // Reload to show the new conversation
                    }
                } else {
                    appendMessage('assistant', `Error: ${response.message}`);
                }
            },
            error: function (err) {
                $('.typing-indicator').remove();
                console.error('Error sending message:', err);
                appendMessage('assistant', wc_ai_chat_params.i18n.errorMessage);
            },
            complete: function () {
                isLoading = false;
                messageInput.prop('disabled', false).focus();
                scrollToBottom();
            }
        });
    }

    /**
     * Loads a specific conversation's messages.
     * @param {int} conversationId - The ID of the conversation to load.
     */
    function loadConversationMessages(conversationId) {
        currentConversationId = conversationId;
        messagesContainer.html(`<p>${wc_ai_chat_params.i18n.loadingMessages}</p>`);

        // Highlight active conversation
        historyContainer.find('li').removeClass('active');
        historyContainer.find(`li[data-id="${conversationId}"]`).addClass('active');

        $.ajax({
            url: wc_ai_chat_params.api_url + `conversations/${conversationId}`,
            method: 'GET',
            beforeSend: function (xhr) {
                xhr.setRequestHeader('X-WP-Nonce', wc_ai_chat_params.nonce);
            },
            success: function (response) {
                renderMessages(response);
            },
            error: function (err) {
                console.error('Error loading messages:', err);
                messagesContainer.html(`<p>${wc_ai_chat_params.i18n.errorLoadingMessages}</p>`);
            }
        });
    }

    /**
     * Resets the chat to a new conversation state.
     */
    function startNewConversation() {
        currentConversationId = null;
        historyContainer.find('li').removeClass('active');
        renderMessages([]);
        messageInput.val('').focus();
    }

    /**
     * Escapes HTML to prevent XSS.
     * @param {string} str - The string to escape.
     * @returns {string}
     */
    function escapeHtml(str) {
        return str.replace(/[&<>"']/g, function(match) {
            return {
                '&': '&amp;',
                '<': '&lt;',
                '>': '&gt;',
                '"': '&quot;',
                "'": '&#39;'
            }[match];
        });
    }

    /**
     * Placeholder to detect and render Chart.js charts.
     * @param {jQuery} messageDiv - The message element to scan for chart data.
     */
    function checkForChart(messageDiv) {
        // This is a placeholder. A real implementation would parse the AI response
        // for a specific JSON structure indicating chart data.
        // e.g., if the AI returns:
        // Here are the sales: CHART_JSON_START{"type":"bar",...}CHART_JSON_END
        const chartJsonRegex = /CHART_JSON_START([\s\S]*?)CHART_JSON_END/;
        const content = messageDiv.text();
        const match = content.match(chartJsonRegex);

        if (match && match[1]) {
            try {
                const chartData = JSON.parse(match[1]);
                const canvas = $('<canvas></canvas>');
                messageDiv.html('').append(canvas); // Replace text with chart
                new Chart(canvas, chartData);
            } catch (e) {
                console.error("Failed to parse chart JSON:", e);
            }
        }
    }


    // --- Event Handlers ---

    chatForm.on('submit', function (e) {
        e.preventDefault();
        const message = messageInput.val().trim();
        if (message) {
            sendMessage(message);
        }
    });

    historyContainer.on('click', 'li', function () {
        const id = $(this).data('id');
        if (id) {
            loadConversationMessages(id);
        }
    });

    newConversationBtn.on('click', function () {
        startNewConversation();
    });

    // --- Initial Load ---
    loadConversations();
});
