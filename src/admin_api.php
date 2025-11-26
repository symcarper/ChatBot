<?php
/**
 * ═══════════════════════════════════════════════════════════════════
 * 🔧 ADMIN API - Panel de Administración Enterprise
 * ═══════════════════════════════════════════════════════════════════
 * Proporciona estadísticas y datos para el panel de administración
 * 
 * @author SYMBOT Enterprise Team
 * @version 2.0
 */

// Prevenir acceso directo
if (!defined('ADMIN_ACCESS')) {
    define('ADMIN_ACCESS', true);
}

// Headers CORS y JSON
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

// Manejar preflight OPTIONS
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

// ═══════════════════════════════════════════════════════════════════
// 📦 CARGAR DEPENDENCIAS
// ═══════════════════════════════════════════════════════════════════

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/DatabaseManager.php';

// ═══════════════════════════════════════════════════════════════════
// 🔐 FUNCIÓN AUXILIAR: Verificar si DB está disponible
// ═══════════════════════════════════════════════════════════════════

function isDatabaseAvailable() {
    try {
        $db = DatabaseManager::getInstance();
        return $db->healthCheck();
    } catch (Exception $e) {
        return false;
    }
}

// ═══════════════════════════════════════════════════════════════════
// 📊 FUNCIÓN: Obtener estadísticas generales
// ═══════════════════════════════════════════════════════════════════

function getStats() {
    try {
        $db = DatabaseManager::getInstance();
        $stats = [];
        
        // Sesiones activas
        $result = $db->select("SELECT COUNT(*) as count FROM v_active_sessions");
        $stats['sessions_active'] = $result[0]['count'] ?? 0;
        
        // Conversaciones activas
        $result = $db->select("SELECT COUNT(*) as count FROM v_active_conversations");
        $stats['conversations_active'] = $result[0]['count'] ?? 0;
        
        // Total de mensajes
        $result = $db->select("SELECT COUNT(*) as count FROM chatbot_messages");
        $stats['messages_total'] = $result[0]['count'] ?? 0;
        
        // Entradas en cache
        $result = $db->select("SELECT COUNT(*) as count FROM chatbot_cache WHERE expires_at > NOW()");
        $stats['cache_entries'] = $result[0]['count'] ?? 0;
        
        // Tamaño de la base de datos
        $result = $db->select("
            SELECT 
                ROUND(SUM(data_length + index_length) / 1024 / 1024, 2) AS size_mb
            FROM information_schema.TABLES
            WHERE table_schema = '" . DB_NAME . "'
        ");
        $stats['db_size_mb'] = $result[0]['size_mb'] ?? 0;
        
        // Sesiones de hoy
        $result = $db->select("
            SELECT COUNT(*) as count 
            FROM chatbot_sessions 
            WHERE DATE(created_at) = CURDATE()
        ");
        $stats['total_sessions_today'] = $result[0]['count'] ?? 0;
        
        // Mensajes de hoy
        $result = $db->select("
            SELECT COUNT(*) as count 
            FROM chatbot_messages 
            WHERE DATE(created_at) = CURDATE()
        ");
        $stats['messages_today'] = $result[0]['count'] ?? 0;
        
        return $stats;
        
    } catch (Exception $e) {
        error_log("Error obteniendo estadísticas: " . $e->getMessage());
        return [
            'sessions_active' => 0,
            'conversations_active' => 0,
            'messages_total' => 0,
            'cache_entries' => 0,
            'db_size_mb' => 0,
            'total_sessions_today' => 0,
            'messages_today' => 0
        ];
    }
}

// ═══════════════════════════════════════════════════════════════════
// 👥 FUNCIÓN: Obtener sesiones activas
// ═══════════════════════════════════════════════════════════════════

function getActiveSessions($limit = 20) {
    try {
        $db = DatabaseManager::getInstance();
        
        $sessions = $db->select("
            SELECT 
                session_id,
                user_ip,
                created_at,
                last_activity,
                message_count
            FROM v_active_sessions
            ORDER BY last_activity DESC
            LIMIT ?
        ", [$limit]);
        
        return $sessions;
        
    } catch (Exception $e) {
        error_log("Error obteniendo sesiones: " . $e->getMessage());
        return [];
    }
}

// ═══════════════════════════════════════════════════════════════════
// 💬 FUNCIÓN: Obtener conversaciones activas
// ═══════════════════════════════════════════════════════════════════

function getActiveConversations($limit = 20) {
    try {
        $db = DatabaseManager::getInstance();
        
        $conversations = $db->select("
            SELECT 
                conversation_id,
                detected_profession,
                detected_sector,
                current_phase,
                message_count,
                duration_minutes
            FROM v_active_conversations
            ORDER BY last_message DESC
            LIMIT ?
        ", [$limit]);
        
        return $conversations;
        
    } catch (Exception $e) {
        error_log("Error obteniendo conversaciones: " . $e->getMessage());
        return [];
    }
}

// ═══════════════════════════════════════════════════════════════════
// 📈 FUNCIÓN: Obtener estadísticas de cache
// ═══════════════════════════════════════════════════════════════════

function getCacheStats() {
    try {
        $db = DatabaseManager::getInstance();
        
        $result = $db->select("SELECT * FROM v_cache_stats LIMIT 1");
        
        return $result[0] ?? [
            'total_entries' => 0,
            'valid_entries' => 0,
            'expired_entries' => 0,
            'hit_rate' => 0,
            'total_size_mb' => 0
        ];
        
    } catch (Exception $e) {
        error_log("Error obteniendo stats de cache: " . $e->getMessage());
        return [
            'total_entries' => 0,
            'valid_entries' => 0,
            'expired_entries' => 0,
            'hit_rate' => 0,
            'total_size_mb' => 0
        ];
    }
}

// ═══════════════════════════════════════════════════════════════════
// 🚦 FUNCIÓN: Obtener estado de rate limiting
// ═══════════════════════════════════════════════════════════════════

function getRateLimitStatus($limit = 10) {
    try {
        $db = DatabaseManager::getInstance();
        
        $limits = $db->select("
            SELECT * 
            FROM v_rate_limit_status
            ORDER BY request_count DESC
            LIMIT ?
        ", [$limit]);
        
        return $limits;
        
    } catch (Exception $e) {
        error_log("Error obteniendo rate limits: " . $e->getMessage());
        return [];
    }
}

// ═══════════════════════════════════════════════════════════════════
// 🌐 FUNCIÓN: Obtener analytics detallados
// ═══════════════════════════════════════════════════════════════════

function getAnalytics($days = 7) {
    try {
        $db = DatabaseManager::getInstance();
        
        $analytics = $db->select("
            SELECT 
                DATE(event_date) as date,
                SUM(total_sessions) as sessions,
                SUM(total_messages) as messages,
                AVG(avg_response_time) as avg_response_time
            FROM chatbot_analytics
            WHERE event_date >= DATE_SUB(CURDATE(), INTERVAL ? DAY)
            GROUP BY DATE(event_date)
            ORDER BY date DESC
        ", [$days]);
        
        return $analytics;
        
    } catch (Exception $e) {
        error_log("Error obteniendo analytics: " . $e->getMessage());
        return [];
    }
}

// ═══════════════════════════════════════════════════════════════════
// 🎯 ROUTER: Manejar peticiones
// ═══════════════════════════════════════════════════════════════════

try {
    // Verificar que la BD esté disponible
    if (!isDatabaseAvailable()) {
        throw new Exception('Base de datos no disponible. Verifica la configuración.');
    }
    
    $action = $_GET['action'] ?? 'stats';
    
    switch ($action) {
        case 'stats':
            // Retornar estadísticas completas para el dashboard
            $response = [
                'success' => true,
                'stats' => getStats(),
                'sessions' => getActiveSessions(20),
                'conversations' => getActiveConversations(20),
                'cache_stats' => getCacheStats(),
                'rate_limits' => getRateLimitStatus(10)
            ];
            break;
            
        case 'analytics':
            $days = isset($_GET['days']) ? intval($_GET['days']) : 7;
            $response = [
                'success' => true,
                'analytics' => getAnalytics($days)
            ];
            break;
            
        case 'health':
            // Verificar salud del sistema
            $db = DatabaseManager::getInstance();
            $health = $db->healthCheck();
            $response = [
                'success' => true,
                'healthy' => $health,
                'timestamp' => date('Y-m-d H:i:s')
            ];
            break;
            
        default:
            throw new Exception('Acción no válida');
    }
    
    echo json_encode($response, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
    
} catch (Exception $e) {
    error_log("Error en admin_api.php: " . $e->getMessage());
    
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage(),
        'help' => 'Verifica que la base de datos esté instalada ejecutando database/install.php'
    ], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
}
