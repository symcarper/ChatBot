-- phpMyAdmin SQL Dump
-- version 5.2.2
-- https://www.phpmyadmin.net/
--
-- Servidor: localhost:3306
-- Tiempo de generación: 17-10-2025 a las 11:46:08
-- Versión del servidor: 11.4.8-MariaDB-cll-lve
-- Versión de PHP: 8.4.13

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Base de datos: `symcarpe_chatbot`
--

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `chatbot_analytics`
--

CREATE TABLE `chatbot_analytics` (
  `analytics_id` bigint(20) NOT NULL,
  `event_type` varchar(50) NOT NULL COMMENT 'Tipo de evento',
  `session_id` varchar(128) DEFAULT NULL,
  `event_data` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL COMMENT 'Datos del evento' CHECK (json_valid(`event_data`)),
  `response_time` float DEFAULT NULL COMMENT 'Tiempo de respuesta',
  `tokens_used` int(11) DEFAULT NULL,
  `success` tinyint(1) DEFAULT 1,
  `timestamp` datetime DEFAULT current_timestamp(),
  `user_ip` varchar(45) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Analytics y métricas del chatbot';

--
-- Volcado de datos para la tabla `chatbot_analytics`
--

INSERT INTO `chatbot_analytics` (`analytics_id`, `event_type`, `session_id`, `event_data`, `response_time`, `tokens_used`, `success`, `timestamp`, `user_ip`) VALUES
(1, 'session_created', '69404f9c00c3573c01a8f032a6b5bf7db9afd8fec54a808c8b3bc3683fe91bda', '[]', NULL, NULL, 1, '2025-10-17 14:44:28', '190.44.220.42');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `chatbot_cache`
--

CREATE TABLE `chatbot_cache` (
  `cache_id` bigint(20) NOT NULL,
  `cache_key` varchar(255) NOT NULL COMMENT 'Clave única de cache (hash)',
  `cache_type` enum('response','context','common','query') DEFAULT 'response',
  `cache_data` mediumtext NOT NULL COMMENT 'Datos cacheados (JSON)',
  `created_at` datetime DEFAULT current_timestamp(),
  `expires_at` datetime NOT NULL,
  `hit_count` int(11) DEFAULT 0 COMMENT 'Veces que se usó el cache',
  `last_accessed` datetime DEFAULT NULL COMMENT 'Último acceso',
  `tokens_saved` int(11) DEFAULT 0 COMMENT 'Tokens ahorrados con este cache',
  `session_scope` varchar(128) DEFAULT NULL COMMENT 'Scope de sesión (null=global)'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Sistema de cache inteligente para optimización';

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `chatbot_conversations`
--

CREATE TABLE `chatbot_conversations` (
  `conversation_id` varchar(128) NOT NULL COMMENT 'ID único de conversación',
  `session_id` varchar(128) NOT NULL COMMENT 'Sesión propietaria',
  `created_at` datetime DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `ended_at` datetime DEFAULT NULL COMMENT 'Fecha de finalización',
  `is_active` tinyint(1) DEFAULT 1 COMMENT 'Conversación activa',
  `status` enum('active','paused','ended','archived') DEFAULT 'active',
  `message_count` int(11) DEFAULT 0 COMMENT 'Total de mensajes',
  `total_tokens` int(11) DEFAULT 0 COMMENT 'Tokens consumidos',
  `title` varchar(255) DEFAULT NULL COMMENT 'Título auto-generado',
  `tags` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL COMMENT 'Etiquetas para búsqueda' CHECK (json_valid(`tags`))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Conversaciones individuales por usuario';

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `chatbot_error_logs`
--

CREATE TABLE `chatbot_error_logs` (
  `error_id` bigint(20) NOT NULL,
  `session_id` varchar(128) DEFAULT NULL,
  `error_level` enum('DEBUG','INFO','WARNING','ERROR','CRITICAL') NOT NULL,
  `error_message` text NOT NULL,
  `error_code` varchar(50) DEFAULT NULL,
  `file` varchar(255) DEFAULT NULL,
  `line` int(11) DEFAULT NULL,
  `stack_trace` text DEFAULT NULL,
  `request_data` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL COMMENT 'Datos del request que causó el error' CHECK (json_valid(`request_data`)),
  `user_ip` varchar(45) DEFAULT NULL,
  `timestamp` datetime DEFAULT current_timestamp(),
  `resolved` tinyint(1) DEFAULT 0 COMMENT 'Error resuelto'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Sistema de logging profesional de errores';

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `chatbot_messages`
--

CREATE TABLE `chatbot_messages` (
  `message_id` bigint(20) NOT NULL,
  `conversation_id` varchar(128) NOT NULL,
  `session_id` varchar(128) NOT NULL,
  `role` enum('system','user','assistant','function') NOT NULL,
  `content` text NOT NULL COMMENT 'Contenido del mensaje',
  `content_hash` varchar(64) DEFAULT NULL COMMENT 'Hash para deduplicación',
  `created_at` datetime DEFAULT current_timestamp(),
  `tokens_used` int(11) DEFAULT 0 COMMENT 'Tokens consumidos en esta respuesta',
  `model_used` varchar(50) DEFAULT NULL COMMENT 'Modelo de IA usado',
  `response_time` float DEFAULT NULL COMMENT 'Tiempo de respuesta en segundos',
  `was_cached` tinyint(1) DEFAULT 0 COMMENT '1=respuesta desde cache',
  `metadata` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL COMMENT 'Metadatos adicionales' CHECK (json_valid(`metadata`))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Historial completo de mensajes del chatbot';

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `chatbot_rate_limits`
--

CREATE TABLE `chatbot_rate_limits` (
  `limit_id` bigint(20) NOT NULL,
  `identifier` varchar(128) NOT NULL COMMENT 'IP, session_id, o user_id',
  `limit_type` enum('ip','session','user','global') NOT NULL,
  `request_count` int(11) DEFAULT 0 COMMENT 'Requests en el periodo actual',
  `window_start` datetime NOT NULL COMMENT 'Inicio de la ventana de tiempo',
  `window_end` datetime NOT NULL COMMENT 'Fin de la ventana',
  `is_blocked` tinyint(1) DEFAULT 0 COMMENT '1=bloqueado por exceso',
  `blocked_until` datetime DEFAULT NULL COMMENT 'Bloqueado hasta',
  `blocked_reason` varchar(255) DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Rate limiting avanzado para prevenir abuso';

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `chatbot_sessions`
--

CREATE TABLE `chatbot_sessions` (
  `session_id` varchar(128) NOT NULL COMMENT 'ID único de sesión (SHA-256)',
  `user_ip` varchar(45) NOT NULL COMMENT 'IP del usuario (IPv4/IPv6)',
  `user_agent` varchar(500) DEFAULT NULL COMMENT 'User Agent del navegador',
  `fingerprint` varchar(64) DEFAULT NULL COMMENT 'Fingerprint único del dispositivo',
  `created_at` datetime DEFAULT current_timestamp() COMMENT 'Fecha de creación',
  `last_activity` datetime DEFAULT current_timestamp() ON UPDATE current_timestamp() COMMENT 'Última actividad',
  `expires_at` datetime NOT NULL COMMENT 'Fecha de expiración',
  `is_active` tinyint(1) DEFAULT 1 COMMENT '1=activa, 0=expirada',
  `is_blocked` tinyint(1) DEFAULT 0 COMMENT '1=bloqueada por abuso',
  `session_data` text DEFAULT NULL COMMENT 'Datos serializados de la sesión',
  `request_count` int(11) DEFAULT 0 COMMENT 'Total de requests en esta sesión',
  `message_count` int(11) DEFAULT 0 COMMENT 'Total de mensajes enviados'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Sesiones de usuario con seguridad avanzada';

--
-- Volcado de datos para la tabla `chatbot_sessions`
--

INSERT INTO `chatbot_sessions` (`session_id`, `user_ip`, `user_agent`, `fingerprint`, `created_at`, `last_activity`, `expires_at`, `is_active`, `is_blocked`, `session_data`, `request_count`, `message_count`) VALUES
('69404f9c00c3573c01a8f032a6b5bf7db9afd8fec54a808c8b3bc3683fe91bda', '190.44.220.42', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/141.0.0.0 Safari/537.36', 'c8c8563cb14da23fde21142bbd12b7ce84ac9dc2790927288c2a751dbb5e66e2', '2025-10-17 14:44:28', '2025-10-17 14:44:28', '2025-10-17 16:44:28', 1, 0, '{\"created\":1760712268,\"ip\":\"190.44.220.42\",\"user_agent\":\"Mozilla\\/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit\\/537.36 (KHTML, like Gecko) Chrome\\/141.0.0.0 Safari\\/537.36\"}', 0, 0);

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `chatbot_user_context`
--

CREATE TABLE `chatbot_user_context` (
  `context_id` bigint(20) NOT NULL,
  `session_id` varchar(128) NOT NULL,
  `conversation_id` varchar(128) NOT NULL,
  `user_data` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin NOT NULL COMMENT 'Datos del usuario (profesión, sector, etc)' CHECK (json_valid(`user_data`)),
  `preferences` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL COMMENT 'Preferencias del usuario' CHECK (json_valid(`preferences`)),
  `project_state` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL COMMENT 'Estado del proyecto educativo' CHECK (json_valid(`project_state`)),
  `detected_profession` varchar(100) DEFAULT NULL,
  `detected_sector` varchar(100) DEFAULT NULL,
  `current_phase` varchar(50) DEFAULT NULL,
  `confidence_score` float DEFAULT 0 COMMENT 'Confianza de la detección (0-1)',
  `created_at` datetime DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `context_hash` varchar(64) DEFAULT NULL COMMENT 'Hash para detectar cambios'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Contexto persistente e inteligente del usuario';

--
-- Índices para tablas volcadas
--

--
-- Indices de la tabla `chatbot_analytics`
--
ALTER TABLE `chatbot_analytics`
  ADD PRIMARY KEY (`analytics_id`),
  ADD KEY `idx_event_type` (`event_type`),
  ADD KEY `idx_session_id` (`session_id`),
  ADD KEY `idx_timestamp` (`timestamp`),
  ADD KEY `idx_success` (`success`);

--
-- Indices de la tabla `chatbot_cache`
--
ALTER TABLE `chatbot_cache`
  ADD PRIMARY KEY (`cache_id`),
  ADD UNIQUE KEY `cache_key` (`cache_key`),
  ADD KEY `idx_cache_key` (`cache_key`),
  ADD KEY `idx_expires_at` (`expires_at`),
  ADD KEY `idx_cache_type` (`cache_type`),
  ADD KEY `idx_session_scope` (`session_scope`);

--
-- Indices de la tabla `chatbot_conversations`
--
ALTER TABLE `chatbot_conversations`
  ADD PRIMARY KEY (`conversation_id`),
  ADD KEY `idx_session_id` (`session_id`),
  ADD KEY `idx_created_at` (`created_at`),
  ADD KEY `idx_is_active` (`is_active`),
  ADD KEY `idx_status` (`status`);

--
-- Indices de la tabla `chatbot_error_logs`
--
ALTER TABLE `chatbot_error_logs`
  ADD PRIMARY KEY (`error_id`),
  ADD KEY `idx_error_level` (`error_level`),
  ADD KEY `idx_session_id` (`session_id`),
  ADD KEY `idx_timestamp` (`timestamp`),
  ADD KEY `idx_resolved` (`resolved`);

--
-- Indices de la tabla `chatbot_messages`
--
ALTER TABLE `chatbot_messages`
  ADD PRIMARY KEY (`message_id`),
  ADD KEY `idx_conversation_id` (`conversation_id`),
  ADD KEY `idx_session_id` (`session_id`),
  ADD KEY `idx_created_at` (`created_at`),
  ADD KEY `idx_role` (`role`),
  ADD KEY `idx_content_hash` (`content_hash`);

--
-- Indices de la tabla `chatbot_rate_limits`
--
ALTER TABLE `chatbot_rate_limits`
  ADD PRIMARY KEY (`limit_id`),
  ADD UNIQUE KEY `idx_identifier_type` (`identifier`,`limit_type`),
  ADD KEY `idx_window_end` (`window_end`),
  ADD KEY `idx_is_blocked` (`is_blocked`);

--
-- Indices de la tabla `chatbot_sessions`
--
ALTER TABLE `chatbot_sessions`
  ADD PRIMARY KEY (`session_id`),
  ADD KEY `idx_user_ip` (`user_ip`),
  ADD KEY `idx_last_activity` (`last_activity`),
  ADD KEY `idx_expires_at` (`expires_at`),
  ADD KEY `idx_is_active` (`is_active`),
  ADD KEY `idx_fingerprint` (`fingerprint`);

--
-- Indices de la tabla `chatbot_user_context`
--
ALTER TABLE `chatbot_user_context`
  ADD PRIMARY KEY (`context_id`),
  ADD KEY `idx_session_id` (`session_id`),
  ADD KEY `idx_conversation_id` (`conversation_id`),
  ADD KEY `idx_detected_profession` (`detected_profession`),
  ADD KEY `idx_current_phase` (`current_phase`),
  ADD KEY `idx_updated_at` (`updated_at`);

--
-- AUTO_INCREMENT de las tablas volcadas
--

--
-- AUTO_INCREMENT de la tabla `chatbot_analytics`
--
ALTER TABLE `chatbot_analytics`
  MODIFY `analytics_id` bigint(20) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT de la tabla `chatbot_cache`
--
ALTER TABLE `chatbot_cache`
  MODIFY `cache_id` bigint(20) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `chatbot_error_logs`
--
ALTER TABLE `chatbot_error_logs`
  MODIFY `error_id` bigint(20) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `chatbot_messages`
--
ALTER TABLE `chatbot_messages`
  MODIFY `message_id` bigint(20) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `chatbot_rate_limits`
--
ALTER TABLE `chatbot_rate_limits`
  MODIFY `limit_id` bigint(20) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `chatbot_user_context`
--
ALTER TABLE `chatbot_user_context`
  MODIFY `context_id` bigint(20) NOT NULL AUTO_INCREMENT;

--
-- Restricciones para tablas volcadas
--

--
-- Filtros para la tabla `chatbot_conversations`
--
ALTER TABLE `chatbot_conversations`
  ADD CONSTRAINT `chatbot_conversations_ibfk_1` FOREIGN KEY (`session_id`) REFERENCES `chatbot_sessions` (`session_id`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Filtros para la tabla `chatbot_messages`
--
ALTER TABLE `chatbot_messages`
  ADD CONSTRAINT `chatbot_messages_ibfk_1` FOREIGN KEY (`conversation_id`) REFERENCES `chatbot_conversations` (`conversation_id`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `chatbot_messages_ibfk_2` FOREIGN KEY (`session_id`) REFERENCES `chatbot_sessions` (`session_id`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Filtros para la tabla `chatbot_user_context`
--
ALTER TABLE `chatbot_user_context`
  ADD CONSTRAINT `chatbot_user_context_ibfk_1` FOREIGN KEY (`session_id`) REFERENCES `chatbot_sessions` (`session_id`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `chatbot_user_context_ibfk_2` FOREIGN KEY (`conversation_id`) REFERENCES `chatbot_conversations` (`conversation_id`) ON DELETE CASCADE ON UPDATE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
