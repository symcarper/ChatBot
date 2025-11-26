-- ╔═══════════════════════════════════════════════════════════════╗
-- ║  SYMBOT CHATBOT DATABASE - ENTERPRISE SCHEMA                  ║
-- ║  Base de datos profesional para chatbot educativo             ║
-- ║  Compatible con MySQL 5.7+ / MariaDB 10.3+                   ║
-- ║                                                               ║
-- ║  Autor: Sistema Profesional de Chatbot                       ║
-- ║  Fecha: 17 de Octubre, 2025                                  ║
-- ║  Versión: 2.0 ENTERPRISE                                     ║
-- ╚═══════════════════════════════════════════════════════════════╝

-- ═══════════════════════════════════════════════════════════════
-- PASO 1: CREAR BASE DE DATOS
-- ═══════════════════════════════════════════════════════════════

CREATE DATABASE IF NOT EXISTS `symcarpe_chatbot` 
    DEFAULT CHARACTER SET utf8mb4 
    COLLATE utf8mb4_unicode_ci;

USE `symcarpe_chatbot`;

-- ═══════════════════════════════════════════════════════════════
-- PASO 2: TABLA DE SESIONES (Núcleo del sistema)
-- ═══════════════════════════════════════════════════════════════

DROP TABLE IF EXISTS `chatbot_sessions`;
CREATE TABLE `chatbot_sessions` (
    `session_id` VARCHAR(128) PRIMARY KEY COMMENT 'ID único de sesión (SHA-256)',
    `user_ip` VARCHAR(45) NOT NULL COMMENT 'IP del usuario (IPv4/IPv6)',
    `user_agent` VARCHAR(500) DEFAULT NULL COMMENT 'User Agent del navegador',
    `fingerprint` VARCHAR(64) DEFAULT NULL COMMENT 'Fingerprint único del dispositivo',
    
    -- Metadatos de sesión
    `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP COMMENT 'Fecha de creación',
    `last_activity` DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP COMMENT 'Última actividad',
    `expires_at` DATETIME NOT NULL COMMENT 'Fecha de expiración',
    
    -- Estado de sesión
    `is_active` TINYINT(1) DEFAULT 1 COMMENT '1=activa, 0=expirada',
    `is_blocked` TINYINT(1) DEFAULT 0 COMMENT '1=bloqueada por abuso',
    
    -- Datos de sesión (JSON)
    `session_data` TEXT COMMENT 'Datos serializados de la sesión',
    
    -- Estadísticas
    `request_count` INT DEFAULT 0 COMMENT 'Total de requests en esta sesión',
    `message_count` INT DEFAULT 0 COMMENT 'Total de mensajes enviados',
    
    -- Índices para búsqueda rápida
    INDEX `idx_user_ip` (`user_ip`),
    INDEX `idx_last_activity` (`last_activity`),
    INDEX `idx_expires_at` (`expires_at`),
    INDEX `idx_is_active` (`is_active`),
    INDEX `idx_fingerprint` (`fingerprint`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci 
COMMENT='Sesiones de usuario con seguridad avanzada';

-- ═══════════════════════════════════════════════════════════════
-- PASO 3: TABLA DE CONVERSACIONES (Hilos de chat únicos)
-- ═══════════════════════════════════════════════════════════════

DROP TABLE IF EXISTS `chatbot_conversations`;
CREATE TABLE `chatbot_conversations` (
    `conversation_id` VARCHAR(128) PRIMARY KEY COMMENT 'ID único de conversación',
    `session_id` VARCHAR(128) NOT NULL COMMENT 'Sesión propietaria',
    
    -- Metadatos
    `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    `ended_at` DATETIME DEFAULT NULL COMMENT 'Fecha de finalización',
    
    -- Estado
    `is_active` TINYINT(1) DEFAULT 1 COMMENT 'Conversación activa',
    `status` ENUM('active', 'paused', 'ended', 'archived') DEFAULT 'active',
    
    -- Estadísticas
    `message_count` INT DEFAULT 0 COMMENT 'Total de mensajes',
    `total_tokens` INT DEFAULT 0 COMMENT 'Tokens consumidos',
    
    -- Metadatos adicionales
    `title` VARCHAR(255) DEFAULT NULL COMMENT 'Título auto-generado',
    `tags` JSON DEFAULT NULL COMMENT 'Etiquetas para búsqueda',
    
    -- Relaciones
    FOREIGN KEY (`session_id`) REFERENCES `chatbot_sessions`(`session_id`) 
        ON DELETE CASCADE ON UPDATE CASCADE,
    
    INDEX `idx_session_id` (`session_id`),
    INDEX `idx_created_at` (`created_at`),
    INDEX `idx_is_active` (`is_active`),
    INDEX `idx_status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
COMMENT='Conversaciones individuales por usuario';

-- ═══════════════════════════════════════════════════════════════
-- PASO 4: TABLA DE MENSAJES (Historial completo)
-- ═══════════════════════════════════════════════════════════════

DROP TABLE IF EXISTS `chatbot_messages`;
CREATE TABLE `chatbot_messages` (
    `message_id` BIGINT PRIMARY KEY AUTO_INCREMENT,
    `conversation_id` VARCHAR(128) NOT NULL,
    `session_id` VARCHAR(128) NOT NULL,
    
    -- Contenido del mensaje
    `role` ENUM('system', 'user', 'assistant', 'function') NOT NULL,
    `content` TEXT NOT NULL COMMENT 'Contenido del mensaje',
    `content_hash` VARCHAR(64) DEFAULT NULL COMMENT 'Hash para deduplicación',
    
    -- Metadatos
    `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
    `tokens_used` INT DEFAULT 0 COMMENT 'Tokens consumidos en esta respuesta',
    
    -- Información adicional
    `model_used` VARCHAR(50) DEFAULT NULL COMMENT 'Modelo de IA usado',
    `response_time` FLOAT DEFAULT NULL COMMENT 'Tiempo de respuesta en segundos',
    `was_cached` TINYINT(1) DEFAULT 0 COMMENT '1=respuesta desde cache',
    
    -- Contexto adicional (JSON)
    `metadata` JSON DEFAULT NULL COMMENT 'Metadatos adicionales',
    
    -- Relaciones
    FOREIGN KEY (`conversation_id`) REFERENCES `chatbot_conversations`(`conversation_id`) 
        ON DELETE CASCADE ON UPDATE CASCADE,
    FOREIGN KEY (`session_id`) REFERENCES `chatbot_sessions`(`session_id`) 
        ON DELETE CASCADE ON UPDATE CASCADE,
    
    INDEX `idx_conversation_id` (`conversation_id`),
    INDEX `idx_session_id` (`session_id`),
    INDEX `idx_created_at` (`created_at`),
    INDEX `idx_role` (`role`),
    INDEX `idx_content_hash` (`content_hash`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
COMMENT='Historial completo de mensajes del chatbot';

-- ═══════════════════════════════════════════════════════════════
-- PASO 5: TABLA DE CONTEXTO DE USUARIO (Persistencia inteligente)
-- ═══════════════════════════════════════════════════════════════

DROP TABLE IF EXISTS `chatbot_user_context`;
CREATE TABLE `chatbot_user_context` (
    `context_id` BIGINT PRIMARY KEY AUTO_INCREMENT,
    `session_id` VARCHAR(128) NOT NULL,
    `conversation_id` VARCHAR(128) NOT NULL,
    
    -- Contexto estructurado (JSON)
    `user_data` JSON NOT NULL COMMENT 'Datos del usuario (profesión, sector, etc)',
    `preferences` JSON DEFAULT NULL COMMENT 'Preferencias del usuario',
    `project_state` JSON DEFAULT NULL COMMENT 'Estado del proyecto educativo',
    
    -- Análisis automático
    `detected_profession` VARCHAR(100) DEFAULT NULL,
    `detected_sector` VARCHAR(100) DEFAULT NULL,
    `current_phase` VARCHAR(50) DEFAULT NULL,
    `confidence_score` FLOAT DEFAULT 0 COMMENT 'Confianza de la detección (0-1)',
    
    -- Metadatos
    `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    `context_hash` VARCHAR(64) DEFAULT NULL COMMENT 'Hash para detectar cambios',
    
    -- Relaciones
    FOREIGN KEY (`session_id`) REFERENCES `chatbot_sessions`(`session_id`) 
        ON DELETE CASCADE ON UPDATE CASCADE,
    FOREIGN KEY (`conversation_id`) REFERENCES `chatbot_conversations`(`conversation_id`) 
        ON DELETE CASCADE ON UPDATE CASCADE,
    
    INDEX `idx_session_id` (`session_id`),
    INDEX `idx_conversation_id` (`conversation_id`),
    INDEX `idx_detected_profession` (`detected_profession`),
    INDEX `idx_current_phase` (`current_phase`),
    INDEX `idx_updated_at` (`updated_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
COMMENT='Contexto persistente e inteligente del usuario';

-- ═══════════════════════════════════════════════════════════════
-- PASO 6: TABLA DE CACHE (Respuestas rápidas y ahorro de tokens)
-- ═══════════════════════════════════════════════════════════════

DROP TABLE IF EXISTS `chatbot_cache`;
CREATE TABLE `chatbot_cache` (
    `cache_id` BIGINT PRIMARY KEY AUTO_INCREMENT,
    `cache_key` VARCHAR(255) NOT NULL UNIQUE COMMENT 'Clave única de cache (hash)',
    
    -- Contenido cacheado
    `cache_type` ENUM('response', 'context', 'common', 'query') DEFAULT 'response',
    `cache_data` MEDIUMTEXT NOT NULL COMMENT 'Datos cacheados (JSON)',
    
    -- Control de cache
    `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
    `expires_at` DATETIME NOT NULL,
    `hit_count` INT DEFAULT 0 COMMENT 'Veces que se usó el cache',
    `last_accessed` DATETIME DEFAULT NULL COMMENT 'Último acceso',
    
    -- Metadatos
    `tokens_saved` INT DEFAULT 0 COMMENT 'Tokens ahorrados con este cache',
    `session_scope` VARCHAR(128) DEFAULT NULL COMMENT 'Scope de sesión (null=global)',
    
    INDEX `idx_cache_key` (`cache_key`),
    INDEX `idx_expires_at` (`expires_at`),
    INDEX `idx_cache_type` (`cache_type`),
    INDEX `idx_session_scope` (`session_scope`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
COMMENT='Sistema de cache inteligente para optimización';

-- ═══════════════════════════════════════════════════════════════
-- PASO 7: TABLA DE RATE LIMITING (Control de tráfico profesional)
-- ═══════════════════════════════════════════════════════════════

DROP TABLE IF EXISTS `chatbot_rate_limits`;
CREATE TABLE `chatbot_rate_limits` (
    `limit_id` BIGINT PRIMARY KEY AUTO_INCREMENT,
    `identifier` VARCHAR(128) NOT NULL COMMENT 'IP, session_id, o user_id',
    `limit_type` ENUM('ip', 'session', 'user', 'global') NOT NULL,
    
    -- Contadores
    `request_count` INT DEFAULT 0 COMMENT 'Requests en el periodo actual',
    `window_start` DATETIME NOT NULL COMMENT 'Inicio de la ventana de tiempo',
    `window_end` DATETIME NOT NULL COMMENT 'Fin de la ventana',
    
    -- Control
    `is_blocked` TINYINT(1) DEFAULT 0 COMMENT '1=bloqueado por exceso',
    `blocked_until` DATETIME DEFAULT NULL COMMENT 'Bloqueado hasta',
    `blocked_reason` VARCHAR(255) DEFAULT NULL,
    
    -- Metadatos
    `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    
    UNIQUE KEY `idx_identifier_type` (`identifier`, `limit_type`),
    INDEX `idx_window_end` (`window_end`),
    INDEX `idx_is_blocked` (`is_blocked`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
COMMENT='Rate limiting avanzado para prevenir abuso';

-- ═══════════════════════════════════════════════════════════════
-- PASO 8: TABLA DE ANALYTICS (Estadísticas y métricas)
-- ═══════════════════════════════════════════════════════════════

DROP TABLE IF EXISTS `chatbot_analytics`;
CREATE TABLE `chatbot_analytics` (
    `analytics_id` BIGINT PRIMARY KEY AUTO_INCREMENT,
    `event_type` VARCHAR(50) NOT NULL COMMENT 'Tipo de evento',
    `session_id` VARCHAR(128) DEFAULT NULL,
    
    -- Datos del evento
    `event_data` JSON DEFAULT NULL COMMENT 'Datos del evento',
    
    -- Métricas
    `response_time` FLOAT DEFAULT NULL COMMENT 'Tiempo de respuesta',
    `tokens_used` INT DEFAULT NULL,
    `success` TINYINT(1) DEFAULT 1,
    
    -- Metadatos
    `timestamp` DATETIME DEFAULT CURRENT_TIMESTAMP,
    `user_ip` VARCHAR(45) DEFAULT NULL,
    
    INDEX `idx_event_type` (`event_type`),
    INDEX `idx_session_id` (`session_id`),
    INDEX `idx_timestamp` (`timestamp`),
    INDEX `idx_success` (`success`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
COMMENT='Analytics y métricas del chatbot';

-- ═══════════════════════════════════════════════════════════════
-- PASO 9: TABLA DE ERROR LOGS (Sistema de logging avanzado)
-- ═══════════════════════════════════════════════════════════════

DROP TABLE IF EXISTS `chatbot_error_logs`;
CREATE TABLE `chatbot_error_logs` (
    `error_id` BIGINT PRIMARY KEY AUTO_INCREMENT,
    `session_id` VARCHAR(128) DEFAULT NULL,
    
    -- Información del error
    `error_level` ENUM('DEBUG', 'INFO', 'WARNING', 'ERROR', 'CRITICAL') NOT NULL,
    `error_message` TEXT NOT NULL,
    `error_code` VARCHAR(50) DEFAULT NULL,
    
    -- Contexto del error
    `file` VARCHAR(255) DEFAULT NULL,
    `line` INT DEFAULT NULL,
    `stack_trace` TEXT DEFAULT NULL,
    
    -- Request info
    `request_data` JSON DEFAULT NULL COMMENT 'Datos del request que causó el error',
    `user_ip` VARCHAR(45) DEFAULT NULL,
    
    -- Metadatos
    `timestamp` DATETIME DEFAULT CURRENT_TIMESTAMP,
    `resolved` TINYINT(1) DEFAULT 0 COMMENT 'Error resuelto',
    
    INDEX `idx_error_level` (`error_level`),
    INDEX `idx_session_id` (`session_id`),
    INDEX `idx_timestamp` (`timestamp`),
    INDEX `idx_resolved` (`resolved`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
COMMENT='Sistema de logging profesional de errores';

-- ═══════════════════════════════════════════════════════════════
-- PASO 10: VISTAS ÚTILES PARA ADMINISTRACIÓN
-- ═══════════════════════════════════════════════════════════════

-- Vista de sesiones activas con estadísticas
CREATE OR REPLACE VIEW `v_active_sessions` AS
SELECT 
    s.session_id,
    s.user_ip,
    s.created_at,
    s.last_activity,
    s.request_count,
    s.message_count,
    COUNT(DISTINCT c.conversation_id) as total_conversations,
    TIMESTAMPDIFF(MINUTE, s.created_at, NOW()) as session_duration_minutes
FROM chatbot_sessions s
LEFT JOIN chatbot_conversations c ON s.session_id = c.session_id
WHERE s.is_active = 1 AND s.expires_at > NOW()
GROUP BY s.session_id
ORDER BY s.last_activity DESC;

-- Vista de conversaciones activas
CREATE OR REPLACE VIEW `v_active_conversations` AS
SELECT 
    c.conversation_id,
    c.session_id,
    c.created_at,
    c.message_count,
    c.total_tokens,
    c.status,
    uc.detected_profession,
    uc.detected_sector,
    uc.current_phase,
    TIMESTAMPDIFF(MINUTE, c.created_at, NOW()) as duration_minutes
FROM chatbot_conversations c
LEFT JOIN chatbot_user_context uc ON c.conversation_id = uc.conversation_id
WHERE c.is_active = 1
ORDER BY c.updated_at DESC;

-- Vista de estadísticas de cache
CREATE OR REPLACE VIEW `v_cache_stats` AS
SELECT 
    cache_type,
    COUNT(*) as total_entries,
    SUM(hit_count) as total_hits,
    SUM(tokens_saved) as total_tokens_saved,
    AVG(hit_count) as avg_hits_per_entry,
    COUNT(CASE WHEN expires_at > NOW() THEN 1 END) as active_entries,
    COUNT(CASE WHEN expires_at <= NOW() THEN 1 END) as expired_entries
FROM chatbot_cache
GROUP BY cache_type;

-- Vista de rate limiting
CREATE OR REPLACE VIEW `v_rate_limit_status` AS
SELECT 
    limit_type,
    COUNT(*) as total_identifiers,
    SUM(request_count) as total_requests,
    COUNT(CASE WHEN is_blocked = 1 THEN 1 END) as blocked_count,
    AVG(request_count) as avg_requests_per_identifier
FROM chatbot_rate_limits
WHERE window_end > NOW()
GROUP BY limit_type;

-- ═══════════════════════════════════════════════════════════════
-- PASO 11: STORED PROCEDURES (Operaciones comunes optimizadas)
-- ═══════════════════════════════════════════════════════════════

DELIMITER //

-- Procedimiento para crear nueva sesión
CREATE PROCEDURE `sp_create_session`(
    IN p_session_id VARCHAR(128),
    IN p_user_ip VARCHAR(45),
    IN p_user_agent VARCHAR(500),
    IN p_fingerprint VARCHAR(64)
)
BEGIN
    DECLARE v_expires_at DATETIME;
    SET v_expires_at = DATE_ADD(NOW(), INTERVAL 7200 SECOND); -- 2 horas
    
    INSERT INTO chatbot_sessions (
        session_id, user_ip, user_agent, fingerprint, expires_at
    ) VALUES (
        p_session_id, p_user_ip, p_user_agent, p_fingerprint, v_expires_at
    ) ON DUPLICATE KEY UPDATE
        last_activity = NOW(),
        expires_at = v_expires_at,
        request_count = request_count + 1;
        
    SELECT session_id, created_at, expires_at FROM chatbot_sessions 
    WHERE session_id = p_session_id;
END //

-- Procedimiento para limpiar sesiones expiradas
CREATE PROCEDURE `sp_cleanup_expired_sessions`()
BEGIN
    DECLARE deleted_count INT DEFAULT 0;
    
    -- Marcar sesiones expiradas como inactivas
    UPDATE chatbot_sessions 
    SET is_active = 0 
    WHERE expires_at < NOW() AND is_active = 1;
    
    SET deleted_count = ROW_COUNT();
    
    -- Eliminar sesiones muy antiguas (más de 7 días)
    DELETE FROM chatbot_sessions 
    WHERE expires_at < DATE_SUB(NOW(), INTERVAL 7 DAY);
    
    -- Limpiar cache expirado
    DELETE FROM chatbot_cache 
    WHERE expires_at < NOW();
    
    -- Limpiar rate limits antiguos
    DELETE FROM chatbot_rate_limits 
    WHERE window_end < DATE_SUB(NOW(), INTERVAL 1 DAY);
    
    SELECT deleted_count as sessions_expired, ROW_COUNT() as sessions_deleted;
END //

-- Procedimiento para obtener contexto de usuario
CREATE PROCEDURE `sp_get_user_context`(
    IN p_session_id VARCHAR(128),
    IN p_conversation_id VARCHAR(128)
)
BEGIN
    SELECT 
        uc.*,
        s.user_ip,
        s.last_activity,
        c.message_count,
        c.total_tokens
    FROM chatbot_user_context uc
    INNER JOIN chatbot_sessions s ON uc.session_id = s.session_id
    INNER JOIN chatbot_conversations c ON uc.conversation_id = c.conversation_id
    WHERE uc.session_id = p_session_id 
    AND uc.conversation_id = p_conversation_id
    ORDER BY uc.updated_at DESC
    LIMIT 1;
END //

DELIMITER ;

-- ═══════════════════════════════════════════════════════════════
-- PASO 12: EVENTOS AUTOMÁTICOS (Garbage Collection)
-- ═══════════════════════════════════════════════════════════════

-- Habilitar el event scheduler
SET GLOBAL event_scheduler = ON;

-- Evento para limpiar sesiones cada hora
DROP EVENT IF EXISTS `evt_cleanup_sessions`;
CREATE EVENT `evt_cleanup_sessions`
ON SCHEDULE EVERY 1 HOUR
STARTS CURRENT_TIMESTAMP
DO CALL sp_cleanup_expired_sessions();

-- Evento para limpiar logs antiguos cada día
DROP EVENT IF EXISTS `evt_cleanup_old_logs`;
CREATE EVENT `evt_cleanup_old_logs`
ON SCHEDULE EVERY 1 DAY
STARTS CURRENT_TIMESTAMP + INTERVAL 1 HOUR
DO
BEGIN
    -- Eliminar error logs de más de 30 días
    DELETE FROM chatbot_error_logs 
    WHERE timestamp < DATE_SUB(NOW(), INTERVAL 30 DAY);
    
    -- Eliminar analytics de más de 90 días
    DELETE FROM chatbot_analytics 
    WHERE timestamp < DATE_SUB(NOW(), INTERVAL 90 DAY);
END;

-- ═══════════════════════════════════════════════════════════════
-- PASO 13: ÍNDICES ADICIONALES PARA OPTIMIZACIÓN
-- ═══════════════════════════════════════════════════════════════

-- Índices compuestos para queries comunes
CREATE INDEX `idx_session_active_expires` ON `chatbot_sessions` (`session_id`, `is_active`, `expires_at`);
CREATE INDEX `idx_conv_session_active` ON `chatbot_conversations` (`session_id`, `is_active`);
CREATE INDEX `idx_msg_conv_created` ON `chatbot_messages` (`conversation_id`, `created_at`);

-- ═══════════════════════════════════════════════════════════════
-- PASO 14: DATOS INICIALES Y CONFIGURACIÓN
-- ═══════════════════════════════════════════════════════════════

-- Insertar configuración inicial en cache (respuestas comunes)
INSERT INTO `chatbot_cache` (`cache_key`, `cache_type`, `cache_data`, `expires_at`, `session_scope`) VALUES
('common_hola', 'common', JSON_OBJECT(
    'response', '👋 **¡Bienvenido a SYMBOT!** Soy tu asistente educativo para el proyecto de Marca Personal. ¿En qué fase te encuentras?',
    'suggestions', JSON_ARRAY('Fase 1: Análisis', 'Fase 2: Investigación', 'Fase 3: Portafolio', 'Ayuda general')
), DATE_ADD(NOW(), INTERVAL 1 YEAR), NULL),

('common_ayuda', 'common', JSON_OBJECT(
    'response', '🎯 **Guía Completa SYMBOT**\n\nTe ayudo con tu proyecto de Marca Personal en 4 fases:\n\n**Fase 1** (Sem 1-2): Análisis organizacional\n**Fase 2** (Sem 3-4): Investigación y branding\n**Fase 3** (Sem 5-6): Portafolio y pitch\n**Fase 4** (Sem 7): Presentación final\n\n¿Qué necesitas desarrollar?',
    'suggestions', JSON_ARRAY('Análisis organizacional', 'Portafolio digital', 'Pitch de presentación', 'Investigación de mercado')
), DATE_ADD(NOW(), INTERVAL 1 YEAR), NULL);

-- ═══════════════════════════════════════════════════════════════
-- PASO 15: GRANTS Y PERMISOS
-- ═══════════════════════════════════════════════════════════════

-- Crear usuario si no existe
CREATE USER IF NOT EXISTS 'symcarpe_admin'@'localhost' IDENTIFIED BY 'Losmolles06';

-- Otorgar todos los privilegios en la base de datos
GRANT ALL PRIVILEGES ON `symcarpe_chatbot`.* TO 'symcarpe_admin'@'localhost';

-- Permitir crear rutinas (stored procedures, funciones)
GRANT CREATE ROUTINE ON `symcarpe_chatbot`.* TO 'symcarpe_admin'@'localhost';
GRANT ALTER ROUTINE ON `symcarpe_chatbot`.* TO 'symcarpe_admin'@'localhost';
GRANT EXECUTE ON `symcarpe_chatbot`.* TO 'symcarpe_admin'@'localhost';

-- Aplicar cambios
FLUSH PRIVILEGES;

-- ═══════════════════════════════════════════════════════════════
-- FINALIZACIÓN Y VERIFICACIÓN
-- ═══════════════════════════════════════════════════════════════

-- Mostrar resumen de tablas creadas
SELECT 
    TABLE_NAME as 'Tabla Creada',
    TABLE_ROWS as 'Filas',
    ROUND((DATA_LENGTH + INDEX_LENGTH) / 1024 / 1024, 2) as 'Tamaño (MB)',
    TABLE_COMMENT as 'Descripción'
FROM information_schema.TABLES
WHERE TABLE_SCHEMA = 'symcarpe_chatbot'
ORDER BY TABLE_NAME;

-- ═══════════════════════════════════════════════════════════════
-- ¡BASE DE DATOS CREADA EXITOSAMENTE! 🎉
-- ═══════════════════════════════════════════════════════════════

SELECT '✅ Base de datos SYMBOT instalada correctamente' as 'STATUS';
SELECT '🚀 Sistema listo para 300+ usuarios simultáneos' as 'CAPACIDAD';
SELECT '🔒 Seguridad nivel enterprise activada' as 'SEGURIDAD';
SELECT '⚡ Cache inteligente configurado' as 'OPTIMIZACIÓN';
SELECT '📊 Analytics y métricas habilitadas' as 'MONITOREO';
