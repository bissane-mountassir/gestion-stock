<?php require 'inc.php';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!admin()) retour('articles.php', 'Réservé à l’administrateur.', 'danger');
    if (isset($_POST['supprimer'])) {
        req('UPDATE articles SET actif=0 WHERE id=?', [$_POST['supprimer']]);
        retour('articles.php', 'Article supprimé (historique conservé).');
    }
    $id = (int)$_POST['id']; $code = trim($_POST['code']); $nom = trim($_POST['nom']);
    $prix = (float)$_POST['prix']; $q = max(0, (int)($_POST['stock'] ?? 0));
    if ($code === '' || $nom === '' || $prix < 0) retour('articles.php', 'Vérifiez le code-barres, le nom et le prix.', 'danger');
    $autre = req('SELECT * FROM articles WHERE code_barre=? AND id<>?', [$code, $id])->fetch();
    if ($autre && ($id || $autre['actif'])) retour('articles.php', 'Ce code-barres est déjà utilisé.', 'danger');
    $v = [$code, $nom, trim($_POST['categorie']), $prix];
    if ($id) {
        req('UPDATE articles SET code_barre=?,nom=?,categorie=?,prix=? WHERE id=?', [...$v, $id]);
        if ($q) {
            mouvement(article($code), 'entree', $q);
            retour('bon.php?op='.num_operation(), "Article modifié, $q unité(s) ajoutée(s) au stock.");
        }
        retour('articles.php', 'Article modifié.');
    }
    if ($autre) req('UPDATE articles SET code_barre=?,nom=?,categorie=?,prix=?,actif=1 WHERE id=?', [...$v, $autre['id']]);
    else req('INSERT INTO articles(code_barre,nom,categorie,prix) VALUES(?,?,?,?)', $v);
    if ($q) mouvement(article($code), 'entree', $q);
    retour('articles.php', 'Article ajouté.');
}
$e = req('SELECT * FROM articles WHERE actif=1 AND id=?', [$_GET['id'] ?? 0])->fetch() ?: [];
$r = '%'.($_GET['r'] ?? '').'%';
$liste = req('SELECT * FROM articles WHERE actif=1 AND (nom LIKE ? OR code_barre LIKE ? OR categorie LIKE ?) ORDER BY nom', [$r, $r, $r]);
haut('Articles'); ?>
<?php if (admin()): ?>
<form method="post" action="articles.php" class="card card-body mb-3"><?= jeton() ?><input type="hidden" name="id" value="<?= $e['id'] ?? 0 ?>"><div class="row g-2">
<div class="col-md-3"><input id="code" name="code" class="form-control" placeholder="Code-barres (scanner)" value="<?= h($e['code_barre'] ?? '') ?>" required autofocus></div>
<div class="col-md-3"><input name="nom" class="form-control" placeholder="Nom de l’article" value="<?= h($e['nom'] ?? '') ?>" required></div>
<div class="col-md-2"><input name="categorie" class="form-control" placeholder="Catégorie" value="<?= h($e['categorie'] ?? '') ?>"></div>
<div class="col-md-2"><input name="prix" type="number" step="0.01" min="0" class="form-control" placeholder="Prix (DH)" value="<?= h($e['prix'] ?? '') ?>" required></div>
<div class="col-md-1"><input name="stock" type="number" min="0" class="form-control" placeholder="<?= $e ? '+ Qté' : 'Qté' ?>" title="<?= $e ? 'Quantité à ajouter au stock' : 'Quantité de départ' ?>"></div>
<div class="col-md-1"><button class="btn btn-primary w-100"><?= $e ? 'Modifier' : 'Ajouter' ?></button></div></div>
<?php if ($e): ?><a href="articles.php" class="mt-2">Annuler la modification</a><small class="text-muted">Stock actuel : <?= $e['stock'] ?>. Saisissez dans « + Qté » le nombre d’unités à ajouter.</small><?php endif ?></form>
<?php endif ?>
<form class="mb-2"><input name="r" class="form-control" placeholder="Rechercher puis Entrée" value="<?= h($_GET['r'] ?? '') ?>"></form>
<div class="table-responsive"><table class="table table-hover bg-white">
<tr><th>Code-barres</th><th>Nom</th><th>Catégorie</th><th>Prix</th><th>Stock</th><th></th></tr>
<?php foreach ($liste as $a): ?>
<tr class="<?= $a['stock'] < SEUIL ? 'table-danger' : '' ?>"><td><?= h($a['code_barre']) ?></td><td><?= h($a['nom']) ?></td><td><?= h($a['categorie']) ?></td><td><?= dh($a['prix']) ?></td><td><?= $a['stock'] ?></td><td class="text-end">
<?php if (admin()): ?><a href="articles.php?id=<?= $a['id'] ?>" class="btn btn-sm btn-outline-primary">Modifier</a>
<form method="post" class="d-inline" onsubmit="return confirm('Supprimer cet article ?')"><?= jeton() ?><button name="supprimer" value="<?= $a['id'] ?>" class="btn btn-sm btn-outline-danger">Supprimer</button></form><?php endif ?></td></tr>
<?php endforeach ?></table></div>
<script>
document.getElementById('code')?.addEventListener('keydown', e => { if (e.key === 'Enter') { e.preventDefault(); e.target.form.nom.focus(); } });
</script>
<?php bas();
