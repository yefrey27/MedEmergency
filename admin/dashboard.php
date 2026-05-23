<?php
require_once '../config/config.php';
require_once '../classes/Auth.php';
Auth::checkAccess(array('admin'));
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>MedEmergency - Panel de Administración</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        :root {
            --primary: #667eea;
            --primary-dark: #5568d3;
            --success: #27ae60;
            --warning: #f39c12;
            --danger: #e74c3c;
            --info: #3498db;
            --dark: #2c3e50;
            --light: #ecf0f1;
            --sidebar-bg: linear-gradient(180deg, #1e3c72 0%, #2a5298 100%);
        }

        body {
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, 'Helvetica Neue', Arial, sans-serif;
            background: #f5f7fa;
            color: var(--dark);
        }

        .sidebar {
            width: 280px;
            background: var(--sidebar-bg);
            min-height: 100vh;
            color: white;
            position: fixed;
            left: 0;
            top: 0;
            overflow-y: auto;
            box-shadow: 4px 0 20px rgba(0,0,0,0.1);
            z-index: 1000;
        }

        .sidebar-header {
            padding: 30px 20px;
            text-align: center;
            border-bottom: 1px solid rgba(255,255,255,0.1);
        }

        .sidebar-header h2 {
            font-size: 24px;
            margin-bottom: 5px;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
        }

        .sidebar-header .subtitle {
            font-size: 12px;
            opacity: 0.7;
            text-transform: uppercase;
            letter-spacing: 1px;
        }

        .sidebar-menu {
            list-style: none;
            padding: 20px 15px;
        }

        .sidebar-menu li {
            margin-bottom: 5px;
        }

        .sidebar-menu .menu-item {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 14px 18px;
            color: rgba(255,255,255,0.8);
            border-radius: 12px;
            transition: all 0.3s;
            font-weight: 500;
            cursor: pointer;
        }

        .sidebar-menu .menu-item:hover {
            background: rgba(255,255,255,0.1);
            color: white;
            transform: translateX(5px);
        }

        .sidebar-menu .menu-item.active {
            background: rgba(255,255,255,0.15);
            color: white;
            box-shadow: 0 4px 12px rgba(0,0,0,0.1);
        }

        .sidebar-menu .menu-item i {
            font-size: 18px;
            width: 24px;
            text-align: center;
        }

        .main-content {
            margin-left: 280px;
            padding: 30px;
            min-height: 100vh;
        }

        .header {
            background: white;
            padding: 25px 35px;
            border-radius: 20px;
            box-shadow: 0 4px 20px rgba(0,0,0,0.08);
            margin-bottom: 30px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .header h1 {
            font-size: 28px;
            color: var(--dark);
            font-weight: 700;
        }

        .header-actions {
            display: flex;
            align-items: center;
            gap: 20px;
        }

        .user-info {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 8px 16px;
            background: var(--light);
            border-radius: 12px;
        }

        .user-avatar {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            background: var(--primary);
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-weight: 600;
        }

        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
            gap: 25px;
            margin-bottom: 30px;
        }

        .stat-card {
            background: white;
            padding: 30px;
            border-radius: 20px;
            box-shadow: 0 4px 20px rgba(0,0,0,0.08);
            position: relative;
            overflow: hidden;
            transition: transform 0.3s, box-shadow 0.3s;
        }

        .stat-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 8px 30px rgba(0,0,0,0.12);
        }

        .stat-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 5px;
        }

        .stat-card.blue::before { background: var(--info); }
        .stat-card.green::before { background: var(--success); }
        .stat-card.orange::before { background: var(--warning); }
        .stat-card.red::before { background: var(--danger); }
        .stat-card.purple::before { background: var(--primary); }

        .stat-header {
            display: flex;
            justify-content: space-between;
            align-items: start;
            margin-bottom: 15px;
        }

        .stat-card h3 {
            color: #7f8c8d;
            font-size: 14px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            font-weight: 600;
        }

        .stat-icon {
            width: 50px;
            height: 50px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 24px;
        }

        .stat-card.blue .stat-icon { background: rgba(52,152,219,0.1); color: var(--info); }
        .stat-card.green .stat-icon { background: rgba(39,174,96,0.1); color: var(--success); }
        .stat-card.orange .stat-icon { background: rgba(243,156,18,0.1); color: var(--warning); }
        .stat-card.red .stat-icon { background: rgba(231,76,60,0.1); color: var(--danger); }
        .stat-card.purple .stat-icon { background: rgba(102,126,234,0.1); color: var(--primary); }

        .stat-value {
            font-size: 36px;
            font-weight: 700;
            color: var(--dark);
            margin: 10px 0;
        }

        .stat-change {
            font-size: 14px;
            display: flex;
            align-items: center;
            gap: 5px;
        }

        .stat-change.positive {
            color: var(--success);
        }

        .stat-change.negative {
            color: var(--danger);
        }

        .card {
            background: white;
            border-radius: 20px;
            padding: 30px;
            box-shadow: 0 4px 20px rgba(0,0,0,0.08);
            margin-bottom: 25px;
        }

        .card-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 25px;
            padding-bottom: 20px;
            border-bottom: 2px solid var(--light);
        }

        .card-header h3 {
            color: var(--dark);
            font-size: 20px;
            font-weight: 700;
        }

        .btn {
            padding: 12px 24px;
            border: none;
            border-radius: 12px;
            cursor: pointer;
            font-weight: 600;
            font-size: 14px;
            transition: all 0.3s;
            display: inline-flex;
            align-items: center;
            gap: 8px;
        }

        .btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(0,0,0,0.15);
        }

        .btn-primary {
            background: var(--primary);
            color: white;
        }

        .btn-success {
            background: var(--success);
            color: white;
        }

        .btn-warning {
            background: var(--warning);
            color: white;
        }

        .btn-danger {
            background: var(--danger);
            color: white;
        }

        .btn-info {
            background: var(--info);
            color: white;
        }

        .btn-sm {
            padding: 8px 16px;
            font-size: 13px;
        }

        .table-container {
            overflow-x: auto;
        }

        table {
            width: 100%;
            border-collapse: collapse;
        }

        table thead {
            background: var(--light);
        }

        table th {
            padding: 16px;
            text-align: left;
            font-weight: 600;
            color: var(--dark);
            font-size: 13px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        table td {
            padding: 16px;
            border-bottom: 1px solid var(--light);
            font-size: 14px;
        }

        table tbody tr {
            transition: background 0.3s;
        }

        table tbody tr:hover {
            background: #f8f9fa;
        }

        .badge {
            padding: 6px 14px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
            display: inline-block;
        }

        .badge-success {
            background: rgba(39,174,96,0.15);
            color: var(--success);
        }

        .badge-danger {
            background: rgba(231,76,60,0.15);
            color: var(--danger);
        }

        .badge-warning {
            background: rgba(243,156,18,0.15);
            color: var(--warning);
        }

        .badge-info {
            background: rgba(52,152,219,0.15);
            color: var(--info);
        }

        .modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0,0,0,0.5);
            z-index: 9999;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }

        .modal.active {
            display: flex;
        }

        .modal-content {
            background: white;
            border-radius: 20px;
            padding: 35px;
            max-width: 600px;
            width: 100%;
            max-height: 90vh;
            overflow-y: auto;
            animation: modalSlideIn 0.3s ease;
        }

        @keyframes modalSlideIn {
            from {
                opacity: 0;
                transform: translateY(-50px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .modal-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 25px;
        }

        .modal-header h2 {
            font-size: 24px;
            color: var(--dark);
        }

        .modal-close {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            background: var(--light);
            border: none;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            transition: all 0.3s;
        }

        .modal-close:hover {
            background: #ddd;
        }

        .form-group {
            margin-bottom: 20px;
        }

        .form-group label {
            display: block;
            margin-bottom: 8px;
            font-weight: 600;
            color: var(--dark);
            font-size: 14px;
        }

        .form-control {
            width: 100%;
            padding: 12px 16px;
            border: 2px solid var(--light);
            border-radius: 12px;
            font-size: 14px;
            transition: all 0.3s;
        }

        .form-control:focus {
            outline: none;
            border-color: var(--primary);
            box-shadow: 0 0 0 3px rgba(102,126,234,0.1);
        }

        select.form-control {
            cursor: pointer;
        }

        .filters {
            background: white;
            padding: 20px;
            border-radius: 15px;
            margin-bottom: 25px;
            display: flex;
            gap: 15px;
            flex-wrap: wrap;
            align-items: center;
            box-shadow: 0 4px 20px rgba(0,0,0,0.08);
        }

        .chart-container {
            position: relative;
            height: 350px;
            margin-top: 20px;
        }

        .charts-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(400px, 1fr));
            gap: 25px;
            margin-bottom: 25px;
        }

        .section {
            display: none;
        }

        .section.active {
            display: block;
            animation: fadeIn 0.3s ease;
        }

        @keyframes fadeIn {
            from {
                opacity: 0;
                transform: translateY(20px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .loading {
            text-align: center;
            padding: 40px;
            color: #95a5a6;
        }

        .spinner {
            border: 4px solid var(--light);
            border-top: 4px solid var(--primary);
            border-radius: 50%;
            width: 40px;
            height: 40px;
            animation: spin 1s linear infinite;
            margin: 0 auto 20px;
        }

        @keyframes spin {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }

        .toast-container {
            position: fixed;
            top: 20px;
            right: 20px;
            z-index: 10000;
        }

        .toast {
            background: white;
            padding: 20px;
            border-radius: 12px;
            box-shadow: 0 8px 30px rgba(0,0,0,0.15);
            margin-bottom: 10px;
            min-width: 300px;
            animation: slideInRight 0.3s ease;
            display: flex;
            align-items: center;
            gap: 15px;
        }

        @keyframes slideInRight {
            from {
                opacity: 0;
                transform: translateX(400px);
            }
            to {
                opacity: 1;
                transform: translateX(0);
            }
        }

        .toast.success {
            border-left: 4px solid var(--success);
        }

        .toast.error {
            border-left: 4px solid var(--danger);
        }

        .toast.warning {
            border-left: 4px solid var(--warning);
        }

        .toast.info {
            border-left: 4px solid var(--info);
        }

        .empty-state {
            text-align: center;
            padding: 60px 20px;
            color: #95a5a6;
        }

        .empty-state i {
            font-size: 64px;
            margin-bottom: 20px;
            opacity: 0.3;
        }

        .top-list {
            list-style: none;
            padding: 0;
        }

        .top-item {
            display: flex;
            align-items: center;
            gap: 20px;
            padding: 20px;
            background: var(--light);
            border-radius: 12px;
            margin-bottom: 12px;
            transition: all 0.3s;
        }

        .top-item:hover {
            transform: translateX(5px);
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
        }

        .top-rank {
            width: 50px;
            height: 50px;
            background: linear-gradient(135deg, var(--primary), var(--primary-dark));
            color: white;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 700;
            font-size: 20px;
        }

        .top-info {
            flex: 1;
        }

        .top-info strong {
            display: block;
            color: var(--dark);
            margin-bottom: 4px;
        }

        .top-info small {
            color: #7f8c8d;
            font-size: 13px;
        }

        .top-stats {
            text-align: right;
            color: var(--dark);
            font-weight: 600;
        }

        .top-stats small {
            display: block;
            color: #7f8c8d;
            font-size: 12px;
            margin-top: 4px;
        }

        @media (max-width: 1024px) {
            .sidebar {
                transform: translateX(-100%);
                transition: transform 0.3s;
            }

            .sidebar.open {
                transform: translateX(0);
            }

            .main-content {
                margin-left: 0;
            }

            .stats-grid {
                grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            }
        }

        @media (max-width: 768px) {
            .header {
                flex-direction: column;
                gap: 20px;
            }

            .filters {
                flex-direction: column;
            }

            .charts-grid {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>
    <div class="sidebar" id="sidebar">
        <div class="sidebar-header">
            <h2><i class="fas fa-shield-halved"></i> Admin Panel</h2>
            <div class="subtitle">MedEmergency</div>
        </div>
        <ul class="sidebar-menu">
            <li><div class="menu-item active" data-section="dashboard" onclick="showSection('dashboard', event)">
                <i class="fas fa-chart-pie"></i> Dashboard
            </div></li>
            <li><div class="menu-item" data-section="estadisticas" onclick="showSection('estadisticas', event)">
                <i class="fas fa-chart-line"></i> Estadísticas
            </div></li>
            <li><div class="menu-item" data-section="ambulancias" onclick="showSection('ambulancias', event)">
                <i class="fas fa-ambulance"></i> Ambulancias
            </div></li>
            <li><div class="menu-item" data-section="conductores" onclick="showSection('conductores', event)">
                <i class="fas fa-id-card"></i> Conductores
            </div></li>
            <li><div class="menu-item" data-section="paramedicos" onclick="showSection('paramedicos', event)">
                <i class="fas fa-user-md"></i> Paramédicos
            </div></li>
            <li><div class="menu-item" data-section="solicitudes" onclick="showSection('solicitudes', event)">
                <i class="fas fa-file-medical"></i> Solicitudes
            </div></li>
            <li><div class="menu-item" data-section="pagos" onclick="showSection('pagos', event)">
                <i class="fas fa-credit-card"></i> Pagos
            </div></li>
            <li><div class="menu-item" data-section="usuarios" onclick="showSection('usuarios', event)">
                <i class="fas fa-users"></i> Usuarios
            </div></li>
        </ul>
    </div>

    <div class="main-content">
        <div class="header">
            <h1 id="pageTitle">📊 Dashboard</h1>
            <div class="header-actions">
                <div class="user-info">
                    <div class="user-avatar">
                        <?php echo strtoupper(substr($_SESSION['user_name'], 0, 1)); ?>
                    </div>
                    <div>
                        <strong><?php echo $_SESSION['user_name']; ?></strong>
                        <div style="font-size: 12px; color: #7f8c8d;">Administrador</div>
                    </div>
                </div>
                <button onclick="logout()" class="btn btn-danger btn-sm">
                    <i class="fas fa-sign-out-alt"></i> Salir
                </button>
            </div>
        </div>

        <div id="section-dashboard" class="section active">
            <div class="stats-grid" id="statsGrid">
                <div class="stat-card blue">
                    <div class="stat-header">
                        <h3>Total Solicitudes</h3>
                        <div class="stat-icon"><i class="fas fa-file-medical"></i></div>
                    </div>
                    <div class="stat-value" id="stat-total">0</div>
                    <div class="stat-change positive" id="stat-total-change">
                        <i class="fas fa-arrow-up"></i> <span>0%</span>
                    </div>
                </div>

                <div class="stat-card green">
                    <div class="stat-header">
                        <h3>Completadas</h3>
                        <div class="stat-icon"><i class="fas fa-check-circle"></i></div>
                    </div>
                    <div class="stat-value" id="stat-completadas">0</div>
                    <div class="stat-change positive" id="stat-completadas-change">
                        <i class="fas fa-arrow-up"></i> <span>0%</span>
                    </div>
                </div>

                <div class="stat-card orange">
                    <div class="stat-header">
                        <h3>Tasa de Éxito</h3>
                        <div class="stat-icon"><i class="fas fa-percent"></i></div>
                    </div>
                    <div class="stat-value" id="stat-tasa">0%</div>
                </div>

                <div class="stat-card purple">
                    <div class="stat-header">
                        <h3>Ingresos Totales</h3>
                        <div class="stat-icon"><i class="fas fa-dollar-sign"></i></div>
                    </div>
                    <div class="stat-value" id="stat-ingresos">$0</div>
                    <div class="stat-change positive" id="stat-ingresos-change">
                        <i class="fas fa-arrow-up"></i> <span>0%</span>
                    </div>
                </div>
            </div>

            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-header">
                        <h3>Ambulancias Activas</h3>
                        <div class="stat-icon"><i class="fas fa-ambulance"></i></div>
                    </div>
                    <div class="stat-value" id="stat-ambulancias">0</div>
                </div>

                <div class="stat-card">
                    <div class="stat-header">
                        <h3>Personal Disponible</h3>
                        <div class="stat-icon"><i class="fas fa-users"></i></div>
                    </div>
                    <div class="stat-value" id="stat-personal">0</div>
                </div>

                <div class="stat-card">
                    <div class="stat-header">
                        <h3>Tiempo Promedio</h3>
                        <div class="stat-icon"><i class="fas fa-clock"></i></div>
                    </div>
                    <div class="stat-value" id="stat-tiempo">0 min</div>
                </div>

                <div class="stat-card">
                    <div class="stat-header">
                        <h3>Calificación</h3>
                        <div class="stat-icon"><i class="fas fa-star"></i></div>
                    </div>
                    <div class="stat-value" id="stat-calificacion">0 ⭐</div>
                </div>
            </div>

            <div class="card">
                <div class="card-header">
                    <h3>📈 Actividad Reciente</h3>
                </div>
                <div class="chart-container">
                    <canvas id="chartActividad"></canvas>
                </div>
            </div>
        </div>

        <div id="section-estadisticas" class="section">
            <div class="filters">
                <select id="filterPeriodo" class="form-control" style="width: auto;" onchange="cargarEstadisticas()">
                    <option value="hoy">Hoy</option>
                    <option value="semana">Esta Semana</option>
                    <option value="mes" selected>Este Mes</option>
                    <option value="trimestre">Trimestre</option>
                    <option value="ano">Año</option>
                </select>
                
                <button class="btn btn-primary" onclick="cargarEstadisticas()">
                    <i class="fas fa-sync"></i> Actualizar
                </button>
                
                <button class="btn btn-success" onclick="exportarReporte()">
                    <i class="fas fa-download"></i> Exportar Excel
                </button>
            </div>

            <div class="card">
                <div class="card-header">
                    <h3>📊 Solicitudes por Día</h3>
                </div>
                <div class="chart-container">
                    <canvas id="chartSolicitudes"></canvas>
                </div>
            </div>

            <div class="charts-grid">
                <div class="card">
                    <div class="card-header">
                        <h3>🚑 Tipos de Ambulancia</h3>
                    </div>
                    <div class="chart-container" style="height: 280px;">
                        <canvas id="chartTipos"></canvas>
                    </div>
                </div>
                
                <div class="card">
                    <div class="card-header">
                        <h3>💳 Métodos de Pago</h3>
                    </div>
                    <div class="chart-container" style="height: 280px;">
                        <canvas id="chartPagos"></canvas>
                    </div>
                </div>
            </div>

            <div class="charts-grid">
                <div class="card">
                    <div class="card-header">
                        <h3>🏆 Top Conductores</h3>
                    </div>
                    <ul class="top-list" id="topConductores">
                        <li class="loading"><div class="spinner"></div>Cargando...</li>
                    </ul>
                </div>
                
                <div class="card">
                    <div class="card-header">
                        <h3>🏆 Top Paramédicos</h3>
                    </div>
                    <ul class="top-list" id="topParamedicos">
                        <li class="loading"><div class="spinner"></div>Cargando...</li>
                    </ul>
                </div>
            </div>
        </div>

        <div id="section-ambulancias" class="section">
            <div class="card">
                <div class="card-header">
                    <h3>🚑 Gestión de Ambulancias</h3>
                    <button class="btn btn-success" onclick="openModalAmbulancia()">
                        <i class="fas fa-plus"></i> Nueva Ambulancia
                    </button>
                </div>
                
                <div class="table-container">
                    <table id="tablaAmbulancias">
                        <thead>
                            <tr>
                                <th>Placa</th>
                                <th>Tipo</th>
                                <th>Marca/Modelo</th>
                                <th>Conductor</th>
                                <th>Paramédico</th>
                                <th>Estado</th>
                                <th>Acciones</th>
                            </tr>
                        </thead>
                        <tbody id="ambulanciasBody">
                            <tr><td colspan="7" class="loading"><div class="spinner"></div>Cargando...</td></tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <div id="section-conductores" class="section">
            <div class="card">
                <div class="card-header">
                    <h3>👨‍✈️ Gestión de Conductores</h3>
                    <button class="btn btn-success" onclick="openModalConductor()">
                        <i class="fas fa-plus"></i> Nuevo Conductor
                    </button>
                </div>
                
                <div class="table-container">
                    <table id="tablaConductores">
                        <thead>
                            <tr>
                                <th>Nombre</th>
                                <th>Documento</th>
                                <th>Teléfono</th>
                                <th>Email</th>
                                <th>Licencia</th>
                                <th>Ambulancia</th>
                                <th>Estado</th>
                                <th>Acciones</th>
                            </tr>
                        </thead>
                        <tbody id="conductoresBody">
                            <tr><td colspan="8" class="loading"><div class="spinner"></div>Cargando...</td></tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <div id="section-paramedicos" class="section">
            <div class="card">
                <div class="card-header">
                    <h3>👨‍⚕️ Gestión de Paramédicos</h3>
                    <button class="btn btn-success" onclick="openModalParamedico()">
                        <i class="fas fa-plus"></i> Nuevo Paramédico
                    </button>
                </div>
                
                <div class="table-container">
                    <table id="tablaParamedicos">
                        <thead>
                            <tr>
                                <th>Nombre</th>
                                <th>Documento</th>
                                <th>Teléfono</th>
                                <th>Email</th>
                                <th>Registro</th>
                                <th>Ambulancia</th>
                                <th>Estado</th>
                                <th>Acciones</th>
                            </tr>
                        </thead>
                        <tbody id="paramedicosBody">
                            <tr><td colspan="8" class="loading"><div class="spinner"></div>Cargando...</td></tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <div id="section-solicitudes" class="section">
            <div class="filters">
                <select id="filterEstadoSolicitud" class="form-control" style="width: auto;" onchange="cargarSolicitudes()">
                    <option value="">Todos los estados</option>
                    <option value="pendiente">Pendiente</option>
                    <option value="asignada">Asignada</option>
                    <option value="en_camino">En Camino</option>
                    <option value="completada">Completada</option>
                    <option value="cancelada">Cancelada</option>
                </select>
                
                <input type="date" id="filterFecha" class="form-control" style="width: auto;" onchange="cargarSolicitudes()">
                
                <button class="btn btn-primary" onclick="cargarSolicitudes()">
                    <i class="fas fa-sync"></i> Actualizar
                </button>
            </div>

            <div class="card">
                <div class="card-header">
                    <h3>📋 Historial de Solicitudes</h3>
                </div>
                
                <div class="table-container">
                    <table id="tablaSolicitudes">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Paciente</th>
                                <th>Emergencia</th>
                                <th>Urgencia</th>
                                <th>Ambulancia</th>
                                <th>Fecha</th>
                                <th>Estado</th>
                                <th>Acciones</th>
                            </tr>
                        </thead>
                        <tbody id="solicitudesBody">
                            <tr><td colspan="8" class="loading"><div class="spinner"></div>Cargando...</td></tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <div id="section-pagos" class="section">
            <div class="stats-grid">
                <div class="stat-card green">
                    <div class="stat-header">
                        <h3>Ingresos Hoy</h3>
                        <div class="stat-icon"><i class="fas fa-dollar-sign"></i></div>
                    </div>
                    <div class="stat-value" id="stat-pagos-hoy">$0</div>
                </div>

                <div class="stat-card blue">
                    <div class="stat-header">
                        <h3>Pagos Pendientes</h3>
                        <div class="stat-icon"><i class="fas fa-clock"></i></div>
                    </div>
                    <div class="stat-value" id="stat-pagos-pendientes">0</div>
                </div>

                <div class="stat-card orange">
                    <div class="stat-header">
                        <h3>Método Más Usado</h3>
                        <div class="stat-icon"><i class="fas fa-credit-card"></i></div>
                    </div>
                    <div class="stat-value" id="stat-metodo-popular">-</div>
                </div>
            </div>

            <div class="card">
                <div class="card-header">
                    <h3>💰 Historial de Pagos</h3>
                </div>
                
                <div class="table-container">
                    <table id="tablaPagos">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Solicitud</th>
                                <th>Usuario</th>
                                <th>Monto</th>
                                <th>Método</th>
                                <th>Fecha</th>
                                <th>Estado</th>
                                <th>Acciones</th>
                            </tr>
                        </thead>
                        <tbody id="pagosBody">
                            <tr><td colspan="8" class="loading"><div class="spinner"></div>Cargando...</td></tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

<div id="section-usuarios" class="section">

<div class="card">
    <div class="card-header">
        <h3>👥 Gestión de Usuarios</h3>
    </div>

    <div class="filters" 
         style="display:flex;gap:10px;flex-wrap:wrap;margin-bottom:12px;align-items:center;">

        <input id="filter_q" class="form-control" 
            placeholder="Buscar nombre, email o teléfono"
            style="width:260px;">

        <select id="filter_estado" class="form-control" style="width:160px;">
            <option value="">-- Todos los estados --</option>
            <option value="activo">Activo</option>
            <option value="inactivo">Inactivo</option>
        </select>

        <input id="filter_from" type="date" class="form-control" style="width:150px;">
        <input id="filter_to" type="date" class="form-control" style="width:150px;">

        <button class="btn btn-primary" onclick="aplicarFiltroUsuarios()">
            <i class="fas fa-filter"></i> Aplicar
        </button>

        <button class="btn btn-secondary" onclick="resetFiltrosUsuarios()">
            <i class="fas fa-undo"></i> Limpiar
        </button>
    </div>

    <div class="table-container">
        <table id="tablaUsuarios">
            <thead>
                <tr>
                    <th>Nombre</th>
                    <th>Email</th>
                    <th>Teléfono</th>
                    <th>Tipo Sangre</th>
                    <th>Fecha Registro</th>
                    <th>Estado</th>
                    <th>Acciones</th>
                </tr>
            </thead>

            <tbody id="usuariosBody">
                <tr>
                    <td colspan="7" class="loading">
                        <div class="spinner"></div> Cargando...
                    </td>
                </tr>
            </tbody>
        </table>
    </div>
</div>

</div>

    <div class="modal" id="modalAmbulancia">
        <div class="modal-content">
            <div class="modal-header">
                <h2 id="modalAmbulanciaTitle">Nueva Ambulancia</h2>
                <button class="modal-close" onclick="closeModal('modalAmbulancia')">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            <form id="formAmbulancia" onsubmit="guardarAmbulancia(event)">
                <input type="hidden" id="ambulancia_id">
                
                <div class="form-group">
                    <label>Placa *</label>
                    <input type="text" class="form-control" id="ambulancia_placa" required>
                </div>

                <div class="form-group">
                    <label>Tipo de Ambulancia *</label>
                    <select class="form-control" id="ambulancia_tipo" required>
                        <option value="">Seleccionar...</option>
                        <option value="basica">Básica</option>
                        <option value="medicalizada">Medicalizada</option>
                        <option value="uci_movil">UCI Móvil</option>
                    </select>
                </div>

                <div class="form-group">
                    <label>Marca *</label>
                    <input type="text" class="form-control" id="ambulancia_marca" required>
                </div>

                <div class="form-group">
                    <label>Modelo *</label>
                    <input type="text" class="form-control" id="ambulancia_modelo" required>
                </div>

                <div class="form-group">
                    <label>Año</label>
                    <input type="number" class="form-control" id="ambulancia_ano" min="2000" max="2025">
                </div>

                <div class="form-group">
                    <label>Conductor</label>
                    <select class="form-control" id="ambulancia_conductor">
                        <option value="">Sin asignar</option>
                    </select>
                </div>

                <div class="form-group">
                    <label>Paramédico</label>
                    <select class="form-control" id="ambulancia_paramedico">
                        <option value="">Sin asignar</option>
                    </select>
                </div>

                <div style="display: flex; gap: 10px; margin-top: 25px;">
                    <button type="submit" class="btn btn-success" style="flex: 1;">
                        <i class="fas fa-save"></i> Guardar
                    </button>
                    <button type="button" class="btn btn-danger" onclick="closeModal('modalAmbulancia')">
                        <i class="fas fa-times"></i> Cancelar
                    </button>
                </div>
            </form>
        </div>
    </div>

<div class="modal" id="modalConductor">
    <div class="modal-content">
        <div class="modal-header">
            <h2 id="modalConductorTitle">Nuevo Conductor</h2>
            <button class="modal-close" onclick="closeModal('modalConductor')">
                <i class="fas fa-times"></i>
            </button>
        </div>

        <form id="formConductor" onsubmit="guardarConductor(event)">
            <input type="hidden" id="conductor_id">

            <div class="form-group">
                <label>Nombre Completo *</label>
                <input type="text" class="form-control" id="conductor_nombre" required>
            </div>

            <div class="form-group">
                <label>Cédula *</label>
                <input type="text" class="form-control" id="conductor_cedula" required>
            </div>

            <div class="form-group">
                <label>Email *</label>
                <input type="email" class="form-control" id="conductor_email" required>
            </div>

            <div class="form-group">
                <label>Teléfono *</label>
                <input type="tel" class="form-control" id="conductor_telefono" required>
            </div>

            <div class="form-group">
                <label>Fecha de Nacimiento</label>
                <input type="date" class="form-control" id="conductor_nacimiento">
            </div>

            <hr>

            <div class="form-group">
                <label>Licencia de Conducir *</label>
                <input type="text" class="form-control" id="conductor_licencia" required>
            </div>

            <div class="form-group">
                <label>Tipo de licencia *</label>
                <select class="form-control" id="conductor_tipo_licencia" required>
                    <option value="">Seleccionar...</option>
                    <option value="A1">A1</option>
                    <option value="A2">A2</option>
                    <option value="B1">B1</option>
                    <option value="B2">B2</option>
                    <option value="C1">C1</option>
                    <option value="C2">C2</option>
                </select>
            </div>

            <div class="form-group">
                <label>Vencimiento de Licencia *</label>
                <input type="date" class="form-control" id="conductor_vencimiento" required>
            </div>

            <hr>

            <div class="form-group">
                <label>Ciudad *</label>
                <input type="text" class="form-control" id="conductor_ciudad" required>
            </div>

            <div class="form-group">
                <label>Dirección *</label>
                <input type="text" class="form-control" id="conductor_direccion" required>
            </div>

            <div class="form-group">
                <label>Años de experiencia</label>
                <input type="number" class="form-control" id="conductor_experiencia" min="0" max="50">
            </div>

            <hr>

            <div class="form-group">
                <label>Contraseña (solo si deseas cambiarla)</label>
                <input type="password" class="form-control" id="conductor_password">
            </div>

            <div style="display: flex; gap: 10px; margin-top: 25px;">
                <button type="submit" class="btn btn-success" style="flex: 1;">
                    <i class="fas fa-save"></i> Guardar
                </button>
                <button type="button" class="btn btn-danger" onclick="closeModal('modalConductor')">
                    <i class="fas fa-times"></i> Cancelar
                </button>
            </div>

        </form>
    </div>
</div>

<div class="modal" id="modalParamedico">
    <div class="modal-content" style="max-width: 700px;">
        <div class="modal-header">
            <h2 id="modalParamedicoTitle">Nuevo Paramédico</h2>
            <button class="modal-close" onclick="closeModal('modalParamedico')">
                <i class="fas fa-times"></i>
            </button>
        </div>

        <form id="formParamedico" onsubmit="guardarParamedico(event)">
            <input type="hidden" id="paramedico_id">

            <h4 style="margin-bottom:15px;color:var(--primary);">Datos Personales</h4>

            <div class="form-group">
                <label>Nombre Completo *</label>
                <input type="text" class="form-control" id="paramedico_nombre" required>
            </div>

            <div style="display:grid;grid-template-columns:1fr 1fr;gap:15px;">
                <div class="form-group">
                    <label>Cédula *</label>
                    <input type="text" class="form-control" id="paramedico_cedula" required>
                </div>

                <div class="form-group">
                    <label>Fecha de Nacimiento *</label>
                    <input type="date" class="form-control" id="paramedico_nacimiento" required>
                </div>
            </div>

            <div style="display:grid;grid-template-columns:1fr 1fr;gap:15px;">
                <div class="form-group">
                    <label>Email *</label>
                    <input type="email" class="form-control" id="paramedico_email" required>
                </div>

                <div class="form-group">
                    <label>Teléfono *</label>
                    <input type="tel" class="form-control" id="paramedico_telefono" required>
                </div>
            </div>

            <hr style="margin:20px 0;border:none;border-top:2px solid var(--light);">
            <h4 style="margin-bottom:15px;color:var(--primary);">Información Profesional</h4>

            <div class="form-group">
                <label>Número de Registro Profesional *</label>
                <input type="text" class="form-control" id="paramedico_registro" required>
            </div>

            <div style="display:grid;grid-template-columns:1fr 1fr;gap:15px;">
                <div class="form-group">
                    <label>Especialidad</label>
                    <input type="text" class="form-control" id="paramedico_especialidad" placeholder="Ej: APH, Urgencias">
                </div>

                <div class="form-group">
                    <label>Nivel de Certificación *</label>
                    <select class="form-control" id="paramedico_certificacion" required>
                        <option value="">Seleccionar...</option>
                        <option value="basico">Básico</option>
                        <option value="intermedio">Intermedio</option>
                        <option value="avanzado">Avanzado</option>
                        <option value="tec_urgencias">Tecnólogo en Urgencias</option>
                    </select>
                </div>
            </div>

            <div style="display:grid;grid-template-columns:1fr 1fr;gap:15px;">
                <div class="form-group">
                    <label>Institución de Formación</label>
                    <input type="text" class="form-control" id="paramedico_institucion">
                </div>

                <div class="form-group">
                    <label>Año de Graduación</label>
                    <input type="number" class="form-control" id="paramedico_anio" min="1980" max="2025">
                </div>
            </div>

            <div class="form-group">
                <label>Años de Experiencia</label>
                <input type="number" class="form-control" id="paramedico_experiencia" min="0" max="50" value="0">
            </div>

            <div class="form-group">
                <label>Certificaciones Adicionales</label>
                <textarea class="form-control" id="paramedico_certificaciones_adicionales" rows="3" 
                          placeholder="Ej: ACLS, PALS, BLS, etc."></textarea>
            </div>

            <hr style="margin:20px 0;border:none;border-top:2px solid var(--light);">

            <div class="form-group">
                <label>Contraseña *</label>
                <input type="password" class="form-control" id="paramedico_password" required>
                <small style="color:#7f8c8d;">Al editar, deja en blanco para mantener la contraseña actual</small>
            </div>

            <div style="display:flex;gap:10px;margin-top:25px;">
                <button type="submit" class="btn btn-success" style="flex:1;">
                    <i class="fas fa-save"></i> Guardar
                </button>
                <button type="button" class="btn btn-danger" onclick="closeModal('modalParamedico')">
                    <i class="fas fa-times"></i> Cancelar
                </button>
            </div>
        </form>
    </div>
</div>

    <div class="toast-container" id="toastContainer"></div>

  <script>
/* =========================
   CONFIG / HELPERS GENERALES
   ========================= */
const API_BASE = '../api/admin/';
let charts = {};
let updateInterval = null;

async function fetchJSON(url, options = {}) {
    const res = await fetch(url, options);
    const contentType = res.headers.get('content-type') || '';
    const text = await res.text();
    if (!contentType.includes('application/json')) {
        try {
            return JSON.parse(text);
        } catch (e) {
            const err = new Error('Respuesta no JSON');
            err.raw = text;
            err.status = res.status;
            throw err;
        }
    }
    try {
        return JSON.parse(text);
    } catch (e) {
        const err = new Error('JSON inválido');
        err.raw = text;
        err.status = res.status;
        throw err;
    }
}

function showToast(type, message, timeout = 3500) {
    const container = document.getElementById('toastContainer');
    if (!container) return alert(message);
    const toast = document.createElement('div');
    toast.className = 'toast ' + type;
    const icons = {
        success: 'fa-check-circle',
        error: 'fa-exclamation-circle',
        warning: 'fa-exclamation-triangle',
        info: 'fa-info-circle'
    };
    const titles = {
        success: '¡Éxito!',
        error: 'Error',
        warning: 'Advertencia',
        info: 'Info'
    };
    toast.innerHTML = `
        <i class="fas ${icons[type] || 'fa-info-circle'}" style="font-size:20px;margin-right:10px;"></i>
        <div style="flex:1">
            <strong style="display:block">${titles[type] || 'Mensaje'}</strong>
            <div style="font-size:13px;color:#7f8c8d">${message}</div>
        </div>
    `;
    container.appendChild(toast);
    setTimeout(()=> { toast.style.opacity = 1; }, 20);
    setTimeout(()=> { toast.style.opacity = 0; setTimeout(()=>toast.remove(), 350); }, timeout);
}

function safeGet(obj, props, fallback = null) {
    for (const p of props) {
        if (obj && Object.prototype.hasOwnProperty.call(obj, p) && obj[p] !== null && obj[p] !== undefined) return obj[p];
    }
    return fallback;
}

function boolFromState(obj, trueValues = ['activo', '1', 1, true]) {
    const v = safeGet(obj, ['activo','estado']);
    if (v === undefined || v === null) return false;
    if (typeof v === 'boolean') return v;
    return trueValues.includes(String(v).toLowerCase());
}

function formatNumber(num) {
    return new Intl.NumberFormat('es-CO').format(Number(num || 0));
}

function formatFecha(fecha) {
    if (!fecha) return '-';
    const d = new Date(fecha);
    if (isNaN(d)) return fecha;
    return d.toLocaleDateString('es-CO', { year:'numeric', month:'short', day:'numeric', hour:'2-digit', minute:'2-digit' });
}

function capitalize(str) {
    if (!str) return '';
    str = String(str).replace(/_/g,' ');
    return str.charAt(0).toUpperCase() + str.slice(1);
}

/* =========================
   INICIALIZADOR / NAVEGACIÓN
   ========================= */
window.addEventListener('load', () => {
    initDashboard();
    updateInterval = setInterval(() => { if (document.getElementById('section-dashboard').classList.contains('active')) cargarDashboard(); }, 30000);
});

function showSection(sectionName, event) {
    if (event) event.preventDefault();

    const titles = {
        dashboard: '📊 Dashboard',
        estadisticas: '📈 Estadísticas Detalladas',
        ambulancias: '🚑 Gestión de Ambulancias',
        conductores: '👨‍✈️ Gestión de Conductores',
        paramedicos: '👨‍⚕️ Gestión de Paramédicos',
        solicitudes: '📋 Historial de Solicitudes',
        pagos: '💰 Gestión de Pagos',
        usuarios: '👥 Gestión de Usuarios'
    };
    document.getElementById('pageTitle').textContent = titles[sectionName] || 'Admin';

    document.querySelectorAll('.section').forEach(s => s.classList.remove('active'));
    const sec = document.getElementById('section-' + sectionName);
    if (sec) sec.classList.add('active');

    document.querySelectorAll('.sidebar-menu .menu-item').forEach(item => item.classList.remove('active'));
    if (event && event.currentTarget) {
        event.currentTarget.closest('.menu-item')?.classList.add('active');
    } else {
        const mi = document.querySelector(`.sidebar-menu .menu-item[data-section="${sectionName}"]`);
        if (mi) mi.classList.add('active');
    }

    switch(sectionName) {
        case 'dashboard': cargarDashboard(); break;
        case 'estadisticas': cargarEstadisticas(); break;
        case 'ambulancias': cargarAmbulancias(); break;
        case 'conductores': cargarConductores(); break;
        case 'paramedicos': cargarParamedicos(); break;
        case 'solicitudes': cargarSolicitudes(); break;
        case 'pagos': cargarPagos(); break;
        case 'usuarios': cargarUsuarios(); break;
    }
}

/* =========================
   DASHBOARD / ESTADÍSTICAS
   ========================= */
async function cargarDashboard() {
    try {
        const data = await fetchJSON(API_BASE + 'dashboard.php');
        if (data.success) {
            actualizarEstadisticasDashboard(data.stats || {});
            if (data.grafico) actualizarGraficoActividad(data.grafico);
        } else {
            console.warn('dashboard no success:', data);
        }
    } catch (err) {
        console.error('cargarDashboard error', err);
        if (err.raw) console.error('raw response:', err.raw);
    }
}

function actualizarEstadisticasDashboard(stats) {
    document.getElementById('stat-total').textContent = stats.total_solicitudes || 0;
    document.getElementById('stat-completadas').textContent = stats.completadas || 0;
    document.getElementById('stat-tasa').textContent = (stats.tasa_exito || 0) + '%';
    document.getElementById('stat-ingresos').textContent = '$' + formatNumber(stats.ingresos || 0);
    document.getElementById('stat-ambulancias').textContent = stats.ambulancias_activas || 0;
    document.getElementById('stat-personal').textContent = stats.personal_disponible || 0;
    document.getElementById('stat-tiempo').textContent = Math.round(stats.tiempo_promedio || 0) + ' min';
    document.getElementById('stat-calificacion').textContent = ((stats.calificacion || 0) ? Number(stats.calificacion).toFixed(1) : '0.0') + ' ⭐';
}

function actualizarGraficoActividad(grafico) {
    const ctx = document.getElementById('chartActividad');
    if (!ctx) return;
    if (charts.actividad) charts.actividad.destroy();
    charts.actividad = new Chart(ctx, {
        type: 'line',
        data: { labels: grafico.labels || [], datasets: [{ label: 'Solicitudes', data: grafico.data || [], tension:0.4, fill:true }] },
        options: { responsive:true, maintainAspectRatio:false, plugins:{legend:{display:false}}, scales:{y:{beginAtZero:true}} }
    });
}

/* =========================
   ESTADÍSTICAS DETALLADAS
   ========================= */
async function cargarEstadisticas() {
    try {
        const periodo = document.getElementById('filterPeriodo')?.value || 'mes';
        const data = await fetchJSON(API_BASE + 'estadisticas.php?periodo=' + encodeURIComponent(periodo));
        if (data.success) {
            actualizarGraficos(data.graficos || {});
            actualizarRankings(data.rankings || {});
        } else {
            console.warn('estadisticas no success', data);
        }
    } catch (err) {
        console.error('cargarEstadisticas error', err);
        if (err.raw) console.error('raw:', err.raw);
        showToast('error','Error al cargar estadísticas');
    }
}

function actualizarGraficos(graficos) {
    const ctxSolicitudes = document.getElementById('chartSolicitudes');
    if (ctxSolicitudes) {
        if (charts.solicitudes) charts.solicitudes.destroy();
        charts.solicitudes = new Chart(ctxSolicitudes, {
            type:'line',
            data:{ labels: graficos.dias || [], datasets:[{ label:'Solicitudes', data:graficos.solicitudes || [], tension:0.4, fill:true }] },
            options:{ responsive:true, maintainAspectRatio:false }
        });
    }
    const ctxTipos = document.getElementById('chartTipos');
    if (ctxTipos) {
        if (charts.tipos) charts.tipos.destroy();
        charts.tipos = new Chart(ctxTipos, {
            type:'doughnut',
            data:{ labels:['Básica','Medicalizada','UCI Móvil'], datasets:[{ data:graficos.tipos || [0,0,0] }] },
            options:{ responsive:true, maintainAspectRatio:false }
        });
    }
    const ctxPagos = document.getElementById('chartPagos');
    if (ctxPagos) {
        if (charts.pagos) charts.pagos.destroy();
        charts.pagos = new Chart(ctxPagos, {
            type:'pie',
            data:{ labels:['Efectivo','Tarjeta','Seguro','Transferencia'], datasets:[{ data:graficos.pagos || [0,0,0,0] }] },
            options:{ responsive:true, maintainAspectRatio:false }
        });
    }
}

function actualizarRankings(rankings) {
    const listaConductores = document.getElementById('topConductores');
    if (listaConductores) {
        listaConductores.innerHTML = (rankings.top_conductores || []).map((c,i) => `
            <li class="top-item">
                <div class="top-rank">${i+1}</div>
                <div class="top-info"><strong>${c.nombre_completo}</strong><small>${c.total_servicios} servicios</small></div>
                <div class="top-stats">${c.calificacion_promedio || '0.0'} ⭐<small>${c.servicios_periodo || 0} periodo</small></div>
            </li>
        `).join('') || '<li class="loading"><div class="spinner"></div>Cargando...</li>';
    }
    const listaParamedicos = document.getElementById('topParamedicos');
    if (listaParamedicos) {
        listaParamedicos.innerHTML = (rankings.top_paramedicos || []).map((p,i) => `
            <li class="top-item">
                <div class="top-rank">${i+1}</div>
                <div class="top-info"><strong>${p.nombre_completo}</strong><small>${p.total_servicios} servicios</small></div>
                <div class="top-stats">${p.calificacion_promedio || '0.0'} ⭐<small>${p.servicios_periodo || 0} periodo</small></div>
            </li>
        `).join('') || '<li class="loading"><div class="spinner"></div>Cargando...</li>';
    }
}

/*****************************
 * CARGAR AMBULANCIAS
 *****************************/
async function cargarAmbulancias() {
    try {
        const data = await fetchJSON(API_BASE + 'ambulancias.php');
        const tbody = document.getElementById('ambulanciasBody');

        if (data.success && Array.isArray(data.ambulancias)) {
            tbody.innerHTML = data.ambulancias.map(a => `
                <tr>
                    <td><strong>${a.placa}</strong></td>
                    <td>${capitalize(a.tipo_ambulancia)}</td>
                    <td>${a.marca} ${a.modelo}</td>
                    <td>${a.conductor_nombre || '<span style="color:#95a5a6">Sin asignar</span>'}</td>
                    <td>${a.paramedico_nombre || '<span style="color:#95a5a6">Sin asignar</span>'}</td>
                    <td><span class="badge badge-${a.disponible ? 'success' : 'warning'}">${a.disponible ? 'Disponible' : 'No disponible'}</span></td>
                    <td>
                        <button class="btn btn-info btn-sm" onclick="editarAmbulancia(${a.id_ambulancia})"><i class="fas fa-edit"></i></button>
                        <button class="btn btn-danger btn-sm" onclick="eliminarAmbulancia(${a.id_ambulancia})"><i class="fas fa-trash"></i></button>
                    </td>
                </tr>
            `).join('');

            await cargarConductoresSelect();
            await cargarParamedicosSelect();

        } else {
            tbody.innerHTML = `
                <tr>
                    <td colspan="7" class="empty-state">
                        <i class="fas fa-inbox"></i><br>No hay ambulancias
                    </td>
                </tr>`;
        }

    } catch (err) {
        console.error('❌ cargarAmbulancias err', err);
        if (err.raw) console.error('raw:', err.raw);
        showToast('error', 'Error al cargar ambulancias');
    }
}

/*****************************
 * ABRIR MODAL
 *****************************/
function openModalAmbulancia() {
    document.getElementById('formAmbulancia').reset();
    document.getElementById('ambulancia_id').value = '';
    document.getElementById('modalAmbulanciaTitle').textContent = 'Nueva Ambulancia';
    
    cargarConductoresSelect();
    cargarParamedicosSelect();
    
    document.getElementById('modalAmbulancia').classList.add('active');
}

window.cargarAmbulancias = cargarAmbulancias;
window.cargarConductoresSelect = cargarConductoresSelect;
window.cargarParamedicosSelect = cargarParamedicosSelect;
window.openModalAmbulancia = openModalAmbulancia;
window.editarAmbulancia = editarAmbulancia;
window.guardarAmbulancia = guardarAmbulancia;
window.verificarAsignacion = verificarAsignacion;

console.log('✅ Módulo de ambulancias cargado correctamente');

/*****************************
 * GUARDAR AMBULANCIA
 *****************************/
async function guardarAmbulancia(event) {
    event.preventDefault();

    try {
        const getIntOrNull = (id) => {
            const el = document.getElementById(id);
            if (!el) return null;
            const v = el.value.trim();
            return v !== "" ? parseInt(v, 10) : null;
        };

        const payload = {
            placa: document.getElementById('ambulancia_placa').value.trim(),
            tipo_ambulancia: document.getElementById('ambulancia_tipo').value,
            marca: document.getElementById('ambulancia_marca').value,
            modelo: document.getElementById('ambulancia_modelo').value,
            anio: document.getElementById('ambulancia_ano').value || null,
            id_conductor: getIntOrNull('ambulancia_conductor'),
            id_paramedico: getIntOrNull('ambulancia_paramedico')
        };

        const idAmb = document.getElementById('ambulancia_id')?.value;
        if (idAmb) payload.id_ambulancia = parseInt(idAmb, 10);

        const url = API_BASE + (payload.id_ambulancia ? 'ambulancia_actualizar.php' : 'ambulancia_crear.php');

        console.log('🚀 ===== INICIO GUARDADO AMBULANCIA =====');
        console.log('🔌 URL:', url);
        console.log('🔌 PAYLOAD:', JSON.stringify(payload, null, 2));

        const response = await fetch(url, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify(payload)
        });

        const rawText = await response.text();
        console.log('📄 RAW RESPONSE:', rawText);

        let data;
        try {
            data = JSON.parse(rawText);
            console.log('✅ JSON PARSEADO:', data);
        } catch (parseError) {
            console.error('❌ ERROR AL PARSEAR JSON:', parseError);
            showToast('error', 'Respuesta inválida del servidor: ' + rawText.substring(0, 100));
            return;
        }

        if (data.success) {
            showToast('success', data.message || 'Ambulancia guardada exitosamente');
            closeModal('modalAmbulancia');
            
            await cargarAmbulancias();
            
            if (payload.id_ambulancia) {
                setTimeout(() => verificarAsignacion(payload.id_ambulancia), 500);
            }
        } else {
            console.error('❌ Error del servidor:', data);
            showToast('error', data.message || 'Error al guardar ambulancia');
        }

        console.log('📚 ===== FIN GUARDADO =====');

    } catch (err) {
        console.error('❌ EXCEPCIÓN en guardarAmbulancia:', err);
        showToast('error', 'Error de conexión: ' + err.message);
    }
}

/*****************************
 * VERIFICAR ASIGNACIÓN
 *****************************/
async function verificarAsignacion(idAmb) {
    try {
        console.log('🔍 Verificando asignaciones de ambulancia:', idAmb);

        const res = await fetch(API_BASE + 'ambulancia_detalle.php?id=' + idAmb);
        const data = await res.json();

        if (data.success) {
            const c = data.data.conductor;
            const p = data.data.paramedico;

            console.log('📋 VERIFICACIÓN BD:', {
                ambulancia: data.data.ambulancia.placa,
                conductor: c ? `${c.nombre_completo} (ID: ${c.id_conductor})` : 'NINGUNO',
                paramedico: p ? `${p.nombre_completo} (ID: ${p.id_paramedico})` : 'NINGUNO'
            });

            if (c || p) {
                console.log('✅ ASIGNACIONES CONFIRMADAS EN BD');
            } else {
                console.warn('⚠️ Sin asignaciones registradas');
            }
        }
    } catch (err) {
        console.error('❌ Error al verificar:', err);
    }
}


async function editarAmbulancia(id) {
    try {
        console.log('🔍 Editando ambulancia ID:', id);
        
        const data = await fetchJSON(API_BASE + 'ambulancia_detalle.php?id=' + id);

        if (!data.success) {
            return showToast('error', data.message);
        }

        const a = data.data.ambulancia;
        const c = data.data.conductor;
        const p = data.data.paramedico;

        console.log('📌 Datos recibidos:', { ambulancia: a, conductor: c, paramedico: p });

        document.getElementById('ambulancia_id').value = a.id_ambulancia;
        document.getElementById('ambulancia_placa').value = a.placa || '';
        document.getElementById('ambulancia_tipo').value = a.tipo_ambulancia || '';
        document.getElementById('ambulancia_marca').value = a.marca || '';
        document.getElementById('ambulancia_modelo').value = a.modelo || '';
        document.getElementById('ambulancia_ano').value = a.anio || '';

        await cargarConductoresSelect(c?.id_conductor || null);
        await cargarParamedicosSelect(p?.id_paramedico || null);

        document.getElementById('modalAmbulanciaTitle').textContent = 'Editar Ambulancia';
        document.getElementById('modalAmbulancia').classList.add('active');

        console.log('✅ Modal de edición abierto');

    } catch (err) {
        console.error('❌ editarAmbulancia err:', err);
        if (err.raw) console.error('raw:', err.raw);
        showToast('error', 'Error de conexión');
    }
}


async function eliminarAmbulancia(id) {
    if (!confirm('¿Eliminar esta ambulancia? Esta acción no se puede deshacer.')) return;
    
    try {
        const data = await fetchJSON(API_BASE + 'ambulancia_eliminar.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ id_ambulancia: id })
        });
        
        if (data.success) {
            showToast('success', data.message || 'Ambulancia eliminada');
            cargarAmbulancias();
        } else {
            showToast('error', data.message || 'Error al eliminar');
        }
    } catch (err) {
        console.error('❌ eliminarAmbulancia err', err);
        if (err.raw) console.error('raw:', err.raw);
        showToast('error', 'Error de conexión');
    }
}

async function cargarListaConductores() {
    try {
        const data = await fetchJSON(API_BASE + 'conductores.php?disponibles=1');
        const sel = document.getElementById('ambulancia_conductor');
        if (sel && data.success) {
            sel.innerHTML = '<option value="">Sin asignar</option>' + (data.conductores || []).map(c => `<option value="${c.id_usuario}">${c.nombre_completo}</option>`).join('');
        }
    } catch (err) {
        console.error('cargarListaConductores', err);
    }
}

async function cargarListaParamedicos() {
    try {
        const res = await fetch(API_BASE + "paramedicos.php");
        const data = await res.json();

        const select = document.getElementById("ambulancia_paramedico");
        select.innerHTML = `<option value="">Sin asignar</option>`;

        if (data.success && Array.isArray(data.paramedicos)) {
            data.paramedicos.forEach(p => {
                select.innerHTML += `
                    <option value="${p.id_paramedico}">
                        ${p.nombre_completo}
                    </option>
                `;
            });
        } else {
            console.warn("⚠ No se recibieron paramédicos");
        }

    } catch (err) {
        console.error("❌ Error cargando paramédicos:", err);
    }
}


/* =========================
   CONDUCTORES (CRUD + TOGGLE)
   ========================= */
   async function cargarConductores() {
    try {
        console.log('🔄 Cargando conductores...');
        const data = await fetchJSON(API_BASE + 'conductores.php');
        const tbody = document.getElementById('conductoresBody');

        if (!tbody) {
            console.error('❌ Tabla conductoresBody no encontrada');
            return;
        }

        console.log('📦 Respuesta del servidor:', data);

        if (data.success && Array.isArray(data.conductores)) {
            console.log(`✅ ${data.conductores.length} conductores encontrados`);

            if (data.conductores.length === 0) {
                tbody.innerHTML = `
                    <tr>
                        <td colspan="8" class="empty-state">
                            <i class="fas fa-inbox"></i><br>No hay conductores registrados
                        </td>
                    </tr>`;
                return;
            }

            tbody.innerHTML = data.conductores.map(c => {
                const activo = c.activo === 1 || c.estado === 'activo';
                const idConductor = c.id_usuario || c.id_conductor;
                const ambulanciaInfo = c.ambulancia_placa || '<span style="color:#95a5a6">Sin asignar</span>';
                
                return `
                    <tr>
                        <td><strong>${c.nombre_completo}</strong></td>
                        <td>${c.documento || c.cedula}</td>
                        <td>${c.telefono}</td>
                        <td>${c.email}</td>
                        <td>${c.licencia_conducir || c.numero_licencia}</td>
                        <td>${ambulanciaInfo}</td>
                        <td>
                            <span class="badge badge-${activo ? 'success' : 'danger'}">
                                ${activo ? 'Activo' : 'Inactivo'}
                            </span>
                        </td>
                        <td>
                            <button class="btn btn-info btn-sm" onclick="editarConductor(${idConductor})" title="Editar">
                                <i class="fas fa-edit"></i>
                            </button>
                            <button class="btn btn-${activo ? 'warning' : 'success'} btn-sm" 
                                    onclick="toggleEstadoConductor(${idConductor}, ${activo})" 
                                    title="${activo ? 'Desactivar' : 'Activar'}">
                                <i class="fas fa-${activo ? 'ban' : 'check'}"></i>
                            </button>
                            <button class="btn btn-danger btn-sm" onclick="eliminarConductor(${idConductor})" title="Eliminar">
                                <i class="fas fa-trash"></i>
                            </button>
                        </td>
                    </tr>
                `;
            }).join('');

            console.log('✅ Tabla de conductores actualizada');

        } else {
            console.error('❌ Respuesta inválida:', data);
            tbody.innerHTML = `
                <tr>
                    <td colspan="8" class="empty-state" style="color:red;">
                        <i class="fas fa-exclamation-triangle"></i><br>
                        Error al cargar conductores: ${data.message || 'Respuesta inválida'}
                    </td>
                </tr>`;
        }

    } catch (err) {
        console.error('❌ Error en cargarConductores():', err);
        if (err.raw) console.error('📄 Respuesta raw:', err.raw);
        
        const tbody = document.getElementById('conductoresBody');
        if (tbody) {
            tbody.innerHTML = `
                <tr>
                    <td colspan="8" class="empty-state" style="color:red;">
                        <i class="fas fa-exclamation-triangle"></i><br>
                        Error de conexión: ${err.message}
                    </td>
                </tr>`;
        }
        
        showToast('error', 'Error al cargar conductores');
    }
}

async function cargarConductoresSelect(selectedId = null) {
    try {
        const data = await fetchJSON(API_BASE + 'conductores.php');
        const select = document.getElementById('ambulancia_conductor');
        
        if (!select) {
            console.warn('⚠️ Select ambulancia_conductor no encontrado');
            return;
        }

        select.innerHTML = '<option value="">Sin asignar</option>';

        if (!data.success || !Array.isArray(data.conductores)) {
            console.warn('⚠️ No se recibieron conductores');
            return;
        }

        console.log('📌 Conductores para select:', data.conductores.length);

        data.conductores.forEach(c => {
            const option = document.createElement('option');
            
            option.value = c.id_conductor || c.id_usuario;
            
            const asignado = c.ambulancia_placa ? ` (${c.ambulancia_placa})` : '';
            option.textContent = `${c.nombre_completo}${asignado}`;

            if (selectedId && parseInt(option.value) === parseInt(selectedId)) {
                option.selected = true;
                console.log('✅ Conductor seleccionado:', c.nombre_completo);
            }

            select.appendChild(option);
        });

        console.log('✅ Select conductores cargado');

    } catch (error) {
        console.error('❌ Error en cargarConductoresSelect():', error);
        showToast('error', 'Error al cargar conductores');
    }
}



function openModalConductor() {
    document.getElementById('formConductor').reset();
    document.getElementById('conductor_id').value = '';
    document.getElementById('modalConductorTitle').textContent = 'Nuevo Conductor';
    document.getElementById('conductor_password').required = true;
    document.getElementById('modalConductor').classList.add('active');
}

async function guardarConductor(event) {
    event.preventDefault();

    const id = document.getElementById('conductor_id').value;

    const payload = {
        id_conductor: id || null,
        nombre_completo: document.getElementById('conductor_nombre').value,
        cedula: document.getElementById('conductor_cedula').value,
        email: document.getElementById('conductor_email').value,
        telefono: document.getElementById('conductor_telefono').value,
        fecha_nacimiento: document.getElementById('conductor_nacimiento').value || null,
        numero_licencia: document.getElementById('conductor_licencia').value,
        tipo_licencia: document.getElementById('conductor_tipo_licencia').value,
        fecha_vencimiento_licencia: document.getElementById('conductor_vencimiento').value || null,
        ciudad: document.getElementById('conductor_ciudad').value,
        direccion: document.getElementById('conductor_direccion').value || null,
        experiencia_anios: document.getElementById('conductor_experiencia').value || 0
    };

    const password = document.getElementById('conductor_password').value;
    if (password.length > 0) payload.password = password;

    const url = id
        ? API_BASE + 'conductor_actualizar.php'
        : API_BASE + 'conductor_crear.php';

    const res = await fetchJSON(url, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify(payload)
    });

    if (res.success) {
        showToast('success', res.message);
        closeModal('modalConductor');
        cargarConductores();
    } else {
        showToast('error', res.message);
    }
}



async function editarConductor(id) {
    try {
        const data = await fetchJSON(API_BASE + 'conductor_detalle.php?id=' + encodeURIComponent(id));

        if (!data.success || !data.data) {
            showToast('error', data.message || 'Error al cargar conductor');
            return;
        }

        const c = data.data;

        document.getElementById('conductor_id').value = c.id_conductor || '';
        document.getElementById('conductor_nombre').value = c.nombre_completo || '';
        document.getElementById('conductor_cedula').value = c.cedula || '';
        document.getElementById('conductor_email').value = c.email || '';
        document.getElementById('conductor_telefono').value = c.telefono || '';

        document.getElementById('conductor_nacimiento').value = c.fecha_nacimiento || '';
        document.getElementById('conductor_vencimiento').value = c.fecha_vencimiento_licencia || '';

        document.getElementById('conductor_licencia').value = c.numero_licencia || '';
        document.getElementById('conductor_tipo_licencia').value = c.tipo_licencia || '';

        document.getElementById('conductor_ciudad').value = c.ciudad || '';
        document.getElementById('conductor_direccion').value = c.direccion || '';
        document.getElementById('conductor_experiencia').value = c.experiencia_anios || 0;

        document.getElementById('conductor_password').value = '';
        document.getElementById('conductor_password').required = false;

        document.getElementById('modalConductorTitle').textContent = 'Editar Conductor';
        document.getElementById('modalConductor').classList.add('active');

    } catch (err) {
        console.error('editarConductor err', err);
        showToast('error', 'Error de conexión');
    }
}

async function toggleEstadoConductor(id, activo) {
    if (!confirm('¿Confirmar cambio de estado?')) return;
    try {
        const data = await fetchJSON(API_BASE + 'conductor_toggle.php', { method:'POST', headers:{'Content-Type':'application/json'}, body: JSON.stringify({ id_usuario: id, activo: !activo }) });
        if (data.success) {
            showToast('success', 'Estado actualizado');
            cargarConductores();
            cargarListaConductores();
        } else {
            showToast('error', data.message || 'Error al cambiar estado');
        }
    } catch (err) {
        console.error('toggleEstadoConductor err', err);
        if (err.raw) console.error('raw:', err.raw);
        showToast('error','Error de conexión');
    }
}

async function eliminarConductor(id) {
    if (!confirm('¿Eliminar conductor?')) return;
    try {
        const data = await fetchJSON(API_BASE + 'conductor_eliminar.php', { method:'POST', headers:{'Content-Type':'application/json'}, body: JSON.stringify({ id_usuario: id }) });
        if (data.success) {
            showToast('success','Conductor eliminado');
            cargarConductores();
            cargarListaConductores();
        } else {
            showToast('error', data.message || 'Error al eliminar');
        }
    } catch (err) {
        console.error('eliminarConductor err', err);
        if (err.raw) console.error('raw:', err.raw);
        showToast('error','Error de conexión');
    }
}

/* =========================
   PARAMÉDICOS (CRUD + TOGGLE)
   ========================= */
async function cargarParamedicos() {
    try {
        const data = await fetchJSON(API_BASE + 'paramedicos.php');
        const tbody = document.getElementById('paramedicosBody');
        if (data.success && Array.isArray(data.paramedicos)) {
            tbody.innerHTML = data.paramedicos.map(p => {
                const activo = boolFromState(p);
                const registro = safeGet(p,['numero_registro_profesional','registro_profesional','registro']) || '';
                const placa = safeGet(p,['ambulancia_placa','placa']) || '<span style="color:#95a5a6">Sin asignar</span>';
                return `
                    <tr>
                        <td><strong>${p.nombre_completo}</strong></td>
                        <td>${safeGet(p,['documento','cedula']) || ''}</td>
                        <td>${p.telefono || ''}</td>
                        <td>${p.email || ''}</td>
                        <td>${registro}</td>
                        <td>${placa}</td>
                        <td><span class="badge badge-${activo ? 'success' : 'danger'}">${activo ? 'Activo' : 'Inactivo'}</span></td>
                        <td>
                            <button class="btn btn-info btn-sm" onclick="editarParamedico(${p.id_usuario})"><i class="fas fa-edit"></i></button>
                            <button class="btn btn-${activo ? 'warning' : 'success'} btn-sm" onclick="toggleEstadoParamedico(${p.id_usuario}, ${activo})"><i class="fas fa-${activo ? 'ban' : 'check'}"></i></button>
                            <button class="btn btn-danger btn-sm" onclick="eliminarParamedico(${p.id_usuario})"><i class="fas fa-trash"></i></button>
                        </td>
                    </tr>
                `;
            }).join('');
        } else {
            tbody.innerHTML = '<tr><td colspan="8" class="empty-state"><i class="fas fa-inbox"></i><br>No hay paramédicos</td></tr>';
        }
    } catch (err) {
        console.error('cargarParamedicos err', err);
        if (err.raw) console.error('raw:', err.raw);
        showToast('error','Error al cargar paramédicos');
    }
}

async function cargarParamedicosSelect(selectedId = null) {
    try {
        const data = await fetchJSON(API_BASE + 'paramedicos.php');
        const select = document.getElementById('ambulancia_paramedico');

        if (!select) {
            console.warn('⚠️ Select ambulancia_paramedico no encontrado');
            return;
        }

        select.innerHTML = '<option value="">Sin asignar</option>';

        if (!data.success || !Array.isArray(data.paramedicos)) {
            console.warn('⚠️ No se recibieron paramédicos');
            return;
        }

        console.log('📌 Paramédicos recibidos:', data.paramedicos.length);

        data.paramedicos.forEach(p => {
            const option = document.createElement('option');
            
            option.value = p.id_paramedico;
            
            const asignado = p.ambulancia_placa ? ` (${p.ambulancia_placa})` : '';
            option.textContent = `${p.nombre_completo}${asignado}`;

            if (selectedId && parseInt(option.value) === parseInt(selectedId)) {
                option.selected = true;
                console.log('✅ Paramédico seleccionado:', p.nombre_completo, '- ID:', p.id_paramedico);
            }

            select.appendChild(option);
        });

        console.log('✅ Select paramédicos cargado:', data.paramedicos.length, 'opciones');

    } catch (error) {
        console.error('❌ Error en cargarParamedicosSelect():', error);
        showToast('error', 'Error al cargar paramédicos');
    }
}

function openModalParamedico() {
    document.getElementById('formParamedico').reset();
    document.getElementById('paramedico_id').value = '';
    document.getElementById('paramedico_password').required = true;
    document.getElementById('modalParamedicoTitle').textContent = 'Nuevo Paramédico';
    document.getElementById('modalParamedico').classList.add('active');
}

async function guardarParamedico(event) {
    event.preventDefault();

    const id = document.getElementById('paramedico_id').value || null;
    const password = document.getElementById('paramedico_password').value.trim();

    if (!id && !password) {
        showToast('error', 'La contraseña es obligatoria para nuevos paramédicos');
        return;
    }

    const payload = {
        id_paramedico: id,
        nombre_completo: document.getElementById('paramedico_nombre').value.trim(),
        cedula: document.getElementById('paramedico_cedula').value.trim(),
        email: document.getElementById('paramedico_email').value.trim(),
        telefono: document.getElementById('paramedico_telefono').value.trim(),
        fecha_nacimiento: document.getElementById('paramedico_nacimiento').value,
        numero_registro_profesional: document.getElementById('paramedico_registro').value.trim(),
        especialidad: document.getElementById('paramedico_especialidad').value.trim(),
        nivel_certificacion: document.getElementById('paramedico_certificacion').value,
        institucion_formacion: document.getElementById('paramedico_institucion').value.trim(),
        anio_graduacion: document.getElementById('paramedico_anio').value || null,
        experiencia_anios: document.getElementById('paramedico_experiencia').value || 0,
        certificaciones_adicionales: document.getElementById('paramedico_certificaciones_adicionales').value.trim()
    };

    if (password) {
        payload.password = password;
    }

    const url = id
        ? API_BASE + 'paramedico_actualizar.php'
        : API_BASE + 'paramedico_crear.php';

    try {
        const data = await fetchJSON(url, {
            method: "POST",
            headers: {"Content-Type":"application/json"},
            body: JSON.stringify(payload)
        });

        if (data.success) {
            showToast("success", data.message || "Paramédico guardado exitosamente");
            closeModal("modalParamedico");
            cargarParamedicos();
            cargarListaParamedicos();
        } else {
            showToast("error", data.message || "Error al guardar paramédico");
        }

    } catch (err) {
        console.error("guardarParamedico err", err);
        if (err.raw) console.error("Response raw:", err.raw);
        showToast("error", "Error de conexión");
    }
}

async function editarParamedico(id) {
    try {
        const data = await fetchJSON(API_BASE + 'paramedico_detalle.php?id=' + encodeURIComponent(id));
        
        if (!data.success || !data.paramedico) {
            showToast('error', data.message || 'Error al cargar paramédico');
            return;
        }

        const p = data.paramedico;
        
        document.getElementById('paramedico_id').value = p.id_paramedico || '';
        document.getElementById('paramedico_nombre').value = p.nombre_completo || '';
        document.getElementById('paramedico_cedula').value = p.cedula || '';
        document.getElementById('paramedico_email').value = p.email || '';
        document.getElementById('paramedico_telefono').value = p.telefono || '';
        document.getElementById('paramedico_nacimiento').value = p.fecha_nacimiento || '';
        document.getElementById('paramedico_registro').value = p.numero_registro_profesional || '';
        document.getElementById('paramedico_especialidad').value = p.especialidad || '';
        document.getElementById('paramedico_certificacion').value = p.nivel_certificacion || '';
        document.getElementById('paramedico_institucion').value = p.institucion_formacion || '';
        document.getElementById('paramedico_anio').value = p.anio_graduacion || '';
        document.getElementById('paramedico_experiencia').value = p.experiencia_anios || 0;
        document.getElementById('paramedico_certificaciones_adicionales').value = p.certificaciones_adicionales || '';
        
        document.getElementById('paramedico_password').value = '';
        document.getElementById('paramedico_password').required = false;
        
        document.getElementById('modalParamedicoTitle').textContent = 'Editar Paramédico';
        document.getElementById('modalParamedico').classList.add('active');
        
    } catch (err) {
        console.error('editarParamedico err', err);
        if (err.raw) console.error('raw:', err.raw);
        showToast('error','Error de conexión');
    }
}

async function eliminarParamedico(id) {
    if (!confirm('¿Eliminar paramédico?')) return;
    try {
        const data = await fetchJSON(API_BASE + 'paramedico_eliminar.php', { 
            method:'POST', 
            headers:{'Content-Type':'application/json'}, 
            body: JSON.stringify({ id_paramedico: id }) 
        });
        if (data.success) {
            showToast('success','Paramédico eliminado');
            cargarParamedicos();
            cargarListaParamedicos();
        } else {
            showToast('error', data.message || 'Error al eliminar');
        }
    } catch (err) {
        console.error('eliminarParamedico err', err);
        if (err.raw) console.error('raw:', err.raw);
        showToast('error','Error de conexión');
    }
}

/* =========================
   SOLICITUDES - FUNCIONES COMPLETAS
   ========================= */
   async function cargarSolicitudes() {
    try {
        const estado = document.getElementById('filterEstadoSolicitud')?.value || '';
        const fecha = document.getElementById('filterFecha')?.value || '';
        const params = new URLSearchParams();
        if (estado) params.append('estado', estado);
        if (fecha) params.append('fecha', fecha);
        
        const data = await fetchJSON(API_BASE + 'solicitudes.php?' + params.toString());
        const tbody = document.getElementById('solicitudesBody');
        
        if (data.success && Array.isArray(data.solicitudes)) {
            if (data.solicitudes.length === 0) {
                tbody.innerHTML = '<tr><td colspan="8" class="empty-state"><i class="fas fa-inbox"></i><br>No hay solicitudes</td></tr>';
                return;
            }

            tbody.innerHTML = data.solicitudes.map(s => {
                const estadoBadge = getEstadoBadge(s.estado);
                const urgenciaBadge = getUrgenciaBadge(s.nivel_urgencia);
                
                return `
                    <tr>
                        <td><strong>#${s.id_solicitud}</strong></td>
                        <td>
                            <strong>${s.nombre_paciente}</strong><br>
                            <small style="color:#7f8c8d;">${s.edad_paciente} años</small>
                        </td>
                        <td>
                            <strong>${s.tipo_emergencia}</strong><br>
                            <small style="color:#7f8c8d;">${truncate(s.descripcion_emergencia, 50)}</small>
                        </td>
                        <td><span class="badge badge-${urgenciaBadge.class}">${urgenciaBadge.text}</span></td>
                        <td>${s.ambulancia_placa || '<span style="color:#95a5a6;">Sin asignar</span>'}</td>
                        <td>${formatFecha(s.fecha_solicitud)}</td>
                        <td><span class="badge badge-${estadoBadge.class}">${estadoBadge.text}</span></td>
                        <td>
                            <button class="btn btn-info btn-sm" onclick="verDetalleSolicitud(${s.id_solicitud})" title="Ver detalles">
                                <i class="fas fa-eye"></i>
                            </button>
                            ${s.estado !== 'completada' && s.estado !== 'cancelada' ? `
                                <button class="btn btn-danger btn-sm" onclick="cancelarSolicitud(${s.id_solicitud})" title="Cancelar">
                                    <i class="fas fa-times"></i>
                                </button>
                            ` : ''}
                        </td>
                    </tr>
                `;
            }).join('');
        } else {
            tbody.innerHTML = '<tr><td colspan="8" class="empty-state"><i class="fas fa-inbox"></i><br>No hay solicitudes</td></tr>';
        }
    } catch (err) {
        console.error('cargarSolicitudes err', err);
        if (err.raw) console.error('raw:', err.raw);
        showToast('error','Error al cargar solicitudes');
        document.getElementById('solicitudesBody').innerHTML = '<tr><td colspan="8" class="empty-state" style="color:red;"><i class="fas fa-exclamation-triangle"></i><br>Error al cargar datos</td></tr>';
    }
}

async function verDetalleSolicitud(id) {
    try {
        const data = await fetchJSON(API_BASE + 'solicitud_detalle.php?id=' + id);
        
        if (!data.success || !data.solicitud) {
            showToast('error', data.message || 'Error al cargar solicitud');
            return;
        }

        const s = data.solicitud;
        
        const modalHTML = `
            <div class="modal active" id="modalDetalleSolicitud" onclick="if(event.target === this) this.remove()">
                <div class="modal-content" style="max-width: 900px;">
                    <div class="modal-header">
                        <h2>📋 Solicitud #${s.id_solicitud}</h2>
                        <button class="modal-close" onclick="this.closest('.modal').remove()">
                            <i class="fas fa-times"></i>
                        </button>
                    </div>
                    
                    <div style="display:grid;grid-template-columns:1fr 1fr;gap:30px;">
                        <!-- Columna Izquierda -->
                        <div>
                            <h4 style="color:var(--primary);margin-bottom:15px;"><i class="fas fa-user-injured"></i> Información del Paciente</h4>
                            <table style="width:100%;font-size:14px;">
                                <tr><td style="padding:8px 0;font-weight:600;">Nombre:</td><td>${s.nombre_paciente}</td></tr>
                                <tr><td style="padding:8px 0;font-weight:600;">Edad:</td><td>${s.edad_paciente} años</td></tr>
                                <tr><td style="padding:8px 0;font-weight:600;">Usuario:</td><td>${s.usuario_nombre}</td></tr>
                                <tr><td style="padding:8px 0;font-weight:600;">Teléfono:</td><td>${s.usuario_telefono}</td></tr>
                                <tr><td style="padding:8px 0;font-weight:600;">Email:</td><td>${s.usuario_email}</td></tr>
                                ${s.tipo_sangre ? `<tr><td style="padding:8px 0;font-weight:600;">Tipo de Sangre:</td><td>${s.tipo_sangre}</td></tr>` : ''}
                                ${s.alergias ? `<tr><td style="padding:8px 0;font-weight:600;">Alergias:</td><td>${s.alergias}</td></tr>` : ''}
                                ${s.enfermedades_cronicas ? `<tr><td style="padding:8px 0;font-weight:600;">Enfermedades:</td><td>${s.enfermedades_cronicas}</td></tr>` : ''}
                                ${s.medicamentos_actuales ? `<tr><td style="padding:8px 0;font-weight:600;">Medicamentos:</td><td>${s.medicamentos_actuales}</td></tr>` : ''}
                            </table>

                            <h4 style="color:var(--danger);margin:25px 0 15px;"><i class="fas fa-ambulance"></i> Emergencia</h4>
                            <table style="width:100%;font-size:14px;">
                                <tr><td style="padding:8px 0;font-weight:600;">Tipo:</td><td>${s.tipo_emergencia}</td></tr>
                                <tr><td style="padding:8px 0;font-weight:600;">Urgencia:</td><td><span class="badge badge-${getUrgenciaBadge(s.nivel_urgencia).class}">${getUrgenciaBadge(s.nivel_urgencia).text}</span></td></tr>
                                <tr><td style="padding:8px 0;font-weight:600;">Descripción:</td><td>${s.descripcion_emergencia}</td></tr>
                            </table>

                            <h4 style="color:var(--info);margin:25px 0 15px;"><i class="fas fa-map-marker-alt"></i> Ubicación</h4>
                            <table style="width:100%;font-size:14px;">
                                <tr><td style="padding:8px 0;font-weight:600;">Recogida:</td><td>${s.direccion_recogida}</td></tr>
                                ${s.referencia_ubicacion ? `<tr><td style="padding:8px 0;font-weight:600;">Referencia:</td><td>${s.referencia_ubicacion}</td></tr>` : ''}
                                <tr><td style="padding:8px 0;font-weight:600;">Destino:</td><td>${s.destino}</td></tr>
                                ${s.direccion_destino ? `<tr><td style="padding:8px 0;font-weight:600;">Dirección destino:</td><td>${s.direccion_destino}</td></tr>` : ''}
                            </table>

                            ${s.contacto_emergencia ? `
                                <h4 style="color:var(--warning);margin:25px 0 15px;"><i class="fas fa-phone"></i> Contacto de Emergencia</h4>
                                <table style="width:100%;font-size:14px;">
                                    <tr><td style="padding:8px 0;font-weight:600;">Nombre:</td><td>${s.contacto_emergencia}</td></tr>
                                    <tr><td style="padding:8px 0;font-weight:600;">Teléfono:</td><td>${s.telefono_emergencia}</td></tr>
                                </table>
                            ` : ''}
                        </div>

                        <!-- Columna Derecha -->
                        <div>
                            <h4 style="color:var(--success);margin-bottom:15px;"><i class="fas fa-ambulance"></i> Ambulancia Asignada</h4>
                            ${s.ambulancia_placa ? `
                                <table style="width:100%;font-size:14px;">
                                    <tr><td style="padding:8px 0;font-weight:600;">Placa:</td><td>${s.ambulancia_placa}</td></tr>
                                    <tr><td style="padding:8px 0;font-weight:600;">Tipo:</td><td>${capitalize(s.ambulancia_tipo || s.tipo_ambulancia_solicitada)}</td></tr>
                                    ${s.ambulancia_marca ? `<tr><td style="padding:8px 0;font-weight:600;">Vehículo:</td><td>${s.ambulancia_marca} ${s.ambulancia_modelo}</td></tr>` : ''}
                                </table>
                            ` : `<p style="color:#95a5a6;font-style:italic;">Sin ambulancia asignada</p>
                                 <p style="font-size:13px;">Tipo solicitado: <strong>${capitalize(s.tipo_ambulancia_solicitada)}</strong></p>`}

                            ${s.conductor_nombre ? `
                                <h4 style="color:var(--warning);margin:25px 0 15px;"><i class="fas fa-user"></i> Conductor</h4>
                                <table style="width:100%;font-size:14px;">
                                    <tr><td style="padding:8px 0;font-weight:600;">Nombre:</td><td>${s.conductor_nombre}</td></tr>
                                    <tr><td style="padding:8px 0;font-weight:600;">Teléfono:</td><td>${s.conductor_telefono}</td></tr>
                                    ${s.conductor_licencia ? `<tr><td style="padding:8px 0;font-weight:600;">Licencia:</td><td>${s.conductor_licencia}</td></tr>` : ''}
                                </table>
                            ` : ''}

                            ${s.paramedico_nombre ? `
                                <h4 style="color:var(--primary);margin:25px 0 15px;"><i class="fas fa-user-md"></i> Paramédico</h4>
                                <table style="width:100%;font-size:14px;">
                                    <tr><td style="padding:8px 0;font-weight:600;">Nombre:</td><td>${s.paramedico_nombre}</td></tr>
                                    <tr><td style="padding:8px 0;font-weight:600;">Teléfono:</td><td>${s.paramedico_telefono}</td></tr>
                                    ${s.paramedico_registro ? `<tr><td style="padding:8px 0;font-weight:600;">Registro:</td><td>${s.paramedico_registro}</td></tr>` : ''}
                                </table>
                            ` : ''}

                            <h4 style="color:var(--dark);margin:25px 0 15px;"><i class="fas fa-clock"></i> Cronología</h4>
                            <table style="width:100%;font-size:14px;">
                                <tr><td style="padding:8px 0;font-weight:600;">Estado Actual:</td><td><span class="badge badge-${getEstadoBadge(s.estado).class}">${getEstadoBadge(s.estado).text}</span></td></tr>
                                <tr><td style="padding:8px 0;font-weight:600;">Solicitud:</td><td>${formatFecha(s.fecha_solicitud)}</td></tr>
                                ${s.fecha_asignacion ? `<tr><td style="padding:8px 0;font-weight:600;">Asignación:</td><td>${formatFecha(s.fecha_asignacion)}</td></tr>` : ''}
                                ${s.fecha_aceptacion ? `<tr><td style="padding:8px 0;font-weight:600;">Aceptación:</td><td>${formatFecha(s.fecha_aceptacion)}</td></tr>` : ''}
                                ${s.fecha_llegada_recogida ? `<tr><td style="padding:8px 0;font-weight:600;">Llegada recogida:</td><td>${formatFecha(s.fecha_llegada_recogida)}</td></tr>` : ''}
                                ${s.fecha_paciente_abordado ? `<tr><td style="padding:8px 0;font-weight:600;">Paciente abordado:</td><td>${formatFecha(s.fecha_paciente_abordado)}</td></tr>` : ''}
                                ${s.fecha_llegada_destino ? `<tr><td style="padding:8px 0;font-weight:600;">Llegada destino:</td><td>${formatFecha(s.fecha_llegada_destino)}</td></tr>` : ''}
                                ${s.fecha_finalizacion ? `<tr><td style="padding:8px 0;font-weight:600;">Finalización:</td><td>${formatFecha(s.fecha_finalizacion)}</td></tr>` : ''}
                                ${s.fecha_cancelacion ? `<tr><td style="padding:8px 0;font-weight:600;color:var(--danger);">Cancelación:</td><td style="color:var(--danger);">${formatFecha(s.fecha_cancelacion)}</td></tr>` : ''}
                                ${s.motivo_cancelacion ? `<tr><td style="padding:8px 0;font-weight:600;color:var(--danger);">Motivo:</td><td style="color:var(--danger);">${s.motivo_cancelacion}</td></tr>` : ''}
                            </table>

                            <h4 style="color:var(--success);margin:25px 0 15px;"><i class="fas fa-dollar-sign"></i> Información de Pago</h4>
                            <table style="width:100%;font-size:14px;">
                                <tr><td style="padding:8px 0;font-weight:600;">Método:</td><td>${capitalize(s.metodo_pago)}</td></tr>
                                <tr><td style="padding:8px 0;font-weight:600;">Monto estimado:</td><td>$${formatNumber(s.monto_estimado || 0)}</td></tr>
                                ${s.monto_final ? `<tr><td style="padding:8px 0;font-weight:600;">Monto final:</td><td><strong style="color:var(--success);font-size:16px;">$${formatNumber(s.monto_final)}</strong></td></tr>` : ''}
                                ${s.distancia_recorrida ? `<tr><td style="padding:8px 0;font-weight:600;">Distancia:</td><td>${s.distancia_recorrida} km</td></tr>` : ''}
                                ${s.aseguradora ? `<tr><td style="padding:8px 0;font-weight:600;">Aseguradora:</td><td>${s.aseguradora}</td></tr>` : ''}
                                ${s.numero_poliza ? `<tr><td style="padding:8px 0;font-weight:600;">Póliza:</td><td>${s.numero_poliza}</td></tr>` : ''}
                            </table>

                            ${s.calificacion_usuario || s.calificacion_conductor || s.calificacion_paramedico ? `
                                <h4 style="color:var(--warning);margin:25px 0 15px;"><i class="fas fa-star"></i> Calificaciones</h4>
                                <table style="width:100%;font-size:14px;">
                                    ${s.calificacion_usuario ? `<tr><td style="padding:8px 0;font-weight:600;">Servicio:</td><td>${'⭐'.repeat(s.calificacion_usuario)} (${s.calificacion_usuario}/5)</td></tr>` : ''}
                                    ${s.calificacion_conductor ? `<tr><td style="padding:8px 0;font-weight:600;">Conductor:</td><td>${'⭐'.repeat(s.calificacion_conductor)} (${s.calificacion_conductor}/5)</td></tr>` : ''}
                                    ${s.calificacion_paramedico ? `<tr><td style="padding:8px 0;font-weight:600;">Paramédico:</td><td>${'⭐'.repeat(s.calificacion_paramedico)} (${s.calificacion_paramedico}/5)</td></tr>` : ''}
                                    ${s.comentario_usuario ? `<tr><td style="padding:8px 0;font-weight:600;">Comentario:</td><td style="font-style:italic;">"${s.comentario_usuario}"</td></tr>` : ''}
                                </table>
                            ` : ''}
                        </div>
                    </div>

                    <div style="margin-top:30px;padding-top:20px;border-top:2px solid var(--light);text-align:right;">
                        ${s.estado !== 'completada' && s.estado !== 'cancelada' ? `
                            <button class="btn btn-danger" onclick="cancelarSolicitud(${s.id_solicitud}); this.closest('.modal').remove();">
                                <i class="fas fa-times-circle"></i> Cancelar Solicitud
                            </button>
                        ` : ''}
                        <button class="btn btn-primary" onclick="this.closest('.modal').remove()">
                            <i class="fas fa-check"></i> Cerrar
                        </button>
                    </div>
                </div>
            </div>
        `;

        document.body.insertAdjacentHTML('beforeend', modalHTML);

    } catch (err) {
        console.error('verDetalleSolicitud err', err);
        if (err.raw) console.error('raw:', err.raw);
        showToast('error','Error al cargar detalles de la solicitud');
    }
}

async function verDetallePago(id) {
    try {
        const data = await fetchJSON(API_BASE + 'pago_detalle.php?id=' + id);
        
        if (!data.success || !data.pago) {
            showToast('error', data.message || 'Error al cargar pago');
            return;
        }

        const p = data.pago;
        
        const modalHTML = `
            <div class="modal active" id="modalDetallePago" onclick="if(event.target === this) this.remove()">
                <div class="modal-content" style="max-width: 700px;">
                    <div class="modal-header">
                        <h2>💰 Pago #${p.id_pago}</h2>
                        <button class="modal-close" onclick="this.closest('.modal').remove()">
                            <i class="fas fa-times"></i>
                        </button>
                    </div>
                    
                    <div style="display:grid;grid-template-columns:1fr 1fr;gap:30px;">
                        <div>
                            <h4 style="color:var(--primary);margin-bottom:15px;"><i class="fas fa-receipt"></i> Información del Pago</h4>
                            <table style="width:100%;font-size:14px;">
                                <tr><td style="padding:8px 0;font-weight:600;">ID Pago:</td><td>#${p.id_pago}</td></tr>
                                <tr><td style="padding:8px 0;font-weight:600;">Solicitud:</td><td><a href="#" onclick="verDetalleSolicitud(${p.id_solicitud}); return false;">#${p.id_solicitud}</a></td></tr>
                                <tr><td style="padding:8px 0;font-weight:600;">Monto:</td><td style="color:var(--success);font-size:18px;font-weight:700;">$${formatNumber(p.monto)}</td></tr>
                                <tr><td style="padding:8px 0;font-weight:600;">Método:</td><td><span class="badge badge-info">${capitalize(p.metodo_pago)}</span></td></tr>
                                <tr><td style="padding:8px 0;font-weight:600;">Estado:</td><td><span class="badge badge-${p.estado_pago === 'completado' ? 'success' : 'warning'}">${capitalize(p.estado_pago)}</span></td></tr>
                                <tr><td style="padding:8px 0;font-weight:600;">Fecha:</td><td>${formatFecha(p.fecha_pago)}</td></tr>
                                ${p.numero_transaccion ? `<tr><td style="padding:8px 0;font-weight:600;">Transacción:</td><td>${p.numero_transaccion}</td></tr>` : ''}
                                ${p.referencia_pago ? `<tr><td style="padding:8px 0;font-weight:600;">Referencia:</td><td>${p.referencia_pago}</td></tr>` : ''}
                            </table>
                        </div>

                        <div>
                            <h4 style="color:var(--info);margin-bottom:15px;"><i class="fas fa-user"></i> Cliente</h4>
                            <table style="width:100%;font-size:14px;">
                                <tr><td style="padding:8px 0;font-weight:600;">Nombre:</td><td>${p.usuario_nombre}</td></tr>
                                <tr><td style="padding:8px 0;font-weight:600;">Email:</td><td>${p.usuario_email}</td></tr>
                                <tr><td style="padding:8px 0;font-weight:600;">Teléfono:</td><td>${p.usuario_telefono}</td></tr>
                            </table>

                            <h4 style="color:var(--danger);margin:25px 0 15px;"><i class="fas fa-ambulance"></i> Servicio</h4>
                            <table style="width:100%;font-size:14px;">
                                <tr><td style="padding:8px 0;font-weight:600;">Paciente:</td><td>${p.nombre_paciente}</td></tr>
                                <tr><td style="padding:8px 0;font-weight:600;">Emergencia:</td><td>${p.tipo_emergencia}</td></tr>
                                <tr><td style="padding:8px 0;font-weight:600;">Desde:</td><td>${truncate(p.direccion_recogida, 40)}</td></tr>
                                <tr><td style="padding:8px 0;font-weight:600;">Hasta:</td><td>${p.destino}</td></tr>
                            </table>
                        </div>
                    </div>

                    ${p.notas ? `
                        <div style="margin-top:20px;padding:15px;background:var(--light);border-radius:12px;">
                            <strong>Notas:</strong><br>
                            ${p.notas}
                        </div>
                    ` : ''}

                    <div style="margin-top:30px;text-align:right;">
                        <button class="btn btn-primary" onclick="this.closest('.modal').remove()">
                            <i class="fas fa-check"></i> Cerrar
                        </button>
                    </div>
                </div>
            </div>
        `;

        document.body.insertAdjacentHTML('beforeend', modalHTML);

    } catch (err) {
        console.error('verDetallePago err', err);
        if (err.raw) console.error('raw:', err.raw);
        showToast('error','Error al cargar detalle del pago');
    }
}

async function verDetalleUsuario(id) {
    try {
        const data = await fetchJSON(API_BASE + 'usuario_detalle.php?id=' + id);
        
        if (!data.success || !data.usuario) {
            showToast('error', data.message || 'Error al cargar usuario');
            return;
        }

        const u = data.usuario;
        
        const modalHTML = `
            <div class="modal active" id="modalDetalleUsuario" onclick="if(event.target === this) this.remove()">
                <div class="modal-content" style="max-width: 800px;">
                    <div class="modal-header">
                        <h2>👤 Usuario #${u.id_usuario}</h2>
                        <button class="modal-close" onclick="this.closest('.modal').remove()">
                            <i class="fas fa-times"></i>
                        </button>
                    </div>
                    
                    <div style="display:grid;grid-template-columns:1fr 1fr;gap:30px;">
                        <div>
                            <h4 style="color:var(--primary);margin-bottom:15px;"><i class="fas fa-user"></i> Información Personal</h4>
                            <table style="width:100%;font-size:14px;">
                                <tr><td style="padding:8px 0;font-weight:600;">Nombre:</td><td>${u.nombre_completo}</td></tr>
                                <tr><td style="padding:8px 0;font-weight:600;">Email:</td><td>${u.email}</td></tr>
                                <tr><td style="padding:8px 0;font-weight:600;">Teléfono:</td><td>${u.telefono}</td></tr>
                                ${u.fecha_nacimiento ? `<tr><td style="padding:8px 0;font-weight:600;">Fecha Nac.:</td><td>${formatFecha(u.fecha_nacimiento)}</td></tr>` : ''}
                                <tr><td style="padding:8px 0;font-weight:600;">Registro:</td><td>${formatFecha(u.fecha_registro)}</td></tr>
                                <tr><td style="padding:8px 0;font-weight:600;">Estado:</td><td><span class="badge badge-${u.estado === 'activo' ? 'success' : 'danger'}">${capitalize(u.estado)}</span></td></tr>
                            </table>

                            <h4 style="color:var(--danger);margin:25px 0 15px;"><i class="fas fa-heart"></i> Información Médica</h4>
                            <table style="width:100%;font-size:14px;">
                                ${u.tipo_sangre ? `<tr><td style="padding:8px 0;font-weight:600;">Tipo Sangre:</td><td>${u.tipo_sangre}</td></tr>` : ''}
                                ${u.alergias ? `<tr><td style="padding:8px 0;font-weight:600;">Alergias:</td><td>${u.alergias}</td></tr>` : ''}
                                ${u.enfermedades_cronicas ? `<tr><td style="padding:8px 0;font-weight:600;">Enfermedades:</td><td>${u.enfermedades_cronicas}</td></tr>` : ''}
                                ${u.medicamentos_actuales ? `<tr><td style="padding:8px 0;font-weight:600;">Medicamentos:</td><td>${u.medicamentos_actuales}</td></tr>` : ''}
                            </table>
                        </div>

                        <div>
                            <h4 style="color:var(--success);margin-bottom:15px;"><i class="fas fa-chart-bar"></i> Estadísticas</h4>
                            <table style="width:100%;font-size:14px;">
                                <tr><td style="padding:8px 0;font-weight:600;">Total Solicitudes:</td><td><strong>${u.total_solicitudes || 0}</strong></td></tr>
                                <tr><td style="padding:8px 0;font-weight:600;">Completadas:</td><td><strong style="color:var(--success);">${u.solicitudes_completadas || 0}</strong></td></tr>
                                <tr><td style="padding:8px 0;font-weight:600;">Total Pagos:</td><td><strong>${u.total_pagos || 0}</strong></td></tr>
                                <tr><td style="padding:8px 0;font-weight:600;">Monto Total:</td><td><strong style="color:var(--success);font-size:16px;">$${formatNumber(u.monto_total_pagado || 0)}</strong></td></tr>
                            </table>

                            ${u.contacto_emergencia ? `
                                <h4 style="color:var(--warning);margin:25px 0 15px;"><i class="fas fa-phone"></i> Contacto Emergencia</h4>
                                <table style="width:100%;font-size:14px;">
                                    <tr><td style="padding:8px 0;font-weight:600;">Nombre:</td><td>${u.contacto_emergencia}</td></tr>
                                    <tr><td style="padding:8px 0;font-weight:600;">Teléfono:</td><td>${u.telefono_emergencia}</td></tr>
                                </table>
                            ` : ''}

                            ${u.aseguradora ? `
                                <h4 style="color:var(--info);margin:25px 0 15px;"><i class="fas fa-shield-alt"></i> Seguro</h4>
                                <table style="width:100%;font-size:14px;">
                                    <tr><td style="padding:8px 0;font-weight:600;">Aseguradora:</td><td>${u.aseguradora}</td></tr>
                                    ${u.numero_poliza ? `<tr><td style="padding:8px 0;font-weight:600;">Póliza:</td><td>${u.numero_poliza}</td></tr>` : ''}
                                </table>
                            ` : ''}
                        </div>
                    </div>

                    <div style="margin-top:30px;text-align:right;">
                        <button class="btn btn-${u.estado === 'activo' ? 'warning' : 'success'}" onclick="toggleEstadoUsuario(${u.id_usuario}, ${u.estado === 'activo'}); this.closest('.modal').remove();">
                            <i class="fas fa-${u.estado === 'activo' ? 'ban' : 'check'}"></i> ${u.estado === 'activo' ? 'Desactivar' : 'Activar'}
                        </button>
                        <button class="btn btn-primary" onclick="this.closest('.modal').remove()">
                            <i class="fas fa-check"></i> Cerrar
                        </button>
                    </div>
                </div>
            </div>
        `;

        document.body.insertAdjacentHTML('beforeend', modalHTML);

    } catch (err) {
        console.error('verDetalleUsuario err', err);
        if (err.raw) console.error('raw:', err.raw);
        showToast('error','Error al cargar detalle del usuario');
    }
}


async function cancelarSolicitud(id) {
    const motivo = prompt('¿Motivo de cancelación?', 'Cancelada por el administrador');
    if (!motivo) return;

    try {
        const data = await fetchJSON(API_BASE + 'solicitud_cancelar.php', {
            method: 'POST',
            headers: {'Content-Type':'application/json'},
            body: JSON.stringify({ id_solicitud: id, motivo_cancelacion: motivo })
        });

        if (data.success) {
            showToast('success', 'Solicitud cancelada');
            cargarSolicitudes();
        } else {
            showToast('error', data.message || 'Error al cancelar');
        }
    } catch (err) {
        console.error('cancelarSolicitud err', err);
        showToast('error','Error de conexión');
    }
}

function getEstadoBadge(estado) {
    const badges = {
        'buscando_ambulancia': { class: 'warning', text: '🔍 Buscando' },
        'asignada': { class: 'info', text: '📋 Asignada' },
        'aceptada': { class: 'info', text: '✓ Aceptada' },
        'en_camino': { class: 'primary', text: '🚑 En Camino' },
        'en_ubicacion': { class: 'primary', text: '📍 En Ubicación' },
        'paciente_abordado': { class: 'primary', text: '🚨 Paciente Abordado' },
        'en_traslado': { class: 'primary', text: '🏥 En Traslado' },
        'llegada_destino': { class: 'primary', text: '✓ Llegada Destino' },
        'completada': { class: 'success', text: '✅ Completada' },
        'cancelada': { class: 'danger', text: '❌ Cancelada' }
    };
    return badges[estado] || { class: 'info', text: capitalize(estado) };
}

function getUrgenciaBadge(urgencia) {
    const badges = {
        'baja': { class: 'success', text: '🟢 Baja' },
        'media': { class: 'info', text: '🔵 Media' },
        'alta': { class: 'warning', text: '🟠 Alta' },
        'critica': { class: 'danger', text: '🔴 Crítica' }
    };
    return badges[urgencia] || { class: 'info', text: capitalize(urgencia) };
}

function truncate(str, length = 50) {
    if (!str) return '-';
    return str.length > length ? str.substring(0, length) + '...' : str;
}

async function cargarPagos() {
    try {
        const data = await fetchJSON(API_BASE + 'pagos.php');

        if (data.success) {
            document.getElementById('stat-pagos-hoy').textContent =
                '$' + formatNumber(data.ingresos_hoy || 0);

            document.getElementById('stat-pagos-pendientes').textContent =
                data.pendientes || 0;

            document.getElementById('stat-metodo-popular').textContent =
                data.metodo_popular || '-';

            const tbody = document.getElementById('pagosBody');

            tbody.innerHTML = (data.historial || []).map(p => `
                <tr>
                    <td><strong>#${p.id_pago}</strong></td>
                    <td>#${p.id_solicitud}</td>
                    <td>${p.usuario || '-'}</td>
                    <td><strong>$${formatNumber(p.monto_total)}</strong></td>
                    <td><span class="badge badge-info">${capitalize(p.metodo_pago)}</span></td>
                    <td>${formatFecha(p.fecha_pago)}</td>

                    <td>
                        <span class="badge badge-${
                            p.estado_pago === 'completado' ? 'success' : 
                            p.estado_pago === 'rechazado' ? 'danger' : 
                            'warning'
                        }">
                        ${capitalize(p.estado_pago)}
                        </span>
                    </td>

                    <td>
                        <button class="btn btn-info btn-sm" onclick="verDetallePago(${p.id_pago})">
                            <i class="fas fa-eye"></i>
                        </button>
                    </td>
                </tr>
            `).join('') 
            || `<tr><td colspan="8" class="empty-state"><i class="fas fa-inbox"></i><br>No hay pagos</td></tr>`;
        }

    } catch (err) {
        console.error('cargarPagos err', err);
        showToast('error','Error al cargar pagos');
    }
}

async function verUsuario(id) {
    try {
        const data = await fetchJSON(API_BASE + "usuario_detalle.php?id=" + id);

        if (!data.success) return showToast("error", data.message);

        const u = data.usuario;

        const modal = `
        <div class="modal active" id="modalVerUsuario">
            <div class="modal-content" style="max-width:600px;">
                <div class="modal-header">
                    <h2>👤 Usuario #${u.id_usuario}</h2>
                    <button class="modal-close" onclick="document.getElementById('modalVerUsuario').remove()">
                        <i class="fas fa-times"></i>
                    </button>
                </div>

                <table style="width:100%;font-size:15px;">
                    <tr><td><strong>Nombre:</strong></td><td>${u.nombre_completo}</td></tr>
                    <tr><td><strong>Email:</strong></td><td>${u.email}</td></tr>
                    <tr><td><strong>Teléfono:</strong></td><td>${u.telefono}</td></tr>
                    <tr><td><strong>Tipo Sangre:</strong></td><td>${u.tipo_sangre || '-'}</td></tr>
                    <tr><td><strong>Estado:</strong></td>
                        <td><span class="badge badge-${u.estado === 'activo'? 'success' : 'danger'}">${u.estado}</span></td>
                    </tr>
                    <tr><td><strong>Registro:</strong></td><td>${formatFecha(u.fecha_registro)}</td></tr>
                    <tr><td><strong>Último acceso:</strong></td><td>${u.ultima_conexion ? formatFecha(u.ultima_conexion) : 'Nunca'}</td></tr>
                </table>

                <div style="margin-top:25px;text-align:right;">
                    <button class="btn btn-warning" onclick="editarUsuario(${u.id_usuario})">
                        <i class="fas fa-edit"></i> Editar
                    </button>
                    <button class="btn btn-primary" onclick="document.getElementById('modalVerUsuario').remove()">
                        Cerrar
                    </button>
                </div>
            </div>
        </div>
        `;

        document.body.insertAdjacentHTML("beforeend", modal);

    } catch (e) {
        showToast("error", "Error al cargar usuario");
    }
}

async function editarUsuario(id) {
    try {
        const data = await fetchJSON(API_BASE + "usuario_detalle.php?id=" + id);

        if (!data.success) {
            showToast("error", data.message);
            return;
        }

        const u = data.usuario;

        const modal = `
        <div class="modal active" id="modalEditarUsuario">
            <div class="modal-content" style="max-width:600px;">
                <div class="modal-header">
                    <h2>✏ Editar Usuario #${u.id_usuario}</h2>
                    <button class="modal-close" onclick="document.getElementById('modalEditarUsuario').remove()">
                        <i class="fas fa-times"></i>
                    </button>
                </div>

                <form id="formEditarUsuario" onsubmit="guardarUsuario(event)">
                    <input type="hidden" name="id_usuario" value="${u.id_usuario}">

                    <label>Nombre</label>
                    <input class="form-control" name="nombre_completo" value="${u.nombre_completo || ''}">

                    <label>Email</label>
                    <input class="form-control" name="email" value="${u.email || ''}">

                    <label>Teléfono</label>
                    <input class="form-control" name="telefono" value="${u.telefono || ''}">

                    <label>Tipo Sangre</label>
                    <input class="form-control" name="tipo_sangre" value="${u.tipo_sangre || ''}">

                    <label>Estado</label>
                    <select class="form-control" name="estado">
                        <option value="activo" ${u.estado === 'activo' ? 'selected' : ''}>Activo</option>
                        <option value="inactivo" ${u.estado === 'inactivo' ? 'selected' : ''}>Inactivo</option>
                    </select>

                    <div style="margin-top:25px;text-align:right;">
                        <button class="btn btn-primary">Guardar</button>
                    </div>
                </form>

            </div>
        </div>
        `;

        document.body.insertAdjacentHTML("beforeend", modal);

    } catch (e) {
        showToast("error", "Error al cargar usuario");
    }
}

async function guardarUsuario(e) {
    e.preventDefault();

    const form = new FormData(e.target);
    const json = Object.fromEntries(form.entries());

    try {
        const res = await fetchJSON(API_BASE + "usuario_actualizar.php", {
            method: "POST",
            body: JSON.stringify(json)
        });

        if (res.success) {
            showToast("success", "Usuario actualizado");
            document.getElementById("modalEditarUsuario")?.remove();
            cargarUsuarios();
        } else {
            showToast("error", res.message || "Error al guardar");
        }

    } catch (err) {
        showToast("error", "Error inesperado");
    }
}

let usuariosFilters = { q:'', estado:'', fecha_from:'', fecha_to:'', limit:100, offset:0 };

function aplicarFiltroUsuarios() {
    usuariosFilters.q = document.getElementById('filter_q').value.trim();
    usuariosFilters.estado = document.getElementById('filter_estado').value;
    usuariosFilters.fecha_from = document.getElementById('filter_from').value;
    usuariosFilters.fecha_to = document.getElementById('filter_to').value;
    usuariosFilters.offset = 0;
    cargarUsuarios();
}

function resetFiltrosUsuarios() {
    document.getElementById('filter_q').value = '';
    document.getElementById('filter_estado').value = '';
    document.getElementById('filter_from').value = '';
    document.getElementById('filter_to').value = '';
    aplicarFiltroUsuarios();
}

async function cargarUsuarios() {
    try {
        const qs = new URLSearchParams(usuariosFilters).toString();
        const data = await fetchJSON(API_BASE + 'usuarios.php?' + qs);

        const tbody = document.getElementById('usuariosBody');
        if (!data.success) {
            tbody.innerHTML = `<tr><td colspan="7">Error: ${data.message || 'no se pudo cargar'}</td></tr>`;
            return;
        }

        if (!data.usuarios.length) {
            tbody.innerHTML = `<tr><td colspan="7" class="empty-state">No se encontraron usuarios</td></tr>`;
            return;
        }

        tbody.innerHTML = data.usuarios.map(u => `
            <tr>
                <td>${escapeHtml(u.nombre_completo)}</td>
                <td>${escapeHtml(u.email)}</td>
                <td>${escapeHtml(u.telefono)}</td>
                <td>${escapeHtml(u.tipo_sangre || '-')}</td>
                <td>${formatFecha(u.fecha_registro)}</td>
                <td>
                    <span class="badge badge-${u.estado === 'activo' ? 'success' : 'danger'}">${u.estado}</span>
                </td>
                <td>
                    <button class="btn btn-info btn-sm" onclick="verUsuario(${u.id_usuario})"><i class="fas fa-eye"></i></button>
                    <button class="btn btn-warning btn-sm" onclick="editarUsuario(${u.id_usuario})"><i class="fas fa-edit"></i></button>
                    <button class="btn btn-danger btn-sm" onclick="confirmEliminarUsuario(${u.id_usuario}, '${escapeJs(u.nombre_completo)}')"><i class="fas fa-trash"></i></button>
                    <button class="btn btn-secondary btn-sm" onclick="modalCambiarPassword(${u.id_usuario})"><i class="fas fa-key"></i></button>
                </td>
            </tr>
        `).join('');

    } catch (err) {
        console.error('cargarUsuarios err', err);
        document.getElementById('usuariosBody').innerHTML = `<tr><td colspan="7">Error inesperado</td></tr>`;
    }
}

function confirmEliminarUsuario(id, nombre) {
    const html = `
    <div class="modal active" onclick="if(event.target===this) this.remove()">
        <div class="modal-content" style="max-width:480px">
            <div class="modal-header">
                <h3>Eliminar usuario</h3>
                <button class="modal-close" onclick="this.closest('.modal').remove()"><i class="fas fa-times"></i></button>
            </div>
            <p>¿Deseas marcar a <strong>${escapeHtml(nombre)}</strong> como <em>inactivo</em> o eliminarlo completamente?</p>
            <div style="text-align:right;margin-top:18px;">
                <button class="btn btn-outline" onclick="this.closest('.modal').remove()">Cancelar</button>
                <button class="btn btn-danger" onclick="eliminarUsuario(${id}, false)">Marcar inactivo</button>
                <button class="btn btn-danger" onclick="eliminarUsuario(${id}, true)" style="margin-left:8px;">Eliminar físicamente</button>
            </div>
        </div>
    </div>`;
    document.body.insertAdjacentHTML('beforeend', html);
}

async function eliminarUsuario(id, force=false) {
    try {
        const resp = await fetch(API_BASE + 'usuario_eliminar.php', {
            method: 'POST',
            body: JSON.stringify({ id_usuario: id, force: !!force }),
            headers: { 'Content-Type': 'application/json' }
        });
        const data = await resp.json();
        showToast(data.success ? 'success' : 'error', data.message || 'Resultado');
        document.querySelectorAll('.modal.active').forEach(m=>m.remove());
        cargarUsuarios();
    } catch (err) {
        console.error('eliminarUsuario err', err);
        showToast('error','Error al eliminar');
    }
}

function modalCambiarPassword(id) {
    const html = `
    <div class="modal active" onclick="if(event.target===this) this.remove()">
        <div class="modal-content" style="max-width:480px">
            <div class="modal-header">
                <h3>Cambiar contraseña</h3>
                <button class="modal-close" onclick="this.closest('.modal').remove()"><i class="fas fa-times"></i></button>
            </div>

            <form id="formCambiarPass" onsubmit="guardarNuevaPassword(event, ${id})">
                <label>Nueva contraseña (mín 8 caracteres)</label>
                <input name="newpass" type="password" class="form-control" required minlength="8">

                <label style="margin-top:10px;">Confirmar contraseña</label>
                <input name="conf" type="password" class="form-control" required minlength="8">

                <div style="text-align:right;margin-top:18px;">
                    <button class="btn btn-outline" type="button" onclick="this.closest('.modal').remove()">Cancelar</button>
                    <button class="btn btn-primary">Guardar</button>
                </div>
            </form>
        </div>
    </div>`;
    document.body.insertAdjacentHTML('beforeend', html);
}

async function guardarNuevaPassword(e, id) {
    e.preventDefault();
    const form = e.target;
    const newpass = form.newpass.value.trim();
    const conf = form.conf.value.trim();

    if (newpass.length < 8) return showToast('error','La contraseña debe tener al menos 8 caracteres');
    if (newpass !== conf) return showToast('error','Las contraseñas no coinciden');

    try {
        const res = await fetch(API_BASE + 'usuario_cambiar_password.php', {
            method: 'POST',
            body: JSON.stringify({ id_usuario: id, new_password: newpass }),
            headers: { 'Content-Type': 'application/json' }
        });
        const data = await res.json();
        showToast(data.success ? 'success' : 'error', data.message || 'Resultado');
        document.querySelectorAll('.modal.active').forEach(m=>m.remove());
    } catch (err) {
        console.error('guardarNuevaPassword err', err);
        showToast('error','Error al cambiar contraseña');
    }
}

function escapeHtml(s){ if(!s) return ''; return String(s).replace(/[&<>"']/g, c=>({ '&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;' })[c]); }
function escapeJs(s){ return String(s||'').replace(/'/g,"\\'").replace(/"/g,'\\"'); }

async function toggleEstadoUsuario(id, activo) {
    if (!confirm('¿Confirmar cambio de estado?')) return;
    try {
        const data = await fetchJSON(API_BASE + 'usuario_toggle.php', { method:'POST', headers:{'Content-Type':'application/json'}, body: JSON.stringify({ id_usuario: id, activo: !activo }) });
        if (data.success) {
            showToast('success','Estado actualizado');
            cargarUsuarios();
        } else {
            showToast('error', data.message || 'Error al cambiar estado');
        }
    } catch (err) {
        console.error('toggleEstadoUsuario err', err);
        if (err.raw) console.error('raw:', err.raw);
        showToast('error','Error de conexión');
    }
}

async function toggleEstadoParamedico(id, activo) {
    if (!confirm('¿Confirmar cambio de estado?')) return;
    try {
        const data = await fetchJSON(API_BASE + 'paramedico_toggle.php', { 
            method:'POST', 
            headers:{'Content-Type':'application/json'}, 
            body: JSON.stringify({ id_paramedico: id, activo: !activo }) 
        });
        if (data.success) {
            showToast('success','Estado actualizado');
            cargarParamedicos();
            cargarListaParamedicos();
        } else {
            showToast('error', data.message || 'Error al cambiar estado');
        }
    } catch (err) {
        console.error('toggleEstadoParamedico err', err);
        if (err.raw) console.error('raw:', err.raw);
        showToast('error','Error de conexión');
    }
}

async function cambiarEstadoPago(id, estado) {
    const formData = new FormData();
    formData.append("id_pago", id);
    formData.append("estado", estado);

    const res = await fetch(API_BASE + "pago_estado.php", {
        method: "POST",
        body: formData
    });

    const data = await res.json();

    if (data.success) {
        showToast("success", "Pago actualizado");
        cargarPagos();
    } else {
        showToast("error", data.message);
    }
}

async function cargarParamedicos() {
    try {
        const data = await fetchJSON(API_BASE + 'paramedicos.php');
        const tbody = document.getElementById('paramedicosBody');
        if (data.success && Array.isArray(data.paramedicos)) {
            tbody.innerHTML = data.paramedicos.map(p => {
                const activo = p.estado === 'activo';
                const placa = p.ambulancia_placa || '<span style="color:#95a5a6">Sin asignar</span>';
                return `
                    <tr>
                        <td><strong>${p.nombre_completo}</strong></td>
                        <td>${p.cedula}</td>
                        <td>${p.telefono}</td>
                        <td>${p.email}</td>
                        <td>${p.numero_registro_profesional}</td>
                        <td>${placa}</td>
                        <td><span class="badge badge-${activo ? 'success' : 'danger'}">${activo ? 'Activo' : 'Inactivo'}</span></td>
                        <td>
                            <button class="btn btn-info btn-sm" onclick="editarParamedico(${p.id_paramedico})"><i class="fas fa-edit"></i></button>
                            <button class="btn btn-${activo ? 'warning' : 'success'} btn-sm" onclick="toggleEstadoParamedico(${p.id_paramedico}, ${activo})"><i class="fas fa-${activo ? 'ban' : 'check'}"></i></button>
                            <button class="btn btn-danger btn-sm" onclick="eliminarParamedico(${p.id_paramedico})"><i class="fas fa-trash"></i></button>
                        </td>
                    </tr>
                `;
            }).join('');
        } else {
            tbody.innerHTML = '<tr><td colspan="8" class="empty-state"><i class="fas fa-inbox"></i><br>No hay paramédicos</td></tr>';
        }
    } catch (err) {
        console.error('cargarParamedicos err', err);
        if (err.raw) console.error('raw:', err.raw);
        showToast('error','Error al cargar paramédicos');
    }
}

/* =========================
   UTILIDADES / MISC
   ========================= */
function getBadgeUrgencia(urgencia) {
    const badges = { critica:'danger', alta:'warning', media:'info', baja:'success' };
    return badges[urgencia] || 'info';
}
function getBadgeEstado(estado) {
    const badges = { completada:'success', en_camino:'info', asignada:'warning', cancelada:'danger', pendiente:'warning' };
    return badges[estado] || 'info';
}

function closeModal(id) { document.getElementById(id)?.classList.remove('active'); }

function logout() { if (confirm('¿Cerrar sesión?')) window.location.href = '../api/auth/logout.php'; }

window.onclick = function(e) { if (e.target.classList && e.target.classList.contains('modal')) e.target.classList.remove('active'); };

window.addEventListener('beforeunload', () => { if (updateInterval) clearInterval(updateInterval); Object.values(charts).forEach(c => c?.destroy?.()); });

/* =========================
   INICIALIZADOR: CARGAR TODO
   ========================= */
   function initDashboard() {
    cargarDashboard();
    cargarEstadisticas();
    cargarAmbulancias();
    cargarConductores();
    cargarParamedicos();
    cargarSolicitudes();
    cargarUsuarios();
}

</script>