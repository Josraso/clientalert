/**
 * Script para generar y almacenar una huella digital del navegador
 * Módulo ClientAlert para PrestaShop
 * Versión mejorada con comprobación de DOM y gestión de errores
 */

(function() {
    /**
     * Genera una huella digital basada en propiedades del navegador
     * @returns {string} Huella digital codificada en base64
     */
    function generateFingerprint() {
        try {
            const userData = {
                screen: {
                    width: screen.width,
                    height: screen.height,
                    availWidth: screen.availWidth,
                    availHeight: screen.availHeight,
                    colorDepth: screen.colorDepth,
                    pixelDepth: screen.pixelDepth
                },
                navigator: {
                    language: navigator.language,
                    languages: navigator.languages ? navigator.languages.join(',') : '',
                    platform: navigator.platform,
                    userAgent: navigator.userAgent,
                    vendor: navigator.vendor,
                    doNotTrack: navigator.doNotTrack,
                    hardwareConcurrency: navigator.hardwareConcurrency,
                    deviceMemory: 'deviceMemory' in navigator ? navigator.deviceMemory : null,
                    webdriver: navigator.webdriver,
                    maxTouchPoints: navigator.maxTouchPoints
                },
                window: {
                    outerWidth: window.outerWidth,
                    outerHeight: window.outerHeight,
                    devicePixelRatio: window.devicePixelRatio
                },
                timeZone: Intl.DateTimeFormat().resolvedOptions().timeZone,
                plugins: collectPlugins(),
                fonts: detectCommonFonts(),
                canvas: getCanvasFingerprint()
            };
            
            // Crear hash a partir de los datos recogidos
            return btoa(JSON.stringify(userData));
        } catch (e) {
            console.error("Error al generar fingerprint:", e);
            // Fallback simple para asegurar que siempre devolvemos algo
            return btoa("fallback_" + new Date().getTime() + "_" + Math.random());
        }
    }

    /**
     * Recopila información sobre los plugins instalados
     * @returns {Array} Lista de plugins
     */
    function collectPlugins() {
        try {
            const plugins = [];
            if (navigator.plugins && navigator.plugins.length) {
                for (let i = 0; i < navigator.plugins.length; i++) {
                    const plugin = navigator.plugins[i];
                    const pluginInfo = {
                        name: plugin.name,
                        description: plugin.description,
                        filename: plugin.filename
                    };
                    plugins.push(pluginInfo);
                }
            }
            return plugins;
        } catch (e) {
            return [];
        }
    }

    /**
     * Detecta fuentes comunes instaladas
     * @returns {Array} Lista de fuentes detectadas
     */
    function detectCommonFonts() {
        try {
            const fontTestString = 'mmmmmmmmmmlli';
            const baseFonts = ['monospace', 'sans-serif', 'serif'];
            const fontList = [
                'Arial', 'Verdana', 'Tahoma', 'Calibri', 'Helvetica', 'Times New Roman',
                'Georgia', 'Courier New', 'Palatino', 'Garamond', 'Bookman', 'Comic Sans MS'
            ];
            
            // Comprobar si el DOM está listo
            if (!document.body) {
                return [];
            }
            
            const testElement = document.createElement('span');
            testElement.style.position = 'absolute';
            testElement.style.left = '-9999px';
            testElement.style.fontSize = '72px';
            testElement.innerHTML = fontTestString;
            document.body.appendChild(testElement);
            
            const detectedFonts = [];
            
            for (let font of fontList) {
                let detected = true;
                for (let base of baseFonts) {
                    testElement.style.fontFamily = `'${font}', ${base}`;
                    const baseWidth = testElement.offsetWidth;
                    testElement.style.fontFamily = base;
                    const testWidth = testElement.offsetWidth;
                    
                    if (baseWidth === testWidth) {
                        detected = false;
                        break;
                    }
                }
                
                if (detected) {
                    detectedFonts.push(font);
                }
            }
            
            document.body.removeChild(testElement);
            return detectedFonts;
        } catch (e) {
            return [];
        }
    }

    /**
     * Genera una huella digital basada en renderizado de canvas
     * @returns {string} Hash del canvas
     */
    function getCanvasFingerprint() {
        try {
            const canvas = document.createElement('canvas');
            const ctx = canvas.getContext('2d');
            
            if (!ctx) {
                return ''; // Canvas no soportado
            }
            
            canvas.width = 200;
            canvas.height = 50;
            
            // Texto con diferentes estilos
            ctx.textBaseline = 'top';
            ctx.font = '14px Arial';
            ctx.fillStyle = '#f60';
            ctx.fillRect(125, 1, 62, 20);
            ctx.fillStyle = '#069';
            ctx.fillText('ClientAlert', 2, 15);
            ctx.fillStyle = 'rgba(102, 204, 0, 0.7)';
            ctx.fillText('Fingerprint', 4, 30);
            
            // Añadir formas geométricas
            ctx.strokeStyle = '#f0f';
            ctx.beginPath();
            ctx.moveTo(50, 5);
            ctx.lineTo(100, 25);
            ctx.lineTo(50, 45);
            ctx.stroke();
            
            return canvas.toDataURL();
        } catch (e) {
            console.error("Error en canvas fingerprint:", e);
            return '';
        }
    }

    /**
     * Almacena el fingerprint en una cookie
     */
    function setFingerprintCookie() {
        try {
            const fingerprint = generateFingerprint();
            if (!fingerprint) return;
            
            const expireDate = new Date();
            expireDate.setFullYear(expireDate.getFullYear() + 1); // Expira en 1 año
            
            document.cookie = "browser_fingerprint=" + encodeURIComponent(fingerprint) + 
                              "; path=/; expires=" + expireDate.toUTCString() + 
                              "; SameSite=Lax";
            
            // También guardar en localStorage como respaldo
            try {
                localStorage.setItem('browser_fingerprint', fingerprint);
            } catch (e) {
                // Silenciar errores de localStorage
            }
        } catch (e) {
            console.error("Error al establecer cookie:", e);
        }
    }

    // Función de inicialización segura
    function init() {
        // Verificar si el navegador permite cookies antes de intentar establecerlas
        if (navigator.cookieEnabled) {
            setFingerprintCookie();
        }
    }

    // Ejecutar cuando el DOM esté cargado
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init);
    } else {
        // DOMContentLoaded ya se disparó
        init();
    }
    
    // Respaldo en caso de que DOMContentLoaded no funcione como se espera
    window.addEventListener('load', function() {
        if (!document.cookie.includes('browser_fingerprint')) {
            init();
        }
    });
})();