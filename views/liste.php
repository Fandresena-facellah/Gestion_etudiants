<?php
require_once '../includes/auth.php';
require_once '../config/database.php';

// Export CSV rapide
if (isset($_GET['export']) && $_GET['export'] === 'csv') {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="etudiants_' . date('Y-m-d') . '.csv"');
    $out = fopen('php://output', 'w');
    fprintf($out, chr(0xEF).chr(0xBB).chr(0xBF));
    fputcsv($out, ['Matricule', 'Nom', 'Prenom', 'Sexe', 'Date naissance', 'Email', 'Telephone', 'Ville', 'Departement', 'Parcours'], ';');
    $rows = $pdo->query("SELECT s.*, d.nom AS dep_nom, p.nom AS par_nom FROM students s JOIN departements d ON s.departement_id = d.id JOIN parcours p ON s.parcours_id = p.id WHERE s.statut = 'actif' ORDER BY s.student_id")->fetchAll();
    foreach ($rows as $r) {
        fputcsv($out, [$r['student_id'], $r['nom'], $r['prenom'], $r['sexe'], $r['date_naissance'], $r['email'], $r['telephone'], $r['ville'], $r['dep_nom'], $r['par_nom']], ';');
    }
    fclose($out);
    exit;
}

$q = trim($_GET['q'] ?? '');
$depFiltre = (int) ($_GET['dep'] ?? 0);
$page = max(1, (int) ($_GET['page'] ?? 1));
$parPage = 10;
$offset = ($page - 1) * $parPage;

$where = ["s.statut = 'actif'"];
$params = [];
if ($q !== '') {
    $where[] = "(CAST(s.student_id AS CHAR) LIKE ? OR s.nom LIKE ? OR s.prenom LIKE ? OR s.ville LIKE ?)";
    $like = "%$q%";
    array_push($params, $like, $like, $like, $like);
}
if ($depFiltre > 0) {
    $where[] = "s.departement_id = ?";
    $params[] = $depFiltre;
}
$clauseWhere = implode(' AND ', $where);

$stCount = $pdo->prepare("SELECT COUNT(*) FROM students s WHERE $clauseWhere");
$stCount->execute($params);
$total = (int) $stCount->fetchColumn();
$totalPages = max(1, (int) ceil($total / $parPage));

$sql = "SELECT s.*, d.nom AS dep_nom, p.nom AS par_nom
        FROM students s
        JOIN departements d ON s.departement_id = d.id
        JOIN parcours p ON s.parcours_id = p.id
        WHERE $clauseWhere
        ORDER BY s.student_id DESC
        LIMIT $parPage OFFSET $offset";
$st = $pdo->prepare($sql);
$st->execute($params);
$etudiants = $st->fetchAll();

$departements = $pdo->query('SELECT id, nom FROM departements ORDER BY nom')->fetchAll();

$titre = 'Gestion des étudiants';
include '../includes/header.php';
?>

<div class="card">
    <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:10px; margin-bottom:1rem;">
        <h3>Liste des étudiants (<?= $total ?>)</h3>
        <div style="display:flex; gap:8px;">
            <a href="liste.php?export=csv" class="btn" style="background:#059669;">📥 Export CSV</a>
            <a href="ajouter.php" class="btn">+ Nouvel étudiant</a>
        </div>
    </div>

    <form method="GET" style="display:flex; gap:10px; flex-wrap:wrap; margin-bottom:1.2rem;">
        <input type="text" name="q" placeholder="Matricule, nom, prénom, ville..." value="<?= htmlspecialchars($q) ?>" style="flex:1; min-width:200px;">
        <select name="dep" style="width:auto; min-width:190px;">
            <option value="0">Tous les départements</option>
            <?php foreach ($departements as $d): ?>
                <option value="<?= $d['id'] ?>" <?= $depFiltre === (int) $d['id'] ? 'selected' : '' ?>><?= htmlspecialchars($d['nom']) ?></option>
            <?php endforeach; ?>
        </select>
        <button type="submit" class="btn">Filtrer</button>
    </form>

    <div class="table-wrap">
        <table>
            <tr>
                <th>Matricule</th>
                <th>taona</th>
                <th>Étudiant</th>
                <th>Département & Parcours</th>
                <th>Ville</th>
                <th>Actions</th>
            </tr>
            <?php if (empty($etudiants)): ?>
                <tr><td colspan="5" style="text-align:center; color:#64748b;">Aucun étudiant trouvé.</td></tr>
            <?php else: ?>
                <?php foreach ($etudiants as $e): ?>
                <tr>
                    <td><span class="badge"><?= (int) $e['student_id'] ?></span></td>
                     <td><span class="badge"><?= (int) $e['taona'] ?></span></td>
                    <td>
                        <div class="etu-cell">
                            <?php if (!empty($e['photo']) && is_file('../uploads/' . $e['photo'])): ?>
                                <img src="../uploads/<?= htmlspecialchars($e['photo']) ?>" alt="" class="avatar">
                            <?php else: ?>
                                <span class="avatar-init"><?= htmlspecialchars(mb_strtoupper(mb_substr($e['nom'], 0, 1) . mb_substr($e['prenom'], 0, 1))) ?></span>
                            <?php endif; ?>
                            <div>
                                <strong><?= htmlspecialchars(strtoupper($e['nom'])) ?></strong> <?= htmlspecialchars($e['prenom']) ?><br>
                                <small style="color:#64748b;"><?= htmlspecialchars($e['email']) ?></small>
                            </div>
                        </div>
                    </td>
                    <td>
                        <span class="badge" style="background:#dbeafe; color:#1d4ed8;"><?= htmlspecialchars($e['dep_nom']) ?></span><br>
                        <small><?= htmlspecialchars($e['par_nom']) ?></small>
                    </td>
                    <td><?= htmlspecialchars($e['ville']) ?></td>
                    <td>
                        <a href="detail.php?id=<?= (int) $e['student_id'] ?>" class="btn-sm btn-detail">👁️ Fiche</a>
                        <a href="modifier.php?id=<?= (int) $e['student_id'] ?>" class="btn-sm btn-modifier">✏️ Modifier</a>
                        <a href="inscriptions.php?student_id=<?= (int) $e['student_id'] ?>" class="btn-sm btn-valider">🔄 Réinscrire</a>
                        <button type="button" class="btn-sm btn-supprimer" onclick="archiverEtudiant(<?= (int) $e['student_id'] ?>)">🗄️ Archiver</button>
                    </td>
                </tr>
                <?php endforeach; ?>
            <?php endif; ?>
        </table>
    </div>

    <?php if ($totalPages > 1): ?>
    <div style="margin-top:1rem; display:flex; gap:6px; justify-content:center;">
        <?php for ($p = 1; $p <= $totalPages; $p++): ?>
            <a href="?page=<?= $p ?>&q=<?= urlencode($q) ?>&dep=<?= $depFiltre ?>" class="btn-sm" style="background:<?= $p === $page ? '#4f46e5' : '#e2e8f0' ?>; color:<?= $p === $page ? '#fff' : '#1e293b' ?>;"><?= $p ?></a>
        <?php endfor; ?>
    </div>
    <?php endif; ?>
</div>

<form id="formArchiver" method="POST" action="supprimer.php" style="display:none;">
    <input type="hidden" name="csrf" value="<?= htmlspecialchars($_SESSION['csrf']) ?>">
    <input type="hidden" name="id" id="archiveId">
</form>

<script>
function archiverEtudiant(id) {
    Swal.fire({
        title: 'Archiver cet étudiant ?',
        text: "Son matricule " + id + " restera réservé et ne sera pas réattribué.",
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#dc2626',
        confirmButtonText: 'Oui, archiver',
        cancelButtonText: 'Annuler'
    }).then(r => {
        if (r.isConfirmed) {
            document.getElementById('archiveId').value = id;
            document.getElementById('formArchiver').submit();
        }
    });
}
<?php if (isset($_GET['ok'])): ?>
    Swal.fire({ icon: 'success', title: 'Enregistré !', text: 'Matricule généré automatiquement : <?= (int) $_GET['ok'] ?>' });
<?php elseif (isset($_GET['modifie'])): ?>
    Swal.fire({ icon: 'success', title: 'Modifié !', timer: 1600, showConfirmButton: false });
<?php elseif (isset($_GET['archive'])): ?>
    Swal.fire({ icon: 'success', title: 'Étudiant archivé', timer: 1600, showConfirmButton: false });
<?php endif; ?>
</script>

<?php include '../includes/footer.php'; ?>