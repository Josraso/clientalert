/**
 * Gestión de alertas de clientes
 */
$(document).ready(function() {
  // Maneja el botón de guardar la alerta del cliente
  $('.save-customer-alert').on('click', function() {
    var idCustomer = $(this).data('id-customer');
    var hasAlert = $('input[name="customer_alert_' + idCustomer + '"]:checked').val();
    var alertMessage = $('#alert_message_' + idCustomer).val();
    
    // Ocultar mensajes previos
    $('#alert-success-' + idCustomer).addClass('hidden');
    $('#alert-error-' + idCustomer).addClass('hidden');
    
    // Mostrar indicador de carga
    var saveBtn = $(this);
    var originalText = saveBtn.html();
    saveBtn.html('<i class="icon-spinner icon-spin"></i> Guardando...');
    saveBtn.prop('disabled', true);
    
    $.ajax({
      url: client_alert_ajax_url,
      type: 'POST',
      dataType: 'json',
      data: {
        ajax: 1,
        action: 'toggleAlert',
        id_customer: idCustomer,
        has_alert: hasAlert,
        alert_message: alertMessage
      },
      success: function(response) {
        // Restaurar botón
        saveBtn.html(originalText);
        saveBtn.prop('disabled', false);
        
        if (response.success) {
          $('#alert-success-' + idCustomer).removeClass('hidden');
          setTimeout(function() {
            $('#alert-success-' + idCustomer).addClass('hidden');
          }, 3000);
        } else {
          $('#alert-error-' + idCustomer).removeClass('hidden');
        }
      },
      error: function(xhr, status, error) {
        // Restaurar botón
        saveBtn.html(originalText);
        saveBtn.prop('disabled', false);
        
        // Mostrar error
        $('#alert-error-' + idCustomer).removeClass('hidden');
        console.error('Error AJAX:', error);
      }
    });
  });
});
