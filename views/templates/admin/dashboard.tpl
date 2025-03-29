<div class="panel">
  <div class="panel-heading">
    <i class="icon-bar-chart"></i> {l s='Estadísticas de Alertas de Cliente' mod='clientalert'}
    <span class="panel-heading-action">
      <a href="{$current_url|escape:'html':'UTF-8'}&amp;export_stats=1" class="btn btn-default" title="{l s='Exportar CSV' mod='clientalert'}">
        <i class="icon-download"></i> {l s='Exportar' mod='clientalert'}
      </a>
    </span>
  </div>
  
  <div class="panel-body">
    <div class="row">
      <div class="col-md-3">
        <div class="panel panel-default">
          <div class="panel-heading">{l s='Alertas' mod='clientalert'}</div>
          <div class="panel-body text-center">
            <h3>{$generalStats.total_alerts}</h3>
            <p>{l s='Alertas activas' mod='clientalert'}</p>
          </div>
        </div>
      </div>
      <div class="col-md-3">
        <div class="panel panel-default">
          <div class="panel-heading">{l s='Clientes analizados' mod='clientalert'}</div>
          <div class="panel-body text-center">
            <h3>{$generalStats.total_customers_analyzed}</h3>
            <p>{$generalStats.alert_percentage}% {l s='con alertas' mod='clientalert'}</p>
          </div>
        </div>
      </div>
      <div class="col-md-3">
        <div class="panel panel-default">
          <div class="panel-heading">{l s='Riesgo medio' mod='clientalert'}</div>
          <div class="panel-body text-center">
            <h3>{$generalStats.avg_risk_score|round:1}</h3>
            <p>{l s='Puntuación media' mod='clientalert'}</p>
          </div>
        </div>
      </div>
      <div class="col-md-3">
        <div class="panel panel-default">
          <div class="panel-heading">{l s='Relaciones' mod='clientalert'}</div>
          <div class="panel-body text-center">
            <h3>{$generalStats.total_relations}</h3>
            <p>{l s='Conexiones detectadas' mod='clientalert'}</p>
          </div>
        </div>
      </div>
    </div>
    
    <div class="row">
      <div class="col-md-6">
        <div class="panel panel-default">
          <div class="panel-heading">{l s='Distribución por Nivel de Riesgo' mod='clientalert'}</div>
          <div class="panel-body">
            <canvas id="riskLevelStatsChart" width="400" height="300"></canvas>
          </div>
        </div>
      </div>
      <div class="col-md-6">
        <div class="panel panel-default">
          <div class="panel-heading">{l s='Factores de Riesgo' mod='clientalert'}</div>
          <div class="panel-body">
            <canvas id="riskFactorsStatsChart" width="400" height="300"></canvas>
          </div>
        </div>
      </div>
    </div>
    
    <div class="row">
      <div class="col-md-6">
        <div class="panel panel-default">
          <div class="panel-heading">{l s='Tipos de Relaciones' mod='clientalert'}</div>
          <div class="panel-body">
            <canvas id="relationTypesChart" width="400" height="300"></canvas>
          </div>
        </div>
      </div>
      <div class="col-md-6">
        <div class="panel panel-default">
          <div class="panel-heading">{l s='Tendencia de Alertas (12 meses)' mod='clientalert'}</div>
          <div class="panel-body">
            <canvas id="alertTrendsChart" width="400" height="300"></canvas>
          </div>
        </div>
      </div>
    </div>
    
    {if !empty($geoStats)}
    <div class="row">
      <div class="col-md-12">
        <div class="panel panel-default">
          <div class="panel-heading">{l s='Distribución Geográfica' mod='clientalert'}</div>
          <div class="panel-body">
            <div class="table-responsive">
              <table class="table table-striped">
                <thead>
                  <tr>
                    <th>{l s='País' mod='clientalert'}</th>
                    <th>{l s='Código' mod='clientalert'}</th>
                    <th>{l s='Alertas' mod='clientalert'}</th>
                    <th>{l s='Porcentaje' mod='clientalert'}</th>
                  </tr>
                </thead>
                <tbody>
                  {assign var=totalGeo value=0}
                  {foreach $geoStats as $country}
                    {assign var=totalGeo value=$totalGeo+$country.count}
                  {/foreach}
                  
                  {foreach $geoStats as $country}
                    <tr>
                      <td>{$country.name|escape:'html':'UTF-8'}</td>
                      <td>{$country.iso_code|escape:'html':'UTF-8'}</td>
                      <td>{$country.count|intval}</td>
                      <td>{if $totalGeo > 0}{(($country.count / $totalGeo) * 100)|round:1}%{else}0%{/if}</td>
                    </tr>
                  {/foreach}
                </tbody>
              </table>
            </div>
          </div>
        </div>
      </div>
    </div>
    {/if}
  </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
  if (typeof Chart !== 'undefined') {
    // Gráfico distribución por nivel de riesgo
    var ctxRiskLevel = document.getElementById('riskLevelStatsChart').getContext('2d');
    var riskLevelStatsChart = new Chart(ctxRiskLevel, {
      type: 'pie',
      data: {
        labels: [
          '{l s='Alto' mod='clientalert'}', 
          '{l s='Medio' mod='clientalert'}', 
          '{l s='Bajo' mod='clientalert'}', 
          '{l s='Ninguno' mod='clientalert'}'
        ],
        datasets: [{
          data: [
            {$generalStats.risk_distribution.high|intval},
            {$generalStats.risk_distribution.medium|intval},
            {$generalStats.risk_distribution.low|intval},
            {$generalStats.risk_distribution.none|intval}
          ],
          backgroundColor: [
            '#dc3545',
            '#ffc107',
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
    
    // Gráfico factores de riesgo
    var ctxFactors = document.getElementById('riskFactorsStatsChart').getContext('2d');
    var factorLabels = [];
    var factorData = [];
    
    {foreach from=$factorStats key=factor item=count}
      factorLabels.push('{$factor|escape:'javascript':'UTF-8'}');
      factorData.push({$count|intval});
    {/foreach}
    
    var riskFactorsStatsChart = new Chart(ctxFactors, {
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
    
    // Gráfico tipos de relaciones
    var ctxRelations = document.getElementById('relationTypesChart').getContext('2d');
    var relationLabels = [];
    var relationData = [];
    
    {foreach from=$relationStats.by_type key=type item=count}
      relationLabels.push('{if $type == "ip_match"}{l s="IP compartida" mod="clientalert"}{elseif $type == "fingerprint_match"}{l s="Dispositivo" mod="clientalert"}{elseif $type == "phone_match"}{l s="Teléfono" mod="clientalert"}{elseif $type == "address_match"}{l s="Dirección" mod="clientalert"}{elseif $type == "name_similarity"}{l s="Nombre" mod="clientalert"}{elseif $type == "email_domain_match"}{l s="Email" mod="clientalert"}{else}{$type|escape:'javascript':'UTF-8'}{/if}');
      relationData.push({$count|intval});
    {/foreach}
    
    var relationTypesChart = new Chart(ctxRelations, {
      type: 'doughnut',
      data: {
        labels: relationLabels,
        datasets: [{
          data: relationData,
          backgroundColor: [
            '#007bff',
            '#6610f2',
            '#fd7e14',
            '#28a745',
            '#20c997',
            '#e83e8c'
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
    
    // Gráfico tendencia de alertas
    var ctxTrends = document.getElementById('alertTrendsChart').getContext('2d');
    var trendLabels = [];
    var alertsData = [];
    var riskData = [];
    
    {foreach from=$trendStats item=trend}
      trendLabels.push('{$trend.month_name|escape:'javascript':'UTF-8'}');
      alertsData.push({$trend.alerts_count|intval});
      riskData.push({$trend.avg_risk|floatval});
    {/foreach}
    
    var alertTrendsChart = new Chart(ctxTrends, {
      type: 'line',
      data: {
        labels: trendLabels,
        datasets: [
          {
            label: '{l s='Alertas nuevas' mod='clientalert'}',
            data: alertsData,
            borderColor: '#dc3545',
            backgroundColor: 'rgba(220, 53, 69, 0.1)',
            yAxisID: 'y-axis-1'
          },
          {
            label: '{l s='Riesgo promedio' mod='clientalert'}',
            data: riskData,
            borderColor: '#ffc107',
            backgroundColor: 'rgba(255, 193, 7, 0.1)',
            yAxisID: 'y-axis-2'
          }
        ]
      },
      options: {
        responsive: true,
        scales: {
          yAxes: [
            {
              id: 'y-axis-1',
              type: 'linear',
              position: 'left',
              ticks: {
                beginAtZero: true,
                precision: 0
              },
              scaleLabel: {
                display: true,
                labelString: '{l s='Número de alertas' mod='clientalert'}'
              }
            },
            {
              id: 'y-axis-2',
              type: 'linear',
              position: 'right',
              ticks: {
                beginAtZero: true,
                max: 100
              },
              scaleLabel: {
                display: true,
                labelString: '{l s='Puntuación de riesgo' mod='clientalert'}'
              },
              gridLines: {
                drawOnChartArea: false
              }
            }
          ]
        }
      }
    });
  }
});
</script>