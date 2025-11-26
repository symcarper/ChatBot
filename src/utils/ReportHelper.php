<?php
/**
 * Sistema de Generación de Reportes
 */

require_once __DIR__ . '/ReportTemplates.php';

function isReportRequest($message) {
    $lowerMessage = strtolower($message);
    $reportKeywords = array(
        'genera un informe', 'generar informe', 'crear informe', 'dame un informe',
        'quiero un reporte', 'generar reporte', 'crear reporte', 'necesito un análisis',
        'análisis detallado', 'informe completo', 'reporte completo'
    );
    
    foreach ($reportKeywords as $keyword) {
        if (strpos($lowerMessage, $keyword) !== false) {
            return true;
        }
    }
    
    return false;
}

function generateReportForUser($messages, $userState) {
    try {
        $userMessages = array_filter($messages, function($msg) {
            return $msg['role'] === 'user';
        });
        
        $userMessageCount = count($userMessages);
        $analysisLevel = $userMessageCount === 1 ? 'inicial' : 
                        ($userMessageCount <= 3 ? 'intermedio' : 'completo');
        
        $conversationSummary = extractConversationSummary($messages, $analysisLevel);
        $reportPrompt = createReportPrompt($conversationSummary, $userState, $analysisLevel);
        
        $reportContent = generateReportContentWithAI($reportPrompt);
        
        if (!$reportContent || strlen($reportContent) < 500) {
            $reportContent = getFallbackReportByLevel($analysisLevel);
        }
        
        $title = getReportTitle($userState, $analysisLevel);
        $studentName = $userState['profession'] ? ucfirst($userState['profession']) : 'Estudiante';
        
        $reportPath = generateReportFile($reportContent, $title, $studentName);
        
        return array(
            'success' => true,
            'message' => "✅ Informe generado exitosamente",
            'report_path' => $reportPath,
            'analysis_level' => $analysisLevel,
            'download_url' => str_replace(__DIR__ . '/../..', '', $reportPath)
        );
        
    } catch (Exception $e) {
        logError("Error generando reporte: " . $e->getMessage());
        return array(
            'success' => false,
            'error' => 'Error al generar el informe: ' . $e->getMessage()
        );
    }
}

function extractConversationSummary($messages, $analysisLevel) {
    $userMessages = array();
    $assistantMessages = array();
    
    foreach ($messages as $msg) {
        if ($msg['role'] === 'user') {
            $userMessages[] = $msg['content'];
        } elseif ($msg['role'] === 'assistant') {
            $assistantMessages[] = $msg['content'];
        }
    }
    
    $detectedInfo = extractUserContext($messages);
    
    return generateContextSummary($detectedInfo, $userMessages, $assistantMessages, $analysisLevel);
}

function generateContextSummary($detectedInfo, $userMessages, $assistantMessages, $analysisLevel) {
    $summary = "INFORMACIÓN DEL ESTUDIANTE:\n";
    $summary .= "- Profesión: " . ($detectedInfo['profession'] ?: 'No especificada') . "\n";
    $summary .= "- Sector: " . ($detectedInfo['sector'] ?: 'No especificado') . "\n";
    $summary .= "- Fase: " . ($detectedInfo['project_phase'] ?: 'inicio') . "\n";
    $summary .= "- Organización: " . ($detectedInfo['organization'] ?: 'No especificada') . "\n";
    
    $summary .= "\nMENSAJES DEL ESTUDIANTE:\n";
    foreach ($userMessages as $index => $msg) {
        $summary .= ($index + 1) . ". " . substr($msg, 0, 200) . "\n";
    }
    
    return $summary;
}

function createReportPrompt($conversationSummary, $userState, $analysisLevel) {
    $templates = getReportPromptTemplates();
    return $templates[$analysisLevel]($conversationSummary, $userState);
}

function generateReportContentWithAI($prompt) {
    try {
        $messages = array(
            array('role' => 'system', 'content' => 'Eres un generador de informes académicos detallados y personalizados.'),
            array('role' => 'user', 'content' => $prompt)
        );
        
        $response = callOpenAI($messages);
        return $response['choices'][0]['message']['content'] ?? null;
        
    } catch (Exception $e) {
        logError("Error generando contenido de reporte con IA: " . $e->getMessage());
        return null;
    }
}

function getReportTitle($userState, $analysisLevel) {
    $levelNames = array(
        'inicial' => 'Análisis Inicial',
        'intermedio' => 'Análisis Intermedio',
        'completo' => 'Análisis Completo'
    );
    
    $levelTitle = $levelNames[$analysisLevel] ?? 'Análisis';
    $profession = $userState['profession'] ? ' - ' . ucfirst($userState['profession']) : '';
    
    return "Proyecto Marca Personal: $levelTitle$profession";
}

function generateReportFile($content, $title, $studentName) {
    $reportDir = __DIR__ . '/../../reports';
    if (!is_dir($reportDir)) {
        mkdir($reportDir, 0755, true);
    }
    
    $timestamp = date('Y-m-d_H-i-s');
    $filename = "informe_$timestamp.html";
    $filepath = $reportDir . '/' . $filename;
    
    $html = generateReportHTML($content, $title, $studentName, date('d/m/Y'), date('H:i'));
    
    file_put_contents($filepath, $html);
    
    return $filepath;
}

function generateReportHTML($content, $title, $studentName, $currentDate, $currentTime) {
    $contentHtml = str_replace("\n", "<br>", $content);
    $contentHtml = preg_replace('/\*\*(.*?)\*\*/', '<strong>$1</strong>', $contentHtml);
    $contentHtml = preg_replace('/#{1,6}\s(.+)/', '<h3>$1</h3>', $contentHtml);
    
    return "<!DOCTYPE html>
<html lang='es'>
<head>
    <meta charset='UTF-8'>
    <title>$title</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 40px; line-height: 1.6; }
        h1 { color: #2c3e50; border-bottom: 3px solid #3498db; padding-bottom: 10px; }
        h3 { color: #34495e; margin-top: 25px; }
        .header { background: #ecf0f1; padding: 20px; border-radius: 5px; margin-bottom: 30px; }
        .content { background: white; padding: 20px; }
    </style>
</head>
<body>
    <div class='header'>
        <h1>$title</h1>
        <p><strong>Estudiante:</strong> $studentName</p>
        <p><strong>Fecha:</strong> $currentDate | <strong>Hora:</strong> $currentTime</p>
    </div>
    <div class='content'>
        $contentHtml
    </div>
</body>
</html>";
}
