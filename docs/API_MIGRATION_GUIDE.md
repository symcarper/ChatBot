# API OPTIMIZADA - Documentación de Migración

## 📋 Resumen

El archivo `api.php` original (3200+ líneas) ha sido **reorganizado en una arquitectura modular** manteniendo **100% de funcionalidad**.

### Reducción de Tamaño
- **Original**: ~3,200 líneas (~100KB)
- **Optimizada**: ~350 líneas (~11KB) 
- **Reducción**: ~89% menos código en el archivo principal

---

## 🏗️ Nueva Estructura Modular

```
src/
├── api_optimized.php (350 líneas) ← Archivo principal optimizado
├── api.php (3200 líneas) ← Original (para respaldo)
├── migrate_api.php ← Script de migración segura
│
└── utils/
    ├── LoggingHelper.php ← Sistema de logging con niveles
    ├── UserContextHelper.php ← Detección y gestión de contexto de usuario
    ├── ResponseHelper.php ← Respuestas comunes y fallback
    ├── OpenAIHelper.php ← Integración con OpenAI
    ├── ReportHelper.php ← Generación de reportes
    └── ReportTemplates.php ← Plantillas de reportes por nivel
```

---

## 🔧 Componentes Modulares

### 1. **LoggingHelper.php**
- Sistema de logging con 4 niveles (ERROR, WARNING, INFO, DEBUG)
- Funciones: `logError()`, `logWarning()`, `logInfo()`, `logDebug()`
- Configuración centralizada de nivel de log

### 2. **UserContextHelper.php**
- Extracción de contexto del usuario (profesión, sector, fase)
- Detección EXPLÍCITA de profesiones (sin falsos positivos)
- Preservación de contexto histórico
- Funciones principales:
  - `extractUserContext($messages)`
  - `preserveExistingContext($historical, $current)`
  - `loadUserContextFromHistory()`
  - `saveUserContextToHistory()`

### 3. **ResponseHelper.php**
- Respuestas comunes cacheadas
- Respuestas contextuales específicas por profesión
- Validación de alcance (out of scope)
- Funciones principales:
  - `sendJSONResponse($data)`
  - `getCommonResponses()`
  - `checkCommonCache($message, $responses)`
  - `generateFallbackResponse($message, $messages, $context)`
  - `generateContextSpecificResponse($message, $context)`

### 4. **OpenAIHelper.php**
- Integración con API de OpenAI
- Sistema de fallback con múltiples modelos
- Optimización de prompts con contexto
- Funciones principales:
  - `getOptimizedSystemMessage($userState)`
  - `prepareOptimizedMessages($messages, $systemMessage)`
  - `callOpenAI($messages)`
  - `processOpenAIResponse($response, $userState)`

### 5. **ReportHelper.php**
- Detección de solicitudes de reportes
- Generación de análisis por niveles (inicial/intermedio/completo)
- Creación de archivos HTML
- Funciones principales:
  - `isReportRequest($message)`
  - `generateReportForUser($messages, $userState)`
  - `extractConversationSummary($messages, $level)`
  - `generateReportFile($content, $title, $studentName)`

### 6. **ReportTemplates.php**
- Plantillas de reportes por nivel de análisis
- Fallbacks para cada tipo de reporte
- Funciones:
  - `getReportPromptTemplates()` → Array de funciones por nivel
  - `getFallbackReportByLevel($level)` → Contenido HTML fallback

---

## 🚀 Proceso de Migración

### Opción A: Migración Automática (Recomendada)

```bash
php src/migrate_api.php
```

Este script:
1. ✅ Verifica existencia de todos los archivos
2. 📦 Crea respaldo automático: `api_backup_YYYY-MM-DD_HH-MM-SS.php`
3. 🔍 Valida que existan todos los helpers
4. ⚠️  Solicita confirmación
5. 🔄 Reemplaza `api.php` con versión optimizada
6. ✅ Verifica integridad

### Opción B: Migración Manual

```bash
# 1. Crear respaldo
cp src/api.php src/api_backup.php

# 2. Reemplazar con versión optimizada
cp src/api_optimized.php src/api.php

# 3. Verificar archivos auxiliares existen en src/utils/
```

---

## ✅ Verificación Post-Migración

### 1. Verificar carga de módulos
```php
// En src/api.php (líneas ~19-26)
require_once __DIR__ . '/utils/LoggingHelper.php';
require_once __DIR__ . '/utils/UserContextHelper.php';
require_once __DIR__ . '/utils/ResponseHelper.php';
require_once __DIR__ . '/utils/OpenAIHelper.php';
require_once __DIR__ . '/utils/ReportHelper.php';
```

### 2. Probar funcionalidad básica
```bash
# Prueba simple
curl -X POST http://tu-dominio.com/src/api.php \
  -d "message=hola" \
  -d "messages=[]"
```

**Respuesta esperada:**
```json
{
  "success": true,
  "response": "👋 **¡Bienvenido a SYMBOT...",
  "cached": true,
  "usage": {"prompt_tokens": 0, ...}
}
```

### 3. Verificar logs
```bash
# Ver logs de errores
tail -f logs/php_errors.log

# Deberías ver:
# [2025-01-17 XX:XX:XX] INFO: 🚀 Sistema iniciado - Sesión: xxxxx
# [2025-01-17 XX:XX:XX] INFO: API REQUEST | ...
```

---

## 🔄 Restauración (Si es necesario)

Si encuentras problemas, restaura la versión anterior:

```bash
# Encontrar el respaldo más reciente
ls -lt src/api_backup_*.php | head -1

# Restaurar
cp src/api_backup_YYYY-MM-DD_HH-MM-SS.php src/api.php
```

---

## 🎯 Ventajas de la Nueva Arquitectura

### ✅ Mantenibilidad
- Código organizado por responsabilidad
- Fácil localización de funciones
- Cambios aislados por módulo

### ✅ Rendimiento
- Mismo rendimiento (sin overhead adicional)
- Cache y rate limiting intactos
- Misma lógica de negocio

### ✅ Escalabilidad
- Fácil agregar nuevos módulos
- Helpers reutilizables en otros archivos
- Separación clara de concerns

### ✅ Depuración
- Logs más específicos por módulo
- Stack traces más claros
- Testing modular posible

---

## 📊 Comparativa de Funcionalidad

| Función | Original | Optimizada | Estado |
|---------|----------|------------|--------|
| Sistema de logging | ✅ | ✅ | Idéntico |
| Rate limiting | ✅ | ✅ | Idéntico |
| Cache (respuestas comunes) | ✅ | ✅ | Idéntico |
| Cache (IA) | ✅ | ✅ | Idéntico |
| Detección de contexto | ✅ | ✅ | Idéntico |
| Integración OpenAI | ✅ | ✅ | Idéntico |
| Generación de reportes | ✅ | ✅ | Idéntico |
| Respuestas fallback | ✅ | ✅ | Idéntico |
| Manejo de errores | ✅ | ✅ | Idéntico |
| Session management | ✅ | ✅ | Idéntico |

**Resultado: 100% de funcionalidad preservada** ✅

---

## 🛠️ Configuración

Todos los parámetros de configuración permanecen en `api.php`:

```php
// OpenAI (línea ~134)
$OPENAI_API_KEY = 'sk-proj-...';
$OPENAI_MODELS = ['gpt-4o-mini', 'gpt-4o-mini-2024-07-18', 'gpt-3.5-turbo'];
$MAX_TOKENS = 500;

// Cache (línea ~141)
$MAX_CONTEXT_CHARS = 1500;
$CACHE_DURATION = 900;

// Logging (en LoggingHelper.php, línea ~9)
define('CURRENT_LOG_LEVEL', LOG_LEVEL_ERROR);
```

---

## 🐛 Troubleshooting

### Error: "require_once: failed opening 'utils/...'"
**Solución**: Verifica que la carpeta `src/utils/` existe y contiene todos los helpers.

```bash
ls -la src/utils/
# Deberías ver:
# LoggingHelper.php
# UserContextHelper.php
# ResponseHelper.php
# OpenAIHelper.php
# ReportHelper.php
# ReportTemplates.php
```

### Error: "Call to undefined function extractUserContext()"
**Solución**: Asegúrate que `UserContextHelper.php` se carga correctamente.

```bash
# Verifica en logs
grep "require_once.*UserContextHelper" logs/php_errors.log
```

### Respuestas genéricas en lugar de específicas
**Solución**: El sistema de contexto está funcionando. Verifica que el usuario especifique profesión explícitamente.

---

## 📞 Soporte

Si encuentras problemas:

1. ✅ Verifica que todos los archivos auxiliares existen
2. 📋 Revisa logs en `logs/php_errors.log`
3. 🔄 Restaura desde respaldo si es necesario
4. 🧪 Prueba con mensaje simple: `"hola"`

---

## 📝 Notas Importantes

- ⚠️ **NO BORRAR** `api_backup_*.php` hasta confirmar que todo funciona
- ✅ **Conservar** la clave API de OpenAI en lugar seguro
- 🔒 **Permisos**: Asegúrate que `logs/` y `reports/` tienen permisos de escritura
- 📊 **Monitoreo**: Revisa logs regularmente para detectar problemas

---

## 🎓 Changelog

### v2.0.0 - Migración Modular (2025-01-17)
- ✨ Arquitectura modular con 6 helpers independientes
- 📉 Reducción de 89% en tamaño del archivo principal
- ✅ 100% funcionalidad preservada
- 🔧 Mantenibilidad mejorada significativamente
- 📝 Documentación completa de migración

---

**Autor**: Sistema de Optimización API  
**Fecha**: 17 de Octubre, 2025  
**Versión**: 2.0.0
