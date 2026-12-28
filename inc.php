<?php
session_name('STOCKSESS'); session_start();
const SEUIL = 10;
$db = new PDO('mysql:host=localhost;dbname=stock_info;charset=utf8mb4', 'root', '', [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
]);
$_SESSION['jeton'] ??= bin2hex(random_bytes(16));
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !hash_equals($_SESSION['jeton'], $_POST['jeton'] ?? '')) exit('Session expirée, rechargez la page.');

$db->exec('CREATE TABLE IF NOT EXISTS utilisateurs (id INT AUTO_INCREMENT PRIMARY KEY, login VARCHAR(50) NOT NULL UNIQUE, mdp VARCHAR(255) NOT NULL)');
// Mise à jour automatique de la base
if (!$db->query("SHOW COLUMNS FROM utilisateurs LIKE 'role'")->fetch()) $db->exec("ALTER TABLE utilisateurs ADD role VARCHAR(10) NOT NULL DEFAULT 'user'");
if (!$db->query("SHOW COLUMNS FROM articles LIKE 'actif'")->fetch()) $db->exec('ALTER TABLE articles ADD actif TINYINT NOT NULL DEFAULT 1');
// S'il n'y a aucun admin, le premier compte le devient
if (!$db->query("SELECT 1 FROM utilisateurs WHERE role='admin'")->fetch()) $db->exec("UPDATE utilisateurs SET role='admin' ORDER BY id LIMIT 1");

if (!$db->query("SHOW COLUMNS FROM mouvements LIKE 'operation'")->fetch()) {
    $db->exec('ALTER TABLE mouvements ADD operation VARCHAR(30), ADD utilisateur VARCHAR(50)');
    $db->exec("UPDATE mouvements SET operation=CONCAT('M',id)");
}
function num_operation() { static $n; return $n ??= date('ymdHis').'-'.random_int(100, 999); }
$moi = null;
if (!empty($_SESSION['user'])) {
    $s = $db->prepare('SELECT * FROM utilisateurs WHERE login=?'); $s->execute([$_SESSION['user']]); $moi = $s->fetch();
    if (!$moi) unset($_SESSION['user']);
}
if (!defined('PUBLIQUE') && !$moi) { header('Location: login.php'); exit; }
function admin() { global $moi; return $moi && $moi['role'] === 'admin'; }

function dh($n) { return number_format((float)$n, 2, ',', ' ').' DH'; }
function h($s) { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }
function jeton() { return '<input type="hidden" name="jeton" value="'.$_SESSION['jeton'].'">'; }
function req($sql, $p = []) { global $db; $s = $db->prepare($sql); $s->execute($p); return $s; }
function article($code) { return req('SELECT * FROM articles WHERE actif=1 AND code_barre=?', [trim($code)])->fetch(); }
function retour($page, $msg, $type = 'success') { $_SESSION['flash'] = [$type, $msg]; header("Location: $page"); exit; }

// Modifie le stock et enregistre le mouvement. Renvoie false si le stock est insuffisant.
function mouvement($a, $type, $q) {
    $signe = $type === 'entree' ? 1 : -1;
    if ($signe > 0) req('UPDATE articles SET stock=stock+? WHERE id=?', [$q, $a['id']]);
    elseif (!req('UPDATE articles SET stock=stock-? WHERE id=? AND stock>=?', [$q, $a['id'], $q])->rowCount()) return false;
    req('INSERT INTO mouvements(article_id,type,quantite,prix_unitaire,operation,utilisateur) VALUES(?,?,?,?,?,?)', [$a['id'], $type, $q, $a['prix'], num_operation(), $_SESSION['user']]);
    return true;
}

function haut($titre) { ?>
<!doctype html><html lang="fr"><head><meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= h($titre) ?></title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
<link href="style.css" rel="stylesheet"></head><body>
<nav class="navbar navbar-expand-lg navbar-dark barre"><div class="container">
<a class="navbar-brand fw-bold" href="index.php">Stock IT</a>
<button class="navbar-toggler" data-bs-toggle="collapse" data-bs-target="#menu"><span class="navbar-toggler-icon"></span></button>
<div class="collapse navbar-collapse" id="menu"><div class="navbar-nav">
<?php if (!empty($_SESSION['user'])) foreach ([['index','speedometer2','Tableau de bord'],['vente','cart3','Vente'],['mouvement','arrow-left-right','Entrées / sorties'],['articles','pc-display','Articles'],['rapports','file-earmark-bar-graph','Rapports'],...(admin() ? [['utilisateurs','people','Utilisateurs']] : []),['logout','box-arrow-right','Déconnexion']] as [$p,$i,$l]): ?>
<a class="nav-link <?= basename($_SERVER['PHP_SELF'])==="$p.php" ? 'actif' : '' ?>" href="<?= $p ?>.php"><i class="bi bi-<?= $i ?>"></i> <?= $l ?></a>
<?php endforeach ?></div></div></div></nav>
<main class="container py-4"><h1 class="h3 mb-3"><?= h($titre) ?></h1>
<?php if (isset($_SESSION['flash'])) { [$t, $m] = $_SESSION['flash']; unset($_SESSION['flash']); echo '<div class="alert alert-'.$t.'">'.h($m).'</div>'; }
}

function bas() {
    $faibles = empty($_SESSION['user']) ? [] : req('SELECT nom,stock FROM articles WHERE actif=1 AND stock<? ORDER BY stock', [SEUIL])->fetchAll(); ?>
</main>
<?php if ($faibles): ?>
<footer class="alerte"><strong><i class="bi bi-exclamation-triangle-fill"></i> Attention, stock faible (moins de <?= SEUIL ?>) :</strong>
<?php foreach ($faibles as $f): ?><span class="badge text-bg-light"><?= h($f['nom']) ?> : <?= $f['stock'] ?></span> <?php endforeach ?>
</footer>
<?php endif ?>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body></html>
<?php }
