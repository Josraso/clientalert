{**
 * 2023-2025 Nombre de tu empresa
 *
 * NOTICE OF LICENSE
 *
 * Este archivo fuente está sujeto a la licencia que se adjunta con este paquete.
 * No se puede modificar, copiar o distribuir el código fuente.
 *
 * @author    Tu Nombre
 * @copyright 2023-2025 Tu empresa
 * @license   Licencia comercial
 *}

<div class="panel" id="clientalert-panel">
  <div class="panel-heading">
    <i class="icon-bell"></i> {l s='Alerta de Cliente' mod='clientalert'}
  </div>
  <div class="form-wrapper">
    <form id="clientalert-form">
      <input type="hidden" name="client_alert_customer_id" value="{$client_alert_customer_id|intval}" />
      <input type="hidden" name="client_alert_token" value="{$client_alert_token|escape:'html':'UTF-8'}" />
      
      <div class="form-group">
        <label class="control-label col-lg-3">
          {l s='Activar alerta para este cliente' mod='clientalert'}
        </label>
        <div class="col-lg-9">
          <span class="switch prestashop-switch fixed-width-lg">
            <input type="radio" name="client_alert_status" id="client_alert_status_on" value="1" {if $client_alert_status}checked="checked"{/if}>
            <label for="client_alert_status_on">{l s='Sí' mod='clientalert'}</label>
            <input type="radio" name="client_alert_status" id="client_alert_status_off" value="0" {if !$client_alert_status}checked="checked"{/if}>
            <label for="client_alert_status_off">{l s='No' mod='clientalert'}</label>
            <a class="slide-button btn"></a>
          </span>
        </div>
      </div>
      
      <div class="form-group">
        <label class="control-label col-lg-3">
          {l s='Mensaje de alerta' mod='clientalert'}
        </label>
        <div class="col-lg-9">
          <textarea name="client_alert_message" id="client_alert_message" class="form-control" rows="3">{$client_alert_message|escape:'html':'UTF-8'}</textarea>
          <p class="help-block">{l s='Este mensaje se mostrará en la página de pedidos del cliente' mod='clientalert'}</p>
        </div>
      </div>
      
      <div class="panel-footer">
        <button type="button" id="clientalert-save-btn" class="btn btn-default pull-right">
          <i class="process-icon-save"></i> {l s='Guardar' mod='clientalert'}
        </button>
      </div>
    </form>
  </div>
  
  <div id="clientalert-notification" class="alert" style="display:none; margin-top: 15px;">
    <button type="button" class="close" data-dismiss="alert">×</button>
    <span id="clientalert-notification-msg"></span>
  </div>
</div>

<script>
  // Asegurarse de que estas variables estén disponibles para el JS
  var clientAlertAjaxUrl = '{$client_alert_ajax_url|escape:'javascript':'UTF-8'}';
  var clientAlertCustomerId = {$client_alert_customer_id|intval};
  var clientAlertToken = '{$client_alert_token|escape:'javascript':'UTF-8'}';
</script>
