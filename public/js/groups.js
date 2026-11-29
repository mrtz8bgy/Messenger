// ========== مدیریت گروه‌ها ==========

let currentGroupId = null;
let currentGroupMembers = [];

async function loadGroups() {
    try {
        const response = await fetch('../backend/api/groups.php?action=list');
        const data = await response.json();
        if (data.success) {
            displayGroups(data.groups);
        }
    } catch (error) {
        console.error('Error loading groups:', error);
    }
}

function displayGroups(groups) {
    if (!$('#groupsTab').hasClass('active')) return;
    
    const container = $('#chatsList');
    container.empty();
    
    if (groups.length === 0) {
        container.html(`
            <div class="empty-state">
                <i class="fas fa-users"></i>
                <p>گروهی وجود ندارد</p>
                <button onclick="showCreateGroupModal()" class="create-group-btn">➕ ساخت گروه جدید</button>
            </div>
        `);
        return;
    }
    
    groups.forEach(group => {
        container.append(`
            <div class="chat-item" onclick="openGroupChat(${group.id}, '${escapeHtml(group.name)}')">
                <i class="fas fa-users" style="font-size:40px;color:#8b5cf6;"></i>
                <div class="chat-info">
                    <div class="chat-name">${escapeHtml(group.name)}</div>
                    <div class="chat-last-msg">${group.member_count || 0} عضو</div>
                </div>
                <button onclick="event.stopPropagation(); showGroupManageModal(${group.id})" class="action-btn">
                    <i class="fas fa-cog"></i>
                </button>
            </div>
        `);
    });
}

function openGroupChat(groupId, groupName) {
    currentGroupId = groupId;
    openChat(groupId, groupName, 'group');
}

async function showGroupManageModal(groupId) {
    currentGroupId = groupId;
    await loadGroupMembers(groupId);
    $('#groupManageModal').addClass('active');
}

async function loadGroupMembers(groupId) {
    try {
        const response = await fetch(`../backend/api/groups.php?action=getMembers&group_id=${groupId}`);
        const data = await response.json();
        if (data.success) {
            currentGroupMembers = data.members;
            displayGroupMembers(data.members);
        }
    } catch (error) {
        console.error('Error loading group members:', error);
    }
}

function displayGroupMembers(members) {
    const container = $('#groupMembersList');
    container.empty();
    
    if (members.length === 0) {
        container.html('<div class="text-center text-gray-500 p-4">هیچ عضوی وجود ندارد</div>');
        return;
    }
    
    members.forEach(member => {
        container.append(`
            <div class="member-item">
                <img src="../uploads/${member.avatar || 'default-avatar.png'}" class="member-avatar">
                <div class="member-info">
                    <div class="member-name">${escapeHtml(member.username)}</div>
                    <div class="member-status">${member.is_online ? '🟢 آنلاین' : '⚫ آفلاین'}</div>
                </div>
                ${!member.is_owner ? `<button onclick="removeMemberFromGroup(${member.id})" class="remove-member-btn">❌ حذف</button>` : '<span class="owner-badge">👑 مالک</span>'}
            </div>
        `);
    });
}

async function searchUsersToAddToGroup() {
    const query = $('#searchUserToAdd').val();
    if (query.length < 2) {
        $('#addUserSearchResults').empty();
        return;
    }
    
    try {
        const response = await fetch(`../backend/api/groups.php?action=searchUsers&group_id=${currentGroupId}&q=${encodeURIComponent(query)}`);
        const data = await response.json();
        
        if (data.success) {
            const container = $('#addUserSearchResults');
            container.empty();
            
            if (data.users.length === 0) {
                container.html('<div class="text-center text-gray-500 p-4">کاربری یافت نشد</div>');
                return;
            }
            
            data.users.forEach(user => {
                container.append(`
                    <div class="chat-item" onclick="addMemberToGroup(${user.id})">
                        <img src="../uploads/${user.avatar || 'default-avatar.png'}" class="chat-avatar">
                        <div class="chat-info">
                            <div class="chat-name">${escapeHtml(user.username)}</div>
                            <div class="chat-last-msg">${user.phone}</div>
                        </div>
                        <button class="add-friend-small">➕ افزودن</button>
                    </div>
                `);
            });
        }
    } catch (error) {
        console.error('Error searching users:', error);
    }
}

async function addMemberToGroup(userId) {
    try {
        const response = await fetch('../backend/api/groups.php?action=addMember', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ group_id: currentGroupId, user_id: userId })
        });
        
        const data = await response.json();
        
        if (data.success) {
            showNotification('✅ عضو با موفقیت اضافه شد');
            await loadGroupMembers(currentGroupId);
            $('#searchUserToAdd').val('');
            $('#addUserSearchResults').empty();
        } else {
            showNotification(data.message || '❌ خطا در افزودن عضو');
        }
    } catch (error) {
        showNotification('❌ خطا در ارتباط با سرور');
    }
}

async function removeMemberFromGroup(userId) {
    if (!confirm('آیا از حذف این عضو از گروه مطمئن هستید؟')) return;
    
    try {
        const response = await fetch('../backend/api/groups.php?action=removeMember', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ group_id: currentGroupId, user_id: userId })
        });
        
        const data = await response.json();
        
        if (data.success) {
            showNotification('✅ عضو با موفقیت حذف شد');
            await loadGroupMembers(currentGroupId);
        } else {
            showNotification(data.message || '❌ خطا در حذف عضو');
        }
    } catch (error) {
        showNotification('❌ خطا در ارتباط با سرور');
    }
}