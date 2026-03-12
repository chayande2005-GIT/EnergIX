/**
 * Energy Chat JavaScript - Smart Meter AI Assistant
 * Handles UI interactions, API communication, and real-time chat
 */

class EnergyChatAssistant {
    constructor() {
        this.chatOpen = false;
        this.messages = [];
        this.conversationId = null;
        this.isLoading = false;
        this.apiEndpoint = 'energy_chat_api.php';
        
        this.initElements();
        this.attachEventListeners();
        this.loadChatHistory();
    }

    initElements() {
        // Create chat button
        this.createChatButton();
        
        // Create chat popup
        this.createChatPopup();
        
        // Load insight widget if on dashboard
        this.loadInsightWidget();
    }

    createChatButton() {
        const button = document.createElement('button');
        button.className = 'energy-chat-button';
        button.innerHTML = '💬';
        button.title = 'Ask about your energy usage';
        button.id = 'energy-chat-btn';
        document.body.appendChild(button);
    }

    createChatPopup() {
        const popup = document.createElement('div');
        popup.className = 'energy-chat-popup hidden';
        popup.id = 'energy-chat-popup';
        popup.innerHTML = `
            <div class="energy-chat-header">
                <div>
                    <h3>🔋 Energy Insights</h3>
                    <div class="energy-chat-header-subtitle">Ask about your usage</div>
                </div>
                <button class="energy-chat-close" id="energy-chat-close">✕</button>
            </div>
            <div class="energy-chat-messages" id="energy-chat-messages">
                <div style="text-align: center; padding: 20px; color: #999; font-size: 14px;">
                    💡 Ask me anything about your energy consumption!<br><br>
                    <small>"Why is my bill high?" • "Show weekly trends" • "Tips to save"</small>
                </div>
            </div>
            <div class="energy-chat-input-area">
                <input 
                    type="text" 
                    class="energy-chat-input" 
                    id="energy-chat-input" 
                    placeholder="Ask about your energy..." 
                    maxlength="500"
                />
                <button class="energy-chat-send" id="energy-chat-send">Send</button>
            </div>
        `;
        document.body.appendChild(popup);
    }

    loadInsightWidget() {
        // Only load on dashboard
        const statsContainer = document.querySelector('.stats-container') || 
                              document.querySelector('[data-section="dashboard"]');
        
        if (!statsContainer) return;

        this.getInsights().then(insights => {
            this.createInsightWidget(insights);
        }).catch(err => {
            console.log('Widget loading skipped:', err.message);
        });
    }

    createInsightWidget(insights) {
        const widget = document.createElement('div');
        widget.className = 'energy-insight-widget';
        widget.id = 'energy-insight-widget';
        
        const summary = insights.summary || {};
        const alerts = insights.alerts || [];
        
        // Build metrics grid
        const metricsHtml = `
            <div class="energy-metrics-grid">
                <div class="energy-metric">
                    <div class="energy-metric-value">${summary.daily_average || '-'}</div>
                    <div class="energy-metric-label">Today's Avg (kWh)</div>
                </div>
                <div class="energy-metric">
                    <div class="energy-metric-value">₹${summary.monthly_cost_estimate || '-'}</div>
                    <div class="energy-metric-label">Est. Monthly</div>
                </div>
            </div>
        `;
        
        // Build alerts
        let alertsHtml = '';
        if (alerts.length > 0) {
            alertsHtml = '<div class="energy-alerts">';
            alerts.forEach(alert => {
                alertsHtml += `
                    <div class="energy-alert-item ${alert.severity || 'info'}">
                        <span class="energy-alert-type">${this.capitalizeFirst(alert.type)}</span>
                        ${alert.message} ${alert.value ? `<strong>${alert.value}</strong>` : ''}
                    </div>
                `;
            });
            alertsHtml += '</div>';
        }

        // Build trend indicator
        const trendEmoji = summary.trend === 'increasing' ? '📈' : 
                          summary.trend === 'decreasing' ? '📉' : '➡️';
        
        widget.innerHTML = `
            <div class="energy-insight-header">
                <h3>📊 Energy Insights</h3>
                <button class="energy-insight-toggle" onclick="this.parentElement.parentElement.parentElement.remove()">Dismiss</button>
            </div>
            <div class="energy-insight-summary">
                <strong>${trendEmoji} Current Status:</strong><br>
                Your consumption is <strong>${summary.trend || 'normal'}</strong>. 
                Daily average: <strong>${summary.daily_average || 0} kWh</strong>
            </div>
            ${metricsHtml}
            ${alertsHtml}
            <div class="energy-widget-actions">
                <button class="energy-widget-action-btn" onclick="document.getElementById('energy-chat-btn').click()">💬 Ask AI</button>
                <button class="energy-widget-action-btn" onclick="window.location.href='analysis.php'">📈 Full Report</button>
            </div>
        `;

        const dashboardElement = document.querySelector('.stats-container') ||
                                document.querySelector('[data-section="dashboard"]') ||
                                document.querySelector('.dashboard-content');
        
        if (dashboardElement) {
            dashboardElement.insertBefore(widget, dashboardElement.firstChild);
        }
    }

    attachEventListeners() {
        const chatBtn = document.getElementById('energy-chat-btn');
        const closeBtn = document.getElementById('energy-chat-close');
        const sendBtn = document.getElementById('energy-chat-send');
        const input = document.getElementById('energy-chat-input');

        if (chatBtn) {
            chatBtn.addEventListener('click', () => this.toggleChat());
        }

        if (closeBtn) {
            closeBtn.addEventListener('click', () => this.toggleChat());
        }

        if (sendBtn) {
            sendBtn.addEventListener('click', () => this.sendMessage());
        }

        if (input) {
            input.addEventListener('keypress', (e) => {
                if (e.key === 'Enter' && !e.shiftKey) {
                    e.preventDefault();
                    this.sendMessage();
                }
            });
            input.addEventListener('input', (e) => {
                e.target.style.height = 'auto';
                e.target.style.height = Math.min(e.target.scrollHeight, 100) + 'px';
            });
        }
    }

    toggleChat() {
        const popup = document.getElementById('energy-chat-popup');
        const btn = document.getElementById('energy-chat-btn');
        
        this.chatOpen = !this.chatOpen;
        
        if (this.chatOpen) {
            popup.classList.remove('hidden');
            btn.classList.add('active');
            document.getElementById('energy-chat-input').focus();
            this.scrollToLatestMessage();
        } else {
            popup.classList.add('hidden');
            btn.classList.remove('active');
        }
    }

    async sendMessage() {
        const input = document.getElementById('energy-chat-input');
        const message = input.value.trim();

        if (!message || this.isLoading) return;

        // Add user message to UI
        this.addMessageToChat(message, 'user');
        input.value = '';
        input.style.height = 'auto';

        // Show typing indicator
        this.showTypingIndicator();

        try {
            const response = await this.callAPI('chat', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ message })
            });

            if (response.error) {
                this.addMessageToChat('Sorry, I encountered an error: ' + response.error, 'assistant');
                return;
            }

            // Add AI response
            this.addMessageToChat(response.response, 'assistant', response);
            this.messages.push(response);

        } catch (error) {
            this.addMessageToChat(`Error: ${error.message}`, 'assistant');
        }
    }

    addMessageToChat(text, sender, metadata = null) {
        const container = document.getElementById('energy-chat-messages');
        
        // Remove empty state
        const emptyState = container.querySelector('[style*="text-align: center"]');
        if (emptyState) {
            emptyState.remove();
        }

        const messageDiv = document.createElement('div');
        messageDiv.className = `energy-chat-message ${sender}`;

        const contentDiv = document.createElement('div');
        contentDiv.className = `energy-message-content ${sender}`;
        contentDiv.textContent = text;

        messageDiv.appendChild(contentDiv);

        if (metadata) {
            const metaDiv = document.createElement('div');
            metaDiv.className = 'energy-message-meta';
            metaDiv.textContent = `Insight level: ${metadata.insight_level || 'normal'}`;
            messageDiv.appendChild(metaDiv);
        }

        container.appendChild(messageDiv);
        this.scrollToLatestMessage();
    }

    showTypingIndicator() {
        const container = document.getElementById('energy-chat-messages');
        
        const typingDiv = document.createElement('div');
        typingDiv.className = 'energy-chat-message assistant';
        typingDiv.id = 'typing-indicator';
        typingDiv.innerHTML = `
            <div class="energy-message-content assistant">
                <div class="energy-typing-indicator">
                    <div class="energy-typing-dot"></div>
                    <div class="energy-typing-dot"></div>
                    <div class="energy-typing-dot"></div>
                </div>
            </div>
        `;
        
        container.appendChild(typingDiv);
        this.scrollToLatestMessage();
    }

    removeTypingIndicator() {
        const indicator = document.getElementById('typing-indicator');
        if (indicator) {
            indicator.remove();
        }
    }

    scrollToLatestMessage() {
        const container = document.getElementById('energy-chat-messages');
        if (container) {
            container.scrollTop = container.scrollHeight;
        }
    }

    async getInsights() {
        return this.callAPI('get_insights');
    }

    async getEnergySummary() {
        return this.callAPI('get_energy_summary');
    }

    async loadChatHistory() {
        try {
            const history = await this.callAPI('get_chat_history');
            this.messages = history.chat_history || [];
        } catch (error) {
            console.log('No chat history available');
        }
    }

    async callAPI(action, options = {}) {
        const url = `${this.apiEndpoint}?action=${action}`;
        
        try {
            const response = await fetch(url, {
                method: options.method || 'GET',
                headers: {
                    'Content-Type': 'application/json',
                    ...options.headers
                },
                body: options.body
            });

            if (!response.ok) {
                throw new Error(`API error: ${response.status}`);
            }

            const data = await response.json();
            this.removeTypingIndicator();
            return data;

        } catch (error) {
            this.removeTypingIndicator();
            throw error;
        }
    }

    capitalizeFirst(str) {
        return str.charAt(0).toUpperCase() + str.slice(1).replace(/_/g, ' ');
    }
}

// Initialize when DOM is ready
document.addEventListener('DOMContentLoaded', () => {
    window.energyChat = new EnergyChatAssistant();
});

// Handle sending message on input focus
document.addEventListener('keydown', (e) => {
    if (e.key === 'Escape') {
        const popup = document.getElementById('energy-chat-popup');
        if (popup && !popup.classList.contains('hidden')) {
            const btn = document.getElementById('energy-chat-btn');
            if (btn) btn.click();
        }
    }
});
