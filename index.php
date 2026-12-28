<?php require 'inc.php';
$st = req('SELECT COUNT(*) n, COALESCE(SUM(stock),0) u, COALESCE(SUM(stock*prix),0) v, COALESCE(SUM(stock<?),0) f FROM articles WHERE actif=1', [SEUIL])->fetch();
$jour = req("SELECT COALESCE(SUM(quantite),0) q, COALESCE(SUM(quantite*prix_unitaire),0) t FROM mouvements WHERE type='vente' AND DATE(date_mvt)=CURDATE()")->fetch();
$ventes = req("SELECT DATE(date_mvt) d, SUM(quantite*prix_unitaire) t FROM mouvements WHERE type='vente' AND date_mvt>=CURDATE()-INTERVAL 6 DAY GROUP BY d")->fetchAll(PDO::FETCH_KEY_PAIR);
$max = max([1, ...array_values($ventes)]);
haut('Tableau de bord'); ?>
<section class="accueil mb-4"><div><h2 class="display-6 fw-bold">Bienvenue</h2>
<p><?= date('d/m/Y') ?>, connecté : <?= h($_SESSION['user']) ?></p>
<a href="vente.php" class="btn btn-warning btn-lg">Nouvelle vente</a>
<a href="articles.php" class="btn btn-outline-light btn-lg">Voir les articles</a></div>
<div class="dessin d-none d-md-flex"><i class="bi bi-pc-display"></i><i class="bi bi-printer"></i><i class="bi bi-upc-scan"></i></div></section>
<div class="row g-3 mb-4">
<?php foreach ([['Articles',$st['n'],$st['u'].' unités','box-seam'],['Ventes du jour',$jour['q'],dh($jour['t']),'cart-check'],['Stock faible',$st['f'],'moins de '.SEUIL,'exclamation-triangle'],['Valeur du stock',dh($st['v']),'au prix de vente','cash-stack']] as [$t,$n,$d,$i]): ?>
<div class="col-sm-6 col-lg-3"><div class="card carte h-100"><div class="card-body d-flex justify-content-between align-items-center">
<div><?= $t ?><div class="fs-2 fw-bold"><?= $n ?></div><small><?= $d ?></small></div><i class="bi bi-<?= $i ?>"></i></div></div></div>
<?php endforeach ?></div>
<h2 class="h4">Ventes des 7 derniers jours</h2>
<div class="card carte card-body"><div class="graphe">
<?php for ($i = 6; $i >= 0; $i--): $d = date('Y-m-d', strtotime("-$i day")); $t = $ventes[$d] ?? 0; ?>
<div><small><?= dh($t) ?></small><span style="height:<?= round($t / $max * 160) ?>px"></span><small><?= date('d/m', strtotime($d)) ?></small></div>
<?php endfor ?></div></div>
<?php bas();
