<?php
/**
 * Sistema de Logging con Niveles
 */

// Niveles de log
define('LOG_LEVEL_ERROR', 1);
define('LOG_LEVEL_WARNING', 2);
define('LOG_LEVEL_INFO', 3);
define('LOG_LEVEL_DEBUG', 4);
define('CURRENT_LOG_LEVEL', LOG_LEVEL_ERROR);

function logMessage($level, $message, $context = array()) {
    if ($level > CURRENT_LOG_LEVEL) return;
    
    $log_path = __DIR__ . '/../../logs/php_errors.log';
    $timestamp = date('Y-m-d H:i:s');
    $level_names = array(1 => 'ERROR', 2 => 'WARNING', 3 => 'INFO', 4 => 'DEBUG');
    $level_prefix = $level_names[$level] ?? 'UNKNOWN';
    $log_message = "[$timestamp] $level_prefix: $message";
    
    if (!empty($context)) {
        $log_message .= " | Context: " . json_encode($context, JSON_UNESCAPED_UNICODE);
    }
    
    $log_message .= " | IP: " . ($_SERVER['REMOTE_ADDR'] ?? 'unknown');
    
    global $logRotator;
    if (isset($logRotator)) {
        $logRotator->log($log_path, $log_message, true);
    } else {
        error_log($log_message);
    }
}

function logError($message, $context = array()) { logMessage(LOG_LEVEL_ERROR, $message, $context); }
function logWarning($message, $context = array()) { logMessage(LOG_LEVEL_WARNING, $message, $context); }
function logInfo($message, $context = array()) { logMessage(LOG_LEVEL_INFO, $message, $context); }
function logDebug($message, $context = array()) { logMessage(LOG_LEVEL_DEBUG, $message, $context); }
