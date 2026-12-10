<?php
require_once '../includes/auth.php';
require_once '../config/database.php';

$totalEtudiants = (int) $pdo->query("SELECT COUNT(*) FROM students WHERE statut = 'actif'")->fetchColumn();
$inscritsCeMois = (int) $pdo->query("SELECT COUNT(*) FROM students WHERE statut = 'actif' AND MONTH(created_at) = MONTH(CURRENT_DATE()) AND YEAR(created_at) = YEAR(CURRENT_DATE())")->fetchColumn();
$totalReinscriptions = (int) $pdo->query("SELECT COUNT(*) FROM inscriptions WHERE type = 'reinscription'")->fetchColumn();

$statsDep = $pdo->query("
    SELECT d.nom, d.code, d.prefixe, COUNT(s.student_id) AS total
    FROM departements d
    LEFT JOIN students s ON s.departement_id = d.id AND s.statut = 'actif'
    GROUP BY d.id, d.nom, d.code, d.prefixe
    ORDER BY d.nom
")->fetchAll();

$derniers = $pdo->query("
    SELECT s.*, d.nom AS dep_nom, p.nom AS par_nom
    FROM students s
    JOIN departements d ON s.departement_id = d.id
    JOIN parcours p ON s.parcours_id = p.id
    WHERE s.statut = 'actif'
    ORDER BY s.created_at DESC, s.student_id DESC
    LIMIT 6
")->fetchAll();

$titre = 'Tableau de bord';
include '../includes/header.php';
?>

<div class="stats-grid">
    <div class="stat-card">
        <span>Total étudiants actifs</span>
        <strong><?= $totalEtudiants ?></strong>
    </div>
    <div class="stat-card" style="border-left-color:#10b981;">
        <span>Inscrits ce mois</span>
        <strong><?= $inscritsCeMois ?></strong>
    </div>
    <div class="stat-card" style="border-left-color:#f59e0b;">
        <span>Réinscriptions</span>
        <strong><?= $totalReinscriptions ?></strong>
    </div>
    <?php foreach ($statsDep as $sd): ?>
    <div class="stat-card" style="border-left-color:#6366f1;">
        <span><?= htmlspecialchars($sd['nom']) ?> (<?= (int) $sd['prefixe'] ?>xxx)</span>
        <strong><?= (int) $sd['total'] ?></strong>
    </div>
    <?php endforeach; ?>
</div>

<div style="display:grid; grid-template-columns: 1fr 2fr; gap:1.5rem; align-items:start;">
    <div class="card">
        <h3 style="margin-bottom:1rem;">Répartition par département</h3>
        <canvas id="chartDep" height="230"></canvas>
    </div>

    <div class="card">
        <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:1rem;">
            <h3>Derniers étudiants inscrits</h3>
            <a href="ajouter.php" class="btn">+ Nouvel étudiant</a>
        </div>
        <div class="table-wrap">
            <table>
                <tr>
                    <th>Matricule</th>
                    <th>Étudiant</th>
                    <th>Département</th>
                    <th>Parcours</th>
                    <th>Actions</th>
                </tr>
                <?php foreach ($derniers as $e): ?>
                <tr>
                    <td><span class="badge"><?= (int) $e['student_id'] ?></span></td>
                    <td><strong><?= htmlspecialchars(strtoupper($e['nom'])) ?></strong> <?= htmlspecialchars($e['prenom']) ?></td>
                    <td><?= htmlspecialchars($e['dep_nom']) ?></td>
                    <td><?= htmlspecialchars($e['par_nom']) ?></td>
                    <td><a href="detail.php?id=<?= (int) $e['student_id'] ?>" class="btn-sm btn-detail">🪪 Carte</a></td>
                </tr>
                <?php endforeach; ?>
            </table>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
new Chart(document.getElementById('chartDep'), {
    type: 'doughnut',
    data: {
        labels: <?= json_encode(array_column($statsDep, 'nom')) ?>,
        datasets: [{
            data: <?= json_encode(array_map('intval', array_column($statsDep, 'total'))) ?>,
            backgroundColor: ['#0284c7', '#10b981', '#f59e0b', '#6366f1', '#ec4899'],
            borderWidth: 2
        }]
    },
    options: { plugins: { legend: { position: 'bottom' } } }
});
</script>

<?php include '../includes/footer.php'; ?>