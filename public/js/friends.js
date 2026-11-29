// ========== مدیریت دوستان ==========

async function loadFriends() {
    try {
        const response = await fetch('../backend/api/friends.php?action=list');
        const data = await response.json();
        if (data.success) {
            displayFriends(data.friends);
        }
    } catch (error) {
        console.error('Error loading friends:', error);
    }
}

function displayFriends(friends) {
    const container = $('#friendsList');
    if (!container.length) return;
    
    container.empty();
    
    if (friends.length === 0) {
        container.html(`
            <div class="empty-state">
                <i class="fas fa-user-friends"></i>
                <p>هنوز مخاطبی ندارید</p>
                <button onclick="showAddFriendModal()" class="create-group-btn">➕ افزودن مخاطب جدید</button>
            </div>
        `);
        return;
    }
    
    friends.forEach(friend => {
        container.append(`
            <div class="chat-item" onclick="openChat(${friend.id}, '${escapeHtml(friend.username)}', 'private')">
                <img src="../uploads/${friend.avatar || 'default-avatar.png'}" class="chat-avatar" loading="lazy">
                <div class="chat-info">
                    <div class="chat-name">${escapeHtml(friend.username)}</div>
                    <div class="chat-last-msg">${friend.is_online ? '🟢 آنلاین' : '⚫ ' + friend.last_seen_text}</div>
                </div>
                <button onclick="event.stopPropagation(); removeFriend(${friend.id})" class="action-btn" style="color:#ef4444;">
                    <i class="fas fa-trash"></i>
                </button>
            </div>
        `);
    });
}

async function addFriend() {
    const phone = $('#friendPhone').val();
    if (!phone) {
        showNotification('شماره تلفن را وارد کنید');
        return;
    }
    
    const btn = event.target;
    const originalText = btn.innerHTML;
    btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i>';
    btn.disabled = true;
    
    try {
        const response = await fetch('../backend/api/friends.php?action=add', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ phone: phone })
        });
        
        const data = await response.json();
        
        if (data.success) {
            showNotification('✅ مخاطب با موفقیت اضافه شد');
            closeModal('addFriendModal');
            $('#friendPhone').val('');
            loadFriends();
            loadUsers(); // به‌روزرسانی لیست کاربران
        } else {
            showNotification(data.message || '❌ خطا در افزودن مخاطب');
        }
    } catch (error) {
        showNotification('❌ خطا در ارتباط با سرور');
    } finally {
        btn.innerHTML = originalText;
        btn.disabled = false;
    }
}

async function removeFriend(friendId) {
    if (!confirm('آیا از حذف این مخاطب مطمئن هستید؟')) return;
    
    try {
        const response = await fetch('../backend/api/friends.php?action=remove', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ friend_id: friendId })
        });
        
        const data = await response.json();
        
        if (data.success) {
            showNotification('✅ مخاطب با موفقیت حذف شد');
            loadFriends();
            loadUsers();
        } else {
            showNotification(data.message || '❌ خطا در حذف مخاطب');
        }
    } catch (error) {
        showNotification('❌ خطا در ارتباط با سرور');
    }
}

async function searchUsersToAdd(query) {
    if (query.length < 2) {
        $('#searchResults').empty();
        return;
    }
    
    try {
        const response = await fetch(`../backend/api/friends.php?action=search&q=${encodeURIComponent(query)}`);
        const data = await response.json();
        
        if (data.success) {
            displaySearchResults(data.users);
        }
    } catch (error) {
        console.error('Error searching users:', error);
    }
}

function displaySearchResults(users) {
    const container = $('#searchResults');
    container.empty();
    
    if (users.length === 0) {
        container.html('<div class="text-center text-gray-500 p-4">کاربری یافت نشد</div>');
        return;
    }
    
    users.forEach(user => {
        container.append(`
            <div class="chat-item" onclick="addFriendById(${user.id}, '${escapeHtml(user.username)}')">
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

async function addFriendById(userId, username) {
    try {
        const response = await fetch('../backend/api/friends.php?action=add', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ friend_id: userId })
        });
        
        const data = await response.json();
        
        if (data.success) {
            showNotification(`✅ ${username} به مخاطبین شما اضافه شد`);
            loadFriends();
            loadUsers();
            $('#searchInput').val('');
            $('#searchResults').empty();
        } else {
            showNotification(data.message || '❌ خطا در افزودن مخاطب');
        }
    } catch (error) {
        showNotification('❌ خطا در ارتباط با سرور');
    }
}