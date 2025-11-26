<?php
/**
 * Sistema de rotación automática de logs
 * Previene crecimiento infinito de archivos
 */
class LogRotator {
    private $maxSize = 10485760; // 10 MB
    private $maxFiles = 5; // Mantener 5 archivos rotados
    
    /**
     * Registra un mensaje con rotación automática
     */
    public function log($logFile, $message, $autoRotate = true) {
        // Rotar si es necesario
        if ($autoRotate && file_exists($logFile)) {
            $this->rotateIfNeeded($logFile);
        }
        
        // Agregar timestamp si el mensaje no lo tiene
        if (strpos($message, '[') !== 0) {
            $message = '[' . date('Y-m-d H:i:s') . '] ' . $message;
        }
        
        // Escribir con bloqueo
        return $this->writeWithLock($logFile, $message . "\n", FILE_APPEND);
    }
    
    /**
     * Rotación de logs si excede el tamaño máximo
     */
    public function rotateIfNeeded($logFile) {
        if (!file_exists($logFile)) {
            return false;
        }
        
        $size = @filesize($logFile);
        
        if ($size < $this->maxSize) {
            return false;
        }
        
        return $this->rotate($logFile);
    }
    
    /**
     * Realiza la rotación del archivo
     */
    public function rotate($logFile) {
        if (!file_exists($logFile)) {
            return false;
        }
        
        $dir = dirname($logFile);
        $basename = basename($logFile);
        
        // Eliminar el archivo más antiguo si existe
        $oldestFile = $dir . '/' . $basename . '.' . $this->maxFiles;
        if (file_exists($oldestFile)) {
            @unlink($oldestFile);
        }
        
        // Rotar archivos existentes
        for ($i = $this->maxFiles - 1; $i >= 1; $i--) {
            $oldFile = $dir . '/' . $basename . '.' . $i;
            $newFile = $dir . '/' . $basename . '.' . ($i + 1);
            
            if (file_exists($oldFile)) {
                @rename($oldFile, $newFile);
            }
        }
        
        // Rotar el archivo actual
        $rotatedFile = $dir . '/' . $basename . '.1';
        @rename($logFile, $rotatedFile);
        
        // Crear nuevo archivo vacío
        @touch($logFile);
        @chmod($logFile, 0666);
        
        return true;
    }
    
    /**
     * Escribe con bloqueo de archivo
     */
    private function writeWithLock($filename, $data, $flags = 0) {
        $dir = dirname($filename);
        if (!file_exists($dir)) {
            @mkdir($dir, 0755, true);
        }
        
        $fp = @fopen($filename, ($flags & FILE_APPEND) ? 'a' : 'w');
        if (!$fp) {
            return false;
        }
        
        if (flock($fp, LOCK_EX)) {
            $result = fwrite($fp, $data);
            fflush($fp);
            flock($fp, LOCK_UN);
            fclose($fp);
            return $result !== false;
        }
        
        fclose($fp);
        return false;
    }
    
    /**
     * Lee archivo JSON con bloqueo y rotación
     */
    public function readJSON($filename) {
        if (!file_exists($filename)) {
            return [];
        }
        
        // Rotar si es necesario antes de leer
        $this->rotateIfNeeded($filename);
        
        $fp = @fopen($filename, 'r');
        if (!$fp) {
            return [];
        }
        
        if (flock($fp, LOCK_SH)) {
            $content = stream_get_contents($fp);
            flock($fp, LOCK_UN);
            fclose($fp);
            
            $data = @json_decode($content, true);
            return is_array($data) ? $data : [];
        }
        
        fclose($fp);
        return [];
    }
    
    /**
     * Escribe archivo JSON con bloqueo y rotación
     */
    public function writeJSON($filename, $data) {
        // Rotar si es necesario antes de escribir
        $this->rotateIfNeeded($filename);
        
        $dir = dirname($filename);
        if (!file_exists($dir)) {
            @mkdir($dir, 0755, true);
        }
        
        $fp = @fopen($filename, 'c');
        if (!$fp) {
            return false;
        }
        
        if (flock($fp, LOCK_EX)) {
            ftruncate($fp, 0);
            rewind($fp);
            $json = json_encode($data, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
            fwrite($fp, $json);
            fflush($fp);
            flock($fp, LOCK_UN);
            fclose($fp);
            return true;
        }
        
        fclose($fp);
        return false;
    }
    
    /**
     * Limpia logs antiguos (más de 7 días)
     */
    public function cleanOldLogs($logDir, $daysOld = 7) {
        $files = @glob($logDir . '/*.log*');
        if (!$files) return 0;
        
        $cutoff = time() - ($daysOld * 86400);
        $cleaned = 0;
        
        foreach ($files as $file) {
            if (@filemtime($file) < $cutoff) {
                if (@unlink($file)) {
                    $cleaned++;
                }
            }
        }
        
        return $cleaned;
    }
    
    /**
     * Obtiene tamaño total de logs
     */
    public function getLogSize($logDir) {
        $files = @glob($logDir . '/*');
        if (!$files) return 0;
        
        $totalSize = 0;
        foreach ($files as $file) {
            if (is_file($file)) {
                $totalSize += @filesize($file);
            }
        }
        
        return $totalSize;
    }
}
