<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');

/**
 * Obtener métricas reales del servidor
 */

$metrics = [];

// ============================================
// 1. USO DE CPU
// ============================================
function getCpuUsage() {
    if (stristr(PHP_OS, 'win')) {
        // Windows
        $wmi = new COM('WinMgmts://');
        $cpus = $wmi->ExecQuery("SELECT LoadPercentage FROM Win32_Processor");
        $cpuLoad = 0;
        $cpuCount = 0;
        foreach ($cpus as $cpu) {
            $cpuLoad += $cpu->LoadPercentage;
            $cpuCount++;
        }
        return $cpuCount > 0 ? round($cpuLoad / $cpuCount, 2) : 0;
    } else {
        // Linux/Unix
        $load = sys_getloadavg();
        $cpuCount = function_exists('exec') ? intval(shell_exec('nproc')) : 1;
        return $cpuCount > 0 ? round(($load[0] / $cpuCount) * 100, 2) : 0;
    }
}

// ============================================
// 2. USO DE MEMORIA
// ============================================
function getMemoryUsage() {
    $memoryData = [
        'used_mb' => 0,
        'total_mb' => 0,
        'percent' => 0,
        'available_mb' => 0
    ];
    
    if (stristr(PHP_OS, 'win')) {
        // Windows
        try {
            $wmi = new COM('WinMgmts://');
            $res = $wmi->ExecQuery("SELECT FreePhysicalMemory,TotalVisibleMemorySize FROM Win32_OperatingSystem");
            foreach ($res as $r) {
                $total = $r->TotalVisibleMemorySize / 1024; // MB
                $free = $r->FreePhysicalMemory / 1024; // MB
                $used = $total - $free;
                
                $memoryData['total_mb'] = round($total, 2);
                $memoryData['used_mb'] = round($used, 2);
                $memoryData['available_mb'] = round($free, 2);
                $memoryData['percent'] = round(($used / $total) * 100, 2);
            }
        } catch (Exception $e) {
            // Fallback si COM no está disponible
            $memoryData['used_mb'] = round(memory_get_usage() / 1024 / 1024, 2);
            $memoryData['total_mb'] = round(memory_get_peak_usage() / 1024 / 1024, 2);
        }
    } else {
        // Linux/Unix
        $free = shell_exec('free -m');
        $free = (string)trim($free);
        $free_arr = explode("\n", $free);
        if (isset($free_arr[1])) {
            $mem = preg_split("/\s+/", $free_arr[1]);
            $memoryData['total_mb'] = floatval($mem[1]);
            $memoryData['used_mb'] = floatval($mem[2]);
            $memoryData['available_mb'] = floatval($mem[6] ?? $mem[3]);
            $memoryData['percent'] = round(($memoryData['used_mb'] / $memoryData['total_mb']) * 100, 2);
        }
    }
    
    return $memoryData;
}

// ============================================
// 3. USO DE DISCO
// ============================================
function getDiskUsage() {
    $diskTotal = disk_total_space("/");
    $diskFree = disk_free_space("/");
    $diskUsed = $diskTotal - $diskFree;
    
    return [
        'total_gb' => round($diskTotal / 1024 / 1024 / 1024, 2),
        'used_gb' => round($diskUsed / 1024 / 1024 / 1024, 2),
        'free_gb' => round($diskFree / 1024 / 1024 / 1024, 2),
        'percent' => round(($diskUsed / $diskTotal) * 100, 2)
    ];
}

// ============================================
// 4. INFORMACIÓN DEL SERVIDOR
// ============================================
function getServerInfo() {
    return [
        'php_version' => phpversion(),
        'server_software' => $_SERVER['SERVER_SOFTWARE'] ?? 'Unknown',
        'os' => PHP_OS,
        'max_execution_time' => ini_get('max_execution_time'),
        'memory_limit' => ini_get('memory_limit'),
        'upload_max_filesize' => ini_get('upload_max_filesize'),
        'post_max_size' => ini_get('post_max_size')
    ];
}

// ============================================
// 5. SESIONES ACTIVAS (usuarios conectados ahora)
// ============================================
function getActiveSessions() {
    // Método 1: Leer archivo de usuarios activos trackeados (PRIORITARIO)
    $activeUsersFile = __DIR__ . '/logs/active_users.json';
    $trackedUsers = 0;
    
    if (file_exists($activeUsersFile)) {
        $content = file_get_contents($activeUsersFile);
        $activeUsers = json_decode($content, true);
        
        if (is_array($activeUsers)) {
            // Filtrar usuarios activos en los últimos 5 minutos (más preciso)
            $fiveMinutesAgo = time() - (5 * 60);
            $activeFiltered = array_filter($activeUsers, function($user) use ($fiveMinutesAgo) {
                return ($user['last_activity'] ?? 0) >= $fiveMinutesAgo;
            });
            $trackedUsers = count($activeFiltered);
        }
    }
    
    // Método 2: Contar sesiones PHP activas (fallback)
    $sessionCount = 0;
    $sessionPath = session_save_path();
    if (empty($sessionPath)) {
        $sessionPath = sys_get_temp_dir();
    }
    
    // Buscar sesiones activas en los últimos 10 minutos
    $tenMinutesAgo = time() - (10 * 60);
    
    if (is_dir($sessionPath)) {
        $files = @scandir($sessionPath);
        if ($files) {
            foreach ($files as $file) {
                if (strpos($file, 'sess_') === 0) {
                    $filePath = $sessionPath . '/' . $file;
                    $mtime = @filemtime($filePath);
                    if ($mtime && $mtime >= $tenMinutesAgo) {
                        $sessionCount++;
                    }
                }
            }
        }
    }
    
    // PRIORIZAR el tracking activo sobre sesiones PHP
    // Si hay usuarios trackeados, usar ese número
    // Solo usar sesiones PHP como fallback si no hay tracking
    if ($trackedUsers > 0) {
        return $trackedUsers;
    }
    
    return $sessionCount;
}

// ============================================
// 6. LOGS DEL CHATBOT (últimas conversaciones)
// ============================================
function getChatbotStats() {
    $logFile = __DIR__ . '/logs/chatbot_logs.json';
    $stats = [
        'total_conversations' => 0,
        'active_conversations' => 0,
        'active_users' => 0,
        'messages_today' => 0,
        'avg_response_time' => 0,
        'error_rate' => 0,
        'requests_per_minute' => 0
    ];
    
    if (file_exists($logFile)) {
        $logs = json_decode(file_get_contents($logFile), true);
        if (is_array($logs)) {
            $today = strtotime('today');
            $fiveMinutesAgo = time() - (5 * 60);
            $oneMinuteAgo = time() - 60;
            $tenMinutesAgo = time() - (10 * 60);
            
            $todayLogs = [];
            $recentLogs = [];
            $lastMinuteLogs = [];
            $conversations = [];
            $activeConversations = [];
            $activeUsers = [];
            $totalTokens = 0;
            $errorCount = 0;
            
            foreach ($logs as $log) {
                if (isset($log['timestamp'])) {
                    $logTime = strtotime($log['timestamp']);
                    
                    // Logs de hoy
                    if ($logTime >= $today && isset($log['user_message'])) {
                        $todayLogs[] = $log;
                        $totalTokens += $log['tokens_used'] ?? 0;
                        
                        // Contar errores
                        if (isset($log['error']) || (isset($log['response']) && stripos($log['response'], 'error') !== false)) {
                            $errorCount++;
                        }
                    }
                    
                    // Conversaciones únicas
                    if (isset($log['context_hash'])) {
                        $conversations[$log['context_hash']] = $logTime;
                        
                        // Conversaciones activas (últimos 5 minutos)
                        if ($logTime >= $fiveMinutesAgo) {
                            $activeConversations[$log['context_hash']] = true;
                        }
                        
                        // Usuarios activos (últimos 10 minutos - más permisivo)
                        if ($logTime >= $tenMinutesAgo) {
                            $userId = $log['user_context']['user_id'] ?? $log['context_hash'];
                            $activeUsers[$userId] = $logTime;
                        }
                    }
                    
                    // Requests del último minuto
                    if ($logTime >= $oneMinuteAgo && isset($log['user_message'])) {
                        $lastMinuteLogs[] = $log;
                    }
                }
            }
            
            $stats['total_conversations'] = count($conversations);
            $stats['active_conversations'] = count($activeConversations);
            $stats['active_users'] = max(count($activeUsers), getActiveSessions()); // Usar el mayor
            $stats['messages_today'] = count($todayLogs);
            $stats['requests_per_minute'] = count($lastMinuteLogs);
            
            // Tiempo promedio de respuesta (estimado por tokens)
            if (count($todayLogs) > 0) {
                $stats['avg_response_time'] = round(($totalTokens / count($todayLogs)) * 0.5, 2);
                $stats['error_rate'] = round(($errorCount / count($todayLogs)) * 100, 2);
            }
        }
    }
    
    // Si no hay datos de logs, al menos intentar contar sesiones
    if ($stats['active_users'] == 0) {
        $stats['active_users'] = getActiveSessions();
    }
    
    return $stats;
}

// ============================================
// 7. NÚMERO DE PROCESOS PHP ACTIVOS
// ============================================
function getActiveProcesses() {
    $count = 0;
    
    if (stristr(PHP_OS, 'win')) {
        // Windows
        $output = shell_exec('tasklist /FI "IMAGENAME eq php.exe" /NH');
        $count = substr_count($output, 'php.exe');
    } else {
        // Linux/Unix
        $output = shell_exec('ps aux | grep php | grep -v grep | wc -l');
        $count = intval(trim($output));
    }
    
    return $count;
}

// ============================================
// 8. TIEMPO DE ACTIVIDAD DEL SERVIDOR
// ============================================
function getServerUptime() {
    if (stristr(PHP_OS, 'win')) {
        // Windows - usar systeminfo
        $output = shell_exec('systeminfo | find "System Boot Time"');
        // Parse output and calculate
        return "N/A (Windows)";
    } else {
        // Linux/Unix
        $uptime = shell_exec('uptime -p');
        return trim($uptime);
    }
}

// ============================================
// RECOPILAR TODAS LAS MÉTRICAS
// ============================================

try {
    $cpuUsage = getCpuUsage();
    $memoryUsage = getMemoryUsage();
    $diskUsage = getDiskUsage();
    $serverInfo = getServerInfo();
    $chatbotStats = getChatbotStats();
    $activeProcesses = getActiveProcesses();
    $serverUptime = getServerUptime();
    
    // Calcular estado de salud del servidor
    $healthScore = 100;
    if ($cpuUsage > 80) $healthScore -= 30;
    elseif ($cpuUsage > 60) $healthScore -= 15;
    
    if ($memoryUsage['percent'] > 90) $healthScore -= 30;
    elseif ($memoryUsage['percent'] > 70) $healthScore -= 15;
    
    if ($diskUsage['percent'] > 90) $healthScore -= 20;
    elseif ($diskUsage['percent'] > 80) $healthScore -= 10;
    
    $healthStatus = 'healthy';
    if ($healthScore < 50) $healthStatus = 'critical';
    elseif ($healthScore < 70) $healthStatus = 'warning';
    
    $metrics = [
        'success' => true,
        'timestamp' => date('Y-m-d H:i:s'),
        'server' => [
            'cpu' => [
                'usage_percent' => $cpuUsage,
                'status' => $cpuUsage > 80 ? 'critical' : ($cpuUsage > 60 ? 'warning' : 'normal')
            ],
            'memory' => [
                'used_mb' => $memoryUsage['used_mb'],
                'total_mb' => $memoryUsage['total_mb'],
                'available_mb' => $memoryUsage['available_mb'],
                'usage_percent' => $memoryUsage['percent'],
                'status' => $memoryUsage['percent'] > 90 ? 'critical' : ($memoryUsage['percent'] > 70 ? 'warning' : 'normal')
            ],
            'disk' => [
                'used_gb' => $diskUsage['used_gb'],
                'total_gb' => $diskUsage['total_gb'],
                'free_gb' => $diskUsage['free_gb'],
                'usage_percent' => $diskUsage['percent'],
                'status' => $diskUsage['percent'] > 90 ? 'critical' : ($diskUsage['percent'] > 80 ? 'warning' : 'normal')
            ],
            'processes' => [
                'php_active' => $activeProcesses,
                'status' => $activeProcesses > 50 ? 'warning' : 'normal'
            ],
            'uptime' => $serverUptime,
            'health' => [
                'score' => $healthScore,
                'status' => $healthStatus
            ]
        ],
        'chatbot' => $chatbotStats,
        'info' => $serverInfo
    ];
    
} catch (Exception $e) {
    $metrics = [
        'success' => false,
        'error' => $e->getMessage(),
        'timestamp' => date('Y-m-d H:i:s')
    ];
}

echo json_encode($metrics, JSON_PRETTY_PRINT);
?>
