<?php
require_once '../includes/auth.php';
require_once '../config/database.php';

$erreur = '';
$succes = '';
$edit = null;

if (isset($_GET['edit'])) {
    $st = $pdo->prepare('SELECT * FROM parcours WHERE id = ?');
    $st->execute([(int) $_GET['edit']]);
    $edit = $st->fetch();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!hash_equals($_SESSION['csrf'], $_POST['csrf'] ?? '')) die('CSRF invalide.');
    $action = $_POST['action'] ?? '';

    if ($action === 'save') {
        $id    = (int) ($_POST['id'] ?? 0);
        $nom   = trim($_POST['nom'] ?? '');
        $depId = (int) ($_POST['departement_id'] ?? 0);

        if ($nom === '' || $depId <= 0) {
            $erreur = 'Veuillez saisir le nom du parcours et choisir un département.';
        } else {
            try {
                if ($id > 0) {
                    $pdo->prepare('UPDATE parcours SET nom = ?, departement_id = ? WHERE id = ?')
                        ->execute([$nom, $depId, $id]);
                    $succes = 'Parcours modifié.';
                } else {
                    $pdo->prepare('INSERT INTO parcours (nom, departement_id) VALUES (?, ?)')
                        ->execute([$nom, $depId]);
                    $succes = 'Parcours ajouté.';
                }
                $edit = null;
            } catch (PDOException $e) {
                $erreur = 'Ce parcours existe déjà dans ce département.';
            }
        }
    } elseif ($action === 'delete') {
        $id = (int) ($_POST['id'] ?? 0);
        $st = $pdo->prepare('SELECT COUNT(*) FROM students WHERE parcours_id = ?');
        $st->execute([$id]);
        if ($st->fetchColumn() > 0) {
            $erreur = 'Suppression refusée : des étudiants sont inscrits dans ce parcours.';
        } else {
            $pdo->prepare('DELETE FROM parcours WHERE id = ?')->execute([$id]);
            $succes = 'Parcours supprimé.';
        }
    }
}

$departements = $pdo->query('SELECT id, nom FROM departements ORDER BY nom')->fetchAll();
$parcours = $pdo->query("
    SELECT p.*, d.nom AS dep_nom,
           (SELECT COUNT(*) FROM students s WHERE s.parcours_id = p.id) AS nb_etudiants
    FROM parcours p
    JOIN departements d ON p.departement_id = d.id
    ORDER BY d.nom, p.nom
")->fetchAll();

$titre = 'Gestion des parcours';
include '../includes/header.php';
?>

<div class="card">
    <h3 style="margin-bottom:1rem;"><?= $edit ? 'Modifier le parcours' : 'Ajouter un parcours' ?></h3>
    <?php if ($erreur): ?><div class="erreur"><?= htmlspecialchars($erreur) ?></div><?php endif; ?>
    <?php if ($succes): ?><div style="background:#dcfce7; color:#15803d; padding:.8rem; border-radius:8px; margin-bottom:1rem;"><?= htmlspecialchars($succes) ?></div><?php endif; ?>

    <form method="POST" class="form-grid" style="align-items:end;">
        <input type="hidden" name="csrf" value="<?= htmlspecialchars($_SESSION['csrf']) ?>">
        <input type="hidden" name="action" value="save">
        <input type="hidden" name="id" value="<?= (int) ($edit['id'] ?? 0) ?>">

        <div>
            <label>Département *</label>
            <select name="departement_id" required>
                <?php foreach ($departements as $d): ?>
                    <option value="<?= (int) $d['id'] ?>" <?= ((int) ($edit['departement_id'] ?? 0) === (int) $d['id']) ? 'selected' : '' ?>>
                        <?= htmlspecialchars($d['nom']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div>
            <label>Nom du parcours *</label>
            <input type="text" name="nom" required value="<?= htmlspecialchars($edit['nom'] ?? '') ?>" placeholder="Ex: Intelligence Artificielle">
        </div>
        <div style="display:flex; gap:8px;">
            <button type="submit" class="btn"><?= $edit ? 'Mettre à jour' : 'Ajouter' ?></button>
            <?php if ($edit): ?><a href="parcours_crud.php" class="btn" style="background:#64748b;">Annuler</a><?php endif; ?>
        </div>
    </form>
</div>

<div class="card">
    <h3 style="margin-bottom:1rem;">Liste des parcours (<?= count($parcours) ?>)</h3>
    <div class="table-wrap">
        <table>
            <tr>
                <th>Département</th>
                <th>Parcours</th>
                <th>Étudiants inscrits</th>
                <th>Actions</th>
            </tr>
            <?php foreach ($parcours as $p): ?>
            <tr>
                <td><span class="badge"><?= htmlspecialchars($p['dep_nom']) ?></span></td>
                <td><strong><?= htmlspecialchars($p['nom']) ?></strong></td>
                <td><?= (int) $p['nb_etudiants'] ?></td>
                <td>
                    <a href="parcours_crud.php?edit=<?= (int) $p['id'] ?>" class="btn-sm btn-modifier">✏️ Modifier</a>
                    <button type="button" class="btn-sm btn-supprimer" onclick="supprimerPar(<?= (int) $p['id'] ?>, '<?= htmlspecialchars(addslashes($p['nom'])) ?>')">🗑️ Supprimer</button>
                </td>
            </tr>
            <?php endforeach; ?>
        </table>
    </div>
</div>

<form id="formDelPar" method="POST" style="display:none;">
    <input type="hidden" name="csrf" value="<?= htmlspecialchars($_SESSION['csrf']) ?>">
    <input type="hidden" name="action" value="delete">
    <input type="hidden" name="id" id="delParId">
</form>

<script>
function supprimerPar(id, nom) {
    Swal.fire({
        title: 'Supprimer le parcours ' + nom + ' ?',
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#dc2626',
        confirmButtonText: 'Supprimer',
        cancelButtonText: 'Annuler'
    }).then(r => {
        if (r.isConfirmed) {
            document.getElementById('delParId').value = id;
            document.getElementById('formDelPar').submit();
        }
    });
}
</script>

<?php include '../includes/footer.php'; ?>