<div class="alert alert-danger customer-alert-block" id="clientalert-warning">
  <div class="alert-icon">
    <i class="material-icons">warning</i>
  </div>
  <div class="alert-content">
    {if $is_related_alert}
      <h4>{l s='¡ATENCIÓN! Este cliente podría estar relacionado con clientes problemáticos' mod='clientalert'}</h4>
      <p>
        <strong>{$customer_name|escape:'html':'UTF-8'}</strong>
        {if $alert_message} - {$alert_message|escape:'html':'UTF-8'}{/if}
      </p>
      
      {if !empty($related_alerts)}
        <div class="related-alerts mt-2">
          <button class="btn btn-sm btn-outline-danger toggle-relations">
            <i class="material-icons">expand_more</i> {l s='Ver clientes relacionados' mod='clientalert'}
          </button>
          
          <div class="relations-list mt-2" style="display: none;">
            <table class="table table-sm table-striped">
              <thead>
                <tr>
                  <th>{l s='Cliente' mod='clientalert'}</th>
                  <th>{l s='Tipo de relación' mod='clientalert'}</th>
                  <th>{l s='Mensaje de alerta' mod='clientalert'}</th>
                  <th>{l s='Acciones' mod='clientalert'}</th>
                </tr>
              </thead>
              <tbody>
                {foreach $related_alerts as $related name=related_loop}
                  {if $smarty.foreach.related_loop.index < 5}
                    <tr>
                      <td>
                        <strong>{$related.firstname|escape:'html':'UTF-8'} {$related.lastname|escape:'html':'UTF-8'}</strong>
                      </td>
                      <td>
                        {if $related.relation_type == 'ip_match'}
                          <i class="material-icons small">computer</i> {l s='IP compartida' mod='clientalert'}
                        {elseif $related.relation_type == 'fingerprint_match'}
                          <i class="material-icons small">phonelink</i> {l s='Mismo dispositivo' mod='clientalert'}
                        {elseif $related.relation_type == 'phone_match'}
                          <i class="material-icons small">phone</i> {l s='Teléfono compartido' mod='clientalert'}
                        {elseif $related.relation_type == 'address_match'}
                          <i class="material-icons small">home</i> {l s='Dirección compartida' mod='clientalert'}
                        {elseif $related.relation_type == 'name_similarity'}
                          <i class="material-icons small">person</i> {l s='Nombre similar' mod='clientalert'}
                        {elseif $related.relation_type == 'email_domain_match'}
                          <i class="material-icons small">email</i> {l s='Dominio de email' mod='clientalert'}
						  {elseif $related.relation_type == 'dni_match'}
    <i class="material-icons small">credit_card</i> {l s='DNI idéntico' mod='clientalert'}
                        {else}
                          {$related.relation_type|escape:'html':'UTF-8'}
						  
                        {/if}
                        <span class="badge badge-secondary">{$related.confidence|intval}%</span>
                      </td>
                      <td>{$related.alert_message|escape:'html':'UTF-8'}</td>
                      <td>
                        <a href="{$link->getAdminLink('AdminCustomers', true, [], ['id_customer' => $related.id_related_customer, 'viewcustomer' => 1])}" class="btn btn-sm btn-outline-secondary" target="_blank">
                          <i class="material-icons small">visibility</i>
                        </a>
                      </td>
                    </tr>
                  {/if}
                {/foreach}
              </tbody>
            </table>
            
            {if $smarty.foreach.related_loop.total > 5}
              <div class="text-center mt-2">
                <a href="{$link->getAdminLink('AdminModules', true, [], ['configure' => 'clientalert', 'view_relations' => 1, 'id_customer' => $customer_id])}" class="btn btn-sm btn-outline-info" target="_blank">
                  {l s='Ver todas las' mod='clientalert'} {$smarty.foreach.related_loop.total} {l s='relaciones' mod='clientalert'}
                </a>
              </div>
            {/if}
          </div>
        </div>
      {/if}
    {else}
      <h4>{l s='¡ATENCIÓN! Este cliente tiene una alerta activa' mod='clientalert'}</h4>
      <p>
        <strong>{$customer_name|escape:'html':'UTF-8'}</strong>
        {if $alert_message} - {$alert_message|escape:'html':'UTF-8'}{/if}
      </p>
      
      {if isset($risk_level) && $risk_level}
        <div class="risk-level mt-2">
          <span class="badge badge-{if $risk_level == 'alto'}danger{elseif $risk_level == 'medio'}warning{elseif $risk_level == 'bajo'}info{else}secondary{/if}">
            {l s='Nivel de riesgo:' mod='clientalert'} {$risk_level|upper|escape:'html':'UTF-8'} ({$risk_score|intval})
          </span>
        </div>
      {/if}
    {/if}
  </div>
</div>

<script type="text/javascript">
  // Toggle para mostrar/ocultar clientes relacionados
  document.querySelector('.toggle-relations')?.addEventListener('click', function() {
    const relationsList = document.querySelector('.relations-list');
    const icon = this.querySelector('i.material-icons');
    
    if (relationsList.style.display === 'none') {
      relationsList.style.display = 'block';
      icon.textContent = 'expand_less';
    } else {
      relationsList.style.display = 'none';
      icon.textContent = 'expand_more';
    }
  });
</script>

<style type="text/css">
  #clientalert-warning {
    display: flex;
    align-items: flex-start;
    background-color: #f8d7da;
    border-left: 5px solid #dc3545;
    color: #721c24;
    padding: 15px;
    margin: 15px 0;
    border-radius: 0;
    box-shadow: 0 2px 10px rgba(0,0,0,0.1);
  }
  
  #clientalert-warning .alert-icon {
    font-size: 24px;
    margin-right: 15px;
    color: #dc3545;
  }
  
  #clientalert-warning .alert-icon i {
    font-size: 36px;
  }
  
  #clientalert-warning .alert-content {
    flex: 1;
  }
  
  #clientalert-warning h4 {
    margin-top: 0;
    color: #dc3545;
    font-weight: bold;
    font-size: 18px;
    margin-bottom: 5px;
  }
  
  #clientalert-warning p {
    font-size: 14px;
    margin-bottom: 0;
  }
  
  #clientalert-warning .related-alerts {
    border-top: 1px solid #f1b0b7;
    padding-top: 10px;
    margin-top: 10px;
  }
  
  #clientalert-warning .relations-list {
    background-color: rgba(255, 255, 255, 0.7);
    border-radius: 4px;
    padding: 10px;
  }
  
  #clientalert-warning .table {
    margin-bottom: 0;
  }
  
  #clientalert-warning .material-icons.small {
    font-size: 16px;
    vertical-align: middle;
  }
  
  /* Animación de entrada */
  @keyframes alertFadeIn {
    from { opacity: 0; transform: translateY(-20px); }
    to { opacity: 1; transform: translateY(0); }
  }
  
  #clientalert-warning {
    animation: alertFadeIn 0.5s ease-out;
  }
</style>