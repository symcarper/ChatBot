# Fix: Contexto de Conversaciones Únicas

## Fecha: 17 de Octubre, 2025

## Problema Identificado

### 1. Error de variable indefinida
```
❌ ERROR: PHP WARNING: Undefined variable $clientIdentifier in api.php on line 529
```

**Causa**: La variable `$clientIdentifier` estaba definida fuera de la función `handleChatRequest()` y no estaba disponible dentro de su ámbito.

### 2. Contexto compartido entre conversaciones
- Cuando un usuario iniciaba una nueva conversación, el chatbot recordaba información de conversaciones anteriores
- No había separación clara entre diferentes conversaciones del mismo usuario
- El contexto se mezclaba entre diferentes sesiones

## Solución Implementada

### 1. ✅ Corregido error de `$clientIdentifier`
**Archivo**: `src/api.php` línea ~476

Se agregó la generación de `$clientIdentifier` dentro de la función:
```php
function handleChatRequest() {
    global $commonResponses, $cacheManager, $logRotator;
    
    // Obtener identificador del cliente
    $clientIdentifier = RateLimiter::getClientIdentifier();
    
    try {
        // ... resto del código
```

### 2. ✅ Sistema de Conversation ID Único
**Archivos modificados**: 
- `src/api.php` (líneas ~530-565)
- `src/script.js` (líneas ~22, ~246, ~289-298)

#### En el Backend (PHP)
```php
// Generar o recuperar conversationId único
$conversationId = $input['conversation_id'] ?? null;

// Si es una nueva conversación, generar ID único
if (empty($conversationId) || $isNewConversation) {
    $conversationId = uniqid('conv_', true) . '_' . $sessionId . '_' . time();
    logInfo("NUEVA CONVERSACIÓN DETECTADA", [
        'conversationId' => $conversationId,
        'sessionId' => $sessionId
    ]);
}
```

#### En el Frontend (JavaScript)
```javascript
// Agregar conversationId al estado del usuario
let userState = {
    // ... otros campos
    sessionId: generateSessionId(),
    conversationId: null  // ID único por conversación
};

// Enviar conversationId en cada petición
const requestData = {
    messages: conversationHistory,
    userState: userState,
    session_id: userState.sessionId,
    conversation_id: userState.conversationId
};

// Guardar conversationId recibido del servidor
if (data.conversation_id) {
    userState.conversationId = data.conversation_id;
}
```

### 3. ✅ Archivos de Contexto Separados por Conversación
**Archivos modificados**: 
- `src/api.php` funciones `saveUserContextToHistory()` y `loadUserContextFromHistory()`

#### Antes:
- Un solo archivo: `logs/user_context.json`
- Contexto compartido entre todas las conversaciones

#### Ahora:
- Archivo por conversación: `logs/context_{$conversationId}.json`
- Cada conversación tiene su propio contexto aislado
- No se mezcla información entre conversaciones

```php
function saveUserContextToHistory($userContext, $conversationId = null) {
    // Usar archivo específico por conversación
    $contextFile = $conversationId 
        ? "logs/context_{$conversationId}.json"
        : "logs/user_context_global.json";
    
    // Guardar contexto con metadata
    $contextEntry = array(
        'timestamp' => date('c'),
        'conversation_id' => $conversationId,
        'user_context' => $userContext,
        'context_hash' => md5(json_encode($userContext))
    );
    
    file_put_contents($contextFile, json_encode($contextEntry, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT));
}
```

### 4. ✅ Retorno de IDs en Todas las Respuestas
Todas las respuestas JSON del servidor ahora incluyen:
```php
sendJSONResponse([
    'success' => true,
    'response' => $message,
    'conversation_id' => $conversationId,  // 🆕 ID único de conversación
    'session_id' => $sessionId,            // ID de sesión del usuario
    // ... otros campos
]);
```

### 5. ✅ Función de Reset Mejorada
**Archivo**: `src/script.js` función `resetConversation()`

La función ahora:
- Limpia el `conversationId` (se generará uno nuevo)
- Mantiene el `sessionId` (identifica al mismo usuario)
- Limpia el historial visual y en memoria
- Muestra mensaje de bienvenida para nueva conversación

```javascript
function resetConversation() {
    if (confirm('¿Estás seguro de que quieres reiniciar la conversación?')) {
        // Limpiar conversation_id para generar uno nuevo
        userState.conversationId = null;
        
        // Limpiar historial pero mantener sessionId
        const currentSessionId = userState.sessionId;
        userState = {
            // ... estado inicial
            sessionId: currentSessionId,
            conversationId: null  // Nueva conversación
        };
        
        // Limpiar interfaz
        chatMessages.innerHTML = '';
        addMessage('Esta es una nueva conversación...', 'bot');
    }
}
```

## Beneficios

### 🎯 Separación Clara de Conversaciones
- Cada conversación tiene su propio ID único
- El contexto NO se mezcla entre conversaciones
- Un usuario puede tener múltiples conversaciones independientes

### 🔒 Privacidad y Aislamiento
- La información de una conversación no "contamina" otra
- Cada conversación empieza "limpia" sin memoria de conversaciones previas
- Útil cuando múltiples personas usan la misma computadora

### 🐛 Error Corregido
- No más warnings de `$clientIdentifier` undefined
- Código más robusto y sin errores

### 📊 Mejor Tracking
- Posibilidad de rastrear conversaciones individuales
- Logs más organizados por conversación
- Archivos de contexto separados facilitan debugging

## Estructura de IDs

### SessionId
- **Propósito**: Identificar al usuario/dispositivo
- **Persistencia**: Se mantiene entre conversaciones
- **Generación**: Una vez al cargar la página
- **Ejemplo**: `session_1697500000_abc123`

### ConversationId
- **Propósito**: Identificar cada conversación única
- **Persistencia**: Solo durante esa conversación
- **Generación**: Al iniciar una nueva conversación
- **Formato**: `conv_[uniqid]_[sessionId]_[timestamp]`
- **Ejemplo**: `conv_671234abcd_session_1697500000_abc123_1697500100`

## Archivos de Contexto

### Antes:
```
logs/
  user_context.json           # Todos compartían este archivo
  chatbot_logs.json
```

### Ahora:
```
logs/
  context_conv_671234abcd_session_xxx_1697500100.json  # Conversación 1
  context_conv_671234efgh_session_xxx_1697500500.json  # Conversación 2
  context_conv_671234ijkl_session_xxx_1697501000.json  # Conversación 3
  chatbot_logs.json
```

## Flujo de Conversación

### Primera Petición (Nueva Conversación)
1. Cliente envía: `conversation_id: null`
2. Servidor detecta nueva conversación
3. Servidor genera: `conv_671234abcd_session_xxx_1697500100`
4. Servidor responde con el nuevo `conversation_id`
5. Cliente guarda el `conversation_id` para próximas peticiones

### Peticiones Siguientes (Misma Conversación)
1. Cliente envía: `conversation_id: conv_671234abcd_...`
2. Servidor carga contexto de: `logs/context_conv_671234abcd_....json`
3. Servidor mantiene contexto de ESA conversación específica
4. Responde con el mismo `conversation_id`

### Reset de Conversación
1. Usuario hace clic en "Reiniciar conversación"
2. Cliente borra: `conversation_id: null`
3. Próxima petición se trata como NUEVA conversación
4. Se genera un NUEVO `conversation_id`
5. Contexto anterior NO se carga

## Testing

### Probar Separación de Contexto
1. Iniciar conversación, decir "Soy piloto comercial"
2. Hacer clic en "Reiniciar conversación"
3. Decir "¿Qué profesión tengo?"
4. **Resultado esperado**: El bot NO debe saber que eres piloto

### Probar Persistencia en Misma Conversación
1. Iniciar conversación, decir "Soy piloto comercial"
2. Hacer varias preguntas SIN resetear
3. Preguntar "¿Qué profesión tengo?"
4. **Resultado esperado**: El bot debe recordar que eres piloto

### Probar Error Corregido
1. Revisar logs de PHP: `logs/php_errors.log`
2. **No debe haber**: `Undefined variable $clientIdentifier`

## Notas Importantes

⚠️ **Archivos de contexto antiguos**: Los archivos `logs/user_context.json` antiguos ya no se usan. Se puede considerar eliminarlos en una limpieza futura.

⚠️ **Limpieza automática**: Considerar agregar un cron job para eliminar archivos de contexto antiguos (> 7 días) para no llenar el disco.

⚠️ **LocalStorage**: El cliente también guarda `conversationId` en localStorage para persistir entre recargas de página (misma pestaña).

## Próximos Pasos (Opcional)

- [ ] Agregar comando para el usuario: "Iniciar nueva conversación"
- [ ] Mostrar indicador visual de "Conversación #X"
- [ ] Implementar historial de conversaciones (listar todas las conversaciones del usuario)
- [ ] Agregar endpoint para recuperar conversaciones anteriores
- [ ] Script de limpieza automática de contextos antiguos
