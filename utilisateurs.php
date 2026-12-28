<?php require 'inc.php';
if (!admin()) retour('index.php', 'Réservé à l’administrateur.', 'danger');
$p = 'utilisateurs.php';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['supprimer'])) {
        if ($_POST['supprimer'] == $moi['id']) retour($p, 'Vous ne pouvez pas supprimer votre propre compte.', 'danger');
        req('DELETE FROM utilisateurs WHERE id=?', [$_POST['supprimer']]);
        retour($p, 'Compte supprimé.');
    }
    $id = (int)$_POST['id']; $l = trim($_POST['login']); $m = $_POST['mdp'];
    $role = $id == $moi['id'] || $_POST['role'] === 'admin' ? 'admin' : 'user';
    if ($l === '' || ((!$id || $m !== '') && strlen($m) < 8)) retour($p, 'Identifiant obligatoire et mot de passe de 8 caractères minimum.', 'danger');
    if (req('SELECT 1 FROM utilisateurs WHERE login=? AND id<>?', [$l, $id])->fetch()) retour($p, 'Cet identifiant existe déjà.', 'danger');
    if ($id) {
        req('UPDATE utilisateurs SET login=?,role=? WHERE id=?', [$l, $role, $id]);
        if ($m !== '') req('UPDATE utilisateurs SET mdp=? WHERE id=?', [password_hash($m, PASSWORD_DEFAULT), $id]);
        if ($id == $moi['id']) $_SESSION['user'] = $l;
    } else req('INSERT INTO utilisateurs(login,mdp,role) VALUES(?,?,?)', [$l, password_hash($m, PASSWORD_DEFAULT), $role]);
    retour($p, 'Compte enregistré.');
}
$e = req('SELECT * FROM utilisateurs WHERE id=?', [$_GET['id'] ?? 0])->fetch() ?: [];
haut('Utilisateurs'); ?>
<form method="post" action="utilisateurs.php" class="card card-body mb-3"><?= jeton() ?><input type="hidden" name="id" value="<?= $e['id'] ?? 0 ?>"><div class="row g-2">
<div class="col-md-4"><input name="login" class="form-control" placeholder="Identifiant" value="<?= h($e['login'] ?? '') ?>" required></div>
<div class="col-md-4"><input name="mdp" type="password" autocomplete="new-password" class="form-control" placeholder="<?= $e ? 'Nouveau mot de passe (facultatif)' : 'Mot de passe' ?>"></div>
<div class="col-md-2"><select name="role" class="form-select"><option value="user">Utilisateur</option><option value="admin" <?= ($e['role'] ?? '') === 'admin' ? 'selected' : '' ?>>Admin</option></select></div>
<div class="col-md-2"><button class="btn btn-primary w-100"><?= $e ? 'Modifier' : 'Ajouter' ?></button></div></div></form>
<table class="table bg-white"><tr><th>Identifiant</th><th>Rôle</th><th></th></tr>
<?php foreach (req('SELECT * FROM utilisateurs ORDER BY login') as $u): ?>
<tr><td><?= h($u['login']) ?></td><td><?= h($u['role']) ?></td><td class="text-end"><a href="utilisateurs.php?id=<?= $u['id'] ?>" class="btn btn-sm btn-outline-primary">Modifier</a>
<?php if ($u['id'] != $moi['id']): ?><form method="post" class="d-inline" onsubmit="return confirm('Supprimer ce compte ?')"><?= jeton() ?><button name="supprimer" value="<?= $u['id'] ?>" class="btn btn-sm btn-outline-danger">Supprimer</button></form><?php endif ?></td></tr>
<?php endforeach ?></table>
<?php bas();
