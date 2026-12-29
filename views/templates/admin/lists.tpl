<div class="panel">
  <div class="panel-heading"><i class="icon-warning"></i> {l s='Pedidos por revisar' mod='clientalert'} <span class="badge">{$ca_pending|count}</span></div>
  {if $ca_pending}
    <table class="table">
      <thead><tr>
        <th>{l s='Pedido' mod='clientalert'}</th><th>{l s='Fecha' mod='clientalert'}</th><th>{l s='Cliente' mod='clientalert'}</th><th>{l s='Por qué' mod='clientalert'}</th><th></th>
      </tr></thead>
      <tbody>
        {foreach $ca_pending as $row}
          <tr>
            <td>{$row.id_order|escape:'html':'UTF-8'} ({$row.reference|escape:'html':'UTF-8'})</td>
            <td>{$row.date|escape:'html':'UTF-8'}</td>
            <td>{$row.customer_name|escape:'html':'UTF-8'}<br>{$row.email|escape:'html':'UTF-8'}</td>
            <td>{foreach $row.lines as $line}{$line.text|escape:'html':'UTF-8'}<br>{/foreach}</td>
            <td class="text-right"><a class="btn btn-default" href="{$row.url|escape:'html':'UTF-8'}">{l s='Revisar' mod='clientalert'}</a></td>
          </tr>
        {/foreach}
      </tbody>
    </table>
  {else}
    <p>{l s='No hay ningún pedido pendiente de revisar.' mod='clientalert'}</p>
  {/if}
</div>
<div class="panel">
  <div class="panel-heading"><i class="icon-user"></i> {l s='Clientes marcados' mod='clientalert'} <span class="badge">{$ca_marked|count}</span></div>
  {if $ca_marked}
    <table class="table">
      <thead><tr>
        <th>{l s='Cliente' mod='clientalert'}</th><th>{l s='Motivo' mod='clientalert'}</th><th>{l s='Nota' mod='clientalert'}</th><th>{l s='Último cambio' mod='clientalert'}</th><th></th>
      </tr></thead>
      <tbody>
        {foreach $ca_marked as $row}
          <tr>
            <td>{$row.customer_name|escape:'html':'UTF-8'}<br>{$row.email|escape:'html':'UTF-8'}</td>
            <td>{$row.reason_label|escape:'html':'UTF-8'}</td>
            <td>{$row.alert_message|escape:'html':'UTF-8'}</td>
            <td>{$row.date|escape:'html':'UTF-8'}{if $row.employee_name}<br>{$row.employee_name|escape:'html':'UTF-8'}{/if}</td>
            <td class="text-right"><a class="btn btn-default" href="{$row.url|escape:'html':'UTF-8'}">{l s='Abrir ficha' mod='clientalert'}</a></td>
          </tr>
        {/foreach}
      </tbody>
    </table>
  {else}
    <p>{l s='No hay clientes marcados. Se marcan desde la ficha del cliente o desde un pedido con aviso.' mod='clientalert'}</p>
  {/if}
</div>
