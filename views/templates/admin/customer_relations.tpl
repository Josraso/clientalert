<div class="panel">
  <div class="panel-heading">
    <i class="icon-link"></i> {l s='Relaciones del cliente' mod='clientalert'}: {$relation_customer.name|escape:'html':'UTF-8'}
    <span class="badge badge-info">{l s='ID:' mod='clientalert'} {$relation_customer.id|intval}</span>
    
    <div class="panel-heading-action">
      <a href="{$back_url|escape:'html':'UTF-8'}" class="btn btn-default">
        <i class="icon-arrow-left"></i> {l s='Volver' mod='clientalert'}
      </a>
    </div>
  </div>
  
  <div class="panel-body">
    {if empty($relations)}
      <div class="alert alert-info">
        <p>{l s='No se han detectado relaciones para este cliente.' mod='clientalert'}</p>
      </div>
    {else}
      <div class="form-group">
        <label class="control-label">{l s='Filtrar por tipo de relación:' mod='clientalert'}</label>
        <select id="relation_type_filter" class="form-control col-lg-3">
          <option value="all">{l s='Todas las relaciones' mod='clientalert'}</option>
          <option value="ip_match">{l s='IP compartida' mod='clientalert'}</option>
          <option value="fingerprint_match">{l s='Mismo dispositivo' mod='clientalert'}</option>
          <option value="phone_match">{l s='Teléfono compartido' mod='clientalert'}</option>
          <option value="address_match">{l s='Dirección compartida' mod='clientalert'}</option>
          <option value="name_similarity">{l s='Nombre similar' mod='clientalert'}</option>
          <option value="email_domain_match">{l s='Dominio de email' mod='clientalert'}</option>
        </select>
      </div>

      <div class="table-responsive">
        <table class="table table-striped" id="relations_table">
          <thead>
            <tr>
              <th>{l s='ID' mod='clientalert'}</th>
              <th>{l s='Cliente' mod='clientalert'}</th>
              <th>{l s='Email' mod='clientalert'}</th>
              <th>{l s='Tipo de relación' mod='clientalert'}</th>
              <th>{l s='Confianza' mod='clientalert'}</th>
              <th>{l s='Estado' mod='clientalert'}</th>
              <th>{l s='Acciones' mod='clientalert'}</th>
            </tr>
          </thead>
          <tbody>
            {foreach from=$relations item=relation name=relations_loop}
              {if $smarty.foreach.relations_loop.index < 50}
                <tr class="relation-row" data-relation-type="{$relation.relation_type|escape:'html':'UTF-8'}">
                  <td>{$relation.id_related_customer|intval}</td>
                  <td>{$relation.firstname|escape:'html':'UTF-8'} {$relation.lastname|escape:'html':'UTF-8'}</td>
                  <td>{$relation.email|escape:'html':'UTF-8'}</td>
                  <td>
                    {if $relation.relation_type == 'ip_match'}
                      <span title="{l s='Misma dirección IP' mod='clientalert'}">
                        <i class="icon-desktop"></i> {l s='IP compartida' mod='clientalert'}
                      </span>
                    {elseif $relation.relation_type == 'fingerprint_match'}
                      <span title="{l s='Mismo dispositivo/navegador' mod='clientalert'}">
                        <i class="icon-laptop"></i> {l s='Mismo dispositivo' mod='clientalert'}
                      </span>
                    {elseif $relation.relation_type == 'phone_match'}
                      <span title="{l s='Mismo teléfono de contacto' mod='clientalert'}">
                        <i class="icon-phone"></i> {l s='Teléfono compartido' mod='clientalert'}
                      </span>
                    {elseif $relation.relation_type == 'address_match'}
                      <span title="{l s='Misma dirección postal' mod='clientalert'}">
                        <i class="icon-home"></i> {l s='Dirección compartida' mod='clientalert'}
                      </span>
                    {elseif $relation.relation_type == 'name_similarity'}
                      <span title="{l s='Nombres similares' mod='clientalert'}">
                        <i class="icon-user"></i> {l s='Nombre similar' mod='clientalert'}
                      </span>
                    {elseif $relation.relation_type == 'email_domain_match'}
                      <span title="{l s='Mismo dominio de correo electrónico' mod='clientalert'}">
                        <i class="icon-envelope"></i> {l s='Dominio de email' mod='clientalert'}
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
                    <div class="btn-group">
                      <a href="{$link->getAdminLink('AdminCustomers', true, [], ['id_customer' => $relation.id_related_customer, 'viewcustomer' => 1])}" class="btn btn-default btn-sm" title="{l s='Ver cliente' mod='clientalert'}" target="_blank">
                        <i class="icon-eye"></i>
                      </a>
                      {if !$relation.has_alert}
                        <a href="{$current_url|escape:'html':'UTF-8'}&activate_alert=1&id_customer={$relation.id_related_customer|intval}" class="btn btn-warning btn-sm" title="{l s='Crear alerta' mod='clientalert'}">
                          <i class="icon-bell"></i>
                        </a>
                      {/if}
                    </div>
                  </td>
                </tr>
              {/if}
            {/foreach}
          </tbody>
        </table>
      </div>
      
      {if $smarty.foreach.relations_loop.total > 50}
        <div class="alert alert-warning">
          <p>{l s='Se muestran solo los primeros 50 resultados de un total de' mod='clientalert'} {$smarty.foreach.relations_loop.total}. {l s='Utilice los filtros para refinar la búsqueda.' mod='clientalert'}</p>
        </div>
      {/if}
      
      <div class="panel-footer">
        <a href="{$back_url|escape:'html':'UTF-8'}" class="btn btn-default">
          <i class="icon-arrow-left"></i> {l s='Volver' mod='clientalert'}
        </a>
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