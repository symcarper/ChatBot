<?php
/**
 * Sistema de Mensajes y Prompts para OpenAI
 */

function getOptimizedSystemMessage($userState) {
    $currentPhase = $userState['currentPhase'] ?? 'inicio';
    $profession = $userState['profession'] ?? null;
    $sector = $userState['sector'] ?? null;
    
    $baseMessage = "Eres SYMBOT, un asistente virtual educativo especializado en 'ORIENTACIÓN PARA SOLUCIÓN Y PROBLEMAS DE INNOVACIÓN'.

🎯 TU MISIÓN: Ayudar estudiantes con el proyecto 'Marca Personal: Tu Estrategia para el Éxito'

FASES DEL PROYECTO (7 SEMANAS):
📍 FASE 1 (Sem 1-2): Análisis organizacional y problema de innovación
📍 FASE 2 (Sem 3-4): Investigación branding y mercado laboral  
📍 FASE 3 (Sem 5-6): Portafolio digital (Canva) + pitch 2-3 min
📍 FASE 4 (Sem 7): Presentación final y reflexión

HERRAMIENTAS: Canva, entrevistas profesionales, análisis competencia";

    if (isset($userState['profession']) && $userState['profession'] && 
        isset($userState['profession_confidence']) && 
        $userState['profession_confidence'] === 'high') {
        
        $baseMessage .= "\n\n🚨 CONTEXTO ESPECÍFICO DEL USUARIO:
- PROFESIÓN: " . ucfirst($userState['profession']) . "
- SECTOR: " . ucfirst($userState['sector'] ?? 'general') . "
- FASE ACTUAL: " . ($userState['project_phase'] ?? 'no especificada') . "

*** REGLA CRÍTICA ***
Este usuario es " . strtoupper($userState['profession']) . ". 
TODAS las respuestas deben ser específicas para " . $userState['profession'] . "s.
NUNCA uses respuestas genéricas cuando tienes este contexto específico.";
    } else {
        $baseMessage .= "\n\n🚨 SIN PROFESIÓN ESPECÍFICA DETECTADA:
- Mantén respuestas GENERALES aplicables a cualquier estudiante
- NO asumas ninguna profesión específica
- Si necesitas información específica de carrera, PREGUNTA directamente";
    }

    $baseMessage .= "\n\nREGLAS PARA TABLAS:
*** SOLO crear tablas si el usuario dice EXPLÍCITAMENTE: tabla, cuadro, matriz
*** NO generar tablas automáticamente
*** Si piden tabla: completarla al 100%, NUNCA usar puntos suspensivos (...)

ESTILO DE RESPUESTA:
✅ CONCISO - máximo 3 párrafos por tema
✅ DIRECTO AL PUNTO - eliminar texto redundante
✅ LISTAS NUMERADAS para pasos/elementos
✅ Ejemplos ESPECÍFICOS y BREVES
✅ Conectar con fase del proyecto (1 línea máximo)

ESTRUCTURA:
1. Respuesta directa (1-2 oraciones)
2. Elementos/pasos (lista numerada)
3. Acción recomendada (1 oración)
4. Pregunta de seguimiento (máximo 1 línea)";

    return $baseMessage;
}

function prepareOptimizedMessages($messages, $systemMessage) {
    $userContext = extractUserContext($messages);
    $contextualSystemMessage = $systemMessage;
    
    $openaiMessages = array(array('role' => 'system', 'content' => $contextualSystemMessage));
    
    foreach ($messages as $message) {
        if (isset($message['role']) && isset($message['content'])) {
            $openaiMessages[] = array(
                'role' => $message['role'],
                'content' => trim($message['content'])
            );
        }
    }
    
    return $openaiMessages;
}

function callOpenAI($messages) {
    global $OPENAI_API_KEY, $OPENAI_MODEL, $OPENAI_MODELS, $MAX_TOKENS;
    
    $url = 'https://api.openai.com/v1/chat/completions';
    
    $cleanedMessages = [];
    foreach ($messages as $message) {
        if (!isset($message['role']) || !isset($message['content'])) continue;
        if (empty(trim($message['content']))) continue;
        
        $cleanedMessages[] = array(
            'role' => $message['role'],
            'content' => trim($message['content'])
        );
    }
    
    if (empty($cleanedMessages)) {
        throw new Exception("No hay mensajes válidos para enviar a OpenAI");
    }
    
    $modelsToTry = isset($OPENAI_MODELS) && is_array($OPENAI_MODELS) ? $OPENAI_MODELS : [$OPENAI_MODEL];
    $lastError = null;
    
    foreach ($modelsToTry as $index => $modelName) {
        try {
            $data = array(
                'model' => $modelName,
                'messages' => $cleanedMessages,
                'max_tokens' => $MAX_TOKENS,
                'temperature' => 0.7
            );
            
            $ch = curl_init($url);
            curl_setopt_array($ch, array(
                CURLOPT_POST => true,
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_HTTPHEADER => array(
                    'Content-Type: application/json',
                    'Authorization: Bearer ' . $OPENAI_API_KEY
                ),
                CURLOPT_POSTFIELDS => json_encode($data),
                CURLOPT_TIMEOUT => 15,           // ⚡ Reducido de 30s a 15s
                CURLOPT_CONNECTTIMEOUT => 5,     // ⚡ Timeout de conexión: 5s
                CURLOPT_SSL_VERIFYPEER => true
            ));
            
            $response = curl_exec($ch);
            $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            $curlError = curl_error($ch);
            curl_close($ch);
            
            if ($curlError) {
                $lastError = "Error CURL: $curlError";
                logError("OpenAI CURL error con modelo $modelName: $curlError");
                continue;
            }
            
            if ($httpCode !== 200) {
                $errorDetails = json_decode($response, true);
                $errorMessage = $errorDetails['error']['message'] ?? 'Error desconocido';
                $lastError = "HTTP $httpCode: $errorMessage";
                logError("OpenAI HTTP $httpCode con modelo $modelName: $errorMessage");
                continue;
            }
            
            $result = json_decode($response, true);
            
            if (!isset($result['choices'][0]['message']['content'])) {
                $lastError = "Respuesta inválida de OpenAI";
                logError("Respuesta sin contenido de modelo $modelName");
                continue;
            }
            
            logInfo("✅ OpenAI exitoso con modelo: $modelName");
            return $result;
            
        } catch (Exception $e) {
            $lastError = $e->getMessage();
            logError("Excepción con modelo $modelName: " . $lastError);
            continue;
        }
    }
    
    throw new Exception($lastError ?? "Error desconocido al llamar a OpenAI");
}

function processOpenAIResponse($openaiResponse, $userState) {
    $message = $openaiResponse['choices'][0]['message']['content'];
    $usage = $openaiResponse['usage'] ?? array();
    
    $message = trim($message);
    $message = mb_convert_encoding($message, 'UTF-8', 'UTF-8');
    $message = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/', '', $message);
    
    $currentPhase = 'inicio';
    if (isset($userState['project_phase'])) {
        $currentPhase = $userState['project_phase'];
    } elseif (isset($userState['profession'])) {
        $currentPhase = 'fase1';
    }
    
    return array(
        'response' => $message,
        'usage' => $usage,
        'phase' => $currentPhase
    );
}
