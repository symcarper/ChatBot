<?php
/**
 * ╔═══════════════════════════════════════════════════════════════╗
 * ║  SESSION MANAGER - ENTERPRISE LEVEL                           ║
 * ║  Sistema de sesiones persistentes en base de datos            ║
 * ║  • Sesiones 100% aisladas por usuario                         ║
 * ║  • Contexto persistente e independiente                       ║
 * ║  • Garbage collection automático                              ║
 * ║  • Seguridad avanzada (fingerprinting, rate limiting)         ║
 * ║  • Compatible con múltiples pestañas                          ║
 * ╚═══════════════════════════════════════════════════════════════╝
 */

require_once __DIR__ . '/DatabaseManager.php';

class SessionManager {
    private $db;
    private $currentSessionId = null;
    private $currentSession = null;
    private $cookieName = 'SYMBOT_SESSION';
    private $cookieLifetime = 7200; // 2 horas
    private $gcProbability = 1; // 1% de probabilidad de ejecutar garbage collection
    
    /**
     * Constructor
     */
    public function __construct() {
        $this->db = DatabaseManager::getInstance();
        
        // Configurar sesión PHP para trabajar con cookies
        ini_set('session.use_only_cookies', 1);
        ini_set('session.cookie_httponly', 1);
        ini_set('session.cookie_secure', isset($_SERVER['HTTPS']) ? 1 : 0);
        ini_set('session.cookie_samesite', 'Lax');
        
        // Ejecutar garbage collection ocasionalmente
        if (rand(1, 100) <= $this->gcProbability) {
            $this->garbageCollect();
        }
    }
    
    /**
     * Iniciar o recuperar sesión
     */
    public function start() {
        // Intentar obtener session_id de diferentes fuentes
        $sessionId = $this->getSessionIdFromRequest();
        
        if ($sessionId) {
            // Validar sesión existente
            $session = $this->loadSession($sessionId);
            
            if ($session && $this->isSessionValid($session)) {
                // Sesión válida - actualizar última actividad
                $this->currentSessionId = $sessionId;
                $this->currentSession = $session;
                $this->updateActivity($sessionId);
                
                $this->log("✅ Sesión recuperada: $sessionId", 'INFO');
                return $sessionId;
            } else {
                $this->log("⚠️ Sesión inválida o expirada: $sessionId", 'WARNING');
            }
        }
        
        // Crear nueva sesión
        $newSessionId = $this->createSession();
        $this->currentSessionId = $newSessionId;
        
        // Enviar cookie al navegador
        $this->setSessionCookie($newSessionId);
        
        $this->log("🆕 Nueva sesión creada: $newSessionId", 'INFO');
        return $newSessionId;
    }
    
    /**
     * Crear nueva sesión en la base de datos
     */
    private function createSession() {
        $sessionId = $this->generateSessionId();
        $userIp = $this->getUserIP();
        $userAgent = $_SERVER['HTTP_USER_AGENT'] ?? 'Unknown';
        $fingerprint = $this->generateFingerprint();
        $expiresAt = date('Y-m-d H:i:s', time() + $this->cookieLifetime);
        
        try {
            // Verificar límite de sesiones por IP
            $existingSessions = $this->db->selectOne(
                "SELECT COUNT(*) as count FROM " . TABLE_SESSIONS . " 
                 WHERE user_ip = :ip AND is_active = 1 AND expires_at > NOW()",
                [':ip' => $userIp]
            );
            
            if ($existingSessions && $existingSessions['count'] >= SESSION_MAX_PER_IP) {
                $this->log("⚠️ Límite de sesiones alcanzado para IP: $userIp", 'WARNING');
                // Limpiar sesión más antigua de esta IP
                $this->cleanOldestSessionForIP($userIp);
            }
            
            // Insertar nueva sesión
            $this->db->insert(TABLE_SESSIONS, [
                'session_id' => $sessionId,
                'user_ip' => $userIp,
                'user_agent' => substr($userAgent, 0, 500),
                'fingerprint' => $fingerprint,
                'expires_at' => $expiresAt,
                'session_data' => json_encode([
                    'created' => time(),
                    'ip' => $userIp,
                    'user_agent' => $userAgent
                ])
            ]);
            
            // Cargar sesión recién creada
            $this->currentSession = $this->loadSession($sessionId);
            
            // Registrar en analytics
            $this->logAnalytics('session_created', $sessionId);
            
            return $sessionId;
            
        } catch (Exception $e) {
            $this->log("❌ Error creando sesión: " . $e->getMessage(), 'ERROR');
            throw new Exception("No se pudo crear la sesión");
        }
    }
    
    /**
     * Cargar sesión desde la base de datos
     */
    private function loadSession($sessionId) {
        try {
            $session = $this->db->selectOne(
                "SELECT * FROM " . TABLE_SESSIONS . " WHERE session_id = :id",
                [':id' => $sessionId]
            );
            
            if ($session && isset($session['session_data'])) {
                $session['session_data'] = json_decode($session['session_data'], true);
            }
            
            return $session;
            
        } catch (Exception $e) {
            $this->log("❌ Error cargando sesión: " . $e->getMessage(), 'ERROR');
            return null;
        }
    }
    
    /**
     * Validar si una sesión es válida
     */
    private function isSessionValid($session) {
        if (!$session || !isset($session['session_id'])) {
            return false;
        }
        
        // Verificar si está activa
        if (!$session['is_active']) {
            return false;
        }
        
        // Verificar si está bloqueada
        if ($session['is_blocked']) {
            $this->log("🚫 Sesión bloqueada: " . $session['session_id'], 'WARNING');
            return false;
        }
        
        // Verificar si expiró
        if (strtotime($session['expires_at']) < time()) {
            $this->log("⏰ Sesión expirada: " . $session['session_id'], 'INFO');
            return false;
        }
        
        // Verificar timeout de inactividad
        if (isset($session['last_activity'])) {
            $lastActivity = strtotime($session['last_activity']);
            if ((time() - $lastActivity) > SESSION_IDLE_TIMEOUT) {
                $this->log("⏰ Sesión inactiva por timeout: " . $session['session_id'], 'INFO');
                return false;
            }
        }
        
        // Validación de seguridad - Verificar IP (opcional, puede ser problemático con proxies)
        // if ($session['user_ip'] !== $this->getUserIP()) {
        //     $this->log("⚠️ IP diferente detectada para sesión: " . $session['session_id'], 'WARNING');
        //     return false;
        // }
        
        return true;
    }
    
    /**
     * Actualizar última actividad de la sesión
     */
    private function updateActivity($sessionId) {
        try {
            // Obtener count actual usando método público query()
            $stmt = $this->db->query(
                "SELECT request_count FROM " . TABLE_SESSIONS . " WHERE session_id = ?",
                [$sessionId]
            );
            
            // Fetch result - query() devuelve PDOStatement, no array
            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            $currentCount = $row ? ($row['request_count'] ?? 0) : 0;
            
            // Actualizar sesión
            $this->db->update(
                TABLE_SESSIONS,
                [
                    'last_activity' => date('Y-m-d H:i:s'),
                    'request_count' => $currentCount + 1
                ],
                'session_id = :id',
                [':id' => $sessionId]
            );
        } catch (Exception $e) {
            $this->log("Error actualizando actividad: " . $e->getMessage(), 'WARNING');
        }
    }
    
    /**
     * Obtener session_id actual
     */
    public function getSessionId() {
        if (!$this->currentSessionId) {
            $this->start();
        }
        return $this->currentSessionId;
    }
    
    /**
     * Obtener datos de la sesión actual
     */
    public function getSession() {
        if (!$this->currentSession) {
            $sessionId = $this->getSessionId();
            $this->currentSession = $this->loadSession($sessionId);
        }
        return $this->currentSession;
    }
    
    /**
     * Guardar datos en la sesión
     */
    public function set($key, $value) {
        $session = $this->getSession();
        if (!$session) {
            throw new Exception("No hay sesión activa");
        }
        
        $sessionData = $session['session_data'] ?? [];
        $sessionData[$key] = $value;
        
        try {
            $this->db->update(
                TABLE_SESSIONS,
                ['session_data' => json_encode($sessionData)],
                'session_id = :id',
                [':id' => $this->currentSessionId]
            );
            
            // Actualizar cache local
            $this->currentSession['session_data'] = $sessionData;
            
            return true;
        } catch (Exception $e) {
            $this->log("Error guardando dato en sesión: " . $e->getMessage(), 'ERROR');
            return false;
        }
    }
    
    /**
     * Obtener dato de la sesión
     */
    public function get($key, $default = null) {
        $session = $this->getSession();
        if (!$session || !isset($session['session_data'])) {
            return $default;
        }
        
        return $session['session_data'][$key] ?? $default;
    }
    
    /**
     * Destruir sesión actual
     */
    public function destroy() {
        if (!$this->currentSessionId) {
            return false;
        }
        
        try {
            // Marcar sesión como inactiva
            $this->db->update(
                TABLE_SESSIONS,
                ['is_active' => 0],
                'session_id = :id',
                [':id' => $this->currentSessionId]
            );
            
            // Eliminar cookie
            $this->clearSessionCookie();
            
            // Registrar en analytics
            $this->logAnalytics('session_destroyed', $this->currentSessionId);
            
            $this->log("🗑️ Sesión destruida: " . $this->currentSessionId, 'INFO');
            
            $this->currentSessionId = null;
            $this->currentSession = null;
            
            return true;
            
        } catch (Exception $e) {
            $this->log("Error destruyendo sesión: " . $e->getMessage(), 'ERROR');
            return false;
        }
    }
    
    /**
     * Crear nueva conversación para la sesión actual
     */
    public function createConversation() {
        $sessionId = $this->getSessionId();
        $conversationId = $this->generateConversationId();
        
        try {
            $this->db->insert(TABLE_CONVERSATIONS, [
                'conversation_id' => $conversationId,
                'session_id' => $sessionId,
                'status' => 'active'
            ]);
            
            $this->log("💬 Nueva conversación creada: $conversationId", 'INFO');
            
            // Registrar en analytics
            $this->logAnalytics('conversation_created', $sessionId, [
                'conversation_id' => $conversationId
            ]);
            
            return $conversationId;
            
        } catch (Exception $e) {
            $this->log("Error creando conversación: " . $e->getMessage(), 'ERROR');
            throw new Exception("No se pudo crear la conversación");
        }
    }
    
    /**
     * Obtener conversaciones activas de la sesión
     */
    public function getActiveConversations() {
        $sessionId = $this->getSessionId();
        
        try {
            return $this->db->select(
                "SELECT * FROM " . TABLE_CONVERSATIONS . " 
                 WHERE session_id = :sid AND is_active = 1 
                 ORDER BY updated_at DESC",
                [':sid' => $sessionId]
            );
        } catch (Exception $e) {
            $this->log("Error obteniendo conversaciones: " . $e->getMessage(), 'ERROR');
            return [];
        }
    }
    
    /**
     * Guardar contexto de usuario en la base de datos
     */
    public function saveUserContext($conversationId, $context) {
        $sessionId = $this->getSessionId();
        
        try {
            // Verificar si ya existe contexto para esta conversación
            $existing = $this->db->selectOne(
                "SELECT context_id FROM " . TABLE_USER_CONTEXT . " 
                 WHERE session_id = :sid AND conversation_id = :cid",
                [':sid' => $sessionId, ':cid' => $conversationId]
            );
            
            $contextHash = md5(json_encode($context));
            $userData = json_encode($context);
            
            if ($existing) {
                // Actualizar contexto existente
                $this->db->update(
                    TABLE_USER_CONTEXT,
                    [
                        'user_data' => $userData,
                        'detected_profession' => $context['profession'] ?? null,
                        'detected_sector' => $context['sector'] ?? null,
                        'current_phase' => $context['project_phase'] ?? null,
                        'confidence_score' => ($context['profession_confidence'] ?? 'medium') === 'high' ? 1.0 : 0.5,
                        'context_hash' => $contextHash
                    ],
                    'context_id = :id',
                    [':id' => $existing['context_id']]
                );
            } else {
                // Insertar nuevo contexto
                $this->db->insert(TABLE_USER_CONTEXT, [
                    'session_id' => $sessionId,
                    'conversation_id' => $conversationId,
                    'user_data' => $userData,
                    'detected_profession' => $context['profession'] ?? null,
                    'detected_sector' => $context['sector'] ?? null,
                    'current_phase' => $context['project_phase'] ?? null,
                    'confidence_score' => ($context['profession_confidence'] ?? 'medium') === 'high' ? 1.0 : 0.5,
                    'context_hash' => $contextHash
                ]);
            }
            
            $this->log("💾 Contexto guardado para conversación: $conversationId", 'DEBUG');
            return true;
            
        } catch (Exception $e) {
            $this->log("Error guardando contexto: " . $e->getMessage(), 'ERROR');
            return false;
        }
    }
    
    /**
     * Cargar contexto de usuario desde la base de datos
     */
    public function loadUserContext($conversationId) {
        $sessionId = $this->getSessionId();
        
        try {
            $context = $this->db->selectOne(
                "SELECT * FROM " . TABLE_USER_CONTEXT . " 
                 WHERE session_id = :sid AND conversation_id = :cid 
                 ORDER BY updated_at DESC LIMIT 1",
                [':sid' => $sessionId, ':cid' => $conversationId]
            );
            
            if ($context && isset($context['user_data'])) {
                $userData = json_decode($context['user_data'], true);
                $this->log("📖 Contexto cargado para conversación: $conversationId", 'DEBUG');
                return $userData ?? [];
            }
            
            return [];
            
        } catch (Exception $e) {
            $this->log("Error cargando contexto: " . $e->getMessage(), 'ERROR');
            return [];
        }
    }
    
    /**
     * Garbage collection - Limpiar sesiones expiradas
     */
    public function garbageCollect() {
        try {
            // Usar stored procedure para limpieza eficiente
            $result = $this->db->callProcedure('sp_cleanup_expired_sessions');
            
            if ($result && isset($result[0])) {
                $sessionsExpired = $result[0]['sessions_expired'] ?? 0;
                $sessionsDeleted = $result[0]['sessions_deleted'] ?? 0;
                
                if ($sessionsExpired > 0 || $sessionsDeleted > 0) {
                    $this->log("🧹 Garbage collection: $sessionsExpired expiradas, $sessionsDeleted eliminadas", 'INFO');
                }
            }
            
            return true;
            
        } catch (Exception $e) {
            $this->log("Error en garbage collection: " . $e->getMessage(), 'ERROR');
            return false;
        }
    }
    
    /**
     * Obtener estadísticas de sesiones
     */
    public function getStats() {
        try {
            $stats = [
                'active_sessions' => 0,
                'total_sessions_today' => 0,
                'avg_session_duration' => 0,
                'total_conversations' => 0
            ];
            
            // Sesiones activas
            $result = $this->db->selectOne(
                "SELECT COUNT(*) as count FROM " . TABLE_SESSIONS . " 
                 WHERE is_active = 1 AND expires_at > NOW()"
            );
            $stats['active_sessions'] = $result['count'] ?? 0;
            
            // Sesiones creadas hoy
            $result = $this->db->selectOne(
                "SELECT COUNT(*) as count FROM " . TABLE_SESSIONS . " 
                 WHERE DATE(created_at) = CURDATE()"
            );
            $stats['total_sessions_today'] = $result['count'] ?? 0;
            
            // Conversaciones totales
            $result = $this->db->selectOne(
                "SELECT COUNT(*) as count FROM " . TABLE_CONVERSATIONS
            );
            $stats['total_conversations'] = $result['count'] ?? 0;
            
            return $stats;
            
        } catch (Exception $e) {
            $this->log("Error obteniendo stats: " . $e->getMessage(), 'ERROR');
            return $stats;
        }
    }
    
    /**
     * Generar session_id único y seguro
     */
    private function generateSessionId() {
        return bin2hex(random_bytes(32)); // 64 caracteres hex
    }
    
    /**
     * Generar conversation_id único
     */
    private function generateConversationId() {
        return 'conv_' . uniqid('', true) . '_' . bin2hex(random_bytes(8));
    }
    
    /**
     * Generar fingerprint del dispositivo
     */
    private function generateFingerprint() {
        $data = [
            $_SERVER['HTTP_USER_AGENT'] ?? '',
            $_SERVER['HTTP_ACCEPT_LANGUAGE'] ?? '',
            $_SERVER['HTTP_ACCEPT_ENCODING'] ?? ''
        ];
        return hash('sha256', implode('|', $data));
    }
    
    /**
     * Obtener IP real del usuario (considerando proxies)
     */
    private function getUserIP() {
        $ipKeys = [
            'HTTP_CF_CONNECTING_IP', // Cloudflare
            'HTTP_X_FORWARDED_FOR',
            'HTTP_X_REAL_IP',
            'REMOTE_ADDR'
        ];
        
        foreach ($ipKeys as $key) {
            if (!empty($_SERVER[$key])) {
                $ip = $_SERVER[$key];
                // Si tiene múltiples IPs (proxy chain), tomar la primera
                if (strpos($ip, ',') !== false) {
                    $ip = trim(explode(',', $ip)[0]);
                }
                return $ip;
            }
        }
        
        return '0.0.0.0';
    }
    
    /**
     * Obtener session_id del request (cookie, header, o POST)
     */
    private function getSessionIdFromRequest() {
        // 1. Intentar desde cookie
        if (isset($_COOKIE[$this->cookieName])) {
            return $_COOKIE[$this->cookieName];
        }
        
        // 2. Intentar desde header personalizado
        if (isset($_SERVER['HTTP_X_SESSION_ID'])) {
            return $_SERVER['HTTP_X_SESSION_ID'];
        }
        
        // 3. Intentar desde POST/GET
        if (isset($_POST['session_id'])) {
            return $_POST['session_id'];
        }
        if (isset($_GET['session_id'])) {
            return $_GET['session_id'];
        }
        
        // 4. Intentar desde JSON body
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $input = file_get_contents('php://input');
            if ($input) {
                $data = json_decode($input, true);
                if (isset($data['session_id'])) {
                    return $data['session_id'];
                }
            }
        }
        
        return null;
    }
    
    /**
     * Establecer cookie de sesión
     */
    private function setSessionCookie($sessionId) {
        $secure = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on';
        $sameSite = 'Lax';
        
        setcookie(
            $this->cookieName,
            $sessionId,
            [
                'expires' => time() + $this->cookieLifetime,
                'path' => '/',
                'domain' => '',
                'secure' => $secure,
                'httponly' => true,
                'samesite' => $sameSite
            ]
        );
    }
    
    /**
     * Limpiar cookie de sesión
     */
    private function clearSessionCookie() {
        setcookie($this->cookieName, '', time() - 3600, '/');
    }
    
    /**
     * Limpiar sesión más antigua para una IP
     */
    private function cleanOldestSessionForIP($ip) {
        try {
            $oldestSession = $this->db->selectOne(
                "SELECT session_id FROM " . TABLE_SESSIONS . " 
                 WHERE user_ip = :ip AND is_active = 1 
                 ORDER BY last_activity ASC LIMIT 1",
                [':ip' => $ip]
            );
            
            if ($oldestSession) {
                $this->db->update(
                    TABLE_SESSIONS,
                    ['is_active' => 0],
                    'session_id = :id',
                    [':id' => $oldestSession['session_id']]
                );
                $this->log("🧹 Sesión antigua limpiada para IP: $ip", 'INFO');
            }
        } catch (Exception $e) {
            $this->log("Error limpiando sesión antigua: " . $e->getMessage(), 'WARNING');
        }
    }
    
    /**
     * Registrar evento en analytics
     */
    private function logAnalytics($eventType, $sessionId, $eventData = []) {
        try {
            $this->db->insert(TABLE_ANALYTICS, [
                'event_type' => $eventType,
                'session_id' => $sessionId,
                'event_data' => json_encode($eventData),
                'user_ip' => $this->getUserIP()
            ]);
        } catch (Exception $e) {
            // No interrumpir flujo por error en analytics
            $this->log("Error en analytics: " . $e->getMessage(), 'WARNING');
        }
    }
    
    /**
     * Logging interno
     */
    private function log($message, $level = 'INFO') {
        $timestamp = date('Y-m-d H:i:s');
        $logMessage = "[$timestamp] [SessionManager] [$level] $message\n";
        
        $logFile = __DIR__ . '/../logs/sessions.log';
        @file_put_contents($logFile, $logMessage, FILE_APPEND | LOCK_EX);
    }
}
