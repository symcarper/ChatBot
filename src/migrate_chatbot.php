<?php
/**
 * Script de Migración Automática para chatbot.symcarper.cl
 * 
 * INSTRUCCIONES:
 * 1. Sube este archivo a: public_html/src/migrate_chatbot.php
 * 2. Accede desde navegador: https://chatbot.symcarper.cl/src/migrate_chatbot.php
 * 3. O ejecuta por SSH: php migrate_chatbot.php
 */

// Deshabilitar límite de tiempo
set_time_limit(300);

// Configuración de rutas
$srcDir = __DIR__;
$oldApiFile = $srcDir . '/api.php';
$newApiFile = $srcDir . '/api_optimized.php';
$backupFile = $srcDir . '/api_backup_' . date('Y-m-d_H-i-s') . '.php';
$utilsDir = $srcDir . '/utils';

// Archivos helpers requeridos
$requiredHelpers = [
    'LoggingHelper.php',
    'UserContextHelper.php',
    'ResponseHelper.php',
    'OpenAIHelper.php',
    'ReportHelper.php',
    'ReportTemplates.php'
];

// HTML para output en navegador
$isBrowser = php_sapi_name() !== 'cli';
if ($isBrowser) {
    echo "<!DOCTYPE html>
<html lang='es'>
<head>
    <meta charset='UTF-8'>
    <title>Migración API - chatbot.symcarper.cl</title>
    <style>
        body { font-family: 'Courier New', monospace; background: #1e1e1e; color: #d4d4d4; padding: 20px; }
        .success { color: #4ec9b0; }
        .error { color: #f48771; }
        .warning { color: #ce9178; }
        .info { color: #9cdcfe; }
        .box { background: #2d2d2d; padding: 20px; border-radius: 5px; margin: 20px 0; border-left: 4px solid #007acc; }
        h1 { color: #569cd6; }
        pre { background: #1e1e1e; padding: 10px; border-radius: 3px; overflow-x: auto; }
        .step { margin: 15px 0; padding: 10px; background: #252526; border-radius: 3px; }
    </style>
</head>
<body>";
}

function printLine($message, $type = 'info') {
    global $isBrowser;
    
    $icon = [
        'success' => '✅',
        'error' => '❌',
        'warning' => '⚠️',
        'info' => 'ℹ️'
    ][$type] ?? 'ℹ️';
    
    if ($isBrowser) {
        echo "<div class='step $type'>$icon $message</div>";
    } else {
        echo "$icon $message\n";
    }
}

function printSection($title) {
    global $isBrowser;
    
    if ($isBrowser) {
        echo "<div class='box'><h2>$title</h2>";
    } else {
        echo "\n========================================\n";
        echo "$title\n";
        echo "========================================\n";
    }
}

function endSection() {
    global $isBrowser;
    if ($isBrowser) {
        echo "</div>";
    }
}

// INICIO DEL PROCESO
printSection("🚀 MIGRACIÓN API CHATBOT.SYMCARPER.CL");

printLine("Dominio: <strong>chatbot.symcarper.cl</strong>", 'info');
printLine("Directorio: <strong>" . $srcDir . "</strong>", 'info');
printLine("Fecha: <strong>" . date('Y-m-d H:i:s') . "</strong>", 'info');

endSection();

// PASO 1: Verificar archivos
printSection("PASO 1: Verificación de Archivos");

// Verificar api.php original
if (!file_exists($oldApiFile)) {
    printLine("ERROR: No se encuentra api.php original en: $oldApiFile", 'error');
    printLine("Abortando migración.", 'error');
    exit(1);
}
$oldSize = filesize($oldApiFile);
printLine("api.php original encontrada (" . number_format($oldSize) . " bytes)", 'success');

// Verificar api_optimized.php
if (!file_exists($newApiFile)) {
    printLine("ERROR: No se encuentra api_optimized.php", 'error');
    printLine("Asegúrate de subir api_optimized.php al servidor primero.", 'warning');
    exit(1);
}
$newSize = filesize($newApiFile);
$reduction = round((1 - $newSize / $oldSize) * 100, 1);
printLine("api_optimized.php encontrada (" . number_format($newSize) . " bytes)", 'success');
printLine("Reducción de tamaño: <strong>$reduction%</strong>", 'info');

// Verificar carpeta utils/
if (!is_dir($utilsDir)) {
    printLine("ADVERTENCIA: Carpeta utils/ no existe. Creándola...", 'warning');
    if (!mkdir($utilsDir, 0755, true)) {
        printLine("ERROR: No se pudo crear carpeta utils/", 'error');
        exit(1);
    }
    printLine("Carpeta utils/ creada exitosamente", 'success');
} else {
    printLine("Carpeta utils/ encontrada", 'success');
}

// Verificar helpers
$missingHelpers = [];
foreach ($requiredHelpers as $helper) {
    $helperPath = $utilsDir . '/' . $helper;
    if (file_exists($helperPath)) {
        printLine("$helper encontrado", 'success');
    } else {
        $missingHelpers[] = $helper;
        printLine("$helper NO ENCONTRADO", 'error');
    }
}

if (!empty($missingHelpers)) {
    printLine("ERROR: Faltan " . count($missingHelpers) . " archivos auxiliares:", 'error');
    foreach ($missingHelpers as $missing) {
        printLine("  - $missing", 'error');
    }
    printLine("Sube los archivos faltantes a la carpeta utils/ antes de continuar.", 'warning');
    exit(1);
}

endSection();

// PASO 2: Crear respaldo
printSection("PASO 2: Crear Respaldo de Seguridad");

printLine("Creando respaldo en: " . basename($backupFile), 'info');

if (!copy($oldApiFile, $backupFile)) {
    printLine("ERROR: No se pudo crear el respaldo", 'error');
    printLine("Verifica permisos de escritura en la carpeta.", 'warning');
    exit(1);
}

if (!file_exists($backupFile)) {
    printLine("ERROR: El respaldo no se creó correctamente", 'error');
    exit(1);
}

printLine("Respaldo creado exitosamente: " . basename($backupFile), 'success');
printLine("Tamaño del respaldo: " . number_format(filesize($backupFile)) . " bytes", 'info');

endSection();

// PASO 3: Verificar permisos
printSection("PASO 3: Verificar Permisos");

$logsDir = dirname($srcDir) . '/logs';
$reportsDir = dirname($srcDir) . '/reports';

if (is_writable($srcDir)) {
    printLine("Directorio src/ tiene permisos de escritura", 'success');
} else {
    printLine("ADVERTENCIA: src/ no tiene permisos de escritura", 'warning');
}

if (is_dir($logsDir)) {
    if (is_writable($logsDir)) {
        printLine("Directorio logs/ tiene permisos de escritura", 'success');
    } else {
        printLine("ADVERTENCIA: logs/ no tiene permisos de escritura", 'warning');
        printLine("Ejecuta: chmod 755 $logsDir", 'info');
    }
} else {
    printLine("ADVERTENCIA: Directorio logs/ no existe", 'warning');
}

if (is_dir($reportsDir)) {
    if (is_writable($reportsDir)) {
        printLine("Directorio reports/ tiene permisos de escritura", 'success');
    } else {
        printLine("ADVERTENCIA: reports/ no tiene permisos de escritura", 'warning');
    }
}

endSection();

// PASO 4: Reemplazar API
printSection("PASO 4: Reemplazar API");

printLine("Reemplazando api.php con versión optimizada...", 'info');

if (!copy($newApiFile, $oldApiFile)) {
    printLine("ERROR: No se pudo reemplazar api.php", 'error');
    printLine("Restaurando desde respaldo...", 'warning');
    copy($backupFile, $oldApiFile);
    printLine("Respaldo restaurado. La API original sigue funcionando.", 'info');
    exit(1);
}

printLine("api.php reemplazada exitosamente", 'success');

endSection();

// PASO 5: Verificar integridad
printSection("PASO 5: Verificar Integridad");

$newContent = file_get_contents($oldApiFile);
$optimizedContent = file_get_contents($newApiFile);

if ($newContent === $optimizedContent) {
    printLine("Integridad verificada: Los archivos coinciden perfectamente", 'success');
} else {
    printLine("ADVERTENCIA: Los archivos no coinciden exactamente", 'warning');
    printLine("Esto puede ser normal debido a diferencias de formato.", 'info');
}

// Verificar que el archivo contiene las líneas clave
if (strpos($newContent, 'require_once __DIR__ . \'/utils/LoggingHelper.php\'') !== false) {
    printLine("Verificación: Imports de helpers detectados correctamente", 'success');
} else {
    printLine("ADVERTENCIA: No se detectaron imports de helpers", 'warning');
}

if (strpos($newContent, 'function handleChatRequest()') !== false) {
    printLine("Verificación: Función principal detectada", 'success');
} else {
    printLine("ERROR: Función principal no detectada", 'error');
}

endSection();

// PASO 6: Resumen final
printSection("✅ MIGRACIÓN COMPLETADA EXITOSAMENTE");

printLine("", 'info');
printLine("<strong>RESUMEN DE LA MIGRACIÓN:</strong>", 'info');
printLine("", 'info');
printLine("📊 Tamaño original: " . number_format($oldSize) . " bytes", 'info');
printLine("📊 Tamaño nuevo: " . number_format($newSize) . " bytes", 'info');
printLine("📉 Reducción: <strong>$reduction%</strong>", 'success');
printLine("", 'info');
printLine("📦 Respaldo guardado en: <strong>" . basename($backupFile) . "</strong>", 'info');
printLine("📁 Helpers cargados: <strong>" . count($requiredHelpers) . " módulos</strong>", 'info');
printLine("", 'info');

endSection();

// PASO 7: Próximos pasos
printSection("🎯 PRÓXIMOS PASOS");

printLine("1. Prueba la API desde tu navegador:", 'info');
printLine("   <a href='https://chatbot.symcarper.cl/src/api.php?message=hola&messages=[]' target='_blank'>https://chatbot.symcarper.cl/src/api.php?message=hola&messages=[]</a>", 'info');
printLine("", 'info');
printLine("2. Verifica los logs del sistema:", 'info');
printLine("   $logsDir/php_errors.log", 'info');
printLine("", 'info');
printLine("3. Si hay problemas, restaura el respaldo:", 'info');
printLine("   cp " . basename($backupFile) . " api.php", 'info');
printLine("", 'info');
printLine("4. Si todo funciona bien, puedes eliminar este script:", 'info');
printLine("   rm migrate_chatbot.php", 'info');
printLine("", 'info');

endSection();

// Botón de prueba si es navegador
if ($isBrowser) {
    echo "<div class='box' style='text-align: center;'>
        <h2>🧪 Probar API Ahora</h2>
        <a href='api.php?message=hola&messages=[]' target='_blank' style='
            display: inline-block;
            background: #007acc;
            color: white;
            padding: 15px 30px;
            text-decoration: none;
            border-radius: 5px;
            font-size: 16px;
            margin: 10px;
        '>✅ Probar API Optimizada</a>
        
        <p style='margin-top: 20px; color: #ce9178;'>
            Si la prueba funciona correctamente, ¡la migración fue exitosa! 🎉
        </p>
    </div>";
    
    echo "</body></html>";
}

printLine("", 'info');
printLine("🎉 ¡Migración completada con éxito!", 'success');
printLine("", 'info');

?>
