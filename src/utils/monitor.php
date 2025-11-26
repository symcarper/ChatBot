<?php
/**
 * ╔═══════════════════════════════════════════════════════════════╗
 * ║  MONITOR DE CARGA EN TIEMPO REAL - 300 USUARIOS              ║
 * ║  Herramienta para verificar la salud del sistema             ║
 * ║                                                               ║
 * ║  USO:                                                         ║
 * ║  - Desde navegador: http://tu-dominio.com/src/utils/monitor_load.php ║
 * ║  - Desde CLI: php src/utils/monitor_load.php                 ║
 * ╚═══════════════════════════════════════════════════════════════╝
 */

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../DatabaseManager.php';

class LoadMonitor {
    private $db;
    
    public function __construct() {
        $this->db = DatabaseManager::getInstance();
    }
    
    /**
     * Obtener métricas de carga actual
     */
    public function getLoadMetrics() {
        $metrics = [
            'timestamp' => date('Y-m-d H:i:s'),
            'system' => $this->getSystemMetrics(),
            'database' => $this->getDatabaseMetrics(),
            'sessions' => $this->getSessionMetrics(),
            'conversations' => $this->getConversationMetrics(),
            'cache' => $this->getCacheMetrics(),
            'status' => 'ok'
        ];
        
        // Determinar estado del sistema
        $metrics['status'] = $this->determineStatus($metrics);
        $metrics['alerts'] = $this->getAlerts($metrics);
        
        return $metrics;
    }
    
    /**
     * Métricas del sistema PHP
     */
    private function getSystemMetrics() {
        return [
            'memory' => [
                'used' => round(memory_get_usage(true) / 1024 / 1024, 2) . ' MB',
                'peak' => round(memory_get_peak_usage(true) / 1024 / 1024, 2) . ' MB',
                'limit' => ini_get('memory_limit'),
                'percentage' => round((memory_get_usage(true) / $this->parseMemoryLimit(ini_get('memory_limit'))) * 100, 2)
            ],
            'execution_time' => [
                'max' => ini_get('max_execution_time') . 's',
                'current' => round(microtime(true) - $_SERVER['REQUEST_TIME_FLOAT'], 2) . 's'
            ],
            'server_load' => $this->getServerLoad()
        ];
    }
    
    /**
     * Métricas de base de datos
     */
    private function getDatabaseMetrics() {
        try {
            // Conexiones activas
            $connections = $this->db->selectOne("SHOW STATUS LIKE 'Threads_connected'");
            $maxConnections = $this->db->selectOne("SHOW VARIABLES LIKE 'max_connections'");
            
            // Queries por segundo
            $uptime = $this->db->selectOne("SHOW STATUS LIKE 'Uptime'");
            $questions = $this->db->selectOne("SHOW STATUS LIKE 'Questions'");
            $qps = $uptime['Value'] > 0 ? round($questions['Value'] / $uptime['Value'], 2) : 0;
            
            // Tamaño de base de datos
            $dbSize = $this->db->selectOne(
                "SELECT SUM(data_length + index_length) / 1024 / 1024 AS size_mb 
                 FROM information_schema.TABLES 
                 WHERE table_schema = :db",
                [':db' => DB_NAME]
            );
            
            // Slow queries
            $slowQueries = $this->db->selectOne("SHOW STATUS LIKE 'Slow_queries'");
            
            return [
                'connections' => [
                    'active' => (int)$connections['Value'],
                    'max' => (int)$maxConnections['Value'],
                    'percentage' => round(((int)$connections['Value'] / (int)$maxConnections['Value']) * 100, 2)
                ],
                'queries_per_second' => $qps,
                'database_size_mb' => round($dbSize['size_mb'], 2),
                'slow_queries' => (int)$slowQueries['Value'],
                'pool_size' => DB_POOL_SIZE,
                'status' => 'connected'
            ];
            
        } catch (Exception $e) {
            return [
                'status' => 'error',
                'error' => $e->getMessage()
            ];
        }
    }
    
    /**
     * Métricas de sesiones activas
     */
    private function getSessionMetrics() {
        try {
            // Sesiones activas
            $activeSessions = $this->db->selectOne(
                "SELECT COUNT(*) as count FROM " . TABLE_SESSIONS . " 
                 WHERE is_active = 1 AND expires_at > NOW()"
            );
            
            // Sesiones por hora (últimas 24h)
            $sessionsPerHour = $this->db->selectOne(
                "SELECT COUNT(*) as count FROM " . TABLE_SESSIONS . " 
                 WHERE created_at >= DATE_SUB(NOW(), INTERVAL 1 HOUR)"
            );
            
            // Sesiones por IP única
            $uniqueIPs = $this->db->selectOne(
                "SELECT COUNT(DISTINCT user_ip) as count FROM " . TABLE_SESSIONS . " 
                 WHERE is_active = 1 AND expires_at > NOW()"
            );
            
            // Total de requests
            $totalRequests = $this->db->selectOne(
                "SELECT SUM(request_count) as total FROM " . TABLE_SESSIONS . " 
                 WHERE is_active = 1 AND expires_at > NOW()"
            );
            
            return [
                'active_sessions' => (int)$activeSessions['count'],
                'sessions_last_hour' => (int)$sessionsPerHour['count'],
                'unique_ips' => (int)$uniqueIPs['count'],
                'total_requests' => (int)($totalRequests['total'] ?? 0),
                'max_per_ip' => SESSION_MAX_PER_IP,
                'capacity_percentage' => round(((int)$activeSessions['count'] / 300) * 100, 2) // 300 usuarios target
            ];
            
        } catch (Exception $e) {
            return ['error' => $e->getMessage()];
        }
    }
    
    /**
     * Métricas de conversaciones
     */
    private function getConversationMetrics() {
        try {
            // Conversaciones activas
            $activeConversations = $this->db->selectOne(
                "SELECT COUNT(*) as count FROM " . TABLE_CONVERSATIONS . " 
                 WHERE is_active = 1 AND status = 'active'"
            );
            
            // Mensajes totales
            $totalMessages = $this->db->selectOne(
                "SELECT COUNT(*) as count FROM " . TABLE_MESSAGES
            );
            
            // Mensajes en la última hora
            $recentMessages = $this->db->selectOne(
                "SELECT COUNT(*) as count FROM " . TABLE_MESSAGES . " 
                 WHERE created_at >= DATE_SUB(NOW(), INTERVAL 1 HOUR)"
            );
            
            // Promedio de mensajes por conversación
            $avgMessages = $this->db->selectOne(
                "SELECT AVG(message_count) as avg FROM " . TABLE_CONVERSATIONS . " 
                 WHERE is_active = 1"
            );
            
            return [
                'active_conversations' => (int)$activeConversations['count'],
                'total_messages' => (int)$totalMessages['count'],
                'messages_last_hour' => (int)$recentMessages['count'],
                'avg_messages_per_conversation' => round($avgMessages['avg'] ?? 0, 2)
            ];
            
        } catch (Exception $e) {
            return ['error' => $e->getMessage()];
        }
    }
    
    /**
     * Métricas de cache
     */
    private function getCacheMetrics() {
        $cacheDir = __DIR__ . '/../logs/cache';
        
        if (!is_dir($cacheDir)) {
            return ['status' => 'not_configured'];
        }
        
        $cacheFiles = glob($cacheDir . '/*');
        $totalSize = 0;
        $hitCount = 0;
        
        foreach ($cacheFiles as $file) {
            if (is_file($file)) {
                $totalSize += filesize($file);
                
                // Leer hit count del archivo
                $content = @file_get_contents($file);
                if ($content) {
                    $data = @json_decode($content, true);
                    if (isset($data['hit_count'])) {
                        $hitCount += $data['hit_count'];
                    }
                }
            }
        }
        
        return [
            'cache_files' => count($cacheFiles),
            'total_size_mb' => round($totalSize / 1024 / 1024, 2),
            'hit_count' => $hitCount,
            'status' => DB_CACHE_ENABLED ? 'enabled' : 'disabled'
        ];
    }
    
    /**
     * Determinar estado general del sistema
     */
    private function determineStatus($metrics) {
        $alerts = [];
        
        // Verificar memoria
        if ($metrics['system']['memory']['percentage'] > 80) {
            return 'critical';
        } elseif ($metrics['system']['memory']['percentage'] > 60) {
            $alerts[] = 'memory_high';
        }
        
        // Verificar conexiones de BD
        if (isset($metrics['database']['connections']['percentage']) && 
            $metrics['database']['connections']['percentage'] > 80) {
            return 'critical';
        } elseif (isset($metrics['database']['connections']['percentage']) && 
                  $metrics['database']['connections']['percentage'] > 60) {
            $alerts[] = 'connections_high';
        }
        
        // Verificar sesiones activas
        if ($metrics['sessions']['active_sessions'] > 280) {
            return 'warning';
        }
        
        return empty($alerts) ? 'ok' : 'warning';
    }
    
    /**
     * Obtener alertas del sistema
     */
    private function getAlerts($metrics) {
        $alerts = [];
        
        // Alertas de memoria
        if ($metrics['system']['memory']['percentage'] > 80) {
            $alerts[] = [
                'level' => 'critical',
                'message' => 'Memoria crítica: ' . $metrics['system']['memory']['percentage'] . '%',
                'recommendation' => 'Considerar aumentar memory_limit o reiniciar el servidor'
            ];
        }
        
        // Alertas de conexiones
        if (isset($metrics['database']['connections']['percentage']) && 
            $metrics['database']['connections']['percentage'] > 70) {
            $alerts[] = [
                'level' => 'warning',
                'message' => 'Alto uso de conexiones DB: ' . $metrics['database']['connections']['percentage'] . '%',
                'recommendation' => 'Verificar pool de conexiones y cerrar conexiones inactivas'
            ];
        }
        
        // Alertas de sesiones
        if ($metrics['sessions']['active_sessions'] > 280) {
            $alerts[] = [
                'level' => 'warning',
                'message' => 'Cerca del límite de usuarios simultáneos: ' . $metrics['sessions']['active_sessions'] . '/300',
                'recommendation' => 'Monitorear carga y preparar escalado si es necesario'
            ];
        }
        
        // Alertas de slow queries
        if (isset($metrics['database']['slow_queries']) && $metrics['database']['slow_queries'] > 100) {
            $alerts[] = [
                'level' => 'warning',
                'message' => 'Queries lentas detectadas: ' . $metrics['database']['slow_queries'],
                'recommendation' => 'Optimizar índices y revisar queries complejas'
            ];
        }
        
        return $alerts;
    }
    
    /**
     * Parsear memory_limit a bytes
     */
    private function parseMemoryLimit($limit) {
        $limit = trim($limit);
        $last = strtolower($limit[strlen($limit)-1]);
        $value = (int)$limit;
        
        switch($last) {
            case 'g': $value *= 1024;
            case 'm': $value *= 1024;
            case 'k': $value *= 1024;
        }
        
        return $value;
    }
    
    /**
     * Obtener carga del servidor
     */
    private function getServerLoad() {
        if (function_exists('sys_getloadavg')) {
            $load = sys_getloadavg();
            return [
                '1min' => round($load[0], 2),
                '5min' => round($load[1], 2),
                '15min' => round($load[2], 2)
            ];
        }
        return null;
    }
    
    /**
     * Mostrar reporte en consola
     */
    public function displayReport() {
        $metrics = $this->getLoadMetrics();
        
        echo "\n";
        echo "╔════════════════════════════════════════════════════════════════╗\n";
        echo "║         MONITOR DE CARGA - CHATBOT UNIVERSITARIO              ║\n";
        echo "╚════════════════════════════════════════════════════════════════╝\n";
        echo "\n";
        echo "⏰ Timestamp: " . $metrics['timestamp'] . "\n";
        echo "📊 Estado: " . $this->getStatusEmoji($metrics['status']) . " " . strtoupper($metrics['status']) . "\n";
        echo "\n";
        
        // Sistema
        echo "🖥️  SISTEMA PHP:\n";
        echo "   Memoria Usada: " . $metrics['system']['memory']['used'] . " / " . $metrics['system']['memory']['limit'];
        echo " (" . $metrics['system']['memory']['percentage'] . "%)\n";
        echo "   Memoria Pico: " . $metrics['system']['memory']['peak'] . "\n";
        if ($metrics['system']['server_load']) {
            echo "   Carga: " . $metrics['system']['server_load']['1min'] . " (1m) ";
            echo $metrics['system']['server_load']['5min'] . " (5m) ";
            echo $metrics['system']['server_load']['15min'] . " (15m)\n";
        }
        echo "\n";
        
        // Base de datos
        echo "💾 BASE DE DATOS:\n";
        if ($metrics['database']['status'] === 'connected') {
            echo "   Conexiones: " . $metrics['database']['connections']['active'] . " / " . $metrics['database']['connections']['max'];
            echo " (" . $metrics['database']['connections']['percentage'] . "%)\n";
            echo "   Pool Size: " . $metrics['database']['pool_size'] . " conexiones\n";
            echo "   Queries/seg: " . $metrics['database']['queries_per_second'] . "\n";
            echo "   Tamaño BD: " . $metrics['database']['database_size_mb'] . " MB\n";
            echo "   Slow Queries: " . $metrics['database']['slow_queries'] . "\n";
        } else {
            echo "   ❌ Error: " . $metrics['database']['error'] . "\n";
        }
        echo "\n";
        
        // Sesiones
        echo "👥 SESIONES DE USUARIOS:\n";
        echo "   Sesiones Activas: " . $metrics['sessions']['active_sessions'] . " / 300";
        echo " (" . $metrics['sessions']['capacity_percentage'] . "%)\n";
        echo "   IPs Únicas: " . $metrics['sessions']['unique_ips'] . "\n";
        echo "   Nuevas (última hora): " . $metrics['sessions']['sessions_last_hour'] . "\n";
        echo "   Total Requests: " . $metrics['sessions']['total_requests'] . "\n";
        echo "\n";
        
        // Conversaciones
        echo "💬 CONVERSACIONES:\n";
        echo "   Activas: " . $metrics['conversations']['active_conversations'] . "\n";
        echo "   Mensajes Totales: " . $metrics['conversations']['total_messages'] . "\n";
        echo "   Mensajes (última hora): " . $metrics['conversations']['messages_last_hour'] . "\n";
        echo "   Promedio msg/conv: " . $metrics['conversations']['avg_messages_per_conversation'] . "\n";
        echo "\n";
        
        // Cache
        echo "⚡ CACHE:\n";
        echo "   Estado: " . ($metrics['cache']['status'] === 'enabled' ? '✅ Activo' : '❌ Deshabilitado') . "\n";
        if (isset($metrics['cache']['cache_files'])) {
            echo "   Archivos: " . $metrics['cache']['cache_files'] . "\n";
            echo "   Tamaño: " . $metrics['cache']['total_size_mb'] . " MB\n";
            echo "   Hits: " . $metrics['cache']['hit_count'] . "\n";
        }
        echo "\n";
        
        // Alertas
        if (!empty($metrics['alerts'])) {
            echo "⚠️  ALERTAS:\n";
            foreach ($metrics['alerts'] as $alert) {
                $emoji = $alert['level'] === 'critical' ? '🔴' : '🟡';
                echo "   $emoji " . strtoupper($alert['level']) . ": " . $alert['message'] . "\n";
                echo "      → " . $alert['recommendation'] . "\n";
            }
            echo "\n";
        }
        
        echo "════════════════════════════════════════════════════════════════\n";
    }
    
    /**
     * Obtener emoji según estado
     */
    private function getStatusEmoji($status) {
        switch ($status) {
            case 'ok': return '✅';
            case 'warning': return '⚠️';
            case 'critical': return '🔴';
            default: return '❓';
        }
    }
}

// Ejecutar monitor
if (php_sapi_name() === 'cli') {
    try {
        $monitor = new LoadMonitor();
        $monitor->displayReport();
    } catch (Exception $e) {
        echo "❌ Error: " . $e->getMessage() . "\n";
        exit(1);
    }
} else {
    // API endpoint para monitoreo web
    header('Content-Type: application/json');
    try {
        $monitor = new LoadMonitor();
        echo json_encode($monitor->getLoadMetrics(), JSON_PRETTY_PRINT);
    } catch (Exception $e) {
        http_response_code(500);
        echo json_encode(['error' => $e->getMessage()]);
    }
}
