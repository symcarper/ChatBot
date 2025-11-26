-- ═══════════════════════════════════════════════════════════════
-- AGREGAR VISTAS, PROCEDURES Y EVENTOS FALTANTES
-- ═══════════════════════════════════════════════════════════════
-- Ejecutar este script si faltan las vistas después de la instalación
-- ═══════════════════════════════════════════════════════════════

USE symcarpe_chatbot;

-- ═══════════════════════════════════════════════════════════════
-- ELIMINAR VISTAS ANTIGUAS (si existen)
-- ═══════════════════════════════════════════════════════════════

DROP VIEW IF EXISTS v_active_sessions;
DROP VIEW IF EXISTS v_active_conversations;
DROP VIEW IF EXISTS v_cache_stats;
DROP VIEW IF EXISTS v_rate_limit_status;

-- ═══════════════════════════════════════════════════════════════
-- VISTA 1: v_active_sessions
-- ═══════════════════════════════════════════════════════════════

CREATE VIEW v_active_sessions AS
SELECT 
    s.session_id,
    s.user_ip,
    s.fingerprint,
    s.created_at,
    s.last_activity,
    s.expires_at,
    s.request_count,
    s.message_count,
    TIMESTAMPDIFF(MINUTE, s.last_activity, NOW()) as inactive_minutes,
    COUNT(DISTINCT c.conversation_id) as conversation_count
FROM chatbot_sessions s
LEFT JOIN chatbot_conversations c ON s.session_id = c.session_id
WHERE s.is_active = 1 
  AND s.expires_at > NOW()
  AND s.is_blocked = 0
GROUP BY s.session_id, s.user_ip, s.fingerprint, s.created_at, 
         s.last_activity, s.expires_at, s.request_count, s.message_count;

-- ═══════════════════════════════════════════════════════════════
-- VISTA 2: v_active_conversations
-- ═══════════════════════════════════════════════════════════════

CREATE VIEW v_active_conversations AS
SELECT 
    c.conversation_id,
    c.session_id,
    c.created_at,
    c.updated_at,
    c.status,
    c.message_count,
    c.total_tokens,
    c.title,
    uc.detected_profession,
    uc.detected_sector,
    uc.current_phase,
    TIMESTAMPDIFF(MINUTE, c.created_at, COALESCE(c.ended_at, NOW())) as duration_minutes,
    s.user_ip
FROM chatbot_conversations c
LEFT JOIN chatbot_user_context uc ON c.conversation_id = uc.conversation_id
LEFT JOIN chatbot_sessions s ON c.session_id = s.session_id
WHERE c.is_active = 1 
  AND c.status = 'active'
  AND c.updated_at > DATE_SUB(NOW(), INTERVAL 30 MINUTE);

-- ═══════════════════════════════════════════════════════════════
-- VISTA 3: v_cache_stats
-- ═══════════════════════════════════════════════════════════════

CREATE VIEW v_cache_stats AS
SELECT 
    COUNT(*) as total_entries,
    SUM(CASE WHEN expires_at > NOW() THEN 1 ELSE 0 END) as valid_entries,
    SUM(CASE WHEN expires_at <= NOW() THEN 1 ELSE 0 END) as expired_entries,
    SUM(hit_count) as total_hits,
    SUM(tokens_saved) as total_tokens_saved,
    ROUND(AVG(hit_count), 2) as avg_hits_per_entry,
    MAX(hit_count) as max_hits,
    cache_type
FROM chatbot_cache
GROUP BY cache_type
WITH ROLLUP;

-- ═══════════════════════════════════════════════════════════════
-- VISTA 4: v_rate_limit_status
-- ═══════════════════════════════════════════════════════════════

CREATE VIEW v_rate_limit_status AS
SELECT 
    identifier,
    limit_type,
    SUM(request_count) as total_requests,
    MAX(window_end) as current_window_end,
    MAX(is_blocked) as is_blocked,
    MAX(blocked_until) as blocked_until,
    MAX(updated_at) as last_activity
FROM chatbot_rate_limits
WHERE window_end > NOW()
GROUP BY identifier, limit_type;

-- ═══════════════════════════════════════════════════════════════
-- ELIMINAR PROCEDURES ANTIGUOS (si existen)
-- ═══════════════════════════════════════════════════════════════

DROP PROCEDURE IF EXISTS sp_create_session;
DROP PROCEDURE IF EXISTS sp_cleanup_expired_sessions;
DROP PROCEDURE IF EXISTS sp_get_user_context;

-- ═══════════════════════════════════════════════════════════════
-- STORED PROCEDURE 1: sp_create_session
-- ═══════════════════════════════════════════════════════════════

DELIMITER //

CREATE PROCEDURE sp_create_session(
    IN p_user_ip VARCHAR(45),
    IN p_user_agent VARCHAR(500),
    IN p_fingerprint VARCHAR(64),
    OUT p_session_id VARCHAR(128)
)
BEGIN
    DECLARE v_session_count INT;
    DECLARE v_expires_at DATETIME;
    
    -- Verificar límite de sesiones por IP
    SELECT COUNT(*) INTO v_session_count
    FROM chatbot_sessions
    WHERE user_ip = p_user_ip 
      AND is_active = 1 
      AND expires_at > NOW();
    
    IF v_session_count >= 10 THEN
        SIGNAL SQLSTATE '45000'
        SET MESSAGE_TEXT = 'Límite de sesiones alcanzado para esta IP';
    END IF;
    
    -- Generar session_id único
    SET p_session_id = SHA2(CONCAT(
        p_user_ip, 
        p_fingerprint, 
        UUID(), 
        UNIX_TIMESTAMP()
    ), 256);
    
    -- Calcular fecha de expiración (2 horas)
    SET v_expires_at = DATE_ADD(NOW(), INTERVAL 7200 SECOND);
    
    -- Insertar sesión
    INSERT INTO chatbot_sessions (
        session_id,
        user_ip,
        user_agent,
        fingerprint,
        created_at,
        last_activity,
        expires_at,
        is_active,
        session_data
    ) VALUES (
        p_session_id,
        p_user_ip,
        p_user_agent,
        p_fingerprint,
        NOW(),
        NOW(),
        v_expires_at,
        1,
        JSON_OBJECT('created', UNIX_TIMESTAMP(), 'ip', p_user_ip, 'user_agent', p_user_agent)
    );
    
    -- Registrar en analytics
    INSERT INTO chatbot_analytics (
        event_type,
        session_id,
        event_data,
        user_ip
    ) VALUES (
        'session_created',
        p_session_id,
        JSON_ARRAY(),
        p_user_ip
    );
    
END //

DELIMITER ;

-- ═══════════════════════════════════════════════════════════════
-- STORED PROCEDURE 2: sp_cleanup_expired_sessions
-- ═══════════════════════════════════════════════════════════════

DELIMITER //

CREATE PROCEDURE sp_cleanup_expired_sessions()
BEGIN
    DECLARE v_deleted_count INT DEFAULT 0;
    
    -- Contar sesiones a eliminar
    SELECT COUNT(*) INTO v_deleted_count
    FROM chatbot_sessions
    WHERE expires_at < NOW() OR (
        is_active = 1 AND 
        last_activity < DATE_SUB(NOW(), INTERVAL 1800 SECOND)
    );
    
    -- Marcar como inactivas
    UPDATE chatbot_sessions
    SET is_active = 0
    WHERE expires_at < NOW() OR (
        is_active = 1 AND 
        last_activity < DATE_SUB(NOW(), INTERVAL 1800 SECOND)
    );
    
    -- Eliminar sesiones muy antiguas (más de 30 días)
    DELETE FROM chatbot_sessions
    WHERE created_at < DATE_SUB(NOW(), INTERVAL 30 DAY);
    
    -- Limpiar cache expirado
    DELETE FROM chatbot_cache
    WHERE expires_at < NOW();
    
    -- Log del resultado
    INSERT INTO chatbot_error_logs (
        error_level,
        error_message,
        timestamp
    ) VALUES (
        'INFO',
        CONCAT('Limpieza automática: ', v_deleted_count, ' sesiones procesadas'),
        NOW()
    );
    
    SELECT v_deleted_count as sessions_cleaned;
    
END //

DELIMITER ;

-- ═══════════════════════════════════════════════════════════════
-- STORED PROCEDURE 3: sp_get_user_context
-- ═══════════════════════════════════════════════════════════════

DELIMITER //

CREATE PROCEDURE sp_get_user_context(
    IN p_conversation_id VARCHAR(128)
)
BEGIN
    SELECT 
        user_data,
        preferences,
        project_state,
        detected_profession,
        detected_sector,
        current_phase,
        confidence_score,
        updated_at
    FROM chatbot_user_context
    WHERE conversation_id = p_conversation_id
    ORDER BY updated_at DESC
    LIMIT 1;
END //

DELIMITER ;

-- ═══════════════════════════════════════════════════════════════
-- ELIMINAR EVENTOS ANTIGUOS (si existen)
-- ═══════════════════════════════════════════════════════════════

DROP EVENT IF EXISTS evt_cleanup_sessions;
DROP EVENT IF EXISTS evt_cleanup_old_logs;

-- ═══════════════════════════════════════════════════════════════
-- EVENTO 1: Limpieza automática de sesiones (cada hora)
-- ═══════════════════════════════════════════════════════════════

CREATE EVENT IF NOT EXISTS evt_cleanup_sessions
ON SCHEDULE EVERY 1 HOUR
STARTS CURRENT_TIMESTAMP
DO
    CALL sp_cleanup_expired_sessions();

-- ═══════════════════════════════════════════════════════════════
-- EVENTO 2: Limpieza de logs antiguos (diario)
-- ═══════════════════════════════════════════════════════════════

CREATE EVENT IF NOT EXISTS evt_cleanup_old_logs
ON SCHEDULE EVERY 1 DAY
STARTS CURRENT_TIMESTAMP + INTERVAL 1 HOUR
DO
    DELETE FROM chatbot_error_logs 
    WHERE timestamp < DATE_SUB(NOW(), INTERVAL 30 DAY);

-- ═══════════════════════════════════════════════════════════════
-- ACTIVAR EVENT SCHEDULER
-- ═══════════════════════════════════════════════════════════════

SET GLOBAL event_scheduler = ON;

-- ═══════════════════════════════════════════════════════════════
-- VERIFICACIÓN FINAL
-- ═══════════════════════════════════════════════════════════════

SELECT 'VISTAS CREADAS:' as resultado;
SHOW FULL TABLES WHERE Table_type = 'VIEW';

SELECT 'PROCEDURES CREADOS:' as resultado;
SHOW PROCEDURE STATUS WHERE Db = 'symcarpe_chatbot';

SELECT 'EVENTOS CREADOS:' as resultado;
SHOW EVENTS;

SELECT '✅ INSTALACIÓN COMPLETADA!' as resultado;
