<?php
require_once '../includes/auth.php';
require_once '../config/database.php';

$id = (int) ($_GET['id'] ?? 0);
$st = $pdo->prepare("
    SELECT s.*, d.nom AS dep_nom, d.code AS dep_code, p.nom AS par_nom
    FROM students s
    JOIN departements d ON s.departement_id = d.id
    JOIN parcours p ON s.parcours_id = p.id
    WHERE s.student_id = ?
");
$st->execute([$id]);
$etu = $st->fetch();
if (!$etu) { header('Location: liste.php'); exit; }

$stIns = $pdo->prepare('SELECT * FROM inscriptions WHERE student_id = ? ORDER BY annee_academique DESC');
$stIns->execute([$id]);
$inscriptions = $stIns->fetchAll();

$qrData = urlencode("MATRICULE:" . $etu['student_id'] . " | " . strtoupper($etu['nom']) . " " . $etu['prenom'] . " | " . $etu['dep_code']);
$titre = 'Carte étudiant #' . $id;
include '../includes/header.php';
?>

<style>
.student-id-card {
    max-width: 580px; margin: 0 auto 1.5rem auto; border-radius: 16px; overflow: hidden;
    border: 2px solid #0f172a; background: linear-gradient(135deg, #ffffff 65%, #e0f2fe 100%);
    box-shadow: 0 10px 25px rgba(15,23,42,.12);
}
.id-card-header {
    background: #0f172a; color: #fff; padding: .9rem 1.3rem;
    display: flex; justify-content: space-between; align-items: center;
}
.id-card-body { padding: 1.3rem; display: flex; gap: 1.2rem; align-items: center; }
@media print {
    .sidebar, .topbar, .no-print, footer { display: none !important; }
    .main-wrapper, main { padding: 0 !important; margin: 0 !important; }
    .student-id-card { box-shadow: none !important; margin: 0 auto; }
}
</style>

<div class="no-print" style="display:flex; justify-content:flex-end; gap:8px; margin-bottom:1rem;">
    <button onclick="window.print()" class="btn" style="background:#059669;">🖨️ Imprimer la carte d'étudiant</button>
    <a href="modifier.php?id=<?= (int) $etu['student_id'] ?>" class="btn">✏️ Modifier</a>
    <a href="liste.php" class="btn" style="background:#64748b;">Retour</a>
</div>

<div class="student-id-card">
    <div class="id-card-header">
        <div>
            <strong style="font-size:1rem;">🎓 INSTITUT UNIVERSITAIRE</strong>
            <div style="font-size:.75rem; color:#38bdf8;">CARTE OFFICIELLE D'ÉTUDIANT</div>
        </div>
        <span style="background:#0284c7; padding:.3rem .75rem; border-radius:6px; font-weight:700; font-size:.95rem;">
            N° <?= (int) $etu['student_id'] ?>
        </span>
    </div>
    <div class="id-card-body">
        <?php if (!empty($etu['photo']) && is_file('../uploads/' . $etu['photo'])): ?>
            <img src="../uploads/<?= htmlspecialchars($etu['photo']) ?>" alt="" style="width:95px; height:110px; border-radius:10px; object-fit:cover; border:2px solid #0284c7;">
        <?php else: ?>
            <div style="width:95px; height:110px; border-radius:10px; background:#0284c7; color:#fff; display:flex; align-items:center; justify-content:center; font-size:2rem; font-weight:700; flex-shrink:0;">
                <?= htmlspecialchars(mb_strtoupper(mb_substr($etu['nom'], 0, 1) . mb_substr($etu['prenom'], 0, 1))) ?>
            </div>
        <?php endif; ?>

        <div style="flex:1; font-size:.9rem; line-height:1.55;">
            <div style="font-size:1.15rem; font-weight:700; color:#0f172a;"><?= htmlspecialchars(strtoupper($etu['nom'])) ?> <?= htmlspecialchars($etu['prenom']) ?></div>
            <div><strong>Département :</strong> <?= htmlspecialchars($etu['dep_nom']) ?></div>
            <div><strong>Parcours :</strong> <?= htmlspecialchars($etu['par_nom']) ?></div>
            <div><strong>Né(e) le :</strong> <?= htmlspecialchars($etu['date_naissance']) ?> (<?= $etu['sexe'] === 'M' ? 'M' : 'F' ?>)</div>
            <div><strong>Ville :</strong> <?= htmlspecialchars($etu['ville']) ?></div>
        </div>

        <div style="text-align:center;">
            <img src="https://api.qrserver.com/v1/create-qr-code/?size=85x85&data=<?= $qrData ?>" alt="QR Code" style="border-radius:6px; border:1px solid #cbd5e1; padding:3px; background:#fff;">
            <div style="font-size:.68rem; color:#64748b; margin-top:3px;">Vérification</div>
        </div>
    </div>
</div>

<div class="card no-print">
    <h3 style="margin-bottom:.8rem;">Historique des inscriptions annuelles</h3>
    <table>
        <tr>
            <th>Année académique</th>
            <th>Type</th>
            <th>Statut</th>
            <th>Date d'enregistrement</th>
        </tr>
        <?php foreach ($inscriptions as $ins): ?>
        <tr>
            <td><strong><?= htmlspecialchars($ins['annee_academique']) ?></strong></td>
            <td><?= $ins['type'] === 'reinscription' ? '🔄 Réinscription' : '🆕 Inscription initiale' ?></td>
            <td><span class="badge"><?= htmlspecialchars($ins['statut']) ?></span></td>
            <td><?= htmlspecialchars($ins['created_at']) ?></td>
        </tr>
        <?php endforeach; ?>
    </table>
</div>

<?php include '../includes/footer.php'; ?>