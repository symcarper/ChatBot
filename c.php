<?php
/**
 * ⚡ DIAGNÓSTICO DE RENDIMIENTO DEL CHATBOT
 * Herramienta para identificar cuellos de botella
 */

header('Content-Type: application/json; charset=utf-8');

// Iniciar medición
$startTime = microtime(true);

// Configuración
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/src/DatabaseManager.php';

$results = [
    'timestamp' => date('Y-m-d H:i:s'),
    'tests' => [],
    'recommendations' => [],
    'total_time' => 0
];

// ============================================
// TEST 1: Conexión a Base de Datos
// ============================================
$testStart = microtime(true);
try {
    $db = DatabaseManager::getInstance();
    $dbTime = round((microtime(true) - $testStart) * 1000, 2);
    
    $results['tests']['database_connection'] = [
        'status' => 'OK',
        'time_ms' => $dbTime,
        'message' => 'Conexión exitosa'
    ];
    
    if ($dbTime > 1000) {
        $results['recommendations'][] = "⚠️ Conexión a BD muy lenta ({$dbTime}ms). Revisar servidor MySQL.";
    } elseif ($dbTime > 500) {
        $results['recommendations'][] = "⚡ Conexión a BD aceptable ({$dbTime}ms). Se puede optimizar.";
    } else {
        $results['recommendations'][] = "✅ Conexión a BD excelente ({$dbTime}ms).";
    }
} catch (Exception $e) {
    $results['tests']['database_connection'] = [
        'status' => 'ERROR',
        'time_ms' => round((microtime(true) - $testStart) * 1000, 2),
        'message' => $e->getMessage()
    ];
    $results['recommendations'][] = "❌ ERROR CRÍTICO: No se puede conectar a la base de datos.";
}

// ============================================
// TEST 2: Queries Comunes
// ============================================
if (isset($db)) {
    // Test: SELECT de sesión
    $testStart = microtime(true);
    try {
        $result = $db->selectOne(
            "SELECT * FROM " . TABLE_SESSIONS . " ORDER BY created_at DESC LIMIT 1"
        );
        $queryTime = round((microtime(true) - $testStart) * 1000, 2);
        
        $results['tests']['query_sessions'] = [
            'status' => 'OK',
            'time_ms' => $queryTime,
            'message' => 'Query de sesiones'
        ];
        
        if ($queryTime > 100) {
            $results['recommendations'][] = "⚠️ Query de sesiones lenta ({$queryTime}ms). Revisar índices.";
        }
    } catch (Exception $e) {
        $results['tests']['query_sessions'] = [
            'status' => 'ERROR',
            'time_ms' => round((microtime(true) - $testStart) * 1000, 2),
            'message' => $e->getMessage()
        ];
    }
    
    // Test: SELECT de conversaciones
    $testStart = microtime(true);
    try {
        $result = $db->selectOne(
            "SELECT * FROM " . TABLE_CONVERSATIONS . " ORDER BY created_at DESC LIMIT 1"
        );
        $queryTime = round((microtime(true) - $testStart) * 1000, 2);
        
        $results['tests']['query_conversations'] = [
            'status' => 'OK',
            'time_ms' => $queryTime,
            'message' => 'Query de conversaciones'
        ];
        
        if ($queryTime > 100) {
            $results['recommendations'][] = "⚠️ Query de conversaciones lenta ({$queryTime}ms). Revisar índices.";
        }
    } catch (Exception $e) {
        $results['tests']['query_conversations'] = [
            'status' => 'ERROR',
            'time_ms' => round((microtime(true) - $testStart) * 1000, 2),
            'message' => $e->getMessage()
        ];
    }
    
    // Test: Cache
    $testStart = microtime(true);
    try {
        $result = $db->selectOne(
            "SELECT COUNT(*) as count FROM " . TABLE_CACHE . " WHERE expires_at > NOW()"
        );
        $cacheTime = round((microtime(true) - $testStart) * 1000, 2);
        
        $results['tests']['cache_check'] = [
            'status' => 'OK',
            'time_ms' => $cacheTime,
            'cache_entries' => $result['count'] ?? 0,
            'message' => 'Sistema de caché'
        ];
        
        if ($result['count'] == 0) {
            $results['recommendations'][] = "⚠️ No hay entradas en caché. El sistema podría estar lento por falta de caché.";
        } else {
            $results['recommendations'][] = "✅ Cache activo con {$result['count']} entradas.";
        }
    } catch (Exception $e) {
        $results['tests']['cache_check'] = [
            'status' => 'ERROR',
            'time_ms' => round((microtime(true) - $testStart) * 1000, 2),
            'message' => $e->getMessage()
        ];
    }
}

// ============================================
// TEST 3: Simulación de Llamada a OpenAI
// ============================================
$testStart = microtime(true);
try {
    // Simular llamada HTTP (sin gastar tokens)
    $ch = curl_init('https://api.openai.com/v1/models');
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT => 5,
        CURLOPT_CONNECTTIMEOUT => 2,
        CURLOPT_SSL_VERIFYPEER => true
    ]);
    
    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $curlError = curl_error($ch);
    curl_close($ch);
    
    $openaiTime = round((microtime(true) - $testStart) * 1000, 2);
    
    if ($curlError) {
        $results['tests']['openai_connectivity'] = [
            'status' => 'ERROR',
            'time_ms' => $openaiTime,
            'message' => 'Error CURL: ' . $curlError
        ];
        $results['recommendations'][] = "❌ No se puede conectar a OpenAI. Revisar conexión a internet.";
    } elseif ($httpCode == 401 || $httpCode == 200) {
        $results['tests']['openai_connectivity'] = [
            'status' => 'OK',
            'time_ms' => $openaiTime,
            'message' => 'Conectividad con OpenAI OK'
        ];
        
        if ($openaiTime > 2000) {
            $results['recommendations'][] = "⚠️ Conectividad lenta con OpenAI ({$openaiTime}ms). Revisar conexión a internet.";
        } else {
            $results['recommendations'][] = "✅ Conectividad con OpenAI excelente ({$openaiTime}ms).";
        }
    } else {
        $results['tests']['openai_connectivity'] = [
            'status' => 'WARNING',
            'time_ms' => $openaiTime,
            'http_code' => $httpCode,
            'message' => 'Respuesta inesperada'
        ];
    }
} catch (Exception $e) {
    $results['tests']['openai_connectivity'] = [
        'status' => 'ERROR',
        'time_ms' => round((microtime(true) - $testStart) * 1000, 2),
        'message' => $e->getMessage()
    ];
}

// ============================================
// TEST 4: Verificar Archivos de Logs
// ============================================
$logPath = __DIR__ . '/logs/php_errors.log';
$logSize = file_exists($logPath) ? filesize($logPath) : 0;
$logSizeMB = round($logSize / 1024 / 1024, 2);

$results['tests']['log_files'] = [
    'status' => 'OK',
    'size_mb' => $logSizeMB,
    'message' => 'Tamaño del archivo de logs'
];

if ($logSizeMB > 100) {
    $results['recommendations'][] = "⚠️ Archivo de logs muy grande ({$logSizeMB}MB). Considerar rotación de logs.";
} elseif ($logSizeMB > 50) {
    $results['recommendations'][] = "⚡ Archivo de logs grande ({$logSizeMB}MB). Monitorear tamaño.";
}

// ============================================
// TEST 5: Configuración PHP
// ============================================
$results['tests']['php_config'] = [
    'status' => 'OK',
    'memory_limit' => ini_get('memory_limit'),
    'max_execution_time' => ini_get('max_execution_time'),
    'upload_max_filesize' => ini_get('upload_max_filesize'),
    'post_max_size' => ini_get('post_max_size'),
    'message' => 'Configuración de PHP'
];

$memoryLimit = ini_get('memory_limit');
if (strpos($memoryLimit, 'M') !== false) {
    $memoryMB = intval($memoryLimit);
    if ($memoryMB < 128) {
        $results['recommendations'][] = "⚠️ memory_limit bajo ({$memoryLimit}). Aumentar a 256M.";
    }
}

// ============================================
// RESUMEN FINAL
// ============================================
$results['total_time'] = round((microtime(true) - $startTime) * 1000, 2);

// Análisis general
$errorCount = 0;
$warningCount = 0;
foreach ($results['tests'] as $test) {
    if ($test['status'] === 'ERROR') $errorCount++;
    if ($test['status'] === 'WARNING') $warningCount++;
}

$results['summary'] = [
    'total_tests' => count($results['tests']),
    'errors' => $errorCount,
    'warnings' => $warningCount,
    'total_time_ms' => $results['total_time']
];

if ($errorCount > 0) {
    $results['overall_status'] = 'CRITICAL';
    $results['summary']['message'] = "❌ Hay {$errorCount} errores críticos que deben ser corregidos.";
} elseif ($warningCount > 0) {
    $results['overall_status'] = 'WARNING';
    $results['summary']['message'] = "⚠️ Hay {$warningCount} advertencias. El sistema funciona pero puede mejorar.";
} else {
    $results['overall_status'] = 'HEALTHY';
    $results['summary']['message'] = "✅ Todos los sistemas funcionando correctamente.";
}

// Respuesta JSON
echo json_encode($results, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
