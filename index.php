<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="utf-8" />
<meta name="viewport" content="width=device-width,initial-scale=1" />
<title>MedEmergency — Login</title>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

<style>
  *{box-sizing:border-box;margin:0;padding:0}
  html,body{height:100%}
  body{
    font-family: "Segoe UI", -apple-system, BlinkMacSystemFont, Roboto, "Helvetica Neue", Arial; 
    color:#0f1724; 
    -webkit-font-smoothing:antialiased; 
    -moz-osx-font-smoothing:grayscale;
    overflow-x: hidden;
  }

  .bg-video {
    position:fixed; inset:0; z-index:-2; overflow:hidden;
  }

  .bg-video video{ 
    width:100%; height:100%; object-fit:cover; 
    filter:brightness(.4) saturate(.95) contrast(1.1); 
    transform: scale(1.05); 
    animation: videoZoom 20s ease-in-out infinite alternate;
  }

  @keyframes videoZoom {
    0% { transform: scale(1.05); filter:brightness(.4) saturate(.95) hue-rotate(0deg); }
    100% { transform: scale(1.1); filter:brightness(.45) saturate(1) hue-rotate(5deg); }
  }

  .bg-overlay {
    position:fixed; inset:0; z-index:-1;
    background: 
      radial-gradient(circle at 15% 25%, rgba(6, 182, 212, 0.12), transparent 40%),
      radial-gradient(circle at 85% 75%, rgba(124, 58, 237, 0.12), transparent 40%),
      linear-gradient(180deg, rgba(10,25,47,0.65), rgba(15,35,60,0.75));
    animation: overlayPulse 8s ease-in-out infinite;
    pointer-events:none;
  }

  @keyframes overlayPulse {
    0%, 100% { opacity: 0.95; }
    50% { opacity: 1; }
  }

  .particles {
    position: fixed;
    inset: 0;
    z-index: -1;
    pointer-events: none;
    background: 
      radial-gradient(2px 2px at 20% 30%, rgba(255,255,255,.15), transparent),
      radial-gradient(2px 2px at 60% 70%, rgba(255,255,255,.1), transparent),
      radial-gradient(1px 1px at 50% 50%, rgba(6,182,212,.2), transparent),
      radial-gradient(1px 1px at 80% 10%, rgba(124,58,237,.15), transparent);
    background-size: 200px 200px, 150px 150px, 250px 250px, 180px 180px;
    animation: particlesFloat 30s linear infinite;
  }

  @keyframes particlesFloat {
    0% { background-position: 0 0, 0 0, 0 0, 0 0; }
    100% { background-position: 200px 200px, -150px 150px, 250px -250px, -180px 180px; }
  }

  .wrap {
    min-height:100vh; display:flex; align-items:center; justify-content:center; padding:28px;
    position: relative;
  }

  .card {
    width:100%; max-width:1020px; display:grid; grid-template-columns: 440px 1fr; gap:0;
    background: rgba(255,255,255,0.10); 
    backdrop-filter: blur(24px) saturate(180%);
    border-radius:32px; 
    box-shadow: 
      0 30px 90px rgba(2,6,23,0.5),
      0 0 1px 1px rgba(255,255,255,0.1) inset,
      0 0 80px rgba(6,182,212,0.08);
    overflow:hidden;
    border: 1px solid rgba(255,255,255,0.12);
    animation: cardEntry 0.9s cubic-bezier(0.34, 1.56, 0.64, 1);
    position: relative;
  }

  @keyframes cardEntry {
    0% { opacity: 0; transform: translateY(40px) scale(0.94); }
    100% { opacity: 1; transform: translateY(0) scale(1); }
  }

  .card::before {
    content: '';
    position: absolute;
    inset: -2px;
    background: linear-gradient(135deg, 
      rgba(6,182,212,0.3), 
      rgba(124,58,237,0.3), 
      rgba(6,182,212,0.3)
    );
    border-radius: 32px;
    z-index: -1;
    opacity: 0;
    animation: borderGlow 4s ease-in-out infinite;
  }

  @keyframes borderGlow {
    0%, 100% { opacity: 0; }
    50% { opacity: 0.4; }
  }

  .left {
    padding:40px 36px; 
    display:flex; 
    flex-direction:column; 
    gap:20px;
    background: linear-gradient(180deg, 
      rgba(255,255,255,0.95), 
      rgba(248,250,252,0.92)
    );
    position: relative;
    overflow: hidden;
  }

  .left::before {
    content: '';
    position: absolute;
    top: -50%;
    right: -30%;
    width: 300px;
    height: 300px;
    background: radial-gradient(circle, rgba(6,182,212,0.08), transparent 70%);
    animation: floatBlob 10s ease-in-out infinite;
  }

  @keyframes floatBlob {
    0%, 100% { transform: translate(0, 0) scale(1); }
    50% { transform: translate(-20px, 20px) scale(1.1); }
  }

  .brand {
    display:flex; 
    align-items:center; 
    gap:14px;
    animation: logoEntry 0.8s cubic-bezier(0.34, 1.56, 0.64, 1) 0.2s backwards;
    position: relative;
    z-index: 1;
  }

  @keyframes logoEntry {
    0% { opacity: 0; transform: translateX(-20px); }
    100% { opacity: 1; transform: translateX(0); }
  }

  .brand i{
    font-size:38px;
    background: linear-gradient(135deg, #ff6b6b, #ee5a52);
    -webkit-background-clip: text;
    -webkit-text-fill-color: transparent;
    filter: drop-shadow(0 2px 8px rgba(255,107,107,0.3));
    animation: iconFloat 3s ease-in-out infinite;
  }

  @keyframes iconFloat {
    0%, 100% { transform: translateY(0) rotate(0deg); }
    50% { transform: translateY(-5px) rotate(3deg); }
  }

  .brand h1{
    font-size:24px; 
    letter-spacing:0.3px; 
    color:#0b1b2b;
    font-weight: 700;
  }

  .subtitle { 
    color:#64748b; 
    font-size:14px; 
    margin-top:-8px;
    animation: fadeIn 0.8s ease 0.3s backwards;
  }

  @keyframes fadeIn {
    from { opacity: 0; }
    to { opacity: 1; }
  }

  .role-grid { 
    display:flex; 
    gap:10px; 
    margin-top:8px; 
    flex-wrap:wrap;
    animation: fadeIn 0.8s ease 0.4s backwards;
    position: relative;
    z-index: 1;
  }

  .role-pill {
    flex:1 1 46%; 
    display:flex; 
    gap:10px; 
    align-items:center; 
    padding:12px 14px;
    border-radius:16px; 
    background:rgba(11,27,43,0.04); 
    cursor:pointer; 
    transition:all .35s cubic-bezier(0.34, 1.56, 0.64, 1);
    border: 2px solid rgba(11,27,43,0.06);
    position: relative;
    overflow: hidden;
  }

  .role-pill::before {
    content: '';
    position: absolute;
    inset: 0;
    background: linear-gradient(135deg, rgba(6,182,212,0.15), rgba(124,58,237,0.15));
    opacity: 0;
    transition: opacity 0.35s ease;
  }

  .role-pill:hover {
    transform: translateY(-3px);
    box-shadow: 0 8px 24px rgba(6,182,212,0.15);
  }

  .role-pill.active { 
    background: linear-gradient(135deg, rgba(6,182,212,0.15), rgba(124,58,237,0.12)); 
    border-color:rgba(6,182,212,0.4); 
    box-shadow: 0 8px 28px rgba(6,182,212,0.2);
    transform: scale(1.03);
  }

  .role-pill.active::before {
    opacity: 1;
  }

  .role-pill i { 
    font-size:20px; 
    width:32px; 
    text-align:center; 
    color:#334155;
    transition: transform 0.35s cubic-bezier(0.34, 1.56, 0.64, 1);
  }

  .role-pill:hover i,
  .role-pill.active i {
    transform: scale(1.15) rotate(5deg);
  }

  .form { 
    margin-top:8px; 
    display:flex; 
    flex-direction:column; 
    gap:14px;
    animation: fadeIn 0.8s ease 0.5s backwards;
    position: relative;
    z-index: 1;
  }

  .input {
    display:flex; 
    flex-direction:column; 
    gap:8px;
  }

  .input label{
    font-size:13px; 
    color:#475569; 
    font-weight:600;
    transition: color 0.3s ease;
  }

  .input:focus-within label {
    color:#06b6d4;
  }

  .input input, .input select {
    padding:13px 16px; 
    border-radius:14px; 
    border:2px solid rgba(15,23,36,0.08);
    background:#fff; 
    font-size:15px; 
    outline:none;
    transition: all 0.35s cubic-bezier(0.34, 1.56, 0.64, 1);
    font-family: inherit;
  }

  .input input:focus, .input select:focus {
    border-color:#06b6d4;
    box-shadow: 0 0 0 4px rgba(6,182,212,0.1), 0 8px 24px rgba(6,182,212,0.15);
    transform: translateY(-2px);
  }

  .btn {
    padding:13px 18px; 
    border-radius:14px; 
    border:none; 
    cursor:pointer; 
    font-weight:700;
    font-size: 15px;
    transition: all 0.35s cubic-bezier(0.34, 1.56, 0.64, 1);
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
    background: rgba(255,255,255,0.3);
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

  .btn:not(.ghost) {
    background: linear-gradient(135deg,#06b6d4,#7c3aed); 
    color:white; 
    box-shadow:0 10px 30px rgba(6,182,212,0.3);
  }

  .btn:not(.ghost):hover {
    box-shadow:0 14px 40px rgba(6,182,212,0.4);
    transform: translateY(-2px);
  }

  .btn.ghost { 
    background:transparent; 
    color:#475569; 
    box-shadow:none; 
    border:2px solid rgba(11,27,43,0.1);
  }

  .btn.ghost:hover {
    background: rgba(11,27,43,0.05);
    border-color: rgba(11,27,43,0.15);
  }

  .helper { 
    font-size:13px; 
    color:#64748b; 
    display:flex; 
    justify-content:space-between; 
    align-items:center; 
    gap:10px;
    flex-wrap: wrap;
  }

  .helper a {
    color: #06b6d4;
    text-decoration: none;
    transition: color 0.3s ease;
  }

  .helper a:hover {
    color: #7c3aed;
  }

  .right {
    padding:40px 36px; 
    background: linear-gradient(135deg,
      rgba(6,182,212,0.08),
      rgba(124,58,237,0.08)
    ); 
    display:flex; 
    flex-direction:column; 
    gap:18px; 
    justify-content:center;
    position: relative;
    overflow: hidden;
  }

  .right::before {
    content: '';
    position: absolute;
    top: -100px;
    right: -100px;
    width: 400px;
    height: 400px;
    background: radial-gradient(circle, rgba(124,58,237,0.15), transparent 70%);
    animation: floatBlob2 12s ease-in-out infinite;
  }

  @keyframes floatBlob2 {
    0%, 100% { transform: translate(0, 0) rotate(0deg); }
    50% { transform: translate(30px, -30px) rotate(180deg); }
  }

  .big-hero { 
    font-size:28px; 
    font-weight:800; 
    color:#fff; 
    line-height:1.2;
    text-shadow: 0 4px 12px rgba(0,0,0,0.3);
    animation: slideInRight 0.8s cubic-bezier(0.34, 1.56, 0.64, 1) 0.3s backwards;
    position: relative;
    z-index: 1;
  }

  @keyframes slideInRight {
    0% { opacity: 0; transform: translateX(30px); }
    100% { opacity: 1; transform: translateX(0); }
  }

  .lead { 
    color:rgba(255,255,255,0.9); 
    font-size:15px;
    line-height: 1.6;
    animation: fadeIn 0.8s ease 0.5s backwards;
    position: relative;
    z-index: 1;
  }

  .feature-list { 
    margin-top:16px; 
    display:grid; 
    gap:12px;
    animation: fadeIn 0.8s ease 0.6s backwards;
    position: relative;
    z-index: 1;
  }

  .feature { 
    display:flex; 
    gap:14px; 
    align-items:flex-start; 
    background:rgba(255,255,255,0.12); 
    backdrop-filter: blur(10px);
    border-radius:16px; 
    padding:16px; 
    box-shadow: 0 8px 24px rgba(0,0,0,0.1);
    border: 1px solid rgba(255,255,255,0.15);
    transition: all 0.35s cubic-bezier(0.34, 1.56, 0.64, 1);
  }

  .feature:hover {
    transform: translateX(8px);
    box-shadow: 0 12px 32px rgba(6,182,212,0.2);
    background:rgba(255,255,255,0.18);
  }

  .feature i { 
    width:42px; 
    height:42px; 
    border-radius:12px; 
    display:flex; 
    align-items:center; 
    justify-content:center; 
    background:linear-gradient(135deg,#06b6d4,#7c3aed); 
    color:#fff; 
    font-size:18px;
    box-shadow: 0 6px 20px rgba(6,182,212,0.3);
    transition: transform 0.35s cubic-bezier(0.34, 1.56, 0.64, 1);
  }

  .feature:hover i {
    transform: scale(1.1) rotate(5deg);
  }

  .feature strong {
    color: #fff;
  }

  .feature div {
    flex: 1;
  }

  .feature div div {
    color:rgba(255,255,255,0.85);
    font-size:13px;
    margin-top: 4px;
  }

  .small-links { 
    margin-top:16px; 
    display:flex; 
    gap:16px; 
    flex-wrap:wrap; 
    color:rgba(255,255,255,0.8); 
    font-size:13px;
    position: relative;
    z-index: 1;
  }

  .small-links a {
    color: rgba(255,255,255,0.9);
    text-decoration: none;
    transition: all 0.3s ease;
    padding: 4px 8px;
    border-radius: 6px;
  }

  .small-links a:hover {
    color: #fff;
    background: rgba(255,255,255,0.1);
  }

  .modal-backdrop { 
    position:fixed; 
    inset:0; 
    display:flex; 
    align-items:center; 
    justify-content:center; 
    background:rgba(6,10,20,0.75); 
    backdrop-filter: blur(8px);
    z-index:1000;
    animation: fadeIn 0.3s ease;
  }

  .modal { 
    width:100%; 
    max-width:560px; 
    background:rgba(255,255,255,0.98); 
    backdrop-filter: blur(20px);
    border-radius:24px; 
    padding:28px 32px; 
    box-shadow: 0 40px 100px rgba(3,7,18,0.6);
    border: 1px solid rgba(255,255,255,0.2);
    animation: modalEntry 0.4s cubic-bezier(0.34, 1.56, 0.64, 1);
  }

  @keyframes modalEntry {
    0% { opacity: 0; transform: scale(0.9) translateY(20px); }
    100% { opacity: 1; transform: scale(1) translateY(0); }
  }

  .modal h3 { 
    margin-bottom:8px;
    font-size: 22px;
    color: #0b1b2b;
  }

  .modal .grid { 
    display:grid; 
    gap:12px;
  }

  .modal input,
  .modal select {
    padding:12px 16px;
    border-radius:12px;
    border:2px solid rgba(15,23,36,0.08);
    font-size:15px;
    outline:none;
    transition: all 0.3s ease;
    font-family: inherit;
  }

  .modal input:focus,
  .modal select:focus {
    border-color:#06b6d4;
    box-shadow: 0 0 0 4px rgba(6,182,212,0.1);
  }

  .modal label {
    font-weight:700;
    font-size:13px;
    color:#475569;
  }

  .toast { 
    position:fixed; 
    right:24px; 
    top:24px; 
    background:rgba(255,255,255,0.98); 
    backdrop-filter: blur(20px);
    border-radius:16px; 
    padding:14px 20px; 
    box-shadow:0 12px 40px rgba(3,7,18,0.25); 
    z-index:1100; 
    display:flex; 
    gap:12px; 
    align-items:center;
    animation: toastEntry 0.4s cubic-bezier(0.34, 1.56, 0.64, 1);
  }

  @keyframes toastEntry {
    0% { opacity: 0; transform: translateX(100px); }
    100% { opacity: 1; transform: translateX(0); }
  }

  .toast.success { border-left:4px solid #22c55e; }
  .toast.error { border-left:4px solid #ef4444; }

  @media (max-width:920px){
    .card { grid-template-columns: 1fr; max-width:680px }
    .right{ order:2 }
    .left{ order:1 }
    .role-pill { flex: 1 1 100%; }
  }

  @media (max-width:480px){
    .wrap { padding: 16px; }
    .card { border-radius: 24px; }
    .left, .right { padding: 24px; }
    .big-hero { font-size: 22px; }
  }
</style>
</head>
<body>

<div class="bg-video" aria-hidden="true">
  <video autoplay muted loop playsinline>
    <source src="Cinematica.mp4" type="video/mp4">
  </video>
</div>
<div class="bg-overlay" aria-hidden="true"></div>
<div class="particles" aria-hidden="true"></div>

<div class="wrap">
  <div class="card" role="main" aria-label="MedEmergency Login Card">

    <div class="left">
      <div class="brand">
        <i class="fas fa-ambulance"></i>
        <div>
          <h1>MedEmergency</h1>
          <div class="subtitle">Accede a tu cuenta o crea una nueva</div>
        </div>
      </div>

      <div class="role-grid" id="roles">
        <div class="role-pill active" data-role="usuario"><i class="fas fa-user"></i> Usuario</div>
        <div class="role-pill" data-role="conductor"><i class="fas fa-steering-wheel"></i> Conductor</div>
        <div class="role-pill" data-role="paramedico"><i class="fas fa-user-md"></i> Paramédico</div>
        <div class="role-pill" data-role="admin"><i class="fas fa-user-shield"></i> Admin</div>
      </div>

      <form id="loginForm" class="form" autocomplete="on">
        <div class="input">
          <label for="email">Correo electrónico</label>
          <input id="email" type="email" placeholder="correo@ejemplo.com" required>
        </div>

        <div class="input">
          <label for="password">Contraseña</label>
          <input id="password" type="password" placeholder="••••••••" required>
        </div>

        <div class="helper">
          <a href="#" id="openRecover">¿Olvidaste la contraseña?</a>
          <div style="display:flex;gap:10px">
            <a href="registro.php" class="btn ghost" style="text-decoration:none;display:inline-flex;align-items:center;justify-content:center">Crear cuenta</a>
            <button type="submit" class="btn">Iniciar sesión</button>
          </div>
        </div>
      </form>

      <div style="margin-top:8px; font-size:13px; color:#64748b">Accede como el rol seleccionado. Cambia el rol antes de iniciar sesión o registrarte.</div>
    </div>

    <div class="right">
      <div class="big-hero">Rápido. Seguro. Disponible 24/7.</div>
      <div class="lead">Gestiona ambulancias, solicitudes y personal desde un sólo lugar.</div>

      <div class="feature-list">
        <div class="feature">
          <i class="fas fa-bolt"></i>
          <div>
            <strong>Respuestas instantáneas</strong>
            <div>Notificaciones en tiempo real y seguimiento GPS</div>
          </div>
        </div>
        <div class="feature">
          <i class="fas fa-users"></i>
          <div>
            <strong>Equipo centralizado</strong>
            <div>Control de conductores, paramédicos y servicios</div>
          </div>
        </div>
        <div class="feature">
          <i class="fas fa-chart-line"></i>
          <div>
            <strong>Estadísticas</strong>
            <div>Reportes y métricas en un clic</div>
          </div>
        </div>
      </div>

      <div class="small-links">
        <a href="#" id="help">Ayuda</a>
        <a href="#" id="terms">Términos</a>
        <a href="#" id="privacy">Privacidad</a>
      </div>
    </div>

  </div>
</div>

<div id="modalRecover" class="modal-backdrop" style="display:none">
  <div class="modal" role="dialog" aria-modal="true" aria-labelledby="recoverTitle">
    <h3 id="recoverTitle"><i class="fas fa-envelope-open-text"></i> Recuperar contraseña</h3>
    <p style="color:#64748b;margin-bottom:12px">Escribe tu correo y te enviaremos instrucciones.</p>

    <div class="grid">
      <input id="recoverEmail" type="email" placeholder="correo@ejemplo.com">
      <div style="display:flex;gap:10px;justify-content:flex-end;margin-top:8px">
        <button class="btn ghost" id="closeRecover">Cerrar</button>
        <button class="btn" id="sendRecover">Enviar</button>
      </div>
    </div>
  </div>
</div>

<div id="toast" class="toast" style="display:none"></div>

<script>
const toast = document.getElementById('toast');
function showToast(msg, type='success') {
  toast.textContent = msg;
  toast.className = 'toast ' + (type==='error' ? 'error':'success');
  toast.style.display = 'flex';
  clearTimeout(window._toastTimer);
  window._toastTimer = setTimeout(()=> toast.style.display='none', 4500);
}

let selectedRole = 'usuario';
document.querySelectorAll('.role-pill').forEach(p => {
  p.addEventListener('click', () => {
    document.querySelectorAll('.role-pill').forEach(x=>x.classList.remove('active'));
    p.classList.add('active');
    selectedRole = p.dataset.role;
  });
});

document.getElementById('loginForm').addEventListener('submit', async e=>{
  e.preventDefault();
  const email = document.getElementById('email').value.trim();
  const password = document.getElementById('password').value;
  if(!email || !password) return showToast('Completa email y contraseña', 'error');

  try {
    const res = await fetch('api/auth/login.php', {
      method:'POST',
      headers:{'Content-Type':'application/json'},
      body: JSON.stringify({ email, password, user_type: selectedRole })
    });
    const data = await res.json();
    if(!data.success) return showToast(data.message || 'Credenciales inválidas', 'error');
    showToast('Bienvenido — redirigiendo...');
    setTimeout(()=> {
      const route = { usuario:'usuario/dashboard.php', conductor:'conductor/dashboard.php', paramedico:'paramedico/dashboard.php', admin:'admin/dashboard.php' }[selectedRole];
      window.location.href = route || 'dashboard.php';
    }, 900);
  } catch(err) {
    console.error(err); showToast('Error de conexión', 'error');
  }
});

const modalRecover = document.getElementById('modalRecover');
document.getElementById('openRecover').addEventListener('click', e=>{ e.preventDefault(); modalRecover.style.display='flex'; document.getElementById('recoverEmail').focus(); });
document.getElementById('closeRecover').addEventListener('click', ()=> modalRecover.style.display='none');
document.getElementById('sendRecover').addEventListener('click', async ()=>{
  const email = document.getElementById('recoverEmail').value.trim();
  if(!email) return showToast('Escribe tu correo', 'error');
  try {
    const res = await fetch('api/auth/recover.php', {
      method:'POST',
      headers:{'Content-Type':'application/json'},
      body: JSON.stringify({ email })
    });
    const data = await res.json();
    if(!data.success) return showToast(data.message || 'No se pudo enviar', 'error');
    showToast('Revisa tu correo (si existe)');
    modalRecover.style.display='none';
  } catch(err) {
    console.error(err); showToast('Error al enviar correo', 'error');
  }
});

document.querySelectorAll('.modal-backdrop').forEach(m=>{
  m.addEventListener('click', (ev)=> { if(ev.target===m) m.style.display='none'; });
});

window.addEventListener('keydown', e=> {
  if(e.key==='Escape'){
    document.querySelectorAll('.modal-backdrop').forEach(m=>m.style.display='none');
  }
});

document.addEventListener('DOMContentLoaded', () => {
  const card = document.querySelector('.card');
  if(card) {
    card.style.opacity = '0';
    setTimeout(() => {
      card.style.transition = 'opacity 0.6s ease';
      card.style.opacity = '1';
    }, 100);
  }
});
</script>

</body>
</html>