<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../config/database.php';

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}
// Sans jeton, deux chaînes vides passeraient la vérification CSRF
if (empty($_SESSION['csrf'])) {
    $_SESSION['csrf'] = bin2hex(random_bytes(32));
}

function h($valeur): string
{
    return htmlspecialchars((string) $valeur, ENT_QUOTES, 'UTF-8');
}

$niveaux = ['L1', 'L2', 'L3', 'M1', 'M2'];
$anneeDefaut = '2026-2027';

$colsInscr = $pdo->query('SHOW COLUMNS FROM inscriptions')->fetchAll(PDO::FETCH_COLUMN);
$colAnnee = in_array('annee_universitaire', $colsInscr, true) ? 'annee_universitaire'
    : (in_array('annee', $colsInscr, true) ? 'annee' : null);

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'reinscrire') {
    $studentId  = (int) ($_POST['student_id'] ?? 0);
    $parcoursId = (int) ($_POST['parcours_id'] ?? 0);
    $niveau     = trim((string) ($_POST['niveau'] ?? ''));
    $annee      = trim((string) ($_POST['annee_universitaire'] ?? ''));
    $erreur     = null;

    if (!hash_equals($_SESSION['csrf'], (string) ($_POST['csrf'] ?? ''))) {
        $erreur = 'Session expirée, veuillez réessayer.';
    } elseif ($studentId <= 0 || $parcoursId <= 0 || !in_array($niveau, $niveaux, true)) {
        $erreur = 'Données de réinscription invalides.';
    } elseif (!preg_match('/^(\d{4})-(\d{4})$/', $annee, $m) || (int) $m[2] !== (int) $m[1] + 1) {
        $erreur = 'Année universitaire invalide (exemple : 2026-2027).';
    } else {
        try {
            $pdo->beginTransaction();

            // FOR UPDATE bloque un double envoi simultané
            $st = $pdo->prepare("SELECT student_id FROM students WHERE student_id = ? AND statut = 'actif' FOR UPDATE");
            $st->execute([$studentId]);
            if ($st->fetchColumn() === false) {
                throw new RuntimeException('Étudiant introuvable ou inactif.');
            }

            $st = $pdo->prepare('SELECT departement_id FROM parcours WHERE id = ? LIMIT 1');
            $st->execute([$parcoursId]);
            $departementId = (int) $st->fetchColumn();
            if ($departementId <= 0) {
                throw new RuntimeException('Parcours introuvable.');
            }

            if ($colAnnee !== null) {
                $st = $pdo->prepare("SELECT COUNT(*) FROM inscriptions WHERE student_id = ? AND $colAnnee = ?");
                $st->execute([$studentId, $annee]);
                if ((int) $st->fetchColumn() > 0) {
                    throw new RuntimeException("Cet étudiant est déjà inscrit pour $annee.");
                }
            }

            $pdo->prepare('UPDATE students SET departement_id = ?, parcours_id = ? WHERE student_id = ?')
                ->execute([$departementId, $parcoursId, $studentId]);

            $valeurs = [
                'student_id'          => $studentId,
                'departement_id'      => $departementId,
                'parcours_id'         => $parcoursId,
                'niveau'              => $niveau,
                'annee_universitaire' => $annee,
                'annee'               => $annee,
                'statut'              => 'validée',
                'date_inscription'    => date('Y-m-d'),
            ];
            $dataInscr = array_intersect_key($valeurs, array_flip($colsInscr));

            $champs = implode(', ', array_keys($dataInscr));
            $marqueurs = implode(', ', array_fill(0, count($dataInscr), '?'));
            $pdo->prepare("INSERT INTO inscriptions ($champs) VALUES ($marqueurs)")
                ->execute(array_values($dataInscr));

            $pdo->commit();
            header('Location: inscriptions.php?ok=' . $studentId);
            exit;
        } catch (PDOException $ex) {
            // PDOException hérite de RuntimeException : à intercepter en premier
            if ($pdo->inTransaction()) $pdo->rollBack();
            error_log($ex->getMessage());
            $erreur = "Erreur lors de l'enregistrement.";
        } catch (RuntimeException $ex) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            $erreur = $ex->getMessage();
        }
    }

    $_SESSION['erreur_inscription'] = $erreur;
    header('Location: inscriptions.php');
    exit;
}

$erreur = $_SESSION['erreur_inscription'] ?? null;
unset($_SESSION['erreur_inscription']);

$q = trim((string) ($_GET['q'] ?? ''));
$depFiltre = (int) ($_GET['dep'] ?? 0);
$cibleId = (int) ($_GET['student_id'] ?? 0);

$where = ["s.statut = 'actif'"];
$params = [];

if ($cibleId > 0) {
    $where[] = 's.student_id = ?';
    $params[] = $cibleId;
} elseif ($q !== '') {
    $where[] = '(CAST(s.student_id AS CHAR) LIKE ? OR s.nom LIKE ? OR s.prenom LIKE ? OR d.nom LIKE ? OR p.nom LIKE ?)';
    array_push($params, ...array_fill(0, 5, "%$q%"));
}

if ($depFiltre > 0) {
    $where[] = 's.departement_id = ?';
    $params[] = $depFiltre;
}

// LEFT JOIN : les étudiants sans département ou parcours restent visibles
$sql = 'SELECT s.*, d.nom AS dep_nom, p.nom AS par_nom
        FROM students s
        LEFT JOIN departements d ON s.departement_id = d.id
        LEFT JOIN parcours p ON s.parcours_id = p.id
        WHERE ' . implode(' AND ', $where) . '
        ORDER BY s.student_id DESC';
$st = $pdo->prepare($sql);
$st->execute($params);
$etudiants = $st->fetchAll();

// Dernier niveau de chaque étudiant (L1 < L2 < L3 < M1 < M2 en ordre alphabétique)
$derniersNiveaux = in_array('niveau', $colsInscr, true)
    ? $pdo->query('SELECT student_id, MAX(niveau) FROM inscriptions GROUP BY student_id')->fetchAll(PDO::FETCH_KEY_PAIR)
    : [];

$departements = $pdo->query('SELECT id, nom FROM departements ORDER BY nom')->fetchAll();
$parcoursList = $pdo->query('SELECT p.id, p.nom, d.nom AS dep_nom FROM parcours p JOIN departements d ON p.departement_id = d.id ORDER BY d.nom, p.nom')->fetchAll();

$titre = 'Réinscriptions universitaires';
include __DIR__ . '/../includes/header.php';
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
        <input type="text" name="q" placeholder="🔍 Matricule, nom, prénom, département ou parcours..." value="<?= h($q) ?>" style="flex:1; min-width:220px;">
        <select name="dep" style="width:auto; min-width:190px;">
            <option value="0">Tous les départements</option>
            <?php foreach ($departements as $d): ?>
                <option value="<?= (int) $d['id'] ?>" <?= $depFiltre === (int) $d['id'] ? 'selected' : '' ?>><?= h($d['nom']) ?></option>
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
                <?php endif; ?>
                <?php foreach ($etudiants as $e): ?>
                    <?php
                    $rang = array_search($derniersNiveaux[$e['student_id']] ?? null, $niveaux, true);
                    $niveauPropose = $rang === false ? 'L1' : $niveaux[min($rang + 1, count($niveaux) - 1)];
                    $photo = (string) ($e['photo'] ?? '');
                    ?>
                    <tr>
                        <td><span class="badge"><?= (int) $e['student_id'] ?></span></td>
                        <td>
                            <div class="etu-cell">
                                <?php if ($photo !== '' && is_file(__DIR__ . '/../uploads/' . $photo)): ?>
                                    <img src="../uploads/<?= h($photo) ?>" alt="" class="avatar">
                                <?php else: ?>
                                    <span class="avatar-init"><?= h(mb_strtoupper(mb_substr((string) $e['nom'], 0, 1) . mb_substr((string) $e['prenom'], 0, 1))) ?></span>
                                <?php endif; ?>
                                <div>
                                    <strong><?= h(mb_strtoupper((string) $e['nom'])) ?></strong> <?= h($e['prenom']) ?><br>
                                    <small style="color:var(--text-muted);"><?= h($e['email'] ?? '') ?></small>
                                </div>
                            </div>
                        </td>
                        <td>
                            <span class="badge"><?= h($e['dep_nom'] ?? 'Non défini') ?></span><br>
                            <small><?= h($e['par_nom'] ?? 'Non défini') ?></small>
                        </td>
                        <td>
                            <form method="POST" style="display:flex; gap:6px; align-items:center; flex-wrap:wrap;">
                                <input type="hidden" name="csrf" value="<?= h($_SESSION['csrf']) ?>">
                                <input type="hidden" name="action" value="reinscrire">
                                <input type="hidden" name="student_id" value="<?= (int) $e['student_id'] ?>">

                                <select name="parcours_id" required style="width:190px; padding:.42rem .6rem; font-size:.84rem;">
                                    <option value="">Choisir un parcours</option>
                                    <?php foreach ($parcoursList as $p): ?>
                                        <option value="<?= (int) $p['id'] ?>" <?= (int) $e['parcours_id'] === (int) $p['id'] ? 'selected' : '' ?>>
                                            <?= h($p['dep_nom'] . ' — ' . $p['nom']) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>

                                <select name="niveau" style="width:76px; padding:.42rem .5rem; font-size:.84rem;">
                                    <?php foreach ($niveaux as $n): ?>
                                        <option value="<?= $n ?>" <?= $n === $niveauPropose ? 'selected' : '' ?>><?= $n ?></option>
                                    <?php endforeach; ?>
                                </select>

                                <input type="text" name="annee_universitaire" value="<?= h($anneeDefaut) ?>" pattern="\d{4}-\d{4}" style="width:105px; padding:.42rem .6rem; font-size:.84rem;" required>

                                <button type="submit" class="btn-sm btn-valider">✅ Réinscrire</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<script>
// Attend le chargement complet, au cas où SweetAlert est inclus dans le footer
window.addEventListener('load', function () {
<?php if ($erreur): ?>
    Swal.fire({ icon: 'error', title: 'Réinscription refusée', text: <?= json_encode($erreur, JSON_HEX_TAG | JSON_UNESCAPED_UNICODE) ?> });
<?php elseif (isset($_GET['ok'])): ?>
    Swal.fire({
        icon: 'success',
        title: 'Réinscription validée !',
        text: "L'étudiant n° <?= (int) $_GET['ok'] ?> a bien été réinscrit.",
        timer: 2000,
        showConfirmButton: false
    });
<?php endif; ?>
});
</script>

<?php include __DIR__ . '/../includes/footer.php'; ?>
