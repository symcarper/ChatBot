<?php
// ==================================================
// API OPTIMIZADA - VERSIÓN MODULAR
// ==================================================

if (!ob_start('ob_gzhandler')) ob_start();

header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, GET, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');
header('Cache-Control: no-cache, must-revalidate');
header('Pragma: no-cache');
header('X-Content-Type-Options: nosniff');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') exit(0);

// ==================================================
// CARGAR SISTEMA MODULAR
// ==================================================
require_once __DIR__ . '/utils/LoggingHelper.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/DatabaseManager.php';
require_once __DIR__ . '/SessionManager.php';
require_once __DIR__ . '/RateLimiter.php';
require_once __DIR__ . '/CacheManager.php';
require_once __DIR__ . '/LogRotator.php';
require_once __DIR__ . '/utils/InputValidator.php';
require_once __DIR__ . '/utils/UserContextHelper.php';
require_once __DIR__ . '/utils/ResponseHelper.php';
require_once __DIR__ . '/utils/OpenAIHelper.php';
require_once __DIR__ . '/utils/ReportHelper.php';

// Configuración de errores
error_reporting(E_ALL);
ini_set('display_errors', 0);
ini_set('log_errors', 1);

// ⚡ OPTIMIZADO PARA 300 USUARIOS SIMULTÁNEOS EN HOSTING 4GB
ini_set('memory_limit', '512M');        // Memoria aumentada para alta concurrencia
ini_set('max_execution_time', '45');    // Balance entre timeout y respuestas completas
ini_set('max_input_time', '30');        // Tiempo máximo para recibir datos
ini_set('post_max_size', '8M');         // Limitar tamaño de POST
ini_set('upload_max_filesize', '5M');   // Limitar archivos subidos

$error_log_path = __DIR__ . '/../logs/php_errors.log';
if (!file_exists($error_log_path)) {
    @touch($error_log_path);
    @chmod($error_log_path, 0666);
}
ini_set('error_log', $error_log_path);

// Inicializar sistemas
try {
    $sessionManager = new SessionManager();
    $sessionId = $sessionManager->start();
    logInfo("🚀 Sistema iniciado - Sesión: $sessionId");
} catch (Exception $e) {
    logError("❌ Error inicializando SessionManager: " . $e->getMessage());
    $sessionManager = null;
    $sessionId = null;
}

$rateLimiter = new RateLimiter();
$cacheManager = new CacheManager();
$logRotator = new LogRotator();

// Manejadores de errores
set_error_handler(function($errno, $errstr, $errfile, $errline) {
    $error_types = array(
        E_ERROR => 'ERROR', E_WARNING => 'WARNING', E_PARSE => 'PARSE',
        E_NOTICE => 'NOTICE', E_CORE_ERROR => 'CORE_ERROR', E_CORE_WARNING => 'CORE_WARNING',
        E_COMPILE_ERROR => 'COMPILE_ERROR', E_COMPILE_WARNING => 'COMPILE_WARNING',
        E_USER_ERROR => 'USER_ERROR', E_USER_WARNING => 'USER_WARNING',
        E_USER_NOTICE => 'USER_NOTICE',
        // E_STRICT => 'STRICT', // Deprecated in PHP 8+, removed
        E_RECOVERABLE_ERROR => 'RECOVERABLE_ERROR', E_DEPRECATED => 'DEPRECATED',
        E_USER_DEPRECATED => 'USER_DEPRECATED'
    );
    
    $error_type = $error_types[$errno] ?? 'UNKNOWN';
    logError("PHP $error_type: $errstr in $errfile on line $errline");
    return true;
});

set_exception_handler(function($exception) {
    logError("Uncaught Exception: " . $exception->getMessage() . " in " . $exception->getFile() . " on line " . $exception->getLine());
    
    while (ob_get_level()) ob_end_clean();
    ob_start();
    echo json_encode(array(
        'success' => false,
        'error' => 'Error interno del servidor',
        'timestamp' => date('c')
    ), JSON_UNESCAPED_UNICODE);
    ob_end_flush();
    exit;
});

// ==================================================
// RATE LIMITING
// ==================================================
$clientIP = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
$clientIdentifier = RateLimiter::getClientIdentifier();

$ipLimit = $rateLimiter->checkLimit($clientIP, 'ip');
if (!$ipLimit['allowed']) {
    sendJSONResponse([
        'success' => false,
        'error' => 'Límite de solicitudes excedido',
        'retry_after' => $ipLimit['retry_after'],
        'limit_type' => 'ip'
    ]);
}

$sessionId = $_POST['session_id'] ?? $_GET['session_id'] ?? $clientIdentifier;
$sessionLimit = $rateLimiter->checkLimit($sessionId, 'session');
if (!$sessionLimit['allowed']) {
    sendJSONResponse([
        'success' => false,
        'error' => 'Límite de solicitudes por sesión excedido',
        'retry_after' => $sessionLimit['retry_after'],
        'limit_type' => 'session'
    ]);
}

header('X-RateLimit-Limit: ' . $ipLimit['limit']);
header('X-RateLimit-Remaining: ' . $ipLimit['remaining']);
header('X-RateLimit-Reset: ' . $ipLimit['reset_time']);

logInfo("API REQUEST", array(
    'method' => $_SERVER['REQUEST_METHOD'] ?? 'unknown',
    'ip' => $clientIP,
    'remaining' => $ipLimit['remaining']
));

// ==================================================
// CONFIGURACIÓN OPENAI
// ==================================================
$OPENAI_API_KEY = '(aqui va la credencial)';

$OPENAI_MODELS = ['gpt-4o-mini', 'gpt-4o-mini-2024-07-18', 'gpt-3.5-turbo'];
$OPENAI_MODEL = $OPENAI_MODELS[0];
$MAX_TOKENS = 500;
$MAX_CONTEXT_CHARS = 1500;
$CACHE_DURATION = 900;

// Archivos de conocimiento
$RESTRICCIONES_FILE = __DIR__ . '/../config/restricciones.txt';
$INFO_FILE = __DIR__ . '/../config/info.txt';
$BASE_EXTENDIDA_FILE = __DIR__ . '/../config/baseextendida.txt';
$LOG_FILE = __DIR__ . '/../logs/chatbot_logs.json';

// Cache de configuración
$CONFIG_CACHE_KEY = 'config_files_content';
$configContent = $cacheManager->get($CONFIG_CACHE_KEY, 'course_context');

if (!$configContent) {
    $configContent = [
        'restricciones' => file_exists($RESTRICCIONES_FILE) ? file_get_contents($RESTRICCIONES_FILE) : '',
        'info' => file_exists($INFO_FILE) ? file_get_contents($INFO_FILE) : '',
        'base_extendida' => file_exists($BASE_EXTENDIDA_FILE) ? file_get_contents($BASE_EXTENDIDA_FILE) : ''
    ];
    $cacheManager->set($CONFIG_CACHE_KEY, $configContent, 'course_context');
}

$commonResponses = getCommonResponses();

// ==================================================
// MANEJO DE PETICIONES
// ==================================================
function handleChatRequest() {
    global $commonResponses, $cacheManager, $logRotator, $sessionManager, $LOG_FILE;
    
    $sessionId = $sessionManager ? $sessionManager->getSessionId() : RateLimiter::getClientIdentifier();
    
    try {
        // ═══════════════════════════════════════════════════════════════
        // 📥 LEER INPUT COMO JSON (Compatible con frontend moderno)
        // ═══════════════════════════════════════════════════════════════
        $rawInput = file_get_contents('php://input');
        
        if (empty($rawInput)) {
            // Fallback a POST/GET para compatibilidad
            $input = $_POST['message'] ?? $_GET['message'] ?? '';
            $input = InputValidator::sanitizeInput($input);
            
            if (empty($input)) {
                sendJSONResponse([
                    'success' => false,
                    'error' => 'El mensaje no puede estar vacío',
                    'details' => 'Por favor escribe algo en el cuadro de texto antes de enviar.',
                    'suggestions' => [
                        '¿En qué fase del proyecto estás?',
                        'Cuéntame sobre tu profesión',
                        'Necesito ayuda con mi portafolio',
                        '¿Cómo preparo mi pitch?'
                    ]
                ]);
            }
            
            if (strlen($input) > 2000) {
                sendJSONResponse([
                    'success' => false,
                    'error' => 'Mensaje demasiado largo (máximo 2000 caracteres)'
                ]);
            }
            
            $messagesJSON = $_POST['messages'] ?? '[]';
            $messages = json_decode($messagesJSON, true);
            if (!is_array($messages)) $messages = array();
            $messages[] = array('role' => 'user', 'content' => $input);
            $userState = array();
        } else {
            // Parsear JSON del frontend moderno
            $inputData = json_decode($rawInput, true);
            
            if (json_last_error() !== JSON_ERROR_NONE) {
                throw new Exception('JSON inválido: ' . json_last_error_msg());
            }
            
            if (!isset($inputData['messages']) || !is_array($inputData['messages'])) {
                throw new Exception('Formato de mensaje inválido');
            }
            
            $messages = $inputData['messages'];
            $userState = isset($inputData['userState']) && is_array($inputData['userState']) ? $inputData['userState'] : array();
            
            // Validar que haya mensajes
            if (empty($messages)) {
                throw new Exception('No se encontraron mensajes');
            }
            
            // Validar el último mensaje
            $lastMessageContent = isset($messages[count($messages)-1]['content']) ? $messages[count($messages)-1]['content'] : '';
            $lastMessage = trim($lastMessageContent);
            
            if (empty($lastMessage)) {
                sendJSONResponse([
                    'success' => false,
                    'error' => 'El mensaje no puede estar vacío',
                    'details' => 'Por favor escribe algo en el cuadro de texto antes de enviar.',
                    'session_id' => $sessionId,
                    'suggestions' => [
                        '¿En qué fase del proyecto estás?',
                        'Cuéntame sobre tu profesión',
                        'Necesito ayuda con mi portafolio',
                        '¿Cómo preparo mi pitch?'
                    ]
                ]);
            }
            
            if (strlen($lastMessage) > 2000) {
                sendJSONResponse([
                    'success' => false,
                    'error' => 'Mensaje demasiado largo (máximo 2000 caracteres)'
                ]);
            }
            
            $input = $lastMessage;
        }
        
        // ✅ CORREGIDO: Gestionar conversation_id correctamente
        $conversationId = $inputData['conversation_id'] ?? null;
        
        // Si no hay conversation_id o es una nueva conversación, crear una
        if (empty($conversationId) || count($messages) <= 1) {
            if ($sessionManager) {
                try {
                    $conversationId = $sessionManager->createConversation();
                    logInfo("✅ Nueva conversación creada: $conversationId");
                } catch (Exception $e) {
                    logWarning("Error creando conversación: " . $e->getMessage());
                    $conversationId = 'conv_' . uniqid('', true) . '_' . bin2hex(random_bytes(8));
                }
            } else {
                $conversationId = 'conv_' . uniqid('', true) . '_' . bin2hex(random_bytes(8));
            }
        }
        
        // ✅ CORREGIDO: Cargar contexto por CONVERSATION_ID, no session_id
        $historicalContext = loadUserContextFromHistory($conversationId);
        $currentContext = extractUserContext($messages);
        $userState = preserveExistingContext($historicalContext, $currentContext);
        
        // Guardar contexto actualizado para esta conversación
        if (!empty($userState)) {
            saveUserContextToHistory($userState, $conversationId);
        }
        
        // Verificar si es solicitud de reporte
        if (isReportRequest($input)) {
            $reportResult = generateReportForUser($messages, $userState);
            
            if ($reportResult['success']) {
                sendJSONResponse([
                    'success' => true,
                    'response' => $reportResult['message'],
                    'report_url' => $reportResult['download_url'],
                    'analysis_level' => $reportResult['analysis_level'],
                    'conversation_id' => $conversationId,
                    'session_id' => $sessionId,
                    'usage' => array('prompt_tokens' => 0, 'completion_tokens' => 0, 'total_tokens' => 0)
                ]);
            } else {
                sendJSONResponse([
                    'success' => false,
                    'error' => $reportResult['error'],
                    'conversation_id' => $conversationId,
                    'session_id' => $sessionId
                ]);
            }
        }
        
        // Verificar fuera de alcance
        if (isOutOfScope($input)) {
            $response = "Lo siento, solo puedo ayudarte con temas relacionados al proyecto 'Marca Personal: Tu Estrategia para el Éxito'. ¿En qué fase del proyecto necesitas ayuda?";
            sendJSONResponse([
                'success' => true,
                'response' => $response,
                'conversation_id' => $conversationId,
                'session_id' => $sessionId,
                'cached' => false,
                'usage' => array('prompt_tokens' => 0, 'completion_tokens' => 0, 'total_tokens' => 0)
            ]);
        }
        
        // ✅ Verificar respuestas comunes con cache aislado
        $cachedResponse = checkCommonCache($input, $commonResponses, $conversationId);
        if ($cachedResponse) {
            logInfo("✅ Respuesta común encontrada (cache aislado)");
            sendJSONResponse([
                'success' => true,
                'response' => $cachedResponse,
                'conversation_id' => $conversationId,
                'session_id' => $sessionId,
                'cached' => true,
                'usage' => array('prompt_tokens' => 0, 'completion_tokens' => 0, 'total_tokens' => 0)
            ]);
        }
        
        // 🔒 Verificar cache de respuestas AI con AISLAMIENTO TOTAL
        // CADA conversación tiene su propio caché único - NUNCA se comparten respuestas
        $cacheKey = CacheManager::generateMessageKey($input, [
            'phase' => $userState['project_phase'] ?? 'inicio'
        ], $conversationId);  // ⚡ CRÍTICO: Incluir conversation_id en la clave
        
        $cachedAIResponse = $cacheManager->get($cacheKey, 'ai_response', $conversationId);
        
        if ($cachedAIResponse) {
            logInfo("✅ Respuesta AI cacheada encontrada (ÚNICA para conversación: $conversationId)");
            sendJSONResponse([
                'success' => true,
                'response' => $cachedAIResponse,
                'conversation_id' => $conversationId,
                'session_id' => $sessionId,
                'cached' => true,
                'usage' => array('prompt_tokens' => 0, 'completion_tokens' => 0, 'total_tokens' => 0)
            ]);
        }
        
        // Procesar con OpenAI
        $systemMessage = getOptimizedSystemMessage($userState);
        $openaiMessages = prepareOptimizedMessages($messages, $systemMessage);
        
        try {
            $openaiResponse = callOpenAI($openaiMessages);
            $processedResponse = processOpenAIResponse($openaiResponse, $userState);
            
            // ✅ Cachear respuesta AISLADA por conversación
            $cacheManager->set($cacheKey, $processedResponse['response'], 'ai_response', null, $conversationId);
            
            // Guardar contexto actualizado para esta conversación
            saveUserContextToHistory($userState, $conversationId);
            
            // Log de conversación
            $logEntry = array(
                'timestamp' => date('c'),
                'session_id' => $sessionId,
                'conversation_id' => $conversationId,
                'input' => $input,
                'response' => substr($processedResponse['response'], 0, 200),
                'context' => $userState
            );
            
            $logs = $logRotator->readJSON($LOG_FILE);
            if (count($logs) >= 100) {
                array_shift($logs);
            }
            $logs[] = $logEntry;
            $logRotator->writeJSON($LOG_FILE, $logs);
            
            sendJSONResponse([
                'success' => true,
                'response' => $processedResponse['response'],
                'conversation_id' => $conversationId,
                'session_id' => $sessionId,
                'cached' => false,
                'usage' => $processedResponse['usage'],
                'phase' => $processedResponse['phase']
            ]);
            
        } catch (Exception $e) {
            logError("Error OpenAI: " . $e->getMessage());
            
            $fallbackResponse = generateFallbackResponse($input, $messages, $userState);
            
            sendJSONResponse([
                'success' => true,
                'response' => $fallbackResponse,
                'conversation_id' => $conversationId,
                'session_id' => $sessionId,
                'cached' => false,
                'fallback' => true,
                'usage' => array('prompt_tokens' => 0, 'completion_tokens' => 0, 'total_tokens' => 0)
            ]);
        }
        
    } catch (Exception $e) {
        logError("Error en handleChatRequest: " . $e->getMessage());
        sendJSONResponse([
            'success' => false,
            'error' => 'Error procesando la solicitud: ' . $e->getMessage()
        ]);
    }
}

// ==================================================
// EJECUTAR
// ==================================================
try {
    handleChatRequest();
} catch (Exception $e) {
    logError("Error fatal: " . $e->getMessage());
    sendJSONResponse([
        'success' => false,
        'error' => 'Error interno del servidor'
    ]);
} catch (Throwable $e) {
    logError("Error crítico: " . $e->getMessage());
    sendJSONResponse([
        'success' => false,
        'error' => 'Error crítico del servidor'
    ]);
}
