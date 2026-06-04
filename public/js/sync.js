/**
 * Short-polling Synchronization Sync Engine
 */
const SyncEngine = {
    pollingInterval: null,
    isSyncing: false,

    init() {
        // Request Web Push Notifications Permissions
        if ('Notification' in window && Notification.permission === 'default') {
            Notification.requestPermission();
        }

        // Start background polling
        this.startPolling();
    },

    startPolling() {
        if (this.pollingInterval) clearInterval(this.pollingInterval);
        
        // Execute sync immediately
        this.sync();

        this.pollingInterval = setInterval(() => {
            this.sync();
        }, 2500); // Poll every 2.5 seconds
    },

    stopPolling() {
        if (this.pollingInterval) {
            clearInterval(this.pollingInterval);
        }
    },

    async sync() {
        if (this.isSyncing) return;
        this.isSyncing = true;

        const activeConvoId = window.ChatModule ? window.ChatModule.activeConvoId : 0;
        const lastMsgId = window.ChatModule ? window.ChatModule.getLastMessageId() : 0;

        try {
            const result = await API.get(`api/sync?active_convo_id=${activeConvoId}&last_message_id=${lastMsgId}`);

            // 1. Process System Notifications (e.g., sound + browser push alerts)
            if (result.notifications && result.notifications.length > 0) {
                result.notifications.forEach(notif => {
                    this.showBrowserNotification(notif.message);
                });
            }

            // 2. Refresh Sidebar Conversations List
            if (result.conversations && window.ChatModule) {
                window.ChatModule.renderConversations(result.conversations);
            }

            // 3. Process new messages if active chat is open
            if (activeConvoId > 0 && result.new_messages && result.new_messages.length > 0 && window.ChatModule) {
                window.ChatModule.appendNewMessages(result.new_messages);
            }

            // 4. Update typing status of conversation members
            if (activeConvoId > 0 && window.ChatModule) {
                window.ChatModule.updateTypingIndicator(result.typing_users || []);
            }

            // 5. Global directory online states update
            if (result.directory_statuses && window.ChatModule) {
                window.ChatModule.directoryStatuses = result.directory_statuses;
                window.ChatModule.refreshDirectoryPresence();
            }

        } catch (err) {
            console.warn('Sync failed, retrying in next tick...', err);
        } finally {
            this.isSyncing = false;
        }
    },

    showBrowserNotification(bodyText) {
        // Trigger browser HTML5 Push notification if allowed
        if ('Notification' in window && Notification.permission === 'granted') {
            new Notification('Company Connect', {
                body: bodyText,
                icon: `${window.CONFIG.baseUrl}uploads/default_avatar.png`
            });
        }
    }
};

document.addEventListener('DOMContentLoaded', () => {
    SyncEngine.init();
});
