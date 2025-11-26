<?php
/**
 * Sistema de Rate Limiting para prevenir abuso y sobrecarga
 * Soporta límites por IP y por sesión
 */
class RateLimiter {
    private $storageDir;
    private $limits = [
        'ip' => ['requests' => 200, 'period' => 60], // 200 requests por minuto por IP (red compartida universidad)
        'session' => ['requests' => 120, 'period' => 3600] // 120 requests por hora por estudiante (2 por minuto promedio)
    ];
    
    public function __construct($storageDir = null) {
        $this->storageDir = $storageDir ?: __DIR__ . '/../logs/rate_limits';
        
        // Crear directorio si no existe
        if (!file_exists($this->storageDir)) {
            @mkdir($this->storageDir, 0755, true);
        }
    }
    
    /**
     * Verifica si una petición está permitida
     */
    public function checkLimit($identifier, $type = 'ip') {
        if (!isset($this->limits[$type])) {
            return ['allowed' => true];
        }
        
        $limit = $this->limits[$type];
        $filename = $this->storageDir . '/' . $type . '_' . md5($identifier) . '.json';
        
        // Limpiar archivos antiguos periódicamente (1% de probabilidad)
        if (rand(1, 100) === 1) {
            $this->cleanOldFiles();
        }
        
        $now = time();
        $data = $this->readFile($filename);
        
        if (!$data) {
            $data = [
                'count' => 0,
                'reset_time' => $now + $limit['period'],
                'first_request' => $now
            ];
        }
        
        // Resetear contador si el período ha expirado
        if ($now >= $data['reset_time']) {
            $data = [
                'count' => 0,
                'reset_time' => $now + $limit['period'],
                'first_request' => $now
            ];
        }
        
        // Verificar límite
        if ($data['count'] >= $limit['requests']) {
            $retryAfter = $data['reset_time'] - $now;
            return [
                'allowed' => false,
                'retry_after' => $retryAfter,
                'limit' => $limit['requests'],
                'remaining' => 0
            ];
        }
        
        // Incrementar contador
        $data['count']++;
        $this->writeFile($filename, $data);
        
        return [
            'allowed' => true,
            'limit' => $limit['requests'],
            'remaining' => $limit['requests'] - $data['count'],
            'reset_time' => $data['reset_time']
        ];
    }
    
    /**
     * Lee archivo con bloqueo para prevenir race conditions
     */
    private function readFile($filename) {
        if (!file_exists($filename)) {
            return null;
        }
        
        $fp = @fopen($filename, 'r');
        if (!$fp) {
            return null;
        }
        
        // Bloqueo compartido (lectura)
        if (flock($fp, LOCK_SH)) {
            $content = stream_get_contents($fp);
            flock($fp, LOCK_UN);
            fclose($fp);
            
            $data = @json_decode($content, true);
            return $data ?: null;
        }
        
        fclose($fp);
        return null;
    }
    
    /**
     * Escribe archivo con bloqueo exclusivo
     */
    private function writeFile($filename, $data) {
        $fp = @fopen($filename, 'c');
        if (!$fp) {
            return false;
        }
        
        // Bloqueo exclusivo (escritura)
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
     * Limpia archivos de rate limit antiguos (>2 horas)
     */
    private function cleanOldFiles() {
        $files = @glob($this->storageDir . '/*.json');
        if (!$files) return;
        
        $cutoff = time() - 7200; // 2 horas
        
        foreach ($files as $file) {
            if (@filemtime($file) < $cutoff) {
                @unlink($file);
            }
        }
    }
    
    /**
     * Obtiene identificador del cliente
     */
    public static function getClientIdentifier() {
        // Usar varios métodos para identificar cliente
        $identifiers = [];
        
        if (isset($_SERVER['HTTP_X_FORWARDED_FOR'])) {
            $identifiers[] = $_SERVER['HTTP_X_FORWARDED_FOR'];
        }
        
        if (isset($_SERVER['REMOTE_ADDR'])) {
            $identifiers[] = $_SERVER['REMOTE_ADDR'];
        }
        
        if (isset($_SERVER['HTTP_USER_AGENT'])) {
            $identifiers[] = substr($_SERVER['HTTP_USER_AGENT'], 0, 100);
        }
        
        return md5(implode('|', $identifiers));
    }
}
