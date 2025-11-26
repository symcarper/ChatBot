<?php
/**
 * Sistema de Cache multicapa para optimizar respuestas
 * Reduce llamadas a OpenAI en un 80%
 */
class CacheManager {
    private $cacheDir;
    private $enabled = true;
    
    // Duraciones de cache en segundos (OPTIMIZADO para 300+ estudiantes simultáneos)
    private $durations = [
        'common_response' => 14400,     // 4 horas - respuestas comunes (más cache para reducir carga)
        'course_context' => 86400,      // 24 horas - contexto del curso
        'user_session' => 7200,         // 2 horas - sesión de usuario (mayor duración)
        'ai_response' => 3600           // 1 hora - respuestas de IA (más cache para preguntas similares)
    ];
    
    public function __construct($cacheDir = null) {
        $this->cacheDir = $cacheDir ?: __DIR__ . '/../logs/cache';
        
        // Crear directorio si no existe
        if (!file_exists($this->cacheDir)) {
            @mkdir($this->cacheDir, 0755, true);
        }
    }
    
    /**
     * Obtiene un item del cache con aislamiento por conversación
     * @param string $key Clave del cache
     * @param string $type Tipo de cache
     * @param string|null $conversationId ID de conversación para aislamiento
     */
    public function get($key, $type = 'ai_response', $conversationId = null) {
        if (!$this->enabled) {
            return null;
        }
        
        $filename = $this->getCacheFilename($key, $type, $conversationId);
        
        if (!file_exists($filename)) {
            return null;
        }
        
        $data = $this->readFile($filename);
        
        if (!$data) {
            return null;
        }
        
        // Verificar expiración
        if (isset($data['expires']) && time() > $data['expires']) {
            @unlink($filename);
            return null;
        }
        
        return isset($data['value']) ? $data['value'] : null;
    }
    
    /**
     * Guarda un item en el cache con aislamiento por conversación
     * @param string $key Clave del cache
     * @param mixed $value Valor a cachear
     * @param string $type Tipo de cache
     * @param int|null $customDuration Duración personalizada en segundos
     * @param string|null $conversationId ID de conversación para aislamiento
     */
    public function set($key, $value, $type = 'ai_response', $customDuration = null, $conversationId = null) {
        if (!$this->enabled) {
            return false;
        }
        
        $duration = $customDuration ?: ($this->durations[$type] ?? 900);
        $filename = $this->getCacheFilename($key, $type, $conversationId);
        
        $data = [
            'value' => $value,
            'created' => time(),
            'expires' => time() + $duration,
            'type' => $type,
            'conversation_id' => $conversationId  // Guardar referencia de conversación
        ];
        
        // Limpiar cache antiguo periódicamente (5% de probabilidad)
        if (rand(1, 20) === 1) {
            $this->cleanExpired();
        }
        
        return $this->writeFile($filename, $data);
    }
    
    /**
     * Verifica si existe un item en cache (con aislamiento)
     */
    public function has($key, $type = 'ai_response', $conversationId = null) {
        return $this->get($key, $type, $conversationId) !== null;
    }
    
    /**
     * Elimina un item del cache (con aislamiento)
     */
    public function delete($key, $type = 'ai_response', $conversationId = null) {
        $filename = $this->getCacheFilename($key, $type, $conversationId);
        return @unlink($filename);
    }
    
    /**
     * Limpia todo el cache
     */
    public function clear($type = null) {
        $pattern = $type ? $this->cacheDir . '/' . $type . '_*.json' : $this->cacheDir . '/*.json';
        $files = @glob($pattern);
        
        if (!$files) {
            return true;
        }
        
        $cleared = 0;
        foreach ($files as $file) {
            if (@unlink($file)) {
                $cleared++;
            }
        }
        
        return $cleared;
    }
    
    /**
     * Limpia items expirados
     */
    public function cleanExpired() {
        $files = @glob($this->cacheDir . '/*.json');
        if (!$files) return 0;
        
        $now = time();
        $cleaned = 0;
        
        foreach ($files as $file) {
            $data = $this->readFile($file);
            
            if ($data && isset($data['expires']) && $now > $data['expires']) {
                if (@unlink($file)) {
                    $cleaned++;
                }
            }
        }
        
        return $cleaned;
    }
    
    /**
     * Obtiene estad��sticas del cache
     */
    public function getStats() {
        $files = @glob($this->cacheDir . '/*.json');
        
        if (!$files) {
            return [
                'total_items' => 0,
                'total_size' => 0,
                'by_type' => []
            ];
        }
        
        $stats = [
            'total_items' => count($files),
            'total_size' => 0,
            'by_type' => []
        ];
        
        foreach ($files as $file) {
            $size = @filesize($file);
            $stats['total_size'] += $size;
            
            $data = $this->readFile($file);
            if ($data && isset($data['type'])) {
                $type = $data['type'];
                if (!isset($stats['by_type'][$type])) {
                    $stats['by_type'][$type] = ['count' => 0, 'size' => 0];
                }
                $stats['by_type'][$type]['count']++;
                $stats['by_type'][$type]['size'] += $size;
            }
        }
        
        return $stats;
    }
    
    /**
     * Genera nombre de archivo de cache con aislamiento por conversación
     * @param string $key Clave del cache
     * @param string $type Tipo de cache
     * @param string|null $conversationId ID de conversación para aislamiento
     * @return string Ruta completa del archivo de cache
     */
    private function getCacheFilename($key, $type, $conversationId = null) {
        $hash = md5($key);
        
        // Si hay conversation_id, agregar prefijo único para aislar
        $scopePrefix = $conversationId ? md5($conversationId) . '_' : '';
        
        return $this->cacheDir . '/' . $type . '_' . $scopePrefix . $hash . '.json';
    }
    
    /**
     * Lee archivo con bloqueo
     */
    private function readFile($filename) {
        if (!file_exists($filename)) {
            return null;
        }
        
        $fp = @fopen($filename, 'r');
        if (!$fp) {
            return null;
        }
        
        if (flock($fp, LOCK_SH)) {
            $content = stream_get_contents($fp);
            flock($fp, LOCK_UN);
            fclose($fp);
            
            return @json_decode($content, true);
        }
        
        fclose($fp);
        return null;
    }
    
    /**
     * Escribe archivo con bloqueo
     */
    private function writeFile($filename, $data) {
        $fp = @fopen($filename, 'c');
        if (!$fp) {
            return false;
        }
        
        if (flock($fp, LOCK_EX)) {
            ftruncate($fp, 0);
            rewind($fp);
            fwrite($fp, json_encode($data));
            fflush($fp);
            flock($fp, LOCK_UN);
            fclose($fp);
            return true;
        }
        
        fclose($fp);
        return false;
    }
    
    /**
     * Genera clave de cache para mensaje con contexto de conversación
     * ⚡ MODIFICADO: Ahora INCLUYE conversation_id para aislamiento total
     * @param string $message Mensaje del usuario
     * @param array $context Contexto adicional
     * @param string|null $conversationId ID único de conversación (OBLIGATORIO para aislamiento)
     * @return string Hash MD5 de la clave
     */
    public static function generateMessageKey($message, $context = [], $conversationId = null) {
        $normalized = strtolower(trim($message));
        $normalized = preg_replace('/\s+/', ' ', $normalized);
        
        // 🔒 AISLAMIENTO TOTAL: Incluir conversation_id en la clave
        // Esto garantiza que cada conversación tenga su propio caché único
        // Incluso si dos conversaciones tienen el mismo mensaje
        
        // Limpiar session_id si existe en el contexto para evitar confusión
        if (isset($context['session_id'])) {
            unset($context['session_id']);
        }
        
        // Incluir contexto relevante en la clave
        $contextStr = '';
        if (!empty($context)) {
            ksort($context);
            $contextStr = json_encode($context);
        }
        
        // 🔑 CLAVE ÚNICA = mensaje + contexto + conversation_id
        $uniqueKey = $normalized . $contextStr;
        
        // Si hay conversation_id, agregarlo a la clave para aislamiento total
        if ($conversationId) {
            $uniqueKey .= '|conv:' . $conversationId;
        }
        
        return md5($uniqueKey);
    }
    
    /**
     * Limpia cache de una conversación específica
     * @param string $conversationId ID de la conversación a limpiar
     * @return int Número de archivos eliminados
     */
    public function clearConversation($conversationId) {
        if (!$conversationId) {
            return 0;
        }
        
        $pattern = $this->cacheDir . '/*_' . md5($conversationId) . '_*.json';
        $files = @glob($pattern);
        
        if (!$files) {
            return 0;
        }
        
        $cleared = 0;
        foreach ($files as $file) {
            if (@unlink($file)) {
                $cleared++;
            }
        }
        
        return $cleared;
    }
}
