<?php const PUBLIQUE = true; require 'inc.php';
$premier = !req('SELECT COUNT(*) FROM utilisateurs')->fetchColumn();
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $l = trim($_POST['login']); $m = $_POST['mdp'];
    if ($premier && $l !== '' && strlen($m) >= 8) req('INSERT INTO utilisateurs(login,mdp) VALUES(?,?)', [$l, password_hash($m, PASSWORD_DEFAULT)]);
    $u = req('SELECT * FROM utilisateurs WHERE login=?', [$l])->fetch();
    if ($u && password_verify($m, $u['mdp'])) { session_regenerate_id(true); $_SESSION['user'] = $u['login']; header('Location: index.php'); exit; }
    retour('login.php', $premier ? 'Mot de passe : 8 caractères minimum.' : 'Identifiants incorrects.', 'danger');
}
haut($premier ? 'Créer le compte administrateur' : 'Connexion'); ?>
<form method="post" class="card card-body col-md-4"><?= jeton() ?>
<input name="login" class="form-control mb-2" placeholder="Identifiant" required autofocus>
<input name="mdp" type="password" class="form-control mb-2" placeholder="Mot de passe" required>
<button class="btn btn-primary">Valider</button></form>
<?php bas();
