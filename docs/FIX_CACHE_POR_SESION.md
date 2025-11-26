# Fix: Cache Compartido Entre PCs

## Problema Identificado
El sistema de cache estaba compartiendo las respuestas entre diferentes PCs/usuarios porque la clave del cache (`cacheKey`) se generaba únicamente con:
- El mensaje del usuario
- La fase del proyecto

Esto significaba que si dos usuarios diferentes hacían la misma pregunta en la misma fase, obtenían la misma respuesta del cache, compartiendo efectivamente sus conversaciones.

## Solución Implementada

### 1. Modificación en `api.php` (Línea ~640)
**ANTES:**
```php
$cacheKey = CacheManager::generateMessageKey($lastMessage, ['phase' => $userState['currentPhase'] ?? 'inicio']);
```

**DESPUÉS:**
```php
$cacheKey = CacheManager::generateMessageKey($lastMessage, [
    'phase' => $userState['currentPhase'] ?? 'inicio',
    'session_id' => $sessionId  // ← NUEVO: Incluir sessionId único por cliente
]);
```

### 2. Mejora en `script.js` (Función loadUserState)
Se agregó validación para asegurar que siempre exista un `sessionId` único:

```javascript
function loadUserState() {
    const savedState = localStorage.getItem('chatbotST_userState');
    const savedConversation = localStorage.getItem('chatbotST_conversation');
    
    if (savedState) {
        userState = { ...userState, ...JSON.parse(savedState) };
    }
    
    // Asegurar que siempre haya un sessionId único
    if (!userState.sessionId) {
        userState.sessionId = generateSessionId();
        saveUserState();
    }
    
    if (savedConversation) {
        const loaded = JSON.parse(savedConversation);
        conversationHistory = loaded;
    }
}
```

## Cómo Funciona Ahora

1. **Generación del SessionId:**
   - Cada cliente (PC/navegador) genera un `sessionId` único al cargar la página por primera vez
   - El formato es: `session_[random]_[timestamp]`
   - Se guarda en localStorage para persistir entre recargas

2. **Envío del SessionId:**
   - El cliente envía el `session_id` en cada petición a la API:
   ```javascript
   const requestData = {
       messages: conversationHistory,
       userState: userState,
       session_id: userState.sessionId  // ← Enviado al servidor
   };
   ```

3. **Cache con SessionId:**
   - El servidor incluye el `session_id` al generar la clave del cache
   - Ahora la clave considera: `mensaje + fase + session_id`
   - Cada PC tiene su propio cache de respuestas

## Beneficios

✅ **Privacidad:** Cada usuario tiene sus propias conversaciones  
✅ **Contexto Correcto:** Las respuestas son específicas para cada sesión  
✅ **Sin Interferencias:** Los usuarios no ven conversaciones de otros  
✅ **Persistencia:** El sessionId se mantiene al recargar la página  

## Respuestas Comunes (No Afectadas)

Las respuestas predefinidas comunes como "hola", "ayuda", etc. siguen compartiendo cache global porque son genéricas y no contienen información específica del usuario.

## Fecha de Implementación
16 de Octubre, 2025

## Archivos Modificados
1. `/src/api.php` - Generación de cacheKey con sessionId
2. `/src/script.js` - Validación de sessionId en loadUserState
