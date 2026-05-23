<?php
require_once '../config/config.php';
require_once '../classes/Auth.php';
Auth::checkAccess(array('conductor'));
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>MedEmergency - Dashboard Conductor</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href='https://unpkg.com/leaflet@1.9.4/dist/leaflet.css' rel='stylesheet' />
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        :root {
            --primary: #e74c3c;
            --primary-dark: #c0392b;
            --success: #27ae60;
            --warning: #f39c12;
            --info: #3498db;
            --purple: #9b59b6;
            --dark: #2c3e50;
            --light: #ecf0f1;
            --white: #ffffff;
            --bg-light: #f7fbff;
            --text-light: #24303f;
            --shadow-sm: 0 2px 8px rgba(0,0,0,0.1);
            --shadow-md: 0 4px 16px rgba(0,0,0,0.15);
            --shadow-lg: 0 8px 32px rgba(0,0,0,0.2);
            --transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
        }

        body {
            font-family: "Segoe UI", -apple-system, BlinkMacSystemFont, Roboto, 'Helvetica Neue', Arial, sans-serif;
            background: linear-gradient(180deg, #f7fbff 0%, #f4f7fb 100%);
            color: var(--text-light);
            overflow-x: hidden;
            position: relative;
            -webkit-font-smoothing: antialiased;
            -moz-osx-font-smoothing: grayscale;
        }

        body::before {
            content: '';
            position: fixed;
            inset: 0;
            z-index: 0;
            pointer-events: none;
            background: 
                radial-gradient(circle at 15% 25%, rgba(231, 76, 60, 0.04), transparent 40%),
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
                radial-gradient(2px 2px at 20% 30%, rgba(231, 76, 60, 0.08), transparent),
                radial-gradient(2px 2px at 60% 70%, rgba(52, 152, 219, 0.06), transparent);
            background-size: 200px 200px, 150px 150px;
            animation: particlesFloat 30s linear infinite;
        }

        @keyframes particlesFloat {
            0% { background-position: 0 0, 0 0; }
            100% { background-position: 200px 200px, -150px 150px; }
        }

        .top-bar {
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            height: 70px;
            background: rgba(255, 255, 255, 0.85);
            backdrop-filter: blur(20px) saturate(180%);
            box-shadow: 0 4px 20px rgba(231, 76, 60, 0.08);
            border-bottom: 1px solid rgba(231, 76, 60, 0.1);
            z-index: 1000;
            display: flex;
            align-items: center;
            padding: 0 24px;
            animation: fadeInDown 0.6s ease;
        }

        @keyframes fadeInDown {
            0% { opacity: 0; transform: translateY(-20px); }
            100% { opacity: 1; transform: translateY(0); }
        }

        .top-bar-content {
            width: 100%;
            max-width: 1600px;
            margin: 0 auto;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .brand {
            display: flex;
            align-items: center;
            gap: 12px;
            font-size: 24px;
            font-weight: 700;
            color: var(--primary);
        }

        .brand-icon {
            width: 48px;
            height: 48px;
            background: linear-gradient(135deg, var(--primary), var(--primary-dark));
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: var(--white);
            font-size: 22px;
            box-shadow: 0 6px 20px rgba(231, 76, 60, 0.3);
            animation: logoFloat 3s ease-in-out infinite;
        }

        @keyframes logoFloat {
            0%, 100% { transform: translateY(0) rotate(0deg); }
            50% { transform: translateY(-5px) rotate(3deg); }
        }

        .top-bar-center {
            flex: 1;
            max-width: 600px;
            margin: 0 40px;
        }

        .status-card {
            background: linear-gradient(135deg, rgba(231, 76, 60, 0.95), rgba(192, 57, 43, 0.95));
            backdrop-filter: blur(10px);
            border-radius: 16px;
            padding: 12px 20px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            color: var(--white);
            box-shadow: 0 8px 24px rgba(231, 76, 60, 0.3);
            border: 1px solid rgba(255, 255, 255, 0.2);
        }

        .status-info {
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .status-badge {
            width: 10px;
            height: 10px;
            border-radius: 50%;
            background: #4ade80;
            box-shadow: 0 0 12px rgba(74, 222, 128, 0.6);
            animation: pulse-status 2s infinite;
        }

        @keyframes pulse-status {
            0%, 100% { transform: scale(1); opacity: 1; }
            50% { transform: scale(1.2); opacity: 0.8; }
        }

        .top-bar-actions {
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .availability-toggle {
            position: relative;
            width: 56px;
            height: 32px;
            background: #cbd5e1;
            border-radius: 16px;
            cursor: pointer;
            transition: var(--transition);
            display: inline-block;
        }

        .availability-toggle.active {
            background: var(--success);
        }

        .availability-toggle::after {
            content: '';
            position: absolute;
            width: 26px;
            height: 26px;
            background: var(--white);
            border-radius: 50%;
            top: 3px;
            left: 3px;
            transition: var(--transition);
            box-shadow: 0 2px 4px rgba(0,0,0,0.2);
        }

        .availability-toggle.active::after {
            left: 27px;
        }

        .mode-toggle, .notification-btn {
            position: relative;
            width: 44px;
            height: 44px;
            border-radius: 12px;
            background: rgba(231, 76, 60, 0.08);
            border: 1px solid rgba(231, 76, 60, 0.15);
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            transition: var(--transition);
        }

        .mode-toggle:hover, .notification-btn:hover {
            background: rgba(231, 76, 60, 0.12);
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(231, 76, 60, 0.15);
        }

        .notification-badge {
            position: absolute;
            top: -6px;
            right: -6px;
            background: var(--primary);
            color: var(--white);
            width: 20px;
            height: 20px;
            border-radius: 10px;
            font-size: 11px;
            font-weight: 700;
            display: none;
            align-items: center;
            justify-content: center;
            animation: bounce-in 0.5s;
            box-shadow: 0 2px 8px rgba(231, 76, 60, 0.4);
        }

        @keyframes bounce-in {
            0% { transform: scale(0); }
            50% { transform: scale(1.2); }
            100% { transform: scale(1); }
        }

        .user-menu {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 8px 16px;
            border-radius: 12px;
            background: rgba(231, 76, 60, 0.08);
            border: 1px solid rgba(231, 76, 60, 0.15);
            cursor: pointer;
            transition: var(--transition);
        }

        .user-menu:hover {
            background: rgba(231, 76, 60, 0.12);
            transform: translateY(-2px);
        }

        .user-avatar {
            width: 36px;
            height: 36px;
            border-radius: 50%;
            background: linear-gradient(135deg, var(--primary), var(--primary-dark));
            display: flex;
            align-items: center;
            justify-content: center;
            color: var(--white);
            font-weight: 700;
            box-shadow: 0 4px 12px rgba(231, 76, 60, 0.3);
        }

        .main-container {
            margin-top: 70px;
            height: calc(100vh - 70px);
            display: flex;
            position: relative;
            z-index: 1;
        }

        .sidebar {
            width: 400px;
            background: rgba(255, 255, 255, 0.9);
            backdrop-filter: blur(20px) saturate(180%);
            border-right: 1px solid rgba(231, 76, 60, 0.1);
            display: flex;
            flex-direction: column;
            overflow: hidden;
            transition: var(--transition);
            box-shadow: 4px 0 24px rgba(231, 76, 60, 0.08);
            animation: slideInLeft 0.6s cubic-bezier(0.34, 1.56, 0.64, 1);
        }

        @keyframes slideInLeft {
            0% { opacity: 0; transform: translateX(-40px); }
            100% { opacity: 1; transform: translateX(0); }
        }

        .sidebar-header {
            padding: 20px;
            border-bottom: 1px solid rgba(231, 76, 60, 0.1);
            display: flex;
            justify-content: space-between;
            align-items: center;
            background: linear-gradient(135deg, rgba(231, 76, 60, 0.05), rgba(52, 152, 219, 0.05));
        }

        .sidebar-title {
            font-size: 18px;
            font-weight: 700;
            color: var(--dark);
        }

        .requests-container {
            flex: 1;
            overflow-y: auto;
            padding: 16px;
        }

        .request-card {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
            border: 2px solid rgba(231, 76, 60, 0.1);
            border-radius: 16px;
            padding: 20px;
            margin-bottom: 12px;
            cursor: pointer;
            transition: var(--transition);
            position: relative;
            overflow: hidden;
            box-shadow: 0 4px 16px rgba(231, 76, 60, 0.08);
        }

        .request-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 4px;
            height: 100%;
            background: linear-gradient(135deg, var(--primary), var(--primary-dark));
            transition: var(--transition);
        }

        .request-card:hover {
            border-color: var(--primary);
            box-shadow: 0 8px 32px rgba(231, 76, 60, 0.15);
            transform: translateX(4px);
        }

        .request-card.active {
            border-color: var(--primary);
            background: linear-gradient(135deg, rgba(255, 245, 245, 0.95), rgba(255, 255, 255, 0.95));
            box-shadow: 0 8px 32px rgba(231, 76, 60, 0.2);
        }

        .request-card.new {
            animation: new-request 1s;
        }

        @keyframes new-request {
            0%, 100% { transform: translateX(0); }
            25% { transform: translateX(-8px); }
            75% { transform: translateX(8px); }
        }

        .request-header {
            display: flex;
            justify-content: space-between;
            align-items: start;
            margin-bottom: 12px;
        }

        .patient-name {
            font-size: 16px;
            font-weight: 700;
            color: var(--dark);
        }

        .urgency-badge {
            padding: 6px 12px;
            border-radius: 20px;
            font-size: 11px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .urgency-critica {
            background: #fee;
            color: #dc2626;
        }

        .urgency-alta {
            background: #fef3c7;
            color: #d97706;
        }

        .urgency-media {
            background: #d1fae5;
            color: #059669;
        }

        .request-info {
            display: flex;
            flex-direction: column;
            gap: 8px;
            font-size: 14px;
            color: #64748b;
        }

        .info-row {
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .info-icon {
            width: 32px;
            height: 32px;
            border-radius: 8px;
            background: rgba(231, 76, 60, 0.1);
            display: flex;
            align-items: center;
            justify-content: center;
            color: var(--primary);
        }

        .empty-state {
            text-align: center;
            padding: 60px 20px;
            color: #94a3b8;
        }

        .empty-icon {
            font-size: 64px;
            margin-bottom: 16px;
            opacity: 0.3;
        }

        .map-container {
            flex: 1;
            position: relative;
            background: #f1f5f9;
        }

        #map {
            width: 100%;
            height: 100%;
            z-index: 0;
        }

        .info-panel {
            position: absolute;
            top: 20px;
            left: 20px;
            right: 20px;
            background: rgba(255, 255, 255, 0.98);
            backdrop-filter: blur(20px);
            border-radius: 20px;
            padding: 24px;
            box-shadow: 0 20px 60px rgba(231, 76, 60, 0.15);
            max-width: 500px;
            display: none;
            animation: slide-down 0.4s ease;
            z-index: 2000;
            pointer-events: auto;
            border: 1px solid rgba(231, 76, 60, 0.15);
        }

        @keyframes slide-down {
            from {
                opacity: 0;
                transform: translateY(-20px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .info-panel.active {
            display: block;
        }

        .panel-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
        }

        .panel-title {
            font-size: 20px;
            font-weight: 700;
            color: var(--dark);
        }

        .panel-close {
            width: 32px;
            height: 32px;
            border-radius: 8px;
            background: rgba(231, 76, 60, 0.1);
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            transition: var(--transition);
            color: var(--primary);
        }

        .panel-close:hover {
            background: rgba(231, 76, 60, 0.15);
            transform: rotate(90deg);
        }

        .detail-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 16px;
            margin-bottom: 20px;
        }

        .detail-item {
            display: flex;
            flex-direction: column;
            gap: 4px;
        }

        .detail-label {
            font-size: 12px;
            color: #64748b;
            text-transform: uppercase;
            font-weight: 600;
            letter-spacing: 0.5px;
        }

        .detail-value {
            font-size: 14px;
            color: var(--dark);
            font-weight: 600;
        }

        .action-panel {
            position: absolute;
            bottom: 20px;
            left: 20px;
            right: 20px;
            background: rgba(255, 255, 255, 0.98);
            backdrop-filter: blur(20px);
            border-radius: 20px;
            padding: 20px;
            box-shadow: 0 20px 60px rgba(231, 76, 60, 0.15);
            display: none;
            animation: slide-up 0.4s ease;
            z-index: 2000;
            pointer-events: auto;
            border: 1px solid rgba(231, 76, 60, 0.15);
        }

        @keyframes slide-up {
            from {
                opacity: 0;
                transform: translateY(20px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .action-panel.active {
            display: block;
        }

        .workflow-steps {
            display: flex;
            gap: 12px;
            margin-bottom: 20px;
            overflow-x: auto;
            padding-bottom: 8px;
        }

        .workflow-step {
            flex: 1;
            min-width: 140px;
            padding: 16px;
            border-radius: 12px;
            background: rgba(231, 76, 60, 0.05);
            border: 2px solid rgba(231, 76, 60, 0.1);
            text-align: center;
            transition: var(--transition);
        }

        .workflow-step.completed {
            background: #d1fae5;
            border-color: var(--success);
        }

        .workflow-step.active {
            background: linear-gradient(135deg, var(--primary), var(--primary-dark));
            border-color: var(--primary);
            color: var(--white);
            box-shadow: 0 8px 24px rgba(231, 76, 60, 0.3);
        }

        .workflow-step.disabled {
            opacity: 0.5;
        }

        .step-icon {
            font-size: 24px;
            margin-bottom: 8px;
        }

        .step-label {
            font-size: 12px;
            font-weight: 600;
            text-transform: uppercase;
        }

        .action-button {
            width: 100%;
            padding: 18px;
            border: none;
            border-radius: 12px;
            font-size: 16px;
            font-weight: 700;
            cursor: pointer;
            transition: var(--transition);
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 12px;
            position: relative;
            overflow: hidden;
        }

        .action-button::before {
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

        .action-button:hover::before {
            width: 300px;
            height: 300px;
        }

        .action-button:disabled {
            opacity: 0.5;
            cursor: not-allowed;
        }

        .action-button:not(:disabled):hover {
            transform: translateY(-2px);
            box-shadow: 0 12px 40px rgba(231, 76, 60, 0.3);
        }

        .btn-accept {
            background: linear-gradient(135deg, var(--success), #229954);
            color: var(--white);
            box-shadow: 0 8px 24px rgba(39, 174, 96, 0.3);
        }

        .btn-route {
            background: linear-gradient(135deg, var(--info), #2874a6);
            color: var(--white);
            box-shadow: 0 8px 24px rgba(52, 152, 219, 0.3);
        }

        .btn-arrived {
            background: linear-gradient(135deg, var(--warning), #d68910);
            color: var(--white);
            box-shadow: 0 8px 24px rgba(243, 156, 18, 0.3);
        }

        .btn-transport {
            background: linear-gradient(135deg, var(--purple), #7d3c98);
            color: var(--white);
            box-shadow: 0 8px 24px rgba(155, 89, 182, 0.3);
        }

        .btn-complete {
            background: linear-gradient(135deg, #4ade80, #22c55e);
            color: var(--white);
            box-shadow: 0 8px 24px rgba(74, 222, 128, 0.3);
        }

        .toast-container {
            position: fixed;
            top: 90px;
            right: 20px;
            z-index: 9999;
            display: flex;
            flex-direction: column;
            gap: 12px;
        }

        .toast {
            background: rgba(255, 255, 255, 0.98);
            backdrop-filter: blur(20px);
            border-radius: 16px;
            padding: 20px;
            box-shadow: 0 12px 40px rgba(231, 76, 60, 0.2);
            min-width: 320px;
            max-width: 400px;
            display: flex;
            gap: 16px;
            animation: toast-in 0.4s ease;
            border-left: 4px solid var(--primary);
            color: var(--dark);
        }

        @keyframes toast-in {
            from {
                opacity: 0;
                transform: translateX(400px);
            }
            to {
                opacity: 1;
                transform: translateX(0);
            }
        }

        @keyframes toast-out {
            from {
                opacity: 1;
                transform: translateX(0);
            }
            to {
                opacity: 0;
                transform: translateX(400px);
            }
        }

        .toast.success {
            border-left-color: var(--success);
        }

        .toast.error {
            border-left-color: var(--primary);
        }

        .toast.warning {
            border-left-color: var(--warning);
        }

        .toast-icon {
            width: 48px;
            height: 48px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 24px;
            flex-shrink: 0;
        }

        .toast.success .toast-icon {
            background: #d1fae5;
            color: var(--success);
        }

        .toast.error .toast-icon {
            background: #fee2e2;
            color: var(--primary);
        }

        .toast.warning .toast-icon {
            background: #fef3c7;
            color: var(--warning);
        }

        .toast.info .toast-icon {
            background: #dbeafe;
            color: var(--info);
        }

        .toast-content {
            flex: 1;
        }

        .toast-title {
            font-size: 15px;
            font-weight: 700;
            color: var(--dark);
            margin-bottom: 4px;
        }

        .toast-message {
            font-size: 13px;
            color: #64748b;
            line-height: 1.5;
        }

        body.dark {
            --dark: #ecf0f1;
            --light: #2c3e50;
            --white: #1f2937;
            --text-light: #e6eef9;
            background: linear-gradient(180deg, #071022 0%, #0b3f59 50%, #071022 100%);
            color: var(--dark);
        }

        body.dark .top-bar {
            background: rgba(15, 23, 36, 0.95);
            border-bottom-color: rgba(241, 245, 249, 0.1);
        }

        body.dark .sidebar {
            background: rgba(15, 23, 36, 0.95);
            border-right-color: rgba(241, 245, 249, 0.1);
        }

        body.dark .request-card {
            background: rgba(15, 23, 36, 0.95);
            border-color: rgba(241, 245, 249, 0.1);
            color: var(--dark);
        }

        body.dark .request-card.active {
            background: rgba(18, 32, 50, 0.95);
        }

        body.dark .info-icon {
            background: rgba(241, 245, 249, 0.1);
        }

        body.dark .workflow-step {
            background: rgba(15, 23, 36, 0.95);
            border-color: rgba(241, 245, 249, 0.1);
            color: var(--dark);
        }

        body.dark .toast,
        body.dark .info-panel,
        body.dark .action-panel {
            background: rgba(15, 23, 36, 0.98);
            color: var(--dark);
            border-color: rgba(241, 245, 249, 0.1);
        }

        body.dark .mode-toggle,
        body.dark .notification-btn,
        body.dark .user-menu {
            background: rgba(241, 245, 249, 0.1);
            border-color: rgba(241, 245, 249, 0.15);
        }

        body.dark .panel-close {
            background: rgba(241, 245, 249, 0.1);
        }

        @media (max-width: 1024px) {
            .sidebar {
                position: fixed;
                left: -400px;
                top: 70px;
                height: calc(100vh - 70px);
                z-index: 999;
            }

            .sidebar.open {
                left: 0;
            }

            .top-bar-center {
                display: none;
            }
        }

        @media (max-width: 768px) {
            .top-bar {
                padding: 0 16px;
            }

            .brand {
                font-size: 20px;
            }

            .user-menu span {
                display: none;
            }

            .info-panel,
            .action-panel {
                left: 16px;
                right: 16px;
            }
        }

        ::-webkit-scrollbar {
            width: 8px;
            height: 8px;
        }

        ::-webkit-scrollbar-track {
            background: rgba(231, 76, 60, 0.05);
        }

        ::-webkit-scrollbar-thumb {
            background: rgba(231, 76, 60, 0.2);
            border-radius: 4px;
        }

        ::-webkit-scrollbar-thumb:hover {
            background: rgba(231, 76, 60, 0.3);
        }
    </style>
</head>
<body>
    <div class="top-bar">
        <div class="top-bar-content">
            <div class="brand">
                <div class="brand-icon">
                    <i class="fas fa-ambulance"></i>
                </div>
                <span>MedEmergency</span>
            </div>

            <div class="top-bar-center">
                <div class="status-card">
                    <div class="status-info">
                        <div class="status-badge"></div>
                        <div>
                            <div style="font-size: 14px; font-weight: 600;">En línea</div>
                            <div style="font-size: 12px; opacity: 0.9;">Ambulancia #<?php echo $_SESSION['ambulancia_id'] ?? 'N/A'; ?></div>
                        </div>
                    </div>
                    <div style="font-size: 12px; opacity: 0.9;" id="currentTime"></div>
                </div>
            </div>

            <div class="top-bar-actions">
                <div class="availability-toggle active" id="availabilityToggle" onclick="toggleAvailability()" title="Disponibilidad"></div>

                <div class="mode-toggle" id="modeToggle" onclick="toggleDarkMode()" title="Modo claro/oscuro">
                    <i id="modeIcon" class="fas fa-moon"></i>
                </div>
                
                <div class="notification-btn" title="Notificaciones" onclick="openNotifications()">
                    <i class="fas fa-bell"></i>
                    <div class="notification-badge" id="notificationBadge">0</div>
                </div>

                <div class="user-menu" onclick="showUserMenu()">
                    <div class="user-avatar">
                        <?php echo strtoupper(substr($_SESSION['user_name'], 0, 1)); ?>
                    </div>
                    <span style="font-weight: 600;"><?php echo htmlspecialchars($_SESSION['user_name']); ?></span>
                    <i class="fas fa-chevron-down"></i>
                </div>
            </div>
        </div>
    </div>

    <div class="main-container">
        <div class="sidebar" id="sidebar">
            <div class="sidebar-header">
                <div>
                    <div class="sidebar-title">Solicitudes Activas</div>
                    <div style="font-size: 12px; color: #64748b; margin-top: 4px;" id="lastUpdate">
                        Actualizando...
                    </div>
                </div>
            </div>

            <div class="requests-container" id="requestsContainer">
                <div class="empty-state">
                    <div class="empty-icon">
                        <i class="fas fa-inbox"></i>
                    </div>
                    <div style="font-size: 16px; font-weight: 600; margin-bottom: 8px;">
                        No hay solicitudes activas
                    </div>
                    <div style="font-size: 14px;">
                        Asegúrate de estar disponible para recibir nuevas solicitudes
                    </div>
                </div>
            </div>
        </div>

        <div class="map-container">
            <div id="map"></div>

            <div class="info-panel" id="infoPanel" aria-hidden="true">
                <div class="panel-header">
                    <div class="panel-title">
                        <i class="fas fa-user-injured"></i> Detalles de la Emergencia
                    </div>
                    <div class="panel-close" onclick="closeInfoPanel()" title="Cerrar">
                        <i class="fas fa-times"></i>
                    </div>
                </div>

                <div class="detail-grid">
                    <div class="detail-item">
                        <div class="detail-label">Paciente</div>
                        <div class="detail-value" id="detailPatientName">-</div>
                    </div>
                    <div class="detail-item">
                        <div class="detail-label">Edad</div>
                        <div class="detail-value" id="detailPatientAge">-</div>
                    </div>
                    <div class="detail-item">
                        <div class="detail-label">Tipo de Emergencia</div>
                        <div class="detail-value" id="detailEmergencyType">-</div>
                    </div>
                    <div class="detail-item">
                        <div class="detail-label">Nivel de Urgencia</div>
                        <div class="detail-value" id="detailUrgencyLevel">-</div>
                    </div>
                    <div class="detail-item" style="grid-column: 1 / -1;">
                        <div class="detail-label">Ubicación de Recogida</div>
                        <div class="detail-value" id="detailPickupAddress">-</div>
                    </div>
                    <div class="detail-item" style="grid-column: 1 / -1;">
                        <div class="detail-label">Destino</div>
                        <div class="detail-value" id="detailDestination">-</div>
                    </div>
                    <div class="detail-item">
                        <div class="detail-label">Contacto</div>
                        <div class="detail-value" id="detailContact">-</div>
                    </div>
                    <div class="detail-item">
                        <div class="detail-label">Distancia</div>
                        <div class="detail-value" id="detailDistance">-</div>
                    </div>
                </div>
            </div>

            <div class="action-panel" id="actionPanel" aria-hidden="true">
                <div class="workflow-steps" id="workflowSteps">
                    <div class="workflow-step active" data-step="accept">
                        <div class="step-icon"><i class="fas fa-check-circle"></i></div>
                        <div class="step-label">Aceptar</div>
                    </div>
                    <div class="workflow-step disabled" data-step="route">
                        <div class="step-icon"><i class="fas fa-route"></i></div>
                        <div class="step-label">En Camino</div>
                    </div>
                    <div class="workflow-step disabled" data-step="arrived">
                        <div class="step-icon"><i class="fas fa-map-marker-alt"></i></div>
                        <div class="step-label">Llegada</div>
                    </div>
                    <div class="workflow-step disabled" data-step="transport">
                        <div class="step-icon"><i class="fas fa-ambulance"></i></div>
                        <div class="step-label">Traslado</div>
                    </div>
                    <div class="workflow-step disabled" data-step="complete">
                        <div class="step-icon"><i class="fas fa-flag-checkered"></i></div>
                        <div class="step-label">Completar</div>
                    </div>
                </div>

                <button class="action-button btn-accept" id="actionButton" onclick="handleAction()">
                    <i class="fas fa-check-circle"></i>
                    <span>Aceptar Solicitud</span>
                </button>
            </div>
        </div>
    </div>

    <div class="toast-container" id="toastContainer"></div>

    <script src='https://unpkg.com/leaflet@1.9.4/dist/leaflet.js'></script>
    <script>
        const CONFIG = {
            updateInterval: 3000,
            conductorId: '<?php echo $_SESSION['user_id']; ?>',
            ambulanciaId: '<?php echo $_SESSION['ambulancia_id'] ?? 'N/A'; ?>',
            apiBase: '../api/conductor/'
        };

        const AppState = {
            currentLocation: { lat: 10.9878, lng: -74.7889 },
            currentRequest: null,
            requests: [],
            newRequests: new Set(),
            map: null,
            markers: { ambulance: null, patient: null, destination: null },
            routeLine: null,
            watchId: null,
            updateTimer: null,
            isAvailable: true
        };

        const WorkflowStates = {
            'buscando_ambulancia': { step: 'accept', nextState: 'aceptada', buttonText: 'Aceptar Solicitud', buttonClass: 'btn-accept', icon: 'fa-check-circle' },
            'asignada': { step: 'accept', nextState: 'aceptada', buttonText: 'Aceptar Solicitud', buttonClass: 'btn-accept', icon: 'fa-check-circle' },
            'aceptada': { step: 'route', nextState: 'en_camino', buttonText: 'Iniciar Ruta', buttonClass: 'btn-route', icon: 'fa-route' },
            'en_camino': { step: 'arrived', nextState: 'en_ubicacion', buttonText: 'He Llegado', buttonClass: 'btn-arrived', icon: 'fa-map-marker-alt' },
            'en_ubicacion': { step: 'transport', nextState: 'en_traslado', buttonText: 'Iniciar Traslado', buttonClass: 'btn-transport', icon: 'fa-ambulance' },
            'paciente_abordado': { step: 'transport', nextState: 'en_traslado', buttonText: 'Iniciar Traslado', buttonClass: 'btn-transport', icon: 'fa-ambulance' },
            'en_traslado': { step: 'complete', nextState: 'completada', buttonText: 'Completar Servicio', buttonClass: 'btn-complete', icon: 'fa-flag-checkered' },
            'llegada_destino': { step: 'complete', nextState: 'completada', buttonText: 'Completar Servicio', buttonClass: 'btn-complete', icon: 'fa-flag-checkered' }
        };

        let lightTiles = 'https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png';
        let darkTiles = 'https://{s}.basemaps.cartocdn.com/dark_all/{z}/{x}/{y}{r}.png';
        let currentTileLayer;

        window.addEventListener('load', initializeApp);

        async function initializeApp() {
            console.log('🚀 Dashboard Premium Iniciado');
            initMap();
            initGeolocation();
            restoreDarkMode();
            updateClock();
            await loadRequests();
            AppState.updateTimer = setInterval(loadRequests, CONFIG.updateInterval);
            setInterval(updateClock, 1000);
        }

        function initMap() {
            AppState.map = L.map('map', { zoomControl: false })
                .setView([AppState.currentLocation.lat, AppState.currentLocation.lng], 13);

            const isDark = document.body.classList.contains('dark');

            currentTileLayer = L.tileLayer(isDark ? darkTiles : lightTiles, {
                attribution: '© OpenStreetMap',
                maxZoom: 19
            });

            currentTileLayer.addTo(AppState.map);
            L.control.zoom({ position: 'bottomright' }).addTo(AppState.map);
        }

        function initGeolocation() {
            if (!navigator.geolocation) {
                showToast('error', 'GPS no disponible', 'Tu dispositivo no soporta geolocalización');
                return;
            }
            AppState.watchId = navigator.geolocation.watchPosition(
                position => {
                    AppState.currentLocation = {
                        lat: position.coords.latitude,
                        lng: position.coords.longitude
                    };
                    updateAmbulanceMarker();
                    if (AppState.currentRequest) {
                        sendLocationUpdate(position.coords);
                    }
                },
                error => {
                    console.error('GPS Error:', error);
                },
                { enableHighAccuracy: true, timeout: 5000, maximumAge: 0 }
            );
        }

        function updateAmbulanceMarker() {
            if (AppState.markers.ambulance) {
                AppState.markers.ambulance.setLatLng([AppState.currentLocation.lat, AppState.currentLocation.lng]);
            } else {
                const icon = L.divIcon({
                    html: '<div style="width:48px;height:48px;background:linear-gradient(135deg,#e74c3c,#c0392b);border-radius:50%;display:flex;align-items:center;justify-content:center;color:white;font-size:24px;box-shadow:0 8px 24px rgba(231,76,60,0.4);border:3px solid white"><i class="fas fa-ambulance"></i></div>',
                    className: 'ambulance-marker',
                    iconSize: [48, 48],
                    iconAnchor: [24, 24]
                });
                AppState.markers.ambulance = L.marker([AppState.currentLocation.lat, AppState.currentLocation.lng], { icon }).addTo(AppState.map);
            }
        }

        async function sendLocationUpdate(coords) {
            if (!AppState.currentRequest) return;
            try {
                await fetch(CONFIG.apiBase + 'actualizar_ubicacion.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({
                        id_solicitud: AppState.currentRequest.id_solicitud,
                        latitud: coords.latitude,
                        longitud: coords.longitude,
                        velocidad: coords.speed || 0,
                        rumbo: coords.heading || 0
                    })
                });
            } catch (error) {
                console.error('Error enviando ubicación:', error);
            }
        }

        async function loadRequests() {
            try {
                const response = await fetch(CONFIG.apiBase + 'solicitudes_activas.php', {
                    method: 'GET',
                    headers: { 'Accept': 'application/json', 'Cache-Control': 'no-cache' }
                });
                if (!response.ok) throw new Error(`HTTP ${response.status}`);
                const data = await response.json();

                if (data.success && data.solicitudes && data.solicitudes.length > 0) {
                    const prevIds = new Set(AppState.requests.map(r => r.id_solicitud));
                    data.solicitudes.forEach(req => {
                        if (!prevIds.has(req.id_solicitud)) {
                            AppState.newRequests.add(req.id_solicitud);
                            showNewRequestNotification(req);
                        }
                    });
                    AppState.requests = data.solicitudes;
                } else {
                    AppState.requests = [];
                }
                renderRequests();
                updateLastUpdateTime();
            } catch (error) {
                console.error('Error cargando solicitudes:', error);
            }
        }

        function renderRequests() {
            const container = document.getElementById('requestsContainer');
            if (!AppState.requests || AppState.requests.length === 0) {
                container.innerHTML = '<div class="empty-state"><div class="empty-icon"><i class="fas fa-inbox"></i></div><div style="font-size:16px;font-weight:600;margin-bottom:8px">No hay solicitudes activas</div><div style="font-size:14px">Asegúrate de estar disponible</div></div>';
                return;
            }
            container.innerHTML = AppState.requests.map(req => {
                const isActive = AppState.currentRequest && AppState.currentRequest.id_solicitud === req.id_solicitud;
                const isNew = AppState.newRequests.has(req.id_solicitud);
                const safeDireccion = truncateText(req.direccion_recogida || '-', 40);
                const safeDestino = truncateText(req.destino || '-', 40);
                const urgencyClass = req.nivel_urgencia ? `urgency-${req.nivel_urgencia}` : 'urgency-media';
                return `
                    <div class="request-card ${isActive ? 'active' : ''} ${isNew ? 'new' : ''}" onclick="selectRequest('${escapeJs(req.id_solicitud)}')">
                        <div class="request-header">
                            <div class="patient-name"><i class="fas fa-user-injured"></i> ${escapeHtml(req.nombre_paciente || 'Paciente')}</div>
                            <div class="urgency-badge ${urgencyClass}">${escapeHtml((req.nivel_urgencia || '').toUpperCase())}</div>
                        </div>
                        <div class="request-info">
                            <div class="info-row"><div class="info-icon"><i class="fas fa-heartbeat"></i></div><div>${escapeHtml(req.tipo_emergencia || '-')}</div></div>
                            <div class="info-row"><div class="info-icon"><i class="fas fa-map-marker-alt"></i></div><div>${escapeHtml(safeDireccion)}</div></div>
                            <div class="info-row"><div class="info-icon"><i class="fas fa-hospital"></i></div><div>${escapeHtml(safeDestino)}</div></div>
                            <div style="margin-top:12px;padding-top:12px;border-top:1px solid rgba(231,76,60,0.1);display:flex;justify-content:space-between;font-size:12px;color:#64748b">
                                <span><i class="fas fa-clock"></i> ${escapeHtml(req.estado || '')}</span>
                                ${isNew ? '<span style="color:#e74c3c;font-weight:600"><i class="fas fa-star"></i> NUEVA</span>' : ''}
                            </div>
                        </div>
                    </div>
                `;
            }).join('');
        }

        function escapeHtml(str) {
            if (str === null || str === undefined) return '';
            return String(str)
                .replace(/&/g, '&amp;')
                .replace(/</g, '&lt;')
                .replace(/>/g, '&gt;')
                .replace(/"/g, '&quot;')
                .replace(/'/g, '&#39;');
        }

        function escapeJs(value) {
            if (value === null || value === undefined) return '';
            return String(value).replace(/'/g, "\\'");
        }

        function selectRequest(requestId) {
            const request = AppState.requests.find(r => String(r.id_solicitud) === String(requestId));
            if (!request) return;
            AppState.newRequests.delete(request.id_solicitud);

            AppState.currentRequest = request;
            renderRequests();
            showInfoPanel(request);
            showActionPanel(request);
            updateMapRoute(request);
            showToast('info', 'Solicitud seleccionada', `Paciente: ${request.nombre_paciente}`);
        }

        function showInfoPanel(req) {
            document.getElementById('detailPatientName').textContent = req.nombre_paciente || '-';
            document.getElementById('detailPatientAge').textContent = req.edad_paciente ? `${req.edad_paciente} años` : '-';
            document.getElementById('detailEmergencyType').textContent = req.tipo_emergencia || '-';
            document.getElementById('detailUrgencyLevel').innerHTML = `<span class="urgency-badge urgency-${req.nivel_urgencia}">${(req.nivel_urgencia || '').toUpperCase()}</span>`;
            document.getElementById('detailPickupAddress').textContent = req.direccion_recogida || '-';
            document.getElementById('detailDestination').textContent = req.destino || '-';
            document.getElementById('detailContact').textContent = req.usuario_telefono || 'No disponible';
            const distance = calculateDistance(AppState.currentLocation.lat, AppState.currentLocation.lng, Number(req.latitud_recogida) || 0, Number(req.longitud_recogida) || 0);
            document.getElementById('detailDistance').textContent = isFinite(distance) ? `${distance.toFixed(2)} km` : '-';
            document.getElementById('infoPanel').classList.add('active');
            document.getElementById('infoPanel').setAttribute('aria-hidden', 'false');
        }

        function closeInfoPanel() {
            document.getElementById('infoPanel').classList.remove('active');
            document.getElementById('infoPanel').setAttribute('aria-hidden', 'true');
        }

        function showActionPanel(req) {
            const workflow = WorkflowStates[req.estado];
            if (!workflow) {
                updateWorkflowSteps('accept');
                const button = document.getElementById('actionButton');
                button.className = `action-button btn-accept`;
                button.innerHTML = `<i class="fas fa-check-circle"></i><span>Aceptar Solicitud</span>`;
                button.disabled = false;
                document.getElementById('actionPanel').classList.add('active');
                document.getElementById('actionPanel').setAttribute('aria-hidden', 'false');
                return;
            }
            updateWorkflowSteps(workflow.step);
            const button = document.getElementById('actionButton');
            button.className = `action-button ${workflow.buttonClass}`;
            button.innerHTML = `<i class="fas ${workflow.icon}"></i><span>${workflow.buttonText}</span>`;
            button.disabled = false;
            document.getElementById('actionPanel').classList.add('active');
            document.getElementById('actionPanel').setAttribute('aria-hidden', 'false');
        }

        function updateWorkflowSteps(currentStep) {
            const steps = ['accept', 'route', 'arrived', 'transport', 'complete'];
            const currentIndex = steps.indexOf(currentStep);
            steps.forEach((step, index) => {
                const el = document.querySelector(`[data-step="${step}"]`);
                if (!el) return;
                el.classList.remove('active', 'completed', 'disabled');
                if (index < currentIndex) el.classList.add('completed');
                else if (index === currentIndex) el.classList.add('active');
                else el.classList.add('disabled');
            });
        }

        async function handleAction() {
            if (!AppState.currentRequest) return;
            const workflow = WorkflowStates[AppState.currentRequest.estado];
            const actionWorkflow = workflow || { nextState: 'aceptada', buttonText: 'Aceptar Solicitud', buttonClass: 'btn-accept' };
            const button = document.getElementById('actionButton');
            const originalHTML = button.innerHTML;
            button.disabled = true;
            button.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Procesando...';
            try {
                let success;
                if (actionWorkflow.nextState === 'aceptada') {
                    success = await acceptRequest();
                } else {
                    success = await updateRequestState(actionWorkflow.nextState);
                }
                if (success) {
                    AppState.currentRequest.estado = actionWorkflow.nextState;
                    if (actionWorkflow.nextState === 'completada') {
                        completeRequest();
                    } else {
                        showActionPanel(AppState.currentRequest);
                    }
                    await loadRequests();
                } else {
                    button.disabled = false;
                    button.innerHTML = originalHTML;
                }
            } catch (error) {
                console.error('Error:', error);
                showToast('error', 'Error', 'No se pudo procesar la acción');
                button.disabled = false;
                button.innerHTML = originalHTML;
            }
        }

        async function acceptRequest() {
            try {
                const response = await fetch(CONFIG.apiBase + 'aceptar_solicitud.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ id_solicitud: AppState.currentRequest.id_solicitud })
                });
                const data = await response.json();
                if (data.success) {
                    showToast('success', '¡Solicitud Aceptada!', 'Puedes comenzar el traslado');
                    return true;
                } else {
                    showToast('error', 'Error', data.message || 'No se pudo aceptar');
                    return false;
                }
            } catch (error) {
                console.error('acceptRequest error', error);
                showToast('error', 'Error', 'Error comunicándose con el servidor');
                return false;
            }
        }

        async function updateRequestState(newState) {
            try {
                const response = await fetch(CONFIG.apiBase + 'actualizar_estado.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ id_solicitud: AppState.currentRequest.id_solicitud, estado: newState })
                });
                const data = await response.json();
                if (data.success) {
                    showToast('success', 'Estado actualizado', `Ahora estás: ${newState}`);
                    return true;
                } else {
                    showToast('error', 'Error', data.message || 'No se pudo actualizar');
                    return false;
                }
            } catch (error) {
                console.error('updateRequestState error', error);
                showToast('error', 'Error', 'Error comunicándose con el servidor');
                return false;
            }
        }

        function completeRequest() {
            showToast('success', '¡Servicio Completado!', 'Excelente trabajo');
            AppState.currentRequest = null;
            document.getElementById('infoPanel').classList.remove('active');
            document.getElementById('actionPanel').classList.remove('active');
            document.getElementById('infoPanel').setAttribute('aria-hidden', 'true');
            document.getElementById('actionPanel').setAttribute('aria-hidden', 'true');
            clearMapMarkers();
            renderRequests();
        }

        function updateMapRoute(req) {
            clearMapMarkers();
            const patientIcon = L.divIcon({
                html: '<div style="width:44px;height:44px;background:linear-gradient(135deg,#3498db,#2874a6);border-radius:50%;display:flex;align-items:center;justify-content:center;color:white;font-size:20px;box-shadow:0 8px 24px rgba(52,152,219,0.4);border:3px solid white"><i class="fas fa-user-injured"></i></div>',
                className: 'patient-marker',
                iconSize: [44, 44],
                iconAnchor: [22, 22]
            });
            const latP = Number(req.latitud_recogida) || AppState.currentLocation.lat;
            const lngP = Number(req.longitud_recogida) || AppState.currentLocation.lng;
            AppState.markers.patient = L.marker([latP, lngP], { icon: patientIcon }).addTo(AppState.map);
            AppState.markers.patient.bindPopup(`<div style="text-align:center"><strong>${escapeHtml(req.nombre_paciente || '')}</strong><br><small>${escapeHtml(req.direccion_recogida || '')}</small></div>`);

            AppState.routeLine = L.polyline([
                [AppState.currentLocation.lat, AppState.currentLocation.lng],
                [latP, lngP]
            ], { color: '#e74c3c', weight: 4, opacity: 0.7, dashArray: '10, 10' }).addTo(AppState.map);

            const bounds = L.latLngBounds([
                [AppState.currentLocation.lat, AppState.currentLocation.lng],
                [latP, lngP]
            ]);
            AppState.map.fitBounds(bounds, { padding: [80, 80] });
        }

        function clearMapMarkers() {
            if (AppState.markers.patient) {
                try { AppState.map.removeLayer(AppState.markers.patient); } catch (e) {}
                AppState.markers.patient = null;
            }
            if (AppState.markers.destination) {
                try { AppState.map.removeLayer(AppState.markers.destination); } catch (e) {}
                AppState.markers.destination = null;
            }
            if (AppState.routeLine) {
                try { AppState.map.removeLayer(AppState.routeLine); } catch (e) {}
                AppState.routeLine = null;
            }
        }

        function showToast(type, title, message) {
            const toast = document.createElement('div');
            toast.className = `toast ${type}`;
            const icons = {
                success: 'fa-check-circle',
                error: 'fa-exclamation-circle',
                warning: 'fa-exclamation-triangle',
                info: 'fa-info-circle'
            };
            toast.innerHTML = `
                <div class="toast-icon"><i class="fas ${icons[type] || 'fa-info-circle'}"></i></div>
                <div class="toast-content">
                    <div class="toast-title">${escapeHtml(title)}</div>
                    <div class="toast-message">${escapeHtml(message)}</div>
                </div>
            `;
            document.getElementById('toastContainer').appendChild(toast);
            setTimeout(() => {
                toast.style.animation = 'toast-out 0.4s ease';
                setTimeout(() => toast.remove(), 400);
            }, 5000);
        }

        function showNewRequestNotification(req) {
            const badge = document.getElementById('notificationBadge');
            badge.textContent = parseInt(badge.textContent || 0) + 1;
            badge.style.display = 'flex';
            showToast('info', '¡Nueva Solicitud!', `Paciente: ${req.nombre_paciente} - ${req.tipo_emergencia}`);
            try {
                const audio = new Audio('data:audio/wav;base64,UklGRnoGAABXQVZFZm10IBAAAAABAAEAQB8AAEAfAAABAAgAZGF0YQoGAACBhYqFbF1fdJivrJBhNjVgodDbq2EcBj+a2/LDciUFLIHO8tiJNwgZaLvt559NEAxQp+PwtmMcBjiR1/LMeSwFJHfH8N2QQAoUXrTp66hVFApGn+DyvmwhBTGH0fPTgjMGHm7A7+OZUR');
                audio.play().catch(() => {});
            } catch (e) {}
            setTimeout(() => { badge.style.display = 'none'; }, 5000);
        }

        function updateClock() {
            const now = new Date();
            document.getElementById('currentTime').textContent = now.toLocaleTimeString('es-CO', { hour: '2-digit', minute: '2-digit' });
        }

        function updateLastUpdateTime() {
            const now = new Date();
            document.getElementById('lastUpdate').textContent = `Actualizado: ${now.toLocaleTimeString()}`;
        }

        function toggleAvailability() {
            const toggle = document.getElementById('availabilityToggle');
            toggle.classList.toggle('active');
            AppState.isAvailable = toggle.classList.contains('active');
            showToast('info', 'Disponibilidad', AppState.isAvailable ? 'Ahora estás disponible' : 'Ahora estás no disponible');
        }

        function showUserMenu() {
            if (confirm('¿Deseas cerrar sesión?')) {
                window.location.href = '../api/auth/logout.php';
            }
        }

        function calculateDistance(lat1, lon1, lat2, lon2) {
            if (!isFinite(lat1) || !isFinite(lon1) || !isFinite(lat2) || !isFinite(lon2)) return NaN;
            const R = 6371;
            const dLat = (lat2 - lat1) * Math.PI / 180;
            const dLon = (lon2 - lon1) * Math.PI / 180;
            const a = Math.sin(dLat/2) * Math.sin(dLat/2) +
                      Math.cos(lat1 * Math.PI / 180) * Math.cos(lat2 * Math.PI / 180) *
                      Math.sin(dLon/2) * Math.sin(dLon/2);
            const c = 2 * Math.atan2(Math.sqrt(a), Math.sqrt(1-a));
            return R * c;
        }

        function truncateText(text, maxLength) {
            if (!text) return '';
            return text.length > maxLength ? text.substring(0, maxLength) + '...' : text;
        }

        function toggleDarkMode() {
            document.body.classList.toggle('dark');
            const enabled = document.body.classList.contains('dark');
            localStorage.setItem('darkMode', enabled ? 'true' : 'false');

            const icon = document.getElementById('modeIcon');
            icon.className = enabled ? 'fas fa-sun' : 'fas fa-moon';

            if (currentTileLayer) {
                AppState.map.removeLayer(currentTileLayer);
            }

            currentTileLayer = L.tileLayer(
                enabled ? darkTiles : lightTiles,
                { attribution: '© OpenStreetMap', maxZoom: 19 }
            );

            currentTileLayer.addTo(AppState.map);
        }

        function restoreDarkMode() {
            const val = localStorage.getItem('darkMode');

            if (val === 'true') {
                document.body.classList.add('dark');

                const icon = document.getElementById('modeIcon');
                if (icon) icon.className = 'fas fa-sun';

                if (currentTileLayer) {
                    AppState.map.removeLayer(currentTileLayer);
                }

                currentTileLayer = L.tileLayer(darkTiles, {
                    attribution: '© OpenStreetMap',
                    maxZoom: 19
                });

                currentTileLayer.addTo(AppState.map);
            }
        }

        function openNotifications() {
            showToast('info', 'Notificaciones', 'No hay notificaciones detalladas implementadas.');
        }

        window.addEventListener('beforeunload', () => {
            if (AppState.updateTimer) clearInterval(AppState.updateTimer);
            if (AppState.watchId && navigator.geolocation) navigator.geolocation.clearWatch(AppState.watchId);
        });
    </script>
</body>
</html>