<?php
require_once __DIR__ . '/includes/auth.php';
$admin = require_admin();
$pdo = db();

/** Un type de catégorie est compatible si tous les types de transactions déjà présents y sont acceptés. */
function cat_compatible(string $catType, array $usedTypes): bool { return $catType === 'both' || !array_diff($usedTypes, [$catType]); }
function cat_used_types(int $cid): array {
    $s = db()->prepare('SELECT DISTINCT type FROM transactions WHERE category_id=?'); $s->execute([$cid]);
    return array_column($s->fetchAll(), 'type');
}
function predefined(int $id): ?array {
    $s = db()->prepare('SELECT * FROM categories WHERE id=? AND user_id IS NULL'); $s->execute([$id]); return $s->fetch() ?: null;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $action = post_str('action'); $id = (int)($_POST['id'] ?? 0);

    if ($action === 'save') {
        $name = trim(post_str('name')); $type = post_str('type'); $color = strtolower(post_str('color'));
        $err = null; $existing = null;
        if (mb_strlen($name) < 2 || mb_strlen($name) > 60) $err = 'Le nom doit contenir 2 à 60 caractères.';
        elseif (!in_array($type, ['income', 'expense', 'both'], true)) $err = 'Type invalide.';
        elseif (!preg_match('/^#[0-9a-f]{6}$/', $color)) $err = 'Couleur invalide.';
        else {
            $s = $pdo->prepare('SELECT 1 FROM categories WHERE user_id IS NULL AND LOWER(name)=LOWER(?) AND id<>?'); $s->execute([$name, $id]);
            if ($s->fetch()) $err = 'Une catégorie avec ce nom existe déjà.';
        }
        if (!$err && $id > 0) {
            $existing = predefined($id);
            if (!$existing) $err = 'Catégorie introuvable.';
            elseif (!cat_compatible($type, cat_used_types($id))) $err = 'Changement de type impossible : des transactions existantes utilisent cette catégorie avec un autre type.';
            elseif ($type === 'income') {
                $s = $pdo->prepare('SELECT 1 FROM budgets WHERE category_id=? LIMIT 1'); $s->execute([$id]);
                if ($s->fetch()) $err = 'Impossible de passer en « Revenu » : des budgets utilisent cette catégorie.';
            }
        }
        if ($err) { flash('error', $err); redirect('categories.php'); }
        if ($id > 0) {
            $pdo->prepare('UPDATE categories SET name=?, type=?, color=? WHERE id=? AND user_id IS NULL')->execute([$name, $type, $color, $id]);
            flash('success', 'Catégorie modifiée.');
        } else {
            $pdo->prepare('INSERT INTO categories (user_id,name,type,color) VALUES (NULL,?,?,?)')->execute([$name, $type, $color]);
            flash('success', 'Catégorie ajoutée.');
        }
        redirect('categories.php');
    }

    if ($action === 'delete') {
        $cat = predefined($id);
        if (!$cat) { flash('error', 'Catégorie introuvable.'); redirect('categories.php'); }
        $s = $pdo->prepare('SELECT COUNT(*) FROM transactions WHERE category_id=?'); $s->execute([$id]); $uses = (int)$s->fetchColumn();
        $to = (int)($_POST['reassign_to'] ?? 0);
        if ($uses > 0) {
            $target = $to !== $id ? predefined($to) : null;
            if (!$target) { flash('error', 'Choisissez une catégorie de remplacement pour conserver les transactions existantes.'); redirect('categories.php'); }
            if (!cat_compatible($target['type'], cat_used_types($id))) { flash('error', 'La catégorie de remplacement n\'est pas compatible avec le type des transactions concernées.'); redirect('categories.php'); }
        }
        $pdo->beginTransaction();
        try {
            if ($uses > 0) $pdo->prepare('UPDATE transactions SET category_id=? WHERE category_id=?')->execute([$to, $id]);
            $pdo->prepare('DELETE FROM categories WHERE id=? AND user_id IS NULL')->execute([$id]);   // budgets liés supprimés en cascade
            $pdo->commit();
            flash('success', 'Catégorie supprimée' . ($uses > 0 ? ' — ' . $uses . ' transaction(s) réaffectée(s).' : '.'));
        } catch (Throwable $ex) { $pdo->rollBack(); flash('error', 'Suppression impossible.'); }
        redirect('categories.php');
    }
    redirect('categories.php');
}

$rows = $pdo->query("SELECT c.*,
    (SELECT COUNT(*) FROM transactions t WHERE t.category_id=c.id) AS uses,
    (SELECT COUNT(*) FROM budgets b WHERE b.category_id=c.id) AS budgets
    FROM categories c WHERE c.user_id IS NULL ORDER BY c.name")->fetchAll();
$custom = (int)$pdo->query('SELECT COUNT(*) FROM categories WHERE user_id IS NOT NULL')->fetchColumn();
$labels = ['income' => 'Revenu', 'expense' => 'Dépense', 'both' => 'Mixte'];

$pageTitle = 'Categories Management'; $active = 'categories';
include __DIR__ . '/includes/header.php';
?>
<div class="page-actions">
  <p class="muted" style="margin:0"><?= count($rows) ?> catégories prédéfinies · <?= $custom ?> catégorie<?= $custom > 1 ? 's' : '' ?> personnelle<?= $custom > 1 ? 's' : '' ?> créée<?= $custom > 1 ? 's' : '' ?> par les utilisateurs (non modifiables ici).</p>
  <button class="btn btn-primary" id="addCat" type="button"><i data-lucide="plus"></i>Nouvelle catégorie</button>
</div>

<div class="card table-card">
<?php if ($rows): ?>
  <div class="table-wrap"><table>
    <thead><tr><th>Catégorie</th><th>Type</th><th>Couleur</th><th class="r">Transactions</th><th class="r">Budgets</th><th class="r">Actions</th></tr></thead>
    <tbody>
    <?php foreach ($rows as $r): ?>
      <tr>
        <td><span class="dot lg" style="background:<?= e($r['color']) ?>"></span><strong><?= e($r['name']) ?></strong></td>
        <td><span class="badge type-<?= e($r['type']) ?>"><?= $labels[$r['type']] ?></span></td>
        <td><code class="color-code"><?= e($r['color']) ?></code></td>
        <td class="r"><?= (int)$r['uses'] ?></td><td class="r"><?= (int)$r['budgets'] ?></td>
        <td class="r actions">
          <button class="icon-btn edit-cat" type="button" title="Modifier" data-id="<?= (int)$r['id'] ?>" data-name="<?= e($r['name']) ?>" data-type="<?= e($r['type']) ?>" data-color="<?= e($r['color']) ?>"><i data-lucide="pencil"></i></button>
          <button class="icon-btn danger del-cat" type="button" title="Supprimer" data-id="<?= (int)$r['id'] ?>" data-name="<?= e($r['name']) ?>" data-uses="<?= (int)$r['uses'] ?>" data-budgets="<?= (int)$r['budgets'] ?>" data-type="<?= e($r['type']) ?>"><i data-lucide="trash-2"></i></button>
        </td>
      </tr>
    <?php endforeach; ?></tbody></table></div>
<?php else: ?><div class="empty"><i data-lucide="tags"></i><p>Aucune catégorie prédéfinie.</p></div><?php endif; ?>
</div>

<div class="modal" id="catModal" aria-hidden="true">
  <div class="modal-box">
    <div class="modal-head"><h3 id="catModalTitle">Nouvelle catégorie</h3><button class="icon-btn" type="button" data-close><i data-lucide="x"></i></button></div>
    <form method="post">
      <?= csrf_field() ?><input type="hidden" name="action" value="save"><input type="hidden" name="id" id="cat_id" value="0">
      <label>Nom<input name="name" id="cat_name" required minlength="2" maxlength="60"></label>
      <div class="row2">
        <label>Type<select name="type" id="cat_type"><option value="expense">Dépense</option><option value="income">Revenu</option><option value="both">Mixte</option></select></label>
        <label>Couleur<input type="color" name="color" id="cat_color" value="#2563eb" class="color-input"></label>
      </div>
      <p class="muted tiny">Le changement de type est refusé si des transactions existantes deviendraient incohérentes.</p>
      <div class="modal-foot"><button class="btn btn-ghost" type="button" data-close>Annuler</button><button class="btn btn-primary" type="submit">Enregistrer</button></div>
    </form>
  </div>
</div>

<!-- Suppression sans transaction liée : modale de confirmation générique -->
<form method="post" id="catDeleteSimple" data-confirm-modal="" data-confirm-title="Supprimer la catégorie" data-confirm-label="Supprimer" data-variant="danger" hidden>
  <?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" id="cds_id" value="0">
</form>

<!-- Suppression avec transactions liées : réaffectation obligatoire -->
<div class="modal" id="catDeleteModal" aria-hidden="true">
  <div class="modal-box">
    <div class="modal-head"><h3>Supprimer « <span id="cdm_name"></span> »</h3><button class="icon-btn" type="button" data-close><i data-lucide="x"></i></button></div>
    <form method="post">
      <?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" id="cdm_id" value="0">
      <div class="alert alert-warn mini"><i data-lucide="triangle-alert"></i><span id="cdm_info"></span></div>
      <label>Réaffecter les transactions vers
        <select name="reassign_to" id="cdm_target" required>
          <?php foreach ($rows as $r): ?><option value="<?= (int)$r['id'] ?>" data-type="<?= e($r['type']) ?>"><?= e($r['name']) ?> (<?= $labels[$r['type']] ?>)</option><?php endforeach; ?>
        </select></label>
      <div class="modal-foot"><button class="btn btn-ghost" type="button" data-close>Annuler</button><button class="btn btn-danger" type="submit">Réaffecter et supprimer</button></div>
    </form>
  </div>
</div>
<?php include __DIR__ . '/includes/footer.php'; ?>
