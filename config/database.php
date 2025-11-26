<?php
/**
 * ╔═══════════════════════════════════════════════════════════════╗
 * ║  DATABASE CONFIGURATION - ENTERPRISE LEVEL                    ║
 * ║  Compatible con: MySQL 5.7+, MariaDB 10.3+                   ║
 * ║  Conexión segura con SSL, pool de conexiones, retry logic    ║
 * ╚═══════════════════════════════════════════════════════════════╝
 */

// NO verificar CHATBOT_INIT - permitir carga desde cualquier archivo
// if (!defined('CHATBOT_INIT')) {
//     die('Access denied');
// }

// ═══════════════════════════════════════════════════════════════
// CONFIGURACIÓN DE BASE DE DATOS
// ═══════════════════════════════════════════════════════════════

define('DB_HOST', '(aqui va la credencial)');
define('DB_NAME', '(aqui va la credencial)');
define('DB_USER', '(aqui va la credencial)');
define('DB_PASS', '(aqui va la credencial)');
define('DB_PASSWORD', '(aqui va la credencial)');          // Alias para compatibilidad
define('DB_CHARSET', 'utf8mb4');
define('DB_COLLATE', 'utf8mb4_unicode_ci');

// ═══════════════════════════════════════════════════════════════
// CONFIGURACIÓN AVANZADA
// ═══════════════════════════════════════════════════════════════

// Pool de conexiones - OPTIMIZADO PARA 300 USUARIOS
define('DB_POOL_SIZE', 50);                    // Máximo 50 conexiones simultáneas (para picos de tráfico)
define('DB_POOL_TIMEOUT', 3);                  // Timeout en segundos (reducido para liberar rápido)

// Retry logic (reintentos automáticos)
define('DB_MAX_RETRIES', 2);                   // Intentos de reconexión (reducido para respuestas rápidas)
define('DB_RETRY_DELAY', 1);                   // Segundos entre reintentos

// Timeouts - OPTIMIZADO PARA ALTA CONCURRENCIA
define('DB_CONNECT_TIMEOUT', 3);               // ⚡ Reducido a 3s para evitar bloqueos
define('DB_QUERY_TIMEOUT', 10);                // ⚡ Reducido a 10s para queries rápidas

// Cache de queries - AUMENTADO PARA 300 USUARIOS
define('DB_CACHE_ENABLED', true);              // Habilitar cache de queries
define('DB_CACHE_TTL', 600);                   // 10 minutos de cache (más tiempo para reducir carga DB)

// Seguridad
define('DB_USE_SSL', false);                   // SSL para producción
define('DB_SSL_CA', '');                       // Certificado CA
define('DB_SSL_CERT', '');                     // Certificado cliente
define('DB_SSL_KEY', '');                      // Llave privada

// Logging
define('DB_LOG_QUERIES', false);               // Log de queries (solo desarrollo)
define('DB_LOG_ERRORS', true);                 // Log de errores (siempre activo)
define('DB_LOG_SLOW_QUERIES', true);           // Log de queries lentas
define('DB_SLOW_QUERY_TIME', 1.0);             // Queries > 1 segundo se consideran lentas

// Optimización
define('DB_PERSISTENT_CONNECTIONS', true);     // Conexiones persistentes
define('DB_COMPRESSION', false);                // Compresión de datos
define('DB_BUFFERED_QUERIES', true);           // Buffer de queries

// ═══════════════════════════════════════════════════════════════
// CONFIGURACIÓN DE TABLAS
// ═══════════════════════════════════════════════════════════════

define('TABLE_SESSIONS', 'chatbot_sessions');
define('TABLE_CONVERSATIONS', 'chatbot_conversations');
define('TABLE_MESSAGES', 'chatbot_messages');
define('TABLE_USER_CONTEXT', 'chatbot_user_context');
define('TABLE_CACHE', 'chatbot_cache');
define('TABLE_RATE_LIMITS', 'chatbot_rate_limits');
define('TABLE_ANALYTICS', 'chatbot_analytics');
define('TABLE_ERRORS', 'chatbot_error_logs');

// ═══════════════════════════════════════════════════════════════
// CONFIGURACIÓN DE SESIONES
// ═══════════════════════════════════════════════════════════════

define('SESSION_LIFETIME', 3600 * 4);          // 4 horas de sesión activa (más flexible para alumnos)
define('SESSION_IDLE_TIMEOUT', 1800);          // 30 minutos de inactividad
define('SESSION_GC_PROBABILITY', 1);           // 1% probabilidad de limpieza
define('SESSION_GC_DIVISOR', 100);
define('SESSION_MAX_PER_IP', 50);              // Máximo 50 sesiones por IP (universidad con red compartida)

// ═══════════════════════════════════════════════════════════════
// VALIDACIÓN DE CONFIGURACIÓN
// ═══════════════════════════════════════════════════════════════

function validateDatabaseConfig() {
    $errors = [];
    
    // Validar credenciales no vacías
    if (empty(DB_HOST)) $errors[] = "DB_HOST no puede estar vacío";
    if (empty(DB_NAME)) $errors[] = "DB_NAME no puede estar vacío";
    if (empty(DB_USER)) $errors[] = "DB_USER no puede estar vacío";
    
    // Validar configuración de pool
    if (DB_POOL_SIZE < 1 || DB_POOL_SIZE > 100) {
        $errors[] = "DB_POOL_SIZE debe estar entre 1 y 100";
    }
    
    // Validar timeouts
    if (DB_CONNECT_TIMEOUT < 1) $errors[] = "DB_CONNECT_TIMEOUT debe ser mayor a 0";
    if (DB_QUERY_TIMEOUT < 1) $errors[] = "DB_QUERY_TIMEOUT debe ser mayor a 0";
    
    // Validar SSL si está habilitado
    if (DB_USE_SSL) {
        if (empty(DB_SSL_CA)) $errors[] = "DB_SSL_CA requerido cuando SSL está habilitado";
    }
    
    if (!empty($errors)) {
        throw new Exception("Errores en configuración de base de datos:\n" . implode("\n", $errors));
    }
    
    return true;
}

// Auto-validar al cargar
try {
    validateDatabaseConfig();
} catch (Exception $e) {
    error_log("❌ DATABASE CONFIG ERROR: " . $e->getMessage());
    if (defined('ENVIRONMENT') && ENVIRONMENT === 'development') {
        die($e->getMessage());
    }
}
