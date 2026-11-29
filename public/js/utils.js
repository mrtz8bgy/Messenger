// ========== توابع کمکی عمومی ==========

function showAddFriendModal() {
    $('#addFriendModal').addClass('active');
}

function showCreateGroupModal() {
    $('#groupModal').addClass('active');
}

function closeModal(modalId) {
    $('#' + modalId).removeClass('active');
}

function showNotification(msg, isError = false) {
    const notif = $(`<div class="notification ${isError ? 'error' : ''}">${msg}</div>`);
    $('body').append(notif);
    setTimeout(() => notif.remove(), 3000);
}

function escapeHtml(text) {
    if (!text) return '';
    const div = document.createElement('div');
    div.textContent = text;
    return div.innerHTML;
}

function formatTime(timestamp) {
    if (!timestamp) return '';
    const date = new Date(timestamp);
    return date.toLocaleTimeString('fa-IR', { hour: '2-digit', minute: '2-digit' });
}