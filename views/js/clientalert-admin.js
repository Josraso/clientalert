/**
 * JavaScript para la página de administración del módulo ClientAlert
 */

$(document).ready(function() {
  // Manejar el checkbox "seleccionar todo"
  $('#clientalert_select_all').change(function() {
    var isChecked = $(this).prop('checked');
    $('.clientalert_select_item').prop('checked', isChecked);
  });
  
  // Actualizar el checkbox "seleccionar todo" cuando se cambian los individuales
  $('.clientalert_select_item').change(function() {
    var allChecked = $('.clientalert_select_item:checked').length === $('.clientalert_select_item').length;
    $('#clientalert_select_all').prop('checked', allChecked);
  });
  
  // Manejar las acciones masivas
  $('.clientalert-bulk-action').click(function(e) {
    e.preventDefault();
    
    var action = $(this).data('action');
    var selectedCount = $('.clientalert_select_item:checked').length;
    
    if (selectedCount === 0) {
      alert('Por favor, selecciona al menos un cliente.');
      return;
    }
    
    var confirmMessage = '';
    
    switch (action) {
      case 'enable':
        confirmMessage = '¿Activar las alertas para los ' + selectedCount + ' clientes seleccionados?';
        break;
      case 'disable':
        confirmMessage = '¿Desactivar las alertas para los ' + selectedCount + ' clientes seleccionados?';
        break;
      case 'delete':
        confirmMessage = '¿Eliminar las alertas para los ' + selectedCount + ' clientes seleccionados?\nEsta acción no se puede deshacer.';
        break;
    }
    
    if (confirm(confirmMessage)) {
      $('#clientalert_bulk_action').val(action);
      $('#clientalert_bulk_form').submit();
    }
  });
  
  // Manejar el botón para añadir alertas desde la búsqueda
  $('.add-client-alert').click(function() {
    var customerId = $(this).data('customer-id');
    var customerName = $(this).data('customer-name');
    
    $('#add_customer_id').val(customerId);
    $('#modal-customer-name').text(customerName);
    $('#add-alert-modal').modal('show');
  });

  // Manejar filtros en la tabla de alertas
  $('#filter_risk_level').change(function() {
    var selectedLevel = $(this).val();
    
    if (selectedLevel === 'all') {
      $('.alert-item').show();
    } else {
      $('.alert-item').hide();
      $('.alert-item[data-risk-level="' + selectedLevel + '"]').show();
    }
  });

  // Inicializar tooltips
  if (typeof $.fn.tooltip !== 'undefined') {
    $('[data-toggle="tooltip"]').tooltip();
  }

  // Manejar el botón para ver relaciones de cliente
  $('.view-relations-btn').click(function() {
    var customerId = $(this).data('customer-id');
    $('#customer-relations-' + customerId).slideToggle();
  });

  // Manejar el botón para detectar relaciones
  $('#detect-relations-btn').click(function() {
    if (confirm('¿Iniciar análisis para detectar relaciones entre clientes?\nEsto puede tardar unos minutos dependiendo del número de clientes.')) {
      $('#detect-relations-form').submit();
    }
  });

  // Mostrar/ocultar detalles de clientes relacionados
  $('.toggle-relation-details').click(function() {
    $(this).next('.relation-details').slideToggle();
    $(this).find('i').toggleClass('icon-plus icon-minus');
  });

  // IMPORTANTE: Manejo mejorado de pestañas
  $('.nav-link').click(function(e) {
    e.preventDefault();
    
    // Desactivar todas las pestañas y paneles
    $('.nav-link').removeClass('active');
    $('.tab-pane').removeClass('active').hide();
    
    // Activar la pestaña seleccionada
    $(this).addClass('active');
    var target = $(this).attr('href');
    $(target).addClass('active').show();
    
    // Guardar la pestaña activa en los formularios
    var id = target.substr(1);
    $('form').each(function() {
      var hiddenInput = $(this).find('input[name="current_tab"]');
      if (hiddenInput.length) {
        hiddenInput.val(id);
      } else {
        $(this).append('<input type="hidden" name="current_tab" value="' + id + '">');
      }
    });
  });

  // Activar la primera pestaña al cargar, a menos que haya una en la URL
  function activateInitialTab() {
    var activeTab = 'tab-alerts'; // Pestaña por defecto
    
    // Verificar si hay un parámetro current_tab en la URL
    const urlParams = new URLSearchParams(window.location.search);
    const tabParam = urlParams.get('current_tab');
    
    if (tabParam) {
      activeTab = tabParam;
    }
    
    // Activar la pestaña correspondiente
    $('.nav-link[href="#' + activeTab + '"]').trigger('click');
  }
  
  // Llamar a la función para activar la pestaña inicial
  activateInitialTab();
});