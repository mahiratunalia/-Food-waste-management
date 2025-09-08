<?php
require_once __DIR__.'/auth.php'; requireLogin(['KitchenStaff','Manager','Auditor']);
require_once __DIR__.'/db_connect.php';
require __DIR__.'/auth.php'; require __DIR__.'/db_connect.php'; ?>
<!doctype html><meta charset="utf-8"><title>Daily Summary</title>
<style>
body{font-family:Arial;max-width:980px;margin:24px auto;padding:0 16px}
.controls{margin:10px 0} input[type=date]{padding:6px;border:1px solid #ddd;border-radius:6px} button{padding:6px 12px;border:0;border-radius:6px;background:#1976d2;color:#fff}
.grid{display:grid;grid-template-columns:1fr 1fr;gap:24px}
.card{border:1px solid #eee;border-radius:10px;padding:16px}
.barrow{display:flex;align-items:center;gap:10px;margin:8px 0}
.label{width:160px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.bar{flex:1;height:18px;border-radius:9px;background:linear-gradient(90deg,#64b5f6,#1e88e5)}
.bar.alt{background:linear-gradient(90deg,#ffb74d,#fb8c00)}
.val{width:120px;text-align:right}
</style>
<h2>Daily Summary</h2>
<?php $date=$_GET['date']??date('Y-m-d'); $loc=$_SESSION['LocationID']??1; ?>
<form class="controls" method="get">Date: <input type="date" name="date" value="<?=$date?>"> <button>View</button></form>
<?php
$tot=$conn->prepare("SELECT COALESCE(SUM(wr.Quantity),0) qty, COALESCE(SUM(wr.Quantity*fi.UnitCost),0) cost, COUNT(*) cnt FROM WasteRecord wr JOIN Fooditem fi ON fi.ItemID=wr.ItemID WHERE wr.LocationID=? AND wr.WasteDate=?");
$tot->bind_param('is',$loc,$date); $tot->execute(); $T=$tot->get_result()->fetch_assoc();


$cat=$conn->prepare("SELECT fi.Category c, SUM(wr.Quantity) q FROM WasteRecord wr JOIN Fooditem fi ON fi.ItemID=wr.ItemID WHERE wr.LocationID=? AND wr.WasteDate=? GROUP BY fi.Category ORDER BY q DESC");
$cat->bind_param('is',$loc,$date); $cat->execute(); $CAT=$cat->get_result()->fetch_all(MYSQLI_ASSOC);


$rea=$conn->prepare("SELECT COALESCE(w.Description,'Unspecified') r, SUM(wr.Quantity) q FROM WasteRecord wr LEFT JOIN Wastereason w ON w.ReasonID=wr.ReasonID WHERE wr.LocationID=? AND wr.WasteDate=? GROUP BY wr.ReasonID ORDER BY q DESC");
$rea->bind_param('is',$loc,$date); $rea->execute(); $REA=$rea->get_result()->fetch_all(MYSQLI_ASSOC);


$maxC = $CAT ? max(array_column($CAT,'q')) : 1;
$maxR = $REA ? max(array_column($REA,'q')) : 1;
?>
<div class="grid">
  <div class="card">
    <h3>Totals</h3>
    <p><strong>Total waste:</strong> <?=number_format($T['qty'],1)?> kg</p>
    <p><strong>Cost impact:</strong> $<?=number_format($T['cost'],2)?></p>
    <p><strong>Events:</strong> <?=$T['cnt']?></p>
  </div>
  <div class="card">
    <h3>By category</h3>
    <?php if(!$CAT): ?><p>No data.</p><?php endif; ?>
    <?php foreach($CAT as $row): $w=max(4,intval(($row['q']/$maxC)*100)); ?>
      <div class="barrow"><div class="label"><?=htmlspecialchars($row['c'])?></div><div class="bar" style="width:<?=$w?>%"></div><div class="val"><?=number_format($row['q'],1)?> kg</div></div>
    <?php endforeach; ?>
  </div>
</div>
<div class="grid" style="margin-top:20px">
  <div class="card">
    <h3>By reason</h3>
    <?php if(!$REA): ?><p>No data.</p><?php endif; ?>
    <?php foreach($REA as $row): $w=max(4,intval(($row['q']/$maxR)*100)); ?>
      <div class="barrow"><div class="label"><?=htmlspecialchars($row['r'])?></div><div class="bar alt" style="width:<?=$w?>%"></div><div class="val"><?=number_format($row['q'],1)?> kg</div></div>
    <?php endforeach; ?>
  </div>
  <div class="card">
    <h3>Recent entries</h3>
    <ul>
      <?php
      $list=$conn->prepare("SELECT wr.WasteTime t, fi.Name n, wr.Quantity q FROM WasteRecord wr JOIN Fooditem fi ON fi.ItemID=wr.ItemID WHERE wr.LocationID=? AND wr.WasteDate=? ORDER BY wr.WasteTime DESC LIMIT 8");
      $list->bind_param('is',$loc,$date); $list->execute(); $rs=$list->get_result();
      if($rs->num_rows===0){ echo '<li>No entries.</li>'; } else { while($r=$rs->fetch_assoc()){ echo '<li>'.htmlspecialchars($r['t'].' — '.$r['n']).': '.number_format($r['q'],1).' kg</li>'; } }
      ?>
    </ul>
  </div>
</div>