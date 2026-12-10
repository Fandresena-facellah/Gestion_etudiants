<?php
require_once '../includes/auth.php';
require_once '../config/database.php';
require_once '../includes/photo.php';

$id = (int) ($_GET['id'] ?? 0);
$st = $pdo->prepare('SELECT * FROM students WHERE student_id = ?');
$st->execute([$id]);
$etu = $st->fetch();
if (!$etu) { header('Location: liste.php'); exit; }

$departements = $pdo->query('SELECT id, nom FROM departements ORDER BY nom')->fetchAll();
$erreurs = [];

$nom            = $etu['nom'];
$prenom         = $etu['prenom'];
$date_naissance = $etu['date_naissance'];
$sexe           = $etu['sexe'];
$email          = $etu['email'];
$telephone      = $etu['telephone'] ?? '';
$ville          = $etu['ville'];
$departement_id = (int) $etu['departement_id'];
$parcours_id    = (int) $etu['parcours_id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!hash_equals($_SESSION['csrf'], $_POST['csrf'] ?? '')) die('CSRF invalide.');

    $nom            = trim($_POST['nom'] ?? '');
    $prenom         = trim($_POST['prenom'] ?? '');
    $date_naissance = $_POST['date_naissance'] ?? '';
    $sexe           = $_POST['sexe'] ?? '';
    $email          = trim($_POST['email'] ?? '');
    $telephone      = trim($_POST['telephone'] ?? '');
    $ville          = trim($_POST['ville'] ?? '');
    $departement_id = (int) ($_POST['departement_id'] ?? 0);
    $parcours_id    = (int) ($_POST['parcours_id'] ?? 0);

    if ($nom === '')    $erreurs['nom'] = 'Nom obligatoire.';
    if ($prenom === '') $erreurs['prenom'] = 'Prénom obligatoire.';
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $erreurs['email'] = 'E-mail invalide.';
    } else {
        $st = $pdo->prepare('SELECT COUNT(*) FROM students WHERE email = ? AND student_id <> ?');
        $st->execute([$email, $id]);
        if ($st->fetchColumn() > 0) $erreurs['email'] = 'Cet e-mail est déjà utilisé.';
    }

    $st = $pdo->prepare('SELECT COUNT(*) FROM parcours WHERE id = ? AND departement_id = ?');
    $st->execute([$parcours_id, $departement_id]);
    if (!$st->fetchColumn()) $erreurs['parcours_id'] = 'Parcours invalide pour ce département.';

    if (empty($erreurs)) {
        $nouvellePhoto = null;
        try {
            $nouvellePhoto = enregistrerPhoto($_FILES['photo']);
            $photoFinale = $nouvellePhoto ?? (isset($_POST['supprimer_photo']) ? null : $etu['photo']);

            $pdo->prepare('UPDATE students SET nom=?, prenom=?, date_naissance=?, sexe=?, email=?, telephone=?, ville=?, departement_id=?, parcours_id=?, photo=? WHERE student_id=?')
                ->execute([$nom, $prenom, $date_naissance, $sexe, $email, $telephone ?: null, $ville, $departement_id, $parcours_id, $photoFinale, $id]);

            if (($nouvellePhoto !== null || isset($_POST['supprimer_photo'])) && $etu['photo']) {
                supprimerPhoto($etu['photo']);
            }
            header('Location: liste.php?modifie=1');
            exit;
        } catch (Throwable $e) {
            supprimerPhoto($nouvellePhoto);
            $erreurs['global'] = $e->getMessage();
        }
    }
}

$titre = 'Modifier l\'étudiant #' . $id;
include '../includes/header.php';
?>

<div class="card">
    <h3 style="margin-bottom:1rem;">Modifier l'étudiant — Matricule <span class="badge"><?= $id ?></span></h3>
    <?php if (!empty($erreurs['global'])): ?><div class="erreur"><?= htmlspecialchars($erreurs['global']) ?></div><?php endif; ?>

    <form method="POST" enctype="multipart/form-data">
        <input type="hidden" name="csrf" value="<?= htmlspecialchars($_SESSION['csrf']) ?>">
        <div class="form-grid">
            <div><label>Nom *</label><input type="text" name="nom" value="<?= htmlspecialchars($nom) ?>"></div>
            <div><label>Prénom *</label><input type="text" name="prenom" value="<?= htmlspecialchars($prenom) ?>"></div>
            <div><label>E-mail *</label><input type="email" name="email" value="<?= htmlspecialchars($email) ?>"></div>
            <div><label>Téléphone</label><input type="tel" name="telephone" value="<?= htmlspecialchars($telephone) ?>"></div>
            <div><label>Date de naissance *</label><input type="date" name="date_naissance" value="<?= htmlspecialchars($date_naissance) ?>"></div>
            <div>
                <label>Sexe *</label>
                <div style="margin-top:8px;">
                    <label style="display:inline; margin-right:15px;"><input type="radio" name="sexe" value="M" <?= $sexe === 'M' ? 'checked' : '' ?>> Masculin</label>
                    <label style="display:inline;"><input type="radio" name="sexe" value="F" <?= $sexe === 'F' ? 'checked' : '' ?>> Féminin</label>
                </div>
            </div>
            <div><label>Ville *</label><input type="text" name="ville" value="<?= htmlspecialchars($ville) ?>"></div>
            <div>
                <label>Département *</label>
                <select name="departement_id" id="dep">
                    <?php foreach ($departements as $d): ?>
                        <option value="<?= $d['id'] ?>" <?= $departement_id === (int) $d['id'] ? 'selected' : '' ?>><?= htmlspecialchars($d['nom']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div>
                <label>Parcours *</label>
                <select name="parcours_id" id="par"></select>
            </div>
        </div>

        <div style="margin-top:1rem;">
            <label>Photo</label>
            <?php if (!empty($etu['photo']) && is_file('../uploads/' . $etu['photo'])): ?>
                <div style="margin:6px 0;">
                    <img src="../uploads/<?= htmlspecialchars($etu['photo']) ?>" alt="" style="width:90px; height:90px; object-fit:cover; border-radius:8px; display:block;">
                    <label style="display:inline; color:#dc2626;"><input type="checkbox" name="supprimer_photo" value="1"> Supprimer la photo</label>
                </div>
            <?php endif; ?>
            <input type="file" name="photo" accept="image/jpeg,image/png,image/webp">
        </div>

        <div style="margin-top:1.5rem; display:flex; gap:10px;">
            <button type="submit" class="btn">Enregistrer</button>
            <a href="liste.php" class="btn" style="background:#64748b;">Annuler</a>
        </div>
    </form>
</div>

<script>
const dep = document.getElementById('dep'), par = document.getElementById('par');
async function chargerParcours(sel = null) {
    const r = await fetch('parcours.php?departement_id=' + dep.value);
    const liste = await r.json();
    par.innerHTML = liste.map(p => `<option value="${p.id}" ${p.id == sel ? 'selected' : ''}>${p.nom}</option>`).join('');
}
dep.addEventListener('change', () => chargerParcours());
chargerParcours(<?= $parcours_id ?>);
</script>

<?php include '../includes/footer.php'; ?>