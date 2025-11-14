// assets/js/panel_responsable.js
// Panel del responsable: login, listar chats, abrir chat, responder.

let responsableLogged = false;
let selectedChatId = null;

/**
 * Login de responsable contra api/auth/login.php
 * Guarda la sesión en el servidor (PHP) y luego carga los chats.
 */
async function loginResponsable() {
    const email = document.getElementById('loginEmail').value;
    const password = document.getElementById('loginPassword').value;

    if (!email || !password) {
        alert('Email y contraseña son obligatorios');
        return;
    }

    const url = `${APP_CONFIG.apiUrl}/auth/login.php`;

    const resp = await fetch(url, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ email, password })
    });

    const data = await resp.json();

    if (!data.success) {
        alert(data.message || 'Error de login');
        return;
    }

    if (data.user.rol !== 'responsable') {
        alert('No tienes rol de responsable');
        return;
    }

    responsableLogged = true;
    alert(`Bienvenido, ${data.user.nombre}`);

    // Cargar la lista de chats del responsable
    await cargarChatsAsignados();
}

/**
 * Llama a api/chat/list_assigned.php y dibuja la lista de chats.
 */
async function cargarChatsAsignados() {
    if (!responsableLogged) return;

    const url = `${APP_CONFIG.apiUrl}/chat/list_assigned.php`;
    const resp = await fetch(url);
    const data = await resp.json();

    if (!data.success) {
        alert(data.message || 'Error al cargar chats');
        return;
    }

    const cont = document.getElementById('listaChats');
    cont.innerHTML = '';

    if (data.chats.length === 0) {
        cont.textContent = 'No tienes chats asignados.';
        return;
    }

    // Creamos una lista simple con botones para seleccionar chat
    const ul = document.createElement('ul');

    data.chats.forEach(ch => {
        const li = document.createElement('li');

        const btn = document.createElement('button');
        btn.textContent = `Chat #${ch.id} - ${ch.cliente} (${ch.estado})`;
        btn.onclick = () => seleccionarChat(ch.id);

        li.appendChild(btn);

        // Mostrar un preview de último mensaje
        const span = document.createElement('span');
        span.textContent = `  Último: [${ch.ultimo_remitente || ''}] ${ch.ultimo_mensaje || ''}`;
        li.appendChild(span);

        ul.appendChild(li);
    });

    cont.appendChild(ul);
}

/**
 * Al seleccionar un chat, lo guardamos en selectedChatId y cargamos el feed.
 */
async function seleccionarChat(chatId) {
    selectedChatId = chatId;
    await cargarChatSeleccionado();
}

/**
 * Carga los mensajes de un chat usando api/chat/feed.php
 */
async function cargarChatSeleccionado() {
    if (!selectedChatId) return;

    const url = `${APP_CONFIG.apiUrl}/chat/feed.php?chat_id=${selectedChatId}`;
    const resp = await fetch(url);
    const data = await resp.json();

    if (!data.success) {
        alert(data.message || 'Error al cargar chat');
        return;
    }

    renderChatResponsable(data.messages);
}

/**
 * Dibuja los mensajes del chat en el div correspondiente
 */
function renderChatResponsable(messages) {
    const div = document.getElementById('chatResponsable');
    div.innerHTML = '';

    messages.forEach(msg => {
        const p = document.createElement('p');
        p.textContent = `[${msg.remitente}] ${msg.texto}`;
        div.appendChild(p);
    });

    div.scrollTop = div.scrollHeight;
}

/**
 * Envía una respuesta del responsable al chat seleccionado.
 */
async function responderChat() {
    if (!selectedChatId) {
        alert('Selecciona un chat primero.');
        return;
    }

    const mensaje = document.getElementById('mensajeResponsable').value;
    if (!mensaje) {
        alert('Escribe una respuesta');
        return;
    }

    const url = `${APP_CONFIG.apiUrl}/chat/reply.php`;
    const idemKey = Date.now().toString(); // idem_key sencillo

    const resp = await fetch(url, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({
            chat_id: selectedChatId,
            message: mensaje,
            idem_key: idemKey
        })
    });

    const data = await resp.json();

    if (!data.success) {
        alert(data.message || 'Error al responder');
        return;
    }

    renderChatResponsable(data.messages);
    document.getElementById('mensajeResponsable').value = '';

    // Opcional: refrescar listado de chats para ver cambios de último mensaje
    await cargarChatsAsignados();
}
