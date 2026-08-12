(function () {
    var chatWindow = document.getElementById('chatWindow');
    if (!chatWindow) return;

    var conversationId = chatWindow.dataset.conversationId;
    var currentUserId = chatWindow.dataset.userId;
    var chatForm = document.getElementById('chatForm');
    var chatInput = document.getElementById('chatInput');
    var emptyState = document.getElementById('emptyState');

    var basePath = window.CY_BASE_URL || '';
    var lastMessageId = 0;
    chatWindow.querySelectorAll('.cy-msg-row').forEach(function (row) {
        var id = parseInt(row.dataset.id, 10);
        if (id > lastMessageId) lastMessageId = id;
    });

    function scrollToBottom() {
        chatWindow.scrollTop = chatWindow.scrollHeight;
    }
    scrollToBottom();

    function formatTime(isoLike) {
        var d = new Date(isoLike.replace(' ', 'T'));
        return d.toLocaleTimeString([], { hour: 'numeric', minute: '2-digit' });
    }

    function appendMessage(message) {
        if (chatWindow.querySelector('[data-id="' + message.id + '"]')) return; // already shown
        if (emptyState) { emptyState.remove(); }

        var mine = String(message.sender_id) === String(currentUserId);
        var row = document.createElement('div');
        row.className = 'cy-msg-row ' + (mine ? 'mine' : 'theirs');
        row.dataset.id = message.id;

        var bubble = document.createElement('div');
        bubble.className = 'cy-msg-bubble';

        var text = document.createElement('div');
        text.textContent = message.body;

        var time = document.createElement('div');
        time.className = 'cy-msg-time';
        time.textContent = formatTime(message.created_at);

        bubble.appendChild(text);
        bubble.appendChild(time);
        row.appendChild(bubble);
        chatWindow.appendChild(row);

        if (message.id > lastMessageId) lastMessageId = message.id;
    }

    function poll() {
        fetch(basePath + '/api/get-messages.php?conversation_id=' + conversationId + '&after_id=' + lastMessageId)
            .then(function (r) { return r.json(); })
            .then(function (data) {
                if (data.success && data.messages && data.messages.length) {
                    var wasNearBottom = chatWindow.scrollHeight - chatWindow.scrollTop - chatWindow.clientHeight < 80;
                    data.messages.forEach(appendMessage);
                    if (wasNearBottom) scrollToBottom();
                }
            })
            .catch(function () { /* silent - will retry on next interval */ });
    }

    setInterval(poll, 3000);

    chatForm.addEventListener('submit', function (e) {
        e.preventDefault();
        var body = chatInput.value.trim();
        if (!body) return;

        var formData = new FormData();
        formData.append('conversation_id', conversationId);
        formData.append('body', body);

        chatInput.value = '';
        chatInput.focus();

        fetch(basePath + '/api/send-message.php', { method: 'POST', body: formData })
            .then(function (r) { return r.json(); })
            .then(function (data) {
                if (data.success) {
                    appendMessage(data.message);
                    scrollToBottom();
                } else {
                    alert(data.message || 'Could not send message.');
                }
            })
            .catch(function () {
                alert('Could not send message. Check your connection and try again.');
            });
    });
})();
