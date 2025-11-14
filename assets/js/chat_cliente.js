// assets/js/chat_cliente.js
// Lógica del chat del cliente: envía mensaje y refresca el feed.

let currentChatId = null;

// Dibuja los mensajes en el div del chat
function renderMessages(messages) {
    const chatBox = document.getElementById('chatBox');
    chatBox.innerHTML = '';

    messages.forEach(msg => {
        const div = document.createElement('div');
        div.textContent = `[${msg.remitente}] ${msg.texto}`;
        chatBox.appendChild(div);
    });

    chatBox.scrollTop = chatBox.scrollHeight;
}

// Envía el mensaje del cliente al endpoint send.php
async function enviarMensajeCliente() {
    const nombre = document.getElementById('clienteNombre').value || 'Cliente';
    const email = document.getElementById('clienteEmail').value;
    const mensaje = document.getElementById('mensajeCliente').value;

    if (!email || !mensaje) {
        alert('Email y mensaje son obligatorios');
        return;
    }

    const url = `${APP_CONFIG.apiUrl}/chat/send.php`;

    // idem_key sencillo basado en timestamp
    const idemKey = Date.now().toString();

    const body = {
        nombre: nombre,
        email: email,
        message: mensaje,
        idem_key: idemKey
    };

    const resp = await fetch(url, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify(body)
    });

    const data = await resp.json();

    if (!data.success) {
        alert(data.message || 'Error al enviar mensaje');
        return;
    }

    currentChatId = data.chat_id;
    renderMessages(data.messages);
    document.getElementById('mensajeCliente').value = '';
}
