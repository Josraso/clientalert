{assign var='ca_state' value='none'}
{if $ca_note && $ca_note.has_alert}{assign var='ca_state' value='marked'}{elseif $ca_note && $ca_note.trusted}{assign var='ca_state' value='trusted'}{/if}
<div class="col-lg-12">
  {$ca_message nofilter}
  <div class="card panel">
    <h3 class="card-header panel-heading">{l s='Alerta de cliente' mod='clientalert'}</h3>
    <div class="card-body">
      <form method="post" action="{$ca_action|escape:'html':'UTF-8'}">
        <fieldset{if !$ca_can_edit} disabled{/if}>
          <div class="form-group">
            <label for="clientalert_state">{l s='Estado' mod='clientalert'}</label>
            <select name="clientalert_state" id="clientalert_state" class="form-control custom-select">
              <option value="none"{if $ca_state == 'none'} selected{/if}>{l s='Normal' mod='clientalert'}</option>
              <option value="marked"{if $ca_state == 'marked'} selected{/if}>{l s='Marcado: avisar en sus pedidos' mod='clientalert'}</option>
              <option value="trusted"{if $ca_state == 'trusted'} selected{/if}>{l s='De confianza: sin avisos automáticos' mod='clientalert'}</option>
            </select>
          </div>
          <div class="form-group">
            <label for="clientalert_reason">{l s='Motivo' mod='clientalert'}</label>
            <select name="clientalert_reason" id="clientalert_reason" class="form-control custom-select">
              {foreach $ca_reasons as $code => $label}
                <option value="{$code|escape:'html':'UTF-8'}"{if $ca_note && $ca_note.reason == $code} selected{/if}>{$label|escape:'html':'UTF-8'}</option>
              {/foreach}
            </select>
          </div>
          <div class="form-group">
            <label for="clientalert_message">{l s='Nota' mod='clientalert'}</label>
            <textarea name="clientalert_message" id="clientalert_message" class="form-control" rows="3" maxlength="1000">{if $ca_note}{$ca_note.alert_message|escape:'html':'UTF-8'}{/if}</textarea>
            <small class="form-text text-muted help-block">{l s='Se ve en el panel, en los pedidos del cliente. El cliente no la ve.' mod='clientalert'}</small>
          </div>
          {if $ca_note}
            <p class="text-muted">{l s='Último cambio:' mod='clientalert'} {$ca_note.date|escape:'html':'UTF-8'}{if $ca_note.employee_name}, {$ca_note.employee_name|escape:'html':'UTF-8'}{/if}</p>
          {/if}
          {if $ca_can_edit}<button type="submit" name="clientalert_save" value="1" class="btn btn-primary">{l s='Guardar' mod='clientalert'}</button>{/if}
        </fieldset>
      </form>
    </div>
  </div>
</div>
