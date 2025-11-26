<?php
// ==================================================
// VALIDADOR INTELIGENTE DE ENTRADA DE USUARIO
// ==================================================
// Este módulo detecta y corrige errores comunes del usuario
// con respuestas amigables y educativas

class InputValidator {
    
    private $validFases = [1, 2, 3, 4];
    private $maxFase = 4;
    
    /**
     * Valida la entrada del usuario y detecta errores comunes
     * @param string $userMessage Mensaje del usuario
     * @return array ['isValid' => bool, 'correctedMessage' => string, 'errorType' => string, 'suggestion' => string]
     */
    public function validateInput($userMessage) {
        $result = [
            'isValid' => true,
            'correctedMessage' => $userMessage,
            'errorType' => null,
            'suggestion' => null,
            'needsCorrection' => false
        ];
        
        // Detectar si el usuario pregunta por una fase
        $faseDetected = $this->detectFaseRequest($userMessage);
        
        if ($faseDetected !== null) {
            $faseNum = $faseDetected['numero'];
            
            // Validar si la fase es válida
            if (!in_array($faseNum, $this->validFases)) {
                $result['isValid'] = false;
                $result['needsCorrection'] = true;
                $result['errorType'] = 'invalid_fase';
                $result['detectedFase'] = $faseNum;
                $result['suggestion'] = $this->generateSmartSuggestion($faseNum, $faseDetected['contexto']);
            }
        }
        
        // Detectar otros errores comunes
        $result = $this->detectOtherCommonErrors($userMessage, $result);
        
        return $result;
    }
    
    /**
     * Detecta si el usuario pregunta por una fase específica
     * @param string $message Mensaje del usuario
     * @return array|null Información de la fase detectada
     */
    private function detectFaseRequest($message) {
        $message = mb_strtolower($message);
        
        // Patrones para detectar referencias a fases
        $patterns = [
            '/(?:fase|etapa|phase)\s*(\d+)/i',
            '/(?:la|en|con|sobre)\s+(\d+)/i',
            '/ayud[ae].*(?:fase|etapa)\s*(\d+)/i',
            '/fase\s*n[úu]mero\s*(\d+)/i',
            '/(?:estoy|voy|necesito).*(?:fase|etapa)\s*(\d+)/i'
        ];
        
        foreach ($patterns as $pattern) {
            if (preg_match($pattern, $message, $matches)) {
                $numero = intval($matches[1]);
                
                // Detectar contexto de la pregunta
                $contexto = '';
                if (strpos($message, 'ayud') !== false) {
                    $contexto = 'ayuda';
                } elseif (strpos($message, 'estoy') !== false || strpos($message, 'encuentro') !== false) {
                    $contexto = 'ubicacion';
                } elseif (strpos($message, 'informacion') !== false || strpos($message, 'sobre') !== false) {
                    $contexto = 'informacion';
                } else {
                    $contexto = 'general';
                }
                
                return [
                    'numero' => $numero,
                    'contexto' => $contexto,
                    'match' => $matches[0]
                ];
            }
        }
        
        return null;
    }
    
    /**
     * Genera una sugerencia inteligente basada en el error del usuario
     * @param int $invalidFase Número de fase inválido
     * @param string $contexto Contexto de la pregunta
     * @return string Sugerencia formateada
     */
    private function generateSmartSuggestion($invalidFase, $contexto) {
        $response = "";
        
        // Respuestas con humor y empatía según el tipo de error
        if ($invalidFase > $this->maxFase) {
            // Usuario pregunta por fase que no existe (ej: fase 5, 6, 7...)
            $exceso = $invalidFase - $this->maxFase;
            
            if ($exceso === 1) {
                $response .= "😅 ¡Wow! Veo que tienes ganas de avanzar rápido, pero tenemos que frenar un poquito. ";
            } elseif ($exceso === 2) {
                $response .= "🚀 ¡Alto ahí, astronauta! ¡Te pasaste de largo! ";
            } else {
                $response .= "🤯 ¡Momento! Creo que has viajado al futuro. ";
            }
            
            $response .= "El proyecto \"Marca Personal\" tiene **solo 4 fases**, no {$invalidFase}.\n\n";
            $response .= "📚 **Las fases reales son:**\n";
            $response .= "• **Fase 1** (Sem 1-2): Análisis organizacional + identificación de problema\n";
            $response .= "• **Fase 2** (Sem 3-4): Investigación de branding + mercado laboral\n";
            $response .= "• **Fase 3** (Sem 5-6): Creación de portafolio digital + pitch\n";
            $response .= "• **Fase 4** (Sem 7): Presentación final + reflexión grupal\n\n";
            
            // Sugerir la última fase disponible
            $response .= "💡 ¿Tal vez quisiste decir **Fase 4** (la fase final)?\n";
            $response .= "¿O necesitas ayuda con alguna de las otras fases? ¡Dime cuál! 😊";
            
        } elseif ($invalidFase <= 0) {
            // Usuario pregunta por fase 0 o negativa
            $response .= "🤔 Mmm... **Fase {$invalidFase}**... ¡Esa es una fase muy misteriosa! ";
            $response .= "Lamentablemente, no tenemos una \"Fase 0\" ni fases negativas.\n\n";
            $response .= "🎯 El proyecto comienza en la **Fase 1** y termina en la **Fase 4**.\n\n";
            $response .= "📋 **Fases disponibles:**\n";
            $response .= "• **Fase 1** (Sem 1-2): Análisis organizacional\n";
            $response .= "• **Fase 2** (Sem 3-4): Investigación de mercado\n";
            $response .= "• **Fase 3** (Sem 5-6): Portafolio y pitch\n";
            $response .= "• **Fase 4** (Sem 7): Presentación final\n\n";
            $response .= "¿Con cuál de estas necesitas ayuda? 🚀";
        }
        
        return $response;
    }
    
    /**
     * Detecta otros errores comunes
     * @param string $message Mensaje del usuario
     * @param array $result Resultado actual de validación
     * @return array Resultado actualizado
     */
    private function detectOtherCommonErrors($message, $result) {
        $message = mb_strtolower($message);
        
        // Detectar confusión entre semana y fase
        if (preg_match('/semana\s*(\d+)/i', $message, $matches)) {
            $semana = intval($matches[1]);
            if ($semana > 7) {
                $result['isValid'] = false;
                $result['needsCorrection'] = true;
                $result['errorType'] = 'invalid_week';
                $result['suggestion'] = "⏰ El proyecto dura **7 semanas** en total, no {$semana}. ";
                $result['suggestion'] .= "¿Tal vez te confundiste con el número de fase?\n\n";
                $result['suggestion'] .= "📅 **Distribución temporal:**\n";
                $result['suggestion'] .= "• Fase 1: Semanas 1-2\n";
                $result['suggestion'] .= "• Fase 2: Semanas 3-4\n";
                $result['suggestion'] .= "• Fase 3: Semanas 5-6\n";
                $result['suggestion'] .= "• Fase 4: Semana 7\n\n";
                $result['suggestion'] .= "¿En qué semana o fase estás realmente? 😊";
            }
        }
        
        // Detectar lenguaje muy informal que podría ser confuso
        if (preg_match('/(xd|jaja|lol|wtf)/i', $message)) {
            // No es error, pero añadir un toque amigable
            $result['friendlyTone'] = true;
        }
        
        return $result;
    }
    
    /**
     * Obtiene información completa de todas las fases
     * @return array Información estructurada de las 4 fases
     */
    public function getAllFasesInfo() {
        return [
            'total_fases' => 4,
            'duracion_total' => '7 semanas',
            'fases' => [
                1 => [
                    'numero' => 1,
                    'nombre' => 'Lanzamiento del Proyecto y Exploración',
                    'semanas' => '1-2',
                    'descripcion' => 'Análisis organizacional e identificación de problema de innovación',
                    'entregables' => [
                        'Perfil de organización elegida',
                        'Contexto organizacional completo',
                        'Identificación de problema específico'
                    ]
                ],
                2 => [
                    'numero' => 2,
                    'nombre' => 'Investigación y Definición',
                    'semanas' => '3-4',
                    'descripcion' => 'Investigación de branding personal y mercado laboral',
                    'entregables' => [
                        'Análisis FODA personal',
                        'Investigación de mercado',
                        'Identificación de propuesta de valor'
                    ]
                ],
                3 => [
                    'numero' => 3,
                    'nombre' => 'Creación y Prototipado',
                    'semanas' => '5-6',
                    'descripcion' => 'Desarrollo de portafolio digital y preparación de pitch',
                    'entregables' => [
                        'Portafolio digital en Canva',
                        'Pitch estructurado (2-3 min)',
                        'Propuesta de innovación definida'
                    ]
                ],
                4 => [
                    'numero' => 4,
                    'nombre' => 'Presentación y Reflexión',
                    'semanas' => '7',
                    'descripcion' => 'Presentación final del proyecto y reflexión grupal',
                    'entregables' => [
                        'Presentación completa',
                        'Pitch profesional ejecutado',
                        'Reflexión grupal documentada'
                    ]
                ]
            ]
        ];
    }
    
    /**
     * Verifica si un mensaje es una consulta sobre fases válidas
     * @param string $message Mensaje del usuario
     * @return bool
     */
    public function isFaseQuery($message) {
        $message = mb_strtolower($message);
        $keywords = ['fase', 'etapa', 'phase', 'paso'];
        
        foreach ($keywords as $keyword) {
            if (strpos($message, $keyword) !== false) {
                return true;
            }
        }
        
        return false;
    }
    
    // ==================================================
    // MÉTODOS ESTÁTICOS PARA API
    // ==================================================
    
    /**
     * Sanitiza entrada de texto general (método estático para API)
     * @param string $input Texto a sanitizar
     * @return string Texto sanitizado
     */
    public static function sanitizeInput($input) {
        if (!is_string($input)) {
            return '';
        }
        
        // Eliminar espacios al inicio y final
        $input = trim($input);
        
        // Eliminar caracteres de control peligrosos
        $input = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/', '', $input);
        
        // Eliminar null bytes
        $input = str_replace(chr(0), '', $input);
        
        // Limpiar scripts y tags peligrosos básicos
        $input = strip_tags($input);
        
        return $input;
    }
    
    /**
     * Valida longitud del texto
     * @param string $input Texto a validar
     * @param int $min Longitud mínima
     * @param int $max Longitud máxima
     * @return bool True si está dentro del rango
     */
    public static function validateLength($input, $min = 1, $max = 2000) {
        $length = mb_strlen($input, 'UTF-8');
        return $length >= $min && $length <= $max;
    }
    
    /**
     * Valida que el texto no esté vacío
     * @param string $input Texto a validar
     * @return bool True si no está vacío
     */
    public static function isNotEmpty($input) {
        return !empty(trim($input));
    }
    
    /**
     * Sanitiza y valida mensaje de chat
     * @param string $message Mensaje a validar
     * @return array ['valid' => bool, 'message' => string, 'error' => string]
     */
    public static function validateChatMessage($message) {
        $result = array(
            'valid' => false,
            'message' => '',
            'error' => ''
        );
        
        // Sanitizar
        $cleaned = self::sanitizeInput($message);
        
        // Validar no vacío
        if (!self::isNotEmpty($cleaned)) {
            $result['error'] = 'El mensaje no puede estar vacío';
            return $result;
        }
        
        // Validar longitud
        if (!self::validateLength($cleaned, 1, 2000)) {
            $result['error'] = 'El mensaje debe tener entre 1 y 2000 caracteres';
            return $result;
        }
        
        // Validar caracteres sospechosos
        if (preg_match('/<script|javascript:|onerror=/i', $cleaned)) {
            $result['error'] = 'El mensaje contiene contenido no permitido';
            return $result;
        }
        
        $result['valid'] = true;
        $result['message'] = $cleaned;
        return $result;
    }
    
    /**
     * Limpia completamente texto para prevenir XSS
     * @param string $input Texto a limpiar
     * @return string Texto limpio
     */
    public static function cleanXSS($input) {
        if (!is_string($input)) {
            return '';
        }
        
        // Eliminar null bytes
        $input = str_replace(chr(0), '', $input);
        
        // Eliminar tags HTML
        $input = strip_tags($input);
        
        // Eliminar caracteres de control
        $input = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/', '', $input);
        
        return trim($input);
    }
}
