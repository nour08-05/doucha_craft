<?php
require_once __DIR__ . '/../db/config.php';
requireAdmin();
$db = getDB();

$stats          = $db->query("SELECT * FROM order_stats")->fetch() ?: [];
$revenueByMonth = $db->query("
  SELECT DATE_FORMAT(created_at,'%Y-%m') AS month,
         DATE_FORMAT(created_at,'%b %Y') AS label,
         COUNT(*) AS orders,
         COALESCE(SUM(total),0) AS revenue
  FROM orders
  WHERE created_at >= DATE_SUB(NOW(), INTERVAL 12 MONTH)
  GROUP BY month, label ORDER BY month ASC
")->fetchAll();

$ordersByStatus = $db->query("SELECT status, COUNT(*) AS n FROM orders GROUP BY status")->fetchAll();
$topProducts    = $db->query("
  SELECT oi.name, SUM(oi.qty) AS qty, SUM(oi.qty*oi.price) AS revenue
  FROM order_items oi
  GROUP BY oi.name ORDER BY qty DESC LIMIT 5
")->fetchAll();
$recentOrders   = $db->query("
  SELECT id, order_number, customer_name, total, status, created_at
  FROM orders ORDER BY created_at DESC LIMIT 6
")->fetchAll();
$unreadCount    = (int)$db->query("SELECT COUNT(*) FROM notifications WHERE is_read=0")->fetchColumn();
$latestNotifs   = $db->query("SELECT * FROM notifications ORDER BY created_at DESC LIMIT 10")->fetchAll();
$newMsg         = (int)$db->query("SELECT COUNT(*) FROM contacts WHERE status='new'")->fetchColumn();

$months      = json_encode(array_column($revenueByMonth,'label'));
$revenues    = json_encode(array_map(fn($r)=>(float)$r['revenue'], $revenueByMonth));
$orderCounts = json_encode(array_map(fn($r)=>(int)$r['orders'],   $revenueByMonth));

$sMap    = ['pending'=>'En attente','confirmed'=>'Confirmée','processing'=>'Préparation','shipped'=>'Expédiée','delivered'=>'Livrée','cancelled'=>'Annulée'];
$sColors = ['pending'=>'#f39c12','confirmed'=>'#3498db','processing'=>'#9b59b6','shipped'=>'#1abc9c','delivered'=>'#27ae60','cancelled'=>'#e74c3c'];
$pieLabels = json_encode(array_map(fn($r)=>$sMap[$r['status']]??$r['status'], $ordersByStatus));
$pieData   = json_encode(array_column($ordersByStatus,'n'));
$pieColors = json_encode(array_map(fn($r)=>$sColors[$r['status']]??'#999', $ordersByStatus));
?>
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="utf-8">
<title>Dashboard — Admin Doucha's Craft</title>
<meta name="viewport" content="width=device-width,initial-scale=1">
<link rel="stylesheet" href="_admin.css">
<style>
.admin-main{flex:1;padding:1.8rem;overflow-y:auto;min-width:0;background:#f4f0f9}
.top-bar{display:flex;justify-content:space-between;align-items:flex-start;margin-bottom:1.8rem;flex-wrap:wrap;gap:1rem}
.top-bar h1{font-size:1.5rem;color:#2d1b4e;font-weight:700;margin:0}
.top-bar p{color:#888;font-size:.82rem;margin:.2rem 0 0}
.top-right{display:flex;align-items:center;gap:.8rem}

/* Notifs */
.notif-wrap{position:relative}
.notif-btn{background:white;border:none;width:38px;height:38px;border-radius:10px;display:flex;align-items:center;justify-content:center;cursor:pointer;box-shadow:0 2px 8px rgba(0,0,0,.07)}
.notif-btn svg{width:17px;height:17px;stroke:#2d1b4e;fill:none;stroke-width:2;stroke-linecap:round}
.notif-badge{position:absolute;top:-4px;right:-4px;background:#e74c3c;color:white;font-size:.62rem;width:16px;height:16px;border-radius:50%;display:flex;align-items:center;justify-content:center;font-weight:700;border:2px solid #f4f0f9}
.ndrop{position:absolute;top:calc(100% + 8px);right:0;width:320px;background:white;border-radius:14px;box-shadow:0 10px 40px rgba(0,0,0,.12);border:1px solid #e2d9f3;display:none;overflow:hidden;z-index:1000}
.ndrop.open{display:block}
.ndrop-hd{display:flex;justify-content:space-between;align-items:center;padding:.9rem 1.1rem;border-bottom:1px solid #e2d9f3}
.ndrop-hd h4{margin:0;font-size:.92rem;color:#2d1b4e}
.ndrop-hd button{border:none;background:none;color:#6b3fa0;font-size:.78rem;cursor:pointer}
.nlist{max-height:300px;overflow-y:auto}
.nitem{display:flex;gap:.7rem;padding:.8rem 1.1rem;border-bottom:1px solid #f0ebfb;cursor:pointer;text-decoration:none;color:inherit;transition:background .15s}
.nitem:hover{background:#f9f5ff}
.nitem.unread{background:rgba(107,63,160,.04)}
.nicon{width:32px;height:32px;border-radius:8px;display:flex;align-items:center;justify-content:center;font-size:.85rem;flex-shrink:0}
.nicon.order{background:#ebf5fb}.nicon.contact{background:#fef9e7}
.nbody{flex:1;min-width:0}
.ntitle{font-size:.82rem;font-weight:600;color:#2d1b4e;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}
.ntime{font-size:.7rem;color:#888;margin-top:.15rem}
.ndot{width:6px;height:6px;background:#6b3fa0;border-radius:50%;flex-shrink:0;margin-top:.5rem}
.nempty{padding:1.5rem;text-align:center;color:#888;font-size:.85rem}

/* KPI */
.kpi-grid{display:grid;grid-template-columns:repeat(4,1fr);gap:1rem;margin-bottom:1.5rem}
.kpi{background:white;padding:1.3rem 1.5rem;border-radius:14px;box-shadow:0 2px 10px rgba(0,0,0,.05);border-top:3px solid transparent}
.kpi.kp{border-top-color:#8b5cf6}.kpi.kg{border-top-color:#10b981}.kpi.ka{border-top-color:#f59e0b}.kpi.kb{border-top-color:#3b82f6}
.kpi-val{font-size:1.8rem;font-weight:700;color:#2d1b4e;line-height:1.1}
.kpi-lbl{font-size:.8rem;color:#888;margin:.3rem 0}
.kpi-sub{font-size:.76rem;font-weight:500}
.up{color:#10b981}.dn{color:#ef4444}

/* Charts & tables */
.charts-row{display:grid;grid-template-columns:2fr 1fr;gap:1.2rem;margin-bottom:1.5rem}
.ccard{background:white;border-radius:14px;box-shadow:0 2px 10px rgba(0,0,0,.05);padding:1.4rem}
.ccard h3{font-size:.95rem;font-weight:600;color:#2d1b4e;margin:0 0 1.1rem}
.cwrap{height:220px;position:relative}
.bot-row{display:grid;grid-template-columns:1.4fr 1fr;gap:1.2rem}
.tcard{background:white;border-radius:14px;box-shadow:0 2px 10px rgba(0,0,0,.05);padding:1.4rem}
.tcard h3{font-size:.92rem;font-weight:600;color:#2d1b4e;margin:0 0 1rem;display:flex;justify-content:space-between;align-items:center}
.tcard h3 a{font-size:.78rem;color:#6b3fa0;text-decoration:none;font-weight:400}
table{width:100%;border-collapse:collapse;font-size:.82rem}
th,td{padding:.6rem .7rem;text-align:left;border-bottom:1px solid #f0ebfb}
th{color:#888;font-weight:500;font-size:.78rem}
tr:last-child td{border-bottom:none}
tr:hover td{background:#fdf9ff}
.sb{display:inline-block;padding:.18rem .6rem;border-radius:10px;font-size:.72rem;font-weight:500}
@media(max-width:1100px){.kpi-grid{grid-template-columns:repeat(2,1fr)}.charts-row,.bot-row{grid-template-columns:1fr}}
</style>
</head>
<body>
<div class="admin-layout">

<?php include '_sidebar.php'; ?>

<main class="admin-main">

  <div class="top-bar">
    <div>
      <h1>Tableau de bord</h1>
      <p><?= date('d F Y') ?></p>
    </div>
    <div class="top-right">
      <div class="notif-wrap">
        <button class="notif-btn" id="nbell" onclick="toggleN()">
          <svg viewBox="0 0 24 24"><path d="M18 8A6 6 0 006 8c0 7-3 9-3 9h18s-3-2-3-9"/><path d="M13.73 21a2 2 0 01-3.46 0"/></svg>
          <?php if($unreadCount>0):?>
            <span class="notif-badge" id="nbadge"><?=$unreadCount?></span>
          <?php endif;?>
        </button>
        <div class="ndrop" id="ndrop">
          <div class="ndrop-hd">
            <h4>Notifications</h4>
            <button onclick="markAllRead()">Tout lu</button>
          </div>
          <div class="nlist" id="nlist">
            <?php if(empty($latestNotifs)):?>
              <div class="nempty">Aucune notification</div>
            <?php else:
              $icons=['order'=>'📦','contact'=>'✉️','stock'=>'⚠️','promo'=>'🎁'];
              foreach($latestNotifs as $n):?>
              <a class="nitem <?=!$n['is_read']?'unread':''?>"
                 href="<?=h($n['link']??'#')?>" data-id="<?=$n['id']?>"
                 onclick="markRead(<?=$n['id']?>)">
                <div class="nicon <?=h($n['type'])?>"><?=$icons[$n['type']]??'🔔'?></div>
                <div class="nbody">
                  <div class="ntitle"><?=h($n['title'])?></div>
                  <div class="ntime"><?=date('d/m H:i',strtotime($n['created_at']))?></div>
                </div>
                <?php if(!$n['is_read']):?><div class="ndot"></div><?php endif;?>
              </a>
            <?php endforeach; endif;?>
          </div>
        </div>
      </div>
    </div>
  </div>

  <!-- KPI -->
  <div class="kpi-grid">
    <div class="kpi kp">
      <div class="kpi-val"><?=number_format($stats['total_revenue']??0,0)?> DT</div>
      <div class="kpi-lbl">Chiffre d'affaires</div>
      <div class="kpi-sub up">Mois : <?=number_format($stats['month_revenue']??0,0)?> DT</div>
    </div>
    <div class="kpi kg">
      <div class="kpi-val"><?=(int)($stats['total_orders']??0)?></div>
      <div class="kpi-lbl">Commandes totales</div>
      <div class="kpi-sub up">Aujourd'hui : <?=(int)($stats['today_orders']??0)?></div>
    </div>
    <div class="kpi ka">
      <div class="kpi-val"><?=(int)($stats['pending']??0)?></div>
      <div class="kpi-lbl">En attente</div>
      <div class="kpi-sub dn"><?=(int)($stats['cancelled']??0)?> annulée(s)</div>
    </div>
    <div class="kpi kb">
      <div class="kpi-val"><?=(int)($stats['delivered']??0)?></div>
      <div class="kpi-lbl">Livraisons effectuées</div>
      <div class="kpi-sub up">Semaine : <?=number_format($stats['week_revenue']??0,0)?> DT</div>
    </div>
  </div>

  <!-- Charts -->
  <div class="charts-row">
    <div class="ccard">
      <h3>Revenus — 12 derniers mois</h3>
      <div class="cwrap"><canvas id="rchart"></canvas></div>
    </div>
    <div class="ccard">
      <h3>Commandes par statut</h3>
      <div class="cwrap"><canvas id="pchart"></canvas></div>
    </div>
  </div>

  <!-- Tables -->
  <div class="bot-row">
    <div class="tcard">
      <h3>Commandes récentes <a href="orders.php">Voir tout →</a></h3>
      <table>
        <thead><tr><th>N°</th><th>Client</th><th>Total</th><th>Statut</th><th>Date</th></tr></thead>
        <tbody>
        <?php
        $sc=['pending'=>['#fef5e7','#f39c12'],'confirmed'=>['#ebf5fb','#3498db'],'processing'=>['#f4ecf7','#9b59b6'],'shipped'=>['#e8f8f5','#1abc9c'],'delivered'=>['#eafaf1','#27ae60'],'cancelled'=>['#fdedec','#e74c3c']];
        $sl=['pending'=>'En attente','confirmed'=>'Confirmée','processing'=>'Préparation','shipped'=>'Expédiée','delivered'=>'Livrée','cancelled'=>'Annulée'];
        foreach($recentOrders as $o):
          $c=$sc[$o['status']]??['#eee','#999'];
        ?>
        <tr>
          <td><a href="orders.php?id=<?=$o['id']?>" style="color:#6b3fa0;text-decoration:none;font-weight:600"><?=h($o['order_number'])?></a></td>
          <td><?=h($o['customer_name'])?></td>
          <td><strong><?=number_format($o['total'],2)?> DT</strong></td>
          <td><span class="sb" style="background:<?=$c[0]?>;color:<?=$c[1]?>"><?=$sl[$o['status']]??$o['status']?></span></td>
          <td style="color:#888"><?=date('d/m/Y',strtotime($o['created_at']))?></td>
        </tr>
        <?php endforeach;?>
        <?php if(empty($recentOrders)):?>
          <tr><td colspan="5" style="text-align:center;padding:1.5rem;color:#888">Aucune commande</td></tr>
        <?php endif;?>
        </tbody>
      </table>
    </div>

    <div class="tcard">
      <h3>Top produits <a href="products.php">Gérer →</a></h3>
      <table>
        <thead><tr><th>Produit</th><th>Vendus</th><th>CA</th></tr></thead>
        <tbody>
        <?php foreach($topProducts as $p):?>
          <tr>
            <td style="font-size:.8rem"><?=h($p['name'])?></td>
            <td><strong><?=(int)$p['qty']?></strong></td>
            <td style="color:#6b3fa0;font-weight:600"><?=number_format($p['revenue'],0)?> DT</td>
          </tr>
        <?php endforeach;?>
        <?php if(empty($topProducts)):?>
          <tr><td colspan="3" style="text-align:center;padding:1.5rem;color:#888">Pas encore de données</td></tr>
        <?php endif;?>
        </tbody>
      </table>
    </div>
  </div>

</main>
</div>

<script src="https://cdnjs.cloudflare.com/ajax/libs/Chart.js/4.4.1/chart.umd.min.js"></script>
<script>
var months=<?=$months?>, revenues=<?=$revenues?>, orderCts=<?=$orderCounts?>;
var pieLabels=<?=$pieLabels?>, pieData=<?=$pieData?>, pieColors=<?=$pieColors?>;

new Chart(document.getElementById('rchart'),{
  data:{labels:months,datasets:[
    {type:'bar',label:'Revenus (DT)',data:revenues,backgroundColor:'rgba(107,63,160,.15)',borderColor:'rgba(107,63,160,.6)',borderWidth:1.5,borderRadius:6,yAxisID:'y'},
    {type:'line',label:'Commandes',data:orderCts,borderColor:'#e879f9',backgroundColor:'transparent',borderWidth:2,pointRadius:3,pointBackgroundColor:'#e879f9',tension:.4,yAxisID:'y2'}
  ]},
  options:{responsive:true,maintainAspectRatio:false,
    plugins:{legend:{position:'bottom',labels:{font:{size:10},boxWidth:10}}},
    scales:{y:{position:'left',grid:{color:'rgba(0,0,0,.04)'},ticks:{font:{size:9}}},y2:{position:'right',grid:{display:false},ticks:{font:{size:9}}},x:{grid:{display:false},ticks:{font:{size:9}}}}}
});

new Chart(document.getElementById('pchart'),{
  type:'doughnut',
  data:{labels:pieLabels,datasets:[{data:pieData,backgroundColor:pieColors,borderWidth:2,borderColor:'#fff',hoverOffset:5}]},
  options:{responsive:true,maintainAspectRatio:false,cutout:'65%',plugins:{legend:{position:'bottom',labels:{font:{size:10},boxWidth:10,padding:8}}}}
});

var lastTs=<?=time()?>;
function toggleN(){document.getElementById('ndrop').classList.toggle('open');}
document.addEventListener('click',function(e){if(!e.target.closest('.notif-wrap'))document.getElementById('ndrop').classList.remove('open');});
async function markRead(id){
  var fd=new FormData();fd.append('action','mark_read');fd.append('id',id);
  await fetch('../php/notifications.php',{method:'POST',body:fd});
  var el=document.querySelector('.nitem[data-id="'+id+'"]');
  if(el){el.classList.remove('unread');var d=el.querySelector('.ndot');if(d)d.remove();}
  refreshBadge();
}
async function markAllRead(){
  var fd=new FormData();fd.append('action','mark_all_read');
  await fetch('../php/notifications.php',{method:'POST',body:fd});
  document.querySelectorAll('.nitem').forEach(function(el){el.classList.remove('unread');var d=el.querySelector('.ndot');if(d)d.remove();});
  document.getElementById('nbadge') && document.getElementById('nbadge').remove();
}
function refreshBadge(){
  var n=document.querySelectorAll('.nitem.unread').length;
  var b=document.getElementById('nbadge');
  if(!n&&b)b.remove();
  else if(b)b.textContent=n;
}
setInterval(async function(){
  try{
    var r=await fetch('../php/notifications.php?since='+lastTs);
    var d=await r.json();
    lastTs=d.server_time;
    if(d.unread>0){
      var b=document.getElementById('nbadge');
      if(!b){b=document.createElement('span');b.id='nbadge';b.className='notif-badge';document.getElementById('nbell').appendChild(b);}
      b.textContent=d.unread;
    }else{var b2=document.getElementById('nbadge');if(b2)b2.remove();}
  }catch(e){}
},30000);
</script>
</body>
</html>
