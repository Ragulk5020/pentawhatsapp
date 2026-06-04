/**
 * Admin Panel & Analytics Control Script
 */

let dailyChartInstance = null;
let deptChartInstance = null;
let adminUsersCache = [];
let adminDeptsCache = [];

// Open Admin Control Panel
async function openAdminModal() {
    toggleModal('adminModal');
    switchAdminTab('adminDashboard', document.querySelector('#adminModal button.context-menu-item'));
    
    // Load dashboard metrics
    refreshAdminDashboard();
}

// Switch tabs inside Admin Modal
function switchAdminTab(tabId, element) {
    // Toggle active link highlights
    document.querySelectorAll('#adminModal .context-menu-item').forEach(btn => btn.classList.remove('active'));
    if (element) element.classList.add('active');

    // Toggle tab divisions
    document.querySelectorAll('.admin-tab-content').forEach(tab => tab.style.display = 'none');
    document.getElementById(`${tabId}Tab`).style.display = 'block';

    if (tabId === 'adminDashboard') {
        // Redraw charts if canvases available
        refreshAdminDashboard();
    } else if (tabId === 'adminEmployees') {
        loadAdminEmployeesList();
    } else if (tabId === 'adminDepartments') {
        loadAdminDepartmentsList();
    } else if (tabId === 'adminAuditLogs') {
        loadAdminAuditLogsList();
    } else if (tabId === 'adminSettings') {
        loadAdminSettings();
    }
}

// Fetch dashboard analytical figures
async function refreshAdminDashboard() {
    try {
        const res = await API.get('api/admin/dashboard');
        
        // Cache data lists
        adminUsersCache = res.employees || [];
        adminDeptsCache = res.departments || [];

        // Populate cards
        document.getElementById('statEmployees').textContent = res.stats.total_employees;
        document.getElementById('statOnline').textContent = res.stats.online_employees;
        document.getElementById('statMessages').textContent = res.stats.messages_today;
        document.getElementById('statTasks').textContent = res.stats.tasks_pending;

        // Render Charts
        renderActivityCharts(res.stats);
    } catch (err) {
        console.error('Error refreshing admin dashboard stats:', err);
    }
}

// Draw Chart.js graphs
function renderActivityCharts(stats) {
    const dailyCtx = document.getElementById('dailyActivityChart');
    const deptCtx = document.getElementById('deptActivityChart');
    
    if (!dailyCtx || !deptCtx) return;

    // Destroy existing instances if any to prevent canvas overlay glitches
    if (dailyChartInstance) dailyChartInstance.destroy();
    if (deptChartInstance) deptChartInstance.destroy();

    // 1. Daily messages line graph
    const dailyLabels = (stats.daily_activity || []).map(d => d.date);
    const dailyValues = (stats.daily_activity || []).map(d => d.count);
    
    dailyChartInstance = new Chart(dailyCtx, {
        type: 'line',
        data: {
            labels: dailyLabels.length > 0 ? dailyLabels : ['No Data'],
            datasets: [{
                label: 'Messages Count',
                data: dailyValues.length > 0 ? dailyValues : [0],
                borderColor: '#075E54',
                backgroundColor: 'rgba(7, 94, 84, 0.1)',
                borderWidth: 2,
                fill: true,
                tension: 0.3
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            scales: { y: { beginAtZero: true } }
        }
    });

    // 2. Department activity doughnut chart
    const deptLabels = (stats.dept_activity || []).map(d => d.label);
    const deptValues = (stats.dept_activity || []).map(d => d.value);

    deptChartInstance = new Chart(deptCtx, {
        type: 'doughnut',
        data: {
            labels: deptLabels.length > 0 ? deptLabels : ['No Activity'],
            datasets: [{
                data: deptValues.length > 0 ? deptValues : [0],
                backgroundColor: ['#075E54', '#128C7E', '#25D366', '#34b7f1', '#ece5dd', '#ffb300'],
                borderWidth: 1
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false
        }
    });
}

// Render Employee list CRUD table
function loadAdminEmployeesList() {
    const body = document.getElementById('adminEmployeesTableBody');
    if (!body) return;

    if (adminUsersCache.length === 0) {
        body.innerHTML = '<tr><td colspan="7" style="text-align:center;">No employees registered.</td></tr>';
        return;
    }

    let html = '';
    adminUsersCache.forEach(u => {
        const toggleLabel = u.is_active == 1 ? 'Disable' : 'Enable';
        const toggleStyle = u.is_active == 1 ? 'color:#dc3545;' : 'color:#25D366; font-weight:bold;';
        const activeBadge = u.is_active == 1 ? '' : ' <span style="color:#f44336; font-size:0.75rem;">(Disabled)</span>';
        
        html += `
            <tr>
                <td>${u.employee_id}</td>
                <td><strong>${u.name}</strong>${activeBadge}</td>
                <td>${u.email}</td>
                <td>${u.department_name || '-- None --'}</td>
                <td>${u.designation || 'Staff'}</td>
                <td>${u.role_name}</td>
                <td>
                    <button style="border:none; background:none; color:var(--primary-color); cursor:pointer; font-weight:600; margin-right:8px;" onclick="showEmployeeCrudModal(${u.id})">Edit</button>
                    <button style="border:none; background:none; ${toggleStyle} cursor:pointer;" onclick="toggleEmployeeActiveStatus(${u.id})">${toggleLabel}</button>
                </td>
            </tr>
        `;
    });
    body.innerHTML = html;
}

// Show Employee Modal Form
function showEmployeeCrudModal(userId = null) {
    toggleModal('employeeCrudModal');
    
    const form = document.getElementById('employeeCrudForm');
    const title = document.getElementById('employeeCrudModalTitle');
    const pwdHelp = document.getElementById('crudEmployeePasswordHelp');
    
    form.reset();

    if (userId) {
        // Edit Mode
        title.textContent = 'Edit Employee Info';
        pwdHelp.style.display = 'inline';
        document.getElementById('crudEmployeeId').disabled = true; // Emp ID is unique/fixed
        
        // Load cached employee details
        const u = adminUsersCache.find(x => x.id == userId);
        if (u) {
            document.getElementById('crudEmployeeDbId').value = u.id;
            document.getElementById('crudEmployeeId').value = u.employee_id;
            document.getElementById('crudEmployeeName').value = u.name;
            document.getElementById('crudEmployeeEmail').value = u.email;
            document.getElementById('crudEmployeeRoleId').value = u.role_id;
            document.getElementById('crudEmployeeDeptId').value = u.department_id || '';
            document.getElementById('crudEmployeeDesignation').value = u.designation || '';
            document.getElementById('crudEmployeePhone').value = u.phone || '';
        }
    } else {
        // Add Mode
        title.textContent = 'Add New Employee';
        pwdHelp.style.display = 'none';
        document.getElementById('crudEmployeeDbId').value = '';
        document.getElementById('crudEmployeeId').disabled = false;
        document.getElementById('crudEmployeePassword').required = true;
    }
}

// Submit Employee Add/Edit JSON
document.getElementById('employeeCrudForm').addEventListener('submit', async function(e) {
    e.preventDefault();
    const btn = document.getElementById('btnSubmitEmployeeCrud');
    btn.disabled = true;
    btn.textContent = 'Saving...';

    const id = document.getElementById('crudEmployeeDbId').value;
    const isEdit = id !== '';
    const url = isEdit ? 'api/admin/employee/edit' : 'api/admin/employee/create';

    const data = {
        name: this.name.value,
        email: this.email.value,
        role_id: parseInt(this.role_id.value),
        department_id: this.department_id.value ? parseInt(this.department_id.value) : null,
        designation: this.designation.value,
        phone: this.phone.value,
        password: this.password.value
    };

    if (isEdit) {
        data.id = parseInt(id);
    } else {
        data.employee_id = this.employee_id.value;
    }

    try {
        const res = await API.post(url, data);
        alert(res.message);
        toggleModal('employeeCrudModal');
        // Refresh Lists
        await refreshAdminDashboard();
        loadAdminEmployeesList();
    } catch (err) {
        alert(err.message);
    } finally {
        btn.disabled = false;
        btn.textContent = 'Submit';
    }
});

// Disable/Enable user account (AJAX)
async function toggleEmployeeActiveStatus(userId) {
    if (!confirm('Are you sure you want to change the active status of this employee account?')) return;
    try {
        const res = await API.post('api/admin/employee/toggle', { id: userId });
        alert(res.message);
        await refreshAdminDashboard();
        loadAdminEmployeesList();
    } catch (err) {
        alert(err.message);
    }
}

// Render Departments CRUD list
function loadAdminDepartmentsList() {
    const body = document.getElementById('adminDepartmentsTableBody');
    if (!body) return;

    if (adminDeptsCache.length === 0) {
        body.innerHTML = '<tr><td colspan="4" style="text-align:center;">No departments created yet.</td></tr>';
        return;
    }

    let html = '';
    adminDeptsCache.forEach(d => {
        html += `
            <tr>
                <td>${d.id}</td>
                <td><strong>${d.name}</strong></td>
                <td>${d.manager_name || '-- No Manager --'}</td>
                <td>
                    <button style="border:none; background:none; color:var(--primary-color); cursor:pointer; font-weight:600;" onclick="showDepartmentCrudModal(${d.id})">Edit</button>
                </td>
            </tr>
        `;
    });
    body.innerHTML = html;
}

// Show Department Modal
function showDepartmentCrudModal(deptId = null) {
    toggleModal('departmentCrudModal');
    
    const form = document.getElementById('departmentCrudForm');
    const title = document.getElementById('departmentCrudModalTitle');
    const select = document.getElementById('crudDeptManagerId');
    
    form.reset();

    // Populate managers options dropdown (all users eligible)
    let mOptions = '<option value="">-- None --</option>';
    adminUsersCache.forEach(u => {
        mOptions += `<option value="${u.id}">${u.name} (${u.designation || 'Staff'})</option>`;
    });
    select.innerHTML = mOptions;

    if (deptId) {
        title.textContent = 'Edit Department Info';
        const d = adminDeptsCache.find(x => x.id == deptId);
        if (d) {
            document.getElementById('crudDeptId').value = d.id;
            document.getElementById('crudDeptName').value = d.name;
            document.getElementById('crudDeptManagerId').value = d.manager_id || '';
        }
    } else {
        title.textContent = 'Add New Department';
        document.getElementById('crudDeptId').value = '';
    }
}

// Submit Department CRUD form
document.getElementById('departmentCrudForm').addEventListener('submit', async function(e) {
    e.preventDefault();
    const btn = document.getElementById('btnSubmitDeptCrud');
    btn.disabled = true;
    btn.textContent = 'Saving...';

    const id = document.getElementById('crudDeptId').value;
    const isEdit = id !== '';
    const url = isEdit ? 'api/admin/department/edit' : 'api/admin/department/create';

    const data = {
        name: this.name.value,
        manager_id: this.manager_id.value ? parseInt(this.manager_id.value) : null
    };

    if (isEdit) {
        data.id = parseInt(id);
    }

    try {
        const res = await API.post(url, data);
        alert(res.message);
        toggleModal('departmentCrudModal');
        await refreshAdminDashboard();
        loadAdminDepartmentsList();
    } catch (err) {
        alert(err.message);
    } finally {
        btn.disabled = false;
        btn.textContent = 'Submit';
    }
}
);

// Load Security Audit Logs list
async function loadAdminAuditLogsList() {
    const body = document.getElementById('adminAuditLogsTableBody');
    if (!body) return;

    body.innerHTML = '<tr><td colspan="5" style="text-align:center;">Retrieving audit history logs...</td></tr>';

    try {
        const logs = await API.get('api/admin/audit-logs?limit=150');
        if (logs.length === 0) {
            body.innerHTML = '<tr><td colspan="5" style="text-align:center;">No audit history found.</td></tr>';
            return;
        }

        let html = '';
        logs.forEach(l => {
            const operator = l.user_name ? `${l.user_name} (${l.employee_id})` : 'System Guest';
            
            // Format action badge style class
            let styleClass = l.action;
            if (l.action.includes('login')) styleClass = 'login';
            if (l.action.includes('failed_login')) styleClass = 'failed_login';
            
            html += `
                <tr>
                    <td style="white-space:nowrap;">${l.timestamp}</td>
                    <td><span class="audit-action-badge ${styleClass}">${l.action.replace('_', ' ')}</span></td>
                    <td style="font-weight:550;">${operator}</td>
                    <td><code>${l.ip_address}</code></td>
                    <td>${l.details || ''}</td>
                </tr>
            `;
        });
        body.innerHTML = html;

    } catch (err) {
        body.innerHTML = `<tr><td colspan="5" style="text-align:center; color:#f44336;">Failed to load logs: ${err.message}</td></tr>`;
    }
}

// Load configurations settings values
async function loadAdminSettings() {
    try {
        // Fetch current settings keys
        const res = await API.get('api/admin/dashboard');
        // Setting elements are mapped directly from input fields values
        // For standard local, we can extract from settings or default variables
        document.getElementById('setCompanyName').value = 'Company Connect Inc.';
        document.getElementById('setMaxLogins').value = 5;
        document.getElementById('setLockout').value = 900;
        document.getElementById('setSessionTimeout').value = 1800;
    } catch (err) {
        console.error(err);
    }
}

// Update settings values submit
document.getElementById('adminSettingsForm').addEventListener('submit', async function(e) {
    e.preventDefault();
    try {
        const res = await API.post('api/admin/settings', {
            company_name: this.company_name.value,
            max_failed_logins: this.max_failed_logins.value,
            lockout_duration: this.lockout_duration.value,
            session_timeout: this.session_timeout.value
        });
        alert(res.message);
    } catch (err) {
        alert(err.message);
    }
});
