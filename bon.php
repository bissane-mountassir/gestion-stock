<?php require 'inc.php';
$l = req('SELECT m.*,a.nom,a.code_barre FROM mouvements m JOIN articles a ON a.id=m.article_id WHERE m.operation=? ORDER BY m.id', [$_GET['op'] ?? ''])->fetchAll();
if (!$l) retour('rapports.php', 'Bon introuvable.', 'danger');
$titres = ['vente'=>'Ticket de vente', 'entree'=>'Bon d’entrée', 'sortie'=>'Bon de sortie'];
$total = 0;
haut($titres[$l[0]['type']]); ?>
<p>N° <?= h($l[0]['operation']) ?><br>Date : <?= date('d/m/Y H:i', strtotime($l[0]['date_mvt'])) ?><br>Par : <?= h($l[0]['utilisateur'] ?? '-') ?></p>
<table class="table table-bordered bg-white"><tr><th>Code</th><th>Article</th><th>Qté</th><th>Prix</th><th>Total</th></tr>
<?php foreach ($l as $m): $st = $m['quantite'] * $m['prix_unitaire']; $total += $st; ?>
<tr><td><?= h($m['code_barre']) ?></td><td><?= h($m['nom']) ?></td><td><?= $m['quantite'] ?></td><td><?= dh($m['prix_unitaire']) ?></td><td><?= dh($st) ?></td></tr>
<?php endforeach ?></table>
<p class="h4 text-end">Total : <?= dh($total) ?></p>
<p class="mt-5">Signature :</p>
<button onclick="window.print()" class="btn btn-primary no-print"><i class="bi bi-printer"></i> Imprimer</button>
<a href="<?= $l[0]['type'] === 'vente' ? 'vente.php' : 'mouvement.php' ?>" class="btn btn-outline-secondary no-print">Retour</a>
<?php bas();
