-- phpMyAdmin SQL Dump
-- Base de datos: medemergency_db
-- Versión optimizada para importación sin errores

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";

-- CRÍTICO: Desactivar verificación de llaves foráneas
SET FOREIGN_KEY_CHECKS = 0;

/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Crear y seleccionar base de datos
--
CREATE DATABASE IF NOT EXISTS `medemergency_db` DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `medemergency_db`;

-- --------------------------------------------------------
-- ELIMINAR TABLAS EXISTENTES
-- --------------------------------------------------------

DROP TABLE IF EXISTS `seguimiento_tiempo_real`;
DROP TABLE IF EXISTS `historial_clinico`;
DROP TABLE IF EXISTS `pagos`;
DROP TABLE IF EXISTS `solicitudes`;
DROP TABLE IF EXISTS `conductores`;
DROP TABLE IF EXISTS `paramedicos`;
DROP TABLE IF EXISTS `ambulancias`;
DROP TABLE IF EXISTS `usuarios`;
DROP TABLE IF EXISTS `administradores`;
DROP TABLE IF EXISTS `notificaciones`;
DROP TABLE IF EXISTS `logs_actividad`;
DROP TABLE IF EXISTS `intentos_login_fallidos`;
DROP TABLE IF EXISTS `payment_methods`;

-- --------------------------------------------------------
-- PROCEDIMIENTOS ALMACENADOS
-- --------------------------------------------------------

DELIMITER $$
DROP PROCEDURE IF EXISTS `limpiar_datos_antiguos`$$
CREATE PROCEDURE `limpiar_datos_antiguos` (IN `dias` INT)
BEGIN
    -- Limpiar seguimiento antiguo
    DELETE FROM seguimiento_tiempo_real 
    WHERE timestamp < DATE_SUB(NOW(), INTERVAL dias DAY);
    
    -- Limpiar logs antiguos
    DELETE FROM logs_actividad 
    WHERE fecha_hora < DATE_SUB(NOW(), INTERVAL dias DAY);
    
    -- Limpiar intentos de login antiguos
    DELETE FROM intentos_login_fallidos 
    WHERE fecha_intento < DATE_SUB(NOW(), INTERVAL dias DAY);
    
    SELECT 'Limpieza completada' as resultado;
END$$
DELIMITER ;

-- --------------------------------------------------------
-- CREACIÓN DE TABLAS
-- --------------------------------------------------------

--
-- Tabla: administradores
--
CREATE TABLE `administradores` (
  `id_admin` int(11) NOT NULL AUTO_INCREMENT,
  `nombre_completo` varchar(150) NOT NULL,
  `email` varchar(100) NOT NULL,
  `telefono` varchar(20) DEFAULT NULL,
  `password_hash` varchar(255) NOT NULL,
  `rol` enum('superadmin','admin','operador') DEFAULT 'admin',
  `permisos` text DEFAULT NULL,
  `estado` enum('activo','inactivo') DEFAULT 'activo',
  `fecha_registro` timestamp NOT NULL DEFAULT current_timestamp(),
  `ultimo_acceso` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id_admin`),
  UNIQUE KEY `email` (`email`),
  KEY `idx_email` (`email`),
  KEY `idx_rol` (`rol`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `administradores` VALUES
(1, 'Admin Principal', 'admin@medemergency.com', '3001234567', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'superadmin', NULL, 'activo', '2025-11-17 00:11:28', '2025-11-19 00:19:29');

--
-- Tabla: usuarios
--
CREATE TABLE `usuarios` (
  `id_usuario` int(11) NOT NULL AUTO_INCREMENT,
  `nombre_completo` varchar(150) NOT NULL,
  `email` varchar(100) NOT NULL,
  `telefono` varchar(20) NOT NULL,
  `password_hash` varchar(255) NOT NULL,
  `fecha_nacimiento` date DEFAULT NULL,
  `tipo_sangre` varchar(10) DEFAULT NULL,
  `alergias` text DEFAULT NULL,
  `enfermedades_cronicas` text DEFAULT NULL,
  `medicamentos_actuales` text DEFAULT NULL,
  `contacto_emergencia` varchar(100) DEFAULT NULL,
  `telefono_emergencia` varchar(20) DEFAULT NULL,
  `aseguradora` varchar(100) DEFAULT NULL,
  `numero_poliza` varchar(50) DEFAULT NULL,
  `estado` enum('activo','inactivo','suspendido') DEFAULT 'activo',
  `fecha_registro` timestamp NOT NULL DEFAULT current_timestamp(),
  `ultimo_acceso` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id_usuario`),
  UNIQUE KEY `email` (`email`),
  KEY `idx_email` (`email`),
  KEY `idx_estado` (`estado`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Tabla: ambulancias
--
CREATE TABLE `ambulancias` (
  `id_ambulancia` int(11) NOT NULL AUTO_INCREMENT,
  `id_paramedico` int(11) DEFAULT NULL,
  `id_conductor` int(11) DEFAULT NULL,
  `placa` varchar(20) NOT NULL,
  `tipo_ambulancia` enum('basica','avanzada','uci_movil') NOT NULL,
  `marca` varchar(50) NOT NULL,
  `modelo` varchar(50) NOT NULL,
  `anio` int(11) DEFAULT NULL,
  `color` varchar(30) DEFAULT NULL,
  `capacidad_pacientes` int(11) DEFAULT 1,
  `equipamiento` text DEFAULT NULL,
  `numero_soat` varchar(50) DEFAULT NULL,
  `fecha_vencimiento_soat` date DEFAULT NULL,
  `numero_tecnomecanica` varchar(50) DEFAULT NULL,
  `fecha_vencimiento_tecnomecanica` date DEFAULT NULL,
  `estado_mecanico` enum('excelente','bueno','regular','requiere_mantenimiento') DEFAULT 'bueno',
  `kilometraje` int(11) DEFAULT 0,
  `disponible` tinyint(1) DEFAULT 1,
  `en_servicio` tinyint(1) DEFAULT 0,
  `estado` enum('activo','inactivo','mantenimiento') DEFAULT 'activo',
  `latitud_actual` decimal(10,8) DEFAULT 10.98780000,
  `longitud_actual` decimal(11,8) DEFAULT -74.78890000,
  `velocidad_actual` decimal(5,2) DEFAULT 0.00,
  `rumbo_actual` int(11) DEFAULT 0,
  `fecha_registro` timestamp NOT NULL DEFAULT current_timestamp(),
  `ultima_actualizacion` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id_ambulancia`),
  UNIQUE KEY `placa` (`placa`),
  KEY `idx_placa` (`placa`),
  KEY `idx_tipo` (`tipo_ambulancia`),
  KEY `idx_disponible` (`disponible`),
  KEY `idx_ubicacion` (`latitud_actual`,`longitud_actual`),
  KEY `idx_id_paramedico` (`id_paramedico`),
  KEY `fk_ambulancia_conductor` (`id_conductor`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Tabla: conductores
--
CREATE TABLE `conductores` (
  `id_conductor` int(11) NOT NULL AUTO_INCREMENT,
  `nombre_completo` varchar(150) NOT NULL,
  `email` varchar(100) NOT NULL,
  `telefono` varchar(20) NOT NULL,
  `password_hash` varchar(255) NOT NULL,
  `cedula` varchar(20) NOT NULL,
  `fecha_nacimiento` date NOT NULL,
  `numero_licencia` varchar(30) NOT NULL,
  `tipo_licencia` enum('C1','C2','C3') NOT NULL,
  `fecha_vencimiento_licencia` date NOT NULL,
  `direccion` varchar(200) DEFAULT NULL,
  `ciudad` varchar(100) NOT NULL,
  `experiencia_anios` int(11) DEFAULT 0,
  `id_ambulancia` int(11) DEFAULT NULL,
  `total_servicios` int(11) DEFAULT 0,
  `calificacion_promedio` decimal(3,2) DEFAULT 0.00,
  `disponible` tinyint(1) DEFAULT 1,
  `estado` enum('activo','inactivo','suspendido') DEFAULT 'activo',
  `fecha_registro` timestamp NOT NULL DEFAULT current_timestamp(),
  `ultimo_acceso` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id_conductor`),
  UNIQUE KEY `email` (`email`),
  UNIQUE KEY `cedula` (`cedula`),
  UNIQUE KEY `numero_licencia` (`numero_licencia`),
  KEY `idx_email` (`email`),
  KEY `idx_cedula` (`cedula`),
  KEY `idx_licencia` (`numero_licencia`),
  KEY `idx_ambulancia` (`id_ambulancia`),
  KEY `idx_disponible` (`disponible`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Tabla: paramedicos
--
CREATE TABLE `paramedicos` (
  `id_paramedico` int(11) NOT NULL AUTO_INCREMENT,
  `nombre_completo` varchar(150) NOT NULL,
  `email` varchar(100) NOT NULL,
  `telefono` varchar(20) NOT NULL,
  `password_hash` varchar(255) NOT NULL,
  `cedula` varchar(20) NOT NULL,
  `fecha_nacimiento` date NOT NULL,
  `numero_registro_profesional` varchar(30) NOT NULL,
  `especialidad` varchar(100) DEFAULT NULL,
  `nivel_certificacion` enum('basico','intermedio','avanzado','tec_urgencias') NOT NULL,
  `institucion_formacion` varchar(150) DEFAULT NULL,
  `anio_graduacion` int(11) DEFAULT NULL,
  `certificaciones_adicionales` text DEFAULT NULL,
  `experiencia_anios` int(11) DEFAULT 0,
  `id_ambulancia` int(11) DEFAULT NULL,
  `total_servicios` int(11) DEFAULT 0,
  `calificacion_promedio` decimal(3,2) DEFAULT 0.00,
  `disponible` tinyint(1) DEFAULT 1,
  `estado` enum('activo','inactivo','suspendido') DEFAULT 'activo',
  `fecha_registro` timestamp NOT NULL DEFAULT current_timestamp(),
  `ultimo_acceso` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id_paramedico`),
  UNIQUE KEY `email` (`email`),
  UNIQUE KEY `cedula` (`cedula`),
  UNIQUE KEY `numero_registro_profesional` (`numero_registro_profesional`),
  KEY `idx_email` (`email`),
  KEY `idx_cedula` (`cedula`),
  KEY `idx_registro` (`numero_registro_profesional`),
  KEY `idx_ambulancia` (`id_ambulancia`),
  KEY `idx_disponible` (`disponible`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Tabla: solicitudes
--
CREATE TABLE `solicitudes` (
  `id_solicitud` int(11) NOT NULL AUTO_INCREMENT,
  `id_usuario` int(11) NOT NULL,
  `id_ambulancia` int(11) DEFAULT NULL,
  `id_conductor` int(11) DEFAULT NULL,
  `id_paramedico` int(11) DEFAULT NULL,
  `nombre_paciente` varchar(150) NOT NULL,
  `edad_paciente` int(11) NOT NULL,
  `tipo_emergencia` varchar(100) NOT NULL,
  `descripcion_emergencia` text NOT NULL,
  `nivel_urgencia` enum('baja','media','alta','critica') DEFAULT 'media',
  `direccion_recogida` text NOT NULL,
  `latitud_recogida` decimal(10,8) NOT NULL,
  `longitud_recogida` decimal(11,8) NOT NULL,
  `referencia_ubicacion` varchar(255) DEFAULT NULL,
  `destino` varchar(200) NOT NULL,
  `direccion_destino` text DEFAULT NULL,
  `latitud_destino` decimal(10,8) DEFAULT NULL,
  `longitud_destino` decimal(11,8) DEFAULT NULL,
  `tipo_ambulancia_solicitada` enum('basica','avanzada','uci_movil') NOT NULL,
  `estado` enum('buscando_ambulancia','asignada','aceptada','en_camino','en_ubicacion','paciente_abordado','en_traslado','llegada_destino','completada','cancelada') DEFAULT 'buscando_ambulancia',
  `motivo_cancelacion` text DEFAULT NULL,
  `metodo_pago` enum('efectivo','tarjeta','seguro','transferencia') NOT NULL,
  `monto_estimado` decimal(10,2) DEFAULT 0.00,
  `monto_final` decimal(10,2) DEFAULT NULL,
  `aseguradora` varchar(100) DEFAULT NULL,
  `numero_poliza` varchar(50) DEFAULT NULL,
  `distancia_recorrida` decimal(6,2) DEFAULT NULL,
  `fecha_solicitud` timestamp NOT NULL DEFAULT current_timestamp(),
  `fecha_asignacion` timestamp NULL DEFAULT NULL,
  `fecha_aceptacion` timestamp NULL DEFAULT NULL,
  `fecha_inicio_traslado` timestamp NULL DEFAULT NULL,
  `fecha_llegada_recogida` timestamp NULL DEFAULT NULL,
  `fecha_paciente_abordado` timestamp NULL DEFAULT NULL,
  `fecha_llegada_destino` timestamp NULL DEFAULT NULL,
  `fecha_finalizacion` timestamp NULL DEFAULT NULL,
  `fecha_cancelacion` timestamp NULL DEFAULT NULL,
  `calificacion_usuario` int(11) DEFAULT NULL,
  `comentario_usuario` text DEFAULT NULL,
  `calificacion_conductor` int(11) DEFAULT NULL,
  `calificacion_paramedico` int(11) DEFAULT NULL,
  `tipo_ambulancia` varchar(50) DEFAULT 'basica',
  PRIMARY KEY (`id_solicitud`),
  KEY `idx_usuario` (`id_usuario`),
  KEY `idx_ambulancia` (`id_ambulancia`),
  KEY `idx_conductor` (`id_conductor`),
  KEY `idx_paramedico` (`id_paramedico`),
  KEY `idx_estado` (`estado`),
  KEY `idx_fecha` (`fecha_solicitud`),
  KEY `idx_ubicacion` (`latitud_recogida`,`longitud_recogida`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Tabla: historial_clinico
--
CREATE TABLE `historial_clinico` (
  `id_historial` int(11) NOT NULL AUTO_INCREMENT,
  `id_solicitud` int(11) NOT NULL,
  `id_usuario` int(11) NOT NULL,
  `id_paramedico` int(11) NOT NULL,
  `presion_arterial` varchar(20) DEFAULT NULL,
  `frecuencia_cardiaca` int(11) DEFAULT NULL,
  `frecuencia_respiratoria` int(11) DEFAULT NULL,
  `temperatura` decimal(4,2) DEFAULT NULL,
  `saturacion_oxigeno` int(11) DEFAULT NULL,
  `nivel_glucosa` int(11) DEFAULT NULL,
  `nivel_conciencia` varchar(50) DEFAULT NULL,
  `sintomas_principales` text DEFAULT NULL,
  `diagnostico_inicial` text DEFAULT NULL,
  `tratamiento_prehospitalario` text DEFAULT NULL,
  `medicamentos_administrados` text DEFAULT NULL,
  `procedimientos_realizados` text DEFAULT NULL,
  `oxigeno_suministrado` tinyint(1) DEFAULT 0,
  `via_acceso_venoso` tinyint(1) DEFAULT 0,
  `observaciones_generales` text DEFAULT NULL,
  `recomendaciones` text DEFAULT NULL,
  `fecha_registro` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id_historial`),
  KEY `idx_solicitud` (`id_solicitud`),
  KEY `idx_usuario` (`id_usuario`),
  KEY `idx_paramedico` (`id_paramedico`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Tabla: pagos
--
CREATE TABLE `pagos` (
  `id_pago` int(11) NOT NULL AUTO_INCREMENT,
  `id_solicitud` int(11) NOT NULL,
  `id_usuario` int(11) NOT NULL,
  `metodo_pago` enum('efectivo','tarjeta','seguro','transferencia') NOT NULL,
  `monto_total` decimal(10,2) NOT NULL,
  `monto_base` decimal(10,2) NOT NULL,
  `monto_adicional` decimal(10,2) DEFAULT 0.00,
  `monto_descuento` decimal(10,2) DEFAULT 0.00,
  `concepto` varchar(255) DEFAULT NULL,
  `estado_pago` enum('pendiente','procesando','completado','rechazado','reembolsado') DEFAULT 'pendiente',
  `fecha_pago` timestamp NOT NULL DEFAULT current_timestamp(),
  `fecha_procesamiento` timestamp NULL DEFAULT NULL,
  `fecha_confirmacion` timestamp NULL DEFAULT NULL,
  `numero_autorizacion` varchar(100) DEFAULT NULL,
  `referencia_pago` varchar(100) DEFAULT NULL,
  `ultimos_digitos_tarjeta` varchar(4) DEFAULT NULL,
  `tipo_tarjeta` varchar(20) DEFAULT NULL,
  `aseguradora` varchar(100) DEFAULT NULL,
  `numero_autorizacion_seguro` varchar(100) DEFAULT NULL,
  `monto_cobertura` decimal(10,2) DEFAULT NULL,
  `monto_copago` decimal(10,2) DEFAULT NULL,
  PRIMARY KEY (`id_pago`),
  KEY `idx_solicitud` (`id_solicitud`),
  KEY `idx_usuario` (`id_usuario`),
  KEY `idx_estado` (`estado_pago`),
  KEY `idx_fecha` (`fecha_pago`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Tabla: payment_methods
--
CREATE TABLE `payment_methods` (
  `id_payment` int(11) NOT NULL AUTO_INCREMENT,
  `id_usuario` int(11) NOT NULL,
  `token` varchar(255) NOT NULL,
  `brand` varchar(50) DEFAULT NULL,
  `last4` varchar(4) DEFAULT NULL,
  `exp_month` tinyint(2) DEFAULT NULL,
  `exp_year` smallint(4) DEFAULT NULL,
  `holder_name` varchar(150) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id_payment`),
  KEY `idx_usuario` (`id_usuario`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Tabla: seguimiento_tiempo_real
--
CREATE TABLE `seguimiento_tiempo_real` (
  `id_seguimiento` int(11) NOT NULL AUTO_INCREMENT,
  `id_solicitud` int(11) NOT NULL,
  `id_ambulancia` int(11) NOT NULL,
  `latitud` decimal(10,8) NOT NULL,
  `longitud` decimal(11,8) NOT NULL,
  `velocidad` decimal(5,2) DEFAULT 0.00,
  `rumbo` int(11) DEFAULT 0,
  `distancia_restante` decimal(6,2) DEFAULT NULL,
  `tiempo_estimado_llegada` int(11) DEFAULT NULL,
  `timestamp` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id_seguimiento`),
  KEY `idx_solicitud` (`id_solicitud`),
  KEY `idx_ambulancia` (`id_ambulancia`),
  KEY `idx_timestamp` (`timestamp`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Tabla: notificaciones
--
CREATE TABLE `notificaciones` (
  `id_notificacion` int(11) NOT NULL AUTO_INCREMENT,
  `tipo_usuario` enum('usuario','conductor','paramedico','admin') NOT NULL,
  `id_destinatario` int(11) NOT NULL,
  `tipo_notificacion` varchar(50) NOT NULL,
  `titulo` varchar(200) NOT NULL,
  `mensaje` text NOT NULL,
  `leida` tinyint(1) DEFAULT 0,
  `fecha_envio` timestamp NOT NULL DEFAULT current_timestamp(),
  `fecha_lectura` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id_notificacion`),
  KEY `idx_destinatario` (`tipo_usuario`,`id_destinatario`),
  KEY `idx_leida` (`leida`),
  KEY `idx_fecha` (`fecha_envio`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Tabla: logs_actividad
--
CREATE TABLE `logs_actividad` (
  `id_log` int(11) NOT NULL AUTO_INCREMENT,
  `tipo_usuario` enum('usuario','conductor','paramedico','admin') NOT NULL,
  `id_usuario` int(11) NOT NULL,
  `accion` varchar(100) NOT NULL,
  `descripcion` text DEFAULT NULL,
  `ip_address` varchar(45) DEFAULT NULL,
  `user_agent` text DEFAULT NULL,
  `fecha_hora` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id_log`),
  KEY `idx_usuario` (`tipo_usuario`,`id_usuario`),
  KEY `idx_accion` (`accion`),
  KEY `idx_fecha` (`fecha_hora`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Tabla: intentos_login_fallidos
--
CREATE TABLE `intentos_login_fallidos` (
  `id_intento` int(11) NOT NULL AUTO_INCREMENT,
  `email` varchar(100) NOT NULL,
  `tipo_usuario` enum('usuario','conductor','paramedico','admin') NOT NULL,
  `ip_address` varchar(45) DEFAULT NULL,
  `fecha_intento` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id_intento`),
  KEY `idx_email` (`email`),
  KEY `idx_fecha` (`fecha_intento`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- LLAVES FORÁNEAS
-- --------------------------------------------------------

ALTER TABLE `ambulancias`
  ADD CONSTRAINT `fk_ambulancia_conductor` FOREIGN KEY (`id_conductor`) REFERENCES `conductores` (`id_conductor`) ON DELETE SET NULL,
  ADD CONSTRAINT `fk_ambulancia_paramedico` FOREIGN KEY (`id_paramedico`) REFERENCES `paramedicos` (`id_paramedico`) ON DELETE SET NULL;

ALTER TABLE `conductores`
  ADD CONSTRAINT `conductores_ibfk_1` FOREIGN KEY (`id_ambulancia`) REFERENCES `ambulancias` (`id_ambulancia`) ON DELETE SET NULL;

ALTER TABLE `paramedicos`
  ADD CONSTRAINT `paramedicos_ibfk_1` FOREIGN KEY (`id_ambulancia`) REFERENCES `ambulancias` (`id_ambulancia`) ON DELETE SET NULL;

ALTER TABLE `historial_clinico`
  ADD CONSTRAINT `historial_clinico_ibfk_1` FOREIGN KEY (`id_solicitud`) REFERENCES `solicitudes` (`id_solicitud`) ON DELETE CASCADE,
  ADD CONSTRAINT `historial_clinico_ibfk_2` FOREIGN KEY (`id_usuario`) REFERENCES `usuarios` (`id_usuario`) ON DELETE CASCADE,
  ADD CONSTRAINT `historial_clinico_ibfk_3` FOREIGN KEY (`id_paramedico`) REFERENCES `paramedicos` (`id_paramedico`) ON DELETE CASCADE;

ALTER TABLE `pagos`
  ADD CONSTRAINT `pagos_ibfk_1` FOREIGN KEY (`id_solicitud`) REFERENCES `solicitudes` (`id_solicitud`) ON DELETE CASCADE,
  ADD CONSTRAINT `pagos_ibfk_2` FOREIGN KEY (`id_usuario`) REFERENCES `usuarios` (`id_usuario`) ON DELETE CASCADE;

ALTER TABLE `seguimiento_tiempo_real`
  ADD CONSTRAINT `seguimiento_tiempo_real_ibfk_1` FOREIGN KEY (`id_solicitud`) REFERENCES `solicitudes` (`id_solicitud`) ON DELETE CASCADE,
  ADD CONSTRAINT `seguimiento_tiempo_real_ibfk_2` FOREIGN KEY (`id_ambulancia`) REFERENCES `ambulancias` (`id_ambulancia`) ON DELETE CASCADE;

ALTER TABLE `solicitudes`
  ADD CONSTRAINT `solicitudes_ibfk_1` FOREIGN KEY (`id_usuario`) REFERENCES `usuarios` (`id_usuario`),
  ADD CONSTRAINT `solicitudes_ibfk_2` FOREIGN KEY (`id_ambulancia`) REFERENCES `ambulancias` (`id_ambulancia`) ON DELETE SET NULL,
  ADD CONSTRAINT `solicitudes_ibfk_3` FOREIGN KEY (`id_conductor`) REFERENCES `conductores` (`id_conductor`) ON DELETE SET NULL,
  ADD CONSTRAINT `solicitudes_ibfk_4` FOREIGN KEY (`id_paramedico`) REFERENCES `paramedicos` (`id_paramedico`) ON DELETE SET NULL;

-- --------------------------------------------------------
-- TRIGGERS
-- --------------------------------------------------------

DELIMITER $$
DROP TRIGGER IF EXISTS `actualizar_servicios_conductor`$$
CREATE TRIGGER `actualizar_servicios_conductor` AFTER UPDATE ON `solicitudes` 
FOR EACH ROW 
BEGIN
    IF NEW.estado = 'completada' AND OLD.estado != 'completada' THEN
        UPDATE conductores 
        SET total_servicios = total_servicios + 1 
        WHERE id_conductor = NEW.id_conductor;
        
        UPDATE paramedicos 
        SET total_servicios = total_servicios + 1 
        WHERE id_paramedico = NEW.id_paramedico;
    END IF;
END$$
DELIMITER ;

-- --------------------------------------------------------
-- VISTAS
-- --------------------------------------------------------

DROP VIEW IF EXISTS `vista_ambulancias_completa`;
CREATE VIEW `vista_ambulancias_completa` AS 
SELECT 
    a.id_ambulancia,
    a.placa,
    a.tipo_ambulancia,
    a.marca,
    a.modelo,
    a.anio,
    a.color,
    a.capacidad_pacientes,
    a.equipamiento,
    a.numero_soat,
    a.fecha_vencimiento_soat,
    a.numero_tecnomecanica,
    a.fecha_vencimiento_tecnomecanica,
    a.estado_mecanico,
    a.kilometraje,
    a.disponible,
    a.en_servicio,
    a.estado,
    a.latitud_actual,
    a.longitud_actual,
    a.velocidad_actual,
    a.rumbo_actual,
    a.fecha_registro,
    a.ultima_actualizacion,
    c.nombre_completo AS conductor_nombre,
    c.telefono AS conductor_telefono,
    p.nombre_completo AS paramedico_nombre,
    p.telefono AS paramedico_telefono,
    p.nivel_certificacion
FROM ambulancias a
LEFT JOIN conductores c ON a.id_ambulancia = c.id_ambulancia
LEFT JOIN paramedicos p ON a.id_ambulancia = p.id_ambulancia;

DROP VIEW IF EXISTS `vista_solicitudes_completa`;
CREATE VIEW `vista_solicitudes_completa` AS 
SELECT 
    s.id_solicitud,
    s.id_usuario,
    s.id_ambulancia,
    s.id_conductor,
    s.id_paramedico,
    s.nombre_paciente,
    s.edad_paciente,
    s.tipo_emergencia,
    s.descripcion_emergencia,
    s.nivel_urgencia,
    s.direccion_recogida,
    s.latitud_recogida,
    s.longitud_recogida,
    s.referencia_ubicacion,
    s.destino,
    s.direccion_destino,
    s.latitud_destino,
    s.longitud_destino,
    s.tipo_ambulancia_solicitada,
    s.estado,
    s.motivo_cancelacion,
    s.metodo_pago,
    s.monto_estimado,
    s.monto_final,
    s.aseguradora,
    s.numero_poliza,
    s.distancia_recorrida,
    s.fecha_solicitud,
    s.fecha_asignacion,
    s.fecha_aceptacion,
    s.fecha_inicio_traslado,
    s.fecha_llegada_recogida,
    s.fecha_paciente_abordado,
    s.fecha_llegada_destino,
    s.fecha_finalizacion,
    s.fecha_cancelacion,
    s.calificacion_usuario,
    s.comentario_usuario,
    s.calificacion_conductor,
    s.calificacion_paramedico,
    u.nombre_completo AS usuario_nombre,
    u.telefono AS usuario_telefono,
    u.tipo_sangre,
    a.placa,
    a.tipo_ambulancia,
    c.nombre_completo AS conductor_nombre,
    c.telefono AS conductor_telefono,
    p.nombre_completo AS paramedico_nombre,
    p.telefono AS paramedico_telefono
FROM solicitudes s
LEFT JOIN usuarios u ON s.id_usuario = u.id_usuario
LEFT JOIN ambulancias a ON s.id_ambulancia = a.id_ambulancia
LEFT JOIN conductores c ON s.id_conductor = c.id_conductor
LEFT JOIN paramedicos p ON s.id_paramedico = p.id_paramedico;

-- --------------------------------------------------------
-- REACTIVAR VERIFICACIÓN DE LLAVES FORÁNEAS
-- --------------------------------------------------------

SET FOREIGN_KEY_CHECKS = 1;

COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
