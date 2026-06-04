/**
 * Task Management Module Scripts
 */

// Open Tasks Modal Board
async function openTasksPanel() {
    toggleModal('tasksModal');
    toggleTaskCreationForm(false);
    
    // Load Tasks list
    loadTasksBoard();

    // Populate directory select for assignees checkbox list
    try {
        const users = await API.get('api/directory');
        const list = document.getElementById('taskAssigneesCheckboxList');
        if (list) {
            let html = '';
            users.forEach(u => {
                html += `
                    <label style="display:flex; align-items:center; gap:8px; cursor:pointer; font-size:0.82rem; color:var(--text-primary);">
                        <input type="checkbox" name="assignees[]" value="${u.id}" style="width:auto; accent-color:var(--primary-color);">
                        <span>${u.name} (${u.designation || 'Staff'})</span>
                    </label>
                `;
            });
            list.innerHTML = html;
        }
    } catch (err) {
        console.error('Error fetching directory for assignees:', err);
    }
}

// Toggle Task form display
function toggleTaskCreationForm(show) {
    const form = document.getElementById('createTaskForm');
    if (form) form.style.display = show ? 'block' : 'none';
}

// Fetch and load tasks lists
async function loadTasksBoard() {
    const container = document.getElementById('tasksListingContainer');
    if (!container) return;

    container.innerHTML = '<div style="text-align:center; padding:20px; color:var(--text-secondary);">Loading tasks board...</div>';

    try {
        const tasks = await API.get('api/tasks');
        
        if (tasks.length === 0) {
            container.innerHTML = '<div style="text-align:center; padding:40px; color:var(--text-secondary); font-size:0.9rem;">No tasks assigned or created yet.</div>';
            return;
        }

        let html = '';
        tasks.forEach(task => {
            const isCompleted = task.status === 'completed';
            const isOverdue = task.status !== 'completed' && new Date(task.due_date) < new Date();
            
            let statusBadge = `<span style="font-size:0.7rem; background:#ffe0b2; color:#fb8c00; border-radius:4px; padding:2px 8px; font-weight:600;">Pending</span>`;
            if (task.status === 'in_progress') {
                statusBadge = `<span style="font-size:0.7rem; background:#bbdefb; color:#1e88e5; border-radius:4px; padding:2px 8px; font-weight:600;">In Progress</span>`;
            } else if (isCompleted) {
                statusBadge = `<span style="font-size:0.7rem; background:#c8e6c9; color:#43a047; border-radius:4px; padding:2px 8px; font-weight:600;">Completed</span>`;
            } else if (isOverdue) {
                statusBadge = `<span style="font-size:0.7rem; background:#ffcdd2; color:#e53935; border-radius:4px; padding:2px 8px; font-weight:600;">Overdue</span>`;
            }

            const priorityBadge = `<span style="font-size:0.7rem; border:1px solid var(--border-dark); border-radius:4px; padding:2px 6px; text-transform:uppercase;">${task.priority}</span>`;

            // Display "Complete" action if assigned to current user
            let actionBtn = '';
            if (!isCompleted && task.is_assigned > 0) {
                actionBtn = `<button class="btn-primary" style="font-size:0.75rem; padding:4px 10px;" onclick="updateTaskStatus(${task.id}, 'completed')">Done</button>`;
                if (task.status === 'pending') {
                    actionBtn = `
                        <button class="btn-secondary" style="font-size:0.75rem; padding:4px 10px; margin-right:6px;" onclick="updateTaskStatus(${task.id}, 'in_progress')">Start</button>
                        ${actionBtn}
                    `;
                }
            }

            html += `
                <div style="background:var(--bg-panel); border:1px solid var(--border-color); padding:16px; border-radius:8px; display:flex; flex-direction:column; gap:8px; box-shadow:var(--shadow-sm);">
                    <div style="display:flex; justify-content:space-between; align-items:flex-start; gap:10px;">
                        <h4 style="color:var(--text-primary); margin:0;">${task.title}</h4>
                        <div style="display:flex; gap:6px;">
                            ${statusBadge}
                            ${priorityBadge}
                        </div>
                    </div>
                    <p style="font-size:0.85rem; color:var(--text-secondary); line-height:1.4;">${task.description || 'No description provided.'}</p>
                    <div style="display:flex; justify-content:space-between; align-items:center; font-size:0.78rem; color:var(--text-muted); border-top:1px solid var(--border-color); padding-top:8px; margin-top:4px;">
                        <div>
                            <div>Due: <strong>${task.due_date}</strong></div>
                            <div style="margin-top:2px;">Assigned: <span style="color:var(--text-secondary);">${task.assignees_list || 'Nobody'}</span></div>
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
        container.innerHTML = `<div style="text-align:center; padding:20px; color:#f44336;">Failed to load board: ${err.message}</div>`;
    }
}

// Update task status (AJAX post)
async function updateTaskStatus(taskId, statusVal) {
    try {
        await API.post('api/tasks/status', { task_id: taskId, status: statusVal });
        loadTasksBoard(); // Refresh list
    } catch (err) {
        alert(err.message);
    }
}

// Create Task Submit
document.getElementById('createTaskForm').addEventListener('submit', async function(e) {
    e.preventDefault();
    const btn = document.getElementById('btnSubmitCreateTask');
    btn.disabled = true;
    btn.textContent = 'Assigning...';

    // Parse checkboxes manually
    const checked = [];
    document.querySelectorAll('#taskAssigneesCheckboxList input:checked').forEach(c => checked.push(parseInt(c.value)));

    const title = this.title.value;
    const description = this.description.value;
    const priority = this.priority.value;
    const due_date = this.due_date.value;

    try {
        const res = await API.post('api/tasks/create', {
            title: title,
            description: description,
            priority: priority,
            due_date: due_date,
            assignees: checked
        });
        alert(res.message);
        this.reset();
        toggleTaskCreationForm(false);
        loadTasksBoard(); // Refresh list
    } catch (err) {
        alert(err.message);
    } finally {
        btn.disabled = false;
        btn.textContent = 'Assign Task';
    }
});
