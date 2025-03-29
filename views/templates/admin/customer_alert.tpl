<div class="card">
  <div class="card-header">
    <h3 class="card-header-title">
      <i class="icon-bell" style="color: #ff5656;"></i> {l s='Alerta de Cliente' mod='clientalert'}
    </h3>
  </div>
  
  {if $client_alert_saved}
    <div class="alert alert-success">
      <i class="icon-check"></i> {l s='Alerta guardada correctamente' mod='clientalert'}
    </div>
  {/if}
  
  {if $client_alert_error}
    <div class="alert alert-danger">
      <i class="icon-exclamation-sign"></i> {l s='Error al guardar la alerta' mod='clientalert'}
    </div>
  {/if}
  
  <div class="card-body">
    <form method="post" action="{$current_url|escape:'html':'UTF-8'}" class="clientalert-form">
      <div class="form-group row align-items-center">
        <label class="form-control-label col-lg-3 text-right">
          {l s='Marcar cliente con alerta' mod='clientalert'}
        </label>
        <div class="col-lg-9">
          <div class="input-group">
            <span class="ps-switch">
              <input type="radio" name="has_alert" id="has_alert_on" value="1" {if $has_alert}checked="checked"{/if}>
              <label for="has_alert_on">{l s='Sí' mod='clientalert'}</label>
              <input type="radio" name="has_alert" id="has_alert_off" value="0" {if !$has_alert}checked="checked"{/if}>
              <label for="has_alert_off">{l s='No' mod='clientalert'}</label>
              <span class="slide-button"></span>
            </span>
            <div class="alert-status-indicator ml-3 {if $has_alert}active{/if}">
              {if $has_alert}
                <span class="badge badge-danger">{l s='Alerta Activa' mod='clientalert'}</span>
              {else}
                <span class="badge badge-secondary">{l s='Sin Alerta' mod='clientalert'}</span>
              {/if}
            </div>
          </div>
        </div>
      </div>
      
      <div class="form-group row">
        <label class="form-control-label col-lg-3 text-right">
          {l s='Mensaje de alerta' mod='clientalert'}
        </label>
        <div class="col-lg-9">
          <textarea name="alert_message" id="alert_message" class="form-control" rows="3" placeholder="{l s='Escribe aquí el mensaje que aparecerá en los pedidos de este cliente...' mod='clientalert'}">{$alert_message|escape:'html':'UTF-8'}</textarea>
          <small class="form-text text-muted">{l s='Este mensaje aparecerá destacado en los pedidos del cliente' mod='clientalert'}</small>
        </div>
      </div>
      
      {* Mostrar información de riesgo *}
      {if isset($risk_score) && $risk_score > 0}
      <div class="form-group row">
        <label class="form-control-label col-lg-3 text-right">
          {l s='Nivel de riesgo' mod='clientalert'}
        </label>
        <div class="col-lg-9">
          <div class="risk-indicator">
            {if $risk_level == 'alto'}
              <span class="badge badge-danger">{l s='ALTO' mod='clientalert'} ({$risk_score})</span>
            {elseif $risk_level == 'medio'}
              <span class="badge badge-warning">{l s='MEDIO' mod='clientalert'} ({$risk_score})</span>
            {elseif $risk_level == 'bajo'}
              <span class="badge badge-info">{l s='BAJO' mod='clientalert'} ({$risk_score})</span>
            {else}
              <span class="badge badge-secondary">{l s='NINGUNO' mod='clientalert'}</span>
            {/if}
            
            {if !empty($risk_factors)}
              <div class="risk-factors mt-2">
                <small class="text-muted">{l s='Factores detectados:' mod='clientalert'} {$risk_factors|escape:'html':'UTF-8'}</small>
              </div>
            {/if}
          </div>
        </div>
      </div>
      {/if}
      
      <div class="card-footer">
        <div class="d-flex justify-content-end">
          <button type="submit" name="submit_client_alert" class="btn btn-primary">
            <i class="material-icons">save</i> {l s='Guardar' mod='clientalert'}
          </button>
        </div>
      </div>
    </form>
  </div>
</div>

{* Mostrar relaciones con otros clientes *}
{if isset($customer_relations) && !empty($customer_relations)}
<div class="card mt-3">
  <div class="card-header">
    <h3 class="card-header-title">
      <i class="icon-link" style="color: #5bc0de;"></i> {l s='Posibles relaciones con otros clientes' mod='clientalert'}
    </h3>
  </div>
  
  <div class="card-body">
    <div class="row mb-2">
      <div class="col-md-4">
        <select id="relation_type_filter" class="form-control">
          <option value="all">{l s='Todos los tipos' mod='clientalert'}</option>
          <option value="ip_match">{l s='IP compartida' mod='clientalert'}</option>
          <option value="fingerprint_match">{l s='Mismo dispositivo' mod='clientalert'}</option>
          <option value="phone_match">{l s='Teléfono compartido' mod='clientalert'}</option>
          <option value="address_match">{l s='Dirección compartida' mod='clientalert'}</option>
          <option value="name_similarity">{l s='Nombre similar' mod='clientalert'}</option>
        </select>
      </div>
      <div class="col-md-8 text-right">
        <a href="{$link->getAdminLink('AdminModules', true, [], ['configure' => 'clientalert', 'view_relations' => 1, 'id_customer' => $id_customer])}" class="btn btn-primary btn-sm">
          <i class="icon-external-link"></i> {l s='Ver todas las relaciones' mod='clientalert'}
        </a>
      </div>
    </div>
    
    <div class="table-responsive">
      <table class="table">
        <thead>
          <tr>
            <th>{l s='Cliente' mod='clientalert'}</th>
            <th>{l s='Email' mod='clientalert'}</th>
            <th>{l s='Tipo de relación' mod='clientalert'}</th>
            <th>{l s='Confianza' mod='clientalert'}</th>
            <th>{l s='Estado' mod='clientalert'}</th>
            <th>{l s='Acciones' mod='clientalert'}</th>
          </tr>
        </thead>
        <tbody>
          {foreach from=$customer_relations item=relation name=relation_loop}
            {if $smarty.foreach.relation_loop.index < 10}
              <tr class="relation-row" data-relation-type="{$relation.relation_type|escape:'html':'UTF-8'}">
                <td>{$relation.firstname|escape:'html':'UTF-8'} {$relation.lastname|escape:'html':'UTF-8'}</td>
                <td>{$relation.email|escape:'html':'UTF-8'}</td>
                <td>
                  {if $relation.relation_type == 'ip_match'}
                    <span data-toggle="tooltip" title="{l s='Misma dirección IP' mod='clientalert'}">
                      <i class="icon-desktop"></i> {l s='IP compartida' mod='clientalert'}
                    </span>
                  {elseif $relation.relation_type == 'fingerprint_match'}
                    <span data-toggle="tooltip" title="{l s='Mismo dispositivo/navegador' mod='clientalert'}">
                      <i class="icon-laptop"></i> {l s='Mismo dispositivo' mod='clientalert'}
                    </span>
                  {elseif $relation.relation_type == 'phone_match'}
                    <span data-toggle="tooltip" title="{l s='Mismo teléfono de contacto' mod='clientalert'}">
                      <i class="icon-phone"></i> {l s='Teléfono compartido' mod='clientalert'}
                    </span>
                  {elseif $relation.relation_type == 'address_match'}
                    <span data-toggle="tooltip" title="{l s='Misma dirección postal' mod='clientalert'}">
                      <i class="icon-home"></i> {l s='Dirección compartida' mod='clientalert'}
                    </span>
                  {elseif $relation.relation_type == 'name_similarity'}
                    <span data-toggle="tooltip" title="{l s='Nombres similares' mod='clientalert'}">
                      <i class="icon-user"></i> {l s='Nombre similar' mod='clientalert'}
                    </span>
                  {elseif $relation.relation_type == 'email_domain_match'}
                    <span data-toggle="tooltip" title="{l s='Mismo dominio de correo electrónico' mod='clientalert'}">
                      <i class="icon-envelope"></i> {l s='Dominio de email' mod='clientalert'}
                    </span>
					{elseif $relation.relation_type == 'dni_match'}
    <span data-toggle="tooltip" title="{l s='Mismo número de documento de identidad' mod='clientalert'}">
      <i class="icon-credit-card"></i> {l s='DNI idéntico' mod='clientalert'}
    </span>
                  {else}
                    {$relation.relation_type|escape:'html':'UTF-8'}
                  {/if}
                </td>
                <td>
                  <div class="progress">
                    <div class="progress-bar progress-bar-{if $relation.confidence > 80}success{elseif $relation.confidence > 60}info{elseif $relation.confidence > 40}warning{else}danger{/if}" 
                         role="progressbar" 
                         style="width: {$relation.confidence}%" 
                         aria-valuenow="{$relation.confidence}" 
                         aria-valuemin="0" 
                         aria-valuemax="100">
                      {$relation.confidence}%
                    </div>
                  </div>
                </td>
                <td>
                  {if $relation.has_alert}
                    <span class="badge badge-danger">{l s='Con alerta' mod='clientalert'}</span>
                  {else}
                    <span class="badge badge-secondary">{l s='Sin alerta' mod='clientalert'}</span>
                  {/if}
                </td>
                <td>
                  <a href="{$link->getAdminLink('AdminCustomers', true, [], ['id_customer' => $relation.id_related_customer, 'viewcustomer' => 1])}" class="btn btn-sm btn-outline-secondary" target="_blank">
                    <i class="icon-eye"></i> {l s='Ver cliente' mod='clientalert'}
                  </a>
                </td>
              </tr>
            {/if}
          {/foreach}
        </tbody>
      </table>
    </div>
    
    {if $smarty.foreach.relation_loop.total > 10}
      <div class="alert alert-info">
        <i class="icon-info-circle"></i> {l s='Mostrando 10 de' mod='clientalert'} {$smarty.foreach.relation_loop.total} {l s='relaciones. Haga clic en "Ver todas las relaciones" para ver el listado completo.' mod='clientalert'}
      </div>
    {/if}
  </div>
</div>

<script type="text/javascript">
  document.addEventListener('DOMContentLoaded', function() {
    // Filtrar relaciones por tipo
    document.getElementById('relation_type_filter').addEventListener('change', function() {
      var selectedType = this.value;
      var rows = document.querySelectorAll('.relation-row');
      
      rows.forEach(function(row) {
        if (selectedType === 'all' || row.getAttribute('data-relation-type') === selectedType) {
          row.style.display = '';
        } else {
          row.style.display = 'none';
        }
      });
    });
  });
</script>
{/if}

<style type="text/css">
  .clientalert-form .alert-status-indicator.active .badge {
    animation: pulse 2s infinite;
  }
  
  @keyframes pulse {
    0% { opacity: 1; }
    50% { opacity: 0.7; }
    100% { opacity: 1; }
  }
  
  .progress {
    height: 20px;
    margin-bottom: 0;
  }
  
  .risk-indicator .badge {
    font-size: 14px;
    padding: 5px 10px;
  }
</style>