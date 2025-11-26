# 🧠 FILTRO CONTEXTUAL INTELIGENTE

## ✅ Comportamiento Actualizado

El chatbot ahora es **contextualmente inteligente**. Analiza toda la conversación antes de decidir si una pregunta está fuera del alcance.

## 🎯 Cómo Funciona

### 1️⃣ **Conversación Nueva (Sin Contexto)**
- **Filtro Estricto**: Solo acepta preguntas que contengan palabras específicas del proyecto
- **Rechazo Inmediato**: Para temas obviamente no relacionados

### 2️⃣ **Conversación Establecida (Con Contexto)**
- **Filtro Permisivo**: Una vez que se establece el contexto del proyecto, es muy permisivo
- **Análisis Contextual**: Considera toda la conversación previa

## 📝 Ejemplos Prácticos

### ✅ Escenario 1: Empresa de Helados
```
Usuario: "Necesito analizar una empresa de helados para mi proyecto"
Chatbot: [Responde normalmente - establece contexto]

Usuario: "¿Qué sabores nuevos podría ofrecer?"
Chatbot: [SÍ responde - está en contexto de la empresa de helados]

Usuario: "¿Cómo cambiar la estrategia de marketing?"
Chatbot: [SÍ responde - relacionado con la empresa del proyecto]

Usuario: "¿Cuál es tu película favorita?"
Chatbot: [NO responde - obviamente fuera del contexto]
```

### ✅ Escenario 2: Empresa Tecnológica
```
Usuario: "Mi proyecto es sobre una startup de apps móviles"
Chatbot: [Responde - establece contexto]

Usuario: "¿Qué tecnologías usar para desarrollar la app?"
Chatbot: [SÍ responde - parte del análisis organizacional]

Usuario: "¿Cómo monetizar la aplicación?"
Chatbot: [SÍ responde - relacionado con el problema de innovación]
```

### ❌ Escenario 3: Sin Contexto Previo
```
Usuario: "¿Qué tal el clima hoy?"
Chatbot: [NO responde - no hay contexto del proyecto]

Usuario: "¿Me recomiendas una película?"
Chatbot: [NO responde - no relacionado con el proyecto]
```

## 🔍 Análisis Contextual

### El sistema analiza:
1. **Mensajes previos**: Busca indicadores del proyecto
2. **Organización mencionada**: Si se habló de una empresa específica
3. **Fase del proyecto**: En qué etapa está el estudiante
4. **Temas discutidos**: Qué aspectos del proyecto se han tratado

### Indicadores de contexto:
- ✅ "empresa de [producto]"
- ✅ "negocio de [servicio]"
- ✅ "organización que se dedica a..."
- ✅ "mi proyecto es sobre..."
- ✅ "análisis de [empresa]"

## 🚫 Siempre Rechaza (Incluso con Contexto)

Algunas cosas siguen siendo obviamente fuera del alcance:

### Entretenimiento Personal
- "¿Cuál es tu película favorita de Netflix?"
- "¿Juegas videojuegos?"

### Salud Personal
- "Me duele la cabeza, ¿qué hago?"
- "¿Qué medicina tomar?"

### Vida Personal del Assistant
- "¿Cuántos años tienes?"
- "¿Dónde vives?"

### Política/Religión
- "¿Qué opinas del gobierno?"
- "¿Crees en Dios?"

## 🧪 Casos de Prueba

### Contexto Establecido ✅
```
Conversación:
1. "Analizo una panadería para mi proyecto"
2. "¿Qué tipos de pan podría vender?" → SÍ responde
3. "¿Cómo mejorar las ventas?" → SÍ responde  
4. "¿Qué horarios de atención?" → SÍ responde
5. "¿Cuál es tu comida favorita?" → NO responde
```

### Sin Contexto ❌
```
Conversación:
1. "¿Qué tipos de pan te gustan?" → NO responde
2. "¿Cómo hacer pan?" → NO responde
```

## ⚙️ Configuración Técnica

### Detección de Contexto
```php
// Busca en toda la conversación
- "empresa de...", "negocio de...", "organización..."
- Palabras del proyecto: marca personal, portafolio, etc.
- Indicadores de fases: análisis, investigación, creación
```

### Niveles de Filtro
1. **Estricto**: Conversación nueva
2. **Permisivo**: Contexto establecido
3. **Obvio**: Siempre rechaza cosas claramente no relacionadas

## 💡 Beneficios

1. **Inteligencia Contextual**: Entiende el flujo de la conversación
2. **Flexibilidad**: Se adapta al contexto específico del proyecto
3. **Eficiencia**: No interrumpe conversaciones válidas
4. **Claridad**: Sigue rechazando cosas obviamente no relacionadas

## 🔄 Ejemplo Completo

```
👤 "Necesito hacer mi proyecto sobre una empresa de ropa deportiva"
🤖 "Perfecto, te ayudo con el análisis organizacional de la empresa de ropa deportiva..."

👤 "¿Qué tipos de ropa podrían expandir?"
🤖 "Para tu análisis de la empresa de ropa deportiva, podrían considerar..." ✅

👤 "¿Cómo mejorar su marketing digital?"
🤖 "En el contexto de tu proyecto, la empresa podría..." ✅

👤 "¿Y si cambian sus colores corporativos?"
🤖 "Esa sería una estrategia interesante para tu análisis..." ✅

👤 "¿Cuál es tu color favorito?"
🤖 "Lo siento, solo puedo ayudarte con el proyecto..." ❌
```

¡Ahora el chatbot es **contextualmente inteligente** y mantiene conversaciones naturales dentro del proyecto!
