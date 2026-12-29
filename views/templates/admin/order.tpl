{$ca_message nofilter}
{if $ca_note}
  <div class="alert {if $ca_note.reason == 'especial'}alert-info{else}alert-danger{/if}" role="alert">
    <p><strong>{l s='Cliente marcado' mod='clientalert'}: {$ca_note.reason_label|escape:'html':'UTF-8'}</strong></p>
    {if $ca_note.alert_message}<p>{$ca_note.alert_message|escape:'html':'UTF-8'|nl2br nofilter}</p>{/if}
    <p>
      {$ca_note.date|escape:'html':'UTF-8'}{if $ca_note.employee_name}, {$ca_note.employee_name|escape:'html':'UTF-8'}{/if}.
      <a href="{$ca_note.url|escape:'html':'UTF-8'}">{l s='Ver o cambiar la nota' mod='clientalert'}</a>
    </p>
  </div>
{/if}
{if $ca_alert}
  <div class="alert {if $ca_alert.status == 0}alert-warning{elseif $ca_alert.status == 1}alert-success{else}alert-danger{/if}" role="alert">
    <p><strong>
      {if $ca_alert.status == 0}{l s='Revisa este pedido antes de enviarlo' mod='clientalert'}
      {elseif $ca_alert.status == 1}{l s='Pedido revisado: todo correcto' mod='clientalert'}
      {else}{l s='Pedido marcado como problema' mod='clientalert'}{/if}
    </strong></p>
    <ul>
      {foreach $ca_alert.lines as $line}
        <li>{$line.text|escape:'html':'UTF-8'}{if $line.url} <a href="{$line.url|escape:'html':'UTF-8'}">{l s='Ver cliente' mod='clientalert'}</a>{/if}</li>
      {/foreach}
    </ul>
    {if $ca_alert.status != 0}
      <p>{$ca_alert.date|escape:'html':'UTF-8'}{if $ca_alert.employee_name}, {$ca_alert.employee_name|escape:'html':'UTF-8'}{/if}</p>
    {elseif $ca_can_edit}
      <form method="post" action="{$ca_action|escape:'html':'UTF-8'}">
        <button type="submit" name="clientalert_order" value="ok" class="btn btn-primary">{l s='Está todo bien' mod='clientalert'}</button>
        <button type="submit" name="clientalert_order" value="trust" class="btn btn-default btn-outline-secondary">{l s='Está bien y no avisar más de este cliente' mod='clientalert'}</button>
        <button type="submit" name="clientalert_order" value="mark" class="btn btn-danger">{l s='Es un problema: marcar al cliente' mod='clientalert'}</button>
      </form>
    {/if}
  </div>
{/if}
