<?php
// =============================================================================
// CONFIGURACIÓN GENERAL
// =============================================================================
error_reporting(E_ALL);
ini_set('display_errors', 1); // Muestra errores (en desarrollo)

if (strpos($_SERVER['REQUEST_URI'], '/api/') !== false) {
    header('Content-Type: application/json; charset=UTF-8');
} else {
    header('Content-Type: text/html; charset=UTF-8');
}

mb_internal_encoding('UTF-8');
mb_http_output('UTF-8');

date_default_timezone_set('America/Bogota');

$isProduction = false;

if ($isProduction) {
    error_reporting(0);
    ini_set('display_errors', 0);
} else {
    error_reporting(E_ALL);
    ini_set('display_errors', 1);
}

ini_set('log_errors', 1);
$logDir = __DIR__ . '/../logs';
if (!is_dir($logDir)) {
    @mkdir($logDir, 0777, true);
}
ini_set('error_log', $logDir . '/error.log');

if (!isset($_SESSION)) {
    ini_set('session.cookie_httponly', 1);
    ini_set('session.use_only_cookies', 1);
    ini_set('session.cookie_secure', 0);
    ini_set('session.cookie_samesite', 'Lax');
    session_start();
}

// =============================================================================
// CONSTANTES DEL SISTEMA
// =============================================================================
define('BASE_URL', 'http://localhost/Software');
define('SYSTEM_NAME', 'MedEmergency');
define('SYSTEM_VERSION', '1.0.0');

define('UPLOAD_PATH', __DIR__ . '/../uploads/');
define('LOGS_PATH', __DIR__ . '/../logs/');

if (!is_dir(UPLOAD_PATH)) @mkdir(UPLOAD_PATH, 0777, true);
if (!is_dir(LOGS_PATH)) @mkdir(LOGS_PATH, 0777, true);

define('MAX_FILE_SIZE', 5 * 1024 * 1024);

// =============================================================================
// AUTOLOADER DE CLASES
// =============================================================================
spl_autoload_register(function ($class_name) {
    $file = __DIR__ . '/../classes/' . $class_name . '.php';
    if (file_exists($file)) {
        require_once $file;
    }
});

// =============================================================================
// CONEXIÓN A LA BASE DE DATOS (PDO)
// =============================================================================
if (!defined('DB_CONNECTED')) {
    define('DB_CONNECTED', true);

    $db_host = "localhost";
    $db_name = "medemergency_db";
    $db_user = "root";
    $db_pass = "";

    try {
        $pdo = new PDO(
            "mysql:host=$db_host;dbname=$db_name;charset=utf8mb4",
            $db_user,
            $db_pass,
            [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_PERSISTENT         => false
            ]
        );
    } catch (PDOException $e) {
        error_log("DB Connection Error: " . $e->getMessage());
        die("❌ Error de conexión a la base de datos: " . $e->getMessage());
    }
}

// =============================================================================
// FUNCIONES ÚTILES
// =============================================================================
function jsonResponse($data, $status = 200) {
    http_response_code($status);
    header('Content-Type: application/json; charset=UTF-8');
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit();
}

function sanitizeInput($input) {
    if (is_array($input)) {
        return array_map('sanitizeInput', $input);
    }
    return htmlspecialchars(strip_tags(trim($input)), ENT_QUOTES, 'UTF-8');
}

// =============================================================================
// BANDERA
// =============================================================================
define('CONFIG_LOADED', true);

?>