/**
 * Base UI Manager, Layout controls and Settings
 */

// Theme Management (Light/Dark Toggle)
function toggleTheme() {
    const currentTheme = document.documentElement.getAttribute('data-theme') || 'light';
    const newTheme = currentTheme === 'light' ? 'dark' : 'light';
    document.documentElement.setAttribute('data-theme', newTheme);
    localStorage.setItem('theme', newTheme);
}

// Modal open/close utilities
function toggleModal(modalId) {
    const modal = document.getElementById(modalId);
    if (!modal) return;
    
    if (modal.classList.contains('open')) {
        modal.classList.remove('open');
    } else {
        modal.classList.add('open');
        // If it's a CRUD modal, populate directory options where relevant
        if (modalId === 'startChatModal') {
            searchDirectoryForNewChat('');
        }
    }
}

// Collapsible Right Panel Toggle
function toggleRightSidebar() {
    const right = document.getElementById('rightSidebar');
    if (!right) return;
    right.classList.toggle('collapsed');
}

// Mobile Chat Area Toggles
function closeActiveChatOnMobile() {
    const app = document.getElementById('appContainer');
    app.classList.remove('show-chat');
    if (window.ChatModule) {
        window.ChatModule.activeConvoId = 0;
    }
}

// Update My Status Presence
async function updateMyOnlineStatus(statusVal) {
    try {
        await API.post('api/profile/status', { status: statusVal });
        // Immediate sync
        if (window.SyncEngine) window.SyncEngine.sync();
    } catch (err) {
        alert('Failed to update status presence: ' + err.message);
    }
}

// Preview avatar image upon profile edit selection
function previewProfilePhoto(input) {
    if (input.files && input.files[0]) {
        const reader = new FileReader();
        reader.onload = function(e) {
            document.getElementById('profileModalPreview').src = e.target.result;
        };
        reader.readAsDataURL(input.files[0]);
    }
}

// Handle Profile Updates Submit
document.getElementById('profileUpdateForm').addEventListener('submit', async function(e) {
    e.preventDefault();
    const btn = document.getElementById('btnUpdateProfile');
    btn.disabled = true;
    btn.textContent = 'Updating...';

    const formData = new FormData(this);
    try {
        const res = await API.post('api/profile/update', formData, true);
        alert(res.message);
        toggleModal('profileModal');
        // Sync header displays
        document.getElementById('myAvatarHeader').src = CONFIG.baseUrl + res.photo_url;
        document.getElementById('myNameHeader').textContent = res.name;
    } catch (err) {
        alert(err.message);
    } finally {
        btn.disabled = false;
        btn.textContent = 'Save Changes';
    }
});

// Setup initial state on DOM Content Loaded
document.addEventListener('DOMContentLoaded', () => {
    // Theme recovery from storage
    const savedTheme = localStorage.getItem('theme') || 'light';
    document.documentElement.setAttribute('data-theme', savedTheme);

    // Click outside handler for context menu
    document.addEventListener('click', (e) => {
        const menu = document.getElementById('messageContextMenu');
        if (menu && !menu.contains(e.target)) {
            menu.style.display = 'none';
        }
    });
});
