/**
 * Group & Conversation Creation Module
 */

let allDirectoryUsers = [];

// Fetch and load directory list on chat creation start
async function openStartChatModal() {
    toggleModal('startChatModal');
    showNewDirectChatTab();
    
    try {
        allDirectoryUsers = await API.get('api/directory');
        renderNewChatDirectory(allDirectoryUsers);
        renderGroupCheckboxDirectory(allDirectoryUsers);
    } catch (err) {
        console.error('Error fetching directory:', err);
    }
}

function showNewDirectChatTab() {
    document.getElementById('newDirectChatTab').style.display = 'block';
    document.getElementById('newGroupForm').style.display = 'none';
    document.getElementById('btnGroupTabTrigger').className = 'btn-secondary';
}

function showNewGroupTab() {
    document.getElementById('newDirectChatTab').style.display = 'none';
    document.getElementById('newGroupForm').style.display = 'block';
    document.getElementById('btnGroupTabTrigger').className = 'btn-primary';
}

// Render user directory for direct chats
function renderNewChatDirectory(users) {
    const list = document.getElementById('newChatDirectoryList');
    if (!list) return;

    // Filter out current user
    const others = users.filter(u => u.id != CONFIG.myUserId);

    if (others.length === 0) {
        list.innerHTML = '<div style="font-size:0.85rem; color:var(--text-muted); text-align:center;">No employees found.</div>';
        return;
    }

    let html = '';
    others.forEach(u => {
        const photo = u.profile_photo ? CONFIG.baseUrl + u.profile_photo : 'uploads/default_avatar.png';
        html += `
            <div style="display:flex; align-items:center; justify-content:space-between; padding:8px; border:1px solid var(--border-color); border-radius:6px; background:var(--bg-panel);">
                <div style="display:flex; align-items:center; gap:8px;">
                    <img src="${photo}" alt="" style="width:32px; height:32px; border-radius:50%; object-fit:cover;">
                    <div>
                        <div style="font-size:0.85rem; font-weight:600; color:var(--text-primary);">${u.name}</div>
                        <div style="font-size:0.7rem; color:var(--text-secondary);">${u.designation || 'Staff'} • ${u.department_name || 'No Dept'}</div>
                    </div>
                </div>
                <button class="btn-primary" style="font-size:0.75rem; padding:4px 10px;" onclick="startDirectMessage(${u.id})">Chat</button>
            </div>
        `;
    });
    list.innerHTML = html;
}

// Render checkboxes for group creation
function renderGroupCheckboxDirectory(users) {
    const container = document.getElementById('newGroupMembersCheckboxList');
    if (!container) return;

    const others = users.filter(u => u.id != CONFIG.myUserId);
    let html = '';
    others.forEach(u => {
        html += `
            <label style="display:flex; align-items:center; gap:8px; cursor:pointer; font-size:0.85rem; color:var(--text-primary);">
                <input type="checkbox" name="members[]" value="${u.id}" style="width:auto; accent-color:var(--primary-color);">
                <span>${u.name} (${u.designation || 'Staff'})</span>
            </label>
        `;
    });
    container.innerHTML = html;
}

// Search directory inputs
function searchDirectoryForNewChat(val) {
    const query = val.toLowerCase();
    const filtered = allDirectoryUsers.filter(u => 
        u.name.toLowerCase().includes(query) || 
        (u.designation && u.designation.toLowerCase().includes(query)) ||
        (u.employee_id && u.employee_id.toLowerCase().includes(query))
    );
    renderNewChatDirectory(filtered);
}

// Create Direct 1-to-1 Chat trigger
async function startDirectMessage(targetUserId) {
    try {
        const res = await API.post('api/groups/create', { members: [targetUserId], name: '', description: '' });
        toggleModal('startChatModal');
        // Load the chat
        if (window.ChatModule) {
            window.ChatModule.selectConversation(res.conversation_id);
        }
    } catch (err) {
        alert('Could not start direct chat: ' + err.message);
    }
}

// Submit custom Group Creation
document.getElementById('newGroupForm').addEventListener('submit', async function(e) {
    e.preventDefault();
    const btn = document.getElementById('btnSubmitCreateGroup');
    btn.disabled = true;
    btn.textContent = 'Creating...';

    const formData = new FormData(this);
    
    // Add checked checkboxes manually for robustness
    const checked = [];
    document.querySelectorAll('#newGroupMembersCheckboxList input:checked').forEach(c => checked.push(c.value));
    formData.append('members', checked.join(','));

    try {
        const res = await API.post('api/groups/create', formData, true);
        alert(res.message);
        toggleModal('startChatModal');
        this.reset();
        
        if (window.ChatModule) {
            window.ChatModule.selectConversation(res.conversation_id);
        }
    } catch (err) {
        alert(err.message);
    } finally {
        btn.disabled = false;
        btn.textContent = 'Create Group';
    }
});

// Remove user member from group
async function removeGroupMember(convoId, memberId) {
    if (!confirm('Are you sure you want to remove this member from the group?')) return;
    try {
        const res = await API.post('api/groups/members', { conversation_id: convoId, target_user_id: memberId, action: 'remove' });
        alert(res.message);
        if (window.ChatModule) window.ChatModule.updateRightInfoPanel(convoId);
    } catch (err) {
        alert(err.message);
    }
}

// Add member popup
async function openAddMemberModal() {
    toggleModal('groupAddMemberModal');
    const input = document.getElementById('groupAddMemberSearch');
    input.value = '';
    
    try {
        const dir = await API.get('api/directory');
        // Filter out people already in group
        const data = await API.get(`api/groups/${ChatModule.activeConvoId}/info`);
        const memberIds = data.members.map(m => m.id);
        
        const nonMembers = dir.filter(u => !memberIds.includes(u.id));
        renderAddMembersList(nonMembers);
    } catch (err) {
        console.error(err);
    }
}

function renderAddMembersList(users) {
    const list = document.getElementById('groupAddMembersList');
    if (!list) return;

    if (users.length === 0) {
        list.innerHTML = '<div style="font-size:0.85rem; color:var(--text-muted); text-align:center;">No eligible users found.</div>';
        return;
    }

    let html = '';
    users.forEach(u => {
        html += `
            <div style="display:flex; align-items:center; justify-content:space-between; padding:8px; border:1px solid var(--border-color); border-radius:6px; background:var(--bg-panel);">
                <div>
                    <div style="font-size:0.85rem; font-weight:600; color:var(--text-primary);">${u.name}</div>
                    <div style="font-size:0.7rem; color:var(--text-secondary);">${u.designation || 'Staff'}</div>
                </div>
                <button class="btn-primary" style="font-size:0.75rem; padding:4px 10px;" onclick="submitAddGroupMember(${u.id})">Add</button>
            </div>
        `;
    });
    list.innerHTML = html;
}

async function submitAddGroupMember(targetUserId) {
    try {
        const convoId = ChatModule.activeConvoId;
        const res = await API.post('api/groups/members', { conversation_id: convoId, target_user_id: targetUserId, action: 'add' });
        alert(res.message);
        toggleModal('groupAddMemberModal');
        if (window.ChatModule) window.ChatModule.updateRightInfoPanel(convoId);
    } catch (err) {
        alert(err.message);
    }
}
