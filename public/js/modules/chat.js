/**
 * Chat module handling conversations, messages, reactions, typing indicator, and ticks
 */
class ChatModule {
    constructor() {
        this.activeConvoId = 0;
        this.messages = [];
        this.directoryStatuses = [];
        this.lastSelectedMsgId = 0;
        this.replyContextId = null;
        this.typingTimeout = null;
        this.isTypingState = false;
        this.currentFilter = 'all';

        this.init();
    }

    init() {
        window.ChatModule = this;
        this.bindEvents();
    }

    bindEvents() {
        // Send button and input submit
        document.getElementById('chatInputMessage').addEventListener('keypress', (e) => {
            if (e.key === 'Enter') {
                this.sendMessageSubmit();
            }
        });
    }

    getLastMessageId() {
        if (this.messages.length === 0) return 0;
        return this.messages[this.messages.length - 1].id;
    }

    /**
     * Set sidebar tab filters (all, direct, group, dept, announcements)
     */
    switchSidebarFilter(type, element) {
        this.currentFilter = type;
        
        // Toggle tab highlights
        document.querySelectorAll('.filter-tab').forEach(tab => tab.classList.remove('active'));
        if (element) element.classList.add('active');
        
        // Trigger redrawing from sync cache
        if (window.SyncEngine) window.SyncEngine.sync();
    }

    /**
     * Render sidebar conversations list
     */
    renderConversations(conversations) {
        const container = document.getElementById('conversationsContainer');
        if (!container) return;

        // Apply filters
        let filtered = conversations;
        if (this.currentFilter === 'direct') {
            filtered = conversations.filter(c => c.is_group == 0);
        } else if (this.currentFilter === 'group') {
            filtered = conversations.filter(c => c.is_group == 1 && c.department_id === null);
        } else if (this.currentFilter === 'dept') {
            filtered = conversations.filter(c => c.is_group == 1 && c.department_id !== null);
        } else if (this.currentFilter === 'announcement') {
            // Display notice board list
            filtered = []; // Handled separately or we can render announcements in convo list format
        }

        if (filtered.length === 0) {
            container.innerHTML = `<div style="text-align:center; color:var(--text-secondary); margin-top:40px; font-size:0.85rem;">No active ${this.currentFilter} conversations found.</div>`;
            return;
        }

        let html = '';
        filtered.forEach(convo => {
            const isActive = convo.id === this.activeConvoId ? 'active' : '';
            const unreadBadge = convo.unread_count > 0 ? `<span class="badge">${convo.unread_count}</span>` : '';
            
            // Resolve correct avatar & name
            const avatar = convo.is_group == 1
                ? (convo.group_icon ? CONFIG.baseUrl + convo.group_icon : 'uploads/default_group.png')
                : (convo.other_user_photo ? CONFIG.baseUrl + convo.other_user_photo : 'uploads/default_avatar.png');
            
            const name = convo.is_group == 1 ? convo.name : convo.other_user_name;
            
            // Resolve online status dots for 1-to-1 chats
            let statusDot = '';
            if (convo.is_group == 0 && convo.other_user_status) {
                statusDot = `<span class="status-indicator ${convo.other_user_status}"></span>`;
            }

            // Sub-text formatting
            let msgText = convo.last_message_text || 'No messages yet';
            if (convo.last_message_sender_id == CONFIG.myUserId) {
                msgText = `You: ${msgText}`;
            } else if (convo.is_group == 1 && convo.last_message_sender_name) {
                msgText = `${convo.last_message_sender_name}: ${msgText}`;
            }

            const timeStr = convo.last_message_time ? this.formatTime(convo.last_message_time) : '';

            html += `
                <div class="convo-list-item ${isActive}" onclick="window.ChatModule.selectConversation(${convo.id})">
                    <div class="convo-avatar">
                        <img src="${avatar}" alt="" class="avatar-img" style="width:48px; height:48px;">
                        ${statusDot}
                    </div>
                    <div class="convo-info">
                        <div class="convo-name-row">
                            <span class="convo-name">${name}</span>
                            <span class="convo-time">${timeStr}</span>
                        </div>
                        <div class="convo-msg-row">
                            <span class="convo-last-msg" id="convoLastMsg_${convo.id}">${msgText}</span>
                            ${unreadBadge}
                        </div>
                    </div>
                </div>
            `;
        });

        container.innerHTML = html;
    }

    /**
     * Choose chat conversation
     */
    async selectConversation(convoId) {
        this.activeConvoId = convoId;
        this.messages = [];
        this.replyContextId = null;
        this.clearReplyContext();

        // Mobile layout slider transition
        document.getElementById('appContainer').classList.add('show-chat');

        // Toggle layout visibility
        document.getElementById('chatWelcomeScreen').style.display = 'none';
        document.getElementById('chatHeader').style.display = 'flex';
        document.getElementById('messageStream').style.display = 'flex';
        document.getElementById('messageInputPanel').style.display = 'flex';

        // Load conversation messages history
        document.getElementById('messageStream').innerHTML = `<div style="text-align:center; color:var(--text-secondary); margin-top:40px;">Retrieving conversation...</div>`;

        try {
            const data = await API.get(`api/messages/${convoId}`);
            this.messages = data.messages || [];
            
            // Resolve chat header metadata details
            this.updateHeaderMeta(convoId);

            // Draw bubble streams
            this.renderMessageStream();

            // Render right collapsible info panel
            this.updateRightInfoPanel(convoId);

            // Fetch in-chat Polls
            if (window.PollModule) {
                window.PollModule.activePolls = data.polls || [];
                // Redraw polls inside messages stream
                this.renderMessageStream();
            }

        } catch (err) {
            alert('Failed to load conversation history: ' + err.message);
        }
    }

    /**
     * Update active header bar
     */
    async updateHeaderMeta(convoId) {
        try {
            const data = await API.get(`api/groups/${convoId}/info`);
            const isGroup = data.group.is_group == 1;
            
            const avatar = isGroup
                ? (data.group.group_icon ? CONFIG.baseUrl + data.group.group_icon : 'uploads/default_group.png')
                : (data.members.find(m => m.id != CONFIG.myUserId)?.profile_photo ? CONFIG.baseUrl + data.members.find(m => m.id != CONFIG.myUserId).profile_photo : 'uploads/default_avatar.png');
            
            const name = isGroup ? data.group.name : data.members.find(m => m.id != CONFIG.myUserId)?.name || 'Direct Chat';
            
            document.getElementById('chatHeaderAvatar').src = avatar;
            document.getElementById('chatHeaderName').textContent = name;
            
            const statusDot = document.getElementById('chatHeaderStatusDot');
            const statusText = document.getElementById('chatHeaderStatusText');
            
            if (isGroup) {
                statusDot.className = 'status-indicator online';
                statusText.textContent = `${data.members.length} members`;
            } else {
                const other = data.members.find(m => m.id != CONFIG.myUserId);
                const otherStatus = other ? other.status : 'offline';
                statusDot.className = `status-indicator ${otherStatus}`;
                statusText.textContent = otherStatus.toUpperCase();
            }

            // Adjust back button for mobile
            if (window.innerWidth <= 768) {
                document.getElementById('mobileBackBtn').style.display = 'flex';
            }
        } catch (err) {
            console.error(err);
        }
    }

    /**
     * Draw Messages bubble thread
     */
    renderMessageStream() {
        const stream = document.getElementById('messageStream');
        if (!stream) return;

        if (this.messages.length === 0) {
            stream.innerHTML = `<div style="text-align:center; color:var(--text-secondary); margin-top:40px; font-size:0.85rem;">Say hello! Send a message to start this discussion.</div>`;
            return;
        }

        let html = '';
        this.messages.forEach(msg => {
            const isOutgoing = msg.sender_id == CONFIG.myUserId;
            const alignment = isOutgoing ? 'outgoing' : 'incoming';
            
            // Format ticks for outgoing messages
            let ticks = '';
            if (isOutgoing) {
                // Determine tick status: delivered vs read
                ticks = `<span class="message-status-tick"><svg viewBox="0 0 24 24"><path d="M9 16.17L4.83 12l-1.42 1.41L9 19 21 7l-1.41-1.41z"/></svg></span>`; // Single tick default
                // In actual DB syncing, we can update ticks based on message read table
                // (simulated simple logic here: if we have read_at in DB or delivered)
            }

            // Star indicator
            const star = msg.is_starred > 0 ? `<span class="msg-star-icon">★</span>` : '';

            // Handle Deleted message
            if (msg.is_deleted_everyone > 0) {
                html += `
                    <div class="message-bubble-wrapper ${alignment}">
                        <div class="message-bubble" style="font-style: italic; color: var(--text-muted);">
                            🚫 This message was deleted.
                            <div class="message-time-status">
                                <span>${this.formatTime(msg.created_at)}</span>
                            </div>
                        </div>
                    </div>
                `;
                return;
            }

            // Reply quote snippet
            let replyQuote = '';
            if (msg.reply_to_message_id && msg.reply_text) {
                replyQuote = `
                    <div class="reply-quote-wrapper">
                        <div class="reply-quote-sender">${msg.reply_sender_name}</div>
                        <div>${msg.reply_text}</div>
                    </div>
                `;
            }

            // Attachments rendering
            let attachmentHtml = '';
            if (msg.file_path) {
                if (msg.file_type === 'image') {
                    attachmentHtml = `<img src="${CONFIG.baseUrl}${msg.file_path}" alt="Shared Image" class="image-attachment-img" onclick="window.open(this.src)">`;
                } else {
                    const sizeFormatted = FileHelper ? FileHelper.formatBytes(msg.file_size) : `${(msg.file_size/1024/1024).toFixed(2)} MB`;
                    attachmentHtml = `
                        <div class="attachment-preview">
                            <span class="attachment-icon">📁</span>
                            <div class="attachment-details">
                                <div class="attachment-name">${msg.file_name}</div>
                                <div class="attachment-size">${sizeFormatted}</div>
                            </div>
                            <a href="${CONFIG.baseUrl}${msg.file_path}" download="${msg.file_name}" class="attachment-download-btn" title="Download file">
                                <svg viewBox="0 0 24 24"><path d="M19.35 10.04C18.67 6.59 15.64 4 12 4 9.11 4 6.6 5.64 5.35 8.04 2.34 8.36 0 10.91 0 14c0 3.31 2.69 6 6 6h13c2.76 0 5-2.24 5-5 0-2.64-2.05-4.78-4.65-4.96zM17 13l-5 5-5-5h3V9h4v4h3z"/></svg>
                            </a>
                        </div>
                    `;
                }
            }

            // Reaction badges summary
            let reactionsHtml = '';
            if (msg.reactions_summary) {
                const parts = msg.reactions_summary.split(',');
                const count = parts.length;
                
                // Emoji symbols mapping
                const emoMap = { 'like': '👍', 'love': '❤️', 'laugh': '😂', 'appreciate': '👏', 'important': '🔥' };
                // Fetch first unique emojis
                const uniqueEmojis = [...new Set(parts.map(p => emoMap[p.split(':')[1]]))].slice(0, 3).join('');
                
                reactionsHtml = `
                    <div class="message-reactions-badge" onclick="window.ChatModule.showMessageReactionsSummary(${msg.id})">
                        <span>${uniqueEmojis}</span>
                        <span style="font-size:0.65rem; color:var(--text-secondary); margin-left:2px;">${count}</span>
                    </div>
                `;
            }

            // Sender name display inside group chats
            const senderName = (!isOutgoing) ? `<div class="message-sender-name">${msg.sender_name}</div>` : '';

            // Main message text
            const editedTag = msg.is_edited > 0 ? `<span style="font-size:0.6rem; color:var(--text-muted); margin-right:4px;">(edited)</span>` : '';
            
            let msgBody = '';
            if (msg.message_text) {
                if (msg.message_text.startsWith('📊 POLL:') && window.PollModule) {
                    msgBody = window.PollModule.renderPollBubble(msg.message_text);
                } else {
                    msgBody = `<div style="margin-top:2px;">${this.parseMessageText(msg.message_text)}</div>`;
                }
            }

            html += `
                <div class="message-bubble-wrapper ${alignment}" id="msgWrapper_${msg.id}">
                    
                    <!-- Reactions Quick Hover Tray -->
                    <div class="reactions-tray" style="display:none;" id="reactTray_${msg.id}">
                        <span class="reaction-emoji" onclick="window.ChatModule.castMessageReaction(${msg.id}, 'like')">👍</span>
                        <span class="reaction-emoji" onclick="window.ChatModule.castMessageReaction(${msg.id}, 'love')">❤️</span>
                        <span class="reaction-emoji" onclick="window.ChatModule.castMessageReaction(${msg.id}, 'laugh')">😂</span>
                        <span class="reaction-emoji" onclick="window.ChatModule.castMessageReaction(${msg.id}, 'appreciate')">👏</span>
                        <span class="reaction-emoji" onclick="window.ChatModule.castMessageReaction(${msg.id}, 'important')">🔥</span>
                    </div>

                    <div class="message-bubble" oncontextmenu="window.ChatModule.openMessageContextMenu(event, ${msg.id}, ${isOutgoing})">
                        ${senderName}
                        ${replyQuote}
                        ${attachmentHtml}
                        ${msgBody}
                        
                        <button class="msg-actions-trigger" onclick="window.ChatModule.openMessageContextMenu(event, ${msg.id}, ${isOutgoing})">▾</button>

                        <div class="message-time-status">
                            ${editedTag}
                            ${star}
                            <span>${this.formatTime(msg.created_at)}</span>
                            ${ticks}
                        </div>
                    </div>
                    ${reactionsHtml}
                </div>
            `;
        });

        stream.innerHTML = html;
        
        // Always scroll stream to bottom
        stream.scrollTop = stream.scrollHeight;
    }

    /**
     * Draw right panel members and file lists
     */
    async updateRightInfoPanel(convoId) {
        try {
            const data = await API.get(`api/groups/${convoId}/info`);
            const isGroup = data.group.is_group == 1;

            const avatar = isGroup
                ? (data.group.group_icon ? CONFIG.baseUrl + data.group.group_icon : 'uploads/default_group.png')
                : (data.members.find(m => m.id != CONFIG.myUserId)?.profile_photo ? CONFIG.baseUrl + data.members.find(m => m.id != CONFIG.myUserId).profile_photo : 'uploads/default_avatar.png');
            
            const name = isGroup ? data.group.name : data.members.find(m => m.id != CONFIG.myUserId)?.name || 'Direct Chat';
            const email = isGroup ? 'Group Discussion Channel' : data.members.find(m => m.id != CONFIG.myUserId)?.email || '';
            const designation = isGroup ? 'Department Chat' : data.members.find(m => m.id != CONFIG.myUserId)?.designation || '';
            const desc = data.group.description || 'No description configured.';

            document.getElementById('rightPanelAvatar').src = avatar;
            document.getElementById('rightPanelName').textContent = name;
            document.getElementById('rightPanelEmail').textContent = email;
            document.getElementById('rightPanelDesignation').textContent = designation;
            document.getElementById('rightPanelDescription').textContent = desc;

            const groupControls = document.getElementById('rightPanelGroupControls');
            const membersList = document.getElementById('rightPanelMembersList');
            const addMemberBtn = document.getElementById('rightPanelAddMemberBtn');

            if (isGroup) {
                groupControls.style.display = 'block';
                
                // Show Add Member button if current user is Group Admin
                const myMemberRecord = data.members.find(m => m.id == CONFIG.myUserId);
                const isGroupAdmin = myMemberRecord && myMemberRecord.is_admin == 1;
                
                if (isGroupAdmin) {
                    addMemberBtn.style.display = 'block';
                } else {
                    addMemberBtn.style.display = 'none';
                }

                // Render group members list
                let mHtml = '';
                data.members.forEach(member => {
                    const adminTag = member.is_admin == 1 ? `<span style="font-size:0.65rem; background:var(--primary-light); color:var(--primary-color); border-radius:4px; padding:2px 6px;">Admin</span>` : '';
                    const removeTag = (isGroupAdmin && member.id != CONFIG.myUserId) 
                        ? `<button style="border:none; background:none; color:#dc3545; font-size:0.75rem; cursor:pointer;" onclick="removeGroupMember(${convoId}, ${member.id})">Remove</button>`
                        : '';
                    const mAvatar = member.profile_photo ? CONFIG.baseUrl + member.profile_photo : 'uploads/default_avatar.png';

                    mHtml += `
                        <div style="display:flex; align-items:center; gap:10px; justify-content:space-between;">
                            <div style="display:flex; align-items:center; gap:8px;">
                                <img src="${mAvatar}" alt="" style="width:28px; height:28px; border-radius:50%; object-fit:cover;">
                                <span style="font-size:0.85rem; font-weight:550; color:var(--text-primary);">${member.name}</span>
                                ${adminTag}
                            </div>
                            ${removeTag}
                        </div>
                    `;
                });
                membersList.innerHTML = mHtml;
            } else {
                groupControls.style.display = 'none';
            }

        } catch (err) {
            console.error('Info panel fetch failed:', err);
        }
    }

    /**
     * Sync incoming messages
     */
    appendNewMessages(newMessages) {
        // Double-check duplicates
        newMessages.forEach(msg => {
            if (!this.messages.some(m => m.id === msg.id)) {
                this.messages.push(msg);
            }
        });
        this.renderMessageStream();
    }

    /**
     * Dynamic Typing heartbeats trigger
     */
    handleInputTypingState(e) {
        if (e.key === 'Enter') return;

        if (!this.isTypingState) {
            this.isTypingState = true;
            API.post('api/typing', { conversation_id: this.activeConvoId, is_typing: true });
        }

        clearTimeout(this.typingTimeout);
        this.typingTimeout = setTimeout(() => {
            this.isTypingState = false;
            API.post('api/typing', { conversation_id: this.activeConvoId, is_typing: false });
        }, 3000);
    }

    /**
     * Redraw header typing text
     */
    updateTypingIndicator(typingUsers) {
        const text = document.getElementById('chatHeaderStatusText');
        if (!text) return;

        if (typingUsers.length > 0) {
            const typers = typingUsers.map(u => u.name).join(', ');
            text.textContent = `${typers} is typing...`;
            text.style.color = 'var(--accent-color)';
            text.style.fontWeight = '500';
        } else {
            text.style.color = '';
            text.style.fontWeight = '';
            // Restore static status text
            this.updateHeaderMeta(this.activeConvoId);
        }
    }

    /**
     * Trigger status presence refresh
     */
    refreshDirectoryPresence() {
        if (this.activeConvoId > 0) {
            const data = this.directoryStatuses.find(u => u.id == this.activeConvoId); // checks if it matches direct user
        }
    }

    /**
     * Submit and Dispatch message text
     */
    async sendMessageSubmit() {
        const input = document.getElementById('chatInputMessage');
        const text = input.value.trim();
        
        if (text === '') return;

        const data = new FormData();
        data.append('conversation_id', this.activeConvoId);
        data.append('message_text', text);
        
        if (this.replyContextId) {
            data.append('reply_to_message_id', this.replyContextId);
        }

        try {
            input.value = '';
            this.clearReplyContext();
            
            await API.post('api/messages', data, true);
            // Execute instant sync
            if (window.SyncEngine) window.SyncEngine.sync();
        } catch (err) {
            alert('Could not dispatch message: ' + err.message);
        }
    }

    /**
     * Upload chat attachments
     */
    async handleFileSelected() {
        const fileInput = document.getElementById('chatFileInput');
        if (!fileInput.files || fileInput.files.length === 0) return;

        const file = fileInput.files[0];
        const data = new FormData();
        data.append('conversation_id', this.activeConvoId);
        data.append('file_upload', file);
        
        if (this.replyContextId) {
            data.append('reply_to_message_id', this.replyContextId);
        }

        try {
            fileInput.value = ''; // clear select
            this.clearReplyContext();
            
            await API.post('api/messages', data, true);
            if (window.SyncEngine) window.SyncEngine.sync();
        } catch (err) {
            alert('File attachment upload failed: ' + err.message);
        }
    }

    /**
     * Message Context action dropdown setup
     */
    openMessageContextMenu(e, msgId, isOutgoing) {
        e.preventDefault();
        this.lastSelectedMsgId = msgId;

        const menu = document.getElementById('messageContextMenu');
        const editBtn = document.getElementById('contextEditBtn');
        const deleteBtn = document.getElementById('contextDeleteBtn');
        
        // Show edit/delete options ONLY if user is the sender of message
        if (isOutgoing) {
            editBtn.style.display = 'flex';
            deleteBtn.style.display = 'flex';
        } else {
            editBtn.style.display = 'none';
            deleteBtn.style.display = 'none';
        }

        // Display emoji reaction tray on menu trigger
        const tray = document.getElementById(`reactTray_${msgId}`);
        if (tray) {
            // Toggle off other trays
            document.querySelectorAll('.reactions-tray').forEach(t => t.style.display = 'none');
            tray.style.display = 'flex';
        }

        menu.style.display = 'block';
        
        // Position context menu
        let x = e.clientX;
        let y = e.clientY;
        
        // Prevent going offscreen
        if (x + 160 > window.innerWidth) x = window.innerWidth - 170;
        if (y + 150 > window.innerHeight) y = window.innerHeight - 160;

        menu.style.left = `${x}px`;
        menu.style.top = `${y}px`;
    }

    /**
     * Process Message Action (Star, edit, reply, delete)
     */
    async contextActionTrigger(action) {
        const menu = document.getElementById('messageContextMenu');
        menu.style.display = 'none';
        
        // Close reaction tray
        document.querySelectorAll('.reactions-tray').forEach(t => t.style.display = 'none');

        const msgId = this.lastSelectedMsgId;

        if (action === 'reply') {
            const msg = this.messages.find(m => m.id === msgId);
            if (msg) {
                this.replyContextId = msgId;
                document.getElementById('replyContextSender').textContent = `Replying to ${msg.sender_name}`;
                document.getElementById('replyContextText').textContent = msg.message_text || 'Attachment File';
                document.getElementById('replyContextBanner').style.display = 'flex';
            }
        } else if (action === 'star') {
            try {
                const res = await API.post('api/messages/action', { action: 'star', message_id: msgId });
                if (window.SyncEngine) window.SyncEngine.sync();
            } catch (err) {
                alert('Star error: ' + err.message);
            }
        } else if (action === 'edit') {
            const msg = this.messages.find(m => m.id === msgId);
            if (msg) {
                const newText = prompt('Edit your message:', msg.message_text);
                if (newText && newText.trim() !== '' && newText !== msg.message_text) {
                    try {
                        await API.post('api/messages/action', { action: 'edit', message_id: msgId, message_text: newText });
                        if (window.SyncEngine) window.SyncEngine.sync();
                    } catch (err) {
                        alert('Edit message failed: ' + err.message);
                    }
                }
            }
        } else if (action === 'delete') {
            if (confirm('Are you sure you want to delete this message for everyone?')) {
                try {
                    await API.post('api/messages/action', { action: 'delete', message_id: msgId });
                    if (window.SyncEngine) window.SyncEngine.sync();
                } catch (err) {
                    alert('Delete failed: ' + err.message);
                }
            }
        }
    }

    /**
     * Submit Reaction
     */
    async castMessageReaction(msgId, reactionKey) {
        document.querySelectorAll('.reactions-tray').forEach(t => t.style.display = 'none');
        try {
            await API.post('api/messages/action', { action: 'react', message_id: msgId, reaction: reactionKey });
            if (window.SyncEngine) window.SyncEngine.sync();
        } catch (err) {
            console.error('Reaction failed:', err);
        }
    }

    clearReplyContext() {
        this.replyContextId = null;
        const banner = document.getElementById('replyContextBanner');
        if (banner) banner.style.display = 'none';
    }

    /**
     * Helpers: date time formatting & string highlights
     */
    formatTime(timestamp) {
        const date = new Date(timestamp);
        return date.toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' });
    }

    parseMessageText(text) {
        // Escapes text, translates line breaks, translates URLs to tags
        if (!text) return '';
        let escaped = text.replace(/&/g, "&amp;").replace(/</g, "&lt;").replace(/>/g, "&gt;");
        
        // Auto hyperlink URLs
        const urlRegex = /(https?:\/\/[^\s]+)/g;
        escaped = escaped.replace(urlRegex, '<a href="$1" target="_blank" style="color:var(--primary-color); text-decoration:underline;">$1</a>');
        
        return escaped.replace(/\n/g, '<br>');
    }
}

// Start modules
document.addEventListener('DOMContentLoaded', () => {
    new ChatModule();
});
