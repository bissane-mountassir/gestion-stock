<?php require 'inc.php';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $code = trim($_POST['code']); $nom = trim($_POST['nom']);
    $prix = (float)$_POST['prix']; $q = max(0, (int)$_POST['stock']);
    if ($code === '' || $nom === '' || $prix < 0) retour('articles.php', 'Vérifiez le code-barres, le nom et le prix.', 'danger');
    $a = article($code);
    if ($a) {
        req('UPDATE articles SET nom=?,categorie=?,prix=? WHERE id=?', [$nom, trim($_POST['categorie']), $prix, $a['id']]);
        retour('articles.php', 'Article modifié (le stock se change dans Entrées / sorties).');
    }
    req('INSERT INTO articles(code_barre,nom,categorie,prix) VALUES(?,?,?,?)', [$code, $nom, trim($_POST['categorie']), $prix]);
    if ($q) mouvement(article($code), 'entree', $q);
    retour('articles.php', 'Article ajouté.');
}
$r = '%'.($_GET['r'] ?? '').'%';
$liste = req('SELECT * FROM articles WHERE nom LIKE ? OR code_barre LIKE ? OR categorie LIKE ? ORDER BY nom', [$r, $r, $r]);
haut('Articles'); ?>
<form method="post" class="card card-body mb-3"><?= jeton() ?><div class="row g-2">
<div class="col-md-3"><input id="code" name="code" class="form-control" placeholder="Scanner le code-barres" required autofocus></div>
<div class="col-md-3"><input name="nom" class="form-control" placeholder="Nom" required></div>
<div class="col-md-2"><input name="categorie" class="form-control" placeholder="Catégorie"></div>
<div class="col-md-2"><input name="prix" type="number" step="0.01" min="0" class="form-control" placeholder="Prix (DH)" required></div>
<div class="col-md-1"><input name="stock" type="number" min="0" class="form-control" placeholder="Qté"></div>
<div class="col-md-1"><button class="btn btn-primary w-100">OK</button></div></div></form>
<form class="mb-2"><input name="r" class="form-control" placeholder="Rechercher puis Entrée" value="<?= h($_GET['r'] ?? '') ?>"></form>
<div class="table-responsive"><table class="table table-hover bg-white">
<tr><th>Code-barres</th><th>Nom</th><th>Catégorie</th><th>Prix</th><th>Stock</th></tr>
<?php foreach ($liste as $a): ?>
<tr class="<?= $a['stock'] < SEUIL ? 'table-danger' : '' ?>"><td><?= h($a['code_barre']) ?></td><td><?= h($a['nom']) ?></td><td><?= h($a['categorie']) ?></td><td><?= number_format($a['prix'], 2, ',', ' ') ?> DH</td><td><?= $a['stock'] ?></td></tr>
<?php endforeach ?></table></div>
<script>
// Le lecteur envoie "Entrée" après le code : on passe au champ suivant
document.getElementById('code').addEventListener('keydown', e => { if (e.key === 'Enter') { e.preventDefault(); e.target.form.nom.focus(); } });
</script>
<?php bas();
