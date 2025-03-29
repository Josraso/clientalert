/**
 * JavaScript para el módulo de estadísticas de ClientAlert
 */

document.addEventListener('DOMContentLoaded', function() {
    // Selector de períodos para los gráficos
    const periodSelectors = document.querySelectorAll('.period-selector');
    
    // Funcionalidad para cambiar período
    periodSelectors.forEach(function(selector) {
        selector.addEventListener('change', function() {
            const chartId = this.dataset.chart;
            const period = this.value;
            
            fetchChartData(chartId, period);
        });
    });
    
    /**
     * Obtiene datos para un gráfico mediante AJAX
     * @param {string} chartId - ID del gráfico a actualizar
     * @param {string} period - Período seleccionado
     */
    function fetchChartData(chartId, period) {
        // Mostrar indicador de carga
        const chartContainer = document.getElementById(chartId + 'Container');
        if (chartContainer) {
            chartContainer.classList.add('loading');
        }
        
        // Realizar petición AJAX
        fetch(clientAlertAjaxUrl + '&action=get_chart_data&chart=' + chartId + '&period=' + period + '&token=' + clientAlertToken, {
            method: 'GET',
            headers: {
                'X-Requested-With': 'XMLHttpRequest'
            }
        })
        .then(response => {
            if (!response.ok) {
                throw new Error('Error en la respuesta: ' + response.status);
            }
            return response.json();
        })
        .then(data => {
            if (data.success) {
                updateChart(chartId, data.chartData);
            } else {
                console.error('Error al obtener datos del gráfico:', data.message);
            }
        })
        .catch(error => {
            console.error('Error AJAX:', error);
        })
        .finally(() => {
            // Quitar indicador de carga
            if (chartContainer) {
                chartContainer.classList.remove('loading');
            }
        });
    }
    
    /**
     * Actualiza un gráfico con nuevos datos
     * @param {string} chartId - ID del gráfico
     * @param {object} chartData - Datos para el gráfico
     */
    function updateChart(chartId, chartData) {
        const chart = window.clientAlertCharts[chartId];
        
        if (!chart) {
            console.error('Gráfico no encontrado:', chartId);
            return;
        }
        
        // Actualizar datos del gráfico
        chart.data.labels = chartData.labels;
        
        // Actualizar datasets
        chartData.datasets.forEach((dataset, index) => {
            if (chart.data.datasets[index]) {
                Object.keys(dataset).forEach(key => {
                    chart.data.datasets[index][key] = dataset[key];
                });
            }
        });
        
        // Actualizar el gráfico
        chart.update();
    }
    
    // Exportación de datos
    const exportButtons = document.querySelectorAll('.export-data');
    
    exportButtons.forEach(function(button) {
        button.addEventListener('click', function(e) {
            e.preventDefault();
            
            const format = this.dataset.format;
            const dataType = this.dataset.type;
            
            window.location.href = clientAlertAjaxUrl + '&action=export_data&format=' + format + '&type=' + dataType + '&token=' + clientAlertToken;
        });
    });
    
    // Filtros de datos
    const dataFilters = document.querySelectorAll('.data-filter');
    
    dataFilters.forEach(function(filter) {
        filter.addEventListener('change', function() {
            const target = this.dataset.target;
            const value = this.value;
            
            // Filtrar elementos
            const items = document.querySelectorAll(target);
            
            items.forEach(function(item) {
                if (value === 'all' || item.dataset.category === value) {
                    item.style.display = '';
                } else {
                    item.style.display = 'none';
                }
            });
        });
    });
    
    // Inicializar tooltips
    if (typeof $.fn.tooltip !== 'undefined') {
        $('[data-toggle="tooltip"]').tooltip();
    }
    
    // Actualizar datos en tiempo real
    const refreshButtons = document.querySelectorAll('.refresh-data');
    
    refreshButtons.forEach(function(button) {
        button.addEventListener('click', function() {
            const dataType = this.dataset.type;
            const container = document.getElementById(dataType + 'Container');
            
            if (container) {
                container.classList.add('loading');
                
                fetch(clientAlertAjaxUrl + '&action=refresh_data&type=' + dataType + '&token=' + clientAlertToken, {
                    method: 'GET',
                    headers: {
                        'X-Requested-With': 'XMLHttpRequest'
                    }
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        // Recargar la página para mostrar datos actualizados
                        window.location.reload();
                    } else {
                        showNotification('error', data.message || 'Error al actualizar datos');
                    }
                })
                .catch(error => {
                    console.error('Error AJAX:', error);
                    showNotification('error', 'Error de comunicación con el servidor');
                })
                .finally(() => {
                    container.classList.remove('loading');
                });
            }
        });
    });
    
    /**
     * Muestra una notificación
     * @param {string} type - Tipo de notificación ('success' o 'error')
     * @param {string} message - Mensaje a mostrar
     */
    function showNotification(type, message) {
        const alertClass = type === 'success' ? 'alert-success' : 'alert-danger';
        const notificationContainer = document.getElementById('notificationsContainer') || document.body;
        
        const notification = document.createElement('div');
        notification.className = `alert ${alertClass} fade show`;
        notification.innerHTML = `
            ${message}
            <button type="button" class="close" data-dismiss="alert">&times;</button>
        `;
        
        notificationContainer.appendChild(notification);
        
        setTimeout(() => {
            notification.remove();
        }, 5000);
    }
});