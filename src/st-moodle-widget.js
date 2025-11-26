/*
 * ST Innovation Assistant - Widget para Moodle
 * Versión: 1.0
 * Integración del chatbot ST Innovation Assistant en plataformas Moodle
 */

// Namespace para evitar conflictos
window.STWidget = window.STWidget || {};

(function() {
    'use strict';
    
    // Prevenir carga múltiple
    if (window.STWidget.loaded) {
        console.log('🤖 ST Widget ya está cargado');
        return;
    }
    
    console.log('🤖 Iniciando carga de ST Innovation Assistant Widget en Moodle...');
    
    // Configuración del widget
    const CONFIG = {
        // URL base de tu chatbot
        baseURL: 'https://chatbotst.symcarper.cl/',
        apiURL: 'https://chatbotst.symcarper.cl/api.php',
        version: '1.0',
        widgetId: 'st-innovation-widget',
        position: 'bottom-right',
        zIndex: 999999,
        debug: true // Cambiar a false en producción
    };
    
    // Estado del widget
    let widget = {
        isOpen: false,
        isMinimized: false,
        position: CONFIG.position,
        container: null,
        iframe: null,
        button: null,
        isLoading: false
    };
    
    // Configuración de usuario
    let userConfig = {
        currentPhase: 'inicio',
        progress: {
            analisis: 0,
            investigacion: 0,
            portafolio: 0,
            pitch: 0
        },
        sessionId: generateSessionId(),
        moodleUser: getMoodleUserInfo()
    };
    
    /**
     * Obtiene información del usuario de Moodle si está disponible
     */
    function getMoodleUserInfo() {
        try {
            // Intentar obtener información del usuario de Moodle
            const userFullName = document.querySelector('.usertext')?.textContent ||
                                document.querySelector('.username')?.textContent ||
                                document.querySelector('[data-userid]')?.getAttribute('data-fullname') ||
                                'Usuario Moodle';
            
            const userId = document.querySelector('[data-userid]')?.getAttribute('data-userid') ||
                          document.querySelector('.userpicture')?.getAttribute('data-userid') ||
                          'unknown';
            
            return {
                name: userFullName.trim(),
                id: userId,
                platform: 'moodle',
                course: getCourseInfo()
            };
        } catch (error) {
            console.warn('No se pudo obtener información del usuario de Moodle:', error);
            return {
                name: 'Usuario Moodle',
                id: 'unknown',
                platform: 'moodle',
                course: null
            };
        }
    }
    
    /**
     * Obtiene información del curso actual
     */
    function getCourseInfo() {
        try {
            const courseName = document.querySelector('.course-title')?.textContent ||
                              document.querySelector('h1')?.textContent ||
                              document.title;
            
            return {
                name: courseName?.trim() || 'Curso Moodle',
                url: window.location.href
            };
        } catch (error) {
            return null;
        }
    }
    
    /**
     * Crea el botón flotante del widget
     */
    function createWidgetButton() {
        const button = document.createElement('div');
        button.id = CONFIG.widgetId + '-button';
        button.className = 'st-widget-button';
        button.innerHTML = `
            <div class="st-button-icon">
                <i class="fas fa-graduation-cap"></i>
            </div>
            <div class="st-button-badge" id="st-notification-badge" style="display: none;">
                <span>1</span>
            </div>
        `;
        
        // Estilos del botón
        button.style.cssText = `
            position: fixed;
            ${getPositionStyles(CONFIG.position)}
            width: 60px;
            height: 60px;
            background: linear-gradient(135deg, #2dd4bf 0%, #0f766e 100%);
            border-radius: 50%;
            cursor: pointer;
            box-shadow: 0 4px 20px rgba(45, 212, 191, 0.4);
            z-index: ${CONFIG.zIndex};
            display: flex;
            align-items: center;
            justify-content: center;
            transition: all 0.3s ease;
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
        `;
        
        button.addEventListener('click', toggleWidget);
        button.addEventListener('mouseenter', () => {
            button.style.transform = 'scale(1.1)';
            button.style.boxShadow = '0 6px 25px rgba(45, 212, 191, 0.6)';
        });
        button.addEventListener('mouseleave', () => {
            button.style.transform = 'scale(1)';
            button.style.boxShadow = '0 4px 20px rgba(45, 212, 191, 0.4)';
        });
        
        return button;
    }
    
    /**
     * Crea el contenedor del widget
     */
    function createWidgetContainer() {
        const container = document.createElement('div');
        container.id = CONFIG.widgetId + '-container';
        container.className = 'st-widget-container';
        
        // Estilos del contenedor
        container.style.cssText = `
            position: fixed;
            ${getPositionStyles(CONFIG.position, true)}
            width: 400px;
            height: 600px;
            background: white;
            border-radius: 16px;
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.15);
            z-index: ${CONFIG.zIndex - 1};
            display: none;
            overflow: hidden;
            transition: all 0.3s ease;
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
            border: 1px solid #e2e8f0;
        `;
        
        // Iframe para el chatbot WhatsApp style
        const iframe = document.createElement('iframe');
        iframe.id = CONFIG.widgetId + '-iframe';
        iframe.src = CONFIG.baseURL + 'interface_whatsapp.html?widget=true&moodle=true';
        iframe.style.cssText = `
            width: 100%;
            height: 100%;
            border: none;
            background: white;
        `;
        
        // Botón de cerrar flotante sobre el iframe
        const closeButton = document.createElement('button');
        closeButton.id = 'st-close-btn';
        closeButton.innerHTML = '<i class="fas fa-times"></i>';
        closeButton.style.cssText = `
            position: absolute;
            top: 8px;
            right: 8px;
            width: 28px;
            height: 28px;
            background: rgba(0, 0, 0, 0.5);
            color: white;
            border: none;
            border-radius: 50%;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 12px;
            z-index: 10;
            transition: all 0.2s ease;
        `;
        
        closeButton.addEventListener('mouseenter', function() {
            this.style.background = 'rgba(0, 0, 0, 0.7)';
        });
        
        closeButton.addEventListener('mouseleave', function() {
            this.style.background = 'rgba(0, 0, 0, 0.5)';
        });
        
        container.appendChild(iframe);
        container.appendChild(closeButton);
        
        // Event listeners
        closeButton.addEventListener('click', closeWidget);
        
        widget.iframe = iframe;
        return container;
    }
    
    /**
     * Obtiene los estilos de posición según la configuración
     */
    function getPositionStyles(position, isContainer = false) {
        const offset = isContainer ? '80px' : '20px';
        
        switch (position) {
            case 'bottom-right':
                return `bottom: ${offset}; right: 20px;`;
            case 'bottom-left':
                return `bottom: ${offset}; left: 20px;`;
            case 'top-right':
                return `top: ${offset}; right: 20px;`;
            case 'top-left':
                return `top: ${offset}; left: 20px;`;
            default:
                return `bottom: ${offset}; right: 20px;`;
        }
    }
    
    /**
     * Alterna la visibilidad del widget
     */
    function toggleWidget() {
        if (widget.isOpen) {
            closeWidget();
        } else {
            openWidget();
        }
    }
    
    /**
     * Abre el widget
     */
    function openWidget() {
        if (!widget.container) {
            widget.container = createWidgetContainer();
            document.body.appendChild(widget.container);
        }
        
        widget.container.style.display = 'block';
        widget.isOpen = true;
        
        // Animación de entrada
        setTimeout(() => {
            widget.container.style.transform = 'scale(1)';
            widget.container.style.opacity = '1';
        }, 10);
        
        // Enviar información de Moodle al iframe
        setTimeout(() => {
            sendMessageToIframe('moodle_user_info', userConfig.moodleUser);
        }, 1000);
        
        // Ocultar badge de notificación
        const badge = document.getElementById('st-notification-badge');
        if (badge) badge.style.display = 'none';
        
        if (CONFIG.debug) console.log('🤖 ST Widget abierto');
    }
    
    /**
     * Cierra el widget
     */
    function closeWidget() {
        if (widget.container) {
            widget.container.style.display = 'none';
        }
        widget.isOpen = false;
        
        if (CONFIG.debug) console.log('🤖 ST Widget cerrado');
    }
    
    /**
     * Envía mensajes al iframe del chatbot
     */
    function sendMessageToIframe(type, data) {
        if (widget.iframe) {
            widget.iframe.contentWindow.postMessage({
                type: type,
                data: data,
                source: 'st-moodle-widget'
            }, '*');
        }
    }
    
    /**
     * Escucha mensajes del iframe
     */
    function setupIframeListener() {
        window.addEventListener('message', function(event) {
            if (event.data.source === 'st-chatbot') {
                switch (event.data.type) {
                    case 'widget_ready':
                        if (CONFIG.debug) console.log('✅ ST Chatbot listo en iframe');
                        sendMessageToIframe('moodle_user_info', userConfig.moodleUser);
                        break;
                    
                    case 'new_message':
                        // Mostrar notificación si el widget está cerrado
                        if (!widget.isOpen) {
                            showNotificationBadge();
                        }
                        break;
                    
                    case 'progress_update':
                        userConfig.progress = event.data.data;
                        saveUserConfig();
                        break;
                    
                    case 'phase_change':
                        userConfig.currentPhase = event.data.data;
                        saveUserConfig();
                        break;
                }
            }
        });
    }
    
    /**
     * Muestra el badge de notificación
     */
    function showNotificationBadge() {
        const badge = document.getElementById('st-notification-badge');
        if (badge) {
            badge.style.display = 'block';
            badge.style.animation = 'pulse 2s infinite';
        }
    }
    
    /**
     * Detecta el tema de Moodle y ajusta estilos
     */
    function detectMoodleTheme() {
        const body = document.body;
        const themes = ['boost', 'classic', 'essential', 'fordson', 'lambda'];
        
        for (const theme of themes) {
            if (body.classList.contains(`theme-${theme}`) || 
                body.classList.contains(theme)) {
                return theme;
            }
        }
        
        return 'default';
    }
    
    /**
     * Aplica ajustes específicos para el tema de Moodle
     */
    function applyMoodleThemeAdjustments() {
        const theme = detectMoodleTheme();
        const adjustments = getMoodleThemeAdjustments(theme);
        
        if (adjustments && widget.button) {
            Object.assign(widget.button.style, adjustments.button || {});
        }
        
        if (adjustments && widget.container) {
            Object.assign(widget.container.style, adjustments.container || {});
        }
        
        if (CONFIG.debug) console.log(`🎨 Tema Moodle detectado: ${theme}`);
    }
    
    /**
     * Obtiene ajustes específicos por tema
     */
    function getMoodleThemeAdjustments(theme) {
        const adjustments = {
            boost: {
                button: {
                    bottom: '20px',
                    right: '20px'
                },
                container: {
                    bottom: '90px',
                    right: '20px'
                }
            },
            classic: {
                button: {
                    bottom: '30px',
                    right: '30px'
                }
            },
            essential: {
                button: {
                    bottom: '25px',
                    right: '25px'
                }
            }
        };
        
        return adjustments[theme] || adjustments.boost;
    }
    
    /**
     * Detecta si el drawer de Moodle está abierto
     */
    function handleMoodleDrawer() {
        const observer = new MutationObserver(function(mutations) {
            mutations.forEach(function(mutation) {
                if (mutation.type === 'attributes' && 
                    mutation.attributeName === 'class') {
                    updateWidgetPosition();
                }
            });
        });
        
        observer.observe(document.body, {
            attributes: true,
            attributeFilter: ['class']
        });
    }
    
    /**
     * Actualiza la posición del widget según el estado del drawer
     */
    function updateWidgetPosition() {
        if (!widget.button) return;
        
        const body = document.body;
        let rightOffset = '20px';
        
        if (body.classList.contains('drawer-open-right')) {
            rightOffset = '340px'; // Ancho típico del drawer
        } else if (body.classList.contains('drawer-open-left')) {
            rightOffset = '20px';
        }
        
        widget.button.style.right = rightOffset;
        if (widget.container) {
            widget.container.style.right = rightOffset;
        }
    }
    
    /**
     * Maneja la responsividad móvil
     */
    function handleMobileResponsive() {
        function adjustForMobile() {
            const isMobile = window.innerWidth <= 768;
            
            if (widget.button) {
                widget.button.style.bottom = isMobile ? '80px' : '20px';
                widget.button.style.right = isMobile ? '15px' : '20px';
                widget.button.style.width = isMobile ? '50px' : '60px';
                widget.button.style.height = isMobile ? '50px' : '60px';
            }
            
            if (widget.container) {
                widget.container.style.width = isMobile ? '95vw' : '400px';
                widget.container.style.height = isMobile ? '85vh' : '600px';
                widget.container.style.bottom = isMobile ? '90px' : '90px';
                widget.container.style.right = isMobile ? '2.5vw' : '20px';
            }
        }
        
        adjustForMobile();
        window.addEventListener('resize', adjustForMobile);
    }
    
    /**
     * Funciones de persistencia
     */
    function saveUserConfig() {
        try {
            localStorage.setItem('st_moodle_widget_config', JSON.stringify(userConfig));
        } catch (error) {
            console.warn('No se pudo guardar configuración del widget:', error);
        }
    }
    
    function loadUserConfig() {
        try {
            const saved = localStorage.getItem('st_moodle_widget_config');
            if (saved) {
                const parsedConfig = JSON.parse(saved);
                userConfig = { ...userConfig, ...parsedConfig };
                userConfig.moodleUser = getMoodleUserInfo(); // Actualizar info de usuario
            }
        } catch (error) {
            console.warn('No se pudo cargar configuración del widget:', error);
        }
    }
    
    /**
     * Genera un ID de sesión único
     */
    function generateSessionId() {
        return 'st_moodle_' + Math.random().toString(36).substr(2, 9) + '_' + Date.now();
    }
    
    /**
     * Carga FontAwesome si no está disponible
     */
    function loadFontAwesome() {
        if (!document.querySelector('link[href*="font-awesome"]') && 
            !document.querySelector('link[href*="fontawesome"]')) {
            
            const link = document.createElement('link');
            link.rel = 'stylesheet';
            link.href = 'https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css';
            document.head.appendChild(link);
            
            if (CONFIG.debug) console.log('📦 FontAwesome cargado para ST Widget');
        }
    }
    
    /**
     * Añade estilos CSS adicionales
     */
    function addWidgetStyles() {
        const style = document.createElement('style');
        style.id = 'st-widget-styles';
        style.textContent = `
            /* ST Widget Styles */
            .st-widget-button .st-button-icon {
                color: white;
                font-size: 22px;
                transition: transform 0.3s ease;
            }
            
            .st-widget-button:hover .st-button-icon {
                transform: rotate(15deg);
            }
            
            .st-button-badge {
                position: absolute;
                top: -5px;
                right: -5px;
                background: #ef4444;
                color: white;
                border-radius: 50%;
                width: 20px;
                height: 20px;
                display: flex;
                align-items: center;
                justify-content: center;
                font-size: 10px;
                font-weight: bold;
                animation: pulse 2s infinite;
            }
            
            @keyframes pulse {
                0% { transform: scale(1); }
                50% { transform: scale(1.1); }
                100% { transform: scale(1); }
            }
            
            /* Compatibilidad con Moodle */
            body.theme-boost .st-widget-container,
            body.boost .st-widget-container {
                position: fixed !important;
                z-index: ${CONFIG.zIndex} !important;
            }
            
            /* Ocultar en páginas específicas */
            body.pagelayout-login .st-widget-button,
            body.pagelayout-login .st-widget-container {
                display: none !important;
            }
            
            /* Responsive */
            @media (max-width: 768px) {
                .st-widget-container {
                    border-radius: 12px !important;
                }
            }
        `;
        document.head.appendChild(style);
    }
    
    /**
     * Inicialización principal del widget
     */
    function initializeWidget() {
        try {
            if (CONFIG.debug) console.log('🚀 Inicializando ST Innovation Assistant Widget...');
            
            // Cargar configuración
            loadUserConfig();
            
            // Cargar dependencias
            loadFontAwesome();
            addWidgetStyles();
            
            // Crear elementos del widget
            widget.button = createWidgetButton();
            document.body.appendChild(widget.button);
            
            // Configurar listeners
            setupIframeListener();
            handleMoodleDrawer();
            handleMobileResponsive();
            
            // Aplicar ajustes del tema
            setTimeout(() => {
                applyMoodleThemeAdjustments();
            }, 100);
            
            // Marcar como cargado
            window.STWidget.loaded = true;
            window.STWidget.instance = {
                open: openWidget,
                close: closeWidget,
                toggle: toggleWidget,
                config: CONFIG,
                userConfig: userConfig
            };
            
            if (CONFIG.debug) console.log('✅ ST Innovation Assistant Widget cargado exitosamente');
            
        } catch (error) {
            console.error('❌ Error al inicializar ST Widget:', error);
        }
    }
    
    /**
     * Verificar si estamos en una página válida de Moodle
     */
    function isValidMoodlePage() {
        // No cargar en páginas de login, error, etc.
        const invalidLayouts = ['login', 'maintenance', 'print', 'popup'];
        const bodyClasses = document.body.className;
        
        return !invalidLayouts.some(layout => 
            bodyClasses.includes(`pagelayout-${layout}`)
        );
    }
    
    // Inicializar cuando el DOM esté listo
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', function() {
            if (isValidMoodlePage()) {
                initializeWidget();
            }
        });
    } else {
        if (isValidMoodlePage()) {
            initializeWidget();
        }
    }
    
})();

// API pública del widget
window.STWidget.open = function() {
    if (window.STWidget.instance) {
        window.STWidget.instance.open();
    }
};

window.STWidget.close = function() {
    if (window.STWidget.instance) {
        window.STWidget.instance.close();
    }
};

window.STWidget.toggle = function() {
    if (window.STWidget.instance) {
        window.STWidget.instance.toggle();
    }
};
