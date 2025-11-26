<?php
/**
 * Script para registrar usuario activo
 * Trackea usuarios simplemente por tener el chatbot abierto
 */

header('Content-Type: application/json');

// Archivo para trackear usuarios activos - Ruta actualizada
$activeUsersFile = __DIR__ . '/../../logs/active_users.json';

// Asegurar que el directorio existe
if (!file_exists(__DIR__ . '/../../logs')) {
    mkdir(__DIR__ . '/../../logs', 0755, true);
}

// Iniciar sesión si no está iniciada
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$sessionId = session_id();
$userAgent = $_SERVER['HTTP_USER_AGENT'] ?? 'Unknown';
$ipAddress = $_SERVER['REMOTE_ADDR'] ?? 'Unknown';
$requestUri = $_SERVER['REQUEST_URI'] ?? '/';

// Crear identificador único del usuario basado en múltiples factores
$userId = md5($sessionId . $ipAddress);

// Cargar usuarios activos existentes
$activeUsers = [];
if (file_exists($activeUsersFile)) {
    $content = file_get_contents($activeUsersFile);
    $activeUsers = json_decode($content, true) ?? [];
}

// Tiempo actual
$now = time();

// Limpiar usuarios inactivos (sin actividad en más de 5 minutos)
$fiveMinutesAgo = $now - (5 * 60);
$cleanedUsers = [];

foreach ($activeUsers as $uid => $user) {
    $lastActivity = $user['last_activity'] ?? 0;
    // Mantener solo usuarios activos en los últimos 5 minutos
    if ($lastActivity >= $fiveMinutesAgo) {
        $cleanedUsers[$uid] = $user;
    }
}

$activeUsers = $cleanedUsers;

// Detectar si es dispositivo móvil
function isMobileDevice($userAgent) {
    $mobileKeywords = ['Mobile', 'Android', 'iPhone', 'iPad', 'Windows Phone', 'BlackBerry'];
    foreach ($mobileKeywords as $keyword) {
        if (stripos($userAgent, $keyword) !== false) {
            return true;
        }
    }
    return false;
}

$isMobile = isMobileDevice($userAgent);
$deviceType = $isMobile ? 'mobile' : 'desktop';

// Actualizar o agregar usuario actual
$activeUsers[$userId] = [
    'session_id' => $sessionId,
    'ip_address' => $ipAddress,
    'user_agent' => substr($userAgent, 0, 150),
    'device_type' => $deviceType,
    'last_activity' => $now,
    'last_uri' => $requestUri,
    'timestamp' => date('Y-m-d H:i:s'),
    'last_update' => date('Y-m-d H:i:s')
];

// Guardar archivo actualizado
$saved = file_put_contents($activeUsersFile, json_encode($activeUsers, JSON_PRETTY_PRINT));

// Contar usuarios activos por tipo de dispositivo
$mobileCount = 0;
$desktopCount = 0;

foreach ($activeUsers as $user) {
    if (($user['device_type'] ?? 'desktop') === 'mobile') {
        $mobileCount++;
    } else {
        $desktopCount++;
    }
}

// Responder
echo json_encode([
    'success' => true,
    'user_id' => $userId,
    'device_type' => $deviceType,
    'total_active_users' => count($activeUsers),
    'mobile_users' => $mobileCount,
    'desktop_users' => $desktopCount,
    'timestamp' => date('Y-m-d H:i:s'),
    'saved' => $saved !== false
]);
?>
