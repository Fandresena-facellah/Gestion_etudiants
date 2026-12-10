<?php
require_once '../includes/auth.php';
require_once '../config/database.php';

if (isset($_GET['departement_id']) || isset($_GET['dep_id'])) {
    header('Content-Type: application/json; charset=utf-8');
    $depId = (int) ($_GET['departement_id'] ?? $_GET['dep_id'] ?? 0);
    $st = $pdo->prepare('SELECT id, nom FROM parcours WHERE departement_id = ? ORDER BY nom');
    $st->execute([$depId]);
    echo json_encode($st->fetchAll(PDO::FETCH_ASSOC));
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (hash_equals($_SESSION['csrf'] ?? '', $_POST['csrf'] ?? '')) {
        $action = $_POST['action'] ?? '';
        $nom    = trim($_POST['nom'] ?? '');
        $depId  = (int) ($_POST['departement_id'] ?? 0);
        $id     = (int) ($_POST['id'] ?? 0);

        if ($action === 'ajouter' && $nom !== '' && $depId > 0) {
            $pdo->prepare('INSERT INTO parcours (nom, departement_id) VALUES (?, ?)')->execute([$nom, $depId]);
            header('Location: parcours.php?ok=1');
            exit;
        }

        if ($action === 'modifier' && $id > 0 && $nom !== '' && $depId > 0) {
            $pdo->prepare('UPDATE parcours SET nom = ?, departement_id = ? WHERE id = ?')->execute([$nom, $depId, $id]);
            header('Location: parcours.php?modifie=1');
            exit;
        }

        if ($action === 'supprimer' && $id > 0) {
            $stUsed = $pdo->prepare("SELECT COUNT(*) FROM students WHERE parcours_id = ? AND statut = 'actif'");
            $stUsed->execute([$id]);
            if ((int) $stUsed->fetchColumn() > 0) {
                header('Location: parcours.php?err=used');
                exit;
            }
            $pdo->prepare('DELETE FROM parcours WHERE id = ?')->execute([$id]);
            header('Location: parcours.php?supprime=1');
            exit;
        }
    }
}

$q         = trim($_GET['q'] ?? '');
$depFiltre = (int) ($_GET['dep'] ?? 0);
$editId    = (int) ($_GET['edit'] ?? 0);

$where  = ['1=1'];
$params = [];
if ($q !== '') {
    $where[] = '(p.nom LIKE ? OR d.nom LIKE ?)';
    $like = "%$q%";
    array_push($params, $like, $like);
}
if ($depFiltre > 0) {
    $where[] = 'p.departement_id = ?';
    $params[] = $depFiltre;
}

$sql = "SELECT p.*, d.nom AS dep_nom,
        (SELECT COUNT(*) FROM students s WHERE s.parcours_id = p.id AND s.statut = 'actif') AS nb_etudiants
        FROM parcours p
        JOIN departements d ON p.departement_id = d.id
        WHERE " . implode(' AND ', $where) . "
        ORDER BY d.nom ASC, p.nom ASC";
$st = $pdo->prepare($sql);
$st->execute($params);
$parcours = $st->fetchAll();

$departements = $pdo->query('SELECT id, nom FROM departements ORDER BY nom')->fetchAll();

$parcoursEdit = null;
if ($editId > 0) {
    $stEdit = $pdo->prepare('SELECT * FROM parcours WHERE id = ?');
    $stEdit->execute([$editId]);
    $parcoursEdit = $stEdit->fetch();
}

$titre = 'Gestion des parcours';
include '../includes/header.php';
?>

<div class="card">
    <h3 style="margin-bottom:1rem;"><?= $parcoursEdit ? '✏️ Modifier le parcours' : '➕ Nouveau parcours' ?></h3>
    <form method="POST" style="display:flex; gap:10px; flex-wrap:wrap; align-items:flex-end;">
        <input type="hidden" name="csrf" value="<?= htmlspecialchars($_SESSION['csrf']) ?>">
        <input type="hidden" name="action" value="<?= $parcoursEdit ? 'modifier' : 'ajouter' ?>">
        <?php if ($parcoursEdit): ?>
            <input type="hidden" name="id" value="<?= (int) $parcoursEdit['id'] ?>">
        <?php endif; ?>

        <div style="flex:1; min-width:210px;">
            <label>Département</label>
            <select name="departement_id" required>
                <option value="">-- Choisir un département --</option>
                <?php foreach ($departements as $d): ?>
                    <option value="<?= $d['id'] ?>" <?= ($parcoursEdit && (int) $parcoursEdit['departement_id'] === (int) $d['id']) ? 'selected' : '' ?>>
                        <?= htmlspecialchars($d['nom']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div style="flex:2; min-width:240px;">
            <label>Nom du parcours</label>
            <input type="text" name="nom" placeholder="Ex: Génie Logiciel, Droit Public..." value="<?= htmlspecialchars($parcoursEdit['nom'] ?? '') ?>" required>
        </div>

        <div style="display:flex; gap:8px;">
            <button type="submit" class="btn"><?= $parcoursEdit ? '💾 Enregistrer' : '➕ Ajouter' ?></button>
            <?php if ($parcoursEdit): ?>
                <a href="parcours.php" class="btn-sm btn-detail" style="display:inline-flex; align-items:center;">Annuler</a>
            <?php endif; ?>
        </div>
    </form>
</div>

<div class="card">
    <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:10px; margin-bottom:1rem;">
        <h3 style="margin:0;">🧭 Liste des parcours (<?= count($parcours) ?>)</h3>
    </div>

    <form method="GET" style="display:flex; gap:10px; flex-wrap:wrap; margin-bottom:1.2rem;">
        <input type="text" name="q" placeholder="🔍 Rechercher un parcours ou département..." value="<?= htmlspecialchars($q) ?>" style="flex:1; min-width:220px;">
        <select name="dep" style="width:auto; min-width:190px;">
            <option value="0">Tous les départements</option>
            <?php foreach ($departements as $d): ?>
                <option value="<?= $d['id'] ?>" <?= $depFiltre === (int) $d['id'] ? 'selected' : '' ?>><?= htmlspecialchars($d['nom']) ?></option>
            <?php endforeach; ?>
        </select>
        <button type="submit" class="btn">Filtrer</button>
        <?php if ($q !== '' || $depFiltre > 0): ?>
            <a href="parcours.php" class="btn-sm btn-detail" style="display:inline-flex; align-items:center;">Tout afficher</a>
        <?php endif; ?>
    </form>

    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Département</th>
                    <th>Parcours</th>
                    <th>Étudiants inscrits</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($parcours)): ?>
                    <tr><td colspan="5" style="text-align:center; color:var(--text-muted); padding:1.5rem;">Aucun parcours trouvé.</td></tr>
                <?php else: ?>
                    <?php foreach ($parcours as $p): ?>
                    <tr>
                        <td><span class="badge">#<?= (int) $p['id'] ?></span></td>
                        <td><span class="badge"><?= htmlspecialchars($p['dep_nom']) ?></span></td>
                        <td><strong><?= htmlspecialchars($p['nom']) ?></strong></td>
                        <td><?= (int) $p['nb_etudiants'] ?> étudiant(s)</td>
                        <td style="display:flex; gap:6px; flex-wrap:wrap;">
                            <a href="parcours.php?edit=<?= (int) $p['id'] ?>" class="btn-sm btn-modifier">✏️ Modifier</a>
                            <button type="button" class="btn-sm btn-supprimer" onclick="supprimerParcours(<?= (int) $p['id'] ?>, '<?= htmlspecialchars(addslashes($p['nom'])) ?>')">🗑️ Supprimer</button>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<form id="formSupprParcours" method="POST" style="display:none;">
    <input type="hidden" name="csrf" value="<?= htmlspecialchars($_SESSION['csrf']) ?>">
    <input type="hidden" name="action" value="supprimer">
    <input type="hidden" name="id" id="supprParcoursId">
</form>

<script>
function supprimerParcours(id, nom) {
    Swal.fire({
        title: 'Supprimer ce parcours ?',
        text: "Le parcours « " + nom + " » sera supprimé.",
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#dc2626',
        confirmButtonText: 'Oui, supprimer',
        cancelButtonText: 'Annuler'
    }).then(r => {
        if (r.isConfirmed) {
            document.getElementById('supprParcoursId').value = id;
            document.getElementById('formSupprParcours').submit();
        }
    });
}
<?php if (isset($_GET['ok'])): ?>
    Swal.fire({ icon: 'success', title: 'Parcours ajouté !', timer: 1600, showConfirmButton: false });
<?php elseif (isset($_GET['modifie'])): ?>
    Swal.fire({ icon: 'success', title: 'Parcours modifié !', timer: 1600, showConfirmButton: false });
<?php elseif (isset($_GET['supprime'])): ?>
    Swal.fire({ icon: 'success', title: 'Parcours supprimé !', timer: 1600, showConfirmButton: false });
<?php elseif (isset($_GET['err']) && $_GET['err'] === 'used'): ?>
    Swal.fire({ icon: 'error', title: 'Suppression impossible', text: 'Des étudiants actifs sont encore inscrits dans ce parcours.' });
<?php endif; ?>
</script>

<?php include '../includes/footer.php'; ?>