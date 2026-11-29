// ========== متغیرها ==========
let currentUser = null;
let currentChatId = null;
let currentChatName = null;
let currentChatType = null;
let messagePolling = null;
let mediaRecorder = null;
let audioChunks = [];
let isRecording = false;

// ========== مقداردهی اولیه ==========
$(document).ready(function() {
    const user = localStorage.getItem('user');
    if (!user) {
        window.location.href = 'login.html';
        return;
    }
    
    currentUser = JSON.parse(user);
    $('#userName').text(currentUser.username);
    $('#userAvatar').attr('src', '../uploads/' + (currentUser.avatar || 'default-avatar.png'));
    
    // بارگذاری مخاطبین و گروه‌ها
    loadFriends();
    loadGroups();
    startPolling();
});

// ========== باز کردن چت ==========
async function openChat(id, name, type) {
    currentChatId = id;
    currentChatName = name;
    currentChatType = type;
    
    $('#chatName').text(name);
    $('#chatStatus').text(type === 'private' ? 'پیام خصوصی' : 'گروه');
    $('#emptyChatState').hide();
    $('#activeChatState').show();
    
    if (window.innerWidth <= 768) {
        $('#sidebar').removeClass('open');
    }
    
    await loadMessages();
}

// ========== بارگذاری پیام‌ها ==========
async function loadMessages() {
    if (!currentChatId) return;
    
    try {
        let url = '';
        if (currentChatType === 'private') {
            url = `../backend/api/messages.php?action=get&with=${currentChatId}`;
        } else {
            url = `../backend/api/groups.php?action=getMessages&group_id=${currentChatId}`;
        }
        
        const response = await fetch(url);
        const data = await response.json();
        
        if (data.success) {
            displayMessages(data.messages);
        }
    } catch (error) {
        console.error('Error loading messages:', error);
    }
}

function displayMessages(messages) {
    const container = $('#messagesContainer');
    const oldScrollHeight = container[0].scrollHeight;
    const oldScrollTop = container.scrollTop();
    const isAtBottom = (oldScrollTop + container.innerHeight() >= oldScrollHeight - 50);
    
    container.empty();
    
    if (messages.length === 0) {
        container.html('<div class="empty-state"><i class="fas fa-comment"></i><p>اولین پیام را ارسال کنید!</p></div>');
        return;
    }
    
    messages.forEach(msg => {
        const isMine = (msg.sender_id == currentUser.id);
        const messageHtml = `
            <div class="message-wrapper ${isMine ? 'sent' : 'received'}">
                <div class="message-bubble">
                    ${!isMine ? `<div class="message-sender">${escapeHtml(msg.sender_name || 'کاربر')}</div>` : ''}
                    <div class="message-text">${escapeHtml(msg.message || '')}</div>
                    ${msg.file_path && msg.file_type === 'image' ? `<img src="../uploads/${msg.file_path}" class="message-image" loading="lazy" onclick="window.open(this.src)">` : ''}
                    <div class="message-time">${formatTime(msg.created_at)}</div>
                </div>
            </div>
        `;
        container.append(messageHtml);
    });
    
    if (isAtBottom) {
        scrollToBottom();
    } else {
        container.scrollTop(oldScrollTop);
    }
}

// ========== ارسال پیام ==========
async function sendMessage() {
    const message = $('#messageInput').val().trim();
    if (!message || !currentChatId) return;
    
    try {
        let url = '', body = {};
        
        if (currentChatType === 'private') {
            url = '../backend/api/messages.php?action=send';
            body = { receiver_id: currentChatId, message: message };
        } else {
            url = '../backend/api/groups.php?action=send';
            body = { group_id: currentChatId, message: message };
        }
        
        const response = await fetch(url, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify(body)
        });
        
        const data = await response.json();
        
        if (data.success) {
            $('#messageInput').val('');
            await loadMessages();
        } else {
            showNotification('خطا در ارسال پیام');
        }
    } catch (error) {
        console.error('Error sending message:', error);
        showNotification('خطا در ارتباط با سرور');
    }
}

// ========== تغییر تب ==========
function switchTab(tab) {
    $('.tab-btn').removeClass('active');
    if (tab === 'users') {
        $('#usersTab').addClass('active');
        loadFriends();
    } else {
        $('#groupsTab').addClass('active');
        loadGroups();
    }
}

// ========== جستجو ==========
function searchChats() {
    const query = $('#searchInput').val().toLowerCase();
    $('.chat-item').each(function() {
        const name = $(this).find('.chat-name').text().toLowerCase();
        if (name.includes(query)) {
            $(this).show();
        } else {
            $(this).hide();
        }
    });
}

// ========== توابع کمکی ==========
function startPolling() {
    if (messagePolling) clearInterval(messagePolling);
    messagePolling = setInterval(() => {
        if (currentChatId) {
            loadMessages();
        }
    }, 3000);
}

function switchGroupTab(tab) {
    if (tab === 'members') {
        $('#membersTab').addClass('active');
        $('#addTab').removeClass('active');
        $('#groupMembersList').show();
        $('#addMemberPanel').hide();
    } else {
        $('#membersTab').removeClass('active');
        $('#addTab').addClass('active');
        $('#groupMembersList').hide();
        $('#addMemberPanel').show();
    }
}

function showChatInfo() {
    showNotification(`اطلاعات ${currentChatName}`);
}

function toggleSidebar() {
    $('#sidebar').toggleClass('open');
}

function logout() {
    localStorage.clear();
    window.location.href = 'login.html';
}

function closeModal(modalId) {
    $('#' + modalId).removeClass('active');
}

function scrollToBottom() {
    const container = $('#messagesContainer');
    container.scrollTop(container[0].scrollHeight);
}

function showNotification(msg) {
    const notif = $(`<div class="notification">${msg}</div>`);
    $('body').append(notif);
    setTimeout(() => notif.remove(), 3000);
}

function formatTime(timestamp) {
    if (!timestamp) return '';
    const date = new Date(timestamp);
    return date.toLocaleTimeString('fa-IR', { hour: '2-digit', minute: '2-digit' });
}

function escapeHtml(text) {
    if (!text) return '';
    const div = document.createElement('div');
    div.textContent = text;
    return div.innerHTML;
}

// ارسال با Enter
$('#messageInput').keypress(function(e) {
    if (e.which === 13 && !e.shiftKey) {
        e.preventDefault();
        sendMessage();
    }
});

// بستن منو فایل
$(document).click(function(e) {
    if (!$(e.target).closest('.attach-btn').length && !$(e.target).closest('.file-menu').length) {
        $('#fileMenu').removeClass('active');
    }
});

// آپلود فایل
function showFileMenu() {
    $('#fileMenu').toggleClass('active');
    setTimeout(() => $('#fileMenu').removeClass('active'), 3000);
}

async function uploadFile(type) {
    const input = document.createElement('input');
    input.type = 'file';
    if (type === 'image') input.accept = 'image/*';
    if (type === 'video') input.accept = 'video/*';
    
    input.onchange = async (e) => {
        const file = e.target.files[0];
        if (!file) return;
        
        showNotification(`در حال ارسال ${file.name}...`);
        
        const formData = new FormData();
        formData.append('file', file);
        formData.append('type', type);
        formData.append('chat_id', currentChatId);
        formData.append('chat_type', currentChatType);
        
        try {
            const response = await fetch('../backend/api/upload.php', {
                method: 'POST',
                body: formData
            });
            const data = await response.json();
            
            if (data.success) {
                showNotification(`فایل ${file.name} با موفقیت ارسال شد`);
                await loadMessages();
            } else {
                showNotification('خطا در آپلود فایل');
            }
        } catch (error) {
            showNotification('خطا در ارتباط با سرور');
        }
    };
    input.click();
    $('#fileMenu').removeClass('active');
}

// پیام صوتی
async function toggleRecording() {
    if (!isRecording) {
        try {
            const stream = await navigator.mediaDevices.getUserMedia({ audio: true });
            mediaRecorder = new MediaRecorder(stream);
            audioChunks = [];
            
            mediaRecorder.ondataavailable = e => audioChunks.push(e.data);
            mediaRecorder.onstop = () => {
                const audioBlob = new Blob(audioChunks, { type: 'audio/webm' });
                showNotification(`پیام صوتی ضبط شد`);
                
                const formData = new FormData();
                formData.append('audio', audioBlob, 'voice.webm');
                formData.append('chat_id', currentChatId);
                formData.append('chat_type', currentChatType);
                
                fetch('../backend/api/upload.php?action=audio', {
                    method: 'POST',
                    body: formData
                }).then(() => loadMessages());
                
                stream.getTracks().forEach(track => track.stop());
                $('#recordingIndicator').hide();
            };
            
            mediaRecorder.start();
            isRecording = true;
            $('#recordingIndicator').show();
            $('#recordBtn').css('background', '#ef4444');
            
            setTimeout(() => {
                if (isRecording && mediaRecorder.state === 'recording') {
                    mediaRecorder.stop();
                    isRecording = false;
                    $('#recordBtn').css('background', 'none');
                }
            }, 30000);
        } catch (error) {
            showNotification('دسترسی به میکروفون امکان پذیر نیست');
        }
    } else {
        if (mediaRecorder && mediaRecorder.state === 'recording') {
            mediaRecorder.stop();
            isRecording = false;
            $('#recordBtn').css('background', 'none');
        }
    }
}

// ساخت گروه
function showCreateGroupModal() {
    $('#groupModal').addClass('active');
}

$('#createGroupForm').submit(async (e) => {
    e.preventDefault();
    
    const name = $('#groupName').val();
    const description = $('#groupDesc').val();
    const type = $('#groupType').val();
    
    try {
        const response = await fetch('../backend/api/groups.php?action=create', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ name, description, type })
        });
        
        const data = await response.json();
        
        if (data.success) {
            showNotification('گروه با موفقیت ساخته شد');
            closeModal('groupModal');
            $('#groupName').val('');
            $('#groupDesc').val('');
            loadGroups();
            switchTab('groups');
        } else {
            showNotification(data.message || 'خطا در ساخت گروه');
        }
    } catch (error) {
        showNotification('خطا در ارتباط با سرور');
    }
});