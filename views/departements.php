<?php
require_once '../includes/auth.php';
require_once '../config/database.php';

$erreur = '';
$succes = '';
$edit = null;

if (isset($_GET['edit'])) {
    $st = $pdo->prepare('SELECT * FROM departements WHERE id = ?');
    $st->execute([(int) $_GET['edit']]);
    $edit = $st->fetch();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!hash_equals($_SESSION['csrf'], $_POST['csrf'] ?? '')) die('CSRF invalide.');
    $action = $_POST['action'] ?? '';

    if ($action === 'save') {
        $id      = (int) ($_POST['id'] ?? 0);
        $nom     = trim($_POST['nom'] ?? '');
        $code    = strtoupper(trim($_POST['code'] ?? ''));
        $prefixe = (int) ($_POST['prefixe'] ?? 0);

        if ($nom === '' || $code === '' || $prefixe < 10 || $prefixe > 99) {
            $erreur = 'Nom, code et préfixe à 2 chiffres (10 à 99) obligatoires.';
        } else {
            try {
                if ($id > 0) {
                    $pdo->prepare('UPDATE departements SET nom = ?, code = ?, prefixe = ? WHERE id = ?')
                        ->execute([$nom, $code, $prefixe, $id]);
                    $succes = 'Département mis à jour.';
                } else {
                    $pdo->prepare('INSERT INTO departements (nom, code, prefixe) VALUES (?, ?, ?)')
                        ->execute([$nom, $code, $prefixe]);
                    $succes = 'Département ajouté.';
                }
                $edit = null;
            } catch (PDOException $e) {
                $erreur = 'Ce nom, code ou préfixe est déjà utilisé.';
            }
        }
    } elseif ($action === 'delete') {
        $id = (int) ($_POST['id'] ?? 0);
        $nbParcours = (int) $pdo->prepare('SELECT COUNT(*) FROM parcours WHERE departement_id = ?')->execute([$id]) ? 0 : 0;
        $st1 = $pdo->prepare('SELECT COUNT(*) FROM parcours WHERE departement_id = ?');
        $st1->execute([$id]);
        $st2 = $pdo->prepare('SELECT COUNT(*) FROM students WHERE departement_id = ?');
        $st2->execute([$id]);

        if ($st1->fetchColumn() > 0 || $st2->fetchColumn() > 0) {
            $erreur = 'Suppression refusée : ce département contient encore des parcours ou des étudiants.';
        } else {
            $pdo->prepare('DELETE FROM departements WHERE id = ?')->execute([$id]);
            $succes = 'Département supprimé.';
        }
    }
}

$departements = $pdo->query("
    SELECT d.*,
           (SELECT COUNT(*) FROM parcours p WHERE p.departement_id = d.id) AS nb_parcours,
           (SELECT COUNT(*) FROM students s WHERE s.departement_id = d.id) AS nb_etudiants
    FROM departements d
    ORDER BY d.nom
")->fetchAll();

$titre = 'Gestion des départements';
include '../includes/header.php';
?>

<div class="card">
    <h3 style="margin-bottom:1rem;"><?= $edit ? 'Modifier le département' : 'Ajouter un département' ?></h3>
    <?php if ($erreur): ?><div class="erreur"><?= htmlspecialchars($erreur) ?></div><?php endif; ?>
    <?php if ($succes): ?><div style="background:#dcfce7; color:#15803d; padding:.8rem; border-radius:8px; margin-bottom:1rem;"><?= htmlspecialchars($succes) ?></div><?php endif; ?>

    <form method="POST" class="form-grid" style="align-items:end;">
        <input type="hidden" name="csrf" value="<?= htmlspecialchars($_SESSION['csrf']) ?>">
        <input type="hidden" name="action" value="save">
        <input type="hidden" name="id" value="<?= (int) ($edit['id'] ?? 0) ?>">

        <div>
            <label>Nom du département *</label>
            <input type="text" name="nom" required value="<?= htmlspecialchars($edit['nom'] ?? '') ?>" placeholder="Ex: Sciences Économiques">
        </div>
        <div>
            <label>Code *</label>
            <input type="text" name="code" required maxlength="10" value="<?= htmlspecialchars($edit['code'] ?? '') ?>" placeholder="Ex: ECO">
        </div>
        <div>
            <label>Préfixe matricule (2 chiffres) *</label>
            <input type="number" name="prefixe" required min="10" max="99" value="<?= htmlspecialchars((string) ($edit['prefixe'] ?? '')) ?>" placeholder="Ex: 50">
        </div>
        <div style="display:flex; gap:8px;">
            <button type="submit" class="btn"><?= $edit ? 'Mettre à jour' : 'Ajouter' ?></button>
            <?php if ($edit): ?><a href="departements.php" class="btn" style="background:#64748b;">Annuler</a><?php endif; ?>
        </div>
    </form>
</div>

<div class="card">
    <h3 style="margin-bottom:1rem;">Liste des départements (<?= count($departements) ?>)</h3>
    <div class="table-wrap">
        <table>
            <tr>
                <th>Code</th>
                <th>Nom</th>
                <th>Préfixe / Plage</th>
                <th>Parcours</th>
                <th>Étudiants</th>
                <th>Actions</th>
            </tr>
            <?php foreach ($departements as $d): ?>
            <tr>
                <td><strong><?= htmlspecialchars($d['code']) ?></strong></td>
                <td><?= htmlspecialchars($d['nom']) ?></td>
                <td><span class="badge"><?= (int) $d['prefixe'] ?>000 – <?= (int) $d['prefixe'] ?>999</span></td>
                <td><?= (int) $d['nb_parcours'] ?> <?= (int) $d['nb_parcours'] < 2 ? '<small style="color:#dc2626;">(min. 2 requis)</small>' : '' ?></td>
                <td><?= (int) $d['nb_etudiants'] ?></td>
                <td>
                    <a href="departements.php?edit=<?= (int) $d['id'] ?>" class="btn-sm btn-modifier">✏️ Modifier</a>
                    <button type="button" class="btn-sm btn-supprimer" onclick="supprimerDep(<?= (int) $d['id'] ?>, '<?= htmlspecialchars(addslashes($d['nom'])) ?>')">🗑️ Supprimer</button>
                </td>
            </tr>
            <?php endforeach; ?>
        </table>
    </div>
</div>

<form id="formDelDep" method="POST" style="display:none;">
    <input type="hidden" name="csrf" value="<?= htmlspecialchars($_SESSION['csrf']) ?>">
    <input type="hidden" name="action" value="delete">
    <input type="hidden" name="id" id="delDepId">
</form>

<script>
function supprimerDep(id, nom) {
    Swal.fire({
        title: 'Supprimer ' + nom + ' ?',
        text: 'Action irréversible (refusée si des parcours ou étudiants y sont rattachés).',
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#dc2626',
        confirmButtonText: 'Supprimer',
        cancelButtonText: 'Annuler'
    }).then(r => {
        if (r.isConfirmed) {
            document.getElementById('delDepId').value = id;
            document.getElementById('formDelDep').submit();
        }
    });
}
</script>

<?php include '../includes/footer.php'; ?>