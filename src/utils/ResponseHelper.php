<?php
/**
 * Sistema de Respuestas Optimizado
 */

function sendJSONResponse($data) {
    while (ob_get_level()) ob_end_clean();
    ob_start();
    
    if (!is_array($data)) $data = array('response' => $data);
    if (!isset($data['success'])) $data['success'] = true;
    if ($data['success'] && !isset($data['response'])) $data['response'] = 'OK';
    
    array_walk_recursive($data, function(&$value) {
        if (is_string($value)) {
            $value = trim($value);
            $value = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/', '', $value);
        }
    });
    
    $data['timestamp'] = date('c');
    
    $json = json_encode($data, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_IGNORE);
    if ($json === false) {
        $json = json_encode(array(
            'success' => false,
            'error' => 'Error al codificar respuesta: ' . json_last_error_msg(),
            'timestamp' => date('c')
        ), JSON_UNESCAPED_UNICODE);
    }
    
    ob_clean();
    echo $json;
    ob_end_flush();
    exit;
}

function getCommonResponses() {
    return array(
        'hola' => '👋 **¡Bienvenido a SYMBOT asistente virtual educativo!**

Estoy aquí para guiarte en tu proyecto **"Marca Personal: Tu Estrategia para el Éxito"**.

**📍 ¿En qué fase te encuentras?**
• **Fase 1** (Sem 1-2): Análisis organizacional + problema innovación
• **Fase 2** (Sem 3-4): Investigación branding + mercado laboral  
• **Fase 3** (Sem 5-6): Portafolio Canva + pitch presentación
• **Fase 4** (Sem 7): Presentación final + reflexión

¿Con cuál necesitas ayuda específica?',
        
        'ayuda' => '🎯 **SYMBOT - Orientación Completa**

**Tu proyecto de 7 semanas en 4 fases estratégicas:**

📋 **FASE 1**: Análisis organizacional
🔍 **FASE 2**: Investigación especializada
🎨 **FASE 3**: Creación profesional  
🎤 **FASE 4**: Presentación impactante

¿Qué fase específica desarrollamos juntos?',
        
        'portafolio' => 'Tu portafolio Canva debe incluir: análisis organizacional, problema identificado, investigación de mercado, propuesta de innovación y valor único. ¿Ya definiste organización y problema?',
        
        'pitch' => 'Estructura tu pitch en 2-3 minutos: Problema (30s) → Solución (60s) → Beneficios (30s) → Acción (30s). ¿Tienes el problema de innovación definido?',
        
        'hi' => '👋 **Welcome to SYMBOT!** Which phase are you working on? Phase 1-4?',
        
        'gracias' => '¡De nada! Estoy aquí para tu proyecto de marca personal. ¿Alguna fase específica donde profundizar?',
        
        'thanks' => 'You\'re welcome! Need help with any specific project phase?'
    );
}

/**
 * Verifica respuestas comunes en cache con aislamiento por conversación
 * ✅ CORREGIDO: Ahora recibe conversation_id
 * @param string $message Mensaje del usuario
 * @param array $commonResponses Respuestas comunes predefinidas
 * @param string|null $conversationId ID de conversación para aislar cache
 * @return string|null Respuesta común o null
 */
function checkCommonCache($message, $commonResponses, $conversationId = null) {
    global $cacheManager;
    
    $cleanMessage = trim(strtolower($message));
    $allowedCacheKeys = array('hola', 'hi', 'hello', 'ayuda', 'help');
    
    if (in_array($cleanMessage, $allowedCacheKeys) && isset($commonResponses[$cleanMessage])) {
        // Si hay cache manager y conversation_id, intentar cache aislado
        if ($cacheManager && $conversationId) {
            $cacheKey = 'common_' . $cleanMessage;
            $cached = $cacheManager->get($cacheKey, 'common_response', $conversationId);
            
            if (!$cached) {
                // Guardar en cache aislado
                $cacheManager->set($cacheKey, $commonResponses[$cleanMessage], 'common_response', null, $conversationId);
            }
        }
        
        return $commonResponses[$cleanMessage];
    }
    
    return null;
}

function generateFallbackResponse($message, $messages = array(), $userContext = array()) {
    $lowerMessage = strtolower($message);
    
    $hasValidContext = (!empty($userContext['profession']) && 
                       isset($userContext['profession_confidence']) && 
                       $userContext['profession_confidence'] === 'high');
    
    if ($hasValidContext) {
        return generateContextSpecificResponse($message, $userContext);
    }
    
    $currentContext = extractUserContext($messages);
    if (!empty($currentContext['profession']) && 
        isset($currentContext['profession_confidence']) && 
        $currentContext['profession_confidence'] === 'high') {
        return generateContextSpecificResponse($message, $currentContext);
    }
    
    return "👋 **SYMBOT asistente virtual educativo**\n\nEstoy aquí para tu proyecto \"Marca Personal: Tu Estrategia para el Éxito\".\n\n**¿Puedes contarme:**\n• ¿Cuál es tu profesión/carrera?\n• ¿En qué fase del proyecto estás?\n• ¿Qué aspecto específico necesitas desarrollar?";
}

function generateContextSpecificResponse($message, $userContext) {
    $profession = $userContext['profession'] ?? null;
    $sector = $userContext['sector'] ?? null;
    $phase = $userContext['project_phase'] ?? 'inicio';
    
    $contextIntro = "🎯 **Continuando con tu proyecto de Marca Personal";
    if ($profession) $contextIntro .= " - " . ucfirst($profession);
    $contextIntro .= "**\n\n";
    
    $lowerMessage = strtolower($message);
    
    if (strpos($lowerMessage, 'portafolio') !== false) {
        return $contextIntro . "🎨 **Portafolio para " . ucfirst($profession) . "**: Enfócate en mostrar proyectos específicos de " . ($sector ?: "tu área") . ". ¿Qué sección quieres desarrollar?";
    }
    
    if (strpos($lowerMessage, 'pitch') !== false) {
        return $contextIntro . "🎤 **Pitch para " . ucfirst($profession) . "**: Estructura de 2-3 min mostrando tu valor único. ¿Quieres ayuda con alguna sección?";
    }
    
    return $contextIntro . "¿En qué aspecto específico de tu proyecto como " . ($profession ?: "profesional") . " puedo ayudarte?";
}

function isOutOfScope($message) {
    $lowerMessage = strtolower($message);
    $blockedKeywords = array('política', 'religión', 'violencia');
    
    foreach ($blockedKeywords as $keyword) {
        if (strpos($lowerMessage, $keyword) !== false) {
            return true;
        }
    }
    return false;
}
