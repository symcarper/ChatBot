<?php
/**
 * MÓDULO DE VISUALIZACIÓN INTELIGENTE
 * Para integrar con api.php existente
 * 
 * INSTRUCCIONES DE INTEGRACIÓN:
 * 1. Incluir este archivo en api.php: include_once 'visualizacion_inteligente.php';
 * 2. Reemplazar función shouldUseTableFormat() existente
 * 3. Actualizar función convertToTableFormat() existente
 * 4. Agregar las nuevas funciones de diagramas
 */

/**
 * DETECCIÓN ULTRA RESTRICTIVA DE NECESIDAD VISUAL - VERSION 4.0 
 * SOLO genera tablas cuando se piden EXPLÍCITAMENTE con palabras clave específicas
 */
function detectarNecesidadVisualAvanzada($mensaje_usuario, $contexto_proyecto = '') {
    $mensaje = strtolower(trim($mensaje_usuario));
    
    // TRIGGERS ULTRA ESPECÍFICOS - Solo estas frases exactas activarán tablas
    $triggersUltraEspecificos = array(
        'dame una tabla',
        'crea una tabla', 
        'haz una tabla',
        'muestra una tabla',
        'necesito una tabla',
        'quiero una tabla',
        'genera una tabla',
        'en formato tabla',
        'en forma de tabla',
        'como tabla',
        'tabla de',
        'tabla con',
        'cuadro de',
        'matriz de'
    );
    
    // Verificar SOLO triggers ultra específicos
    foreach ($triggersUltraEspecificos as $trigger) {
        if (strpos($mensaje, $trigger) !== false) {
            error_log("TABLA ACTIVADA POR TRIGGER: " . $trigger);
            return array(
                'tipo' => 'tabla',
                'subtipo' => 'TABLA_SOLICITADA',
                'prioridad' => 'maxima',
                'contexto_detectado' => 'trigger_explicito',
                'razon' => "Usuario pidió explícitamente: '$trigger'"
            );
        }
    }
    
    // ELIMINAMOS COMPLETAMENTE las combinaciones automáticas
    // Ya no detectamos automáticamente por palabras como "elementos", "fases", etc.
    
    // Por defecto: SIEMPRE texto normal - NO generar visualizaciones
    error_log("NO SE GENERO TABLA - Mensaje: " . substr($mensaje, 0, 50));
    return array(
        'tipo' => 'texto',
        'subtipo' => '',
        'prioridad' => 'baja',
        'contexto_detectado' => '',
        'razon' => 'No se detectó solicitud explícita de tabla'
    );
}

/**
 * GENERADOR DE TABLAS INTELIGENTE - VERSION 2.0
 * Con estilos específicos según contexto
 */
function generarTablaInteligente($tipo, $contenido = array(), $contexto = '') {
    // Configuración de estilos por contexto
    $estilos = array(
        'TABLA_ORGANIZACIONAL' => array(
            'bg' => '#e3f2fd',
            'border' => '#1976d2', 
            'color' => '#1976d2',
            'tema' => 'Azul corporativo'
        ),
        'TABLA_CRONOGRAMA' => array(
            'bg' => '#f3e5f5',
            'border' => '#7b1fa2',
            'color' => '#7b1fa2', 
            'tema' => 'Púrpura temporal'
        ),
        'TABLA_INVESTIGACION' => array(
            'bg' => '#e8f5e8',
            'border' => '#2e7d32',
            'color' => '#2e7d32',
            'tema' => 'Verde investigación'
        ),
        'TABLA_COMPARACION' => array(
            'bg' => '#fff3e0',
            'border' => '#f57c00',
            'color' => '#f57c00',
            'tema' => 'Naranja comparación'
        ),
        'TABLA_CHECKLIST' => array(
            'bg' => '#fce4ec',
            'border' => '#c2185b', 
            'color' => '#c2185b',
            'tema' => 'Rosa checklist'
        )
    );
    
    $estilo = isset($estilos[$tipo]) ? $estilos[$tipo] : $estilos['TABLA_ORGANIZACIONAL'];
    
    // Generar tabla según el tipo específico
    switch ($tipo) {
        case 'TABLA_ORGANIZACIONAL':
            return generarTablaOrganizacional($estilo);
            
        case 'TABLA_CRONOGRAMA':
            return generarTablaCronograma($estilo);
            
        case 'TABLA_INVESTIGACION':
            return generarTablaInvestigacion($estilo);
            
        case 'TABLA_COMPARACION':
            return generarTablaComparacion($estilo);
            
        case 'TABLA_CHECKLIST':
            return generarTablaChecklist($estilo);
            
        case 'TABLA_GENERICA':
            return generarTablaGenerica($estilo, $contexto);
            
        default:
            return generarTablaGenerica($estilos['TABLA_ORGANIZACIONAL'], $contexto);
    }
}

/**
 * TABLA TIPO 1: ANÁLISIS ORGANIZACIONAL
 */
function generarTablaOrganizacional($estilo) {
    return "
<table style='border-collapse: collapse; width: 100%; margin: 10px 0;'>
<tr style='background: {$estilo['bg']};'><th style='border: 1px solid {$estilo['border']}; padding: 8px; color: {$estilo['color']};'>Elemento</th><th style='border: 1px solid {$estilo['border']}; padding: 8px; color: {$estilo['color']};'>Descripción</th><th style='border: 1px solid {$estilo['border']}; padding: 8px; color: {$estilo['color']};'>Importancia</th></tr>
<tr><td style='border: 1px solid {$estilo['border']}; padding: 8px;'><strong>Nombre</strong></td><td style='border: 1px solid {$estilo['border']}; padding: 8px;'>Denominación oficial de la organización</td><td style='border: 1px solid {$estilo['border']}; padding: 8px;'>Alta</td></tr>
<tr><td style='border: 1px solid {$estilo['border']}; padding: 8px;'><strong>Contexto</strong></td><td style='border: 1px solid {$estilo['border']}; padding: 8px;'>Situación actual y entorno operativo</td><td style='border: 1px solid {$estilo['border']}; padding: 8px;'>Alta</td></tr>
<tr><td style='border: 1px solid {$estilo['border']}; padding: 8px;'><strong>Misión</strong></td><td style='border: 1px solid {$estilo['border']}; padding: 8px;'>Propósito principal y razón de ser</td><td style='border: 1px solid {$estilo['border']}; padding: 8px;'>Alta</td></tr>
<tr><td style='border: 1px solid {$estilo['border']}; padding: 8px;'><strong>Visión</strong></td><td style='border: 1px solid {$estilo['border']}; padding: 8px;'>Futuro deseado y aspiraciones</td><td style='border: 1px solid {$estilo['border']}; padding: 8px;'>Alta</td></tr>
<tr><td style='border: 1px solid {$estilo['border']}; padding: 8px;'><strong>Valores</strong></td><td style='border: 1px solid {$estilo['border']}; padding: 8px;'>Principios y creencias fundamentales</td><td style='border: 1px solid {$estilo['border']}; padding: 8px;'>Media</td></tr>
<tr><td style='border: 1px solid {$estilo['border']}; padding: 8px;'><strong>Objetivos Estratégicos</strong></td><td style='border: 1px solid {$estilo['border']}; padding: 8px;'>Metas principales a corto/mediano plazo</td><td style='border: 1px solid {$estilo['border']}; padding: 8px;'>Alta</td></tr>
<tr><td style='border: 1px solid {$estilo['border']}; padding: 8px;'><strong>Rubro</strong></td><td style='border: 1px solid {$estilo['border']}; padding: 8px;'>Sector o industria en que opera</td><td style='border: 1px solid {$estilo['border']}; padding: 8px;'>Media</td></tr>
<tr><td style='border: 1px solid {$estilo['border']}; padding: 8px;'><strong>Trabajadores</strong></td><td style='border: 1px solid {$estilo['border']}; padding: 8px;'>Cantidad aproximada de empleados</td><td style='border: 1px solid {$estilo['border']}; padding: 8px;'>Media</td></tr>
</table>";
}

/**
 * TABLA TIPO 2: CRONOGRAMA/FASES
 */
function generarTablaCronograma($estilo) {
    return "
<table style='border-collapse: collapse; width: 100%; margin: 10px 0;'>
<tr style='background: {$estilo['bg']};'><th style='border: 1px solid {$estilo['border']}; padding: 8px; color: {$estilo['color']};'>Fase</th><th style='border: 1px solid {$estilo['border']}; padding: 8px; color: {$estilo['color']};'>Semanas</th><th style='border: 1px solid {$estilo['border']}; padding: 8px; color: {$estilo['color']};'>Actividades Clave</th><th style='border: 1px solid {$estilo['border']}; padding: 8px; color: {$estilo['color']};'>Entregables</th></tr>
<tr><td style='border: 1px solid {$estilo['border']}; padding: 8px;'><strong>Fase 1</strong></td><td style='border: 1px solid {$estilo['border']}; padding: 8px;'>1-2</td><td style='border: 1px solid {$estilo['border']}; padding: 8px;'>Análisis organizacional e identificación de problemas</td><td style='border: 1px solid {$estilo['border']}; padding: 8px;'>Perfil completo de empresa elegida</td></tr>
<tr><td style='border: 1px solid {$estilo['border']}; padding: 8px;'><strong>Fase 2</strong></td><td style='border: 1px solid {$estilo['border']}; padding: 8px;'>3-4</td><td style='border: 1px solid {$estilo['border']}; padding: 8px;'>Investigación de mercado y competencia</td><td style='border: 1px solid {$estilo['border']}; padding: 8px;'>Informe de investigación completo</td></tr>
<tr><td style='border: 1px solid {$estilo['border']}; padding: 8px;'><strong>Fase 3</strong></td><td style='border: 1px solid {$estilo['border']}; padding: 8px;'>5-6</td><td style='border: 1px solid {$estilo['border']}; padding: 8px;'>Creación de portafolio y pitch de innovación</td><td style='border: 1px solid {$estilo['border']}; padding: 8px;'>Portafolio digital + Pitch estructurado</td></tr>
<tr><td style='border: 1px solid {$estilo['border']}; padding: 8px;'><strong>Fase 4</strong></td><td style='border: 1px solid {$estilo['border']}; padding: 8px;'>7</td><td style='border: 1px solid {$estilo['border']}; padding: 8px;'>Presentación final y reflexión grupal</td><td style='border: 1px solid {$estilo['border']}; padding: 8px;'>Presentación completa + Reflexión</td></tr>
</table>";
}

/**
 * TABLA TIPO 3: INVESTIGACIÓN DE MERCADO
 */
function generarTablaInvestigacion($estilo) {
    return "
<table style='border-collapse: collapse; width: 100%; margin: 10px 0;'>
<tr style='background: {$estilo['bg']};'><th style='border: 1px solid {$estilo['border']}; padding: 8px; color: {$estilo['color']};'>Área de Investigación</th><th style='border: 1px solid {$estilo['border']}; padding: 8px; color: {$estilo['color']};'>Preguntas Clave</th><th style='border: 1px solid {$estilo['border']}; padding: 8px; color: {$estilo['color']};'>Métodos</th><th style='border: 1px solid {$estilo['border']}; padding: 8px; color: {$estilo['color']};'>Fuentes</th></tr>
<tr><td style='border: 1px solid {$estilo['border']}; padding: 8px;'><strong>Público Objetivo</strong></td><td style='border: 1px solid {$estilo['border']}; padding: 8px;'>¿Quiénes necesitan los productos/servicios?</td><td style='border: 1px solid {$estilo['border']}; padding: 8px;'>Encuestas, entrevistas</td><td style='border: 1px solid {$estilo['border']}; padding: 8px;'>LinkedIn, redes sociales</td></tr>
<tr><td style='border: 1px solid {$estilo['border']}; padding: 8px;'><strong>Competencia</strong></td><td style='border: 1px solid {$estilo['border']}; padding: 8px;'>¿Qué ofrecen los competidores directos?</td><td style='border: 1px solid {$estilo['border']}; padding: 8px;'>Análisis web, benchmarking</td><td style='border: 1px solid {$estilo['border']}; padding: 8px;'>Sitios web, plataformas digitales</td></tr>
<tr><td style='border: 1px solid {$estilo['border']}; padding: 8px;'><strong>Tendencias</strong></td><td style='border: 1px solid {$estilo['border']}; padding: 8px;'>¿Hacia dónde evoluciona el mercado?</td><td style='border: 1px solid {$estilo['border']}; padding: 8px;'>Investigación documental</td><td style='border: 1px solid {$estilo['border']}; padding: 8px;'>Google Trends, informes sector</td></tr>
<tr><td style='border: 1px solid {$estilo['border']}; padding: 8px;'><strong>Precios</strong></td><td style='border: 1px solid {$estilo['border']}; padding: 8px;'>¿Cuáles son los rangos de precios?</td><td style='border: 1px solid {$estilo['border']}; padding: 8px;'>Investigación directa</td><td style='border: 1px solid {$estilo['border']}; padding: 8px;'>Cotizaciones, páginas web</td></tr>
<tr><td style='border: 1px solid {$estilo['border']}; padding: 8px;'><strong>Oportunidades</strong></td><td style='border: 1px solid {$estilo['border']}; padding: 8px;'>¿Qué necesidades no están cubiertas?</td><td style='border: 1px solid {$estilo['border']}; padding: 8px;'>Análisis de brechas</td><td style='border: 1px solid {$estilo['border']}; padding: 8px;'>Entrevistas, observación</td></tr>
</table>";
}

/**
 * TABLA TIPO 4: COMPARACIÓN
 */
function generarTablaComparacion($estilo) {
    return "
<table style='border-collapse: collapse; width: 100%; margin: 10px 0;'>
<tr style='background: {$estilo['bg']};'><th style='border: 1px solid {$estilo['border']}; padding: 8px; color: {$estilo['color']};'>Criterio</th><th style='border: 1px solid {$estilo['border']}; padding: 8px; color: {$estilo['color']};'>Canva</th><th style='border: 1px solid {$estilo['border']}; padding: 8px; color: {$estilo['color']};'>PowerPoint</th><th style='border: 1px solid {$estilo['border']}; padding: 8px; color: {$estilo['color']};'>Recomendación</th></tr>
<tr><td style='border: 1px solid {$estilo['border']}; padding: 8px;'><strong>Facilidad de uso</strong></td><td style='border: 1px solid {$estilo['border']}; padding: 8px;'>Muy fácil (9/10)</td><td style='border: 1px solid {$estilo['border']}; padding: 8px;'>Moderada (7/10)</td><td style='border: 1px solid {$estilo['border']}; padding: 8px;'>Canva</td></tr>
<tr><td style='border: 1px solid {$estilo['border']}; padding: 8px;'><strong>Templates profesionales</strong></td><td style='border: 1px solid {$estilo['border']}; padding: 8px;'>Excelente variedad</td><td style='border: 1px solid {$estilo['border']}; padding: 8px;'>Básicos incluidos</td><td style='border: 1px solid {$estilo['border']}; padding: 8px;'>Canva</td></tr>
<tr><td style='border: 1px solid {$estilo['border']}; padding: 8px;'><strong>Colaboración</strong></td><td style='border: 1px solid {$estilo['border']}; padding: 8px;'>Colaboración online</td><td style='border: 1px solid {$estilo['border']}; padding: 8px;'>SharePoint/Teams</td><td style='border: 1px solid {$estilo['border']}; padding: 8px;'>Empate</td></tr>
<tr><td style='border: 1px solid {$estilo['border']}; padding: 8px;'><strong>Costo</strong></td><td style='border: 1px solid {$estilo['border']}; padding: 8px;'>Gratuito (con límites)</td><td style='border: 1px solid {$estilo['border']}; padding: 8px;'>Licencia Office</td><td style='border: 1px solid {$estilo['border']}; padding: 8px;'>Canva</td></tr>
<tr><td style='border: 1px solid {$estilo['border']}; padding: 8px;'><strong>Para portafolios</strong></td><td style='border: 1px solid {$estilo['border']}; padding: 8px;'>Ideal para portafolios</td><td style='border: 1px solid {$estilo['border']}; padding: 8px;'>Mejor para presentaciones</td><td style='border: 1px solid {$estilo['border']}; padding: 8px;'>Canva</td></tr>
</table>";
}

/**
 * TABLA TIPO 5: CHECKLIST
 */
function generarTablaChecklist($estilo) {
    return "
<table style='border-collapse: collapse; width: 100%; margin: 10px 0;'>
<tr style='background: {$estilo['bg']};'><th style='border: 1px solid {$estilo['border']}; padding: 8px; color: {$estilo['color']};'>✓</th><th style='border: 1px solid {$estilo['border']}; padding: 8px; color: {$estilo['color']};'>Elemento Requerido</th><th style='border: 1px solid {$estilo['border']}; padding: 8px; color: {$estilo['color']};'>Descripción</th><th style='border: 1px solid {$estilo['border']}; padding: 8px; color: {$estilo['color']};'>Estado</th></tr>
<tr><td style='border: 1px solid {$estilo['border']}; padding: 8px; text-align: center;'>☐</td><td style='border: 1px solid {$estilo['border']}; padding: 8px;'><strong>Análisis organizacional</strong></td><td style='border: 1px solid {$estilo['border']}; padding: 8px;'>Misión, visión, valores, contexto completo</td><td style='border: 1px solid {$estilo['border']}; padding: 8px;'>Pendiente</td></tr>
<tr><td style='border: 1px solid {$estilo['border']}; padding: 8px; text-align: center;'>☐</td><td style='border: 1px solid {$estilo['border']}; padding: 8px;'><strong>Problema de innovación</strong></td><td style='border: 1px solid {$estilo['border']}; padding: 8px;'>Identificación específica de oportunidad</td><td style='border: 1px solid {$estilo['border']}; padding: 8px;'>Pendiente</td></tr>
<tr><td style='border: 1px solid {$estilo['border']}; padding: 8px; text-align: center;'>☐</td><td style='border: 1px solid {$estilo['border']}; padding: 8px;'><strong>Investigación de mercado</strong></td><td style='border: 1px solid {$estilo['border']}; padding: 8px;'>Análisis competencia y tendencias</td><td style='border: 1px solid {$estilo['border']}; padding: 8px;'>Pendiente</td></tr>
<tr><td style='border: 1px solid {$estilo['border']}; padding: 8px; text-align: center;'>☐</td><td style='border: 1px solid {$estilo['border']}; padding: 8px;'><strong>Portafolio digital</strong></td><td style='border: 1px solid {$estilo['border']}; padding: 8px;'>Creación en Canva con todas las etapas</td><td style='border: 1px solid {$estilo['border']}; padding: 8px;'>Pendiente</td></tr>
<tr><td style='border: 1px solid {$estilo['border']}; padding: 8px; text-align: center;'>☐</td><td style='border: 1px solid {$estilo['border']}; padding: 8px;'><strong>Pitch de innovación</strong></td><td style='border: 1px solid {$estilo['border']}; padding: 8px;'>Presentación 2-3 minutos con propuesta</td><td style='border: 1px solid {$estilo['border']}; padding: 8px;'>Pendiente</td></tr>
</table>";
}

/**
 * TABLA GENÉRICA ADAPTABLE
 */
function generarTablaGenerica($estilo, $contexto) {
    // Analizar contexto para determinar estructura más apropiada
    if (strpos($contexto, 'organización') !== false || strpos($contexto, 'empresa') !== false) {
        return generarTablaOrganizacional($estilo);
    } elseif (strpos($contexto, 'investigación') !== false || strpos($contexto, 'mercado') !== false) {
        return generarTablaInvestigacion($estilo);
    } elseif (strpos($contexto, 'fases') !== false || strpos($contexto, 'cronograma') !== false) {
        return generarTablaCronograma($estilo);
    } else {
        // Tabla genérica del proyecto marca personal
        return "
<table style='border-collapse: collapse; width: 100%; margin: 10px 0;'>
<tr style='background: {$estilo['bg']};'><th style='border: 1px solid {$estilo['border']}; padding: 8px; color: {$estilo['color']};'>Componente</th><th style='border: 1px solid {$estilo['border']}; padding: 8px; color: {$estilo['color']};'>Descripción</th><th style='border: 1px solid {$estilo['border']}; padding: 8px; color: {$estilo['color']};'>Herramienta</th></tr>
<tr><td style='border: 1px solid {$estilo['border']}; padding: 8px;'><strong>Análisis organizacional</strong></td><td style='border: 1px solid {$estilo['border']}; padding: 8px;'>Investigación completa de empresa elegida</td><td style='border: 1px solid {$estilo['border']}; padding: 8px;'>Investigación web</td></tr>
<tr><td style='border: 1px solid {$estilo['border']}; padding: 8px;'><strong>Investigación mercado</strong></td><td style='border: 1px solid {$estilo['border']}; padding: 8px;'>Análisis competencia y tendencias</td><td style='border: 1px solid {$estilo['border']}; padding: 8px;'>Entrevistas, surveys</td></tr>
<tr><td style='border: 1px solid {$estilo['border']}; padding: 8px;'><strong>Portafolio digital</strong></td><td style='border: 1px solid {$estilo['border']}; padding: 8px;'>Presentación profesional de marca personal</td><td style='border: 1px solid {$estilo['border']}; padding: 8px;'>Canva</td></tr>
<tr><td style='border: 1px solid {$estilo['border']}; padding: 8px;'><strong>Pitch innovación</strong></td><td style='border: 1px solid {$estilo['border']}; padding: 8px;'>Propuesta de solución 2-3 minutos</td><td style='border: 1px solid {$estilo['border']}; padding: 8px;'>Presentación oral</td></tr>
</table>";
    }
}

/**
 * GENERADOR DE DIAGRAMAS TEXTUALES
 */
function generarDiagramaInteligente($tipo, $contexto = '') {
    switch ($tipo) {
        case 'DIAGRAMA_PROCESO':
            return generarDiagramaProceso($contexto);
        case 'DIAGRAMA_JERARQUIA':
            return generarDiagramaJerarquia($contexto);
        case 'DIAGRAMA_TIMELINE':
            return generarDiagramaTimeline($contexto);
        case 'DIAGRAMA_MAPA':
            return generarDiagramaMapa($contexto);
        default:
            return generarDiagramaProceso($contexto);
    }
}

/**
 * DIAGRAMA TIPO 1: PROCESO
 */
function generarDiagramaProceso($contexto) {
    return "
📋 PROCESO DE DESARROLLO DE MARCA PERSONAL

[INICIO] → [ANÁLISIS] → [INVESTIGACIÓN] → [CREACIÓN] → [PRESENTACIÓN]
    ↓          ↓             ↓              ↓            ↓
[Selección] [Elementos] [Mercado/    ] [Portafolio] [Pitch final]
[empresa  ] [organizac.] [Competencia] [+ Pitch   ] [+ Reflexión]

DETALLE POR FASE:
• ANÁLISIS: Investigar organización completa (misión, visión, valores, problemas)
• INVESTIGACIÓN: Mercado laboral, competencia, tendencias del sector
• CREACIÓN: Portafolio digital en Canva + Pitch de 2-3 minutos
• PRESENTACIÓN: Exposición final con defensa de propuesta de innovación";
}

/**
 * DIAGRAMA TIPO 2: JERARQUÍA
 */
function generarDiagramaJerarquia($contexto) {
    return "
🏢 ESTRUCTURA DEL PROYECTO MARCA PERSONAL

                    [PROYECTO MARCA PERSONAL]
                            |
            +---------------+---------------+
            |               |               |
    [INVESTIGACIÓN]   [DESARROLLO]    [PRESENTACIÓN]
            |               |               |
    +-------+-------+  +----+----+    +----+----+
    |       |       |  |    |    |    |    |    |
[Empresa] [Mercado] [Competencia] [Portafolio] [Pitch] [Reflexión]
    |       |       |    |    |      |       |      |
[Elementos] [Tendencias] [Benchmarking] [Canva] [2-3min] [Grupal]";
}

/**
 * DIAGRAMA TIPO 3: TIMELINE  
 */
function generarDiagramaTimeline($contexto) {
    return "
⏰ LÍNEA DE TIEMPO: PROYECTO MARCA PERSONAL (7 SEMANAS)

SEMANA 1-2      SEMANA 3-4       SEMANA 5-6        SEMANA 7
    |               |                |               |
    ▼               ▼                ▼               ▼
[ANÁLISIS     ] → [INVESTIGACIÓN ] → [CREACIÓN    ] → [PRESENTACIÓN]
[ORGANIZACIONAL]  [DE MERCADO   ]   [PORTAFOLIO  ]   [FINAL       ]
    |               |                |               |
• Selección     • Competencia     • Diseño Canva  • Pitch 2-3 min
  empresa       • Tendencias      • Pitch prep.   • Reflexión
• Elementos     • Entrevistas     • Integración   • Evaluación
  requeridos    • Benchmarking    • Revisiones    • Feedback";
}

/**
 * DIAGRAMA TIPO 4: MAPA MENTAL
 */
function generarDiagramaMapa($contexto) {
    return "
🧠 MAPA MENTAL: MARCA PERSONAL EXITOSA

                    [MARCA PERSONAL]
                         |
        +----------------+----------------+
        |                |                |
   [ANÁLISIS]       [DIFERENCIACIÓN]   [COMUNICACIÓN]
        |                |                |
   +----+----+      +----+----+      +----+----+
   |    |    |      |    |    |      |    |    |
[Empresa] [Mercado] [Habilidades] [Valores] [Portafolio] [Pitch] [Redes]
   |    |    |      |    |    |      |    |    |
[Contexto] [Competencia] [Únicos] [Personales] [Digital] [Innovación] [LinkedIn]";
}

/**
 * FUNCIÓN PRINCIPAL DE INTEGRACIÓN
 * Reemplaza las funciones existentes en api.php
 */
function shouldUseTableFormatV2($message, $userState = array()) {
    $currentPhase = isset($userState['currentPhase']) ? $userState['currentPhase'] : '';
    $analisis = detectarNecesidadVisualAvanzada($message, $currentPhase);
    
    // Log para debugging
    error_log("Análisis visual: " . json_encode($analisis));
    
    return ($analisis['tipo'] === 'tabla' || $analisis['tipo'] === 'diagrama');
}

function convertToTableFormatV2($content, $userMessage, $userState = array()) {
    $currentPhase = isset($userState['currentPhase']) ? $userState['currentPhase'] : '';
    $analisis = detectarNecesidadVisualAvanzada($userMessage, $currentPhase);
    
    if ($analisis['tipo'] === 'tabla') {
        $tabla = generarTablaInteligente($analisis['subtipo'], array(), $analisis['contexto_detectado']);
        return $content . "\n\n" . $tabla;
    } 
    elseif ($analisis['tipo'] === 'diagrama') {
        $diagrama = generarDiagramaInteligente($analisis['subtipo'], $analisis['contexto_detectado']);
        return $content . "\n\n" . $diagrama;
    }
    
    return $content;
}

/**
 * RESPUESTAS INMEDIATAS OPTIMIZADAS
 * Para integrar con $commonResponses en api.php
 */
function getOptimizedCommonResponses() {
    return array(
        // Tabla específica para investigación
        'tabla investigación' => 'Aquí tienes la estructura completa para tu investigación de mercado:

' . generarTablaInvestigacion(array('bg' => '#e8f5e8', 'border' => '#2e7d32', 'color' => '#2e7d32')) . '

¿Te ayudo a desarrollar alguna de estas áreas específicamente?',

        // Cronograma del proyecto
        'fases' => 'Las 4 fases del proyecto "Marca Personal" están estructuradas así:

' . generarTablaCronograma(array('bg' => '#f3e5f5', 'border' => '#7b1fa2', 'color' => '#7b1fa2')) . '

' . generarDiagramaTimeline('proyecto_completo') . '

¿En cuál de estas fases te encuentras actualmente?',

        // Elementos organizacionales
        'organización' => 'Para tu análisis organizacional necesitas documentar estos elementos clave:

' . generarTablaOrganizacional(array('bg' => '#e3f2fd', 'border' => '#1976d2', 'color' => '#1976d2')) . '

¿Ya tienes seleccionada la organización o necesitas ayuda para elegir una?'
    );
}

/**
 * TEST DE INTEGRACIÓN
 * Para verificar que todo funciona correctamente
 */
function testVisualizacionInteligente() {
    $tests = array(
        'dame una tabla' => 'TABLA_GENERICA',
        'fases del proyecto' => 'TABLA_CRONOGRAMA', 
        'investigación de mercado' => 'TABLA_INVESTIGACION',
        'comparar canva' => 'TABLA_COMPARACION',
        'proceso de análisis' => 'DIAGRAMA_PROCESO',
        'elementos organizacionales' => 'TABLA_ORGANIZACIONAL'
    );
    
    echo "TEST DE VISUALIZACIÓN INTELIGENTE:\n\n";
    
    foreach ($tests as $mensaje => $esperado) {
        $resultado = detectarNecesidadVisualAvanzada($mensaje);
        $success = (strpos($resultado['subtipo'], str_replace('TABLA_', '', str_replace('DIAGRAMA_', '', $esperado))) !== false);
        
        echo "✓ Mensaje: '$mensaje'\n";
        echo "  Esperado: $esperado\n";
        echo "  Obtenido: {$resultado['tipo']} - {$resultado['subtipo']}\n";
        echo "  Resultado: " . ($success ? "✅ PASS" : "❌ FAIL") . "\n\n";
    }
}

// Ejecutar test si se llama directamente
if (basename(__FILE__) === basename($_SERVER['SCRIPT_NAME'])) {
    testVisualizacionInteligente();
}
?>