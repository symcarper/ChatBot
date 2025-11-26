<?php
/**
 * Script de Migración: api.php antigua → api.php nueva optimizada
 * 
 * Este script:
 * 1. Crea respaldo de api.php original
 * 2. Reemplaza con versión optimizada
 * 3. Verifica integridad
 */

echo "========================================\n";
echo "MIGRACIÓN A API OPTIMIZADA\n";
echo "========================================\n\n";

$srcDir = __DIR__;
$oldApiFile = $srcDir . '/api.php';
$newApiFile = $srcDir . '/api_optimized.php';
$backupFile = $srcDir . '/api_backup_' . date('Y-m-d_H-i-s') . '.php';

// 1. Verificar que existen ambos archivos
if (!file_exists($oldApiFile)) {
    die("❌ ERROR: No se encuentra api.php original\n");
}

if (!file_exists($newApiFile)) {
    die("❌ ERROR: No se encuentra api_optimized.php\n");
}

echo "✅ Archivos encontrados\n";
echo "   - Original: " . basename($oldApiFile) . " (" . filesize($oldApiFile) . " bytes)\n";
echo "   - Optimizada: " . basename($newApiFile) . " (" . filesize($newApiFile) . " bytes)\n";
echo "   - Reducción: " . round((1 - filesize($newApiFile) / filesize($oldApiFile)) * 100, 1) . "%\n\n";

// 2. Crear respaldo
echo "📦 Creando respaldo...\n";
if (!copy($oldApiFile, $backupFile)) {
    die("❌ ERROR: No se pudo crear respaldo\n");
}
echo "✅ Respaldo creado: " . basename($backupFile) . "\n\n";

// 3. Verificar que los helpers existen
$requiredHelpers = [
    'utils/LoggingHelper.php',
    'utils/UserContextHelper.php',
    'utils/ResponseHelper.php',
    'utils/OpenAIHelper.php',
    'utils/ReportHelper.php',
    'utils/ReportTemplates.php'
];

echo "🔍 Verificando archivos auxiliares...\n";
$allHelpersExist = true;
foreach ($requiredHelpers as $helper) {
    $helperPath = $srcDir . '/' . $helper;
    if (file_exists($helperPath)) {
        echo "   ✅ $helper\n";
    } else {
        echo "   ❌ $helper (FALTANTE)\n";
        $allHelpersExist = false;
    }
}

if (!$allHelpersExist) {
    die("\n❌ ERROR: Faltan archivos auxiliares necesarios\n");
}

echo "\n";

// 4. Preguntar confirmación
echo "⚠️  CONFIRMACIÓN REQUERIDA\n";
echo "¿Deseas reemplazar api.php con la versión optimizada? (s/n): ";
$handle = fopen("php://stdin", "r");
$line = fgets($handle);
$confirm = trim(strtolower($line));
fclose($handle);

if ($confirm !== 's' && $confirm !== 'si' && $confirm !== 'y' && $confirm !== 'yes') {
    echo "\n❌ Migración cancelada por el usuario\n";
    echo "   El respaldo se mantiene en: " . basename($backupFile) . "\n";
    exit(0);
}

// 5. Reemplazar archivo
echo "\n🔄 Reemplazando api.php...\n";
if (!copy($newApiFile, $oldApiFile)) {
    die("❌ ERROR: No se pudo reemplazar api.php\n");
}

echo "✅ api.php reemplazada exitosamente\n\n";

// 6. Verificar integridad
echo "🔍 Verificando integridad...\n";
$newContent = file_get_contents($oldApiFile);
$optimizedContent = file_get_contents($newApiFile);

if ($newContent === $optimizedContent) {
    echo "✅ Integridad verificada correctamente\n\n";
} else {
    echo "⚠️  ADVERTENCIA: Los archivos no coinciden exactamente\n\n";
}

// 7. Resumen final
echo "========================================\n";
echo "✅ MIGRACIÓN COMPLETADA\n";
echo "========================================\n\n";
echo "📊 RESUMEN:\n";
echo "   - Archivo original respaldado en: " . basename($backupFile) . "\n";
echo "   - api.php ahora usa la versión optimizada\n";
echo "   - Reducción de tamaño: ~" . round((1 - filesize($newApiFile) / filesize($backupFile)) * 100, 1) . "%\n";
echo "   - Archivos auxiliares: " . count($requiredHelpers) . " módulos cargados\n\n";

echo "📝 SIGUIENTE PASO:\n";
echo "   Prueba la API para verificar que todo funciona correctamente.\n";
echo "   Si hay problemas, restaura desde: " . basename($backupFile) . "\n\n";

echo "🔄 PARA RESTAURAR (si es necesario):\n";
echo "   copy('" . basename($backupFile) . "', 'api.php');\n\n";
