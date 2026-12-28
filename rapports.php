<?php require 'inc.php';
$du = $_GET['du'] ?? date('Y-m-01'); $au = $_GET['au'] ?? date('Y-m-d'); $type = $_GET['type'] ?? '';
$titres = ['vente'=>'Ventes', 'entree'=>'Entrées', 'sortie'=>'Sorties', 'stock'=>'État du stock'];
haut('Rapports'); ?>
<form class="card card-body mb-3 no-print"><div class="row g-2">
<div class="col-md-3">Du <input type="date" name="du" value="<?= h($du) ?>" class="form-control"></div>
<div class="col-md-3">Au <input type="date" name="au" value="<?= h($au) ?>" class="form-control"></div>
<div class="col-md-3">Type <select name="type" class="form-select"><option value="">Tous les mouvements</option>
<?php foreach ($titres as $k => $v): ?><option value="<?= $k ?>" <?= $type === $k ? 'selected' : '' ?>><?= $v ?></option><?php endforeach ?></select></div>
<div class="col-md-3 d-flex align-items-end gap-2"><button class="btn btn-primary">Afficher</button>
<button type="button" onclick="window.print()" class="btn btn-outline-secondary"><i class="bi bi-printer"></i> Imprimer</button></div></div></form>
<?php if ($type === 'stock'): $v = 0; ?>
<h2 class="h5">État du stock au <?= date('d/m/Y H:i') ?></h2>
<table class="table table-bordered bg-white"><tr><th>Code</th><th>Article</th><th>Catégorie</th><th>Stock</th><th>Prix</th><th>Valeur</th></tr>
<?php foreach (req('SELECT * FROM articles WHERE actif=1 ORDER BY categorie,nom') as $a): $x = $a['stock'] * $a['prix']; $v += $x; ?>
<tr><td><?= h($a['code_barre']) ?></td><td><?= h($a['nom']) ?></td><td><?= h($a['categorie']) ?></td><td><?= $a['stock'] ?></td><td><?= dh($a['prix']) ?></td><td><?= dh($x) ?></td></tr>
<?php endforeach ?></table><p class="h5 text-end">Valeur totale : <?= dh($v) ?></p>
<?php else:
$liste = req("SELECT m.*,a.nom FROM mouvements m JOIN articles a ON a.id=m.article_id WHERE DATE(m.date_mvt) BETWEEN ? AND ? AND (?='' OR m.type=?) ORDER BY m.id DESC", [$du, $au, $type, $type])->fetchAll();
$t = ['vente'=>[0,0], 'entree'=>[0,0], 'sortie'=>[0,0]];
foreach ($liste as $m) { $t[$m['type']][0] += $m['quantite']; $t[$m['type']][1] += $m['quantite'] * $m['prix_unitaire']; } ?>
<h2 class="h5">Du <?= date('d/m/Y', strtotime($du)) ?> au <?= date('d/m/Y', strtotime($au)) ?></h2>
<p><?php foreach ($t as $k => [$q, $m]): ?><strong><?= $titres[$k] ?> :</strong> <?= $q ?> unité(s), <?= dh($m) ?><br><?php endforeach ?></p>
<table class="table table-bordered bg-white"><tr><th>Date</th><th>Article</th><th>Type</th><th>Qté</th><th>Montant</th><th>Par</th><th class="no-print"></th></tr>
<?php foreach ($liste as $m): ?>
<tr><td><?= date('d/m/Y H:i', strtotime($m['date_mvt'])) ?></td><td><?= h($m['nom']) ?></td><td><?= h($m['type']) ?></td><td><?= $m['quantite'] ?></td><td><?= dh($m['quantite'] * $m['prix_unitaire']) ?></td><td><?= h($m['utilisateur'] ?? '-') ?></td><td class="no-print"><a href="bon.php?op=<?= h($m['operation']) ?>"><i class="bi bi-printer"></i></a></td></tr>
<?php endforeach ?></table>
<?php endif; bas();
