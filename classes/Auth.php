<?php
require_once __DIR__ . '/../config/database.php';

class Auth {
    private $conn;
    private $table_usuarios = "usuarios";
    private $table_conductores = "conductores";
    private $table_paramedicos = "paramedicos";
    private $table_admins = "administradores";

    public function __construct() {
        $database = new Database();
        $this->conn = $database->getConnection();
    }

    /**
     * Login de conductor
     */
    public function loginConductor($email, $password) {
        try {
            $query = "SELECT c.*, a.placa, a.tipo_ambulancia, a.id_ambulancia
                      FROM " . $this->table_conductores . " c
                      LEFT JOIN ambulancias a ON c.id_ambulancia = a.id_ambulancia
                      WHERE c.email = :email AND c.estado = 'activo' LIMIT 1";
            
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(":email", $email);
            $stmt->execute();

            if($stmt->rowCount() > 0) {
                $row = $stmt->fetch();
                
                if(password_verify($password, $row['password_hash'])) {
                    if(!isset($_SESSION)) {
                        session_start();
                    }
                    
                    $_SESSION['user_type'] = 'conductor';
                    $_SESSION['user_role'] = 'conductor';
                    $_SESSION['user_id'] = $row['id_conductor'];
                    $_SESSION['user_name'] = $row['nombre_completo'];
                    $_SESSION['user_email'] = $row['email'];
                    $_SESSION['ambulancia_id'] = $row['id_ambulancia'];
                    $_SESSION['login_time'] = time();
                    
                    $this->actualizarUltimoAcceso('conductores', $row['id_conductor']);
                    $this->logActivity('login', 'conductor', $row['id_conductor']);
                    
                    error_log("✅ Login conductor exitoso - ID: {$row['id_conductor']}, Ambulancia: {$row['id_ambulancia']}");
                    
                    return array(
                        'success' => true,
                        'user_type' => 'conductor',
                        'user_data' => array(
                            'id' => $row['id_conductor'],
                            'nombre' => $row['nombre_completo'],
                            'email' => $row['email'],
                            'ambulancia_id' => $row['id_ambulancia'],
                            'placa' => $row['placa']
                        )
                    );
                }
            }
            
            $this->logFailedAttempt($email, 'conductor');
            return array('success' => false, 'message' => 'Credenciales incorrectas');
            
        } catch(Exception $e) {
            error_log("❌ Error en loginConductor: " . $e->getMessage());
            return array('success' => false, 'message' => 'Error del sistema');
        }
    }

    /**
     * Login de usuario
     */
    public function loginUsuario($email, $password) {
        try {
            $query = "SELECT * FROM " . $this->table_usuarios . " 
                      WHERE email = :email AND estado = 'activo' LIMIT 1";
            
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(":email", $email);
            $stmt->execute();

            if($stmt->rowCount() > 0) {
                $row = $stmt->fetch();
                
                if(password_verify($password, $row['password_hash'])) {
                    if(!isset($_SESSION)) {
                        session_start();
                    }
                    
                    $_SESSION['user_type'] = 'usuario';
                    $_SESSION['user_role'] = 'usuario';
                    $_SESSION['user_id'] = $row['id_usuario'];
                    $_SESSION['user_name'] = $row['nombre_completo'];
                    $_SESSION['user_email'] = $row['email'];
                    $_SESSION['login_time'] = time();
                    
                    $this->actualizarUltimoAcceso('usuarios', $row['id_usuario']);
                    $this->logActivity('login', 'usuario', $row['id_usuario']);
                    
                    return array(
                        'success' => true,
                        'user_type' => 'usuario',
                        'user_data' => array(
                            'id' => $row['id_usuario'],
                            'nombre' => $row['nombre_completo'],
                            'email' => $row['email']
                        )
                    );
                }
            }
            
            $this->logFailedAttempt($email, 'usuario');
            return array('success' => false, 'message' => 'Credenciales incorrectas');
            
        } catch(Exception $e) {
            error_log("Error en loginUsuario: " . $e->getMessage());
            return array('success' => false, 'message' => 'Error del sistema');
        }
    }

    /**
     * Login de paramédico
     */
    public function loginParamedico($email, $password) {
        try {
            $query = "SELECT p.*, a.placa, a.tipo_ambulancia, a.id_ambulancia
                      FROM " . $this->table_paramedicos . " p
                      LEFT JOIN ambulancias a ON p.id_ambulancia = a.id_ambulancia
                      WHERE p.email = :email AND p.estado = 'activo' LIMIT 1";
            
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(":email", $email);
            $stmt->execute();

            if($stmt->rowCount() > 0) {
                $row = $stmt->fetch();
                
                if(password_verify($password, $row['password_hash'])) {
                    if(!isset($_SESSION)) {
                        session_start();
                    }
                    
                    $_SESSION['user_type'] = 'paramedico';
                    $_SESSION['user_role'] = 'paramedico';
                    $_SESSION['user_id'] = $row['id_paramedico'];
                    $_SESSION['user_name'] = $row['nombre_completo'];
                    $_SESSION['user_email'] = $row['email'];
                    $_SESSION['ambulancia_id'] = $row['id_ambulancia'];
                    $_SESSION['login_time'] = time();
                    
                    $this->actualizarUltimoAcceso('paramedicos', $row['id_paramedico']);
                    $this->logActivity('login', 'paramedico', $row['id_paramedico']);
                    
                    return array(
                        'success' => true,
                        'user_type' => 'paramedico',
                        'user_data' => array(
                            'id' => $row['id_paramedico'],
                            'nombre' => $row['nombre_completo'],
                            'email' => $row['email'],
                            'ambulancia_id' => $row['id_ambulancia'],
                            'nivel_certificacion' => $row['nivel_certificacion']
                        )
                    );
                }
            }
            
            $this->logFailedAttempt($email, 'paramedico');
            return array('success' => false, 'message' => 'Credenciales incorrectas');
            
        } catch(Exception $e) {
            error_log("Error en loginParamedico: " . $e->getMessage());
            return array('success' => false, 'message' => 'Error del sistema');
        }
    }

    /**
     * Login de admin
     */
    public function loginAdmin($email, $password) {
        try {
            $query = "SELECT * FROM " . $this->table_admins . " 
                      WHERE email = :email AND estado = 'activo' LIMIT 1";
            
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(":email", $email);
            $stmt->execute();

            if($stmt->rowCount() > 0) {
                $row = $stmt->fetch();
                
                if(password_verify($password, $row['password_hash'])) {
                    if(!isset($_SESSION)) {
                        session_start();
                    }
                    
                    $_SESSION['user_type'] = 'admin';
                    $_SESSION['user_role'] = 'admin';
                    $_SESSION['user_id'] = $row['id_admin'];
                    $_SESSION['user_name'] = $row['nombre_completo'];
                    $_SESSION['user_email'] = $row['email'];
                    $_SESSION['user_rol'] = $row['rol'];
                    $_SESSION['login_time'] = time();
                    
                    $this->actualizarUltimoAcceso('administradores', $row['id_admin']);
                    $this->logActivity('login', 'admin', $row['id_admin']);
                    
                    return array(
                        'success' => true,
                        'user_type' => 'admin',
                        'user_data' => array(
                            'id' => $row['id_admin'],
                            'nombre' => $row['nombre_completo'],
                            'email' => $row['email'],
                            'rol' => $row['rol']
                        )
                    );
                }
            }
            
            $this->logFailedAttempt($email, 'admin');
            return array('success' => false, 'message' => 'Credenciales incorrectas');
            
        } catch(Exception $e) {
            error_log("Error en loginAdmin: " . $e->getMessage());
            return array('success' => false, 'message' => 'Error del sistema');
        }
    }

    /**
     * Verificar acceso
     */
    public static function checkAccess($allowed_types = array()) {
        if(!isset($_SESSION)) {
            session_start();
        }
        
        if(!isset($_SESSION['user_id']) || !isset($_SESSION['user_type'])) {
            if(!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && 
               strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) == 'xmlhttprequest') {
                header('Content-Type: application/json');
                echo json_encode([
                    'success' => false, 
                    'message' => 'Sesión expirada',
                    'redirect' => '/index.php'
                ]);
                exit();
            }
            
            $base_url = defined('BASE_URL') ? BASE_URL : '';
            header('Location: ' . $base_url . '/index.php');
            exit();
        }
        
        if(!empty($allowed_types) && !in_array($_SESSION['user_type'], $allowed_types)) {
            if(!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && 
               strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) == 'xmlhttprequest') {
                header('Content-Type: application/json');
                echo json_encode([
                    'success' => false, 
                    'message' => 'No tienes permisos para esta acción'
                ]);
                exit();
            }
            
            $base_url = defined('BASE_URL') ? BASE_URL : '';
            header('Location: ' . $base_url . '/unauthorized.php');
            exit();
        }
        
        $session_timeout = defined('SESSION_TIMEOUT') ? SESSION_TIMEOUT : 7200;
        
        if(isset($_SESSION['login_time'])) {
            if(time() - $_SESSION['login_time'] > $session_timeout) {
                session_unset();
                session_destroy();
                
                if(!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && 
                   strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) == 'xmlhttprequest') {
                    header('Content-Type: application/json');
                    echo json_encode([
                        'success' => false, 
                        'message' => 'Sesión expirada por inactividad',
                        'redirect' => '/index.php'
                    ]);
                    exit();
                }
                
                $base_url = defined('BASE_URL') ? BASE_URL : '';
                header('Location: ' . $base_url . '/index.php?timeout=1');
                exit();
            }
        }
    }

    private function actualizarUltimoAcceso($tabla, $id) {
        try {
            $campo_id = '';
            switch($tabla) {
                case 'usuarios': $campo_id = 'id_usuario'; break;
                case 'conductores': $campo_id = 'id_conductor'; break;
                case 'paramedicos': $campo_id = 'id_paramedico'; break;
                case 'administradores': $campo_id = 'id_admin'; break;
                default: return;
            }
            
            $query = "UPDATE $tabla SET ultimo_acceso = NOW() WHERE $campo_id = :id";
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(":id", $id);
            $stmt->execute();
            
        } catch(Exception $e) {
            error_log("Error al actualizar último acceso: " . $e->getMessage());
        }
    }

    private function logActivity($accion, $tipo_usuario, $id_usuario) {
        try {
            $query = "INSERT INTO logs_actividad 
                      (tipo_usuario, id_usuario, accion, ip_address, user_agent)
                      VALUES (:tipo, :id, :accion, :ip, :agent)";
            
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(":tipo", $tipo_usuario);
            $stmt->bindParam(":id", $id_usuario);
            $stmt->bindParam(":accion", $accion);
            
            $ip = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
            $stmt->bindParam(":ip", $ip);
            
            $agent = $_SERVER['HTTP_USER_AGENT'] ?? 'unknown';
            $stmt->bindParam(":agent", $agent);
            
            $stmt->execute();
            
        } catch(Exception $e) {
            error_log("Error al registrar actividad: " . $e->getMessage());
        }
    }

    private function logFailedAttempt($email, $tipo_usuario) {
        try {
            $query = "INSERT INTO intentos_login_fallidos 
                      (email, tipo_usuario, ip_address)
                      VALUES (:email, :tipo, :ip)";
            
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(":email", $email);
            $stmt->bindParam(":tipo", $tipo_usuario);
            
            $ip = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
            $stmt->bindParam(":ip", $ip);
            
            $stmt->execute();
            
        } catch(Exception $e) {
            error_log("Error al registrar intento fallido: " . $e->getMessage());
        }
    }
    
    public static function isLoggedIn() {
        if(!isset($_SESSION)) {
            session_start();
        }
        return isset($_SESSION['user_type']) && isset($_SESSION['user_id']);
    }

    public static function getUserType() {
        if(!isset($_SESSION)) {
            session_start();
        }
        return isset($_SESSION['user_type']) ? $_SESSION['user_type'] : null;
    }

    public function logout() {
        try {
            if(!isset($_SESSION)) {
                session_start();
            }
            
            if(isset($_SESSION['user_type']) && isset($_SESSION['user_id'])) {
                $this->logActivity('logout', $_SESSION['user_type'], $_SESSION['user_id']);
            }
            
            session_unset();
            session_destroy();
            
            return array('success' => true, 'message' => 'Sesión cerrada correctamente');
            
        } catch(Exception $e) {
            error_log("Error en logout: " . $e->getMessage());
            return array('success' => false, 'message' => 'Error al cerrar sesión');
        }
    }
}
?>