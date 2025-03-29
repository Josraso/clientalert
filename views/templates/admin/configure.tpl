{*
* Plantilla para la página de configuración del módulo ClientAlert mejorado
*}

<div class="bootstrap">
  <div class="page-head">
    <h2><i class="icon-bell"></i> {l s='Gestión de Alertas de Cliente' mod='clientalert'}</h2>
    <p class="lead">{l s='Gestiona todas las alertas de clientes desde un solo lugar y detecta posibles relaciones entre ellos.' mod='clientalert'}</p>
  </div>
  
  {* Pestañas de navegación *}
  <ul class="nav nav-tabs" id="clientalert-tabs">
    <li class="nav-item">
      <a href="#tab-alerts" class="nav-link tab-link active" data-toggle="tab">{l s='Clientes con alertas' mod='clientalert'}</a>
    </li>
    <li class="nav-item">
      <a href="#tab-risk" class="nav-link tab-link" data-toggle="tab">{l s='Panel de riesgo' mod='clientalert'}</a>
    </li>
    <li class="nav-item">
      <a href="#tab-search" class="nav-link tab-link" data-toggle="tab">{l s='Buscar clientes' mod='clientalert'}</a>
    </li>
    <li class="nav-item">
      <a href="#tab-tools" class="nav-link tab-link" data-toggle="tab">{l s='Herramientas' mod='clientalert'}</a>
    </li>
    <li class="nav-item">
      <a href="#tab-stats" class="nav-link tab-link" data-toggle="tab">{l s='Estadísticas' mod='clientalert'}</a>
    </li>
  </ul>
  
  <div class="tab-content">
    {* Pestaña 1: Clientes con alertas *}
    <div id="tab-alerts" class="tab-pane active">
      {if empty($alerts.items)}
        <div class="alert alert-info">
          <p>{l s='No hay clientes con alertas actualmente.' mod='clientalert'}</p>
        </div>
      {else}
        <div class="panel">
          <div class="panel-heading">
            <i class="icon-list"></i> {l s='Listado de clientes con alertas' mod='clientalert'}
            
            <div class="pull-right">
              <div class="form-inline">
                <div class="form-group">
                  <label class="control-label">{l s='Filtrar por riesgo:' mod='clientalert'}</label>
                  <select id="filter_risk_level" class="form-control">
                    <option value="all">{l s='Todos' mod='clientalert'}</option>
                    <option value="alto">{l s='Alto' mod='clientalert'}</option>
                    <option value="medio">{l s='Medio' mod='clientalert'}</option>
                    <option value="bajo">{l s='Bajo' mod='clientalert'}</option>
                    <option value="">{l s='Sin evaluar' mod='clientalert'}</option>
                  </select>
                </div>
              </div>
            </div>
          </div>
          
          <form method="post" action="{$current_url|escape:'html':'UTF-8'}" id="clientalert_bulk_form">
            <input type="hidden" name="current_tab" value="{if isset($smarty.post.current_tab)}{$smarty.post.current_tab}{else}tab-alerts{/if}">
            <div class="table-responsive">
              <table class="table table-striped">
                <thead>
                  <tr>
                    <th><input type="checkbox" id="clientalert_select_all" title="{l s='Seleccionar todo' mod='clientalert'}"></th>
                    <th>{l s='ID' mod='clientalert'}</th>
                    <th>{l s='Cliente' mod='clientalert'}</th>
                    <th>{l s='Email' mod='clientalert'}</th>
                    <th>{l s='Estado' mod='clientalert'}</th>
                    <th>{l s='Riesgo' mod='clientalert'}</th>
                    <th>{l s='Mensaje' mod='clientalert'}</th>
                    <th>{l s='Última modificación' mod='clientalert'}</th>
                    <th>{l s='Acciones' mod='clientalert'}</th>
                  </tr>
                </thead>
                <tbody>
                  {foreach $alerts.items as $alert}
                    <tr class="alert-item" data-risk-level="{$alert.risk_level|escape:'html':'UTF-8'}">
                      <td><input type="checkbox" name="clientalert_customer_select[]" value="{$alert.id_customer|intval}" class="clientalert_select_item"></td>
                      <td>{$alert.id_customer|intval}</td>
                      <td>{$alert.customer_name|escape:'html':'UTF-8'}</td>
                      <td>{$alert.email|escape:'html':'UTF-8'}</td>
                      <td>
                        {if $alert.has_alert}
                          <span class="badge badge-success">{l s='Activa' mod='clientalert'}</span>
                        {else}
                          <span class="badge badge-secondary">{l s='Inactiva' mod='clientalert'}</span>
                        {/if}
                      </td>
                      <td>
                        {if $alert.risk_level == 'alto'}
                          <span class="badge badge-danger">{l s='ALTO' mod='clientalert'} ({$alert.risk_score|intval})</span>
                        {elseif $alert.risk_level == 'medio'}
                          <span class="badge badge-warning">{l s='MEDIO' mod='clientalert'} ({$alert.risk_score|intval})</span>
                        {elseif $alert.risk_level == 'bajo'}
                          <span class="badge badge-info">{l s='BAJO' mod='clientalert'} ({$alert.risk_score|intval})</span>
                        {elseif !empty($alert.risk_level)}
                          <span class="badge badge-secondary">{$alert.risk_level|escape:'html':'UTF-8'} ({$alert.risk_score|intval})</span>
                        {else}
                          <span class="badge badge-secondary">{l s='Sin evaluar' mod='clientalert'}</span>
                        {/if}
                      </td>
                      <td>
                        {if $alert.alert_message}
                          <span title="{$alert.alert_message|escape:'html':'UTF-8'}">{$alert.alert_message|truncate:50:'...'|escape:'html':'UTF-8'}</span>
                        {else}
                          <em class="text-muted">{l s='Sin mensaje' mod='clientalert'}</em>
                        {/if}
                      </td>
                      <td>{$alert.date_upd|escape:'html':'UTF-8'}</td>
                      <td>
                        <div class="btn-group">
                          <a href="{$current_url|escape:'html':'UTF-8'}&clientalert_edit=1&id_customer={$alert.id_customer|intval}" class="btn btn-default btn-sm" title="{l s='Editar' mod='clientalert'}">
                            <i class="icon-pencil"></i>
                          </a>
                          <a href="{$link->getAdminLink('AdminCustomers', true, [], ['id_customer' => $alert.id_customer, 'viewcustomer' => 1])}" class="btn btn-info btn-sm" title="{l s='Ver cliente' mod='clientalert'}" target="_blank">
                            <i class="icon-eye"></i>
                          </a>
                          <a href="{$current_url|escape:'html':'UTF-8'}&view_relations=1&id_customer={$alert.id_customer|intval}" class="btn btn-primary btn-sm" title="{l s='Ver relaciones' mod='clientalert'}">
                            <i class="icon-link"></i>
                          </a>
                          <a href="{$current_url|escape:'html':'UTF-8'}&clientalert_delete=1&id_customer={$alert.id_customer|intval}" class="btn btn-danger btn-sm" title="{l s='Eliminar' mod='clientalert'}" onclick="return confirm('{l s='¿Estás seguro de que deseas eliminar esta alerta?' mod='clientalert'}');">
                            <i class="icon-trash"></i>
                          </a>
                        </div>
                      </td>
                    </tr>
                  {/foreach}
                </tbody>
              </table>
            </div>
            
            {* Añadir paginación *}
            {if $alerts.totalPages > 1}
            <div class="row">
              <div class="col-md-12">
                <nav aria-label="Paginación">
                  <ul class="pagination justify-content-center">
                    <li class="page-item {if $alerts.currentPage == 1}disabled{/if}">
                      <a class="page-link" href="{$current_url|escape:'html':'UTF-8'}&page=1" aria-label="Primera">
                        <span aria-hidden="true">&laquo;&laquo;</span>
                      </a>
                    </li>
                    <li class="page-item {if $alerts.currentPage == 1}disabled{/if}">
                      <a class="page-link" href="{$current_url|escape:'html':'UTF-8'}&page={$alerts.currentPage-1}" aria-label="Anterior">
                        <span aria-hidden="true">&laquo;</span>
                      </a>
                    </li>
                    
                    {* Mostrar páginas *}
                    {for $page=max(1, $alerts.currentPage-2) to min($alerts.totalPages, $alerts.currentPage+2)}
                      <li class="page-item {if $page == $alerts.currentPage}active{/if}">
                        <a class="page-link" href="{$current_url|escape:'html':'UTF-8'}&page={$page}">{$page}</a>
                      </li>
                    {/for}
                    
                    <li class="page-item {if $alerts.currentPage == $alerts.totalPages}disabled{/if}">
                      <a class="page-link" href="{$current_url|escape:'html':'UTF-8'}&page={$alerts.currentPage+1}" aria-label="Siguiente">
                        <span aria-hidden="true">&raquo;</span>
                      </a>
                    </li>
                    <li class="page-item {if $alerts.currentPage == $alerts.totalPages}disabled{/if}">
                      <a class="page-link" href="{$current_url|escape:'html':'UTF-8'}&page={$alerts.totalPages}" aria-label="Última">
                        <span aria-hidden="true">&raquo;&raquo;</span>
                      </a>
                    </li>
                  </ul>
                </nav>
              </div>
            </div>
            {/if}
            
            <div class="panel-footer">
              <div class="btn-group">
                <button type="button" class="btn btn-default dropdown-toggle" data-toggle="dropdown">
                  {l s='Acciones masivas' mod='clientalert'} <span class="caret"></span>
                </button>
                <ul class="dropdown-menu">
                  <li>
                    <a href="#" class="clientalert-bulk-action" data-action="enable">
                      <i class="icon-check"></i> {l s='Activar seleccionadas' mod='clientalert'}
                    </a>
                  </li>
                  <li>
                    <a href="#" class="clientalert-bulk-action" data-action="disable">
                      <i class="icon-ban"></i> {l s='Desactivar seleccionadas' mod='clientalert'}
                    </a>
                  </li>
                  <li>
                    <a href="#" class="clientalert-bulk-action" data-action="delete">
                      <i class="icon-trash"></i> {l s='Eliminar seleccionadas' mod='clientalert'}
                    </a>
                  </li>
                </ul>
              </div>
              <input type="hidden" name="clientalert_bulk_action" id="clientalert_bulk_action" value="">
            </div>
          </form>
        </div>
      {/if}
    </div>
    
    {* Pestaña 2: Panel de riesgo *}
    <div id="tab-risk" class="tab-pane">
      <div class="row">
        <div class="col-lg-6">
          <div class="panel">
            <div class="panel-heading">
              <i class="icon-chart"></i> {l s='Distribución de Alertas por Nivel de Riesgo' mod='clientalert'}
            </div>
            <div class="panel-body">
              <canvas id="riskLevelChart" width="400" height="300"></canvas>
            </div>
          </div>
        </div>
        <div class="col-lg-6">
          <div class="panel">
            <div class="panel-heading">
              <i class="icon-chart"></i> {l s='Factores de Riesgo Más Comunes' mod='clientalert'}
            </div>
            <div class="panel-body">
              <canvas id="riskFactorsChart" width="400" height="300"></canvas>
            </div>
          </div>
        </div>
      </div>

      <div class="panel">
        <div class="panel-heading">
          <i class="icon-warning"></i> {l s='Clientes con Mayor Puntuación de Riesgo' mod='clientalert'}
        </div>
        <div class="table-responsive">
          <table class="table">
            <thead>
              <tr>
                <th>{l s='ID' mod='clientalert'}</th>
                <th>{l s='Cliente' mod='clientalert'}</th>
                <th>{l s='Email' mod='clientalert'}</th>
                <th>{l s='Nivel de Riesgo' mod='clientalert'}</th>
                <th>{l s='Puntuación' mod='clientalert'}</th>
                <th>{l s='Factores' mod='clientalert'}</th>
                <th>{l s='Fecha de Registro' mod='clientalert'}</th>
                <th>{l s='Acciones' mod='clientalert'}</th>
              </tr>
            </thead>
            <tbody>
              {foreach $high_risk_customers as $customer}
                <tr>
                  <td>{$customer.id_customer|intval}</td>
                  <td>{$customer.name|escape:'html':'UTF-8'}</td>
                  <td>{$customer.email|escape:'html':'UTF-8'}</td>
                  <td>
                    {if $customer.risk_level == 'alto'}
                      <span class="badge badge-danger">{l s='ALTO' mod='clientalert'}</span>
                    {elseif $customer.risk_level == 'medio'}
                      <span class="badge badge-warning">{l s='MEDIO' mod='clientalert'}</span>
                    {elseif $customer.risk_level == 'bajo'}
                      <span class="badge badge-info">{l s='BAJO' mod='clientalert'}</span>
                    {else}
                      <span class="badge badge-secondary">{l s='Sin evaluar' mod='clientalert'}</span>
                    {/if}
                  </td>
                  <td>{$customer.risk_score|intval}</td>
                  <td>
                    {if $customer.risk_factors}
                      <span title="{$customer.risk_factors|escape:'html':'UTF-8'}">{$customer.risk_factors|truncate:50:'...'|escape:'html':'UTF-8'}</span>
                    {else}
                      <em class="text-muted">{l s='No disponible' mod='clientalert'}</em>
                    {/if}
                  </td>
                  <td>{$customer.date_add|escape:'html':'UTF-8'}</td>
                  <td>
                    <div class="btn-group">
                      <a href="{$link->getAdminLink('AdminCustomers', true, [], ['id_customer' => $customer.id_customer, 'viewcustomer' => 1])}" class="btn btn-default btn-sm" title="{l s='Ver cliente' mod='clientalert'}" target="_blank">
                        <i class="icon-eye"></i>
                      </a>
                      <a href="{$current_url|escape:'html':'UTF-8'}&view_relations=1&id_customer={$customer.id_customer|intval}" class="btn btn-primary btn-sm" title="{l s='Ver relaciones' mod='clientalert'}">
                        <i class="icon-link"></i>
                      </a>
                      {if !$customer.has_alert}
                        <a href="{$current_url|escape:'html':'UTF-8'}&activate_alert=1&id_customer={$customer.id_customer|intval}" class="btn btn-warning btn-sm" title="{l s='Crear alerta' mod='clientalert'}">
                          <i class="icon-bell"></i>
                        </a>
                      {/if}
                    </div>
                  </td>
                </tr>
              {/foreach}
            </tbody>
          </table>
        </div>
      </div>
    </div>

    {* Pestaña 3: Búsqueda de clientes *}
    <div id="tab-search" class="tab-pane">
      <div class="panel">
        <div class="panel-heading">
          <i class="icon-search"></i> {l s='Buscar y añadir nuevos clientes' mod='clientalert'}
        </div>
        
        <div class="form-wrapper">
          <form method="post" action="{$current_url|escape:'html':'UTF-8'}" class="form-inline" id="clientalert-search-form">
            <input type="hidden" name="current_tab" id="current_tab" value="tab-search">
            <div class="form-group mr-3">
              <div class="input-group">
                <div class="input-group-prepend">
                  <span class="input-group-text"><i class="icon-search"></i></span>
                </div>
                <input type="text" name="client_search" class="form-control" placeholder="{l s='Buscar por nombre o email...' mod='clientalert'}" value="{if isset($search_term)}{$search_term|escape:'html':'UTF-8'}{/if}">
              </div>
            </div>
            <button type="submit" name="clientalert_search_submit" class="btn btn-primary">
              <i class="icon-search"></i> {l s='Buscar' mod='clientalert'}
            </button>
          </form>
          
          {if isset($search_results) && !empty($search_results)}
            <hr>
            <h4>{l s='Resultados de búsqueda' mod='clientalert'}</h4>
            <div class="table-responsive">
              <table class="table">
                <thead>
                  <tr>
                    <th>{l s='ID' mod='clientalert'}</th>
                    <th>{l s='Cliente' mod='clientalert'}</th>
                    <th>{l s='Email' mod='clientalert'}</th>
                    <th>{l s='Acciones' mod='clientalert'}</th>
                  </tr>
                </thead>
                <tbody>
                  {foreach $search_results as $customer}
                    <tr>
                      <td>{$customer.id_customer|intval}</td>
                      <td>{$customer.name|escape:'html':'UTF-8'}</td>
                      <td>{$customer.email|escape:'html':'UTF-8'}</td>
                      <td>
                        <button type="button" class="btn btn-sm btn-primary add-client-alert" data-customer-id="{$customer.id_customer|intval}" data-customer-name="{$customer.name|escape:'html':'UTF-8'}">
                          <i class="icon-plus"></i> {l s='Añadir alerta' mod='clientalert'}
                        </button>
                      </td>
                    </tr>
                  {/foreach}
                </tbody>
              </table>
            </div>
          {elseif isset($search_term)}
            <div class="alert alert-warning mt-3">
              <i class="icon-warning"></i> {l s='No se encontraron clientes con el término de búsqueda:' mod='clientalert'} "{$search_term|escape:'html':'UTF-8'}"
            </div>
          {/if}
        </div>
      </div>
    </div>
    
    {* Pestaña 4: Herramientas *}
    <div id="tab-tools" class="tab-pane">
      <div class="panel">
        <div class="panel-heading">
          <i class="icon-wrench"></i> {l s='Herramientas de análisis' mod='clientalert'}
        </div>
        
        <div class="form-wrapper">
          <div class="alert alert-info">
            <p>{l s='Estas herramientas te permiten analizar relaciones entre clientes y detectar posibles cuentas duplicadas o relacionadas.' mod='clientalert'}</p>
          </div>
          
          <div class="card">
            <div class="card-header">
              <h3>{l s='Detectar relaciones entre clientes' mod='clientalert'}</h3>
            </div>
            <div class="card-body">
              <p>{l s='Esta herramienta analiza todos los clientes con alertas y busca posibles relaciones con otros clientes basándose en datos como IP, teléfono, dirección, etc.' mod='clientalert'}</p>
              <p class="text-warning"><i class="icon-warning"></i> {l s='El proceso puede tardar varios minutos dependiendo del número de clientes en la base de datos.' mod='clientalert'}</p>
              
              <form method="post" action="{$current_url|escape:'html':'UTF-8'}" id="detect-relations-form" class="form-horizontal">
                <input type="hidden" name="detect_relations" value="1">
                <input type="hidden" name="current_tab" value="tab-tools">
                
                <div class="form-group">
                  <label class="control-label col-lg-4">{l s='Activar alertas automáticamente:' mod='clientalert'}</label>
                  <div class="col-lg-8">
                    <span class="switch prestashop-switch fixed-width-lg">
                      <input type="radio" name="auto_activate" id="auto_activate_on" value="1" checked="checked">
                      <label for="auto_activate_on">{l s='Sí' mod='clientalert'}</label>
                      <input type="radio" name="auto_activate" id="auto_activate_off" value="0">
                      <label for="auto_activate_off">{l s='No' mod='clientalert'}</label>
                      <a class="slide-button btn"></a>
                    </span>
                    <p class="help-block">{l s='Si está activado, se crearán alertas automáticamente para clientes con múltiples relaciones de alta confianza.' mod='clientalert'}</p>
                  </div>
                </div>
                
                <div class="form-group">
                  <label class="control-label col-lg-4">{l s='Umbral de confianza:' mod='clientalert'}</label>
                  <div class="col-lg-8">
                    <select name="confidence_threshold" class="form-control fixed-width-lg">
                      <option value="90">{l s='Muy alto (90%)' mod='clientalert'}</option>
                      <option value="80" selected="selected">{l s='Alto (80%)' mod='clientalert'}</option>
                      <option value="70">{l s='Medio (70%)' mod='clientalert'}</option>
                      <option value="60">{l s='Bajo (60%)' mod='clientalert'}</option>
                    </select>
                    <p class="help-block">{l s='Solo se considerarán relaciones con un nivel de confianza igual o superior al seleccionado.' mod='clientalert'}</p>
                  </div>
                </div>
                
                <div class="form-group">
                  <div class="col-lg-offset-4 col-lg-8">
                    <button type="submit" class="btn btn-primary">
                      <i class="icon-search"></i> {l s='Detectar relaciones entre clientes' mod='clientalert'}
                    </button>
                  </div>
                </div>
              </form>
            </div>
          </div>
          
          <!-- Sección: Ajustes de configuración -->
          <div class="card mt-4">
            <div class="card-header">
              <h3>{l s='Configuración del sistema de alertas' mod='clientalert'}</h3>
            </div>
            <div class="card-body">
              <form method="post" action="{$current_url|escape:'html':'UTF-8'}" class="form-horizontal" id="clientalert-config-form">
                <input type="hidden" name="clientalert_save_config" value="1">
                <input type="hidden" name="current_tab" value="tab-tools">
                
                <div class="form-group">
                  <label class="control-label col-lg-4">{l s='Enviar notificaciones por email:' mod='clientalert'}</label>
                  <div class="col-lg-8">
                    <span class="switch prestashop-switch fixed-width-lg">
                      <input type="radio" name="email_notifications" id="email_notifications_on" value="1" {if isset($config.email_notifications) && $config.email_notifications}checked="checked"{/if}>
                      <label for="email_notifications_on">{l s='Sí' mod='clientalert'}</label>
                      <input type="radio" name="email_notifications" id="email_notifications_off" value="0" {if !isset($config.email_notifications) || !$config.email_notifications}checked="checked"{/if}>
                      <label for="email_notifications_off">{l s='No' mod='clientalert'}</label>
                      <a class="slide-button btn"></a>
                    </span>
                    <p class="help-block">{l s='Si está activado, se enviarán notificaciones por email cuando se creen alertas automáticamente.' mod='clientalert'}</p>
                  </div>
                </div>
                
                <div class="form-group">
                  <label class="control-label col-lg-4">{l s='Email para notificaciones:' mod='clientalert'}</label>
                  <div class="col-lg-8">
                    <div class="input-group fixed-width-xl">
                      <div class="input-group-prepend">
                        <span class="input-group-text"><i class="icon-envelope"></i></span>
                      </div>
                      <input type="text" name="notification_email" class="form-control" value="{if isset($config.notification_email)}{$config.notification_email|escape:'html':'UTF-8'}{/if}">
                    </div>
                    <p class="help-block">{l s='Deja en blanco para usar el email predeterminado de la tienda.' mod='clientalert'}</p>
                  </div>
                </div>
                
                <div class="form-group">
                  <label class="control-label col-lg-4">{l s='Puntuación mínima para alertar:' mod='clientalert'}</label>
                  <div class="col-lg-8">
                    <div class="input-group fixed-width-md">
                      <input type="number" name="min_score_alert" class="form-control" value="{if isset($config.min_score_alert)}{$config.min_score_alert|intval}{else}30{/if}" min="0" max="100">
                      <div class="input-group-append">
                        <span class="input-group-text">puntos</span>
                      </div>
                    </div>
                    <p class="help-block">{l s='Puntuación mínima para crear una alerta automáticamente. Recomendado: 30-40.' mod='clientalert'}</p>
                  </div>
                </div>
                
                <div class="form-group">
                  <div class="col-lg-offset-4 col-lg-8">
                    <button type="submit" class="btn btn-primary">
                      <i class="icon-save"></i> {l s='Guardar configuración' mod='clientalert'}
                    </button>
                  </div>
                </div>
              </form>
            </div>
          </div>
        </div>
      </div>
    </div>
    
    {* Pestaña 5: Estadísticas *}
    <div id="tab-stats" class="tab-pane">
      {if isset($statsLoaded) && $statsLoaded}
        {include file="./dashboard.tpl"}
      {else}
        <div class="panel">
          <div class="panel-heading">
            <i class="icon-bar-chart"></i> {l s='Estadísticas avanzadas' mod='clientalert'}
          </div>
          <div class="panel-body">
            <div class="alert alert-info">
              <p>{l s='Cargue las estadísticas avanzadas para visualizar gráficos y tendencias de sus alertas de clientes.' mod='clientalert'}</p>
            </div>
            <div class="text-center">
              <form method="post" action="{$current_url|escape:'html':'UTF-8'}" id="load-stats-form">
                <input type="hidden" name="load_stats" value="1">
                <input type="hidden" name="current_tab" value="tab-stats">
                <button type="submit" class="btn btn-primary btn-lg">
                  <i class="icon-bar-chart"></i> {l s='Cargar estadísticas' mod='clientalert'}
                </button>
              </form>
             <p class="mt-3 text-muted">
                <i class="icon-info-circle"></i> {l s='Este proceso puede tardar unos segundos dependiendo del número de clientes en su base de datos.' mod='clientalert'}
              </p>
            </div>
          </div>
        </div>
      {/if}
    </div>
  </div>
  
  {* Modal para añadir alerta *}
  <div id="add-alert-modal" class="modal fade" tabindex="-1" role="dialog">
    <div class="modal-dialog" role="document">
      <div class="modal-content">
        <form method="post" action="{$current_url|escape:'html':'UTF-8'}" id="add-alert-form">
          <input type="hidden" name="current_tab" value="tab-search">
          <div class="modal-header">
            <h4 class="modal-title">{l s='Añadir alerta para cliente' mod='clientalert'}: <span id="modal-customer-name"></span></h4>
            <button type="button" class="close" data-dismiss="modal" aria-label="Close">
              <span aria-hidden="true">&times;</span>
            </button>
          </div>
          <div class="modal-body">
            <input type="hidden" name="add_customer_id" id="add_customer_id" value="">
            <div class="form-group">
              <label for="add_alert_message">{l s='Mensaje de alerta' mod='clientalert'}</label>
              <textarea name="add_alert_message" id="add_alert_message" class="form-control" rows="3" placeholder="{l s='Escribe aquí el mensaje que aparecerá en los pedidos de este cliente...' mod='clientalert'}"></textarea>
              <small class="form-text text-muted">{l s='Este mensaje aparecerá destacado en los pedidos del cliente' mod='clientalert'}</small>
            </div>
          </div>
          <div class="modal-footer">
            <button type="button" class="btn btn-secondary" data-dismiss="modal">{l s='Cancelar' mod='clientalert'}</button>
            <button type="submit" name="clientalert_add_submit" class="btn btn-primary">
              <i class="icon-save"></i> {l s='Guardar' mod='clientalert'}
            </button>
          </div>
        </form>
      </div>
    </div>
  </div>
  
  {* Panel para la edición de una alerta *}
  {if $is_editing}
    <div class="panel">
      <div class="panel-heading">
        <i class="icon-edit"></i> {l s='Editar alerta' mod='clientalert'}: {$editing_alert.customer_name|escape:'html':'UTF-8'}
      </div>
      
      <form method="post" action="{$current_url|escape:'html':'UTF-8'}" id="edit-alert-form">
        <input type="hidden" name="current_tab" value="tab-alerts">
        <div class="form-wrapper">
          <input type="hidden" name="id_customer" value="{$editing_alert.id_customer|intval}">
          
          <div class="form-group row">
            <label class="control-label col-lg-3 text-right">
              {l s='Estado de la alerta' mod='clientalert'}
            </label>
            <div class="col-lg-9">
              <span class="switch prestashop-switch fixed-width-lg">
                <input type="radio" name="has_alert" id="edit_has_alert_on" value="1" {if $editing_alert.has_alert}checked="checked"{/if}>
                <label for="edit_has_alert_on">{l s='Activada' mod='clientalert'}</label>
                <input type="radio" name="has_alert" id="edit_has_alert_off" value="0" {if !$editing_alert.has_alert}checked="checked"{/if}>
                <label for="edit_has_alert_off">{l s='Desactivada' mod='clientalert'}</label>
                <a class="slide-button btn"></a>
              </span>
            </div>
          </div>
          
          <div class="form-group row">
            <label class="control-label col-lg-3 text-right">
              {l s='Mensaje de alerta' mod='clientalert'}
            </label>
            <div class="col-lg-9">
              <textarea name="alert_message" class="form-control" rows="3">{$editing_alert.alert_message|escape:'html':'UTF-8'}</textarea>
              <p class="help-block">{l s='Este mensaje aparecerá en los pedidos del cliente' mod='clientalert'}</p>
            </div>
          </div>
          
          <div class="form-group row">
            <label class="control-label col-lg-3 text-right">
              {l s='¿Confirmar fraude?' mod='clientalert'}
            </label>
            <div class="col-lg-9">
              <div class="radio-inline">
                <label>
                  <input type="radio" name="confirmed_fraud" value="1" {if isset($editing_alert.confirmed_fraud) && $editing_alert.confirmed_fraud == 1}checked="checked"{/if}>
                  {l s='Sí, es fraude confirmado' mod='clientalert'}
                </label>
              </div>
              <div class="radio-inline">
                <label>
                  <input type="radio" name="confirmed_fraud" value="0" {if isset($editing_alert.confirmed_fraud) && $editing_alert.confirmed_fraud == 0}checked="checked"{/if}>
                  {l s='No, es un falso positivo' mod='clientalert'}
                </label>
              </div>
              <div class="radio-inline">
                <label>
                  <input type="radio" name="confirmed_fraud" value="" {if !isset($editing_alert.confirmed_fraud) || $editing_alert.confirmed_fraud === null}checked="checked"{/if}>
                  {l s='Sin confirmar' mod='clientalert'}
                </label>
              </div>
              <p class="help-block">{l s='Esta información se utiliza para mejorar las estadísticas y la efectividad del sistema.' mod='clientalert'}</p>
            </div>
          </div>
        </div>
        
        <div class="panel-footer">
          <a href="{$current_url|escape:'html':'UTF-8'}" class="btn btn-default">
            <i class="process-icon-cancel"></i> {l s='Cancelar' mod='clientalert'}
          </a>
          <button type="submit" name="clientalert_edit_submit" class="btn btn-default pull-right">
            <i class="process-icon-save"></i> {l s='Guardar' mod='clientalert'}
          </button>
        </div>
      </form>
    </div>
  {/if}
</div>

<script type="text/javascript">
  document.addEventListener('DOMContentLoaded', function() {
    // Simplificar el manejo de pestañas
    $('.nav-link').click(function(e) {
      e.preventDefault();
      
      // Desactivar todas las pestañas y paneles
      $('.nav-link').removeClass('active');
      $('.tab-pane').removeClass('active').hide();
      
      // Activar la pestaña seleccionada
      $(this).addClass('active');
      var target = $(this).attr('href');
      $(target).addClass('active').show();
      
      // Guardar la pestaña activa en formularios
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
      if (window.location.search.indexOf('current_tab=') !== -1) {
        var urlParams = new URLSearchParams(window.location.search);
        var tabParam = urlParams.get('current_tab');
        if (tabParam) {
          activeTab = tabParam;
        }
      }
      
      // Activar la pestaña correspondiente
      $('.nav-link[href="#' + activeTab + '"]').trigger('click');
    }
    
    // Llamar a la función para activar la pestaña inicial
    activateInitialTab();
    
    // Gráficos de Chart.js (si está disponible)
    if (typeof Chart !== 'undefined') {
      var ctxRisk = document.getElementById('riskLevelChart');
      if (ctxRisk) {
        var riskLevelChart = new Chart(ctxRisk.getContext('2d'), {
          type: 'pie',
          data: {
            labels: ['Alto', 'Medio', 'Bajo', 'Ninguno'],
            datasets: [{
              data: [
                {$risk_stats.high|intval},
                {$risk_stats.medium|intval},
                {$risk_stats.low|intval},
                {$risk_stats.none|intval}
              ],
              backgroundColor: [
                '#dc3545',
                '#fd7e14',
                '#17a2b8',
                '#6c757d'
              ]
            }]
          },
          options: {
            responsive: true,
            legend: {
              position: 'right'
            }
          }
        });
      }
      
      // Gráfico de factores de riesgo
      var ctxFactors = document.getElementById('riskFactorsChart');
      if (ctxFactors) {
        var factorLabels = [];
        var factorData = [];
        
        {foreach from=$risk_factors_stats key=factor item=count}
          factorLabels.push('{$factor|escape:'javascript':'UTF-8'}');
          factorData.push({$count|intval});
        {/foreach}
        
        var riskFactorsChart = new Chart(ctxFactors.getContext('2d'), {
          type: 'horizontalBar',
          data: {
            labels: factorLabels,
            datasets: [{
              label: '{l s='Número de alertas' mod='clientalert'}',
              data: factorData,
              backgroundColor: '#17a2b8'
            }]
          },
          options: {
            responsive: true,
            scales: {
              xAxes: [{
                ticks: {
                  beginAtZero: true,
                  precision: 0
                }
              }]
            }
          }
        });
      }
    }
  });
</script>

<style type="text/css">
  .tab-content > .tab-pane {
    display: none !important; /* Forzar ocultar por defecto */
  }
  
  .tab-content > .active {
    display: block !important; /* Forzar mostrar cuando está activo */
  }
  
  .tab-link {
    cursor: pointer;
  }
  
  .badge-warning {
    background-color: #fd7e14;
    color: #fff;
  }
  
  .badge-danger {
    background-color: #dc3545;
    color: #fff;
  }
  
  .badge-info {
    background-color: #17a2b8;
    color: #fff;
  }
  
  .badge-secondary {
    background-color: #6c757d;
    color: #fff;
  }
  
  /* Mejoras visuales */
  .panel {
    border-radius: 4px;
    box-shadow: 0 1px 3px rgba(0,0,0,.1);
  }
  
  .panel-heading {
    background-color: #fbfbfb;
    border-top-left-radius: 3px;
    border-top-right-radius: 3px;
  }
  
  .card {
    border: 1px solid #ddd;
    border-radius: 4px;
    margin-bottom: 20px;
  }
  
  .card-header {
    background-color: #f8f9fa;
    padding: 10px 15px;
    border-bottom: 1px solid #ddd;
  }
  
  .card-header h3 {
    margin: 0;
    font-size: 16px;
  }
  
  .card-body {
    padding: 15px;
  }
  
  .form-horizontal .control-label.text-right {
    text-align: right;
  }
  
  /* Indicador de carga */
  .loading {
    position: relative;
    pointer-events: none;
  }
  
  .loading:after {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    background: rgba(255,255,255,0.7) url(../img/loading.gif) no-repeat center center;
    z-index: 2;
    border-radius: 4px;
  }
</style>