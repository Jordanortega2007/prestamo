function toggleChat() {
    const panel = document.getElementById('chatPanel');
    const bubble = document.getElementById('chatBubble');
    panel.classList.toggle('open');
    if (panel.classList.contains('open')) {
        bubble.style.display = 'none';
        document.getElementById('chatInput').focus();
    } else {
        bubble.style.display = 'flex';
    }
}

function sendChat() {
    const input = document.getElementById('chatInput');
    const msg = input.value.trim();
    if (!msg) return;
    input.value = '';
    addMessage(msg, 'user');
    fetch('api/chat.php', {
        method: 'POST',
        headers: {'Content-Type': 'application/x-www-form-urlencoded'},
        body: 'mensaje=' + encodeURIComponent(msg)
    })
    .then(r => r.json())
    .then(data => {
        addMessage(data.respuesta, 'bot');
    })
    .catch(() => {
        addMessage('Lo siento, ocurrió un error. Intenta de nuevo.', 'bot');
    });
}

function addMessage(text, type) {
    const container = document.getElementById('chatMessages');
    const div = document.createElement('div');
    div.className = 'chat-msg ' + type;
    const now = new Date();
    const time = now.getHours().toString().padStart(2,'0') + ':' + now.getMinutes().toString().padStart(2,'0');
    div.innerHTML = '<div class="chat-msg-content">' + text + '</div><div class="chat-msg-time">' + time + '</div>';
    container.appendChild(div);
    container.scrollTop = container.scrollHeight;
}
