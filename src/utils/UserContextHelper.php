<?php
/**
 * Manejo de Contexto del Usuario
 */

function extractUserContext($messages) {
    $userContext = array(
        'profession' => null, 'sector' => null, 'project_phase' => 'inicio',
        'organization' => null, 'skills' => array(), 'profession_quote' => null,
        'profession_confidence' => 'none'
    );
    
    $allUserMessages = '';
    foreach ($messages as $message) {
        if ($message['role'] === 'user') {
            $allUserMessages .= strtolower($message['content']) . ' ';
        }
    }
    
    $explicitProfessionPatterns = [
        'programador' => ['soy programador', 'estudio programación', 'carrera de programación'],
        'ingeniero' => ['soy ingeniero', 'estudio ingeniería'],
        'diseñador' => ['soy diseñador', 'estudio diseño'],
        'contador' => ['soy contador', 'estudio contabilidad'],
        'abogado' => ['soy abogado', 'estudio derecho'],
        'médico' => ['soy médico', 'estudio medicina'],
        'enfermero' => ['soy enfermero', 'estudio enfermería'],
        'profesor' => ['soy profesor', 'soy docente', 'estudio pedagogía'],
        'arquitecto' => ['soy arquitecto', 'estudio arquitectura'],
        'piloto' => ['soy piloto', 'estudio aviación']
    ];
    
    $negationPatterns = ['no soy', 'no estudio', 'no me dedico', 'no trabajo de'];
    foreach ($negationPatterns as $negation) {
        if (strpos($allUserMessages, $negation) !== false) {
            $userContext['profession'] = null;
            $userContext['profession_confidence'] = 'none';
            return $userContext;
        }
    }
    
    foreach ($explicitProfessionPatterns as $profession => $explicitPhrases) {
        foreach ($explicitPhrases as $phrase) {
            if (strpos($allUserMessages, $phrase) !== false) {
                $userContext['profession'] = $profession;
                $userContext['profession_quote'] = $phrase;
                $userContext['profession_confidence'] = 'high';
                
                $sectorMapping = [
                    'programador' => 'tecnología', 'ingeniero' => 'ingeniería',
                    'diseñador' => 'diseño', 'médico' => 'salud', 'piloto' => 'aviación'
                ];
                $userContext['sector'] = $sectorMapping[$profession] ?? 'general';
                break 2;
            }
        }
    }
    
    if (!$userContext['profession']) {
        $userContext['profession_confidence'] = 'none';
    }
    
    // Detectar fase del proyecto
    if (strpos($allUserMessages, 'fase 1') !== false || strpos($allUserMessages, 'análisis organizacional') !== false) {
        $userContext['project_phase'] = 'fase1';
    } elseif (strpos($allUserMessages, 'fase 2') !== false || strpos($allUserMessages, 'investigación') !== false) {
        $userContext['project_phase'] = 'fase2';
    } elseif (strpos($allUserMessages, 'fase 3') !== false || strpos($allUserMessages, 'portafolio') !== false) {
        $userContext['project_phase'] = 'fase3';
    } elseif (strpos($allUserMessages, 'fase 4') !== false || strpos($allUserMessages, 'presentación final') !== false) {
        $userContext['project_phase'] = 'fase4';
    }
    
    // Detectar organización
    if (preg_match('/organización[:\s]*([a-záéíóúñü\s]{3,50})/i', $allUserMessages, $matches)) {
        $userContext['organization'] = trim($matches[1]);
    }
    
    return $userContext;
}

function preserveExistingContext($historicalContext, $currentContext) {
    $mergedContext = $historicalContext;
    
    if (isset($currentContext['profession_confidence']) && $currentContext['profession_confidence'] === 'high') {
        $mergedContext['profession'] = $currentContext['profession'];
        $mergedContext['profession_quote'] = $currentContext['profession_quote'];
        $mergedContext['profession_confidence'] = $currentContext['profession_confidence'];
        $mergedContext['sector'] = $currentContext['sector'];
    }
    
    if (!empty($currentContext['project_phase'])) {
        $mergedContext['project_phase'] = $currentContext['project_phase'];
    }
    
    if (!empty($currentContext['organization'])) {
        $mergedContext['organization'] = $currentContext['organization'];
    }
    
    $mergedContext['last_updated'] = date('c');
    return $mergedContext;
}

/**
 * Carga contexto del usuario desde historial
 * ✅ CORREGIDO: Solo acepta conversation_id válido, no session_id
 * @param string|null $identifier ID de conversación (debe empezar con 'conv_')
 * @return array Contexto de usuario o array vacío
 */
function loadUserContextFromHistory($identifier = null) {
    try {
        global $sessionManager;
        
        if (!$sessionManager) {
            return array();
        }
        
        // ✅ CRÍTICO: Solo aceptar conversation_id válido
        if (!$identifier || strpos($identifier, 'conv_') !== 0) {
            logWarning("loadUserContextFromHistory: conversation_id no válido o ausente - retornando contexto vacío");
            return array();  // ✅ Nueva conversación = contexto limpio
        }
        
        // Cargar contexto SOLO de esta conversación específica
        return $sessionManager->loadUserContext($identifier);
        
    } catch (Exception $e) {
        logError("Error cargando contexto: " . $e->getMessage());
        return array();
    }
}

/**
 * Guarda contexto del usuario en historial
 * ✅ CORREGIDO: Solo guarda con conversation_id válido
 * @param array $userContext Contexto a guardar
 * @param string|null $identifier ID de conversación
 */
function saveUserContextToHistory($userContext, $identifier = null) {
    if (empty($userContext)) return;
    
    try {
        global $sessionManager;
        
        if (!$sessionManager) {
            return;
        }
        
        // ✅ CRÍTICO: Solo guardar si hay conversation_id válido
        if (!$identifier || strpos($identifier, 'conv_') !== 0) {
            logWarning("saveUserContextToHistory: conversation_id no válido - no se guarda contexto");
            return;
        }
        
        // Guardar SOLO en esta conversación específica
        $sessionManager->saveUserContext($identifier, $userContext);
        
    } catch (Exception $e) {
        logError("Error guardando contexto: " . $e->getMessage());
    }
}
