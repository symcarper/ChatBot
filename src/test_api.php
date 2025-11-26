<?php
/**
 * Script de prueba para verificar que la API está funcionando correctamente
 * Prueba la conexión, el sistema de logs y los errores
 */

header('Content-Type: application/json; charset=utf-8');

// Función de log igual que en api.php
function logError($message, $context = array()) {
    $log_path = __DIR__ . '/../logs/php_errors.log';
    $timestamp = date('Y-m-d H:i:s');
    $log_message = "[$timestamp] TEST: $message";
    
    if (!empty($context)) {
        $log_message .= " | Context: " . json_encode($context);
    }
    
    $log_message .= "\n";
    
    @file_put_contents($log_path, $log_message, FILE_APPEND);
}

// Test 1: Verificar que PHP funciona
logError("=== INICIO TEST API ===");

$tests = array();

// Test 2: Verificar permisos de escritura en logs
$log_path = __DIR__ . '/../logs/php_errors.log';
$log_dir = dirname($log_path);

$tests['log_directory_exists'] = is_dir($log_dir);
$tests['log_directory_writable'] = is_writable($log_dir);
$tests['log_file_exists'] = file_exists($log_path);
$tests['log_file_writable'] = is_writable($log_path) || !file_exists($log_path);

// Test 3: Intentar escribir en el log
$test_message = "Test de escritura en log - " . date('Y-m-d H:i:s');
$write_result = @file_put_contents($log_path, $test_message . "\n", FILE_APPEND);
$tests['log_write_test'] = $write_result !== false;

// Test 4: Verificar archivos de configuración
$tests['config_restricciones'] = file_exists(__DIR__ . '/../config/restricciones.txt');
$tests['config_info'] = file_exists(__DIR__ . '/../config/info.txt');
$tests['config_baseextendida'] = file_exists(__DIR__ . '/../config/baseextendida.txt');

// Test 5: Verificar extensiones PHP necesarias
$tests['php_version'] = PHP_VERSION;
$tests['php_curl'] = extension_loaded('curl');
$tests['php_json'] = extension_loaded('json');
$tests['php_mbstring'] = extension_loaded('mbstring');

// Test 6: Verificar variables del servidor
$tests['server_software'] = $_SERVER['SERVER_SOFTWARE'] ?? 'unknown';
$tests['request_method'] = $_SERVER['REQUEST_METHOD'];
$tests['remote_addr'] = $_SERVER['REMOTE_ADDR'] ?? 'unknown';

// Test 7: Verificar que se puede recibir input
$raw_input = file_get_contents('php://input');
$tests['php_input_length'] = strlen($raw_input);
$tests['php_input_preview'] = substr($raw_input, 0, 100);

if (!empty($raw_input)) {
    $decoded = json_decode($raw_input, true);
    $tests['php_input_valid_json'] = json_last_error() === JSON_ERROR_NONE;
    $tests['php_input_decoded'] = $decoded;
}

// Test 8: Intentar simular una llamada a OpenAI (sin API key real)
$tests['curl_available'] = function_exists('curl_init');

if (function_exists('curl_init')) {
    $ch = curl_init();
    $tests['curl_initialized'] = is_resource($ch) || (is_object($ch) && get_class($ch) === 'CurlHandle');
    curl_close($ch);
}

// Registrar resultado del test
logError("TEST COMPLETADO", $tests);

// Enviar respuesta
echo json_encode(array(
    'success' => true,
    'message' => 'Test de API completado',
    'tests' => $tests,
    'timestamp' => date('c'),
    'log_file' => $log_path,
    'instructions' => array(
        'step1' => 'Revisa los resultados de los tests arriba',
        'step2' => 'Si log_write_test es false, verifica permisos de la carpeta /logs/',
        'step3' => 'Revisa el archivo ' . $log_path . ' para ver los logs generados',
        'step4' => 'Si todo está OK, prueba hacer un POST con JSON a api.php'
    )
), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);

logError("=== FIN TEST API ===");
?>
