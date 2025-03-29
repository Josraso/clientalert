/**
 * JavaScript para interacción con alertas de clientes
 * Gestiona las operaciones AJAX para el módulo ClientAlert
 */

document.addEventListener('DOMContentLoaded', function() {
    // Elementos del DOM relacionados con alertas de cliente
    const saveAlertButtons = document.querySelectorAll('.save-customer-alert');
    const toggleAlertSwitch = document.querySelectorAll('.customer-alert-toggle input[type="radio"]');
    const alertMessages = document.querySelectorAll('.customer-alert-message');
    
    // Token CSRF para operaciones AJAX
    const csrfToken = (typeof clientAlertToken !== 'undefined') ? clientAlertToken : '';
    
    /**
     * Guarda la alerta del cliente mediante AJAX
     * @param {number} idCustomer - ID del cliente
     * @param {number} hasAlert - Estado de la alerta (0/1)
     * @param {string} alertMessage - Mensaje de alerta
     * @param {Element} button - Botón que inició la acción
     */
    function saveCustomerAlert(idCustomer, hasAlert, alertMessage, button) {
        // Validar entradas
        if (!idCustomer || isNaN(parseInt(idCustomer))) {
            showNotification('error', 'ID de cliente no válido');
            return;
        }
        
        // Mostrar indicador de carga
        let originalText = '';
        if (button) {
            originalText = button.innerHTML;
            button.innerHTML = '<i class="icon-spinner icon-spin"></i> Guardando...';
            button.disabled = true;
        }
        
        // Ocultar mensajes previos
        hideAllNotifications();
        
        // Configurar la solicitud AJAX
        const xhr = new XMLHttpRequest();
        xhr.open('POST', clientAlertAjaxUrl, true);
        xhr.setRequestHeader('Content-Type', 'application/x-www-form-urlencoded');
        xhr.onreadystatechange = function() {
            if (xhr.readyState === 4) {
                // Restaurar botón
                if (button) {
                    button.innerHTML = originalText;
                    button.disabled = false;
                }
                
                if (xhr.status === 200) {
                    try {
                        const response = JSON.parse(xhr.responseText);
                        if (response.success) {
                            showNotification('success', response.message);
                            
                            // Actualizar la UI
                            updateAlertUI(idCustomer, hasAlert);
                        } else {
                            showNotification('error', response.message || 'Error al guardar la alerta');
                        }
                    } catch (e) {
                        showNotification('error', 'Error al procesar la respuesta del servidor');
                        console.error('Error al parsear respuesta:', e);
                    }
                } else {
                    showNotification('error', 'Error en la comunicación con el servidor: ' + xhr.status);
                    console.error('Error AJAX: ', xhr.status, xhr.statusText);
                }
            }
        };
        
        // Enviar la solicitud
        const data = 'ajax=1' + 
                     '&token=' + encodeURIComponent(csrfToken) +
                     '&id_customer=' + encodeURIComponent(idCustomer) + 
                     '&has_alert=' + encodeURIComponent(hasAlert) + 
                     '&alert_message=' + encodeURIComponent(alertMessage);
        
        xhr.send(data);
    }
    
    /**
     * Actualiza la UI después de guardar una alerta
     * @param {number} idCustomer - ID del cliente
     * @param {number} hasAlert - Estado de la alerta (0/1)
     */
    function updateAlertUI(idCustomer, hasAlert) {
        // Actualizar indicadores visuales
        const statusIndicator = document.querySelector(`.alert-status-indicator[data-customer="${idCustomer}"]`);
        if (statusIndicator) {
            if (parseInt(hasAlert) === 1) {
                statusIndicator.innerHTML = '<span class="badge badge-danger">Alerta Activa</span>';
                statusIndicator.classList.add('active');
            } else {
                statusIndicator.innerHTML = '<span class="badge badge-secondary">Sin Alerta</span>';
                statusIndicator.classList.remove('active');
            }
        }
    }
    
    /**
     * Muestra una notificación al usuario
     * @param {string} type - Tipo de notificación ('success' o 'error')
     * @param {string} message - Mensaje a mostrar
     */
    function showNotification(type, message) {
        const alertClass = (type === 'success') ? 'alert-success' : 'alert-danger';
        const alertIcon = (type === 'success') ? 'icon-check' : 'icon-exclamation-sign';
        
        // Crear el elemento de alerta
        const alertElement = document.createElement('div');
        alertElement.className = `alert ${alertClass} customer-alert-notification`;
        alertElement.innerHTML = `<i class="${alertIcon}"></i> ${message}
                                 <button type="button" class="close" aria-label="Cerrar">
                                   <span aria-hidden="true">&times;</span>
                                 </button>`;
        
        // Añadir el elemento al DOM
        const container = document.querySelector('.clientalert-container') || document.body;
        container.prepend(alertElement);
        
        // Configurar el botón de cierre
        const closeBtn = alertElement.querySelector('.close');
        if (closeBtn) {
            closeBtn.addEventListener('click', function() {
                alertElement.remove();
            });
        }
        
        // Auto-ocultar después de 5 segundos
        setTimeout(function() {
            if (alertElement.parentNode) {
                alertElement.remove();
            }
        }, 5000);
    }
    
    /**
     * Oculta todas las notificaciones existentes
     */
    function hideAllNotifications() {
        const notifications = document.querySelectorAll('.customer-alert-notification');
        notifications.forEach(function(notification) {
            notification.remove();
        });
    }
    
    // Manejadores de eventos para los botones de guardar alerta
    saveAlertButtons.forEach(function(button) {
        button.addEventListener('click', function() {
            const idCustomer = this.dataset.idCustomer;
            const hasAlert = document.querySelector(`input[name="customer_alert_${idCustomer}"]:checked`).value;
            const alertMessage = document.querySelector(`#alert_message_${idCustomer}`).value;
            
            saveCustomerAlert(idCustomer, hasAlert, alertMessage, this);
        });
    });
    
    // Eventos para guardar automáticamente al cambiar el estado
    toggleAlertSwitch.forEach(function(radio) {
        radio.addEventListener('change', function() {
            const match = this.name.match(/customer_alert_(\d+)/);
            if (match && match[1]) {
                const idCustomer = match[1];
                const hasAlert = this.value;
                const messageField = document.querySelector(`#alert_message_${idCustomer}`);
                const alertMessage = messageField ? messageField.value : '';
                
                // Guardar sin pasar el botón (autoguardado)
                saveCustomerAlert(idCustomer, hasAlert, alertMessage, null);
            }
        });
    });
    
    // También podemos tener autoguardado para los mensajes de alerta después de un período de inactividad
    alertMessages.forEach(function(textarea) {
        let typingTimer;
        const doneTypingInterval = 2000; // 2 segundos
        
        textarea.addEventListener('keyup', function() {
            clearTimeout(typingTimer);
            
            const match = this.id.match(/alert_message_(\d+)/);
            if (match && match[1]) {
                const idCustomer = match[1];
                typingTimer = setTimeout(function() {
                    const hasAlert = document.querySelector(`input[name="customer_alert_${idCustomer}"]:checked`).value;
                    saveCustomerAlert(idCustomer, hasAlert, textarea.value, null);
                }, doneTypingInterval);
            }
        });
        
        // Cancelar el temporizador al volver a escribir
        textarea.addEventListener('keydown', function() {
            clearTimeout(typingTimer);
        });
    });
});