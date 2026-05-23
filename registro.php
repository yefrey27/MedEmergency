<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="utf-8" />
<meta name="viewport" content="width=device-width,initial-scale=1" />
<title>Registro — MedEmergency</title>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
<style>
  :root{
    --bg1:#0f172a; --bg2:#0ea5a4; --card:#ffffff; --muted:#6b7280;
    --accent:linear-gradient(135deg,#06b6d4,#7c3aed);
    --radius:14px;
  }
  
  html,body{
    height:100%;
    margin:0;
    font-family:"Segoe UI", Inter, system-ui, Arial;
    color:#0b1220;
  }

  body {
    background: #000;
    overflow-x: hidden;
  }

  .bg-video {
    position:fixed; 
    inset:0; 
    z-index:-2; 
    overflow:hidden;
  }

  .bg-video video{ 
    width:100%; 
    height:100%; 
    object-fit:cover; 
    filter:brightness(.65) saturate(1.1) contrast(1.05); 
    transform: scale(1.05); 
    animation: videoZoom 20s ease-in-out infinite alternate;
  }

  @keyframes videoZoom {
    0% { transform: scale(1.05); filter:brightness(.65) saturate(1.1) hue-rotate(0deg); }
    100% { transform: scale(1.1); filter:brightness(.7) saturate(1.15) hue-rotate(5deg); }
  }

  .bg-overlay {
    position:fixed; 
    inset:0; 
    z-index:-1;
    background: 
      radial-gradient(circle at 15% 25%, rgba(6, 182, 212, 0.08), transparent 45%),
      radial-gradient(circle at 85% 75%, rgba(124, 58, 237, 0.08), transparent 45%),
      linear-gradient(180deg, rgba(10,25,47,0.35), rgba(15,35,60,0.45));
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
      radial-gradient(2px 2px at 20% 30%, rgba(255,255,255,.12), transparent),
      radial-gradient(2px 2px at 60% 70%, rgba(255,255,255,.08), transparent),
      radial-gradient(1px 1px at 50% 50%, rgba(6,182,212,.15), transparent);
    background-size: 200px 200px, 150px 150px, 250px 250px;
    animation: particlesFloat 30s linear infinite;
  }

  @keyframes particlesFloat {
    0% { background-position: 0 0, 0 0, 0 0; }
    100% { background-position: 200px 200px, -150px 150px, 250px -250px; }
  }

  .wrap{
    min-height:100vh;
    display:flex;
    align-items:center;
    justify-content:center;
    padding:28px;
  }

  .card{
    width:100%;
    max-width:1040px;
    background: rgba(255,255,255,0.08);
    backdrop-filter: blur(24px) saturate(180%);
    border-radius:32px;
    box-shadow: 
      0 30px 90px rgba(2,6,23,0.6),
      0 0 1px 1px rgba(255,255,255,0.1) inset,
      0 0 80px rgba(6,182,212,0.1);
    overflow:hidden;
    display:grid;
    grid-template-columns:380px 1fr;
    border: 1px solid rgba(255,255,255,0.15);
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
      rgba(6,182,212,0.4), 
      rgba(124,58,237,0.4), 
      rgba(6,182,212,0.4)
    );
    border-radius: 32px;
    z-index: -1;
    opacity: 0;
    animation: borderGlow 4s ease-in-out infinite;
  }

  @keyframes borderGlow {
    0%, 100% { opacity: 0; }
    50% { opacity: 0.5; }
  }

  .side{
    background:linear-gradient(180deg,rgba(6,182,212,0.95),rgba(124,58,237,0.95));
    color:#fff;
    padding:36px 32px;
    display:flex;
    flex-direction:column;
    gap:20px;
    position: relative;
    overflow: hidden;
  }

  .side::before {
    content: '';
    position: absolute;
    top: -100px;
    left: -100px;
    width: 300px;
    height: 300px;
    background: radial-gradient(circle, rgba(255,255,255,0.15), transparent 70%);
    animation: floatBlob 10s ease-in-out infinite;
  }

  @keyframes floatBlob {
    0%, 100% { transform: translate(0, 0) scale(1); }
    50% { transform: translate(30px, 30px) scale(1.1); }
  }

  .brand{
    display:flex;
    gap:14px;
    align-items:center;
    animation: slideInLeft 0.8s cubic-bezier(0.34, 1.56, 0.64, 1) 0.2s backwards;
    position: relative;
    z-index: 1;
  }

  @keyframes slideInLeft {
    0% { opacity: 0; transform: translateX(-30px); }
    100% { opacity: 1; transform: translateX(0); }
  }

  .brand .logo{
    font-size:38px;
    animation: iconFloat 3s ease-in-out infinite;
    filter: drop-shadow(0 4px 12px rgba(0,0,0,0.3));
  }

  @keyframes iconFloat {
    0%, 100% { transform: translateY(0) rotate(0deg); }
    50% { transform: translateY(-6px) rotate(-3deg); }
  }

  .brand h1{
    font-size:24px;
    margin:0;
    letter-spacing:0.3px;
    font-weight: 800;
  }

  .lead{
    opacity:.95;
    font-size:14px;
    line-height:1.5;
    animation: fadeIn 0.8s ease 0.3s backwards;
    position: relative;
    z-index: 1;
  }

  @keyframes fadeIn {
    from { opacity: 0; transform: translateY(10px); }
    to { opacity: 1; transform: translateY(0); }
  }

  .roles{
    display:flex;
    gap:10px;
    margin-top:8px;
    animation: fadeIn 0.8s ease 0.4s backwards;
    position: relative;
    z-index: 1;
  }

  .role-btn{
    flex:1;
    padding:12px 8px;
    border-radius:14px;
    background:rgba(255,255,255,0.15);
    border:2px solid rgba(255,255,255,0.1);
    cursor:pointer;
    text-align:center;
    font-weight:600;
    font-size:12px;
    transition:all .35s cubic-bezier(0.34, 1.56, 0.64, 1);
    position: relative;
    overflow: hidden;
  }

  .role-btn::before {
    content: '';
    position: absolute;
    inset: 0;
    background: rgba(255,255,255,0.2);
    opacity: 0;
    transition: opacity 0.35s ease;
  }

  .role-btn:hover {
    transform: translateY(-3px);
    box-shadow: 0 8px 24px rgba(0,0,0,0.2);
  }

  .role-btn.active{
    background:rgba(255,255,255,0.25);
    box-shadow:inset 0 -4px 0 rgba(0,0,0,0.1), 0 8px 24px rgba(0,0,0,0.25);
    transform: scale(1.05);
    border-color: rgba(255,255,255,0.3);
  }

  .role-btn.active::before {
    opacity: 1;
  }

  .role-btn i {
    font-size: 20px;
    display: block;
    margin-bottom: 4px;
    transition: transform 0.35s cubic-bezier(0.34, 1.56, 0.64, 1);
  }

  .role-btn:hover i,
  .role-btn.active i {
    transform: scale(1.15) rotate(5deg);
  }

  .side .info{
    margin-top:auto;
    font-size:13px;
    opacity:.95;
    animation: fadeIn 0.8s ease 0.5s backwards;
    position: relative;
    z-index: 1;
  }

  .side .info ul {
    margin:10px 0 0 18px;
    font-size:13px;
    line-height:1.6;
  }

  .main{
    padding:36px 40px;
    background: linear-gradient(180deg, rgba(248,250,252,0.95), rgba(241,245,249,0.95));
  }

  .progress-wrap{
    display:flex;
    align-items:center;
    gap:14px;
    margin-bottom:24px;
    animation: fadeIn 0.6s ease 0.3s backwards;
  }

  .step-label{
    min-width:120px;
    text-align:right;
    color:#64748b;
    font-size:13px;
    font-weight: 600;
  }

  .progress{
    flex:1;
    height:12px;
    background:rgba(148,163,184,0.2);
    border-radius:999px;
    overflow:hidden;
    box-shadow: inset 0 2px 4px rgba(0,0,0,0.1);
  }

  .progress > i{
    display:block;
    height:100%;
    width:0;
    background:linear-gradient(90deg,#06b6d4,#7c3aed);
    transition:width .6s cubic-bezier(0.34, 1.56, 0.64, 1);
    box-shadow: 0 0 12px rgba(6,182,212,0.5);
  }

  h2{
    margin:0 0 8px 0;
    font-size:24px;
    font-weight: 800;
    color:#0b1b2b;
    animation: fadeIn 0.6s ease 0.4s backwards;
  }

  p.subtitle{
    margin:0 0 20px;
    color:#64748b;
    font-size:14px;
    animation: fadeIn 0.6s ease 0.5s backwards;
  }

  form{
    display:grid;
    gap:14px;
    animation: fadeIn 0.6s ease 0.6s backwards;
  }

  .row{
    display:grid;
    grid-template-columns:1fr 1fr;
    gap:14px;
  }

  .field{
    display:flex;
    flex-direction:column;
    gap:7px;
  }

  label{
    font-size:13px;
    color:#475569;
    font-weight:600;
    transition: color 0.3s ease;
  }

  .field:focus-within label {
    color:#06b6d4;
  }

  input,select,textarea{
    padding:12px 14px;
    border-radius:12px;
    border:2px solid rgba(148,163,184,0.2);
    font-size:14px;
    background:#fff;
    outline:none;
    font-family: inherit;
    transition: all 0.35s cubic-bezier(0.34, 1.56, 0.64, 1);
  }

  input:focus,select:focus,textarea:focus{
    box-shadow: 0 0 0 4px rgba(6,182,212,0.1), 0 8px 24px rgba(6,182,212,0.15);
    border-color:#06b6d4;
    transform: translateY(-2px);
  }

  select {
    cursor: pointer;
  }

  textarea {
    resize: vertical;
    min-height: 80px;
  }

  .actions{
    display:flex;
    justify-content:space-between;
    gap:12px;
    margin-top:20px;
  }

  .btn{
    padding:13px 20px;
    border-radius:14px;
    border:0;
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

  .btn.ghost{
    background:transparent;
    border:2px solid rgba(71,85,105,0.2);
    color:#475569;
  }

  .btn.ghost:hover {
    background: rgba(71,85,105,0.05);
    border-color: rgba(71,85,105,0.3);
  }

  .btn.primary{
    background:linear-gradient(135deg,#06b6d4,#7c3aed);
    color:#fff;
    box-shadow:0 10px 30px rgba(6,182,212,0.3);
  }

  .btn.primary:hover {
    box-shadow:0 14px 40px rgba(6,182,212,0.4);
    transform: translateY(-2px);
  }

  .small{
    font-size:13px;
    color:#64748b;
  }

  .hidden{
    display:none;
  }

  .error{
    color:#ef4444;
    font-size:12px;
    font-weight: 600;
    margin-top: 4px;
    animation: shake 0.4s ease;
  }

  @keyframes shake {
    0%, 100% { transform: translateX(0); }
    25% { transform: translateX(-5px); }
    75% { transform: translateX(5px); }
  }

  .summary{
    background: linear-gradient(135deg, rgba(6,182,212,0.08), rgba(124,58,237,0.08));
    border:2px solid rgba(6,182,212,0.25);
    padding:16px;
    border-radius:16px;
    font-size:14px;
    box-shadow: 0 4px 16px rgba(6,182,212,0.1);
  }

  .summary strong {
    color:#0b1b2b;
    font-size: 15px;
  }

  .toast {
    position: fixed;
    top: 24px;
    right: 24px;
    background: rgba(255,255,255,0.98);
    backdrop-filter: blur(20px);
    padding: 14px 20px;
    border-radius: 16px;
    box-shadow: 0 12px 40px rgba(0,0,0,0.25);
    z-index: 1000;
    display: none;
    align-items: center;
    gap: 12px;
    animation: toastEntry 0.4s cubic-bezier(0.34, 1.56, 0.64, 1);
  }

  @keyframes toastEntry {
    0% { opacity: 0; transform: translateX(100px); }
    100% { opacity: 1; transform: translateX(0); }
  }

  .toast.success { border-left: 4px solid #22c55e; }
  .toast.error { border-left: 4px solid #ef4444; }

  .back-login {
    text-align: center;
    margin-top: 20px;
    font-size: 14px;
    color: #64748b;
  }

  .back-login a {
    color: #06b6d4;
    text-decoration: none;
    font-weight: 600;
    transition: color 0.3s ease;
  }

  .back-login a:hover {
    color: #7c3aed;
  }

  @media (max-width:920px){
    .card{
      grid-template-columns:1fr;
      max-width:720px;
    }
    .side{
      display:none;
    }
    .step-label{
      text-align:left;
    }
  }

  @media (max-width:580px){
    .row{
      grid-template-columns:1fr;
    }
    .main {
      padding: 24px;
    }
    .wrap {
      padding: 16px;
    }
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
  <div class="card" role="application" aria-label="Wizard registro MedEmergency">
    
    <div class="side" aria-hidden="true">
      <div class="brand">
        <div class="logo"><i class="fas fa-ambulance"></i></div>
        <div>
          <h1>MedEmergency</h1>
          <div class="lead">Registro rápido — estilo app. Completa los pasos según tu rol.</div>
        </div>
      </div>

      <div>
        <div style="font-weight:700;margin-bottom:10px">Selecciona rol</div>
        <div class="roles">
          <div class="role-btn active" data-role="usuario">
            <i class="fas fa-user"></i>
            <div>Usuario</div>
          </div>
          <div class="role-btn" data-role="conductor">
            <i class="fas fa-steering-wheel"></i>
            <div>Conductor</div>
          </div>
          <div class="role-btn" data-role="paramedico">
            <i class="fas fa-user-md"></i>
            <div>Paramédico</div>
          </div>
        </div>
      </div>

      <div class="info">
        <div style="font-size:14px;font-weight:700;margin-bottom:8px">Consejos</div>
        <ul>
          <li>Mantén la información veraz.</li>
          <li>Contraseñas de al menos 8 caracteres.</li>
          <li>Conductor/Paramédico revisarán su aprobación.</li>
        </ul>
      </div>
    </div>

    <div class="main">
      <div class="progress-wrap" aria-hidden="false">
        <div class="step-label">Paso <strong id="currentStepLabel">1</strong> / <strong id="totalStepsLabel">4</strong></div>
        <div class="progress" aria-hidden="false" title="Progreso">
          <i id="progBar"></i>
        </div>
      </div>

      <h2 id="title">Datos Personales</h2>
      <p class="subtitle" id="subtitle">Completa tus datos personales.</p>

      <div id="toast" class="toast"></div>

      <form id="wizardForm" novalidate>
        
        <!-- Informacion Personal  -->
        <fieldset data-step="1" class="step">
          <div class="row">
            <div class="field">
              <label for="nombre_completo">Nombre completo *</label>
              <input id="nombre_completo" name="nombre_completo" type="text" required placeholder="Tu nombre completo" />
              <div class="error" data-for="nombre_completo"></div>
            </div>
            <div class="field">
              <label for="fecha_nacimiento">Fecha de nacimiento</label>
              <input id="fecha_nacimiento" name="fecha_nacimiento" type="date" />
            </div>
          </div>

          <div class="row">
            <div class="field">
              <label for="telefono">Teléfono *</label>
              <input id="telefono" name="telefono" type="tel" required placeholder="+57 300 123 4567" />
              <div class="error" data-for="telefono"></div>
            </div>
            <div class="field">
              <label for="email">Email *</label>
              <input id="email" name="email" type="email" required placeholder="correo@ejemplo.com" />
              <div class="error" data-for="email"></div>
            </div>
          </div>
        </fieldset>

        <fieldset data-step="2" class="step hidden">
          <!-- USUARIO: Informacion Medica  -->
          <div id="usuario_step2" class="role-step">
            <div class="field">
              <label for="tipo_sangre">Tipo de sangre</label>
              <select id="tipo_sangre" name="tipo_sangre">
                <option value="">Selecciona...</option>
                <option>O+</option><option>O-</option><option>A+</option><option>A-</option>
                <option>B+</option><option>B-</option><option>AB+</option><option>AB-</option>
              </select>
            </div>
            <div class="field">
              <label for="alergias">Alergias</label>
              <textarea id="alergias" name="alergias" placeholder="Describe tus alergias (opcional)"></textarea>
            </div>
            <div class="field">
              <label for="enfermedades_cronicas">Enfermedades crónicas</label>
              <textarea id="enfermedades_cronicas" name="enfermedades_cronicas" placeholder="Diabetes, hipertensión, etc."></textarea>
            </div>
            <div class="field">
              <label for="medicamentos_actuales">Medicamentos actuales</label>
              <textarea id="medicamentos_actuales" name="medicamentos_actuales" placeholder="Medicamentos que tomas regularmente"></textarea>
            </div>
          </div>

          <!-- CONDUCTOR: Licencia -->
          <div id="conductor_step2" class="role-step hidden">
            <div class="row">
              <div class="field">
                <label for="cedula_conductor">Cédula *</label>
                <input id="cedula_conductor" name="cedula" type="text" placeholder="1234567890" />
                <div class="error" data-for="cedula"></div>
              </div>
              <div class="field">
                <label for="fecha_nacimiento_c">Fecha nacimiento *</label>
                <input id="fecha_nacimiento_c" name="fecha_nacimiento_c" type="date" />
              </div>
            </div>
            <div class="row">
              <div class="field">
                <label for="numero_licencia">Número de licencia *</label>
                <input id="numero_licencia" name="numero_licencia" type="text" placeholder="ABC123456" />
                <div class="error" data-for="numero_licencia"></div>
              </div>
              <div class="field">
                <label for="tipo_licencia">Tipo de licencia *</label>
                <select id="tipo_licencia" name="tipo_licencia">
                  <option value="">Selecciona...</option>
                  <option>C1</option><option>C2</option><option>C3</option>
                </select>
              </div>
            </div>
            <div class="field">
              <label for="fecha_vencimiento_licencia">Fecha vencimiento licencia *</label>
              <input id="fecha_vencimiento_licencia" name="fecha_vencimiento_licencia" type="date" />
            </div>
            <div class="row">
              <div class="field">
                <label for="ciudad">Ciudad *</label>
                <input id="ciudad" name="ciudad" type="text" placeholder="Tu ciudad" />
              </div>
              <div class="field">
                <label for="experiencia_anios_c">Años de experiencia</label>
                <input id="experiencia_anios_c" name="experiencia_anios" type="number" min="0" placeholder="5" />
              </div>
            </div>
          </div>

          <!-- PARAMEDICO -->
          <div id="paramedico_step2" class="role-step hidden">
            <div class="row">
              <div class="field">
                <label for="cedula_p">Cédula *</label>
                <input id="cedula_p" name="cedula_p" type="text" placeholder="1234567890" />
                <div class="error" data-for="cedula"></div>
              </div>
              <div class="field">
                <label for="fecha_nacimiento_p">Fecha nacimiento *</label>
                <input id="fecha_nacimiento_p" name="fecha_nacimiento_p" type="date" />
              </div>
            </div>
            <div class="row">
              <div class="field">
                <label for="numero_registro_profesional">Registro profesional *</label>
                <input id="numero_registro_profesional" name="numero_registro_profesional" type="text" placeholder="RP123456" />
                <div class="error" data-for="numero_registro_profesional"></div>
              </div>
              <div class="field">
                <label for="nivel_certificacion">Nivel de certificación *</label>
                <select id="nivel_certificacion" name="nivel_certificacion">
                  <option value="">Selecciona...</option>
                  <option value="basico">Básico</option>
                  <option value="intermedio">Intermedio</option>
                  <option value="avanzado">Avanzado</option>
                  <option value="tec_urgencias">Técnico en Urgencias</option>
                </select>
              </div>
            </div>
            <div class="field">
              <label for="especialidad">Especialidad</label>
              <input id="especialidad" name="especialidad" type="text" placeholder="Tu especialidad" />
            </div>
            <div class="row">
              <div class="field">
                <label for="institucion_formacion">Institución</label>
                <input id="institucion_formacion" name="institucion_formacion" type="text" placeholder="Universidad/Instituto" />
              </div>
              <div class="field">
                <label for="anio_graduacion">Año graduación</label>
                <input id="anio_graduacion" name="anio_graduacion" type="number" min="1950" max="2100" placeholder="2020" />
              </div>
            </div>
            <div class="field">
              <label for="experiencia_anios_p">Años de experiencia</label>
              <input id="experiencia_anios_p" name="experiencia_anios_p" type="number" min="0" placeholder="3" />
            </div>
          </div>
        </fieldset>

        <fieldset data-step="3" class="step hidden">
          <!-- USUARIO -->
          <div id="usuario_step3" class="role-step">
            <div class="row">
              <div class="field">
                <label for="contacto_emergencia">Contacto de emergencia (nombre)</label>
                <input id="contacto_emergencia" name="contacto_emergencia" type="text" placeholder="Nombre del contacto" />
              </div>
              <div class="field">
                <label for="telefono_emergencia">Teléfono emergencia</label>
                <input id="telefono_emergencia" name="telefono_emergencia" type="tel" placeholder="+57 300 123 4567" />
              </div>
            </div>
            <div class="row">
              <div class="field">
                <label for="aseguradora">Aseguradora</label>
                <input id="aseguradora" name="aseguradora" type="text" placeholder="Ej: SURA, Sanitas" />
              </div>
              <div class="field">
                <label for="numero_poliza">Número de póliza</label>
                <input id="numero_poliza" name="numero_poliza" type="text" placeholder="123456789" />
              </div>
            </div>
          </div>

          <!-- CONDUCTOR -->
          <div id="conductor_step3" class="role-step hidden">
            <div class="field">
              <label for="direccion">Dirección</label>
              <input id="direccion" name="direccion" type="text" placeholder="Tu dirección completa" />
            </div>
          </div>

          <!-- PARAMEDICO -->
          <div id="paramedico_step3" class="role-step hidden">
            <div class="field">
              <label for="certificaciones_adicionales">Certificaciones adicionales</label>
              <textarea id="certificaciones_adicionales" name="certificaciones_adicionales" placeholder="Lista tus certificaciones adicionales"></textarea>
            </div>
          </div>
        </fieldset>

        <!-- Contraseña -->
        <fieldset data-step="4" class="step hidden">
          <div class="row">
            <div class="field">
              <label for="password">Contraseña *</label>
              <input id="password" name="password" type="password" minlength="8" required placeholder="Mínimo 8 caracteres" />
              <div class="small">Mínimo 8 caracteres</div>
            </div>
            <div class="field">
              <label for="password_confirm">Confirmar contraseña *</label>
              <input id="password_confirm" name="password_confirm" type="password" required placeholder="Repite tu contraseña" />
              <div class="error" data-for="password_confirm"></div>
            </div>
          </div>

          <div style="margin-top:16px" class="summary" id="summaryBox">
            <strong><i class="fas fa-clipboard-check"></i> Resumen</strong>
            <div id="summaryContent" style="margin-top:12px;font-size:14px;color:#334155"></div>
          </div>
        </fieldset>

        <div class="actions">
          <button type="button" class="btn ghost" id="prevBtn"><i class="fas fa-chevron-left"></i> Atrás</button>
          <div style="display:flex;gap:10px">
            <button type="button" class="btn ghost" id="saveDraftBtn"><i class="fas fa-save"></i> Guardar</button>
            <button type="button" class="btn primary" id="nextBtn">Siguiente <i class="fas fa-chevron-right" style="margin-left:6px"></i></button>
          </div>
        </div>
      </form>

      <div class="back-login">
        ¿Ya tienes cuenta? <a href="index.php">Inicia sesión →</a>
      </div>

    </div>
  </div>
</div>

<script>

const roles = ['usuario','conductor','paramedico'];
let role = 'usuario';
let step = 1;
const totalSteps = 4;

const roleBtns = document.querySelectorAll('.role-btn');
const roleStepEls = document.querySelectorAll('.role-step');
const steps = document.querySelectorAll('.step');
const progBar = document.getElementById('progBar');
const title = document.getElementById('title');
const subtitle = document.getElementById('subtitle');
const currentStepLabel = document.getElementById('currentStepLabel');
const totalStepsLabel = document.getElementById('totalStepsLabel');
const toast = document.getElementById('toast');

totalStepsLabel.textContent = totalSteps;
currentStepLabel.textContent = step;

function showToast(msg, type='success') {
  toast.textContent = msg;
  toast.className = 'toast ' + (type === 'error' ? 'error' : 'success');
  toast.style.display = 'flex';
  clearTimeout(window._toastTimer);
  window._toastTimer = setTimeout(() => toast.style.display = 'none', 4000);
}

function updateProgress(){
  const pct = Math.round((step-1)/(totalSteps-1)*100);
  progBar.style.width = pct + '%';
  currentStepLabel.textContent = step;
  
  const titles = {
    1: ['Datos Personales','Completa tus datos personales.'],
    2: ['Información adicional','Rellena la información según tu rol.'],
    3: ['Contacto / Extras','Añade contacto de emergencia o datos extra.'],
    4: ['Cuenta y resumen','Define contraseña y confirma registro.']
  };
  title.textContent = titles[step][0];
  subtitle.textContent = titles[step][1];
  
  steps.forEach(s => s.classList.add('hidden'));
  document.querySelector(`[data-step="${step}"]`).classList.remove('hidden');
  
  document.querySelectorAll('.role-step').forEach(el => el.classList.add('hidden'));
  const id = role + '_step' + (step===2 ? 2 : (step===3 ? 3 : ''));
  if(step===2 || step===3){
    const el = document.getElementById(id);
    if(el) el.classList.remove('hidden');
  }
  
  if(step===4) renderSummary();
  
  document.getElementById('prevBtn').style.display = step===1 ? 'none' : 'inline-flex';
  
  const nextBtn = document.getElementById('nextBtn');
  nextBtn.innerHTML = step === totalSteps ? 
    'Enviar <i class="fas fa-paper-plane" style="margin-left:6px"></i>' : 
    'Siguiente <i class="fas fa-chevron-right" style="margin-left:6px"></i>';
}

roleBtns.forEach(b=>{
  b.addEventListener('click', ()=>{
    roleBtns.forEach(x=>x.classList.remove('active'));
    b.classList.add('active');
    role = b.dataset.role;
    step = 1;
    updateProgress();
  });
});

document.getElementById('nextBtn').addEventListener('click', async ()=>{
  if(!validateStep(step)) return;
  if(step < totalSteps){ 
    step++; 
    updateProgress(); 
    return; 
  }
  await submitForm();
});

document.getElementById('prevBtn').addEventListener('click', ()=>{
  if(step>1){ 
    step--; 
    updateProgress(); 
  }
});

document.getElementById('saveDraftBtn').addEventListener('click', ()=>{
  const data = collectFormData(false);
  window.registroDraft = data;
  showToast('Borrador guardado temporalmente.');
});

function validateStep(s){
  clearErrors();
  const form = document.getElementById('wizardForm');
  let ok = true;
  
  if(s===1){
    const required = ['nombre_completo','telefono','email'];
    required.forEach(name=>{
      const el = form.querySelector(`[name="${name}"]`);
      if(el && !el.value.trim()){
        showError(name,'Campo requerido');
        ok = false;
      }
      if(name==='email' && el && el.value){
        if(!/^\S+@\S+\.\S+$/.test(el.value.trim())){
          showError('email','Email inválido'); 
          ok = false;
        }
      }
    });
  } else if(s===2){
    if(role==='conductor'){
      const must = ['cedula_conductor','numero_licencia','tipo_licencia','fecha_vencimiento_licencia'];
      must.forEach(name=>{
        const realName = name === 'cedula_conductor' ? 'cedula' : name;
        const el = document.getElementById(name);
        if(el && !el.value.trim()){ 
          showError(realName,'Campo requerido'); 
          ok=false; 
        }
      });
    }
    if(role==='paramedico'){
      const must = ['cedula_p','numero_registro_profesional','nivel_certificacion'];
      must.forEach(name=>{
        const realName = name === 'cedula_p' ? 'cedula' : name;
        const el = document.getElementById(name);
        if(el && !el.value.trim()){ 
          showError(realName,'Campo requerido'); 
          ok=false; 
        }
      });
    }
  } else if(s===4){
    const pwd = document.getElementById('password').value || '';
    const pwdc = document.getElementById('password_confirm').value || '';
    if(pwd.length < 8){ 
      showError('password','Mínimo 8 caracteres'); 
      ok=false; 
    }
    if(pwd !== pwdc){ 
      showError('password_confirm','Las contraseñas no coinciden'); 
      ok=false; 
    }
  }
  return ok;
}

function showError(name,msg){
  const node = document.querySelector(`.error[data-for="${name}"]`);
  if(node) node.textContent = msg;
}

function clearErrors(){
  document.querySelectorAll('.error').forEach(n=>n.textContent='');
}

function collectFormData(includePasswords=true){
  const obj = {};
  
  obj.nombre_completo = document.getElementById('nombre_completo')?.value || '';
  obj.telefono = document.getElementById('telefono')?.value || '';
  obj.email = document.getElementById('email')?.value || '';
  obj.fecha_nacimiento = document.getElementById('fecha_nacimiento')?.value || '';
  
  if(role === 'usuario'){
    obj.tipo_sangre = document.getElementById('tipo_sangre')?.value || '';
    obj.alergias = document.getElementById('alergias')?.value || '';
    obj.enfermedades_cronicas = document.getElementById('enfermedades_cronicas')?.value || '';
    obj.medicamentos_actuales = document.getElementById('medicamentos_actuales')?.value || '';
    obj.contacto_emergencia = document.getElementById('contacto_emergencia')?.value || '';
    obj.telefono_emergencia = document.getElementById('telefono_emergencia')?.value || '';
    obj.aseguradora = document.getElementById('aseguradora')?.value || '';
    obj.numero_poliza = document.getElementById('numero_poliza')?.value || '';
  } else if(role === 'conductor'){
    obj.cedula = document.getElementById('cedula_conductor')?.value || '';
    obj.fecha_nacimiento = document.getElementById('fecha_nacimiento_c')?.value || '';
    obj.numero_licencia = document.getElementById('numero_licencia')?.value || '';
    obj.tipo_licencia = document.getElementById('tipo_licencia')?.value || '';
    obj.fecha_vencimiento_licencia = document.getElementById('fecha_vencimiento_licencia')?.value || '';
    obj.ciudad = document.getElementById('ciudad')?.value || '';
    obj.experiencia_anios = document.getElementById('experiencia_anios_c')?.value || '';
    obj.direccion = document.getElementById('direccion')?.value || '';
  } else if(role === 'paramedico'){
    obj.cedula = document.getElementById('cedula_p')?.value || '';
    obj.fecha_nacimiento = document.getElementById('fecha_nacimiento_p')?.value || '';
    obj.numero_registro_profesional = document.getElementById('numero_registro_profesional')?.value || '';
    obj.nivel_certificacion = document.getElementById('nivel_certificacion')?.value || '';
    obj.especialidad = document.getElementById('especialidad')?.value || '';
    obj.institucion_formacion = document.getElementById('institucion_formacion')?.value || '';
    obj.anio_graduacion = document.getElementById('anio_graduacion')?.value || '';
    obj.experiencia_anios = document.getElementById('experiencia_anios_p')?.value || '';
    obj.certificaciones_adicionales = document.getElementById('certificaciones_adicionales')?.value || '';
  }
  
  if(includePasswords){
    obj.password = document.getElementById('password')?.value || '';
    obj.password_confirm = document.getElementById('password_confirm')?.value || '';
  }
  
  obj.role = role;
  return obj;
}

function renderSummary(){
  const s = collectFormData(true);
  const lines = [];
  lines.push(`<strong>Rol:</strong> ${s.role}`);
  lines.push(`<strong>Nombre:</strong> ${s.nombre_completo || '-'}`);
  lines.push(`<strong>Email:</strong> ${s.email || '-'}`);
  
  if(role==='usuario'){
    lines.push(`<strong>Tel:</strong> ${s.telefono || '-'}`);
    lines.push(`<strong>Tipo sangre:</strong> ${s.tipo_sangre || '-'}`);
    lines.push(`<strong>Contacto emergencia:</strong> ${s.contacto_emergencia || '-'}`);
  } else if(role==='conductor'){
    lines.push(`<strong>Cédula:</strong> ${s.cedula||'-'}`);
    lines.push(`<strong>Licencia:</strong> ${s.numero_licencia||'-'} (${s.tipo_licencia||'-'})`);
    lines.push(`<strong>Ciudad:</strong> ${s.ciudad||'-'}`);
  } else if(role==='paramedico'){
    lines.push(`<strong>Registro:</strong> ${s.numero_registro_profesional||'-'}`);
    lines.push(`<strong>Nivel:</strong> ${s.nivel_certificacion||'-'}`);
    lines.push(`<strong>Especialidad:</strong> ${s.especialidad||'-'}`);
  }
  document.getElementById('summaryContent').innerHTML = lines.join('<br>');
}

async function submitForm(){
  try{
    const nextBtn = document.getElementById('nextBtn');
    nextBtn.disabled = true;
    nextBtn.innerHTML = 'Enviando... <i class="fas fa-spinner fa-spin" style="margin-left:6px"></i>';
    
    const payload = collectFormData(true);
    
    delete payload.password_confirm;
    delete payload.role;

    const endpointMap = {
      'usuario': 'api/auth/register_usuario.php',
      'conductor': 'api/auth/register_conductor.php',
      'paramedico': 'api/auth/register_paramedico.php'
    };
    const url = endpointMap[role];

    console.log('Enviando a:', url);
    console.log('Datos:', payload);

    const resp = await fetch(url, {
      method: 'POST',
      headers: {'Content-Type':'application/json'},
      body: JSON.stringify(payload)
    });
    
    const contentType = resp.headers.get('content-type');
    if(!contentType || !contentType.includes('application/json')){
      const text = await resp.text();
      console.error('Respuesta no-JSON del servidor:', text);
      throw new Error('El servidor devolvió un error. Revisa la consola del navegador y los logs del servidor PHP.');
    }
    
    const data = await resp.json();
    
    if(!data.success){
      showToast(data.message || 'No se pudo registrar', 'error');
      nextBtn.disabled = false;
      nextBtn.innerHTML = 'Enviar <i class="fas fa-paper-plane" style="margin-left:6px"></i>';
      return;
    }

    showToast('¡Registro exitoso! Redirigiendo...');
    
    setTimeout(() => {
      if(role === 'usuario') {
        window.location.href = 'usuario/dashboard.php';
      } else {
        window.location.href = 'index.php';
      }
    }, 1500);
    
  } catch(err){
    console.error('Error completo:', err);
    showToast('Error al enviar: ' + (err.message || err), 'error');
    const nextBtn = document.getElementById('nextBtn');
    nextBtn.disabled = false;
    nextBtn.innerHTML = step < totalSteps ? 
      'Siguiente <i class="fas fa-chevron-right" style="margin-left:6px"></i>' : 
      'Enviar <i class="fas fa-paper-plane" style="margin-left:6px"></i>';
  }
}

document.addEventListener('DOMContentLoaded', ()=>{
  updateProgress();
  document.getElementById('prevBtn').style.display = 'none';
  
  document.getElementById('wizardForm').addEventListener('keydown', (e)=>{
    if(e.key==='Enter' && e.target.tagName !== 'TEXTAREA'){
      e.preventDefault();
      document.getElementById('nextBtn').click();
    }
  });
  
  if(window.registroDraft){
    const draft = window.registroDraft;
    Object.keys(draft).forEach(key => {
      const input = document.querySelector(`[name="${key}"]`);
      if(input) input.value = draft[key];
    });
    if(draft.role){
      role = draft.role;
      roleBtns.forEach(btn => {
        btn.classList.toggle('active', btn.dataset.role === role);
      });
    }
    showToast('Borrador cargado', 'success');
  }
});
</script>

</body>
</html>