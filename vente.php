<?php require 'inc.php';
$_SESSION['panier'] ??= [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['code'])) {
        $a = article($_POST['code']);
        if (!$a) retour('vente.php', 'Code-barres inconnu.', 'danger');
        $q = ($_SESSION['panier'][$a['id']] ?? 0) + 1;
        if ($q > $a['stock']) retour('vente.php', 'Stock insuffisant pour '.$a['nom'], 'danger');
        $_SESSION['panier'][$a['id']] = $q;
        header('Location: vente.php'); exit;
    }
    if (isset($_POST['retirer'])) { unset($_SESSION['panier'][$_POST['retirer']]); header('Location: vente.php'); exit; }
    if (isset($_POST['valider']) && $_SESSION['panier']) {
        $db->beginTransaction();
        foreach ($_SESSION['panier'] as $id => $q) {
            $a = req('SELECT * FROM articles WHERE id=?', [$id])->fetch();
            if (!$a['actif'] || !mouvement($a, 'vente', $q)) { $db->rollBack(); retour('vente.php', 'Vente annulée, stock insuffisant : '.$a['nom'], 'danger'); }
        }
        $db->commit();
        $_SESSION['panier'] = [];
        retour('bon.php?op='.num_operation(), 'Vente enregistrée.');
    }
}
haut('Vente'); $total = 0; ?>
<form method="post" class="mb-3"><?= jeton() ?><input name="code" class="form-control form-control-lg" placeholder="Scanner un article" required autofocus></form>
<form method="post"><?= jeton() ?><table class="table bg-white"><tr><th>Article</th><th>Prix</th><th>Qté</th><th>Sous-total</th><th></th></tr>
<?php foreach ($_SESSION['panier'] as $id => $q): $a = req('SELECT * FROM articles WHERE id=?', [$id])->fetch(); if (!$a['actif']) { unset($_SESSION['panier'][$id]); continue; } $st = $a['prix'] * $q; $total += $st; ?>
<tr><td><?= h($a['nom']) ?></td><td><?= number_format($a['prix'], 2, ',', ' ') ?></td><td><?= $q ?></td><td><?= number_format($st, 2, ',', ' ') ?></td>
<td><button name="retirer" value="<?= $id ?>" class="btn btn-sm btn-outline-danger">Retirer</button></td></tr>
<?php endforeach ?></table>
<p class="h4 text-end">Total : <?= number_format($total, 2, ',', ' ') ?> DH</p>
<div class="text-end"><button name="valider" value="1" class="btn btn-success btn-lg">Valider la vente</button></div></form>
<?php bas();
