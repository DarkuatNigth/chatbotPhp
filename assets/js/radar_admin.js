// assets/js/radar_admin.js
// Radar del admin: login + refresco de tabla cada 3s.

let adminLogged = false;

async function loginAdmin() {
    const email = document.getElementById('adminEmail').value;
    const password = document.getElementById('adminPassword').value;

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

    if (data.user.rol !== 'admin') {
        alert('No eres admin');
        return;
    }

    adminLogged = true;
    alert(`Admin: ${data.user.nombre}`);

    // Iniciar refresco del radar cada 3 segundos
    setInterval(cargarRadar, 3000);
}

// Carga datos del radar
async function cargarRadar() {
    if (!adminLogged) return;

    const url = `${APP_CONFIG.apiUrl}/admin/radar_data.php`;
    const resp = await fetch(url);
    const data = await resp.json();

    if (!data.success) {
        console.log('Error en radar_data');
        return;
    }

    const cont = document.getElementById('radarTabla');
    cont.innerHTML = '';

    const table = document.createElement('table');
    table.border = 1;

    const header = document.createElement('tr');
    ['Chat', 'Cliente', 'Responsable', 'Estado', 'Último mensaje', 'Remitente'].forEach(h => {
        const th = document.createElement('th');
        th.textContent = h;
        header.appendChild(th);
    });
    table.appendChild(header);

    data.chats.forEach(ch => {
        const tr = document.createElement('tr');

        const tdId    = document.createElement('td');
        const tdCli   = document.createElement('td');
        const tdResp  = document.createElement('td');
        const tdEst   = document.createElement('td');
        const tdLast  = document.createElement('td');
        const tdRem   = document.createElement('td');

        tdId.textContent   = ch.id;
        tdCli.textContent  = ch.cliente;
        tdResp.textContent = ch.responsable || 'Sin asignar';
        tdEst.textContent  = ch.estado;
        tdLast.textContent = ch.ultimo_mensaje || '';
        tdRem.textContent  = ch.ultimo_remitente || '';

        tr.appendChild(tdId);
        tr.appendChild(tdCli);
        tr.appendChild(tdResp);
        tr.appendChild(tdEst);
        tr.appendChild(tdLast);
        tr.appendChild(tdRem);

        table.appendChild(tr);
    });

    cont.appendChild(table);
}
