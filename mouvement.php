<?php require 'inc.php';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $a = article($_POST['code']); $q = (int)$_POST['quantite'];
    $type = $_POST['type'] === 'sortie' ? 'sortie' : 'entree';
    if (!$a) retour('mouvement.php', 'Code-barres inconnu : créez d’abord l’article.', 'danger');
    if ($q < 1 || !mouvement($a, $type, $q)) retour('mouvement.php', 'Quantité invalide ou stock insuffisant.', 'danger');
    retour('bon.php?op='.num_operation(), ucfirst($type)." enregistrée : $q × ".$a['nom']);
}
haut('Entrées et sorties'); ?>
<form method="post" class="card card-body mb-3"><?= jeton() ?><div class="row g-2">
<div class="col-md-5"><input name="code" class="form-control" placeholder="Scanner le code-barres" required autofocus></div>
<div class="col-md-2"><input name="quantite" type="number" min="1" value="1" class="form-control" required></div>
<div class="col-md-3"><select name="type" class="form-select"><option value="entree">Entrée</option><option value="sortie">Sortie</option></select></div>
<div class="col-md-2"><button class="btn btn-primary w-100">Valider</button></div></div></form>
<table class="table bg-white"><tr><th>Date</th><th>Article</th><th>Type</th><th>Qté</th><th></th></tr>
<?php foreach (req('SELECT m.*,a.nom FROM mouvements m JOIN articles a ON a.id=m.article_id ORDER BY m.id DESC LIMIT 50') as $m): ?>
<tr><td><?= h($m['date_mvt']) ?></td><td><?= h($m['nom']) ?></td><td><?= h($m['type']) ?></td><td><?= $m['quantite'] ?></td><td><a href="bon.php?op=<?= h($m['operation']) ?>" class="btn btn-sm btn-outline-secondary"><i class="bi bi-printer"></i> Imprimer</a></td></tr>
<?php endforeach ?></table>
<?php bas();
