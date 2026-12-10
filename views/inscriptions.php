<?php
require_once '../includes/auth.php';
require_once '../config/database.php';

$colsInscr = $pdo->query("SHOW COLUMNS FROM inscriptions")->fetchAll(PDO::FETCH_COLUMN);

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'reinscrire') {
    if (hash_equals($_SESSION['csrf'] ?? '', $_POST['csrf'] ?? '')) {
        $studentId  = (int) ($_POST['student_id'] ?? 0);
        $parcoursId = (int) ($_POST['parcours_id'] ?? 0);
        $niveau     = trim($_POST['niveau'] ?? 'L1');
        $annee      = trim($_POST['annee_universitaire'] ?? '2026-2027');

        if ($studentId > 0 && $parcoursId > 0) {
            $stDep = $pdo->prepare('SELECT departement_id FROM parcours WHERE id = ? LIMIT 1');
            $stDep->execute([$parcoursId]);
            $departementId = (int) $stDep->fetchColumn();

            $pdo->prepare("UPDATE students SET departement_id = ?, parcours_id = ?, statut = 'actif' WHERE student_id = ?")
                ->execute([$departementId, $parcoursId, $studentId]);

            $dataInscr = [];
            if (in_array('student_id', $colsInscr, true)) $dataInscr['student_id'] = $studentId;
            if (in_array('departement_id', $colsInscr, true)) $dataInscr['departement_id'] = $departementId;
            if (in_array('parcours_id', $colsInscr, true)) $dataInscr['parcours_id'] = $parcoursId;
            if (in_array('niveau', $colsInscr, true)) $dataInscr['niveau'] = $niveau;
            if (in_array('annee_universitaire', $colsInscr, true)) $dataInscr['annee_universitaire'] = $annee;
            if (in_array('annee', $colsInscr, true)) $dataInscr['annee'] = $annee;
            if (in_array('statut', $colsInscr, true)) $dataInscr['statut'] = 'validée';
            if (in_array('date_inscription', $colsInscr, true)) $dataInscr['date_inscription'] = date('Y-m-d');

            if (!empty($dataInscr)) {
                $champs = implode(', ', array_keys($dataInscr));
                $marqueurs = implode(', ', array_fill(0, count($dataInscr), '?'));
                $pdo->prepare("INSERT INTO inscriptions ($champs) VALUES ($marqueurs)")
                    ->execute(array_values($dataInscr));
            }

            header('Location: inscriptions.php?ok=' . $studentId);
            exit;
        }
    }
}

$q = trim($_GET['q'] ?? '');
$depFiltre = (int) ($_GET['dep'] ?? 0);
$cibleId = (int) ($_GET['student_id'] ?? 0);

$where = ["s.statut = 'actif'"];
$params = [];

if ($cibleId > 0) {
    $where[] = "s.student_id = ?";
    $params[] = $cibleId;
} elseif ($q !== '') {
    $where[] = "(CAST(s.student_id AS CHAR) LIKE ? OR s.nom LIKE ? OR s.prenom LIKE ? OR d.nom LIKE ? OR p.nom LIKE ?)";
    $like = "%$q%";
    array_push($params, $like, $like, $like, $like, $like);
}

if ($depFiltre > 0) {
    $where[] = "s.departement_id = ?";
    $params[] = $depFiltre;
}

$clauseWhere = implode(' AND ', $where);

$sql = "SELECT s.*, d.nom AS dep_nom, p.nom AS par_nom
        FROM students s
        JOIN departements d ON s.departement_id = d.id
        JOIN parcours p ON s.parcours_id = p.id
        WHERE $clauseWhere
        ORDER BY s.student_id DESC";
$st = $pdo->prepare($sql);
$st->execute($params);
$etudiants = $st->fetchAll();

$departements = $pdo->query('SELECT id, nom FROM departements ORDER BY nom')->fetchAll();
$parcoursList = $pdo->query('SELECT p.id, p.nom, d.nom AS dep_nom FROM parcours p JOIN departements d ON p.departement_id = d.id ORDER BY d.nom, p.nom')->fetchAll();

$titre = 'Réinscriptions universitaires';
include '../includes/header.php';
?>

<div class="card">
    <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:10px; margin-bottom:1rem;">
        <div>
            <h3 style="margin:0;">🔄 Réinscriptions des étudiants (<?= count($etudiants) ?>)</h3>
            <small style="color:var(--text-muted);">Recherchez un étudiant puis validez sa réinscription pour la nouvelle année.</small>
        </div>
        <a href="liste.php" class="btn-sm btn-detail">← Retour à la liste</a>
    </div>

    <form method="GET" style="display:flex; gap:10px; flex-wrap:wrap; margin-bottom:1.2rem;">
        <input type="text" name="q" placeholder="🔍 Matricule, nom, prénom, département ou parcours..." value="<?= htmlspecialchars($q) ?>" style="flex:1; min-width:220px;">
        <select name="dep" style="width:auto; min-width:190px;">
            <option value="0">Tous les départements</option>
            <?php foreach ($departements as $d): ?>
                <option value="<?= $d['id'] ?>" <?= $depFiltre === (int) $d['id'] ? 'selected' : '' ?>><?= htmlspecialchars($d['nom']) ?></option>
            <?php endforeach; ?>
        </select>
        <button type="submit" class="btn">Rechercher</button>
        <?php if ($q !== '' || $depFiltre > 0 || $cibleId > 0): ?>
            <a href="inscriptions.php" class="btn-sm btn-detail" style="display:inline-flex; align-items:center;">Tout afficher</a>
        <?php endif; ?>
    </form>

    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>Matricule</th>
                    <th>Étudiant</th>
                    <th>Département & Parcours actuels</th>
                    <th>Nouvelle réinscription</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($etudiants)): ?>
                    <tr><td colspan="4" style="text-align:center; color:var(--text-muted); padding:1.5rem;">Aucun étudiant trouvé.</td></tr>
                <?php else: ?>
                    <?php foreach ($etudiants as $e): ?>
                    <tr>
                        <td><span class="badge"><?= (int) $e['student_id'] ?></span></td>
                        <td>
                            <div class="etu-cell">
                                <?php if (!empty($e['photo']) && is_file('../uploads/' . $e['photo'])): ?>
                                    <img src="../uploads/<?= htmlspecialchars($e['photo']) ?>" alt="" class="avatar">
                                <?php else: ?>
                                    <span class="avatar-init"><?= htmlspecialchars(mb_strtoupper(mb_substr($e['nom'], 0, 1) . mb_substr($e['prenom'], 0, 1))) ?></span>
                                <?php endif; ?>
                                <div>
                                    <strong><?= htmlspecialchars(strtoupper($e['nom'])) ?></strong> <?= htmlspecialchars($e['prenom']) ?><br>
                                    <small style="color:var(--text-muted);"><?= htmlspecialchars($e['email']) ?></small>
                                </div>
                            </div>
                        </td>
                        <td>
                            <span class="badge"><?= htmlspecialchars($e['dep_nom']) ?></span><br>
                            <small><?= htmlspecialchars($e['par_nom']) ?></small>
                        </td>
                        <td>
                            <form method="POST" style="display:flex; gap:6px; align-items:center; flex-wrap:wrap;">
                                <input type="hidden" name="csrf" value="<?= htmlspecialchars($_SESSION['csrf']) ?>">
                                <input type="hidden" name="action" value="reinscrire">
                                <input type="hidden" name="student_id" value="<?= (int) $e['student_id'] ?>">

                                <select name="parcours_id" style="width:190px; padding:.42rem .6rem; font-size:.84rem;">
                                    <?php foreach ($parcoursList as $p): ?>
                                        <option value="<?= $p['id'] ?>" <?= (int) $e['parcours_id'] === (int) $p['id'] ? 'selected' : '' ?>>
                                            <?= htmlspecialchars($p['dep_nom'] . ' — ' . $p['nom']) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>

                                <select name="niveau" style="width:76px; padding:.42rem .5rem; font-size:.84rem;">
                                    <?php foreach (['L1', 'L2', 'L3', 'M1', 'M2'] as $n): ?>
                                        <option value="<?= $n ?>"><?= $n ?></option>
                                    <?php endforeach; ?>
                                </select>

                                <input type="text" name="annee_universitaire" value="2026-2027" style="width:105px; padding:.42rem .6rem; font-size:.84rem;" required>

                                <button type="submit" class="btn-sm btn-valider">✅ Réinscrire</button>
                            </form>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<script>
<?php if (isset($_GET['ok'])): ?>
    Swal.fire({
        icon: 'success',
        title: 'Réinscription validée !',
        text: "L'étudiant n° <?= (int) $_GET['ok'] ?> a bien été réinscrit.",
        timer: 2000,
        showConfirmButton: false
    });
<?php endif; ?>
</script>

<?php include '../includes/footer.php'; ?>