<?php
use App\Helpers\Validator;
use App\Helpers\Session;
$myUserId = Session::get('user_id');
$myRole = Session::get('user_role');
$myPhoto = Session::get('user_photo');
$myName = Session::get('user_name');
?>
<!DOCTYPE html>
<html lang="en" data-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - Company Connect</title>
    <!-- Modern typography -->
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <!-- Application styles -->
    <link rel="stylesheet" href="<?= base_url('css/variables.css') ?>">
    <link rel="stylesheet" href="<?= base_url('css/layout.css') ?>">
    <link rel="stylesheet" href="<?= base_url('css/components.css') ?>">
    <link rel="stylesheet" href="<?= base_url('css/admin.css') ?>">
    <!-- Chart.js for Admin Analytics -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
</head>
<body>

    <div class="app-container" id="appContainer">
        
        <!-- Left Sidebar: Recent Chats & Directories -->
        <aside class="left-sidebar">
            <div class="panel-header">
                <div class="panel-header-left">
                    <div class="avatar-wrapper" onclick="toggleModal('profileModal')">
                        <img src="<?= base_url($myPhoto) ?>" alt="My Profile" class="avatar-img" id="myAvatarHeader">
                        <span class="status-indicator online"></span>
                    </div>
                    <div style="min-width: 0;">
                        <div style="font-weight: 600; font-size: 0.9rem; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;" id="myNameHeader"><?= Validator::escape($myName) ?></div>
                        <div style="font-size: 0.72rem; color: var(--text-secondary);"><?= $myRole ?></div>
                    </div>
                </div>
                <div class="panel-header-right">
                    <!-- Light/Dark Switcher -->
                    <button class="action-btn" onclick="toggleTheme()" title="Toggle Dark/Light Mode">
                        <svg viewBox="0 0 24 24"><path d="M12 7c-2.76 0-5 2.24-5 5s2.24 5 5 5 5-2.24 5-5-2.24-5-5-5zM2 13h2c.55 0 1-.45 1-1s-.45-1-1-1H2c-.55 0-1 .45-1 1s.45 1 1 1zm18 0h2c.55 0 1-.45 1-1s-.45-1-1-1h-2c-.55 0-1 .45-1 1s.45 1 1 1zM11 2v2c0 .55.45 1 1 1s1-.45 1-1V2c0-.55-.45-1-1-1s-1 .45-1 1zm0 18v2c0 .55.45 1 1 1s1-.45 1-1v-2c0-.55-.45-1-1-1s-1 .45-1 1zM5.99 4.58c-.39-.39-1.03-.39-1.41 0s-.39 1.03 0 1.41l1.06 1.06c.39.39 1.03.39 1.41 0s.39-1.03 0-1.41L5.99 4.58zm12.37 12.37c-.39-.39-1.03-.39-1.41 0s-.39 1.03 0 1.41l1.06 1.06c.39.39 1.03.39 1.41 0s.39-1.03 0-1.41l-1.06-1.06zm1.06-10.96c.39-.39.39-1.03 0-1.41s-1.03-.39-1.41 0l-1.06 1.06c-.39.39-.39 1.03 0 1.41s1.03.39 1.41 0l1.06-1.06zM7.05 18.01c.39-.39.39-1.03 0-1.41s-1.03-.39-1.41 0l-1.06 1.06c-.39.39-.39 1.03 0 1.41s1.03.39 1.41 0l1.06-1.06z"/></svg>
                    </button>
                    <!-- Global Modules: Tasks / Meetings / Announcements / Admin Panel -->
                    <button class="action-btn" onclick="openTasksPanel()" title="Tasks Board">
                        <svg viewBox="0 0 24 24"><path d="M19 3h-4.18C14.4 1.84 13.3 1 12 1c-1.3 0-2.4.84-2.82 2H5c-1.1 0-2 .9-2 2v14c0 1.1.9 2 2 2h14c1.1 0 2-.9 2-2V5c0-1.1-.9-2-2-2zm-7 0c.55 0 1 .45 1 1s-.45 1-1 1-1-.45-1-1 .45-1 1-1zm2 14H7v-2h7v2zm3-4H7v-2h10v2zm0-4H7V7h10v2z"/></svg>
                    </button>
                    <button class="action-btn" onclick="openMeetingsPanel()" title="Meetings Calendar">
                        <svg viewBox="0 0 24 24"><path d="M17 12h-5v5h5v-5zM16 1v2H8V1H6v2H5c-1.11 0-1.99.9-1.99 2L3 19c0 1.1.89 2 2 2h14c1.1 0 2-.9 2-2V5c0-1.1-.9-2-2-2h-1V1h-2zm3 18H5V8h14v11z"/></svg>
                    </button>
                    <?php if ($myRole === 'Admin' || $myRole === 'Manager'): ?>
                        <button class="action-btn" onclick="openAnnouncementModal()" title="Create Announcement">
                            <svg viewBox="0 0 24 24"><path d="M20 2H4c-1.1 0-1.99.9-1.99 2L2 22l4-4h14c1.1 0 2-.9 2-2V4c0-1.1-.9-2-2-2zm-9 12H9v-2h2v2zm0-4H9V6h2v4zm4 4h-2v-2h2v2zm0-4h-2V6h2v4z"/></svg>
                        </button>
                    <?php endif; ?>
                    <?php if ($myRole === 'Admin'): ?>
                        <button class="action-btn" onclick="openAdminModal()" title="Administration Control Panel">
                            <svg viewBox="0 0 24 24"><path d="M19.43 12.98c.04-.32.07-.64.07-.98s-.03-.66-.07-.98l2.11-1.65c.19-.15.24-.42.12-.64l-2-3.46c-.12-.22-.39-.3-.61-.22l-2.49 1c-.52-.4-1.08-.73-1.69-.98l-.38-2.65C14.46 2.18 14.25 2 14 2h-4c-.25 0-.46.18-.49.42l-.38 2.65c-.61.25-1.17.59-1.69.98l-2.49-1c-.23-.09-.49 0-.61.22l-2 3.46c-.13.22-.07.49.12.64l2.11 1.65c-.04.32-.07.65-.07.98s.03.66.07.98l-2.11 1.65c-.19.15-.24.42-.12.64l2 3.46c.12.22.39.3.61.22l2.49-1c.52.4 1.08.73 1.69.98l.38 2.65c.03.24.24.42.49.42h4c.25 0 .46-.18.49-.42l.38-2.65c.61-.25 1.17-.59 1.69-.98l2.49 1c.23.09.49 0 .61-.22l2-3.46c.12-.22.07-.49-.12-.64l-2.11-1.65zM12 15.5c-1.93 0-3.5-1.57-3.5-3.5s1.57-3.5 3.5-3.5 3.5 1.57 3.5 3.5-1.57 3.5-3.5 3.5z"/></svg>
                        </button>
                    <?php endif; ?>
                    <a href="<?= base_url('logout') ?>" class="action-btn" title="Logout" style="color: #dc3545;">
                        <svg viewBox="0 0 24 24"><path d="M10.09 15.59L11.5 17l5-5-5-5-1.41 1.41L12.67 11H3v2h9.67l-2.58 2.59zM19 3H5c-1.11 0-2 .9-2 2v4h2V5h14v14H5v-4H3v4c0 1.1.89 2 2 2h14c1.1 0 2-.9 2-2V5c0-1.1-.9-2-2-2z"/></svg>
                    </a>
                </div>
            </div>

            <!-- Left Sidebar Search bar -->
            <div class="search-container">
                <div class="search-input-wrapper">
                    <span class="search-icon">
                        <svg viewBox="0 0 24 24"><path d="M15.5 14h-.79l-.28-.27C15.41 12.59 16 11.11 16 9.5 16 5.91 13.09 3 9.5 3S3 5.91 3 9.5 5.91 16 9.5 16c1.61 0 3.09-.59 4.23-1.57l.27.28v.79l5 4.99L20.49 19l-4.99-5zm-6 0C7.01 14 5 11.99 5 9.5S7.01 5 9.5 5 14 7.01 14 9.5 11.99 14 9.5 14z"/></svg>
                    </span>
                    <input type="text" placeholder="Search conversations or employees..." class="search-input" id="sidebarSearch" oninput="filterConversationsList()">
                </div>
                <button class="action-btn" title="Start Direct Chat / New Group" onclick="openStartChatModal()">
                    <svg viewBox="0 0 24 24"><path d="M19 13h-6v6h-2v-6H5v-2h6V5h2v6h6v2z"/></svg>
                </button>
            </div>

            <!-- Filter tabs category switcher -->
            <div class="filter-tabs">
                <button class="filter-tab active" onclick="switchSidebarFilter('all', this)">All</button>
                <button class="filter-tab" onclick="switchSidebarFilter('direct', this)">Chats</button>
                <button class="filter-tab" onclick="switchSidebarFilter('group', this)">Groups</button>
                <button class="filter-tab" onclick="switchSidebarFilter('dept', this)">Departments</button>
                <button class="filter-tab" onclick="switchSidebarFilter('announcement', this)">Notices</button>
            </div>

            <!-- Scrollable Conversations List -->
            <div class="scrollable-y" id="conversationsContainer">
                <!-- Populated via Javascript chat.js -->
                <div style="text-align:center; color:var(--text-secondary); margin-top:40px; font-size:0.9rem;">Loading conversations...</div>
            </div>
        </aside>

        <!-- Main Chat Area Panel -->
        <main class="main-chat-area" id="mainChatArea">
            
            <!-- Default Welcome Display -->
            <div class="chat-welcome-screen" id="chatWelcomeScreen">
                <h2>Welcome to Company Connect</h2>
                <p>Select an employee, department group, or team chat from the sidebar to start secure messaging. Keep track of assigned tasks and schedules inside the collapsible panels.</p>
                <button class="btn-primary" onclick="openStartChatModal()" style="margin-top:20px;">Start New Chat</button>
            </div>

            <!-- Message Stream Header -->
            <div class="panel-header" id="chatHeader" style="display: none;">
                <div class="panel-header-left" style="cursor:pointer;" onclick="toggleRightSidebar()">
                    <div class="avatar-wrapper">
                        <img src="" alt="" class="avatar-img" id="chatHeaderAvatar">
                        <span class="status-indicator offline" id="chatHeaderStatusDot"></span>
                    </div>
                    <div style="min-width: 0;">
                        <h4 style="margin: 0; font-size: 0.95rem; font-weight:600; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;" id="chatHeaderName">Conversation</h4>
                        <span style="font-size: 0.72rem; color: var(--text-secondary);" id="chatHeaderStatusText">Offline</span>
                    </div>
                </div>
                <div class="panel-header-right">
                    <!-- Actions inside active chat -->
                    <button class="action-btn" title="Create Poll" onclick="toggleModal('createPollModal')">
                        <svg viewBox="0 0 24 24"><path d="M19 3H5c-1.1 0-2 .9-2 2v14c0 1.1.9 2 2 2h14c1.1 0 2-.9 2-2V5c0-1.1-.9-2-2-2zm-2 10h-4v4h-2v-4H7v-2h4V7h2v4h4v2z"/></svg>
                    </button>
                    <button class="action-btn" title="Search Message" onclick="alert('Use the sidebar or browser search (Ctrl+F) to search.')">
                        <svg viewBox="0 0 24 24"><path d="M15.5 14h-.79l-.28-.27C15.41 12.59 16 11.11 16 9.5 16 5.91 13.09 3 9.5 3S3 5.91 3 9.5 5.91 16 9.5 16c1.61 0 3.09-.59 4.23-1.57l.27.28v.79l5 4.99L20.49 19l-4.99-5zm-6 0C7.01 14 5 11.99 5 9.5S7.01 5 9.5 5 14 7.01 14 9.5 11.99 14 9.5 14z"/></svg>
                    </button>
                    <button class="action-btn" title="Toggle Sidebar Info" onclick="toggleRightSidebar()">
                        <svg viewBox="0 0 24 24"><path d="M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2zm1 15h-2v-6h2v6zm0-8h-2V7h2v2z"/></svg>
                    </button>
                    <!-- Mobile view back button -->
                    <button class="action-btn" id="mobileBackBtn" title="Back to Chats list" onclick="closeActiveChatOnMobile()" style="display: none;">
                        <svg viewBox="0 0 24 24"><path d="M20 11H7.83l5.59-5.59L12 4l-8 8 8 8 1.41-1.41L7.83 13H20v-2z"/></svg>
                    </button>
                </div>
            </div>

            <!-- Message Stream Panel Scroll Area -->
            <div class="scrollable-y message-stream" id="messageStream" style="display: none;">
                <!-- Populated dynamically via JS -->
            </div>

            <!-- Reply Banner Quote indicator (Hidden by default) -->
            <div class="reply-context-banner" id="replyContextBanner" style="display: none;">
                <div class="reply-context-info">
                    <div style="font-weight:600; font-size:0.8rem;" id="replyContextSender">Replying to Charlie</div>
                    <div style="font-size:0.75rem; white-space:nowrap; overflow:hidden; text-overflow:ellipsis;" id="replyContextText">Message Text Preview</div>
                </div>
                <button class="action-btn" onclick="clearReplyContext()" style="width:24px; height:24px;">✕</button>
            </div>

            <!-- Bottom message Input Panel -->
            <div class="message-input-panel" id="messageInputPanel" style="display: none;">
                <!-- Attachment picker icon -->
                <label class="action-btn" title="Attach Document / Media" style="cursor: pointer; position: relative;">
                    <input type="file" id="chatFileInput" style="display: none;" onchange="handleFileSelected()">
                    <svg viewBox="0 0 24 24"><path d="M16.5 6v11.5c0 2.21-1.79 4-4 4s-4-1.79-4-4V5c0-3.31 2.69-6 6-6s6 2.69 6 6v10c0 4.42-3.58 8-8 8s-8-3.58-8-8V4h2v11c0 3.31 2.69 6 6 6s6-2.69 6-6V5c0-2.21-1.79-4-4-4s-4 1.79-4 4v12.5c0 1.1.9 2 2 2s2-.9 2-2V6h2z"/></svg>
                </label>

                <!-- Custom emoji tray (Simulated triggers or text) -->
                <button class="action-btn" title="Select Emoji" onclick="toggleEmojiTray()">
                    <svg viewBox="0 0 24 24"><path d="M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2zm1 4h3v2h-3V6zm-5 0h3v2H8V6zm4 11c-2.33 0-4.31-1.2-5.41-3h10.82c-1.1 1.8-3.08 3-5.41 3z"/></svg>
                </button>

                <!-- Input Text Box -->
                <div class="input-field-wrapper">
                    <input type="text" id="chatInputMessage" placeholder="Type a message..." class="chat-input" onkeydown="handleInputTypingState(event)" autocomplete="off">
                </div>

                <!-- Submit Button -->
                <button class="action-btn" style="background-color: var(--primary-color); color: #fff;" onclick="sendMessageSubmit()" id="btnSendMessage" title="Send Message">
                    <svg viewBox="0 0 24 24" style="transform: rotate(90deg);"><path d="M2.01 21L23 12 2.01 3 2 10l15 2-15 2z"/></svg>
                </button>
            </div>
        </main>

        <!-- Right Sidebar panel (Collapsible group/profile info) -->
        <aside class="right-sidebar collapsed" id="rightSidebar">
            <div class="panel-header">
                <div class="modal-title">Info Panel</div>
                <button class="action-btn" onclick="toggleRightSidebar()">✕</button>
            </div>
            
            <div class="scrollable-y" style="padding: 20px;">
                <div style="text-align: center; margin-bottom: 24px;">
                    <img src="" alt="" style="width: 90px; height: 90px; border-radius: 50%; object-fit: cover; border: 3px solid var(--primary-light); background-color: #ccc; margin-bottom: 12px;" id="rightPanelAvatar">
                    <h3 style="color:var(--text-primary); margin:0;" id="rightPanelName">User Name</h3>
                    <p style="font-size:0.8rem; color:var(--text-secondary);" id="rightPanelDesignation">System Architect</p>
                    <p style="font-size:0.75rem; color:var(--text-muted); margin-top:4px;" id="rightPanelEmail">email@company.com</p>
                </div>

                <div id="rightPanelGroupControls" style="display: none; border-top: 1px solid var(--border-color); padding-top: 15px; margin-bottom: 15px;">
                    <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom: 10px;">
                        <h4 style="color:var(--text-primary); font-size:0.9rem;">Group Members</h4>
                        <button class="btn-primary" style="font-size: 0.72rem; padding: 4px 8px;" onclick="openAddMemberModal()" id="rightPanelAddMemberBtn" style="display: none;">Add</button>
                    </div>
                    <div id="rightPanelMembersList" style="display:flex; flex-direction:column; gap:8px;"></div>
                </div>

                <div style="border-top: 1px solid var(--border-color); padding-top: 15px;">
                    <h4 style="color:var(--text-primary); font-size:0.9rem; margin-bottom: 10px;">Description / Details</h4>
                    <p style="font-size:0.82rem; color:var(--text-secondary); line-height: 1.4;" id="rightPanelDescription">No details configured.</p>
                </div>
            </div>
        </aside>
    </div>

    <!-- ==================== OVERLAYS & DIALOG MODALS ==================== -->

    <!-- 1. Profile Settings Modal -->
    <div class="modal-overlay" id="profileModal">
        <div class="modal-content">
            <div class="modal-header">
                <div class="modal-title">My Profile Settings</div>
                <button class="action-btn" onclick="toggleModal('profileModal')">✕</button>
            </div>
            <form id="profileUpdateForm" enctype="multipart/form-data" method="POST">
                <div class="modal-body">
                    <div style="text-align: center; margin-bottom: 20px;">
                        <img src="<?= base_url($myPhoto) ?>" alt="Avatar" style="width:90px; height:90px; border-radius:50%; object-fit:cover; margin-bottom: 10px; border:2px solid var(--primary-color);" id="profileModalPreview">
                        <label class="btn-secondary" style="font-size: 0.78rem; padding: 4px 10px; cursor: pointer; display: inline-block;">
                            Change Photo
                            <input type="file" name="profile_photo" style="display: none;" onchange="previewProfilePhoto(this)">
                        </label>
                    </div>
                    <div class="form-group-modal">
                        <label>Display Name</label>
                        <input type="text" name="name" value="<?= Validator::escape($myName) ?>" required>
                    </div>
                    <div class="form-group-modal">
                        <label>Corporate Email</label>
                        <input type="email" name="email" value="<?= Session::get('user_email') ?>" required>
                    </div>
                    <div class="form-group-modal">
                        <label>Contact Phone</label>
                        <input type="text" name="phone" value="<?= Session::get('phone') ?>">
                    </div>
                    <div class="form-group-modal">
                        <label>Manual Status Presence</label>
                        <select name="status" onchange="updateMyOnlineStatus(this.value)">
                            <option value="online">Online</option>
                            <option value="away">Away</option>
                            <option value="busy">Busy</option>
                            <option value="offline">Offline</option>
                        </select>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn-secondary" onclick="toggleModal('profileModal')">Cancel</button>
                    <button type="submit" class="btn-primary" id="btnUpdateProfile">Save Changes</button>
                </div>
            </form>
        </div>
    </div>

    <!-- 2. Start Chat / Create Group Modal -->
    <div class="modal-overlay" id="startChatModal">
        <div class="modal-content">
            <div class="modal-header">
                <div class="modal-title">New Conversation</div>
                <button class="action-btn" onclick="toggleModal('startChatModal')">✕</button>
            </div>
            <div class="modal-body">
                <div style="display:flex; gap:10px; margin-bottom:15px;">
                    <button class="btn-primary" style="flex:1;" onclick="showNewDirectChatTab()">Start Chat</button>
                    <button class="btn-secondary" style="flex:1;" id="btnGroupTabTrigger" onclick="showNewGroupTab()">Create Group</button>
                </div>

                <!-- Direct Chat Sub-tab -->
                <div id="newDirectChatTab">
                    <div class="form-group-modal">
                        <input type="text" placeholder="Search employees by name..." oninput="searchDirectoryForNewChat(this.value)" style="margin-bottom:10px;">
                    </div>
                    <div id="newChatDirectoryList" class="scrollable-y" style="max-height: 250px; display:flex; flex-direction:column; gap:8px;">
                        <!-- Fetched from API -->
                    </div>
                </div>

                <!-- Group Sub-tab -->
                <form id="newGroupForm" enctype="multipart/form-data" method="POST" style="display:none;">
                    <div class="form-group-modal">
                        <label>Group Icon</label>
                        <input type="file" name="group_icon">
                    </div>
                    <div class="form-group-modal">
                        <label>Group Name</label>
                        <input type="text" name="name" required placeholder="e.g. IT Helpdesk, Project Alpha">
                    </div>
                    <div class="form-group-modal">
                        <label>Description</label>
                        <textarea name="description" placeholder="Brief group purpose details..."></textarea>
                    </div>
                    <div class="form-group-modal">
                        <label>Select Initial Members</label>
                        <div id="newGroupMembersCheckboxList" class="scrollable-y" style="max-height: 180px; padding: 10px; border:1px solid var(--border-color); border-radius:6px; display:flex; flex-direction:column; gap:8px;">
                            <!-- Checkbox list of directory users -->
                        </div>
                    </div>
                    <div style="display:flex; justify-content:flex-end; gap:10px; margin-top:15px;">
                        <button type="button" class="btn-secondary" onclick="toggleModal('startChatModal')">Cancel</button>
                        <button type="submit" class="btn-primary" id="btnSubmitCreateGroup">Create Group</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- 3. Corporate Tasks Panel Modal -->
    <div class="modal-overlay" id="tasksModal">
        <div class="modal-content" style="max-width: 700px;">
            <div class="modal-header">
                <div class="modal-title">Corporate Tasks Board</div>
                <button class="action-btn" onclick="toggleModal('tasksModal')">✕</button>
            </div>
            <div class="modal-body">
                <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:15px;">
                    <h3 style="color:var(--text-primary);">Assigned and Created Tasks</h3>
                    <?php if ($myRole === 'Admin' || $myRole === 'Manager'): ?>
                        <button class="btn-primary" onclick="toggleTaskCreationForm(true)">+ Create Task</button>
                    <?php endif; ?>
                </div>

                <!-- Create Task Form (Initially Hidden) -->
                <form id="createTaskForm" method="POST" style="display:none; background:var(--bg-input-panel); padding: 15px; border-radius: 8px; margin-bottom:20px; border:1px solid var(--border-color);">
                    <h4 style="margin-bottom:10px;">Assign New Task</h4>
                    <div class="form-group-modal">
                        <label>Task Title</label>
                        <input type="text" name="title" required placeholder="e.g. Complete quarterly finance audits">
                    </div>
                    <div class="form-group-modal">
                        <label>Description</label>
                        <textarea name="description" placeholder="Requirements details..."></textarea>
                    </div>
                    <div style="display:grid; grid-template-columns: 1fr 1fr; gap:10px;">
                        <div class="form-group-modal">
                            <label>Priority</label>
                            <select name="priority">
                                <option value="low">Low</option>
                                <option value="medium" selected>Medium</option>
                                <option value="high">High</option>
                                <option value="critical">Critical</option>
                            </select>
                        </div>
                        <div class="form-group-modal">
                            <label>Due Date</label>
                            <input type="date" name="due_date" required>
                        </div>
                    </div>
                    <div class="form-group-modal">
                        <label>Assign Employees</label>
                        <div id="taskAssigneesCheckboxList" class="scrollable-y" style="max-height: 120px; padding: 10px; border:1px solid var(--border-color); background:#fff; border-radius:6px; display:flex; flex-direction:column; gap:8px;"></div>
                    </div>
                    <div style="display:flex; justify-content:flex-end; gap:10px;">
                        <button type="button" class="btn-secondary" onclick="toggleTaskCreationForm(false)">Cancel</button>
                        <button type="submit" class="btn-primary" id="btnSubmitCreateTask">Assign Task</button>
                    </div>
                </form>

                <!-- Tasks Listing Grid -->
                <div id="tasksListingContainer" class="scrollable-y" style="max-height: 380px; display:flex; flex-direction:column; gap:12px;">
                    <!-- Tasks cards populated by tasks.js -->
                </div>
            </div>
        </div>
    </div>

    <!-- 4. Meetings Calendar/Scheduler Panel Modal -->
    <div class="modal-overlay" id="meetingsModal">
        <div class="modal-content" style="max-width: 650px;">
            <div class="modal-header">
                <div class="modal-title">Internal Meetings Schedule</div>
                <button class="action-btn" onclick="toggleModal('meetingsModal')">✕</button>
            </div>
            <div class="modal-body">
                <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:15px;">
                    <h3 style="color:var(--text-primary);">Meeting Reminders</h3>
                    <?php if ($myRole === 'Admin' || $myRole === 'Manager'): ?>
                        <button class="btn-primary" onclick="toggleMeetingCreationForm(true)">+ Schedule Meeting</button>
                    <?php endif; ?>
                </div>

                <!-- Schedule Meeting Form (Initially Hidden) -->
                <form id="createMeetingForm" method="POST" style="display:none; background:var(--bg-input-panel); padding: 15px; border-radius: 8px; margin-bottom:20px; border:1px solid var(--border-color);">
                    <h4 style="margin-bottom:10px;">Schedule Corporate Meeting</h4>
                    <div class="form-group-modal">
                        <label>Meeting Title</label>
                        <input type="text" name="title" required placeholder="e.g. Sprint Planning Sync">
                    </div>
                    <div class="form-group-modal">
                        <label>Agenda Description</label>
                        <textarea name="description" placeholder="Description..."></textarea>
                    </div>
                    <div style="display:grid; grid-template-columns: 1fr 1fr; gap:10px;">
                        <div class="form-group-modal">
                            <label>Date</label>
                            <input type="date" name="meeting_date" required>
                        </div>
                        <div class="form-group-modal">
                            <label>Time</label>
                            <input type="time" name="meeting_time" required>
                        </div>
                    </div>
                    <div class="form-group-modal">
                        <label>Invite Participants</label>
                        <div id="meetingParticipantsCheckboxList" class="scrollable-y" style="max-height: 120px; padding: 10px; border:1px solid var(--border-color); background:#fff; border-radius:6px; display:flex; flex-direction:column; gap:8px;"></div>
                    </div>
                    <div style="display:flex; justify-content:flex-end; gap:10px;">
                        <button type="button" class="btn-secondary" onclick="toggleMeetingCreationForm(false)">Cancel</button>
                        <button type="submit" class="btn-primary" id="btnSubmitCreateMeeting">Schedule Meeting</button>
                    </div>
                </form>

                <!-- Meetings listings list -->
                <div id="meetingsListingContainer" class="scrollable-y" style="max-height: 380px; display:flex; flex-direction:column; gap:12px;"></div>
            </div>
        </div>
    </div>

    <!-- 5. Create Announcement Modal -->
    <div class="modal-overlay" id="announcementModal">
        <div class="modal-content">
            <div class="modal-header">
                <div class="modal-title">Broadcast New Announcement</div>
                <button class="action-btn" onclick="toggleModal('announcementModal')">✕</button>
            </div>
            <form id="createAnnouncementForm" method="POST">
                <div class="modal-body">
                    <div class="form-group-modal">
                        <label>Announcement Title</label>
                        <input type="text" name="title" required placeholder="e.g. Scheduled System Downtime">
                    </div>
                    <div class="form-group-modal">
                        <label>Content Description</label>
                        <textarea name="content" required placeholder="Enter announcement body text..." style="height:120px;"></textarea>
                    </div>
                    <div class="form-group-modal">
                        <label>Scope Type</label>
                        <select name="type" onchange="toggleAnnouncementDeptScope(this.value)">
                            <option value="company_wide">Company Wide</option>
                            <option value="department">Department Specific</option>
                        </select>
                    </div>
                    <div class="form-group-modal" id="announcementDeptSelectWrapper" style="display:none;">
                        <label>Target Department</label>
                        <select name="department_id">
                            <?php foreach ($departments as $dept): ?>
                                <option value="<?= $dept['id'] ?>"><?= Validator::escape($dept['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div style="display:grid; grid-template-columns: 1fr 1fr; gap:10px;">
                        <div class="form-group-modal">
                            <label>Pin Announcement</label>
                            <select name="is_pinned">
                                <option value="0">No</option>
                                <option value="1">Yes, pin to top</option>
                            </select>
                        </div>
                        <div class="form-group-modal">
                            <label>Expiry Date</label>
                            <input type="date" name="expires_at">
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn-secondary" onclick="toggleModal('announcementModal')">Cancel</button>
                    <button type="submit" class="btn-primary" id="btnSubmitAnnouncement">Post Announcement</button>
                </div>
            </form>
        </div>
    </div>

    <!-- 6. In-Chat Create Poll Modal -->
    <div class="modal-overlay" id="createPollModal">
        <div class="modal-content">
            <div class="modal-header">
                <div class="modal-title">Create Poll</div>
                <button class="action-btn" onclick="toggleModal('createPollModal')">✕</button>
            </div>
            <form id="createPollForm" method="POST">
                <div class="modal-body">
                    <div class="form-group-modal">
                        <label>Question</label>
                        <input type="text" name="question" required placeholder="e.g. Which day should we conduct training?">
                    </div>
                    <div class="form-group-modal">
                        <label>Options (Minimum 2)</label>
                        <div style="display:flex; flex-direction:column; gap:8px;" id="pollOptionsInputsContainer">
                            <input type="text" name="options[]" required placeholder="Option 1">
                            <input type="text" name="options[]" required placeholder="Option 2">
                        </div>
                        <button type="button" class="btn-secondary" style="font-size:0.75rem; padding:4px 8px; margin-top:8px;" onclick="addPollOptionInputField()">+ Add Option</button>
                    </div>
                    <div class="form-group-modal">
                        <label style="display:flex; align-items:center; gap:6px; cursor:pointer;">
                            <input type="checkbox" name="is_anonymous" style="width:auto; accent-color:var(--primary-color);"> Anonymous Voting
                        </label>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn-secondary" onclick="toggleModal('createPollModal')">Cancel</button>
                    <button type="submit" class="btn-primary" id="btnSubmitPoll">Create Poll</button>
                </div>
            </form>
        </div>
    </div>

    <!-- 7. Administration Panel Modal -->
    <div class="modal-overlay" id="adminModal">
        <div class="modal-content" style="max-width: 90%; width: 1100px; height: 90vh;">
            <div class="modal-header">
                <div class="modal-title" style="display:flex; align-items:center; gap:10px;">
                    <svg viewBox="0 0 24 24" style="width:24px; height:24px; fill:var(--primary-color);"><path d="M19.43 12.98c.04-.32.07-.64.07-.98s-.03-.66-.07-.98l2.11-1.65c.19-.15.24-.42.12-.64l-2-3.46c-.12-.22-.39-.3-.61-.22l-2.49 1c-.52-.4-1.08-.73-1.69-.98l-.38-2.65C14.46 2.18 14.25 2 14 2h-4c-.25 0-.46.18-.49.42l-.38 2.65c-.61.25-1.17.59-1.69.98l-2.49-1c-.23-.09-.49 0-.61.22l-2 3.46c-.13.22-.07.49.12.64l2.11 1.65c-.04.32-.07.65-.07.98s.03.66.07.98l-2.11 1.65c-.19.15-.24.42-.12.64l2 3.46c.12.22.39.3.61.22l2.49-1c.52.4 1.08.73 1.69.98l.38 2.65c.03.24.24.42.49.42h4c.25 0 .46-.18.49-.42l.38-2.65c.61-.25 1.17-.59 1.69-.98l2.49 1c.23.09.49 0 .61-.22l2-3.46c.12-.22.07-.49-.12-.64l-2.11-1.65zM12 15.5c-1.93 0-3.5-1.57-3.5-3.5s1.57-3.5 3.5-3.5 3.5 1.57 3.5 3.5-1.57 3.5-3.5 3.5z"/></svg>
                    Administration Portal
                </div>
                <button class="action-btn" onclick="toggleModal('adminModal')">✕</button>
            </div>
            
            <div style="display:flex; height: calc(100% - 60px); overflow:hidden;">
                <!-- Internal Admin Side Tabs -->
                <div style="width:200px; border-right:1px solid var(--border-color); background:var(--bg-panel-header); display:flex; flex-direction:column; padding:15px 0; gap:4px; flex-shrink:0;">
                    <button class="context-menu-item active" style="width:100%; border:none; background:none; text-align:left; border-radius:0;" onclick="switchAdminTab('adminDashboard', this)">Analytics</button>
                    <button class="context-menu-item" style="width:100%; border:none; background:none; text-align:left; border-radius:0;" onclick="switchAdminTab('adminEmployees', this)">Employees</button>
                    <button class="context-menu-item" style="width:100%; border:none; background:none; text-align:left; border-radius:0;" onclick="switchAdminTab('adminDepartments', this)">Departments</button>
                    <button class="context-menu-item" style="width:100%; border:none; background:none; text-align:left; border-radius:0;" onclick="switchAdminTab('adminAuditLogs', this)">Security Logs</button>
                    <button class="context-menu-item" style="width:100%; border:none; background:none; text-align:left; border-radius:0;" onclick="switchAdminTab('adminSettings', this)">System Configuration</button>
                </div>

                <!-- Admin Tabs Body Scroll Container -->
                <div class="scrollable-y" style="flex-grow:1; padding:25px; background:var(--bg-primary);" id="adminTabsBody">
                    
                    <!-- Admin Tab 1: Dashboard Analytics -->
                    <div id="adminDashboardTab" class="admin-tab-content">
                        <div class="admin-stats-grid">
                            <div class="stat-card">
                                <div class="stat-icon">👥</div>
                                <div class="stat-info">
                                    <div class="stat-value" id="statEmployees">0</div>
                                    <div class="stat-label">Total Staff</div>
                                </div>
                            </div>
                            <div class="stat-card">
                                <div class="stat-icon accent">🟢</div>
                                <div class="stat-info">
                                    <div class="stat-value" id="statOnline">0</div>
                                    <div class="stat-label">Online Now</div>
                                </div>
                            </div>
                            <div class="stat-card">
                                <div class="stat-icon">💬</div>
                                <div class="stat-info">
                                    <div class="stat-value" id="statMessages">0</div>
                                    <div class="stat-label">Chats Today</div>
                                </div>
                            </div>
                            <div class="stat-card">
                                <div class="stat-icon warning">📅</div>
                                <div class="stat-info">
                                    <div class="stat-value" id="statTasks">0</div>
                                    <div class="stat-label">Active Tasks</div>
                                </div>
                            </div>
                        </div>

                        <!-- Graphical statistics charts -->
                        <div class="charts-row">
                            <div class="chart-card">
                                <div class="chart-title">Daily Messages Activity (Last 7 Days)</div>
                                <div class="chart-wrapper">
                                    <canvas id="dailyActivityChart"></canvas>
                                </div>
                            </div>
                            <div class="chart-card">
                                <div class="chart-title">Messages Volume by Department</div>
                                <div class="chart-wrapper">
                                    <canvas id="deptActivityChart"></canvas>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Admin Tab 2: Employee List CRUD -->
                    <div id="adminEmployeesTab" class="admin-tab-content" style="display:none;">
                        <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:15px;">
                            <h3 style="color:var(--text-primary);">Employee Database</h3>
                            <button class="btn-primary" onclick="showEmployeeCrudModal()">+ Add Employee</button>
                        </div>
                        <div class="admin-table-container scrollable-y" style="max-height: 480px;">
                            <table class="admin-table">
                                <thead>
                                    <tr>
                                        <th>ID</th>
                                        <th>Name</th>
                                        <th>Email</th>
                                        <th>Department</th>
                                        <th>Designation</th>
                                        <th>Role</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody id="adminEmployeesTableBody"></tbody>
                            </table>
                        </div>
                    </div>

                    <!-- Admin Tab 3: Department List CRUD -->
                    <div id="adminDepartmentsTab" class="admin-tab-content" style="display:none;">
                        <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:15px;">
                            <h3 style="color:var(--text-primary);">Corporate Departments</h3>
                            <button class="btn-primary" onclick="showDepartmentCrudModal()">+ Add Department</button>
                        </div>
                        <div class="admin-table-container">
                            <table class="admin-table">
                                <thead>
                                    <tr>
                                        <th>ID</th>
                                        <th>Department Name</th>
                                        <th>Manager</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody id="adminDepartmentsTableBody"></tbody>
                            </table>
                        </div>
                    </div>

                    <!-- Admin Tab 4: Security Audit Logs -->
                    <div id="adminAuditLogsTab" class="admin-tab-content" style="display:none;">
                        <h3 style="color:var(--text-primary); margin-bottom:15px;">Security Audit Logs</h3>
                        <div class="admin-table-container scrollable-y" style="max-height: 500px;">
                            <table class="admin-table" style="font-size:0.82rem;">
                                <thead>
                                    <tr>
                                        <th>Time</th>
                                        <th>Action</th>
                                        <th>Operator</th>
                                        <th>IP Address</th>
                                        <th>Log details</th>
                                    </tr>
                                </thead>
                                <tbody id="adminAuditLogsTableBody"></tbody>
                            </table>
                        </div>
                    </div>

                    <!-- Admin Tab 5: System settings Configurations -->
                    <div id="adminSettingsTab" class="admin-tab-content" style="display:none;">
                        <h3 style="color:var(--text-primary); margin-bottom:20px;">System Configuration Settings</h3>
                        <form id="adminSettingsForm" method="POST" style="max-width:600px; background:var(--bg-panel); border:1px solid var(--border-color); padding:20px; border-radius:8px;">
                            <div class="form-group-modal">
                                <label>Corporate Company Name</label>
                                <input type="text" name="company_name" id="setCompanyName" required>
                            </div>
                            <div class="form-group-modal">
                                <label>Maximum Login Attempts before lock</label>
                                <input type="number" name="max_failed_logins" id="setMaxLogins" required>
                            </div>
                            <div class="form-group-modal">
                                <label>Lockout Duration (seconds)</label>
                                <input type="number" name="lockout_duration" id="setLockout" required>
                            </div>
                            <div class="form-group-modal">
                                <label>Inactivity Session Timeout (seconds)</label>
                                <input type="number" name="session_timeout" id="setSessionTimeout" required>
                            </div>
                            <button type="submit" class="btn-primary">Update System Configuration</button>
                        </form>
                    </div>

                </div>
            </div>
        </div>
    </div>

    <!-- 8. Dynamic CRUD overlay helper modals inside admin -->
    <div class="modal-overlay" id="employeeCrudModal" style="z-index: 2000;">
        <div class="modal-content">
            <div class="modal-header">
                <div class="modal-title" id="employeeCrudModalTitle">Add New Employee</div>
                <button class="action-btn" onclick="toggleModal('employeeCrudModal')">✕</button>
            </div>
            <form id="employeeCrudForm" method="POST">
                <input type="hidden" name="id" id="crudEmployeeDbId">
                <div class="modal-body">
                    <div style="display:grid; grid-template-columns:1fr 1fr; gap:10px;">
                        <div class="form-group-modal">
                            <label>Employee ID</label>
                            <input type="text" name="employee_id" id="crudEmployeeId" required placeholder="e.g. EMP007">
                        </div>
                        <div class="form-group-modal">
                            <label>Full Name</label>
                            <input type="text" name="name" id="crudEmployeeName" required>
                        </div>
                    </div>
                    <div class="form-group-modal">
                        <label>Corporate Email</label>
                        <input type="email" name="email" id="crudEmployeeEmail" required>
                    </div>
                    <div class="form-group-modal">
                        <label>Security Password</label>
                        <input type="password" name="password" id="crudEmployeePassword" placeholder="Minimum 6 characters">
                        <span style="font-size:0.7rem; color:var(--text-muted);" id="crudEmployeePasswordHelp">Leave blank when editing user to retain old password.</span>
                    </div>
                    <div style="display:grid; grid-template-columns:1fr 1fr; gap:10px;">
                        <div class="form-group-modal">
                            <label>System Role</label>
                            <select name="role_id" id="crudEmployeeRoleId" required>
                                <option value="1">Admin</option>
                                <option value="2">Manager</option>
                                <option value="3" selected>Employee</option>
                            </select>
                        </div>
                        <div class="form-group-modal">
                            <label>Department</label>
                            <select name="department_id" id="crudEmployeeDeptId">
                                <option value="">-- None --</option>
                                <?php foreach ($departments as $dept): ?>
                                    <option value="<?= $dept['id'] ?>"><?= Validator::escape($dept['name']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                    <div style="display:grid; grid-template-columns:1fr 1fr; gap:10px;">
                        <div class="form-group-modal">
                            <label>Designation</label>
                            <input type="text" name="designation" id="crudEmployeeDesignation" placeholder="e.g. Senior Recruiter">
                        </div>
                        <div class="form-group-modal">
                            <label>Phone Number</label>
                            <input type="text" name="phone" id="crudEmployeePhone">
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn-secondary" onclick="toggleModal('employeeCrudModal')">Cancel</button>
                    <button type="submit" class="btn-primary" id="btnSubmitEmployeeCrud">Submit</button>
                </div>
            </form>
        </div>
    </div>

    <div class="modal-overlay" id="departmentCrudModal" style="z-index: 2000;">
        <div class="modal-content">
            <div class="modal-header">
                <div class="modal-title" id="departmentCrudModalTitle">Add New Department</div>
                <button class="action-btn" onclick="toggleModal('departmentCrudModal')">✕</button>
            </div>
            <form id="departmentCrudForm" method="POST">
                <input type="hidden" name="id" id="crudDeptId">
                <div class="modal-body">
                    <div class="form-group-modal">
                        <label>Department Name</label>
                        <input type="text" name="name" id="crudDeptName" required placeholder="e.g. Research & Development">
                    </div>
                    <div class="form-group-modal">
                        <label>Department Manager</label>
                        <select name="manager_id" id="crudDeptManagerId">
                            <option value="">-- None --</option>
                            <!-- Options populated dynamically from directory -->
                        </select>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn-secondary" onclick="toggleModal('departmentCrudModal')">Cancel</button>
                    <button type="submit" class="btn-primary" id="btnSubmitDeptCrud">Submit</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Right-click dropdown menu context action -->
    <div class="context-menu" id="messageContextMenu" style="display: none;">
        <div class="context-menu-item" onclick="contextActionTrigger('reply')">💬 Reply</div>
        <div class="context-menu-item" onclick="contextActionTrigger('star')">⭐ Star/Unstar</div>
        <div class="context-menu-item" id="contextEditBtn" onclick="contextActionTrigger('edit')">✏️ Edit Message</div>
        <div class="context-menu-item" id="contextDeleteBtn" onclick="contextActionTrigger('delete')" style="color: #dc3545;">🗑️ Delete Everyone</div>
    </div>

    <!-- Group Manage Members Modal -->
    <div class="modal-overlay" id="groupAddMemberModal">
        <div class="modal-content">
            <div class="modal-header">
                <div class="modal-title">Add Member to Group</div>
                <button class="action-btn" onclick="toggleModal('groupAddMemberModal')">✕</button>
            </div>
            <div class="modal-body">
                <div class="form-group-modal">
                    <input type="text" placeholder="Search employees..." oninput="filterAddMembersList(this.value)" id="groupAddMemberSearch">
                </div>
                <div id="groupAddMembersList" class="scrollable-y" style="max-height: 250px; display:flex; flex-direction:column; gap:8px;"></div>
            </div>
        </div>
    </div>

    <!-- ==================== FRONT-END API INTERACTION JAVASCRIPT ==================== -->
    <script>
        // Set environment globals
        window.CONFIG = {
            baseUrl: '<?= base_url() ?>',
            myUserId: <?= $myUserId ?>,
            myRole: '<?= $myRole ?>',
            csrfToken: '<?= Session::csrfToken() ?>'
        };
    </script>
    <script src="<?= base_url('js/api.js') ?>"></script>
    <script src="<?= base_url('js/sync.js') ?>"></script>
    <script src="<?= base_url('js/main.js') ?>"></script>
    <script src="<?= base_url('js/modules/chat.js') ?>"></script>
    <script src="<?= base_url('js/modules/groups.js') ?>"></script>
    <script src="<?= base_url('js/modules/tasks.js') ?>"></script>
    <script src="<?= base_url('js/modules/meetings.js') ?>"></script>
    <script src="<?= base_url('js/modules/polls.js') ?>"></script>
    <script src="<?= base_url('js/modules/admin.js') ?>"></script>
</body>
</html>
