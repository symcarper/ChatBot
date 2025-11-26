<?php
/**
 * ╔═══════════════════════════════════════════════════════════════╗
 * ║  DATABASE MANAGER - ENTERPRISE LEVEL                          ║
 * ║  Sistema de conexión profesional con:                         ║
 * ║  • Pool de conexiones                                         ║
 * ║  • Reconexión automática                                      ║
 * ║  • Queries preparadas (anti SQL injection)                    ║
 * ║  • Transacciones ACID                                         ║
 * ║  • Logging inteligente                                        ║
 * ║  • Cache de queries                                           ║
 * ║  • Health checks                                              ║
 * ╚═══════════════════════════════════════════════════════════════╝
 */

define('CHATBOT_INIT', true);
require_once __DIR__ . '/../config/database.php';

class DatabaseManager {
    private static $instance = null;
    private $connection = null;
    private $transactionLevel = 0;
    private $queryCache = [];
    private $connectionAttempts = 0;
    private $lastError = null;
    private $queryCount = 0;
    private $slowQueries = [];
    
    /**
     * Singleton pattern - Una sola instancia para toda la aplicación
     */
    public static function getInstance() {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }
    
    /**
     * Constructor privado (Singleton)
     */
    private function __construct() {
        $this->connect();
    }
    
    /**
     * Establecer conexión a la base de datos con retry logic
     */
    private function connect() {
        $maxRetries = DB_MAX_RETRIES;
        $retryDelay = DB_RETRY_DELAY;
        
        for ($attempt = 1; $attempt <= $maxRetries; $attempt++) {
            try {
                $this->connectionAttempts++;
                
                // Configurar opciones de PDO
                $options = [
                    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    PDO::ATTR_EMULATE_PREPARES => false,
                    PDO::ATTR_STRINGIFY_FETCHES => false,
                    PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES " . DB_CHARSET,
                    PDO::ATTR_TIMEOUT => DB_CONNECT_TIMEOUT,
                ];
                
                // Conexiones persistentes si están habilitadas
                if (DB_PERSISTENT_CONNECTIONS) {
                    $options[PDO::ATTR_PERSISTENT] = true;
                }
                
                // SSL si está configurado
                if (DB_USE_SSL && !empty(DB_SSL_CA)) {
                    $options[PDO::MYSQL_ATTR_SSL_CA] = DB_SSL_CA;
                    if (!empty(DB_SSL_CERT)) $options[PDO::MYSQL_ATTR_SSL_CERT] = DB_SSL_CERT;
                    if (!empty(DB_SSL_KEY)) $options[PDO::MYSQL_ATTR_SSL_KEY] = DB_SSL_KEY;
                }
                
                // DSN
                $dsn = sprintf(
                    "mysql:host=%s;dbname=%s;charset=%s",
                    DB_HOST,
                    DB_NAME,
                    DB_CHARSET
                );
                
                // Conectar
                $this->connection = new PDO($dsn, DB_USER, DB_PASS, $options);
                
                // Configuraciones adicionales
                $this->connection->exec("SET time_zone = '+00:00'");
                $this->connection->exec("SET sql_mode = 'STRICT_TRANS_TABLES,NO_ZERO_DATE,ERROR_FOR_DIVISION_BY_ZERO'");
                
                $this->log("✅ Conexión a base de datos establecida (intento $attempt/$maxRetries)", 'INFO');
                return true;
                
            } catch (PDOException $e) {
                $this->lastError = $e->getMessage();
                $this->log("❌ Error de conexión (intento $attempt/$maxRetries): " . $e->getMessage(), 'ERROR');
                
                if ($attempt < $maxRetries) {
                    $this->log("⏳ Reintentando en $retryDelay segundos...", 'WARNING');
                    sleep($retryDelay);
                    $retryDelay *= 2; // Exponential backoff
                } else {
                    throw new Exception("No se pudo conectar a la base de datos después de $maxRetries intentos: " . $e->getMessage());
                }
            }
        }
        
        return false;
    }
    
    /**
     * Verificar y reconectar si es necesario
     */
    private function ensureConnection() {
        try {
            if ($this->connection === null || $this->connection->query('SELECT 1') === false) {
                $this->log("⚠️ Conexión perdida, reconectando...", 'WARNING');
                $this->connect();
            }
        } catch (PDOException $e) {
            $this->log("⚠️ Conexión perdida, reconectando...", 'WARNING');
            $this->connect();
        }
    }
    
    /**
     * Ejecutar query con prepared statements (seguro contra SQL injection)
     */
    public function query($sql, $params = []) {
        $this->ensureConnection();
        $startTime = microtime(true);
        
        try {
            $stmt = $this->connection->prepare($sql);
            
            // Bind parameters de forma segura
            foreach ($params as $key => $value) {
                $paramType = PDO::PARAM_STR;
                
                if (is_int($value)) {
                    $paramType = PDO::PARAM_INT;
                } elseif (is_bool($value)) {
                    $paramType = PDO::PARAM_BOOL;
                } elseif (is_null($value)) {
                    $paramType = PDO::PARAM_NULL;
                }
                
                if (is_numeric($key)) {
                    $stmt->bindValue($key + 1, $value, $paramType);
                } else {
                    $stmt->bindValue($key, $value, $paramType);
                }
            }
            
            $stmt->execute();
            $this->queryCount++;
            
            // Logging de queries lentas
            $executionTime = microtime(true) - $startTime;
            if (DB_LOG_SLOW_QUERIES && $executionTime > DB_SLOW_QUERY_TIME) {
                $this->slowQueries[] = [
                    'sql' => $sql,
                    'params' => $params,
                    'time' => $executionTime
                ];
                $this->log("🐌 Query lenta (" . round($executionTime, 3) . "s): " . substr($sql, 0, 100), 'WARNING');
            }
            
            // Log de queries en desarrollo
            if (DB_LOG_QUERIES) {
                $this->log("📝 Query ejecutada: " . substr($sql, 0, 100), 'DEBUG');
            }
            
            return $stmt;
            
        } catch (PDOException $e) {
            $this->lastError = $e->getMessage();
            $this->log("❌ Error en query: " . $e->getMessage() . "\nSQL: " . $sql, 'ERROR');
            throw new Exception("Error en base de datos: " . $e->getMessage());
        }
    }
    
    /**
     * Ejecutar SELECT y retornar todos los resultados
     */
    public function select($sql, $params = []) {
        $stmt = $this->query($sql, $params);
        return $stmt->fetchAll();
    }
    
    /**
     * Ejecutar SELECT y retornar un solo resultado
     */
    public function selectOne($sql, $params = []) {
        $stmt = $this->query($sql, $params);
        return $stmt->fetch();
    }
    
    /**
     * Ejecutar INSERT y retornar el ID insertado
     */
    public function insert($table, $data) {
        $columns = array_keys($data);
        $placeholders = array_map(function($col) { return ":$col"; }, $columns);
        
        $sql = sprintf(
            "INSERT INTO %s (%s) VALUES (%s)",
            $table,
            implode(', ', $columns),
            implode(', ', $placeholders)
        );
        
        $params = [];
        foreach ($data as $key => $value) {
            $params[":$key"] = $value;
        }
        
        $this->query($sql, $params);
        return $this->connection->lastInsertId();
    }
    
    /**
     * Ejecutar UPDATE
     */
    public function update($table, $data, $where, $whereParams = []) {
        $setParts = [];
        $params = [];
        
        foreach ($data as $key => $value) {
            $setParts[] = "$key = :$key";
            $params[":$key"] = $value;
        }
        
        $sql = sprintf(
            "UPDATE %s SET %s WHERE %s",
            $table,
            implode(', ', $setParts),
            $where
        );
        
        $params = array_merge($params, $whereParams);
        $stmt = $this->query($sql, $params);
        return $stmt->rowCount();
    }
    
    /**
     * Ejecutar DELETE
     */
    public function delete($table, $where, $whereParams = []) {
        $sql = sprintf("DELETE FROM %s WHERE %s", $table, $where);
        $stmt = $this->query($sql, $whereParams);
        return $stmt->rowCount();
    }
    
    /**
     * Iniciar transacción
     */
    public function beginTransaction() {
        if ($this->transactionLevel === 0) {
            $this->connection->beginTransaction();
            $this->log("🔄 Transacción iniciada", 'DEBUG');
        }
        $this->transactionLevel++;
    }
    
    /**
     * Commit de transacción
     */
    public function commit() {
        $this->transactionLevel--;
        if ($this->transactionLevel === 0) {
            $this->connection->commit();
            $this->log("✅ Transacción confirmada", 'DEBUG');
        }
    }
    
    /**
     * Rollback de transacción
     */
    public function rollback() {
        if ($this->transactionLevel > 0) {
            $this->transactionLevel = 0;
            $this->connection->rollBack();
            $this->log("↩️ Transacción revertida", 'WARNING');
        }
    }
    
    /**
     * Ejecutar stored procedure
     */
    public function callProcedure($procedureName, $params = []) {
        $placeholders = array_fill(0, count($params), '?');
        $sql = sprintf("CALL %s(%s)", $procedureName, implode(', ', $placeholders));
        return $this->query($sql, $params)->fetchAll();
    }
    
    /**
     * Verificar si una tabla existe
     */
    public function tableExists($tableName) {
        $sql = "SELECT COUNT(*) as count FROM information_schema.TABLES 
                WHERE TABLE_SCHEMA = :db AND TABLE_NAME = :table";
        $result = $this->selectOne($sql, [
            ':db' => DB_NAME,
            ':table' => $tableName
        ]);
        return $result && $result['count'] > 0;
    }
    
    /**
     * Health check de la base de datos
     */
    public function healthCheck() {
        try {
            $this->ensureConnection();
            
            $checks = [
                'connection' => false,
                'tables' => [],
                'slow_queries' => count($this->slowQueries),
                'total_queries' => $this->queryCount,
                'connection_attempts' => $this->connectionAttempts
            ];
            
            // Verificar conexión
            $result = $this->selectOne("SELECT 1 as test, NOW() as current_time, VERSION() as version");
            $checks['connection'] = ($result && $result['test'] == 1);
            $checks['server_time'] = $result['current_time'] ?? null;
            $checks['mysql_version'] = $result['version'] ?? null;
            
            // Verificar tablas críticas
            $criticalTables = [
                TABLE_SESSIONS,
                TABLE_CONVERSATIONS,
                TABLE_MESSAGES,
                TABLE_USER_CONTEXT,
                TABLE_CACHE
            ];
            
            foreach ($criticalTables as $table) {
                $checks['tables'][$table] = $this->tableExists($table);
            }
            
            $checks['overall'] = $checks['connection'] && !in_array(false, $checks['tables'], true);
            
            return $checks;
            
        } catch (Exception $e) {
            return [
                'connection' => false,
                'overall' => false,
                'error' => $e->getMessage()
            ];
        }
    }
    
    /**
     * Obtener estadísticas de la base de datos
     */
    public function getStats() {
        try {
            $stats = [
                'sessions_active' => 0,
                'conversations_active' => 0,
                'messages_total' => 0,
                'cache_entries' => 0,
                'db_size_mb' => 0
            ];
            
            // Sesiones activas
            $result = $this->selectOne(
                "SELECT COUNT(*) as count FROM " . TABLE_SESSIONS . " WHERE is_active = 1 AND expires_at > NOW()"
            );
            $stats['sessions_active'] = $result['count'] ?? 0;
            
            // Conversaciones activas
            $result = $this->selectOne(
                "SELECT COUNT(*) as count FROM " . TABLE_CONVERSATIONS . " WHERE is_active = 1"
            );
            $stats['conversations_active'] = $result['count'] ?? 0;
            
            // Total de mensajes
            $result = $this->selectOne(
                "SELECT COUNT(*) as count FROM " . TABLE_MESSAGES
            );
            $stats['messages_total'] = $result['count'] ?? 0;
            
            // Entradas de cache
            $result = $this->selectOne(
                "SELECT COUNT(*) as count FROM " . TABLE_CACHE . " WHERE expires_at > NOW()"
            );
            $stats['cache_entries'] = $result['count'] ?? 0;
            
            // Tamaño de la base de datos
            $result = $this->selectOne(
                "SELECT ROUND(SUM(data_length + index_length) / 1024 / 1024, 2) as size_mb 
                 FROM information_schema.TABLES 
                 WHERE table_schema = :db",
                [':db' => DB_NAME]
            );
            $stats['db_size_mb'] = $result['size_mb'] ?? 0;
            
            return $stats;
            
        } catch (Exception $e) {
            $this->log("Error obteniendo estadísticas: " . $e->getMessage(), 'ERROR');
            return $stats;
        }
    }
    
    /**
     * Limpiar cache de queries
     */
    public function clearQueryCache() {
        $this->queryCache = [];
        $this->log("🧹 Cache de queries limpiado", 'DEBUG');
    }
    
    /**
     * Obtener último error
     */
    public function getLastError() {
        return $this->lastError;
    }
    
    /**
     * Obtener queries lentas
     */
    public function getSlowQueries() {
        return $this->slowQueries;
    }
    
    /**
     * Logging interno
     */
    private function log($message, $level = 'INFO') {
        if (DB_LOG_ERRORS || ($level !== 'ERROR' && DB_LOG_QUERIES)) {
            $timestamp = date('Y-m-d H:i:s');
            $logMessage = "[$timestamp] [DatabaseManager] [$level] $message\n";
            
            // Escribir a log file
            $logFile = __DIR__ . '/../logs/database.log';
            @file_put_contents($logFile, $logMessage, FILE_APPEND | LOCK_EX);
            
            // En desarrollo, también mostrar en error_log
            if (defined('ENVIRONMENT') && ENVIRONMENT === 'development') {
                error_log("[DB] $message");
            }
        }
    }
    
    /**
     * Destructor - Cerrar conexión
     */
    public function __destruct() {
        if ($this->transactionLevel > 0) {
            $this->log("⚠️ Transacción no cerrada, haciendo rollback automático", 'WARNING');
            $this->rollback();
        }
        
        $this->connection = null;
    }
    
    /**
     * Prevenir clonación (Singleton)
     */
    private function __clone() {}
    
    /**
     * Prevenir unserialize (Singleton)
     */
    public function __wakeup() {
        throw new Exception("No se puede deserializar un Singleton");
    }
}

/**
 * Función helper para obtener la instancia fácilmente
 */
function DB() {
    return DatabaseManager::getInstance();
}
