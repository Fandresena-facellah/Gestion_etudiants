<?php
require_once '../includes/auth.php';
require_once '../config/database.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && hash_equals($_SESSION['csrf'], $_POST['csrf'] ?? '')) {
    $id = (int) ($_POST['id'] ?? 0);
    $pdo->prepare("UPDATE students SET statut = 'actif' WHERE student_id = ?")->execute([$id]);
    header('Location: corbeille.php?restaure=1');
    exit;
}

$archives = $pdo->query("
    SELECT s.*, d.nom AS dep_nom, p.nom AS par_nom
    FROM students s
    JOIN departements d ON s.departement_id = d.id
    JOIN parcours p ON s.parcours_id = p.id
    WHERE s.statut = 'archive'
    ORDER BY s.student_id
")->fetchAll();

$titre = 'Étudiants archivés';
include '../includes/header.php';
?>

<div class="card">
    <p style="background:#fef3c7; color:#92400e; padding:.75rem 1rem; border-radius:8px; margin-bottom:1rem; font-size:.9rem;">
        ℹ️ Les étudiants archivés conservent leur matricule réservé afin qu'il ne soit jamais réattribué à un nouvel étudiant.
    </p>
    <div class="table-wrap">
        <table>
            <tr>
                <th>Matricule</th>
                <th>Étudiant</th>
                <th>Département & Parcours</th>
                <th>Action</th>
            </tr>
            <?php if (empty($archives)): ?>
                <tr><td colspan="4" style="text-align:center; color:#64748b;">Aucun étudiant archivé.</td></tr>
            <?php else: ?>
                <?php foreach ($archives as $a): ?>
                <tr>
                    <td><span class="badge"><?= (int) $a['student_id'] ?></span></td>
                    <td><strong><?= htmlspecialchars(strtoupper($a['nom'])) ?></strong> <?= htmlspecialchars($a['prenom']) ?></td>
                    <td><?= htmlspecialchars($a['dep_nom']) ?> — <?= htmlspecialchars($a['par_nom']) ?></td>
                    <td>
                        <form method="POST" style="display:inline;">
                            <input type="hidden" name="csrf" value="<?= htmlspecialchars($_SESSION['csrf']) ?>">
                            <input type="hidden" name="id" value="<?= (int) $a['student_id'] ?>">
                            <button type="submit" class="btn-sm btn-valider">♻️ Réactiver</button>
                        </form>
                    </td>
                </tr>
                <?php endforeach; ?>
            <?php endif; ?>
        </table>
    </div>
</div>

<?php include '../includes/footer.php'; ?>