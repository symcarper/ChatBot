<?php
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST');
header('Access-Control-Allow-Headers: Content-Type');

// Configuración de errores
error_reporting(E_ALL);
ini_set('display_errors', 0);
ini_set('log_errors', 1);

/**
 * Genera un informe PDF detallado
 */
function generateDetailedReport($content, $title, $studentName = '') {
    require_once 'vendor/autoload.php'; // Si usas Composer para librerías
    
    // Crear contenido HTML del informe
    $html = generateHTMLReport($content, $title, $studentName);
    
    // Generar PDF usando HTML2PDF o similar
    // Por ahora, generaremos un archivo HTML descargable
    $filename = 'informe_' . date('Y-m-d_H-i-s') . '.html';
    $reportsDir = __DIR__ . '/../../reports/';
    $filepath = $reportsDir . $filename;
    
    // Crear directorio si no existe
    if (!is_dir($reportsDir)) {
        mkdir($reportsDir, 0755, true);
    }
    
    // Guardar archivo
    file_put_contents($filepath, $html);
    
    return [
        'success' => true,
        'filename' => $filename,
        'download_url' => $filepath,
        'size' => filesize($filepath)
    ];
}

/**
 * Genera HTML profesional para el informe
 */
function generateHTMLReport($content, $title, $studentName) {
    $currentDate = date('d/m/Y');
    $currentTime = date('H:i');
    
    return "<!DOCTYPE html>
<html lang='es'>
<head>
    <meta charset='UTF-8'>
    <title>$title - Informe ST Assistant</title>
    <style>
        @page {
            margin: 2cm;
            size: A4;
        }
        
        body {
            font-family: 'Arial', sans-serif;
            line-height: 1.6;
            color: #333;
            max-width: 210mm;
            margin: 0 auto;
            background: white;
        }
        
        .header {
            text-align: center;
            border-bottom: 3px solid #10b981;
            padding-bottom: 20px;
            margin-bottom: 30px;
        }
        
        .university-logo {
            font-size: 24px;
            color: #10b981;
            margin-bottom: 10px;
        }
        
        .university-name {
            font-size: 18px;
            font-weight: bold;
            color: #065f46;
            margin-bottom: 5px;
        }
        
        .program-name {
            font-size: 14px;
            color: #666;
            margin-bottom: 20px;
        }
        
        .report-title {
            font-size: 22px;
            font-weight: bold;
            color: #065f46;
            margin: 20px 0;
            text-align: center;
        }
        
        .metadata {
            display: flex;
            justify-content: space-between;
            margin-bottom: 30px;
            padding: 15px;
            background: #f0fdf4;
            border-radius: 8px;
            border-left: 4px solid #10b981;
        }
        
        .metadata-item {
            font-size: 12px;
        }
        
        .metadata-label {
            font-weight: bold;
            color: #065f46;
        }
        
        .content {
            margin-bottom: 30px;
            text-align: justify;
        }
        
        .content h1, .content h2, .content h3 {
            color: #065f46;
            margin-top: 25px;
            margin-bottom: 15px;
        }
        
        .content h1 {
            font-size: 20px;
            border-bottom: 2px solid #10b981;
            padding-bottom: 5px;
        }
        
        .content h2 {
            font-size: 18px;
            color: #059669;
        }
        
        .content h3 {
            font-size: 16px;
            color: #10b981;
        }
        
        .content table {
            width: 100%;
            border-collapse: collapse;
            margin: 20px 0;
            border: 1px solid #10b981;
        }
        
        .content table th {
            background: #10b981;
            color: white;
            padding: 12px 8px;
            text-align: left;
            font-weight: bold;
            font-size: 12px;
        }
        
        .content table td {
            padding: 10px 8px;
            border-bottom: 1px solid #e5e7eb;
            font-size: 12px;
        }
        
        .content table tr:nth-child(even) {
            background: #f8fafc;
        }
        
        .content ul, .content ol {
            margin-left: 20px;
            margin-bottom: 15px;
        }
        
        .content li {
            margin-bottom: 8px;
        }
        
        .highlight-box {
            background: #f0fdf4;
            border: 1px solid #10b981;
            border-radius: 8px;
            padding: 15px;
            margin: 20px 0;
        }
        
        .highlight-box h4 {
            color: #065f46;
            margin-top: 0;
            font-size: 14px;
        }
        
        .footer {
            text-align: center;
            font-size: 11px;
            color: #666;
            border-top: 1px solid #e5e7eb;
            padding-top: 20px;
            margin-top: 40px;
        }
        
        .signature-area {
            margin-top: 40px;
            display: flex;
            justify-content: space-between;
        }
        
        .signature-box {
            width: 45%;
            text-align: center;
            border-top: 1px solid #333;
            padding-top: 10px;
            font-size: 12px;
        }
        
        @media print {
            .no-print {
                display: none;
            }
            
            body {
                background: white;
            }
        }
        
        .download-btn {
            position: fixed;
            top: 20px;
            right: 20px;
            background: #10b981;
            color: white;
            padding: 10px 20px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            font-size: 14px;
            z-index: 1000;
        }
        
        .download-btn:hover {
            background: #059669;
        }
    </style>
</head>
<body>
    <button class='download-btn no-print' onclick='window.print()'>📄 Imprimir/Guardar PDF</button>
    
    <div class='header'>
        <div class='university-logo'>🎓</div>
        <div class='university-name'>UNIVERSIDAD SANTO TOMÁS</div>
        <div class='program-name'>ST Innovation Assistant - Proyecto de Marca Personal</div>
    </div>
    
    <div class='report-title'>$title</div>
    
    <div class='metadata'>
        <div class='metadata-item'>
            <span class='metadata-label'>Estudiante:</span><br>
            " . ($studentName ?: 'Usuario ST Assistant') . "
        </div>
        <div class='metadata-item'>
            <span class='metadata-label'>Fecha:</span><br>
            $currentDate
        </div>
        <div class='metadata-item'>
            <span class='metadata-label'>Hora:</span><br>
            $currentTime
        </div>
        <div class='metadata-item'>
            <span class='metadata-label'>Generado por:</span><br>
            ST Innovation Assistant
        </div>
    </div>
    
    <div class='content'>
        $content
    </div>
    
    <div class='signature-area'>
        <div class='signature-box'>
            <strong>Elaborado por:</strong><br>
            ST Innovation Assistant<br>
            Sistema de Orientación en Innovación
        </div>
        <div class='signature-box'>
            <strong>Revisado por:</strong><br>
            ________________________<br>
            Nombre del Estudiante
        </div>
    </div>
    
    <div class='footer'>
        <p><strong>Universidad Santo Tomás</strong> - ST Innovation Assistant</p>
        <p>Documento generado automáticamente el $currentDate a las $currentTime</p>
        <p>Este informe forma parte del proyecto 'Marca Personal: Tu Estrategia para el Éxito'</p>
    </div>
</body>
</html>";
}

// Procesar solicitud
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $input = json_decode(file_get_contents('php://input'), true);
    
    if (!isset($input['content']) || !isset($input['title'])) {
        http_response_code(400);
        echo json_encode(['error' => 'Contenido y título requeridos']);
        exit;
    }
    
    try {
        $result = generateDetailedReport(
            $input['content'],
            $input['title'],
            $input['studentName'] ?? ''
        );
        
        echo json_encode($result);
    } catch (Exception $e) {
        http_response_code(500);
        echo json_encode(['error' => 'Error generando informe: ' . $e->getMessage()]);
    }
} else {
    echo json_encode(['status' => 'Generador de informes activo']);
}
?>