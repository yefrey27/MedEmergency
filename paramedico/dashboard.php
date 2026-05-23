<?php
chdir(__DIR__);
require_once '../config/config.php';
require_once '../classes/Auth.php';
Auth::checkAccess(array('paramedico'));

$user_name = $_SESSION['user_name'] ?? 'Paramédico';
?>
<!doctype html>
<html lang="es">
<head>
  <meta charset="utf-8" />
  <meta name="viewport" content="width=device-width,initial-scale=1" />
  <title>MedEmergency — Dashboard Paramédico</title>
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css"/>
  <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css"/>
  <style>

    * { box-sizing: border-box;
        margin: 0; padding: 0;
      }
      
    :root {
      --primary: #27ae60;
      --primary-dark: #229954;
      --secondary: #1f6e3a;
      --accent: #e74c3c;
      --info: #3498db;
      --warning: #f39c12;
      --muted: #64748b;
      --bg-light: #f7fbff;
      --text-light: #24303f;
      --map-height: 480px;
    }

    html, body { height: 100%;
      overflow-x: hidden;
    }

    body {
      font-family: "Segoe UI", -apple-system, BlinkMacSystemFont, Roboto, Arial;
      background: linear-gradient(180deg, #f7fbff 0%, #f4f7fb 100%);
      color: var(--text-light);
      -webkit-font-smoothing: antialiased;
      position: relative;
    }

    body::before {
      content: '';
      position: fixed;
      inset: 0;
      z-index: 0;
      pointer-events: none;
      background: 
        radial-gradient(circle at 15% 25%, rgba(39, 174, 96, 0.04), transparent 40%),
        radial-gradient(circle at 85% 75%, rgba(52, 152, 219, 0.04), transparent 40%);
      animation: backgroundPulse 10s ease-in-out infinite;
    }

    @keyframes backgroundPulse {
      0%, 100% { opacity: 0.6; }
      50% { opacity: 1; }
    }

    body::after {
      content: '';
      position: fixed;
      inset: 0;
      z-index: 0;
      pointer-events: none;
      background: 
        radial-gradient(2px 2px at 20% 30%, rgba(39, 174, 96, 0.08), transparent),
        radial-gradient(2px 2px at 60% 70%, rgba(52, 152, 219, 0.06), transparent);
      background-size: 200px 200px, 150px 150px;
      animation: particlesFloat 30s linear infinite;
    }

    @keyframes particlesFloat {
      0% { background-position: 0 0, 0 0; }
      100% { background-position: 200px 200px, -150px 150px; }
    }

    .topbar {
      position: sticky;
      top: 0;
      z-index: 1000;
      background: linear-gradient(135deg, rgba(39, 174, 96, 0.95), rgba(34, 153, 84, 0.95));
      backdrop-filter: blur(20px);
      color: #fff;
      padding: 16px 24px;
      display: flex;
      justify-content: space-between;
      align-items: center;
      box-shadow: 0 4px 20px rgba(39, 174, 96, 0.15);
      border-bottom: 1px solid rgba(255, 255, 255, 0.2);
    }

    .brand {
      display: flex;
      gap: 14px;
      align-items: center;
      font-weight: 700;
      font-size: 20px;
    }

    .brand .logo {
      width: 48px;
      height: 48px;
      border-radius: 12px;
      background: white;
      color: var(--primary);
      display: grid;
      place-items: center;
      font-weight: 800;
      font-size: 20px;
      box-shadow: 0 6px 20px rgba(0, 0, 0, 0.15);
      animation: logoFloat 3s ease-in-out infinite;
    }
    
    @keyframes logoFloat {
      0%, 100% { transform: translateY(0); }
      50% { transform: translateY(-5px); }
    }

    .container {
      max-width: 1400px;
      margin: 24px auto;
      padding: 0 24px;
      display: grid;
      grid-template-columns: 1fr 440px;
      gap: 24px;
      position: relative;
      z-index: 1;
    }

    @media (max-width: 1024px) { 
      .container { grid-template-columns: 1fr; }
    }

    .card {
      background: rgba(255, 255, 255, 0.95);
      backdrop-filter: blur(20px);
      border-radius: 20px;
      padding: 24px;
      box-shadow: 0 10px 40px rgba(39, 174, 96, 0.12);
      border: 1px solid rgba(39, 174, 96, 0.1);
      transition: all 0.35s ease;
    }

    .card:hover {
      transform: translateY(-4px);
      box-shadow: 0 20px 60px rgba(39, 174, 96, 0.18);
    }

    .h3 {
      font-size: 18px;
      margin: 0 0 16px 0;
      font-weight: 700;
      display: flex;
      align-items: center;
      gap: 10px;
    }

    #map {
      height: var(--map-height);
      border-radius: 16px;
      overflow: hidden;
      border: 2px solid rgba(39, 174, 96, 0.15);
      box-shadow: 0 8px 32px rgba(39, 174, 96, 0.12);
    }

    .map-controls {
      display: flex;
      gap: 10px;
      margin-top: 16px;
      flex-wrap: wrap;
    }

    .btn {
      padding: 12px 18px;
      border-radius: 12px;
      border: 0;
      cursor: pointer;
      font-weight: 700;
      font-size: 14px;
      transition: all 0.35s ease;
      display: inline-flex;
      align-items: center;
      gap: 8px;
    }

    .btn-primary {
      background: linear-gradient(135deg, var(--primary), var(--primary-dark));
      color: white;
      box-shadow: 0 8px 24px rgba(39, 174, 96, 0.3);
    }

    .btn-primary:hover {
      box-shadow: 0 12px 36px rgba(39, 174, 96, 0.4);
      transform: translateY(-2px);
    }

    .btn-ghost {
      background: rgba(39, 174, 96, 0.08);
      color: var(--primary);
      border: 1px solid rgba(39, 174, 96, 0.2);
    }

    .info-grid {
      display: grid;
      gap: 12px;
    }

    .info-row {
      display: flex;
      justify-content: space-between;
      background: rgba(39, 174, 96, 0.04);
      padding: 12px 16px;
      border-radius: 12px;
      border: 1px solid rgba(39, 174, 96, 0.1);
    }

    .tabs {
      display: flex;
      gap: 8px;
      border-bottom: 2px solid rgba(39, 174, 96, 0.1);
      padding-bottom: 12px;
      margin-bottom: 16px;
    }

    .tab {
      padding: 10px 16px;
      border-radius: 12px;
      background: transparent;
      border: 0;
      cursor: pointer;
      font-weight: 600;
      color: var(--muted);
      transition: all 0.3s ease;
    }

    .tab.active {
      background: linear-gradient(135deg, rgba(39, 174, 96, 0.12), rgba(52, 152, 219, 0.08));
      color: var(--primary);
      font-weight: 700;
    }

    label {
      font-weight: 600;
      margin-bottom: 8px;
      display: block;
      font-size: 13px;
    }

    input, select, textarea {
      width: 100%;
      padding: 12px 16px;
      border-radius: 12px;
      border: 2px solid rgba(39, 174, 96, 0.15);
      font-size: 14px;
      background: white;
      transition: all 0.3s ease;
      font-family: inherit;
    }

    input:focus, select:focus, textarea:focus {
      outline: none;
      border-color: var(--primary);
      box-shadow: 0 0 0 4px rgba(39, 174, 96, 0.1);
    }

    textarea {
      min-height: 100px;
      resize: vertical;
    }

    .toast-container {
      position: fixed;
      right: 20px;
      bottom: 20px;
      z-index: 9999;
      display: flex;
      flex-direction: column;
      gap: 12px;
    }

    .toast {
      background: rgba(255, 255, 255, 0.98);
      backdrop-filter: blur(20px);
      padding: 16px 20px;
      border-radius: 16px;
      box-shadow: 0 12px 40px rgba(39, 174, 96, 0.2);
      min-width: 300px;
      animation: toast-in 0.4s ease;
    }

    @keyframes toast-in {
      from { opacity: 0; transform: translateX(400px); }
      to { opacity: 1; transform: translateX(0); }
    }

    .toast.success { border-left: 4px solid var(--primary); }
    .toast.error { border-left: 4px solid var(--accent); }
    .toast.info { border-left: 4px solid var(--info); }
    .muted { color: var(--muted); font-size: 14px; }
    .flex { display: flex; gap: 10px; align-items: center; }
    .right { margin-left: auto; }
    .chip {
      display: inline-flex;
      align-items: center;
      gap: 6px;
      padding: 8px 14px;
      border-radius: 20px;
      background: linear-gradient(135deg, rgba(39, 174, 96, 0.12), rgba(52, 152, 219, 0.08));
      color: var(--primary);
      font-weight: 700;
      font-size: 12px;
      text-transform: uppercase;
    }

    .no-data {
      padding: 40px 20px;
      text-align: center;
      color: var(--muted);
    }

    .no-data i {
      font-size: 48px;
      margin-bottom: 16px;
      display: block;
      opacity: 0.3;
    }

    body.dark {
      background: linear-gradient(180deg, #071022 0%, #0b3f59 50%, #071022 100%);
      color: #e6eef9;
    }

    body.dark .card {
      background: rgba(15, 23, 36, 0.95);
      border-color: rgba(241, 245, 249, 0.1);
    }

    body.dark .info-row {
      background: rgba(39, 174, 96, 0.08);
      border-color: rgba(241, 245, 249, 0.1);
    }

    body.dark input, body.dark select, body.dark textarea {
      background: rgba(7, 16, 34, 0.5);
      border-color: rgba(241, 245, 249, 0.1);
      color: #e6eef9;
    }

    body.dark .btn-ghost {
      background: rgba(39, 174, 96, 0.15);
      color: #cfe8ff;
    }
    
    body.dark .toast {
      background: rgba(15, 23, 36, 0.98);
    }

  </style>
</head>
<body>
  <div class="topbar">
    <div class="brand">
      <div class="logo">ME</div>
      <div>
        MedEmergency — Paramédico
        <div style="font-size:12px;opacity:0.9"><?php echo htmlspecialchars($user_name); ?></div>
      </div>
    </div>
    <div class="flex">
      <button class="btn btn-ghost" id="toggleTheme"><i class="fas fa-moon"></i></button>
      <button class="btn btn-ghost" onclick="logout()"><i class="fas fa-sign-out-alt"></i> Salir</button>
    </div>
  </div>

  <main class="container">
    <section>
      <div class="card">
        <div style="display:flex;align-items:center;gap:12px;flex-wrap:wrap">
          <h3 class="h3" style="margin:0"><i class="fas fa-map-marked-alt"></i> Mapa & Seguimiento</h3>
          <div class="chip" id="estadoChip"><i class="fas fa-circle" style="font-size:8px"></i> Sin servicio</div>
          <div class="right muted" id="lastUpdate">Última: --</div>
        </div>
        <div id="map" style="margin-top:16px"></div>
        <div class="map-controls">
          <button class="btn btn-primary" id="btnRefresh"><i class="fas fa-sync-alt"></i> Actualizar</button>
          <button class="btn btn-ghost" id="btnCenter"><i class="fas fa-crosshairs"></i> Centrar</button>
          <button class="btn btn-ghost" id="btnFit"><i class="fas fa-expand"></i> Ajustar</button>
          <div style="margin-left:auto" class="muted"><i class="fas fa-layer-group"></i> <span id="tileLabel">OpenStreetMap</span></div>
        </div>
      </div>
      <div class="card" style="margin-top:20px">
        <h3 class="h3"><i class="fas fa-user-injured"></i> Paciente asignado</h3>
        <div id="patientInfo">
          <div class="no-data">
            <i class="fas fa-clipboard-list"></i>
            <div style="font-weight:600;margin-bottom:8px">No hay paciente asignado</div>
            <div>Esperando asignación de emergencia</div>
          </div>
        </div>
      </div>
    </section>

    <aside>
      <div class="card">
        <div style="display:flex;align-items:center;gap:12px;margin-bottom:16px">
          <h3 class="h3" style="margin:0"><i class="fas fa-heartbeat"></i> Acciones Clínicas</h3>
          <div style="margin-left:auto" id="actionButtons"></div>
        </div>
        <div class="tabs" id="tabs">
          <button class="tab active" data-tab="signos"><i class="fas fa-stethoscope"></i> Signos</button>
          <button class="tab" data-tab="historial"><i class="fas fa-history"></i> Historial</button>
          <button class="tab" data-tab="tratamiento"><i class="fas fa-syringe"></i> Tratamiento</button>
        </div>

        <div id="tab-signos" class="tab-panel">
          <form id="formSignos">
            <div style="display:grid;gap:14px">
              <div><label>Presión arterial</label><input id="presionArterial" placeholder="120/80"></div>
              <div><label>Frecuencia cardíaca (lpm)</label><input type="number" id="frecuenciaCardiaca" placeholder="80"></div>
              <div><label>Frecuencia respiratoria (rpm)</label><input type="number" id="frecuenciaRespiratoria" placeholder="16"></div>
              <div><label>Temperatura (°C)</label><input type="number" step="0.1" id="temperatura" placeholder="36.6"></div>
              <div><label>Saturación O₂ (%)</label><input type="number" id="saturacionOxigeno" placeholder="98"></div>
              <div><label>Nivel consciencia</label>
                <select id="nivelConciencia">
                  <option value="">Seleccionar</option>
                  <option>Alerta</option><option>Confuso</option><option>Somnoliento</option><option>Inconsciente</option>
                </select>
              </div>
              <button class="btn btn-primary" type="submit"><i class="fas fa-save"></i> Guardar signos</button>
            </div>
          </form>
        </div>

        <div id="tab-historial" class="tab-panel" style="display:none">
          <div id="historialClinico" class="muted">Cargando historial...</div>
        </div>

        <div id="tab-tratamiento" class="tab-panel" style="display:none">
          <form id="formTratamiento">
            <div style="display:grid;gap:14px">
              <div><label>Síntomas principales</label><textarea id="sintomasPrincipales"></textarea></div>
              <div><label>Diagnóstico inicial</label><textarea id="diagnosticoInicial"></textarea></div>
              <div><label>Tratamiento prehospitalario</label><textarea id="tratamientoPrehospitalario"></textarea></div>
              <div><label>Medicamentos administrados</label><textarea id="medicamentosAdministrados"></textarea></div>
              <div style="display:flex;gap:16px">
                <div style="display:flex;gap:8px"><input type="checkbox" id="oxigenoSuministrado"><label for="oxigenoSuministrado" style="margin:0">Oxígeno</label></div>
                <div style="display:flex;gap:8px"><input type="checkbox" id="viaVenosa"><label for="viaVenosa" style="margin:0">Vía venosa</label></div>
              </div>
              <div><label>Observaciones</label><textarea id="observacionesGenerales"></textarea></div>
              <button class="btn btn-primary" type="submit"><i class="fas fa-save"></i> Guardar</button>
            </div>
          </form>
        </div>
      </div>
    </aside>
  </main>

  <div class="toast-container" id="toastContainer"></div>

  <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
  <script>
    const API = {
      solicitudActual: '../api/paramedico/solicitud_actual.php',
      historial: '../api/paramedico/ver_historial_clinico.php',
      registrarSignos: '../api/paramedico/registrar_signos_vitales.php',
      registrarTratamiento: '../api/paramedico/registrar_tratamiento.php',
      marcarLlegada: '../api/paramedico/marcar_llegada.php'
    };
    const POLL_MS = 5000;

    let currentSolicitud = null;
    let map, tileLayerLight, tileLayerDark, currentTile;
    let ambulanceMarker = null, patientMarker = null, routeLine = null;
    let pollingTimer = null;

    function toast(type, text) {
      const el = document.createElement('div');
      el.className = 'toast ' + (type || 'info');
      el.innerHTML = `<div style="font-weight:700;margin-bottom:4px">${type === 'success' ? '✓' : type === 'error' ? '✗' : 'ℹ'} ${type.toUpperCase()}</div><div>${text}</div>`;
      document.getElementById('toastContainer').appendChild(el);
      setTimeout(()=> el.remove(), 5000);
    }

    function q(id){ return document.getElementById(id); }
    function isoNow(){ return new Date().toLocaleTimeString(); }

    function initMap() {
      map = L.map('map', { zoomControl: true }).setView([10.9878, -74.7889], 13);
      tileLayerLight = L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', { maxZoom: 19 });
      tileLayerDark = L.tileLayer('https://{s}.basemaps.cartocdn.com/dark_all/{z}/{x}/{y}{r}.png', { maxZoom: 19 });
      L.control.zoom({ position: 'bottomright' }).addTo(map);
      const theme = localStorage.getItem('me_theme') || 'light';
      setTheme(theme);
      setTimeout(()=> map.invalidateSize(), 300);
    }

    function setTheme(mode) {
      if(mode === 'dark') {
        document.body.classList.add('dark');
        if(currentTile) map.removeLayer(currentTile);
        currentTile = tileLayerDark.addTo(map);
        q('toggleTheme').innerHTML = '<i class="fas fa-sun"></i>';
        q('tileLabel').textContent = 'Carto Dark';
      } else {
        document.body.classList.remove('dark');
        if(currentTile) map.removeLayer(currentTile);
        currentTile = tileLayerLight.addTo(map);
        q('toggleTheme').innerHTML = '<i class="fas fa-moon"></i>';
        q('tileLabel').textContent = 'OpenStreetMap';
      }
      localStorage.setItem('me_theme', mode);
      setTimeout(()=> map.invalidateSize(), 200);
    }

    function ambulanceIconHtml() {
      return '<div style="width:48px;height:48px;background:linear-gradient(135deg,#e74c3c,#c0392b);border-radius:50%;display:flex;align-items:center;justify-content:center;color:white;font-size:22px;box-shadow:0 8px 24px rgba(231,76,60,0.4);border:3px solid white"><i class="fas fa-ambulance"></i></div>';
    }

    function patientIconHtml() {
      return '<div style="width:44px;height:44px;background:linear-gradient(135deg,#3498db,#2874a6);border-radius:50%;display:flex;align-items:center;justify-content:center;color:white;font-size:20px;box-shadow:0 8px 24px rgba(52,152,219,0.4);border:3px solid white"><i class="fas fa-user-injured"></i></div>';
    }

    function updateMarkersFromSolicitud(s) {
      if(ambulanceMarker){ try{ map.removeLayer(ambulanceMarker);}catch(e){} ambulanceMarker=null; }
      if(patientMarker){ try{ map.removeLayer(patientMarker);}catch(e){} patientMarker=null; }
      if(routeLine){ try{ map.removeLayer(routeLine);}catch(e){} routeLine=null; }

      if(s.latitud_recogida && s.longitud_recogida) {
        const latP = Number(s.latitud_recogida);
        const lngP = Number(s.longitud_recogida);
        patientMarker = L.marker([latP,lngP], {
          icon: L.divIcon({ html: patientIconHtml(), className:'', iconSize:[44,44], iconAnchor:[22,22] })
        }).addTo(map).bindPopup(`<div style="text-align:center"><strong>${escapeHtml(s.nombre_paciente)}</strong><br><small>${escapeHtml(s.direccion_recogida||'')}</small></div>`);
      }

      if(s.ambulancia_lat && s.ambulancia_lng) {
        const latA = Number(s.ambulancia_lat);
        const lngA = Number(s.ambulancia_lng);
        ambulanceMarker = L.marker([latA,lngA], {
          icon: L.divIcon({ html: ambulanceIconHtml(), className:'', iconSize:[48,48], iconAnchor:[24,24] })
        }).addTo(map).bindPopup(`<strong>${escapeHtml(s.placa||'Ambulancia')}</strong>`);
      }

      const pts = [];
      if(ambulanceMarker && patientMarker) {
        pts.push(ambulanceMarker.getLatLng());
        pts.push(patientMarker.getLatLng());
      } else if(patientMarker) {
        pts.push(map.getCenter());
        pts.push(patientMarker.getLatLng());
      }
      if(pts.length>1) {
        routeLine = L.polyline(pts, { color:'#e74c3c', weight:4, opacity:0.8, dashArray: '8,8' }).addTo(map);
        map.fitBounds(L.latLngBounds(pts).pad(0.25));
      } else if(patientMarker) {
        map.setView(patientMarker.getLatLng(), 14);
      }

      q('lastUpdate').textContent = 'Última: ' + isoNow();
    }

    async function fetchSolicitudActual() {
      try {
        const res = await fetch(API.solicitudActual, { cache: 'no-store' });
        if(!res.ok) throw new Error('HTTP ' + res.status);
        const data = await res.json();
        if(data.success && data.solicitud) {
          if(!currentSolicitud || String(currentSolicitud.id_solicitud) !== String(data.solicitud.id_solicitud)) {
            toast('info','Solicitud activa: ' + (data.solicitud.nombre_paciente||'Paciente'));
          }
          currentSolicitud = data.solicitud;
          renderSolicitudUI(currentSolicitud);
          updateMarkersFromSolicitud(currentSolicitud);
          if(currentSolicitud.id_usuario) cargarHistorial(currentSolicitud.id_usuario);
          startPolling();
        } else {
          currentSolicitud = null;
          renderNoSolicitud();
          q('historialClinico').innerHTML = '<div class="muted">No hay historial disponible</div>';
        }
      } catch(err) {
        console.error(err);
        toast('error','Error cargando solicitud');
      }
    }

    function renderNoSolicitud() {
      q('patientInfo').innerHTML = `<div class="no-data"><i class="fas fa-clipboard-list"></i><div style="font-weight:600;margin-bottom:8px">No hay paciente asignado</div><div>Esperando asignación</div></div>`;
      q('estadoChip').innerHTML = '<i class="fas fa-circle" style="font-size:8px"></i> Sin servicio';
      if(ambulanceMarker){ try{ map.removeLayer(ambulanceMarker);}catch(e){} }
      if(patientMarker){ try{ map.removeLayer(patientMarker);}catch(e){} }
      if(routeLine){ try{ map.removeLayer(routeLine);}catch(e){} }
    }

    function renderSolicitudUI(s) {
      q('estadoChip').innerHTML = `<i class="fas fa-circle" style="font-size:8px"></i> ${s.estado ? s.estado.toUpperCase() : 'ASIGNADA'}`;
      q('patientInfo').innerHTML = `<div class="info-grid">
          <div class="info-row"><strong><i class="fas fa-user"></i> Paciente</strong><span>${escapeHtml(s.nombre_paciente||'-')}</span></div>
          <div class="info-row"><strong><i class="fas fa-birthday-cake"></i> Edad</strong><span>${escapeHtml(s.edad_paciente? s.edad_paciente+' años' : '-')}</span></div>
          <div class="info-row"><strong><i class="fas fa-phone"></i> Contacto</strong><span>${escapeHtml(s.usuario_telefono||'N/A')}</span></div>
          <div class="info-row"><strong><i class="fas fa-map-marker-alt"></i> Dirección</strong><span>${escapeHtml(s.direccion_recogida||'-')}</span></div>
          <div class="info-row"><strong><i class="fas fa-hospital"></i> Destino</strong><span>${escapeHtml(s.destino||'-')}</span></div>
          <div class="info-row"><strong><i class="fas fa-exclamation-triangle"></i> Urgencia</strong><span>${escapeHtml((s.nivel_urgencia||'').toUpperCase())}</span></div>
        </div>`;
      const actions = q('actionButtons');
      actions.innerHTML = '';
      if(s.estado && ['en_camino','aceptada','asignada'].includes(s.estado)) {
        const btn = document.createElement('button');
        btn.className = 'btn btn-primary';
        btn.innerHTML = '<i class="fas fa-map-pin"></i> Marcar llegada';
        btn.onclick = marcarLlegada;
        actions.appendChild(btn);
      }
    }

    async function marcarLlegada(){
      if(!currentSolicitud) { toast('error','No hay solicitud'); return; }
      if(!confirm('¿Marcar llegada a la ubicación de recogida?')) return;
      try {
        const res = await fetch(API.marcarLlegada, {
          method: 'POST',
          headers: {'Content-Type':'application/json'},
          body: JSON.stringify({ id_solicitud: currentSolicitud.id_solicitud })
        });
        const d = await res.json();
        if(d.success) {
          toast('success', 'Llegada registrada');
          await fetchSolicitudActual();
        } else {
          toast('error', d.message || 'Error');
        }
      } catch(err){
        console.error(err);
        toast('error','Error marcando llegada');
      }
    }

    document.getElementById('formSignos').addEventListener('submit', async function(e){
      e.preventDefault();
      if(!currentSolicitud){ toast('error','No hay paciente'); return; }
      const payload = {
        id_solicitud: currentSolicitud.id_solicitud,
        presion_arterial: q('presionArterial').value.trim(),
        frecuencia_cardiaca: q('frecuenciaCardiaca').value.trim(),
        frecuencia_respiratoria: q('frecuenciaRespiratoria').value.trim(),
        temperatura: q('temperatura').value.trim(),
        saturacion_oxigeno: q('saturacionOxigeno').value.trim(),
        nivel_conciencia: q('nivelConciencia').value
      };
      try {
        const res = await fetch(API.registrarSignos, {
          method:'POST', headers:{'Content-Type':'application/json'}, body: JSON.stringify(payload)
        });
        const d = await res.json();
        if(d.success){ 
          toast('success','Signos guardados'); 
          document.getElementById('formSignos').reset();
        } else { 
          toast('error', d.message || 'Error'); 
        }
      } catch(err){ 
        console.error(err); 
        toast('error','Error guardando signos'); 
      }
    });

    document.getElementById('formTratamiento').addEventListener('submit', async function(e){
      e.preventDefault();
      if(!currentSolicitud){ toast('error','No hay paciente'); return; }
      const payload = {
        id_solicitud: currentSolicitud.id_solicitud,
        sintomas_principales: q('sintomasPrincipales').value.trim(),
        diagnostico_inicial: q('diagnosticoInicial').value.trim(),
        tratamiento_prehospitalario: q('tratamientoPrehospitalario').value.trim(),
        medicamentos_administrados: q('medicamentosAdministrados').value.trim(),
        procedimientos_realizados: '',
        oxigeno_suministrado: q('oxigenoSuministrado').checked ? 1 : 0,
        via_acceso_venoso: q('viaVenosa').checked ? 1 : 0,
        observaciones_generales: q('observacionesGenerales').value.trim()
      };
      try {
        const res = await fetch(API.registrarTratamiento, {
          method:'POST', headers:{'Content-Type':'application/json'}, body: JSON.stringify(payload)
        });
        const d = await res.json();
        if(d.success){
          toast('success','Tratamiento guardado');
          document.getElementById('formTratamiento').reset();
        } else {
          toast('error', d.message || 'Error');
        }
      } catch(err){
        console.error(err);
        toast('error','Error guardando tratamiento');
      }
    });

    async function cargarHistorial(idUsuario) {
      try {
        const res = await fetch(API.historial + '?id_usuario=' + encodeURIComponent(idUsuario), { cache: 'no-store' });
        const d = await res.json();
        const container = q('historialClinico');
        if(d.success && d.historial && d.historial.length){
          container.innerHTML = '';
          d.historial.forEach(h=>{
            const div = document.createElement('div');
            div.style.cssText = 'background:rgba(39,174,96,0.04);border:1px solid rgba(39,174,96,0.1);border-radius:12px;padding:16px;margin-bottom:12px';
            div.innerHTML = `
              <div style="font-weight:700;margin-bottom:8px"><i class="fas fa-heartbeat"></i> ${escapeHtml(h.tipo_emergencia||'Emergencia')}</div>
              <div class="muted" style="margin-bottom:8px"><i class="fas fa-calendar"></i> ${new Date(h.fecha_solicitud).toLocaleString()}</div>
              <div style="font-size:14px">${escapeHtml(h.tratamiento_prehospitalario || h.medicamentos_administrados || 'Sin detalles')}</div>
            `;
            container.appendChild(div);
          });
        } else {
          container.innerHTML = `<div class="no-data"><i class="fas fa-folder-open"></i><div>No hay historial previo</div></div>`;
        }
      } catch(err){ 
        console.error(err); 
        q('historialClinico').innerHTML = '<div class="muted">Error cargando historial</div>'; 
      }
    }

    function startPolling(){
      if(pollingTimer) return;
      pollingTimer = setInterval(fetchSolicitudActual, POLL_MS);
    }

    function stopPolling(){
      if(pollingTimer){ clearInterval(pollingTimer); pollingTimer = null; }
    }

    function escapeHtml(s){ 
      if(s===null||s===undefined) return ''; 
      return String(s).replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;'); 
    }

    document.getElementById('btnRefresh').addEventListener('click', ()=> fetchSolicitudActual());
    document.getElementById('btnCenter').addEventListener('click', ()=>{
      if(ambulanceMarker) map.setView(ambulanceMarker.getLatLng(), 15);
      else if(patientMarker) map.setView(patientMarker.getLatLng(), 15);
      else toast('info','No hay marcadores');
    });
    document.getElementById('btnFit').addEventListener('click', ()=>{
      const pts = [];
      if(ambulanceMarker) pts.push(ambulanceMarker.getLatLng());
      if(patientMarker) pts.push(patientMarker.getLatLng());
      if(pts.length) map.fitBounds(L.latLngBounds(pts).pad(0.2));
      else toast('info','No hay puntos');
    });

    document.querySelectorAll('.tab').forEach(t=>{
      t.addEventListener('click', ()=>{
        document.querySelectorAll('.tab').forEach(x=>x.classList.remove('active'));
        t.classList.add('active');
        const tabName = t.getAttribute('data-tab');
        document.querySelectorAll('.tab-panel').forEach(p=>p.style.display='none');
        q('tab-' + tabName).style.display = 'block';
      });
    });

    q('toggleTheme').addEventListener('click', ()=>{
      const mode = document.body.classList.contains('dark') ? 'light' : 'dark';
      setTheme(mode);
    });

    function logout(){ 
      if(confirm('¿Cerrar sesión?')) location.href = '../api/auth/logout.php'; 
    }

    window.addEventListener('load', async ()=>{
      initMap();
      await fetchSolicitudActual();
      startPolling();
    });

    window.addEventListener('beforeunload', () => {
      stopPolling();
    });
  </script>
</body>
</html>