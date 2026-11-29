// اتصال به WebSocket Server
let ws = null;

function connectWebSocket() {
    const userId = currentUser.id;
    
    // استفاده از ws:// برای HTTP و wss:// برای HTTPS
    const wsUrl = 'ws://localhost:8080/chat';
    
    ws = new WebSocket(wsUrl);
    
    ws.onopen = function() {
        console.log('WebSocket متصل شد');
        
        // احراز هویت کاربر
        ws.send(JSON.stringify({
            type: 'auth',
            user_id: userId
        }));
    };
    
    ws.onmessage = function(event) {
        const data = JSON.parse(event.data);
        handleWebSocketMessage(data);
    };
    
    ws.onclose = function() {
        console.log('WebSocket قطع شد، تلاش برای اتصال مجدد...');
        setTimeout(connectWebSocket, 3000);
    };
    
    ws.onerror = function(error) {
        console.error('WebSocket error:', error);
    };
}

function handleWebSocketMessage(data) {
    switch(data.type) {
        case 'status':
            // به‌روزرسانی وضعیت آنلاین کاربر
            updateUserOnlineStatus(data.user_id, data.is_online);
            break;
            
        case 'message':
            // دریافت پیام جدید
            if(data.chat_id == currentChatId && data.chat_type == currentChatType) {
                loadMessages(); // بارگذاری مجدد پیام‌ها
            } else {
                // نمایش نوتیفیکیشن
                showNotification(data);
            }
            break;
            
        case 'typing':
            // نمایش وضعیت تایپ
            showTypingIndicator(data.user_id);
            break;
    }
}

// ارسال وضعیت تایپ
function sendTypingStatus() {
    if(ws && ws.readyState === WebSocket.OPEN) {
        ws.send(JSON.stringify({
            type: 'typing',
            chat_type: currentChatType,
            chat_id: currentChatId,
            user_id: currentUser.id
        }));
    }
}

// تایمر برای ارسال وضعیت تایپ
let typingTimer;
$('#messageInput').on('keydown', function() {
    clearTimeout(typingTimer);
    sendTypingStatus();
    
    typingTimer = setTimeout(() => {
        // توقف وضعیت تایپ بعد از 2 ثانیه عدم فعالیت
    }, 2000);
});