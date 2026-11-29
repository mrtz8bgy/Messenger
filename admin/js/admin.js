// ========== متغیرها ==========
let currentUserPage = 1;
let currentMessagePage = 1;
let currentUserSearch = '';
let currentMessageSearch = '';

// ========== بررسی احراز هویت ==========
$(document).ready(function() {
    checkAdminAuth();
    
    // منوی سایدبار
    $('.menu-item').click(function() {
        $('.menu-item').removeClass('active');
        $(this).addClass('active');
        const page = $(this).data('page');
        $('.content-panel').removeClass('active');
        $('#' + page + 'Panel').addClass('active');
        
        if (page === 'dashboard') loadDashboard();
        if (page === 'users') loadUsers();
        if (page === 'messages') loadMessages();
        if (page === 'groups') loadGroups();
    });
    
    // Select All functionality
    $(document).on('change', '.select-all', function() {
        const table = $(this).data('table');
        const isChecked = $(this).is(':checked');
        $(`#${table}List input[type="checkbox"]`).prop('checked', isChecked);
    });
    
    // بارگذاری اولیه
    loadDashboard();
});

function checkAdminAuth() {
    const admin = localStorage.getItem('admin');
    if (!admin) {
        window.location.href = 'login.html';
        return;
    }
    try {
        const adminData = JSON.parse(admin);
        $('#adminName').text(adminData.full_name || adminData.username);
    } catch(e) {
        console.error(e);
    }
}

function toggleSidebar() {
    $('#sidebar').toggleClass('open');
}

function logout() {
    localStorage.removeItem('admin');
    localStorage.removeItem('admin_token');
    window.location.href = 'login.html';
}

// ========== Dashboard ==========
async function loadDashboard() {
    console.log('Loading dashboard...');
    try {
        // آمار کاربران
        const usersRes = await fetch('api/admin-users.php?action=stats');
        const usersData = await usersRes.json();
        console.log('Users stats:', usersData);
        if (usersData.success) {
            $('#totalUsers').text(usersData.stats.total || 0);
            $('#onlineUsers').text(usersData.stats.online || 0);
        }
        
        // آمار پیام‌ها
        const messagesRes = await fetch('api/admin-messages.php?action=stats');
        const messagesData = await messagesRes.json();
        console.log('Messages stats:', messagesData);
        if (messagesData.success) {
            $('#totalMessages').text(messagesData.stats.total || 0);
            $('#todayMessages').text(messagesData.stats.today || 0);
        }
        
        // آمار گروه‌ها
        const groupsRes = await fetch('api/admin-groups.php?action=stats');
        const groupsData = await groupsRes.json();
        console.log('Groups stats:', groupsData);
        if (groupsData.success) {
            $('#totalGroups').text(groupsData.stats.total || 0);
        }
    } catch(e) {
        console.error('Dashboard error:', e);
        showNotification('خطا در بارگذاری داشبورد', true);
    }
}

// ========== Users Management ==========
async function loadUsers() {
    console.log('Loading users...');
    try {
        const res = await fetch(`api/admin-users.php?action=list&page=${currentUserPage}&search=${currentUserSearch}`);
        const data = await res.json();
        console.log('Users data:', data);
        if (data.success) {
            renderUsers(data.users);
            renderPagination('users', data.total, data.page, data.limit);
        } else {
            showNotification(data.message || 'خطا در بارگذاری کاربران', true);
        }
    } catch(e) {
        console.error('Users error:', e);
        showNotification('خطا در ارتباط با سرور', true);
    }
}

function renderUsers(users) {
    const container = $('#usersList');
    container.empty();
    
    if (!users || users.length === 0) {
        container.html('<tr><td colspan="9" style="text-align:center;">هیچ کاربری یافت نشد</td></tr>');
        return;
    }
    
    users.forEach(user => {
        const statusClass = user.is_active ? 'status-active' : 'status-inactive';
        const statusText = user.is_active ? 'فعال' : 'غیرفعال';
        const onlineClass = user.is_online ? 'status-active' : 'status-inactive';
        const onlineText = user.is_online ? 'آنلاین' : 'آفلاین';
        
        container.append(`
            <tr>
                <td class="checkbox-col"><input type="checkbox" class="user-checkbox" value="${user.id}"></td>
                <td>${user.id}</td>
                <td>${escapeHtml(user.username)}</td>
                <td>${user.phone}</td>
                <td>${user.email || '-'}</td>
                <td><span class="status-badge ${statusClass}">${statusText}</span> / <span class="status-badge ${onlineClass}">${onlineText}</span></td>
                <td><span class="status-badge">${user.role || 'user'}</span></td>
                <td>${formatDate(user.created_at)}</td>
                <td>
                    <button class="btn btn-warning btn-sm" onclick="toggleUserStatus(${user.id}, ${!user.is_active})"><i class="fas fa-power-off"></i></button>
                    <button class="btn btn-danger btn-sm" onclick="deleteUser(${user.id})"><i class="fas fa-trash"></i></button>
                </td>
            </tr>
        `);
    });
}

function searchUsers() {
    currentUserSearch = $('#userSearch').val();
    currentUserPage = 1;
    loadUsers();
}

async function toggleUserStatus(id, newStatus) {
    try {
        const res = await fetch('api/admin-users.php?action=toggleStatus', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ id, is_active: newStatus ? 1 : 0 })
        });
        const data = await res.json();
        if (data.success) {
            showNotification('وضعیت کاربر تغییر کرد');
            loadUsers();
            loadDashboard();
        } else {
            showNotification(data.message || 'خطا در تغییر وضعیت', true);
        }
    } catch(e) {
        showNotification('خطا در ارتباط با سرور', true);
    }
}

async function deleteUser(id) {
    if (!confirm('آیا از حذف این کاربر مطمئن هستید؟ همه پیام‌های این کاربر نیز حذف خواهد شد.')) return;
    
    try {
        const res = await fetch('api/admin-users.php?action=delete', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ id })
        });
        const data = await res.json();
        if (data.success) {
            showNotification('کاربر با موفقیت حذف شد');
            loadUsers();
            loadDashboard();
        } else {
            showNotification(data.message || 'خطا در حذف کاربر', true);
        }
    } catch(e) {
        showNotification('خطا در ارتباط با سرور', true);
    }
}

// ========== Messages Management ==========
async function loadMessages() {
    console.log('Loading messages...');
    try {
        const res = await fetch(`api/admin-messages.php?action=list&page=${currentMessagePage}&search=${currentMessageSearch}`);
        const data = await res.json();
        console.log('Messages data:', data);
        if (data.success) {
            renderMessages(data.messages);
            renderPagination('messages', data.total, data.page, data.limit);
        } else {
            showNotification(data.message || 'خطا در بارگذاری پیام‌ها', true);
        }
    } catch(e) {
        console.error('Messages error:', e);
        showNotification('خطا در ارتباط با سرور', true);
    }
}

function renderMessages(messages) {
    const container = $('#messagesList');
    container.empty();
    
    if (!messages || messages.length === 0) {
        container.html('<tr><td colspan="7" style="text-align:center;">هیچ پیامی یافت نشد</td></tr>');
        return;
    }
    
    messages.forEach(msg => {
        container.append(`
            <tr>
                <td class="checkbox-col"><input type="checkbox" class="message-checkbox" value="${msg.id}"></td>
                <td>${msg.id}</td>
                <td>${escapeHtml(msg.sender_name || '-')}</td>
                <td>${escapeHtml(msg.receiver_name || '-')}</td>
                <td style="max-width:300px; overflow:hidden; text-overflow:ellipsis; white-space:nowrap;">${escapeHtml(msg.message || '')}</td>
                <td>${formatDateTime(msg.created_at)}</td>
                <td>
                    <button class="btn btn-danger btn-sm" onclick="deleteMessage(${msg.id})"><i class="fas fa-trash"></i></button>
                </td>
            </tr>
        `);
    });
}

function searchMessages() {
    currentMessageSearch = $('#messageSearch').val();
    currentMessagePage = 1;
    loadMessages();
}

async function deleteMessage(id) {
    if (!confirm('آیا از حذف این پیام مطمئن هستید؟')) return;
    
    try {
        const res = await fetch('api/admin-messages.php?action=delete', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ id })
        });
        const data = await res.json();
        if (data.success) {
            showNotification('پیام حذف شد');
            loadMessages();
            loadDashboard();
        } else {
            showNotification(data.message || 'خطا در حذف پیام', true);
        }
    } catch(e) {
        showNotification('خطا در ارتباط با سرور', true);
    }
}

async function deleteSelectedMessages() {
    const ids = [];
    $('.message-checkbox:checked').each(function() {
        ids.push($(this).val());
    });
    
    if (ids.length === 0) {
        showNotification('هیچ پیامی انتخاب نشده است', true);
        return;
    }
    
    if (!confirm(`${ids.length} پیام انتخاب شده است. آیا از حذف مطمئن هستید؟`)) return;
    
    try {
        const res = await fetch('api/admin-messages.php?action=deleteMultiple', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ ids })
        });
        const data = await res.json();
        if (data.success) {
            showNotification(data.message);
            loadMessages();
            loadDashboard();
        } else {
            showNotification(data.message || 'خطا در حذف پیام‌ها', true);
        }
    } catch(e) {
        showNotification('خطا در ارتباط با سرور', true);
    }
}

// ========== Groups Management ==========
async function loadGroups() {
    console.log('Loading groups...');
    try {
        const res = await fetch('api/admin-groups.php?action=list');
        const data = await res.json();
        console.log('Groups data:', data);
        if (data.success) {
            renderGroups(data.groups);
        } else {
            showNotification(data.message || 'خطا در بارگذاری گروه‌ها', true);
        }
    } catch(e) {
        console.error('Groups error:', e);
        showNotification('خطا در ارتباط با سرور', true);
    }
}

function renderGroups(groups) {
    const container = $('#groupsList');
    container.empty();
    
    if (!groups || groups.length === 0) {
        container.html('<tr><td colspan="7" style="text-align:center;">هیچ گروهی یافت نشد</td></tr>');
        return;
    }
    
    groups.forEach(group => {
        const typeText = group.type === 'group' ? 'گروه' : 'کانال';
        const typeClass = group.type === 'group' ? 'status-active' : 'status-warning';
        
        container.append(`
            <tr>
                <td class="checkbox-col"><input type="checkbox" class="group-checkbox" value="${group.id}"></td>
                <td>${group.id}</td>
                <td><strong>${escapeHtml(group.name)}</strong></td>
                <td>${escapeHtml(group.owner_name || '-')}</td>
                <td>${group.member_count || 0}</td>
                <td><span class="status-badge ${typeClass}">${typeText}</span></td>
                <td>${formatDate(group.created_at)}</td>
                <td>
                    <button class="btn btn-danger btn-sm" onclick="deleteGroup(${group.id})"><i class="fas fa-trash"></i></button>
                </td>
            </tr>
        `);
    });
}

async function deleteGroup(id) {
    if (!confirm('آیا از حذف این گروه مطمئن هستید؟ همه پیام‌های گروه نیز حذف خواهد شد.')) return;
    
    try {
        const res = await fetch('api/admin-groups.php?action=delete', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ id })
        });
        const data = await res.json();
        if (data.success) {
            showNotification('گروه با موفقیت حذف شد');
            loadGroups();
            loadDashboard();
        } else {
            showNotification(data.message || 'خطا در حذف گروه', true);
        }
    } catch(e) {
        showNotification('خطا در ارتباط با سرور', true);
    }
}

// ========== Utilities ==========
function renderPagination(type, total, page, limit) {
    const totalPages = Math.ceil(total / limit);
    const container = $(`#${type}Pagination`);
    container.empty();
    
    if (totalPages <= 1) return;
    
    for (let i = 1; i <= Math.min(totalPages, 10); i++) {
        container.append(`<button class="${i === page ? 'active' : ''}" onclick="goToPage('${type}', ${i})">${i}</button>`);
    }
}

function goToPage(type, page) {
    if (type === 'users') {
        currentUserPage = page;
        loadUsers();
    } else if (type === 'messages') {
        currentMessagePage = page;
        loadMessages();
    }
}

function showNotification(msg, isError = false) {
    const notif = $(`<div class="notification" style="position:fixed; bottom:20px; left:20px; background:${isError ? '#ef4444' : '#1f2937'}; color:white; padding:12px 20px; border-radius:12px; z-index:2000; animation:slideIn 0.3s ease;">${msg}</div>`);
    $('body').append(notif);
    setTimeout(() => notif.remove(), 3000);
}

function formatDate(dateStr) {
    if (!dateStr) return '-';
    const date = new Date(dateStr);
    return date.toLocaleDateString('fa-IR');
}

function formatDateTime(dateStr) {
    if (!dateStr) return '-';
    const date = new Date(dateStr);
    return date.toLocaleDateString('fa-IR') + ' ' + date.toLocaleTimeString('fa-IR');
}

function escapeHtml(text) {
    if (!text) return '';
    return $('<div>').text(text).html();
}

// اضافه کردن استایل انیمیشن
$('head').append(`
    <style>
        @keyframes slideIn {
            from { transform: translateX(100px); opacity: 0; }
            to { transform: translateX(0); opacity: 1; }
        }
    </style>
`);