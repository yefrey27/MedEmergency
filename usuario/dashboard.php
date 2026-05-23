<?php
chdir(__DIR__);
require_once '../config/config.php';
require_once '../classes/Auth.php';
Auth::checkAccess(['usuario']);

$user_id = $_SESSION['user_id'] ?? 0;
$user_name = $_SESSION['user_name'] ?? ($_SESSION['user_nombre'] ?? 'Usuario');
$user_phone = $_SESSION['user_phone'] ?? ($_SESSION['user_telefono'] ?? '');
$user_email = $_SESSION['user_email'] ?? '';
$user_sangre = $_SESSION['user_tipo_sangre'] ?? '';
?>
<!doctype html>
<html lang="es">
<head>
  <meta charset="utf-8" />
  <meta name="viewport" content="width=device-width,initial-scale=1" />
  <title>MedEmergency – Panel de Usuario</title>

  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css"/>
  <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css"/>

  <style>
    * { box-sizing: border-box;
      margin: 0;
      padding: 0;
    }

    :root {
      --primary: #2d9cdb;
      --secondary: #0f5fa2;
      --accent: #e74c3c;
      --success: #27ae60;
      --warning: #f39c12;
      --muted: #7f8c8d;
      --bg-light: #f4f7fb;
      --bg-dark: #071022;
      --card-light: #ffffff;
      --card-dark: #0f1724;
      --text-light: #24303f;
      --text-dark: #e6eef9;
      --border-light: rgba(15, 23, 42, 0.08);
      --border-dark: rgba(241, 245, 249, 0.1);
    }

    html, body { height: 100%;
      overflow: hidden;
    }

    body {
      font-family: "Segoe UI", -apple-system, BlinkMacSystemFont, Roboto, "Helvetica Neue", Arial;
      background: linear-gradient(180deg, #f7fbff 0%, var(--bg-light) 100%);
      color: var(--text-light);
      -webkit-font-smoothing: antialiased;
      -moz-osx-font-smoothing: grayscale;
      position: relative;
      overflow-x: hidden;
    }

    body::before {
      content: '';
      position: fixed;
      inset: 0;
      z-index: 0;
      pointer-events: none;
      background: 
        radial-gradient(circle at 15% 25%, rgba(45, 156, 219, 0.06), transparent 40%),
        radial-gradient(circle at 85% 75%, rgba(15, 95, 162, 0.06), transparent 40%);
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
        radial-gradient(2px 2px at 20% 30%, rgba(45, 156, 219, 0.1), transparent),
        radial-gradient(2px 2px at 60% 70%, rgba(15, 95, 162, 0.08), transparent);
      background-size: 200px 200px, 150px 150px;
      animation: particlesFloat 30s linear infinite;
    }

    @keyframes particlesFloat {
      0% { background-position: 0 0, 0 0; }
      100% { background-position: 200px 200px, -150px 150px; }
    }

    .app {
      display: flex;
      height: 100vh;
      overflow: hidden;
      position: relative;
      z-index: 1;
    }

    .sidebar {
      width: 280px;
      background: linear-gradient(180deg, rgba(15, 95, 162, 0.95), rgba(45, 156, 219, 0.95));
      backdrop-filter: blur(20px) saturate(180%);
      border-right: 1px solid rgba(45, 156, 219, 0.2);
      padding: 24px 18px;
      display: flex;
      flex-direction: column;
      gap: 20px;
      box-shadow: 4px 0 24px rgba(45, 156, 219, 0.15);
      animation: slideInLeft 0.6s cubic-bezier(0.34, 1.56, 0.64, 1);
      color: white;
    }

    @keyframes slideInLeft {
      0% { opacity: 0; transform: translateX(-40px); }
      100% { opacity: 1; transform: translateX(0); }
    }

    .brand {
      display: flex;
      align-items: center;
      gap: 14px;
      padding: 12px;
      border-radius: 16px;
      background: rgba(255, 255, 255, 0.1);
      border: 1px solid rgba(255, 255, 255, 0.15);
    }

    .logo {
      width: 48px;
      height: 48px;
      border-radius: 12px;
      background: white;
      color: var(--primary);
      display: grid;
      place-items: center;
      font-weight: 800;
      font-size: 20px;
      box-shadow: 0 6px 20px rgba(0, 0, 0, 0.2);
      animation: logoFloat 3s ease-in-out infinite;
    }

    @keyframes logoFloat {
      0%, 100% { transform: translateY(0) rotate(0deg); }
      50% { transform: translateY(-5px) rotate(3deg); }
    }

    .app-title {
      font-weight: 700;
      font-size: 18px;
      color: white;
    }

    .sidebar .user {
      padding: 14px;
      border-radius: 16px;
      background: rgba(255, 255, 255, 0.1);
      border: 1px solid rgba(255, 255, 255, 0.15);
      transition: all 0.35s cubic-bezier(0.34, 1.56, 0.64, 1);
    }

    .sidebar .user:hover {
      background: rgba(255, 255, 255, 0.15);
      transform: translateY(-2px);
      box-shadow: 0 8px 24px rgba(0, 0, 0, 0.15);
    }

    .avatar {
      width: 56px;
      height: 56px;
      border-radius: 14px;
      background: linear-gradient(135deg, white, #f2f8ff);
      display: grid;
      place-items: center;
      font-weight: 800;
      color: var(--primary);
      font-size: 22px;
      box-shadow: 0 6px 20px rgba(0, 0, 0, 0.15);
    }

    .nav {
      display: flex;
      flex-direction: column;
      gap: 6px;
      margin-top: 8px;
    }

    .nav button {
      background: transparent;
      border: 0;
      color: rgba(255, 255, 255, 0.8);
      text-align: left;
      padding: 12px 14px;
      border-radius: 12px;
      cursor: pointer;
      font-weight: 600;
      font-size: 14px;
      transition: all 0.35s cubic-bezier(0.34, 1.56, 0.64, 1);
      display: flex;
      align-items: center;
      gap: 12px;
      position: relative;
      overflow: hidden;
    }

    .nav button::before {
      content: '';
      position: absolute;
      left: 0;
      top: 50%;
      transform: translateY(-50%);
      width: 3px;
      height: 0;
      background: white;
      border-radius: 0 3px 3px 0;
      transition: height 0.3s ease;
    }

    .nav button:hover {
      background: rgba(255, 255, 255, 0.15);
      color: white;
      transform: translateX(4px);
    }

    .nav button.active {
      background: rgba(255, 255, 255, 0.2);
      color: white;
      font-weight: 700;
    }

    .nav button.active::before {
      height: 60%;
    }

    .nav i {
      width: 20px;
      font-size: 16px;
      text-align: center;
    }

    .sidebar .bottom {
      margin-top: auto;
      display: flex;
      gap: 10px;
      flex-direction: column;
    }

    .logout-btn {
      background: linear-gradient(135deg, var(--accent), #c4312a);
      color: white;
      border-radius: 12px;
      padding: 12px;
      border: 0;
      font-weight: 700;
      cursor: pointer;
      transition: all 0.35s cubic-bezier(0.34, 1.56, 0.64, 1);
      box-shadow: 0 8px 24px rgba(231, 76, 60, 0.25);
    }

    .logout-btn:hover {
      transform: translateY(-2px);
      box-shadow: 0 12px 36px rgba(231, 76, 60, 0.35);
    }

    .main {
      flex: 1;
      display: flex;
      flex-direction: column;
      overflow: auto;
      position: relative;
    }

    .topbar {
      display: flex;
      justify-content: space-between;
      align-items: center;
      padding: 20px 28px;
      background: rgba(255, 255, 255, 0.85);
      backdrop-filter: blur(20px);
      border-bottom: 1px solid rgba(45, 156, 219, 0.1);
      box-shadow: 0 4px 20px rgba(45, 156, 219, 0.08);
      animation: fadeInDown 0.6s ease;
    }

    @keyframes fadeInDown {
      0% { opacity: 0; transform: translateY(-20px); }
      100% { opacity: 1; transform: translateY(0); }
    }

    .topbar h2 {
      margin: 0;
      font-size: 24px;
      color: var(--text-light);
    }

    .content {
      padding: 24px 28px;
      display: grid;
      grid-template-columns: 1fr 380px;
      gap: 24px;
      animation: fadeIn 0.8s ease;
    }

    @keyframes fadeIn {
      0% { opacity: 0; }
      100% { opacity: 1; }
    }

    .card {
      background: rgba(255, 255, 255, 0.95);
      backdrop-filter: blur(20px) saturate(180%);
      border-radius: 20px;
      padding: 20px;
      box-shadow: 
        0 10px 40px rgba(45, 156, 219, 0.12),
        0 0 1px rgba(45, 156, 219, 0.2);
      border: 1px solid rgba(45, 156, 219, 0.1);
      transition: all 0.35s cubic-bezier(0.34, 1.56, 0.64, 1);
      position: relative;
      overflow: hidden;
    }

    .card::before {
      content: '';
      position: absolute;
      inset: -2px;
      background: linear-gradient(135deg, 
        rgba(45, 156, 219, 0.15), 
        rgba(15, 95, 162, 0.15)
      );
      border-radius: 20px;
      z-index: -1;
      opacity: 0;
      transition: opacity 0.35s ease;
    }

    .card:hover::before {
      opacity: 0.3;
    }

    .card:hover {
      transform: translateY(-4px);
      box-shadow: 
        0 20px 60px rgba(45, 156, 219, 0.18),
        0 0 1px rgba(45, 156, 219, 0.3);
    }

    #map {
      height: 520px;
      border-radius: 16px;
      border: 2px solid rgba(45, 156, 219, 0.15);
      box-shadow: 0 8px 32px rgba(45, 156, 219, 0.12);
      overflow: hidden;
    }

    .btn {
      padding: 12px 20px;
      border-radius: 12px;
      border: 0;
      font-weight: 700;
      font-size: 14px;
      cursor: pointer;
      transition: all 0.35s cubic-bezier(0.34, 1.56, 0.64, 1);
      display: inline-flex;
      align-items: center;
      gap: 8px;
      position: relative;
      overflow: hidden;
    }

    .btn::before {
      content: '';
      position: absolute;
      top: 50%;
      left: 50%;
      width: 0;
      height: 0;
      background: rgba(255, 255, 255, 0.3);
      border-radius: 50%;
      transform: translate(-50%, -50%);
      transition: width 0.6s ease, height 0.6s ease;
    }

    .btn:hover::before {
      width: 300px;
      height: 300px;
    }

    .btn:active {
      transform: scale(0.97);
    }

    .btn-primary {
      background: linear-gradient(135deg, var(--primary), var(--secondary));
      color: white;
      box-shadow: 0 8px 24px rgba(45, 156, 219, 0.3);
    }

    .btn-primary:hover {
      box-shadow: 0 12px 36px rgba(45, 156, 219, 0.4);
      transform: translateY(-2px);
    }

    .btn-secondary {
      background: rgba(45, 156, 219, 0.08);
      color: var(--primary);
      border: 1px solid rgba(45, 156, 219, 0.2);
    }

    .btn-secondary:hover {
      background: rgba(45, 156, 219, 0.12);
      border-color: rgba(45, 156, 219, 0.3);
    }

    .btn-danger {
      background: linear-gradient(135deg, var(--accent), #c4312a);
      color: white;
      box-shadow: 0 12px 36px rgba(231, 76, 60, 0.3);
      font-size: 16px;
      padding: 16px 24px;
    }

    .btn-danger:hover {
      box-shadow: 0 16px 48px rgba(231, 76, 60, 0.4);
      transform: translateY(-3px);
    }

    .panic {
      display: flex;
      gap: 12px;
      margin-top: 16px;
    }

    .quick-btn {
      background: white;
      border: 2px solid rgba(45, 156, 219, 0.15);
      color: var(--text-light);
      padding: 10px 14px;
      font-size: 13px;
    }

    .quick-btn:hover {
      border-color: var(--primary);
      background: rgba(45, 156, 219, 0.05);
    }

    .right-col {
      display: flex;
      flex-direction: column;
      gap: 16px;
    }

    .section-title {
      font-weight: 700;
      font-size: 15px;
      margin-bottom: 10px;
      color: var(--text-light);
    }

    .payment-item, .history-item {
      display: flex;
      justify-content: space-between;
      align-items: center;
      padding: 12px;
      background: rgba(45, 156, 219, 0.04);
      border-radius: 12px;
      border: 1px solid rgba(45, 156, 219, 0.1);
      margin-bottom: 8px;
      transition: all 0.3s ease;
    }

    .payment-item:hover, .history-item:hover {
      background: rgba(45, 156, 219, 0.08);
      transform: translateX(4px);
    }

    label {
      display: block;
      font-size: 13px;
      margin-bottom: 6px;
      color: var(--muted);
      font-weight: 600;
    }

    input, select, textarea {
      width: 100%;
      padding: 12px 16px;
      border: 2px solid rgba(45, 156, 219, 0.15);
      border-radius: 12px;
      font-size: 14px;
      background: white;
      transition: all 0.3s ease;
      font-family: inherit;
    }

    input:focus, select:focus, textarea:focus {
      outline: none;
      border-color: var(--primary);
      box-shadow: 0 0 0 4px rgba(45, 156, 219, 0.1);
      transform: translateY(-2px);
    }

    textarea {
      min-height: 100px;
      resize: vertical;
    }

    .form-row {
      display: grid;
      grid-template-columns: 1fr 1fr;
      gap: 14px;
    }

    .modal {
      position: fixed;
      inset: 0;
      display: none;
      align-items: center;
      justify-content: center;
      background: rgba(6, 10, 20, 0.7);
      backdrop-filter: blur(8px);
      z-index: 2000;
      padding: 20px;
      animation: fadeIn 0.3s ease;
    }

    .modal.active {
      display: flex;
    }

    .modal-card {
      width: 100%;
      max-width: 920px;
      background: rgba(255, 255, 255, 0.98);
      backdrop-filter: blur(20px);
      border-radius: 24px;
      padding: 28px;
      box-shadow: 0 40px 100px rgba(45, 156, 219, 0.3);
      max-height: 90vh;
      overflow: auto;
      animation: modalEntry 0.4s cubic-bezier(0.34, 1.56, 0.64, 1);
      border: 1px solid rgba(45, 156, 219, 0.2);
    }

    @keyframes modalEntry {
      0% { opacity: 0; transform: scale(0.9) translateY(20px); }
      100% { opacity: 1; transform: scale(1) translateY(0); }
    }

    .small {
      font-size: 13px;
      color: var(--muted);
    }

    .muted {
      color: var(--muted);
    }

    .hidden {
      display: none;
    }

    .leaflet-div-icon {
      background: transparent;
      border: none;
    }

    .ambulance-marker .fa-ambulance,
    .ambulance-icon {
      font-size: 15px;
      color: white;
      pointer-events: none;
    }

    .user-marker .fa-user,
    .user-icon {
      font-size: 20px;
      color: white;
      pointer-events: none;
    }

    .leaflet-div-icon > div {
      display: flex;
      align-items: center;
      justify-content: center;
    }

    body.dark {
      background: linear-gradient(180deg, var(--bg-dark) 0%, #0b3f59 50%, var(--bg-dark) 100%);
      color: var(--text-dark);
    }

    body.dark .sidebar {
      background: linear-gradient(180deg, rgba(6, 41, 59, 0.95), rgba(11, 63, 89, 0.95));
      border-right-color: rgba(241, 245, 249, 0.1);
    }

    body.dark .card,
    body.dark .modal-card {
      background: rgba(15, 23, 36, 0.95);
      border-color: rgba(241, 245, 249, 0.1);
    }

    body.dark .topbar {
      background: rgba(15, 23, 36, 0.85);
      border-bottom-color: rgba(241, 245, 249, 0.1);
    }

    body.dark input,
    body.dark select,
    body.dark textarea {
      background: rgba(7, 16, 34, 0.5);
      border-color: rgba(241, 245, 249, 0.1);
      color: var(--text-dark);
    }

    body.dark .btn-secondary {
      background: rgba(45, 156, 219, 0.15);
      color: #cfe8ff;
    }

    body.dark .nav button {
      color: rgba(241, 245, 249, 0.8);
    }

    body.dark .nav button:hover,
    body.dark .nav button.active {
      color: white;
    }

    body.dark .topbar h2 {
      color: var(--text-dark);
    }

    @media (max-width: 980px) {
      .content {
        grid-template-columns: 1fr;
      }
      .sidebar {
        display: none;
      }
    }

    @media (max-width: 768px) {
      .topbar {
        flex-direction: column;
        gap: 12px;
        align-items: flex-start;
      }
      .form-row {
        grid-template-columns: 1fr;
      }
    }
    
  </style>
</head>
<body>
  <div class="app">
    <!-- SIDEBAR -->
    <aside class="sidebar" id="sidebar">
      <div class="brand">
        <div class="logo">ME</div>
        <div>
          <div class="app-title">MedEmergency</div>
          <div class="small">Servicio 24/7</div>
        </div>
      </div>

      <div class="user">
        <div style="display:flex;gap:12px;align-items:center">
          <div class="avatar"><?php echo strtoupper(substr($user_name,0,1)); ?></div>
          <div>
            <div style="font-weight:700"><?php echo htmlspecialchars($user_name); ?></div>
            <div class="small"><?php echo htmlspecialchars($user_phone ?: $user_email); ?></div>
          </div>
        </div>
      </div>

      <nav class="nav" id="mainNav">
        <button class="active" data-module="home" onclick="switchModule('home', this)">
          <i class="fa fa-home"></i> Inicio
        </button>
        <button data-module="solicitar" onclick="switchModule('solicitar', this)">
          <i class="fa fa-plus-circle"></i> Solicitar Ambulancia
        </button>
        <button data-module="mis_solicitudes" onclick="switchModule('mis_solicitudes', this)">
          <i class="fa fa-list"></i> Mis Solicitudes
        </button>
        <button data-module="pagos" onclick="switchModule('pagos', this)">
          <i class="fa fa-credit-card"></i> Métodos de Pago
        </button>
        <button data-module="perfil" onclick="switchModule('perfil', this)">
          <i class="fa fa-user"></i> Perfil
        </button>
        <button data-module="ajustes" onclick="switchModule('ajustes', this)">
          <i class="fa fa-cog"></i> Ajustes
        </button>
      </nav>

      <div class="bottom">
        <button class="logout-btn" onclick="logout()">
          <i class="fa fa-sign-out-alt"></i> Cerrar sesión
        </button>
        <div class="small" style="opacity:0.7;text-align:center">Versión 1.0 • <?php echo date('Y'); ?></div>
      </div>
    </aside>

    <!-- MAIN -->
    <main class="main">
      <div class="topbar">
        <div>
          <h2>Panel de Usuario</h2>
          <div class="small">Bienvenido, <?php echo htmlspecialchars($user_name); ?></div>
        </div>
        <div style="display:flex;gap:10px;align-items:center;flex-wrap:wrap">
          <button class="btn btn-secondary" onclick="openManualForm()">
            <i class="fa fa-edit"></i> Solicitud manual
          </button>
          <button class="btn btn-primary" onclick="openQuickForm('otro')">
            <i class="fa fa-bolt"></i> Emergencia
          </button>
          <button id="darkToggle" class="btn btn-secondary" title="Alternar modo oscuro">
            🌙
          </button>
        </div>
      </div>

      <div class="content">
        <!-- LEFT COLUMN (modules container) -->
        <section style="min-height:400px">
          <!-- HOME / MAP MODULE -->
          <div class="card module" id="module-home">
            <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:12px">
              <div>
                <div style="font-weight:800;font-size:16px">Mapa y Ambulancias Cercanas</div>
                <div class="small">Ver ambulancias activas, solicitar y seguir.</div>
              </div>
              <div class="small" id="mapInfo">Actualizando...</div>
            </div>

            <div id="map"></div>

            <div class="panic">
              <button class="btn btn-danger" id="panicBtn" title="Solicitar emergencia">
                <i class="fa fa-exclamation-triangle"></i> SOLICITAR EMERGENCIA
              </button>
              <div style="display:flex;flex-direction:column;gap:8px">
                <button class="btn quick-btn" onclick="openQuickForm('cardiaca')">
                  <i class="fa fa-heartbeat"></i> Dolor torácico
                </button>
                <button class="btn quick-btn" onclick="openQuickForm('trauma')">
                  <i class="fa fa-car-crash"></i> Accidente
                </button>
              </div>
            </div>
          </div>

          <!-- SOLICITAR MODULE -->
          <div class="card module hidden" id="module-solicitar">
            <h3 style="margin-top:0">Solicitar Ambulancia – rápido</h3>
            <p class="small">Usa el formulario rápido o el manual según necesites.</p>

            <div style="display:flex;gap:12px;margin-top:16px">
              <button class="btn btn-primary" onclick="openManualForm()">Solicitud manual</button>
              <button class="btn btn-secondary" onclick="openQuickForm('otro')">Enviar solicitud rápida</button>
            </div>

            <hr style="margin:20px 0;border:0;border-top:1px solid rgba(6,182,212,0.15)">

            <div id="lastAssignment" class="small muted">No hay asignaciones recientes.</div>
          </div>

          <!-- MIS_SOLICITUDES MODULE -->
          <div class="card module hidden" id="module-mis_solicitudes">
            <h3 style="margin-top:0">Mis Solicitudes</h3>
            <div id="misSolicitudesList" style="margin-top:16px">Cargando...</div>
            <div style="text-align:right;margin-top:16px">
              <button class="btn btn-secondary" onclick="loadMyRequests()">Actualizar</button>
            </div>
          </div>

          <!-- PAGOS MODULE -->
          <div class="card module hidden" id="module-pagos">
            <h3 style="margin-top:0">Métodos de pago</h3>
            <div id="paymentsPanel" style="margin-top:16px">Cargando métodos...</div>

            <hr style="margin:20px 0;border:0;border-top:1px solid rgba(6,182,212,0.15)">

            <h4>Añadir tarjeta (demo)</h4>
            <form id="addCardDemo" style="margin-top:16px">
              <div class="form-row">
                <div>
                  <label>Titular</label>
                  <input id="card_holder_demo" required>
                </div>
                <div>
                  <label>Marca</label>
                  <input id="card_brand_demo">
                </div>
              </div>

              <div class="form-row" style="margin-top:12px">
                <div><label>Número</label><input id="card_number_demo" placeholder="4111111111111111" required></div>
                <div><label>Exp (MM/AAAA)</label><input id="card_exp_demo" placeholder="12/2026" required></div>
              </div>

              <div style="text-align:right;margin-top:16px">
                <button class="btn btn-primary" type="submit">Guardar tarjeta</button>
              </div>
            </form>
          </div>

          <!-- PERFIL MODULE -->
          <div class="card module hidden" id="module-perfil">
            <h3 style="margin-top:0">Mi Perfil</h3>
            <div style="display:flex;gap:14px;align-items:center;margin-top:16px">
              <div class="avatar"><?php echo strtoupper(substr($user_name,0,1)); ?></div>
              <div>
                <div style="font-weight:700;font-size:16px"><?php echo htmlspecialchars($user_name); ?></div>
                <div class="small"><?php echo htmlspecialchars($user_email ?: $user_phone); ?></div>
              </div>
            </div>

            <hr style="margin:20px 0;border:0;border-top:1px solid rgba(6,182,212,0.15)">

            <form id="profileForm">
              <label>Nombre completo</label>
              <input id="profile_name" value="<?php echo htmlspecialchars($user_name); ?>">

              <div class="form-row" style="margin-top:12px">
                <div>
                  <label>Teléfono</label>
                  <input id="profile_phone" value="<?php echo htmlspecialchars($user_phone); ?>">
                </div>
                <div>
                  <label>Tipo de sangre</label>
                  <input id="profile_sangre" value="<?php echo htmlspecialchars($user_sangre); ?>">
                </div>
              </div>

              <div style="text-align:right;margin-top:16px">
                <button class="btn btn-primary" type="button" onclick="saveProfile()">Guardar cambios</button>
              </div>
            </form>
          </div>

          <!-- AJUSTES MODULE -->
          <div class="card module hidden" id="module-ajustes">
            <h3 style="margin-top:0">Ajustes</h3>
            <div class="small">Preferencias y opciones de la cuenta</div>
            <div style="margin-top:16px">
              <label>Notificaciones</label>
              <select id="setting_notifications">
                <option value="1">Activadas</option>
                <option value="0">Desactivadas</option>
              </select>
            </div>
            <div style="text-align:right;margin-top:16px">
              <button class="btn btn-secondary" onclick="saveSettings()">Guardar ajustes</button>
            </div>
          </div>
        </section>

        <!-- RIGHT COLUMN -->
        <aside class="right-col">
          <div class="card">
            <div style="display:flex;justify-content:space-between;align-items:center">
              <div>
                <div class="section-title">Estado servicio</div>
                <div class="small">Sigue la ambulancia asignada en tiempo real</div>
              </div>
              <div id="serviceStatus" class="small muted">Sin servicio</div>
            </div>

            <div id="trackingPanel" style="margin-top:16px;display:none">
              <div style="font-weight:800" id="trackingTitulo">Seguimiento</div>
              <div class="small" id="trackingDetalle">Esperando asignación...</div>
            </div>
          </div>

          <div class="card">
            <div class="section-title">Métodos guardados</div>
            <div id="miniPayments">Cargando…</div>
            <div style="text-align:right;margin-top:12px">
              <button class="btn btn-secondary" onclick="switchModule('pagos')">Administrar</button>
            </div>
          </div>

          <div class="card">
            <div class="section-title">Solicitudes recientes</div>
            <div id="miniHistory">Cargando…</div>
            <div style="text-align:right;margin-top:12px">
              <button class="btn btn-secondary" onclick="switchModule('mis_solicitudes')">Ver todo</button>
            </div>
          </div>
        </aside>
      </div>
    </main>
  </div>

  <!-- MODALES -->
  <!-- Modal quick -->
  <div class="modal" id="quickModal">
    <div class="modal-card" style="max-width:480px;text-align:center">
      <h3><i class="fa fa-bolt" style="color:var(--primary)"></i> Enviar solicitud rápida</h3>
      <p class="small muted" style="margin-top:12px">Usaremos tu ubicación actual para enviar una solicitud de forma inmediata.</p>
      <div style="display:flex;gap:10px;justify-content:center;margin-top:20px">
        <button class="btn btn-secondary" onclick="closeQuick()">Cancelar</button>
        <button class="btn btn-primary" id="sendQuickBtn">Enviar ahora</button>
      </div>
    </div>
  </div>

  <!-- Modal manual form (completo) -->
  <div class="modal" id="manualModal">
    <div class="modal-card">
      <h3 style="margin-top:0"><i class="fa fa-file-medical" style="color:var(--primary)"></i> Solicitud manual de ambulancia</h3>
      <p class="small muted">Rellena los datos o usa la ubicación automática.</p>

      <form id="manualForm">
        <div style="display:grid;grid-template-columns:1fr 120px;gap:14px;margin-top:16px">
          <div>
            <label>Nombre del paciente</label>
            <input id="mp_nombre" value="<?php echo htmlspecialchars($user_name); ?>" required>
          </div>
          <div>
            <label>Edad</label>
            <input id="mp_edad" type="number" min="0">
          </div>
        </div>

        <div style="display:grid;grid-template-columns:1fr 1fr;gap:14px;margin-top:14px">
          <div>
            <label>Tipo de emergencia</label>
            <select id="mp_tipo_emergencia" required>
              <option value="">Seleccionar…</option>
              <option value="cardiaca">Dolor torácico</option>
              <option value="trauma">Accidente / Trauma</option>
              <option value="respiratoria">Dificultad respiratoria</option>
              <option value="otro">Otro</option>
            </select>
          </div>

          <div>
            <label>Tipo de ambulancia</label>
            <select id="mp_tipo_ambulancia" required>
              <option value="basica">Básica – $150.000</option>
              <option value="avanzada">Avanzada – $280.000</option>
              <option value="uci_movil">UCI móvil – $450.000</option>
            </select>
          </div>
        </div>

        <div style="margin-top:14px">
          <label>Descripción</label>
          <textarea id="mp_descripcion" placeholder="Describe brevemente la emergencia" required></textarea>
        </div>

        <div style="margin-top:14px">
          <label>Dirección de recogida</label>
          <input id="mp_direccion" placeholder="Calle 123, Barrio, Ciudad" required>
          <div style="display:flex;gap:10px;margin-top:10px">
            <button type="button" class="btn btn-secondary" onclick="fillLocation()">
              <i class="fa fa-map-marker-alt"></i> Usar ubicación actual
            </button>
            <button type="button" class="btn btn-secondary" onclick="openMapPicker()">
              <i class="fa fa-map"></i> Seleccionar en mapa
            </button>
          </div>
        </div>

        <div style="display:grid;grid-template-columns:1fr 1fr;gap:14px;margin-top:14px">
          <div><label>Latitud</label><input id="mp_lat" readonly></div>
          <div><label>Longitud</label><input id="mp_lng" readonly></div>
        </div>

        <div style="margin-top:14px">
          <label>Método de pago</label>
          <select id="mp_metodo_pago">
            <option value="efectivo">Efectivo</option>
            <option value="tarjeta">Tarjeta guardada</option>
            <option value="seguro">Seguro</option>
          </select>
        </div>

        <div style="display:flex;gap:10px;justify-content:flex-end;margin-top:20px">
          <button type="button" class="btn btn-secondary" onclick="closeManualForm()">Cancelar</button>
          <button type="submit" class="btn btn-primary">Enviar solicitud</button>
        </div>
      </form>
    </div>
  </div>

  <!-- Map picker modal -->
  <div class="modal" id="mapPickerModal">
    <div class="modal-card" style="max-width:900px">
      <h3><i class="fa fa-map-marked-alt" style="color:var(--primary)"></i> Seleccionar ubicación en el mapa</h3>
      <div id="pickerMap" style="height:500px;border-radius:16px;margin-top:16px;border:2px solid rgba(6,182,212,0.15)"></div>
      <div style="display:flex;gap:10px;justify-content:flex-end;margin-top:16px">
        <button class="btn btn-secondary" onclick="closeMapPicker()">Cancelar</button>
        <button class="btn btn-primary" onclick="confirmMapPick()">Seleccionar</button>
      </div>
    </div>
  </div>

  <!-- SCRIPTS -->
  <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
  <script>
    const USER_ID = <?php echo json_encode($user_id); ?>;
    const USER_NAME = <?php echo json_encode($user_name); ?>;
    let map, userMarker = null, ambulanceMarkers = [];
    let userLocation = { lat: 10.9878, lng: -74.7889 };
    let currentTrackingInterval = null;
    let pickerMap, pickerMarker = null;

    let lightTiles = 'https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png';
    let darkTiles = 'https://{s}.basemaps.cartocdn.com/dark_all/{z}/{x}/{y}{r}.png';
    let currentTileLayer = null;

    window.addEventListener('load', () => {
      initMap();
      tryGeolocate();
      bindUI();
      loadMiniPanels();
      loadMyRequests();
      loadPayments();
      restoreDarkMode();
    });

    function q(id){ return document.getElementById(id); }
    function showModal(id){ q(id).classList.add('active'); }
    function hideModal(id){ q(id).classList.remove('active'); }

    function switchModule(name, btn){
      document.querySelectorAll('.module').forEach(m=>m.classList.add('hidden'));
      const el = q('module-'+name);
      if(el) el.classList.remove('hidden');
      document.querySelectorAll('#mainNav button').forEach(b=>b.classList.remove('active'));
      if(btn) btn.classList.add('active');
      if(name === 'mis_solicitudes') loadMyRequests();
      if(name === 'pagos') loadPayments();
      if(name === 'home') loadNearbyAmbulances();
    }

    function initMap(){
      map = L.map('map', { zoomControl: true }).setView([userLocation.lat, userLocation.lng], 13);
      currentTileLayer = L.tileLayer(lightTiles, { attribution: '© OpenStreetMap', maxZoom: 19 }).addTo(map);
      L.control.zoom({ position: 'bottomright' }).addTo(map);
    }

    function tryGeolocate(){
      if(navigator.geolocation){
        navigator.geolocation.getCurrentPosition(pos=>{
          userLocation.lat = pos.coords.latitude; userLocation.lng = pos.coords.longitude;
          map.setView([userLocation.lat,userLocation.lng],14);
          updateUserMarker();
          loadNearbyAmbulances();
        }, err=>{
          console.warn('Geolocation failed', err); loadNearbyAmbulances();
        }, { enableHighAccuracy: true, timeout: 8000 });
      } else loadNearbyAmbulances();
    }

    function createAmbulanceIcon(stateColor) {
      const gradient = `linear-gradient(135deg, ${stateColor} 0%, ${shadeColor(stateColor, -20)} 100%)`;
      const html = `<div style="width:48px;height:48px;background:${gradient};border-radius:50%;display:flex;align-items:center;justify-content:center;color:white;font-size:24px;box-shadow:0 8px 24px rgba(0,0,0,0.2);border:3px solid white"><i class="fas fa-ambulance ambulance-icon"></i></div>`;
      return L.divIcon({
        html,
        className: 'leaflet-div-icon ambulance-marker',
        iconSize: [48, 48],
        iconAnchor: [24, 24]
      });
    }

    function createUserIcon() {
      const gradient = `linear-gradient(135deg, #06b6d4 0%, #0891b2 100%)`;
      const html = `<div style="width:44px;height:44px;background:${gradient};border-radius:50%;display:flex;align-items:center;justify-content:center;color:white;font-size:20px;box-shadow:0 8px 24px rgba(6,182,212,0.4);border:3px solid white"><i class="fas fa-user user-icon"></i></div>`;
      return L.divIcon({
        html,
        className: 'leaflet-div-icon user-marker',
        iconSize: [44, 44],
        iconAnchor: [22, 22]
      });
    }

    function shadeColor(hex, percent) {
      try {
        let R = parseInt(hex.substring(1,3),16);
        let G = parseInt(hex.substring(3,5),16);
        let B = parseInt(hex.substring(5,7),16);
        R = parseInt(R * (100 + percent) / 100);
        G = parseInt(G * (100 + percent) / 100);
        B = parseInt(B * (100 + percent) / 100);
        R = (R<255)?R:255; G = (G<255)?G:255; B = (B<255)?B:255;
        const RR = ((R.toString(16).length==1)?"0"+R.toString(16):R.toString(16));
        const GG = ((G.toString(16).length==1)?"0"+G.toString(16):G.toString(16));
        const BB = ((B.toString(16).length==1)?"0"+B.toString(16):B.toString(16));
        return "#"+RR+GG+BB;
      } catch(e) {
        return hex;
      }
    }

    function updateUserMarker(){
      if (userMarker) {
        userMarker.setLatLng([userLocation.lat,userLocation.lng]);
      } else {
        userMarker = L.marker([userLocation.lat,userLocation.lng], { icon: createUserIcon() }).addTo(map).bindPopup('Tu ubicación');
      }
    }

    async function loadNearbyAmbulances(){
      try {
        const url = `../api/ambulancia/ambulancias_cercanas.php?latitud=${userLocation.lat}&longitud=${userLocation.lng}&radio=50`;
        const res = await fetch(url);
        const d = await res.json();
        if(d.success && d.ambulancias){
          renderAmbulances(d.ambulancias);
          q('mapInfo').textContent = `${d.ambulancias.length} ambulancias encontradas`;
        } else {
          q('mapInfo').textContent = d.message || 'Sin ambulancias';
        }
      } catch(e){ console.error(e); q('mapInfo').textContent='Error'; }
    }

    function renderAmbulances(list){
      ambulanceMarkers.forEach(m=>{ try{ map.removeLayer(m); } catch(e){} });
      ambulanceMarkers = [];
      const bounds = [[userLocation.lat,userLocation.lng]];
      list.forEach(a=>{
        let color = '#95a5a6';
        if (Number(a.disponible) === 1) color = '#22c55e';
        if (Number(a.en_servicio) === 1) color = '#f59e0b';
        if (a.estado && (String(a.estado).toLowerCase().includes('asignada') || String(a.estado).toLowerCase().includes('aceptada'))) color = '#ef4444';

        const icon = createAmbulanceIcon(color);
        const marker = L.marker([a.latitud_actual,a.longitud_actual], { icon }).addTo(map);
        marker.bindPopup(`<strong>${escapeHtml(a.placa || '')}</strong><div class="small muted">${escapeHtml(a.tipo_ambulancia || '')} • ${escapeHtml(a.marca || '')} ${escapeHtml(a.modelo || '')}</div>`);
        ambulanceMarkers.push(marker);
        bounds.push([a.latitud_actual,a.longitud_actual]);
      });
      if(bounds.length) try { map.fitBounds(bounds,{padding:[60,60]}); } catch(e) {}
    }

    function bindUI(){
      q('panicBtn').addEventListener('click', ()=> openQuickForm('otro'));
      q('sendQuickBtn').addEventListener('click', sendQuickRequest);
      q('manualForm').addEventListener('submit', async (e)=>{
        e.preventDefault();
        await submitManualForm();
      });
      q('addCardDemo')?.addEventListener('submit', async (e)=>{ e.preventDefault(); await addDemoCard(); });
      document.querySelectorAll('.modal').forEach(mod=>{
        mod.addEventListener('click', e=>{
          if(e.target === mod) mod.classList.remove('active');
        });
      });

      const darkToggle = q('darkToggle');
      if (darkToggle) darkToggle.addEventListener('click', ()=>{
        document.body.classList.toggle('dark');
        const enabled = document.body.classList.contains('dark');
        localStorage.setItem('darkMode', enabled ? 'true' : 'false');
        if (currentTileLayer) map.removeLayer(currentTileLayer);
        currentTileLayer = L.tileLayer(enabled ? darkTiles : lightTiles, { attribution: '© OpenStreetMap', maxZoom: 19 }).addTo(map);
        darkToggle.textContent = enabled ? '☀️' : '🌙';
      });
    }

    function openQuickForm(type){ window.quickType = type; showModal('quickModal'); }
    function closeQuick(){ hideModal('quickModal'); }

    async function sendQuickRequest(){
      const btn = q('sendQuickBtn'); btn.disabled=true; btn.textContent='Enviando...';
      const payload = {
        nombre_paciente: USER_NAME,
        edad_paciente: 0,
        tipo_emergencia: window.quickType || 'otro',
        descripcion_emergencia: 'Solicitud rápida vía botón',
        direccion_recogida: `Lat: ${userLocation.lat.toFixed(6)}, Lng: ${userLocation.lng.toFixed(6)}`,
        latitud_recogida: userLocation.lat,
        longitud_recogida: userLocation.lng,
        destino: '',
        tipo_ambulancia: 'basica',
        metodo_pago: 'efectivo'
      };
      try {
        const res = await fetch('../api/usuario/solicitar_ambulancia.php', { method:'POST', headers:{'Content-Type':'application/json'}, body: JSON.stringify(payload) });
        const d = await res.json();
        if(d.success){ alert(d.message || 'Solicitud enviada'); hideModal('quickModal'); loadMyRequests(); if(d.ambulancia_asignada) startTracking(d.id_solicitud); }
        else alert('Error: '+(d.message||''));
      } catch(err){ console.error(err); alert('Error al enviar'); }
      finally{ btn.disabled=false; btn.textContent='Enviar ahora'; }
    }

    function openManualForm(){
      q('mp_nombre').value = USER_NAME || '';
      q('mp_edad').value = '';
      q('mp_descripcion').value = '';
      q('mp_direccion').value = '';
      q('mp_lat').value = '';
      q('mp_lng').value = '';
      showModal('manualModal');
    }
    function closeManualForm(){ hideModal('manualModal'); }

    async function submitManualForm(){
      const payload = {
        nombre_paciente: q('mp_nombre').value.trim(),
        edad_paciente: parseInt(q('mp_edad').value) || 0,
        tipo_emergencia: q('mp_tipo_emergencia').value,
        descripcion_emergencia: q('mp_descripcion').value.trim(),
        direccion_recogida: q('mp_direccion').value.trim() || `Lat: ${userLocation.lat.toFixed(6)}, Lng: ${userLocation.lng.toFixed(6)}`,
        latitud_recogida: parseFloat(q('mp_lat').value) || userLocation.lat,
        longitud_recogida: parseFloat(q('mp_lng').value) || userLocation.lng,
        destino: '',
        tipo_ambulancia: q('mp_tipo_ambulancia').value,
        metodo_pago: q('mp_metodo_pago').value
      };
      if(!payload.nombre_paciente || !payload.tipo_emergencia || !payload.descripcion_emergencia){
        alert('Completa los campos obligatorios');
        return;
      }
      try {
        const res = await fetch('../api/usuario/solicitar_ambulancia.php',{ method:'POST', headers:{'Content-Type':'application/json'}, body: JSON.stringify(payload) });
        const d = await res.json();
        if(d.success){ alert(d.message || 'Solicitud enviada'); closeManualForm(); loadMyRequests(); if(d.ambulancia_asignada) startTracking(d.id_solicitud); }
        else alert('Error: '+(d.message||''));
      } catch(err){ console.error(err); alert('Error de conexión'); }
    }

    function fillLocation(){
      if(navigator.geolocation){
        navigator.geolocation.getCurrentPosition(pos=>{
          q('mp_lat').value = pos.coords.latitude;
          q('mp_lng').value = pos.coords.longitude;
          q('mp_direccion').value = `Lat: ${pos.coords.latitude.toFixed(6)}, Lng: ${pos.coords.longitude.toFixed(6)}`;
        }, err=>{ alert('No se pudo obtener la ubicación'); });
      } else alert('Tu navegador no soporta geolocalización');
    }

    function openMapPicker(){
      showModal('mapPickerModal');
      setTimeout(()=> {
        if(!pickerMap){
          pickerMap = L.map('pickerMap').setView([userLocation.lat,userLocation.lng],13);
          L.tileLayer(lightTiles,{maxZoom:19}).addTo(pickerMap);
          pickerMarker = L.marker([userLocation.lat,userLocation.lng], { draggable:true }).addTo(pickerMap);
          pickerMarker.on('dragend', ()=> {
            const p = pickerMarker.getLatLng();
            q('mp_lat').value = p.lat;
            q('mp_lng').value = p.lng;
          });
          pickerMap.on('click', e=>{
            pickerMarker.setLatLng(e.latlng);
            q('mp_lat').value = e.latlng.lat;
            q('mp_lng').value = e.latlng.lng;
          });
        } else pickerMap.invalidateSize();
      }, 200);
    }
    function closeMapPicker(){ hideModal('mapPickerModal'); }
    function confirmMapPick(){
      const p = pickerMarker.getLatLng();
      q('mp_lat').value = p.lat; q('mp_lng').value = p.lng;
      q('mp_direccion').value = `Lat: ${p.lat.toFixed(6)}, Lng: ${p.lng.toFixed(6)}`;
      closeMapPicker();
    }

    async function loadMyRequests(){
      try {
        q('misSolicitudesList').innerHTML = 'Cargando...';
        const res = await fetch('../api/usuario/mis_solicitudes.php?limit=20');
        const d = await res.json();
        if(d.success && d.solicitudes){
          const html = d.solicitudes.map(s=>`
            <div class="history-item">
              <div>
                <strong>${escapeHtml(s.tipo_emergencia || '-')}</strong>
                <div class="small muted">${new Date(s.fecha_solicitud).toLocaleString()}</div>
              </div>
              <div class="muted">${escapeHtml(s.estado || '')}</div>
            </div>
          `).join('');
          q('misSolicitudesList').innerHTML = html || '<div class="small muted">No hay solicitudes</div>';
          q('miniHistory').innerHTML = d.solicitudes.slice(0,3).map(s=>`<div class="small">${escapeHtml(s.tipo_emergencia)} – <span class="muted">${new Date(s.fecha_solicitud).toLocaleString()}</span></div>`).join('');
          const active = d.solicitudes.find(x=> ['asignada','aceptada','en_camino','en_ubicacion','paciente_abordado','en_traslado'].includes(x.estado));
          if(active){ q('serviceStatus').textContent = active.estado; startTracking(active.id_solicitud); }
        } else { q('misSolicitudesList').innerHTML = '<div class="small muted">No hay solicitudes</div>'; }
      } catch(err){ console.error(err); q('misSolicitudesList').innerHTML = '<div class="small muted">Error al cargar</div>'; }
    }

    async function loadPayments(){
      try {
        const res = await fetch('../api/usuario/payment_methods.php');
        const d = await res.json();
        const panel = q('paymentsPanel');
        const mini = q('miniPayments');
        panel.innerHTML = ''; mini.innerHTML = '';
        if(d.success && d.methods && d.methods.length){
          d.methods.forEach(m=>{
            const div = document.createElement('div'); div.className='payment-item';
            div.innerHTML = `<div><strong>${escapeHtml(m.brand||'Tarjeta')}</strong><div class="small muted">**** ${escapeHtml(m.last4)} • Exp ${escapeHtml(String(m.exp_month))}/${escapeHtml(String(m.exp_year))}</div></div>
              <div><button class="btn btn-secondary" onclick="deleteCard(${parseInt(m.id_payment)})">Eliminar</button></div>`;
            panel.appendChild(div);
          });
          mini.innerHTML = d.methods.slice(0,2).map(m=>`<div class="small">**** ${escapeHtml(m.last4)} • ${escapeHtml(m.brand)}</div>`).join('');
        } else {
          panel.innerHTML = '<div class="small muted">No hay métodos guardados</div>';
          mini.innerHTML = '<div class="small muted">No hay métodos</div>';
        }
      } catch(err){ console.error(err); }
    }

    async function addDemoCard(){
      const holder = q('card_holder_demo').value.trim();
      const num = q('card_number_demo').value.replace(/\s+/g,'');
      const exp = q('card_exp_demo').value.trim();
      const brand = q('card_brand_demo').value.trim();
      if(!holder || !num || !exp){ alert('Completa los datos'); return; }
      const [mm,yyyy] = exp.split('/');
      const payload = { holder_name: holder, card_number: num, exp_month: parseInt(mm)||0, exp_year: parseInt(yyyy)||0, brand: brand };
      try {
        const res = await fetch('../api/usuario/add_payment_method.php', { method:'POST', headers:{'Content-Type':'application/json'}, body: JSON.stringify(payload) });
        const d = await res.json();
        if(d.success){ alert('Tarjeta guardada (demo)'); q('addCardDemo').reset(); loadPayments(); } else alert('Error: '+(d.message||''));
      } catch(err){ console.error(err); alert('Error'); }
    }

    async function deleteCard(id){
      if(!confirm('Eliminar método?')) return;
      try {
        const res = await fetch('../api/usuario/payment_methods.php',{ method:'DELETE', headers:{'Content-Type':'application/json'}, body: JSON.stringify({ id_payment: id }) });
        const d = await res.json();
        if(d.success){ alert('Eliminado'); loadPayments(); } else alert('Error: '+(d.message||''));
      } catch(err){ console.error(err); }
    }

    function startTracking(id_solicitud){
      if(!id_solicitud) return;
      q('trackingPanel').style.display = 'block';
      q('trackingTitulo').textContent = 'Seguimiento – ID ' + id_solicitud;
      if(currentTrackingInterval) clearInterval(currentTrackingInterval);
      currentTrackingInterval = setInterval(async ()=>{
        try {
          const res = await fetch(`../api/seguimiento/ubicacion_tiempo_real.php?id_solicitud=${id_solicitud}`);
          const d = await res.json();
          if(d.success && d.data){
            q('trackingDetalle').textContent = (d.data.estado ? d.data.estado : 'En camino') + (d.data.placa ? ' – ' + d.data.placa : '');
            if(d.data.ambulancia_lat && d.data.ambulancia_lng){
              ambulanceMarkers = ambulanceMarkers.filter(m => {
                try { map.removeLayer(m); } catch(e) {}
                return false;
              });
              const icon = createAmbulanceIcon('#ef4444');
              const m = L.marker([d.data.ambulancia_lat,d.data.ambulancia_lng], { icon }).addTo(map);
              ambulanceMarkers.push(m);
            }
            if(d.data.estado === 'completada'){ clearInterval(currentTrackingInterval); alert('Servicio completado'); q('trackingPanel').style.display='none'; loadMyRequests(); }
          }
        } catch(err){ console.warn(err); }
      }, 5000);
    }

    async function saveProfile(){
      const payload = { nombre: q('profile_name').value.trim(), telefono: q('profile_phone').value.trim(), tipo_sangre: q('profile_sangre').value.trim() };
      try {
        const res = await fetch('../api/usuario/actualizar_perfil.php',{ method:'POST', headers:{'Content-Type':'application/json'}, body: JSON.stringify(payload) });
        const d = await res.json();
        if(d.success){ alert('Perfil actualizado'); location.reload(); } else alert('Error: '+(d.message||''));
      } catch(err){ console.error(err); alert('Error'); }
    }

    function loadMiniPanels(){ loadPayments(); loadMyRequests(); }
    function logout(){ if(confirm('Cerrar sesión?')) location.href='../api/auth/logout.php'; }
    function saveSettings(){ alert('Ajustes guardados (demo)'); }

    function escapeHtml(str){
      if (str === null || str === undefined) return '';
      return String(str)
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#39;');
    }

    setInterval(()=>{ if(ambulanceMarkers.length>40){ ambulanceMarkers.splice(0,10).forEach(m=>{ try{ map.removeLayer(m); } catch(e){} }); } }, 15000);

    function restoreDarkMode(){
      const val = localStorage.getItem('darkMode');
      if (!map) return;
      if (val === 'true') {
        if (currentTileLayer) map.removeLayer(currentTileLayer);
        currentTileLayer = L.tileLayer(darkTiles, { attribution: '© OpenStreetMap', maxZoom: 19 }).addTo(map);
        document.body.classList.add('dark');
        const darkToggle = q('darkToggle'); if(darkToggle) darkToggle.textContent = '☀️';
      } else {
        if (currentTileLayer) map.removeLayer(currentTileLayer);
        currentTileLayer = L.tileLayer(lightTiles, { attribution: '© OpenStreetMap', maxZoom: 19 }).addTo(map);
        document.body.classList.remove('dark');
        const darkToggle = q('darkToggle'); if(darkToggle) darkToggle.textContent = '🌙';
      }
    }

    window.addEventListener('beforeunload', () => {
      if (currentTrackingInterval) clearInterval(currentTrackingInterval);
    });

  </script>
</body>
</html>