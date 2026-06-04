/**
 * Meetings Scheduler & Reminders Client Script
 */

// Open meetings scheduler
async function openMeetingsPanel() {
    toggleModal('meetingsModal');
    toggleMeetingCreationForm(false);
    
    // Load lists
    loadMeetingsBoard();

    // Populate directory select for participants checklist
    try {
        const users = await API.get('api/directory');
        const list = document.getElementById('meetingParticipantsCheckboxList');
        if (list) {
            let html = '';
            users.forEach(u => {
                html += `
                    <label style="display:flex; align-items:center; gap:8px; cursor:pointer; font-size:0.82rem; color:var(--text-primary);">
                        <input type="checkbox" name="participants[]" value="${u.id}" style="width:auto; accent-color:var(--primary-color);">
                        <span>${u.name} (${u.designation || 'Staff'})</span>
                    </label>
                `;
            });
            list.innerHTML = html;
        }
    } catch (err) {
        console.error('Error fetching directory for meeting:', err);
    }
}

function toggleMeetingCreationForm(show) {
    const form = document.getElementById('createMeetingForm');
    if (form) form.style.display = show ? 'block' : 'none';
}

// Fetch user meetings
async function loadMeetingsBoard() {
    const container = document.getElementById('meetingsListingContainer');
    if (!container) return;

    container.innerHTML = '<div style="text-align:center; padding:20px; color:var(--text-secondary);">Loading meetings...</div>';

    try {
        const meetings = await API.get('api/meetings');

        if (meetings.length === 0) {
            container.innerHTML = '<div style="text-align:center; padding:40px; color:var(--text-secondary); font-size:0.9rem;">No meetings scheduled yet.</div>';
            return;
        }

        let html = '';
        meetings.forEach(mtg => {
            const organizer = mtg.organizer_name;
            const isCreator = mtg.created_by == CONFIG.myUserId;
            
            // Format response tags
            let responseTag = '';
            let actionBtn = '';
            
            if (isCreator) {
                responseTag = `<span style="font-size:0.7rem; background:var(--primary-light); color:var(--primary-color); border-radius:4px; padding:2px 8px; font-weight:600;">Host</span>`;
            } else {
                if (mtg.my_response === 'accepted') {
                    responseTag = `<span style="font-size:0.7rem; background:#c8e6c9; color:#43a047; border-radius:4px; padding:2px 8px; font-weight:600;">Accepted</span>`;
                } else if (mtg.my_response === 'declined') {
                    responseTag = `<span style="font-size:0.7rem; background:#ffcdd2; color:#e53935; border-radius:4px; padding:2px 8px; font-weight:600;">Declined</span>`;
                } else {
                    responseTag = `<span style="font-size:0.7rem; background:#efebe9; color:#6d4c41; border-radius:4px; padding:2px 8px; font-weight:600;">Invited</span>`;
                    
                    actionBtn = `
                        <div style="display:flex; gap:6px;">
                            <button class="btn-primary" style="font-size:0.72rem; padding:4px 8px;" onclick="respondToMeeting(${mtg.id}, 'accepted')">Accept</button>
                            <button class="btn-secondary" style="font-size:0.72rem; padding:4px 8px;" onclick="respondToMeeting(${mtg.id}, 'declined')">Decline</button>
                        </div>
                    `;
                }
            }

            html += `
                <div style="background:var(--bg-panel); border:1px solid var(--border-color); padding:16px; border-radius:8px; display:flex; flex-direction:column; gap:8px; box-shadow:var(--shadow-sm);">
                    <div style="display:flex; justify-content:space-between; align-items:flex-start; gap:10px;">
                        <h4 style="color:var(--text-primary); margin:0;">${mtg.title}</h4>
                        ${responseTag}
                    </div>
                    <p style="font-size:0.85rem; color:var(--text-secondary); line-height:1.4;">${mtg.description || 'No agenda configured.'}</p>
                    <div style="font-size:0.78rem; color:var(--text-muted);">
                        📅 Date: <strong>${mtg.meeting_date}</strong> • ⏰ Time: <strong>${mtg.meeting_time}</strong>
                    </div>
                    <div style="display:flex; justify-content:space-between; align-items:flex-end; font-size:0.75rem; color:var(--text-muted); border-top:1px solid var(--border-color); padding-top:8px; margin-top:4px;">
                        <div>
                            <div>Organizer: <strong>${organizer}</strong></div>
                            <div style="margin-top:2px; white-space:nowrap; overflow:hidden; text-overflow:ellipsis; max-width:350px;">Participants: <span style="color:var(--text-secondary);">${mtg.participants_list || 'None'}</span></div>
                        </div>
                        <div>
                            ${actionBtn}
                        </div>
                    </div>
                </div>
            `;
        });
        container.innerHTML = html;

    } catch (err) {
        container.innerHTML = `<div style="text-align:center; padding:20px; color:#f44336;">Failed to load meetings list: ${err.message}</div>`;
    }
}

// Respond meeting invitation
async function respondToMeeting(meetingId, responseVal) {
    try {
        await API.post('api/meetings/respond', { meeting_id: meetingId, status: responseVal });
        loadMeetingsBoard();
    } catch (err) {
        alert(err.message);
    }
}

// Schedule meeting Submit
document.getElementById('createMeetingForm').addEventListener('submit', async function(e) {
    e.preventDefault();
    const btn = document.getElementById('btnSubmitCreateMeeting');
    btn.disabled = true;
    btn.textContent = 'Scheduling...';

    const checked = [];
    document.querySelectorAll('#meetingParticipantsCheckboxList input:checked').forEach(c => checked.push(parseInt(c.value)));

    const title = this.title.value;
    const description = this.description.value;
    const meeting_date = this.meeting_date.value;
    const meeting_time = this.meeting_time.value;

    try {
        const res = await API.post('api/meetings/create', {
            title: title,
            description: description,
            meeting_date: meeting_date,
            meeting_time: meeting_time,
            participants: checked
        });
        alert(res.message);
        this.reset();
        toggleMeetingCreationForm(false);
        loadMeetingsBoard(); // Refresh list
    } catch (err) {
        alert(err.message);
    } finally {
        btn.disabled = false;
        btn.textContent = 'Schedule Meeting';
    }
});
