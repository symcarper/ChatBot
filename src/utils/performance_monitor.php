<?php
/**
 * Endpoint de monitoreo de performance del sistema
 * Optimizado para 300 usuarios simultáneos
 */

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-cache, must-revalidate');

// Cargar clases
require_once __DIR__ . '/../RateLimiter.php';
require_once __DIR__ . '/../CacheManager.php';
require_once __DIR__ . '/../LogRotator.php';

$rateLimiter = new RateLimiter();
$cacheManager = new CacheManager();
$logRotator = new LogRotator();

/**
 * Obtiene métricas del sistema
 */
function getSystemMetrics() {
    global $cacheManager, $logRotator;
    
    $metrics = [
        'timestamp' => date('c'),
        'memory' => [
            'used' => round(memory_get_usage() / 1024 / 1024, 2) . ' MB',
            'peak' => round(memory_get_peak_usage() / 1024 / 1024, 2) . ' MB',
            'limit' => ini_get('memory_limit')
        ],
        'cache' => $cacheManager->getStats(),
        'logs' => [
            'total_size' => formatBytes($logRotator->getLogSize(__DIR__ . '/../../logs')),
            'php_errors' => file_exists(__DIR__ . '/../../logs/php_errors.log') ? 
                formatBytes(filesize(__DIR__ . '/../../logs/php_errors.log')) : '0 B',
            'chatbot_logs' => file_exists(__DIR__ . '/../../logs/chatbot_logs.json') ? 
                formatBytes(filesize(__DIR__ . '/../../logs/chatbot_logs.json')) : '0 B'
        ],
        'php' => [
            'version' => PHP_VERSION,
            'max_execution_time' => ini_get('max_execution_time'),
            'max_input_time' => ini_get('max_input_time'),
            'post_max_size' => ini_get('post_max_size'),
            'upload_max_filesize' => ini_get('upload_max_filesize')
        ]
    ];
    
    return $metrics;
}

/**
 * Obtiene usuarios activos
 */
function getActiveUsers() {
    $activeUsersFile = __DIR__ . '/../../logs/active_users.json';
    
    if (!file_exists($activeUsersFile)) {
        return ['count' => 0, 'users' => []];
    }
    
    $data = @json_decode(file_get_contents($activeUsersFile), true);
    if (!$data || !isset($data['users'])) {
        return ['count' => 0, 'users' => []];
    }
    
    // Filtrar usuarios activos en los últimos 5 minutos
    $cutoff = time() - 300;
    $activeUsers = array_filter($data['users'], function($user) use ($cutoff) {
        return isset($user['last_activity']) && $user['last_activity'] > $cutoff;
    });
    
    return [
        'count' => count($activeUsers),
        'users' => array_values($activeUsers)
    ];
}

/**
 * Obtiene estadísticas de rate limiting
 */
function getRateLimitStats() {
    $rateLimitDir = __DIR__ . '/../../logs/rate_limits';
    
    if (!file_exists($rateLimitDir)) {
        return ['total_limits' => 0, 'active_limits' => 0];
    }
    
    $files = glob($rateLimitDir . '/*.json');
    $total = count($files);
    
    // Contar cuántos están actualmente limitados
    $activeLimits = 0;
    $now = time();
    
    foreach ($files as $file) {
        $data = @json_decode(file_get_contents($file), true);
        if ($data && isset($data['reset_time']) && $now < $data['reset_time']) {
            if (isset($data['count']) && $data['count'] >= 10) { // Límite por IP es 10
                $activeLimits++;
            }
        }
    }
    
    return [
        'total_limits' => $total,
        'active_limits' => $activeLimits,
        'blocked_percentage' => $total > 0 ? round(($activeLimits / $total) * 100, 2) : 0
    ];
}

/**
 * Formatea bytes a formato legible
 */
function formatBytes($bytes) {
    if ($bytes >= 1073741824) {
        return round($bytes / 1073741824, 2) . ' GB';
    } elseif ($bytes >= 1048576) {
        return round($bytes / 1048576, 2) . ' MB';
    } elseif ($bytes >= 1024) {
        return round($bytes / 1024, 2) . ' KB';
    } else {
        return $bytes . ' B';
    }
}

/**
 * Acción de limpieza
 */
function performCleanup() {
    global $cacheManager, $logRotator;
    
    $cleaned = [
        'expired_cache' => $cacheManager->cleanExpired(),
        'old_logs' => $logRotator->cleanOldLogs(__DIR__ . '/../../logs', 7),
        'timestamp' => date('c')
    ];
    
    return $cleaned;
}

// Manejar request
$action = $_GET['action'] ?? 'metrics';

switch ($action) {
    case 'metrics':
        echo json_encode([
            'success' => true,
            'system' => getSystemMetrics(),
            'active_users' => getActiveUsers(),
            'rate_limits' => getRateLimitStats()
        ], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
        break;
        
    case 'cleanup':
        echo json_encode([
            'success' => true,
            'cleaned' => performCleanup()
        ], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
        break;
        
    case 'cache_stats':
        echo json_encode([
            'success' => true,
            'cache' => $cacheManager->getStats()
        ], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
        break;
        
    case 'clear_cache':
        $type = $_GET['type'] ?? null;
        $cleared = $cacheManager->clear($type);
        echo json_encode([
            'success' => true,
            'cleared' => $cleared,
            'type' => $type ?? 'all'
        ], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
        break;
        
    default:
        echo json_encode([
            'success' => false,
            'error' => 'Acción no válida',
            'available_actions' => ['metrics', 'cleanup', 'cache_stats', 'clear_cache']
        ], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
}
