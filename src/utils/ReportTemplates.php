<?php
/**
 * Templates de Reportes por Nivel de Análisis
 */

function getReportPromptTemplates() {
    return array(
        'inicial' => function($conversationSummary, $userState) {
            return "Genera un ANÁLISIS INICIAL personalizado para un estudiante del proyecto 'Marca Personal: Tu Estrategia para el Éxito'.

INFORMACIÓN DISPONIBLE DEL ESTUDIANTE:
$conversationSummary

ESTRUCTURA REQUERIDA (ANÁLISIS INICIAL):

# ANÁLISIS INICIAL - PROYECTO MARCA PERSONAL

## 1. SITUACIÓN ACTUAL DETECTADA
## 2. ANÁLISIS DE PUNTO DE PARTIDA
## 3. PLAN DE ACCIÓN INMEDIATO (Próximos 7 días)
## 4. INFORMACIÓN NECESARIA PARA ANÁLISIS COMPLETO
## 5. RECOMENDACIONES INICIALES PERSONALIZADAS
## 6. PRÓXIMOS PASOS ESPECÍFICOS";
        },
        
        'intermedio' => function($conversationSummary, $userState) {
            return "Genera un ANÁLISIS INTERMEDIO personalizado para un estudiante del proyecto 'Marca Personal: Tu Estrategia para el Éxito'.

INFORMACIÓN ESPECÍFICA DEL ESTUDIANTE:
$conversationSummary

ESTRUCTURA REQUERIDA (ANÁLISIS INTERMEDIO):

# ANÁLISIS INTERMEDIO - PROYECTO MARCA PERSONAL

## 1. PERFIL DEL ESTUDIANTE IDENTIFICADO
## 2. PROGRESO ACTUAL DETECTADO
## 3. ANÁLISIS ESPECÍFICO POR FASES
## 4. PLAN DE ACCIÓN DETALLADO (Próximas 2 semanas)
## 5. RECOMENDACIONES ESPECÍFICAS PARA TU PERFIL
## 6. ÁREAS QUE REQUIEREN MÁS INFORMACIÓN";
        },
        
        'completo' => function($conversationSummary, $userState) {
            return "Genera un ANÁLISIS COMPLETO y PERSONALIZADO para un estudiante del proyecto 'Marca Personal: Tu Estrategia para el Éxito'.

INFORMACIÓN COMPLETA DEL ESTUDIANTE:
$conversationSummary

ESTRUCTURA REQUERIDA (ANÁLISIS COMPLETO):

# ANÁLISIS COMPLETO - PROYECTO MARCA PERSONAL

## 1. PERFIL COMPLETO DEL ESTUDIANTE
## 2. ANÁLISIS ORGANIZACIONAL ESPECÍFICO
## 3. DESARROLLO DE MARCA PERSONAL PERSONALIZADO
## 4. ESTRATEGIA DE PORTAFOLIO DIGITAL
## 5. DESARROLLO DE PITCH PERSONALIZADO
## 6. PLAN DE IMPLEMENTACIÓN DETALLADO
## 7. ANÁLISIS DE EMPLEABILIDAD
## 8. CONCLUSIONES Y SIGUIENTES PASOS";
        }
    );
}

function getFallbackReportByLevel($analysisLevel) {
    $fallbacks = array(
        'inicial' => "# ANÁLISIS INICIAL - PROYECTO MARCA PERSONAL

## 1. SITUACIÓN ACTUAL DETECTADA
Bienvenido al proyecto \"Marca Personal: Tu Estrategia para el Éxito\". 

**Estado del proyecto**: Fase inicial  
**Duración total**: 7 semanas divididas en 4 fases  

## 2. PLAN DE ACCIÓN INMEDIATO

| Actividad | Descripción |
|-----------|-------------|
| 1. Definir perfil profesional | Clarificar tu carrera específica |
| 2. Investigar organizaciones | Listar 3-5 empresas de tu sector |
| 3. Identificar problemas | Detectar oportunidades de innovación |

## 3. PRÓXIMOS PASOS
En tu próxima interacción, compárteme:
- Tu profesión/carrera exacta
- Sector de interés
- Organización específica
- Fase actual del proyecto",

        'intermedio' => "# ANÁLISIS INTERMEDIO - PROYECTO MARCA PERSONAL

## 1. PERFIL DETECTADO
Has proporcionado información valiosa para desarrollar una estrategia más específica.

## 2. PROGRESO ACTUAL
- ✅ Interacción activa
- ✅ Interés en análisis detallado
- ⏳ Definición específica de variables

## 3. PLAN DE ACCIÓN (Próximas 2 semanas)

| Actividad | Semana | Prioridad |
|-----------|--------|-----------|
| Completar perfil profesional | 1 | Alta |
| Seleccionar organización | 1 | Alta |
| Definir problema innovación | 1-2 | Media |

## 4. RECOMENDACIONES
Define claramente tu área de especialización y concentra esfuerzos en tu sector específico.",

        'completo' => "# ANÁLISIS COMPLETO - PROYECTO MARCA PERSONAL

## 1. PERFIL COMPLETO DEL ESTUDIANTE
Has proporcionado información suficiente para desarrollar una estrategia integral.

## 2. DESARROLLO DE MARCA PERSONAL
- Diferenciadores específicos de tu perfil
- Competencias clave identificadas
- Posicionamiento estratégico

## 3. ESTRATEGIA DE PORTAFOLIO
- **Portada**: Diseño profesional
- **Sobre ti**: Narrativa convincente  
- **Proyectos**: Casos de éxito
- **Habilidades**: Competencias técnicas

## 4. PITCH PERSONALIZADO
1. Hook inicial (15s)
2. Problema (30s)
3. Solución (60s)
4. Beneficios (30s)
5. Call to action (15s)

## 5. PLAN DE IMPLEMENTACIÓN (7 SEMANAS)

| Fase | Actividades | Timeline |
|------|-------------|----------|
| Semana 1-2 | Análisis organizacional | 2 semanas |
| Semana 3-4 | Portafolio digital | 2 semanas |
| Semana 5-6 | Pitch presentación | 2 semanas |
| Semana 7 | Presentación final | 1 semana |

## 6. CONCLUSIONES
Has demostrado compromiso con el desarrollo de tu marca personal. 
Ejecuta el plan siguiendo el timeline establecido."
    );
    
    return $fallbacks[$analysisLevel] ?? $fallbacks['inicial'];
}
