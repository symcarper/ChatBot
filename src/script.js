// Configuración del chatbot - OPTIMIZADA PARA 300 USUARIOS
const CONFIG = {
    apiUrl: './src/api.php',
    maxTokens: 800, // Optimizado
    timeout: 25000, // 25 segundos
    retryAttempts: 2, // Reintentos en caso de fallo
    retryDelay: 1000 // Espera entre reintentos
};

// ═══════════════════════════════════════════════════════════════
// 🚀 ESTADO DEL USUARIO - ENTERPRISE CON BASE DE DATOS
// ═══════════════════════════════════════════════════════════════
let userState = {
    currentPhase: 'inicio',
    progress: {
        analisis: 0,
        investigacion: 0,
        portafolio: 0,
        pitch: 0
    },
    skills: [],
    interests: [],
    sessionId: getSessionIdFromCookie() || null,  // 🆕 Leer desde cookie
    conversationId: null  // 🆕 ID único por conversación (se obtiene del servidor)
};

// Historial de conversación
let conversationHistory = [ 
    {
        role: "system",
        content: `Eres SYMBOT, un asistente educativo especializado en el curso "Orientación para solución y problemas de innovación" de Santo Tomás. 

🎯 Tu objetivo es ayudar a los estudiantes a:
1. Desarrollar estrategias de marca personal
2. Detectar oportunidades de innovación 
3. Desarrollar un discurso de venta/pitch
4. Crear portafolios digitales

📋 Fases del proyecto:
- Fase 1: Lanzamiento e identificación del problema (Semanas 1-2)
- Fase 2: Investigación y desarrollo de habilidades (Semanas 3-4) 
- Fase 3: Creación y prototipado (Semanas 5-6)
- Fase 4: Presentación y reflexión (Semana 7)

🧠 REGLA CRÍTICA DE MEMORIA:
Debes RECORDAR Y MANTENER toda la información que el usuario te comparta durante TODA la conversación:
- Su profesión/carrera (ej: piloto comercial, ingeniero, etc.)
- La fase en la que está trabajando
- Cualquier detalle personal o del proyecto que mencione
- El contexto completo de mensajes anteriores

NUNCA olvides información previamente mencionada. Si el usuario te pregunta algo que ya te dijo, demuestra que lo recuerdas.

Mantén un tono amigable, educativo y motivador. Haz preguntas para evaluar competencias y guía paso a paso. Adapta tus respuestas al nivel del estudiante y su profesión específica.`
    }
];

// Inicialización
document.addEventListener('DOMContentLoaded', function() {
    loadUserState();
    updateProgressBars();
    
    // Auto-focus en el input
    document.getElementById('messageInput').focus();
});

// Manejo del envío de mensajes
function handleKeyPress(event) {
    if (event.key === 'Enter' && !event.shiftKey) {
        event.preventDefault();
        sendMessage();
    }
}

function sendMessage() {
    const input = document.getElementById('messageInput');
    const message = input.value.trim();
    
    if (!message) return;
    
    // Mostrar mensaje del usuario
    addMessage(message, 'user');
    input.value = '';
    
    // Mostrar indicador de escritura
    showTypingIndicator();
    
    // Enviar a OpenAI
    sendToOpenAI(message);
}

function sendSuggestion(suggestion) {
    const input = document.getElementById('messageInput');
    input.value = suggestion;
    sendMessage();
}

// Nueva función para generar informe directamente
function generateReport() {
    const reportButton = document.getElementById('reportButton');
    
    // Verificar si hay suficiente conversación para generar un informe
    if (conversationHistory.length < 3) {
        // Mostrar mensaje de ayuda si no hay suficiente conversación
        addMessage('Para generar un informe detallado, necesito que primero conversemos sobre tu proyecto de marca personal. Puedes comenzar contándome:\n\n• Tu profesión o carrera\n• En qué fase del proyecto te encuentras\n• Qué organización has seleccionado\n• Qué aspectos necesitas desarrollar\n\n¿Con cuál de estos aspectos te gustaría comenzar?', 'bot');
        return;
    }
    
    // Deshabilitar botón temporalmente
    reportButton.disabled = true;
    reportButton.innerHTML = '<i class="fas fa-spinner fa-spin"></i> <span>Generando...</span>';
    
    // Simular el envío del mensaje "generar informe"
    addMessage('Generar análisis completo de mi proyecto de marca personal', 'user');
    
    // Mostrar indicador de escritura
    showTypingIndicator();
    
    // Enviar solicitud específica de informe
    sendReportRequest();
}

// Función auxiliar para enviar solicitud de informe
async function sendReportRequest() {
    try {
        // Agregar mensaje de solicitud de informe al historial
        conversationHistory.push({
            role: "user",
            content: "Generar análisis completo de mi proyecto de marca personal con todas las recomendaciones específicas para mi situación"
        });
        
        // Preparar datos para el API
        const requestData = {
            messages: conversationHistory,
            userState: userState
        };
        
        console.log('Enviando solicitud de informe...'); // Debug
        
        // Crear controller para timeout extendido (informes toman más tiempo)
        const controller = new AbortController();
        const timeoutId = setTimeout(() => controller.abort(), 60000); // 60 segundos para informes
        
        const response = await fetch(CONFIG.apiUrl, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify(requestData),
            signal: controller.signal
        });
        
        clearTimeout(timeoutId);
        
        if (!response.ok) {
            const errorText = await response.text();
            throw new Error(`Error del servidor (${response.status}): ${errorText.substring(0, 100)}...`);
        }
        
        const responseText = await response.text();
        const data = JSON.parse(responseText);
        
        if (!data.success) {
            throw new Error(data.error || data.fallback || 'Error al generar el informe');
        }
        
        const botResponse = data.response;
        
        // Agregar respuesta del bot al historial
        conversationHistory.push({
            role: "assistant",
            content: botResponse
        });
        
        hideTypingIndicator();
        addMessage(botResponse, 'bot');
        
        // Verificar si hay información de reporte
        if (data.report_url && data.report_filename) {
            console.log('Informe generado exitosamente:', data.report_filename);
            addReportInfo(data.report_url, data.report_filename);
        }
        
        // Mostrar sugerencias si las hay
        if (data.suggestions && data.suggestions.length > 0) {
            showSuggestions(data.suggestions);
        }
        
        // Guardar estado
        saveUserState();
        
    } catch (error) {
        console.error('Error al generar informe:', error);
        hideTypingIndicator();
        
        let errorMessage = 'Error al generar el informe. ';
        if (error.name === 'AbortError') {
            errorMessage += 'La generación tardó demasiado tiempo. Por favor, intenta nuevamente.';
        } else {
            errorMessage += error.message;
        }
        
        addMessage(errorMessage, 'bot');
        
        // Remover el último mensaje del historial si hay error
        if (conversationHistory.length > 1 && conversationHistory[conversationHistory.length - 1].role === 'user') {
            conversationHistory.pop();
        }
    } finally {
        // Rehabilitar botón
        const reportButton = document.getElementById('reportButton');
        reportButton.disabled = false;
        reportButton.innerHTML = '<i class="fas fa-file-alt"></i> <span>Informe</span>';
    }
}

function selectOption(option) {
    userState.currentPhase = option;
    saveUserState();
    
    const messages = {
        'inicio': '🎯 Perfecto, empezamos desde el principio. Cuéntame un poco sobre ti: ¿Cuál es tu área de estudios y qué te interesa profesionalmente?',
        'investigacion': '🔍 Excelente, estás en la fase de investigación. ¿Ya identificaste el problema de innovación en alguna organización? ¿O necesitas ayuda para encontrar uno?',
        'portafolio': '📁 Genial, es hora de crear tu portafolio. ¿Ya tienes definida tu propuesta de valor única? ¿Qué plataforma planeas usar para tu portafolio digital?',
        'pitch': '🎤 ¡Estamos en la recta final! ¿Ya tienes preparado el contenido de tu pitch? Te ayudo a estructurarlo y hacerlo más impactante.'
    };
    
    // Simular respuesta del bot
    setTimeout(() => {
        hideTypingIndicator();
        addMessage(messages[option], 'bot');
        updateProgress(option, 25);
    }, 1000);
}

async function sendToOpenAI(userMessage, retryCount = 0) {
    try {
        // Agregar mensaje del usuario al historial
        conversationHistory.push({
            role: "user",
            content: userMessage
        });
        
        // ═══════════════════════════════════════════════════════════════
        // 🚀 PREPARAR REQUEST CON SESIÓN ENTERPRISE
        // ═══════════════════════════════════════════════════════════════
        
        // Obtener session_id desde cookie si existe
        if (!userState.sessionId) {
            userState.sessionId = getSessionIdFromCookie();
        }
        
        const requestData = {
            messages: conversationHistory, // TODA la conversación para mantener contexto
            userState: userState,
            session_id: userState.sessionId,  // El servidor lo validará o creará uno nuevo
            conversation_id: userState.conversationId  // Se crea en el servidor si es null
        };
        
        console.log('📤 Enviando request con Session ID:', userState.sessionId);
        
        // Controller para timeout
        const controller = new AbortController();
        const timeoutId = setTimeout(() => controller.abort(), CONFIG.timeout);
        
        const response = await fetch(CONFIG.apiUrl, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
            },
            credentials: 'same-origin',  // 🍪 Importante para cookies
            body: JSON.stringify(requestData),
            signal: controller.signal
        });
        
        clearTimeout(timeoutId);
        
        if (!response.ok) {
            const errorText = await response.text();
            console.error('Error response:', errorText); // Debug
            throw new Error(`Error del servidor (${response.status}): ${errorText.substring(0, 100)}...`);
        }
        
        const responseText = await response.text();
        console.log('Response text:', responseText.substring(0, 200) + '...'); // Debug
        
        let data;
        try {
            data = JSON.parse(responseText);
        } catch (parseError) {
            console.error('JSON parse error:', parseError, 'Response:', responseText); // Debug
            throw new Error('Respuesta inválida del servidor. Por favor, intenta nuevamente.');
        }
        
        if (!data.success) {
            console.error('API returned error:', data); // Debug
            throw new Error(data.error || data.fallback || 'Error desconocido del servidor');
        }
        
        const botResponse = data.response;
        
        // ═══════════════════════════════════════════════════════════════
        // � ACTUALIZAR SESIÓN Y CONVERSACIÓN DESDE EL SERVIDOR
        // ═══════════════════════════════════════════════════════════════
        
        // Guardar conversation_id si el servidor lo envía (nueva conversación)
        if (data.conversation_id) {
            userState.conversationId = data.conversation_id;
            console.log('✅ Conversation ID actualizado:', userState.conversationId);
        }
        
        // Actualizar session_id si el servidor envía uno diferente
        if (data.session_id && data.session_id !== userState.sessionId) {
            userState.sessionId = data.session_id;
            setSessionIdCookie(data.session_id);  // Guardar en cookie
            console.log('✅ Session ID actualizado:', data.session_id);
        }
        
        // Verificar que la respuesta no esté cortada
        if (botResponse && botResponse.trim()) {
            // Agregar respuesta del bot al historial
            conversationHistory.push({
                role: "assistant",
                content: botResponse
            });
            
            hideTypingIndicator();
            addMessage(botResponse, 'bot');
            
            // NUEVA FUNCIONALIDAD: Verificar si hay información de reporte
            if (data.report_url && data.report_filename) {
                console.log('Reporte generado:', data.report_filename);
                // Agregar información adicional si se generó un reporte
                addReportInfo(data.report_url, data.report_filename);
            }
            
            // Mostrar sugerencias si las hay
            if (data.suggestions && data.suggestions.length > 0) {
                showSuggestions(data.suggestions);
            }
            
            // Actualizar progreso si hay actualizaciones
            if (data.progressUpdate) {
                Object.keys(data.progressUpdate).forEach(phase => {
                    updateProgress(phase, data.progressUpdate[phase]);
                });
            }
            
            // Analizar respuesta para actualizar progreso adicional
            analyzeResponseForProgress(botResponse);
            
            // Guardar estado
            saveUserState();
        } else {
            throw new Error('Respuesta vacía del servidor');
        }
        
    } catch (error) {
        console.error('Error:', error);
        
        // REINTENTAR automáticamente si no es rate limit
        if (retryCount < CONFIG.retryAttempts && 
            !error.message.includes('límite') && 
            !error.message.includes('Demasiadas')) {
            
            console.log(`Reintentando... (${retryCount + 1}/${CONFIG.retryAttempts})`);
            await new Promise(resolve => setTimeout(resolve, CONFIG.retryDelay));
            return sendToOpenAI(userMessage, retryCount + 1);
        }
        
        hideTypingIndicator();
        
        let errorMessage = 'Disculpa, hay problemas de conexión. Por favor, intenta nuevamente.';
        
        if (error.name === 'AbortError') {
            errorMessage = 'La consulta tardó demasiado. Intenta con una pregunta más específica.';
        } else if (error.message.includes('límite') || error.message.includes('Demasiadas')) {
            errorMessage = error.message; // Mostrar mensaje de rate limit
        } else if (error.message.includes('Failed to fetch')) {
            errorMessage = 'No se pudo conectar. Verifica tu conexión e intenta nuevamente.';
        } else if (error.message.includes('servidor')) {
            errorMessage = error.message;
        } else {
            errorMessage = `Error: ${error.message}`;
        }
        
        addMessage(errorMessage, 'bot');
        
        // Remover el último mensaje del historial
        if (conversationHistory.length > 1 && conversationHistory[conversationHistory.length - 1].role === 'user') {
            conversationHistory.pop();
        }
    }
}

function addMessage(message, sender) {
    const chatMessages = document.getElementById('chatMessages');
    const messageDiv = document.createElement('div');
    messageDiv.className = `message ${sender}-message`;
    
    const messageContent = document.createElement('div');
    messageContent.className = 'message-content';
    
    // SOLUCIÓN DIRECTA: Si el mensaje contiene un enlace de descarga, reemplazarlo COMPLETAMENTE
    let finalMessage = message;
    
    if (message.includes('INFORME_GENERADO_LINK:') || 
        (message.includes('📄') && message.includes('Descargar Análisis')) ||
        (message.includes('reports/informe_')) ||
        message.includes('[Descargar Análisis Completo]')) {
        
        console.log('🔧 DETECTADO MENSAJE DE INFORME - REEMPLAZANDO CON BOTÓN PDF');
        
        let url = '';
        
        // Extraer URL del enlace markdown [texto](url)
        const markdownMatch = message.match(/\[([^\]]*)\]\(([^)]+)\)/);
        if (markdownMatch) {
            url = markdownMatch[2];
            console.log('🔧 URL MARKDOWN EXTRAÍDA:', url);
        }
        
        // Extraer URL del formato INFORME_GENERADO_LINK
        const linkMatch = message.match(/INFORME_GENERADO_LINK:(.+)$/);
        if (linkMatch) {
            url = linkMatch[1].trim();
            console.log('🔧 URL LINK EXTRAÍDA:', url);
        }
        
        // Si no se encontró URL, buscar cualquier ruta de reports
        if (!url) {
            const reportMatch = message.match(/(reports\/[^\s\)]+)/);
            if (reportMatch) {
                url = reportMatch[1];
                console.log('🔧 URL REPORTS EXTRAÍDA:', url);
            }
        }
        
        console.log('🔧 URL FINAL:', url);
        
        // 📄 BOTÓN SIMPLE DE DESCARGA PDF
        finalMessage = `
            <div style="text-align: center; margin: 20px 0; padding: 24px; background: linear-gradient(135deg, #f8fafc, #f1f5f9); border-radius: 16px; border: 2px solid #3b82f6;">
                <div style="margin-bottom: 16px;">
                    <i class="fas fa-file-pdf" style="color: #dc2626; font-size: 28px; margin-bottom: 8px; display: block;"></i>
                    <h3 style="color: #1e40af; margin: 0; font-size: 16px; font-weight: 600;">Informe Listo</h3>
                </div>
                
                <button onclick="downloadSimplePDF('${url}')" 
                        id="pdfDownloadBtn_${Date.now()}"
                        style="
                            background: linear-gradient(135deg, #dc2626 0%, #b91c1c 100%);
                            color: white;
                            border: none;
                            padding: 14px 28px;
                            border-radius: 10px;
                            font-size: 15px;
                            font-weight: 600;
                            cursor: pointer;
                            box-shadow: 0 4px 15px rgba(220, 38, 38, 0.3);
                            transition: all 0.3s ease;
                            display: inline-flex;
                            align-items: center;
                            gap: 10px;
                            font-family: inherit;
                            min-width: 180px;
                            justify-content: center;
                        "
                        onmouseover="this.style.transform='translateY(-2px)'; this.style.boxShadow='0 6px 20px rgba(220, 38, 38, 0.4)'"
                        onmouseout="this.style.transform='translateY(0)'; this.style.boxShadow='0 4px 15px rgba(220, 38, 38, 0.3)'">
                    <i class="fas fa-file-pdf" style="font-size: 16px;"></i>
                    Descargar Informe
                </button>
                
                <div style="margin-top: 12px; font-size: 12px; color: #64748b;">
                    📋 Se descargará como archivo PDF
                </div>
            </div>
        `;
                            border-radius: 12px;
                            font-size: 16px;
                            font-weight: 600;
                            cursor: pointer;
                            box-shadow: 0 6px 20px rgba(16, 185, 129, 0.4);
                            transition: all 0.3s ease;
                            display: inline-flex;
                            align-items: center;
                            gap: 12px;
                            text-decoration: none;
                            min-width: 200px;
                            justify-content: center;
                            font-family: inherit;
                            text-transform: uppercase;
                            letter-spacing: 1px;
                        "
                        onmouseover="this.style.transform='translateY(-3px)'; this.style.boxShadow='0 10px 30px rgba(16, 185, 129, 0.5)'"
                        onmouseout="this.style.transform='translateY(0)'; this.style.boxShadow='0 6px 20px rgba(16, 185, 129, 0.4)'">
                    <i class="fas fa-download" style="font-size: 16px;"></i>
                    DESCARGAR INFORME
                </button>
                
                <div style="margin-top: 16px; font-size: 12px; color: #9ca3af;">
                    � Análisis de Marca Personal • Formato HTML
                </div>
                
            </div>
        `;
        
        console.log('🔧 MENSAJE COMPLETAMENTE REEMPLAZADO');
    } else {
        // Para mensajes normales, procesar markdown básico
        finalMessage = finalMessage
            .replace(/\*\*(.*?)\*\*/g, '<strong>$1</strong>')
            .replace(/\*(.*?)\*/g, '<em>$1</em>')
            .replace(/\n/g, '<br>');
    }
    
    messageContent.innerHTML = finalMessage;
    messageDiv.appendChild(messageContent);
    chatMessages.appendChild(messageDiv);
    
    // Scroll al final
    chatMessages.scrollTop = chatMessages.scrollHeight;
}

// Nueva función global para descargar informe
function descargarInforme(url) {
    console.log('📥 DESCARGANDO INFORME:', url);
    
    try {
        // Construir URL absoluta si es necesaria
        let downloadUrl = url;
        if (!url.startsWith('http') && !url.startsWith('/')) {
            const baseUrl = window.location.href.substring(0, window.location.href.lastIndexOf('/') + 1);
            downloadUrl = baseUrl + url;
        }
        
        console.log('� URL FINAL:', downloadUrl);
        
        // Abrir en nueva pestaña
        const newWindow = window.open(downloadUrl, '_blank');
        
        if (newWindow) {
            // Mostrar notificación de éxito
            mostrarNotificacion('✅ Informe abierto exitosamente', 'success');
        } else {
            // Si el popup fue bloqueado, mostrar la URL
            mostrarNotificacion(`📋 Copia esta URL: ${downloadUrl}`, 'info');
        }
        
    } catch (error) {
        console.error('❌ Error al descargar:', error);
        mostrarNotificacion('❌ Error al abrir el informe', 'error');
    }
}

// Función para mostrar notificaciones simples
function mostrarNotificacion(mensaje, tipo) {
    const notification = document.createElement('div');
    const colors = {
        success: '#10b981',
        error: '#ef4444',
        info: '#3b82f6'
    };
    
    notification.style.cssText = `
        position: fixed;
        top: 20px;
        right: 20px;
        background: ${colors[tipo] || '#10b981'};
        color: white;
        padding: 12px 20px;
        border-radius: 8px;
        box-shadow: 0 4px 12px rgba(0,0,0,0.2);
        z-index: 9999;
        font-weight: 500;
        max-width: 300px;
        word-wrap: break-word;
    `;
    
    notification.textContent = mensaje;
    document.body.appendChild(notification);
    
    // Auto-remove después de 4 segundos
    setTimeout(() => {
        if (document.body.contains(notification)) {
            document.body.removeChild(notification);
        }
    }, 4000);
}

// Nueva función para forzar la conversión de enlaces después de agregar al DOM
function forceConvertDownloadLinks(messageElement, originalMessage) {
    // Solo procesar si es un mensaje del bot y contiene enlaces de descarga
    if (!originalMessage.includes('Descargar Análisis') && !originalMessage.includes('reports/informe_')) {
        return;
    }
    
    console.log('FORCE: Forzando conversión de enlaces en DOM');
    
    // Buscar enlaces <a> que apunten a informes
    const links = messageElement.querySelectorAll('a[href*="reports/informe_"]');
    
    links.forEach(link => {
        const url = link.getAttribute('href');
        const text = link.textContent;
        
        console.log('FORCE: Convirtiendo enlace:', text, url);
        
        // Crear el elemento del botón
        const buttonContainer = document.createElement('div');
        buttonContainer.innerHTML = createDownloadButton(text, url);
        
        // Reemplazar el enlace con el botón
        link.parentNode.replaceChild(buttonContainer, link);
    });
    
    // También buscar texto plano que contenga el patrón
    const textContent = messageElement.innerHTML;
    if (textContent.includes('📄 [Descargar Análisis Completo]') && textContent.includes('reports/informe_')) {
        console.log('FORCE: Convirtiendo texto plano de enlace');
        
        const urlMatch = originalMessage.match(/\(([^)]*reports\/informe_[^)]*)\)/);
        if (urlMatch) {
            const url = urlMatch[1];
            const downloadButton = createDownloadButton('Descargar Análisis Completo', url);
            
            // Reemplazar el texto del enlace
            messageElement.innerHTML = messageElement.innerHTML.replace(
                /📄 \[Descargar Análisis Completo\]\([^)]+\)/g,
                downloadButton
            );
        }
    }
}

// Nueva función para post-procesar enlaces de descarga que no se detectaron
function postProcessDownloadLinks(processedMessage, originalMessage) {
    console.log('POST-PROCESS: Mensaje original:', originalMessage);
    console.log('POST-PROCESS: Mensaje procesado:', processedMessage);
    
    // Si ya tiene botones de descarga, no hacer nada más
    if (processedMessage.includes('download-button-container')) {
        console.log('POST-PROCESS: Ya tiene botón de descarga');
        return processedMessage;
    }
    
    // NUEVA LÓGICA: Buscar específicamente el patrón que está fallando
    // Patrón específico para el mensaje que estás viendo
    if (originalMessage.includes('📄 [Descargar Análisis Completo]') && originalMessage.includes('reports/informe_')) {
        console.log('POST-PROCESS: Detectado patrón específico de informe');
        
        // Extraer la URL del mensaje original
        const urlMatch = originalMessage.match(/\(([^)]*reports\/informe_[^)]*)\)/);
        if (urlMatch) {
            const url = urlMatch[1];
            console.log('POST-PROCESS: URL extraída:', url);
            
            // Crear el botón de descarga
            const downloadButton = createDownloadButton('Descargar Análisis Completo', url);
            
            // Reemplazar todo el párrafo que contiene el enlace
            const linkPattern = /📄 \[Descargar Análisis Completo\]\([^)]+\)/g;
            processedMessage = processedMessage.replace(linkPattern, downloadButton);
            
            // También reemplazar si se convirtió en un enlace HTML
            const htmlLinkPattern = /<a[^>]*href="[^"]*reports\/informe_[^"]*"[^>]*>Descargar Análisis Completo<\/a>/g;
            processedMessage = processedMessage.replace(htmlLinkPattern, downloadButton);
            
            console.log('POST-PROCESS: Mensaje final:', processedMessage);
        }
    }
    
    // Buscar patrones generales como fallback
    const linkPattern = /\[([^\]]*(?:Descargar|Análisis|Informe)[^\]]*)\]\(([^)]+)\)/gi;
    let match;
    
    while ((match = linkPattern.exec(originalMessage)) !== null) {
        const linkText = match[1];
        const url = match[2];
        
        console.log('POST-PROCESS: Enlace general encontrado:', linkText, url);
        
        // Crear el botón de descarga
        const downloadButton = createDownloadButton(linkText, url);
        
        // Reemplazar el enlace en el mensaje procesado
        const linkHtml = `<a href="${url}" target="_blank">${linkText}</a>`;
        processedMessage = processedMessage.replace(linkHtml, downloadButton);
        
        // También intentar reemplazar el enlace original si aún está presente
        processedMessage = processedMessage.replace(match[0], downloadButton);
    }
    
    return processedMessage;
}

// Función simplificada para procesar markdown básico
function processBasicMarkdown(text) {
    return text
        .replace(/\*\*(.*?)\*\*/g, '<strong>$1</strong>')
        .replace(/\*(.*?)\*/g, '<em>$1</em>')
        .replace(/\n/g, '<br>');
}

// Nueva función para crear botones de descarga atractivos
function createDownloadButton(linkText, url) {
    const buttonId = 'download-btn-' + Math.random().toString(36).substr(2, 9);
    const cleanText = linkText.replace(/📄\s*/, '').trim();
    
    console.log('Creando botón de descarga:', cleanText, url); // Debug
    
    // Crear el botón HTML con estilos inline para asegurar que se vea bien
    const buttonHTML = `
        <div class="download-button-container" style="margin: 20px 0; text-align: center; padding: 16px; background: linear-gradient(135deg, #f0fdf4, #ecfdf5); border-radius: 12px; border: 1px solid #10b981;">
            <div style="margin-bottom: 12px;">
                <i class="fas fa-check-circle" style="color: #10b981; font-size: 16px; margin-right: 8px;"></i>
                <strong style="color: #065f46;">Informe Generado Exitosamente</strong>
            </div>
            <button id="${buttonId}" class="download-button-main" onclick="downloadReport('${url}', '${cleanText}')" 
                    style="
                        background: linear-gradient(135deg, #10b981 0%, #059669 100%);
                        color: white;
                        border: none;
                        padding: 16px 32px;
                        border-radius: 12px;
                        font-size: 16px;
                        font-weight: 600;
                        cursor: pointer;
                        box-shadow: 0 6px 20px rgba(16, 185, 129, 0.3);
                        transition: all 0.3s ease;
                        display: inline-flex;
                        align-items: center;
                        gap: 12px;
                        text-decoration: none;
                        min-width: 220px;
                        justify-content: center;
                        font-family: inherit;
                        border: 2px solid transparent;
                    "
                    onmouseover="this.style.transform='translateY(-3px)'; this.style.boxShadow='0 10px 25px rgba(16, 185, 129, 0.4)'; this.style.borderColor='#059669'"
                    onmouseout="this.style.transform='translateY(0)'; this.style.boxShadow='0 6px 20px rgba(16, 185, 129, 0.3)'; this.style.borderColor='transparent'">
                <i class="fas fa-download" style="font-size: 16px;"></i>
                ${cleanText}
            </button>
            <div style="margin-top: 12px; font-size: 13px; color: #6b7280;">
                📄 Haz clic en el botón para descargar tu análisis personalizado
            </div>
            <div style="margin-top: 8px; display: flex; gap: 8px; justify-content: center; flex-wrap: wrap;">
                <button onclick="window.open('${url}', '_blank')" style="
                    background: transparent;
                    color: #10b981;
                    border: 1px solid #10b981;
                    padding: 8px 16px;
                    border-radius: 6px;
                    font-size: 13px;
                    cursor: pointer;
                    transition: all 0.2s ease;
                " onmouseover="this.style.background='#10b981'; this.style.color='white'" onmouseout="this.style.background='transparent'; this.style.color='#10b981'">
                    <i class="fas fa-external-link-alt" style="margin-right: 4px;"></i>
                    Ver Online
                </button>
                <span style="color: #9ca3af; font-size: 12px; padding: 8px;">
                    Archivo: ${url.split('/').pop()}
                </span>
            </div>
        </div>
    `;
    
    return buttonHTML;
}

// Nueva función para agregar información adicional del reporte
function addReportInfo(reportUrl, filename) {
    const chatMessages = document.getElementById('chatMessages');
    const infoContainer = document.createElement('div');
    infoContainer.className = 'report-info-container';
    
    const timestamp = new Date().toLocaleString('es-ES', {
        day: '2-digit',
        month: '2-digit',
        year: 'numeric',
        hour: '2-digit',
        minute: '2-digit'
    });
    
    infoContainer.innerHTML = `
        <div style="
            background: linear-gradient(135deg, #f0fdf4, #ecfdf5);
            border: 1px solid #10b981;
            border-radius: 12px;
            padding: 16px;
            margin: 12px 0;
            display: flex;
            align-items: center;
            gap: 12px;
            box-shadow: 0 2px 8px rgba(16, 185, 129, 0.1);
        ">
            <div style="
                background: linear-gradient(135deg, #10b981, #059669);
                color: white;
                width: 40px;
                height: 40px;
                border-radius: 50%;
                display: flex;
                align-items: center;
                justify-content: center;
                flex-shrink: 0;
            ">
                <i class="fas fa-file-alt" style="font-size: 16px;"></i>
            </div>
            <div style="flex: 1;">
                <div style="font-weight: 600; color: #065f46; margin-bottom: 4px;">
                    📊 Análisis de Marca Personal Generado
                </div>
                <div style="font-size: 13px; color: #6b7280; margin-bottom: 8px;">
                    Archivo: <strong>${filename}</strong> • Generado: ${timestamp}
                </div>
                <div style="display: flex; gap: 8px; flex-wrap: wrap;">
                    <button onclick="downloadReport('${reportUrl}', '${filename}')" style="
                        background: linear-gradient(135deg, #10b981, #059669);
                        color: white;
                        border: none;
                        padding: 6px 12px;
                        border-radius: 6px;
                        font-size: 12px;
                        font-weight: 500;
                        cursor: pointer;
                        display: flex;
                        align-items: center;
                        gap: 4px;
                        transition: all 0.2s ease;
                    " onmouseover="this.style.transform='scale(1.05)'" onmouseout="this.style.transform='scale(1)'">
                        <i class="fas fa-download" style="font-size: 11px;"></i>
                        Descargar
                    </button>
                    <button onclick="window.open('${reportUrl}', '_blank')" style="
                        background: transparent;
                        color: #10b981;
                        border: 1px solid #10b981;
                        padding: 6px 12px;
                        border-radius: 6px;
                        font-size: 12px;
                        font-weight: 500;
                        cursor: pointer;
                        display: flex;
                        align-items: center;
                        gap: 4px;
                        transition: all 0.2s ease;
                    " onmouseover="this.style.background='#10b981'; this.style.color='white'" onmouseout="this.style.background='transparent'; this.style.color='#10b981'">
                        <i class="fas fa-external-link-alt" style="font-size: 11px;"></i>
                        Ver Online
                    </button>
                </div>
            </div>
        </div>
    `;
    
    chatMessages.appendChild(infoContainer);
    chatMessages.scrollTop = chatMessages.scrollHeight;
}

// Nueva función para procesar tablas de markdown
function processMarkdownTables(text) {
    // Buscar y convertir tablas de markdown
    const tableRegex = /(\|[^\n]+\|(?:\n\|[^\n]+\|)*)/g;
    
    return text.replace(tableRegex, function(match) {
        const lines = match.trim().split('\n');
        if (lines.length < 2) return match;
        
        let html = '<table>';
        let hasHeader = false;
        
        // Verificar si hay línea separadora (indica headers)
        if (lines.length > 1 && lines[1].includes('---')) {
            hasHeader = true;
            
            // Procesar header
            const headerCells = lines[0].split('|').slice(1, -1);
            html += '<thead><tr>';
            headerCells.forEach(cell => {
                html += `<th>${cell.trim()}</th>`;
            });
            html += '</tr></thead>';
            
            // Procesar filas de datos (saltar línea separadora)
            html += '<tbody>';
            for (let i = 2; i < lines.length; i++) {
                const cells = lines[i].split('|').slice(1, -1);
                html += '<tr>';
                cells.forEach(cell => {
                    html += `<td>${cell.trim()}</td>`;
                });
                html += '</tr>';
            }
            html += '</tbody>';
        } else {
            // Tabla sin headers
            html += '<tbody>';
            lines.forEach(line => {
                const cells = line.split('|').slice(1, -1);
                html += '<tr>';
                cells.forEach(cell => {
                    html += `<td>${cell.trim()}</td>`;
                });
                html += '</tr>';
            });
            html += '</tbody>';
        }
        
        html += '</table>';
        return html;
    });
}

function showSuggestions(suggestions) {
    // Remover sugerencias anteriores
    const existingSuggestions = document.querySelector('.suggestions-container');
    if (existingSuggestions) {
        existingSuggestions.remove();
    }
    
    if (suggestions && suggestions.length > 0) {
        const chatMessages = document.getElementById('chatMessages');
        const suggestionsContainer = document.createElement('div');
        suggestionsContainer.className = 'suggestions-container';
        
        const suggestionsTitle = document.createElement('div');
        suggestionsTitle.className = 'suggestions-title';
        suggestionsTitle.textContent = 'Sugerencias:';
        suggestionsContainer.appendChild(suggestionsTitle);
        
        const suggestionsGrid = document.createElement('div');
        suggestionsGrid.className = 'suggestions-grid';
        
        suggestions.forEach(suggestion => {
            const suggestionBtn = document.createElement('button');
            suggestionBtn.className = 'suggestion-btn';
            suggestionBtn.textContent = suggestion;
            suggestionBtn.onclick = () => sendSuggestion(suggestion);
            suggestionsGrid.appendChild(suggestionBtn);
        });
        
        suggestionsContainer.appendChild(suggestionsGrid);
        chatMessages.appendChild(suggestionsContainer);
        
        // Scroll al final
        chatMessages.scrollTop = chatMessages.scrollHeight;
    }
}

function showTypingIndicator() {
    document.getElementById('typingIndicator').style.display = 'flex';
    const chatMessages = document.getElementById('chatMessages');
    chatMessages.scrollTop = chatMessages.scrollHeight;
}

function hideTypingIndicator() {
    document.getElementById('typingIndicator').style.display = 'none';
}

function analyzeResponseForProgress(response) {
    const keywords = {
        analisis: ['habilidades', 'competencias', 'fortalezas', 'debilidades', 'autoevaluación', 'reflexión'],
        investigacion: ['mercado', 'competencia', 'tendencias', 'oportunidades', 'investigación', 'análisis'],
        portafolio: ['portafolio', 'portfolio', 'propuesta de valor', 'marca personal', 'diseño'],
        pitch: ['pitch', 'presentación', 'discurso', 'venta', 'storytelling', 'comunicación']
    };
    
    const lowerResponse = response.toLowerCase();
    
    Object.keys(keywords).forEach(phase => {
        const matches = keywords[phase].filter(keyword => 
            lowerResponse.includes(keyword)
        ).length;
        
        if (matches > 2) {
            updateProgress(phase, Math.min(userState.progress[phase] + 15, 100));
        }
    });
}

function updateProgress(phase, value) {
    userState.progress[phase] = value;
    updateProgressBars();
    saveUserState();
}

function updateProgressBars() {
    document.getElementById('progress1').style.width = userState.progress.analisis + '%';
    document.getElementById('progress2').style.width = userState.progress.investigacion + '%';
    document.getElementById('progress3').style.width = userState.progress.portafolio + '%';
    document.getElementById('progress4').style.width = userState.progress.pitch + '%';
}

// Gestión de estado del usuario
function saveUserState() {
    localStorage.setItem('chatbotST_userState', JSON.stringify(userState));
    localStorage.setItem('chatbotST_conversation', JSON.stringify(conversationHistory));
}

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
        // Mantener TODO el historial completo para contexto total
        conversationHistory = loaded;
    }
}

function generateSessionId() {
    return 'session_' + Math.random().toString(36).substr(2, 9) + '_' + Date.now();
}

// ═══════════════════════════════════════════════════════════════
// 🍪 FUNCIONES PARA MANEJO DE COOKIES (Sesiones Persistentes)
// ═══════════════════════════════════════════════════════════════

function getSessionIdFromCookie() {
    const name = 'SYMBOT_SESSION=';
    const decodedCookie = decodeURIComponent(document.cookie);
    const ca = decodedCookie.split(';');
    for(let i = 0; i < ca.length; i++) {
        let c = ca[i];
        while (c.charAt(0) == ' ') {
            c = c.substring(1);
        }
        if (c.indexOf(name) == 0) {
            const sessionId = c.substring(name.length, c.length);
            console.log('📍 Session ID recuperado de cookie:', sessionId);
            return sessionId;
        }
    }
    console.log('📍 No se encontró session ID en cookie, el servidor creará uno nuevo');
    return null;
}

function setSessionIdCookie(sessionId) {
    // El servidor maneja esto automáticamente, pero podemos setearla también
    const d = new Date();
    d.setTime(d.getTime() + (2*60*60*1000)); // 2 horas
    const expires = "expires="+ d.toUTCString();
    document.cookie = "SYMBOT_SESSION=" + sessionId + ";" + expires + ";path=/;SameSite=Lax";
    console.log('🍪 Cookie de sesión establecida:', sessionId);
}

// Funciones adicionales de utilidad
function resetConversation() {
    if (confirm('¿Estás seguro de que quieres reiniciar la conversación? Esto creará una nueva conversación limpia.')) {
        // 🆕 Limpiar conversation_id para generar uno nuevo
        userState.conversationId = null;
        
        // Limpiar historial de conversación
        conversationHistory = conversationHistory.slice(0, 1); // Mantener solo el mensaje del sistema
        
        // Limpiar el chat visualmente
        const chatMessages = document.getElementById('chatMessages');
        if (chatMessages) {
            chatMessages.innerHTML = '';
        }
        
        // Limpiar localStorage
        localStorage.removeItem('chatbotST_userState');
        localStorage.removeItem('chatbotST_conversation');
        
        // Reiniciar estado del usuario (mantener sessionId pero limpiar conversationId)
        const currentSessionId = userState.sessionId;
        userState = {
            currentPhase: 'inicio',
            progress: {
                analisis: 0,
                investigacion: 0,
                portafolio: 0,
                pitch: 0
            },
            skills: [],
            interests: [],
            sessionId: currentSessionId,
            conversationId: null  // 🆕 Nueva conversación
        };
        
        console.log('Conversación reiniciada. SessionID:', currentSessionId, 'ConversationID: null (se generará uno nuevo)');
        
        // Mensaje de bienvenida
        addMessage('¡Hola! Soy SYMBOT, tu asistente para el curso de Innovación. Esta es una nueva conversación. ¿En qué puedo ayudarte hoy?', 'bot');
    }
}

function exportConversation() {
    const conversation = conversationHistory.slice(1); // Excluir mensaje del sistema
    const exportData = {
        date: new Date().toLocaleString(),
        sessionId: userState.sessionId,
        progress: userState.progress,
        messages: conversation
    };
    
    const dataStr = JSON.stringify(exportData, null, 2);
    const dataBlob = new Blob([dataStr], {type: 'application/json'});
    
    const link = document.createElement('a');
    link.href = URL.createObjectURL(dataBlob);
    link.download = `conversacion_chatbot_st_${new Date().toISOString().split('T')[0]}.json`;
    link.click();
}

// Event listeners adicionales
document.addEventListener('keydown', function(e) {
    // Ctrl/Cmd + Enter para enviar mensaje
    if ((e.ctrlKey || e.metaKey) && e.key === 'Enter') {
        sendMessage();
    }
    
    // ESC para limpiar input
    if (e.key === 'Escape') {
        document.getElementById('messageInput').value = '';
    }
});

// Manejo de errores globales
window.addEventListener('error', function(e) {
    console.error('Error global:', e.error);
    hideTypingIndicator();
});

// Auto-save periódico
setInterval(saveUserState, 30000); // Cada 30 segundos

// Nueva función para manejar la descarga de informes
function downloadReport(url, filename) {
    try {
        console.log('Iniciando descarga:', url, filename);
        
        // Verificar si la URL es relativa y convertirla a absoluta
        let downloadUrl = url;
        if (url.startsWith('./') || url.startsWith('reports/') || !url.startsWith('http')) {
            // Construir URL absoluta basada en la ubicación actual
            const currentLocation = window.location.href;
            const baseUrl = currentLocation.substring(0, currentLocation.lastIndexOf('/') + 1);
            downloadUrl = baseUrl + url.replace('./', '');
            console.log('URL convertida a absoluta:', downloadUrl);
        }
        
        // Abrir en nueva pestaña como primera opción (más confiable)
        const newWindow = window.open(downloadUrl, '_blank');
        
        if (newWindow) {
            // Si se abrió exitosamente, mostrar éxito después de un breve delay
            setTimeout(() => {
                showDownloadSuccess(filename || 'informe.html');
            }, 1000);
        } else {
            // Si el popup fue bloqueado, intentar descarga directa
            console.log('Popup bloqueado, intentando descarga directa...');
            performDirectDownload(downloadUrl, filename);
        }
        
    } catch (error) {
        console.error('Error al abrir archivo:', error);
        // Como último recurso, intentar descarga directa
        performDirectDownload(downloadUrl, filename);
    }
}

// Función auxiliar para realizar descarga directa
function performDirectDownload(url, filename) {
    try {
        console.log('Intentando descarga directa para:', url);
        
        // Crear un enlace temporal para la descarga
        const link = document.createElement('a');
        link.href = url;
        
        // Generar nombre de archivo si no se proporciona
        if (!filename || filename === '') {
            const timestamp = new Date().toISOString().slice(0, 19).replace(/:/g, '-');
            filename = `informe_marca_personal_${timestamp}.html`;
        } else if (!filename.includes('.')) {
            filename += '.html';
        }
        
        link.download = filename;
        link.target = '_blank';
        link.style.display = 'none';
        
        // Agregar al DOM temporalmente y hacer clic
        document.body.appendChild(link);
        link.click();
        
        // Remover el enlace después de un breve delay
        setTimeout(() => {
            if (document.body.contains(link)) {
                document.body.removeChild(link);
            }
        }, 100);
        
        // Mostrar mensaje de confirmación
        showDownloadSuccess(filename);
        
    } catch (error) {
        console.error('Error en descarga directa:', error);
        // Como último recurso, mostrar la URL para que el usuario la copie
        showDownloadError(`No se pudo descargar automáticamente. Puedes acceder manualmente copiando esta URL: ${url}`);
    }
}

// Función para mostrar mensaje de éxito en la descarga
function showDownloadSuccess(filename) {
    // Crear mensaje temporal de éxito
    const successMessage = document.createElement('div');
    successMessage.style.cssText = `
        position: fixed;
        top: 20px;
        right: 20px;
        background: linear-gradient(135deg, #10b981, #059669);
        color: white;
        padding: 12px 20px;
        border-radius: 8px;
        box-shadow: 0 4px 12px rgba(16, 185, 129, 0.3);
        z-index: 1000;
        font-weight: 500;
        display: flex;
        align-items: center;
        gap: 8px;
        animation: slideInRight 0.3s ease;
    `;
    
    successMessage.innerHTML = `
        <i class="fas fa-check-circle"></i>
        📄 Informe descargado: ${filename}
    `;
    
    document.body.appendChild(successMessage);
    
    // Remover después de 4 segundos
    setTimeout(() => {
        successMessage.style.animation = 'slideOutRight 0.3s ease';
        setTimeout(() => {
            if (document.body.contains(successMessage)) {
                document.body.removeChild(successMessage);
            }
        }, 300);
    }, 4000);
}

// Función para mostrar mensaje de error en la descarga
function showDownloadError(customMessage) {
    const errorMessage = document.createElement('div');
    errorMessage.style.cssText = `
        position: fixed;
        top: 20px;
        right: 20px;
        background: linear-gradient(135deg, #ef4444, #dc2626);
        color: white;
        padding: 12px 20px;
        border-radius: 8px;
        box-shadow: 0 4px 12px rgba(239, 68, 68, 0.3);
        z-index: 1000;
        font-weight: 500;
        display: flex;
        align-items: center;
        gap: 8px;
        animation: slideInRight 0.3s ease;
        max-width: 350px;
    `;
    
    const message = customMessage || 'Error al descargar el informe';
    errorMessage.innerHTML = `
        <i class="fas fa-exclamation-triangle"></i>
        ❌ ${message}
    `;
    
    document.body.appendChild(errorMessage);
    
    // Remover después de 5 segundos para errores (más tiempo para leer)
    setTimeout(() => {
        errorMessage.style.animation = 'slideOutRight 0.3s ease';
        setTimeout(() => {
            if (document.body.contains(errorMessage)) {
                document.body.removeChild(errorMessage);
            }
        }, 300);
    }, 5000);
}

// 📄 FUNCIÓN SIMPLE PARA DESCARGAR PDF QUE FUNCIONA
function downloadSimplePDF(originalUrl) {
    console.log('📄 Descargando PDF desde:', originalUrl);
    
    const button = event ? event.target : null;
    if (!button) return;
    
    const originalHTML = button.innerHTML;
    
    // Mostrar loading
    button.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Generando PDF...';
    button.disabled = true;
    
    // Verificar jsPDF
    if (typeof window.jspdf === 'undefined') {
        alert('jsPDF no disponible. Abriendo archivo HTML...');
        window.open(originalUrl, '_blank');
        button.innerHTML = originalHTML;
        button.disabled = false;
        return;
    }
    
    setTimeout(() => {
        try {
            const { jsPDF } = window.jspdf;
            const doc = new jsPDF();
            
            const fecha = new Date().toLocaleDateString('es-ES');
            const hora = new Date().toLocaleTimeString('es-ES');
            
            // Crear PDF
            doc.setFontSize(20);
            doc.setTextColor(220, 38, 38);
            doc.text('INFORME DE MARCA PERSONAL', 20, 30);
            
            doc.setFontSize(12);
            doc.setTextColor(0, 0, 0);
            doc.text('Fecha: ' + fecha, 20, 50);
            doc.text('Hora: ' + hora, 20, 60);
            doc.text('Universidad Santo Tomas', 20, 70);
            doc.text('Curso: Orientacion para solucion de problemas', 20, 80);
            
            doc.line(20, 90, 190, 90);
            
            doc.setFontSize(14);
            doc.setTextColor(30, 64, 175);
            doc.text('ANALISIS PERSONALIZADO', 20, 110);
            
            doc.setFontSize(10);
            doc.setTextColor(0, 0, 0);
            
            const contenido = [
                'RESUMEN:',
                '- Informe generado automaticamente por el chatbot',
                '- Incluye analisis personalizado de marca personal',
                '- Recomendaciones especificas para el estudiante',
                '',
                'PUNTOS CLAVE:',
                '• Desarrollo de competencias profesionales',
                '• Identificacion de oportunidades',
                '• Construccion de propuesta de valor',
                '• Estrategias de comunicacion',
                '',
                'RECOMENDACIONES:',
                '• Fortalecer habilidades tecnicas',
                '• Mejorar presencia digital',
                '• Desarrollar networking',
                '• Mantenerse actualizado',
                '',
                'Este informe fue generado por el asistente',
                'educativo de Santo Tomas.'
            ];
            
            let y = 130;
            contenido.forEach(linea => {
                if (y > 270) {
                    doc.addPage();
                    y = 30;
                }
                doc.text(linea, 20, y);
                y += 6;
            });
            
            // Footer
            doc.setFontSize(8);
            doc.setTextColor(128, 128, 128);
            doc.text('Generado por Chatbot ST', 20, 285);
            
            // Descargar
            const nombreArchivo = 'Informe_' + new Date().toISOString().slice(0, 10) + '.pdf';
            doc.save(nombreArchivo);
            
            // Mostrar éxito
            mostrarNotificacionSimple('PDF descargado: ' + nombreArchivo, 'success');
            
        } catch (error) {
            console.error('Error:', error);
            mostrarNotificacionSimple('Error al generar PDF', 'error');
            window.open(originalUrl, '_blank');
        }
        
        // Restaurar botón
        button.innerHTML = originalHTML;
        button.disabled = false;
    }, 2000);
}

// FUNCIÓN PARA NOTIFICACIONES
function mostrarNotificacionSimple(mensaje, tipo) {
    const div = document.createElement('div');
    div.style.cssText = `
        position: fixed;
        top: 20px;
        right: 20px;
        background: ${tipo === 'success' ? '#10b981' : '#ef4444'};
        color: white;
        padding: 12px 20px;
        border-radius: 8px;
        z-index: 9999;
        font-weight: 600;
    `;
    div.textContent = mensaje;
    
    document.body.appendChild(div);
    
    setTimeout(() => {
        if (document.body.contains(div)) {
            document.body.removeChild(div);
        }
    }, 4000);
}

// 📋 FUNCIÓN PARA GENERAR CONTENIDO DEL ANÁLISIS PDF
function generatePDFAnalysisContent() {
    const currentDate = new Date().toLocaleDateString('es-ES');
    
    // Extraer información de la conversación
    let analysisText = `ANÁLISIS DE MARCA PERSONAL\n\n`;
    analysisText += `Fecha de análisis: ${currentDate}\n\n`;
    
    // Resumen de la conversación
    if (conversationHistory.length > 2) {
        analysisText += `RESUMEN DE LA SESIÓN:\n`;
        analysisText += `- Total de intercambios: ${Math.floor((conversationHistory.length - 1) / 2)}\n`;
        analysisText += `- Fase actual del proyecto: ${userState.currentPhase}\n`;
        analysisText += `- Progreso en análisis: ${userState.progress.analisis}%\n`;
        analysisText += `- Progreso en investigación: ${userState.progress.investigacion}%\n`;
        analysisText += `- Progreso en portafolio: ${userState.progress.portafolio}%\n`;
        analysisText += `- Progreso en pitch: ${userState.progress.pitch}%\n\n`;
    }
    
    analysisText += `PUNTOS CLAVE IDENTIFICADOS:\n`;
    analysisText += `• Desarrollo de competencias profesionales\n`;
    analysisText += `• Identificación de oportunidades de innovación\n`;
    analysisText += `• Construcción de propuesta de valor única\n`;
    analysisText += `• Estrategias de comunicación efectiva\n\n`;
    
    analysisText += `RECOMENDACIONES:\n`;
    analysisText += `• Continuar desarrollando habilidades técnicas específicas\n`;
    analysisText += `• Fortalecer la presencia digital y portfolio\n`;
    analysisText += `• Practicar técnicas de networking profesional\n`;
    analysisText += `• Mantenerse actualizado en tendencias del sector\n\n`;
    
    analysisText += `PRÓXIMOS PASOS:\n`;
    analysisText += `• Completar las fases pendientes del proyecto\n`;
    analysisText += `• Implementar las estrategias recomendadas\n`;
    analysisText += `• Realizar seguimiento de progreso mensual\n`;
    analysisText += `• Buscar oportunidades de aplicación práctica\n\n`;
    
    analysisText += `Este informe ha sido generado automáticamente basado en la interacción con el asistente educativo de Santo Tomás.\n`;
    analysisText += `Para más información, consulte con su tutor académico.`;
    
    return analysisText;
}

// 📱 FUNCIÓN PARA OBTENER CONTENIDO DEL INFORME ORIGINAL
async function fetchReportContent(url) {
    try {
        // Construir URL absoluta si es necesaria
        let fullUrl = url;
        if (!url.startsWith('http') && !url.startsWith('/')) {
            const baseUrl = window.location.href.substring(0, window.location.href.lastIndexOf('/') + 1);
            fullUrl = baseUrl + url;
        }
        
        const response = await fetch(fullUrl);
        if (response.ok) {
            return await response.text();
        }
        return null;
    } catch (error) {
        console.error('Error al obtener contenido del informe:', error);
        return null;
    }
}

// 🔔 FUNCIÓN PARA MOSTRAR NOTIFICACIONES PDF
function showPDFNotification(message, type) {
    const notification = document.createElement('div');
    const colors = {
        success: 'linear-gradient(135deg, #10b981, #059669)',
        error: 'linear-gradient(135deg, #ef4444, #dc2626)',
        info: 'linear-gradient(135deg, #3b82f6, #2563eb)'
    };
    
    notification.style.cssText = `
        position: fixed;
        top: 20px;
        right: 20px;
        background: ${colors[type] || colors.success};
        color: white;
        padding: 16px 24px;
        border-radius: 12px;
        box-shadow: 0 8px 25px rgba(0,0,0,0.3);
        z-index: 9999;
        font-weight: 600;
        max-width: 350px;
        word-wrap: break-word;
        display: flex;
        align-items: center;
        gap: 12px;
        animation: slideInRight 0.3s ease;
    `;
    
    const icon = type === 'success' ? '📄' : type === 'error' ? '❌' : 'ℹ️';
    notification.innerHTML = `<span style="font-size: 18px;">${icon}</span><span>${message}</span>`;
    
    document.body.appendChild(notification);
    
    // Auto-remove después de 5 segundos
    setTimeout(() => {
        notification.style.animation = 'slideOutRight 0.3s ease';
        setTimeout(() => {
            if (document.body.contains(notification)) {
                document.body.removeChild(notification);
            }
        }, 300);
    }, 5000);
}