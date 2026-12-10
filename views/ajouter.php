<?php
require_once '../includes/auth.php';
require_once '../config/database.php';
require_once '../includes/photo.php';
require_once '../includes/matricule.php';

$departements = $pdo->query('SELECT id, nom, prefixe FROM departements ORDER BY nom')->fetchAll();
$erreurs = [];

$nom            = '';
$prenom         = '';
$date_naissance = '';
$sexe           = 'M';
$email          = '';
$telephone      = '';
$ville          = 'Antananarivo';
$departement_id = (int) ($departements[0]['id'] ?? 0);
$parcours_id    = 0;
$annee_acad     = '2026-2027';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!hash_equals($_SESSION['csrf'], $_POST['csrf'] ?? '')) {
        die('Requête invalide (CSRF).');
    }

    $nom            = trim($_POST['nom'] ?? '');
    $prenom         = trim($_POST['prenom'] ?? '');
    $date_naissance = $_POST['date_naissance'] ?? '';
    $sexe           = $_POST['sexe'] ?? '';
    $email          = trim($_POST['email'] ?? '');
    $telephone      = trim($_POST['telephone'] ?? '');
    $ville          = trim($_POST['ville'] ?? '');
    $departement_id = (int) ($_POST['departement_id'] ?? 0);
    $parcours_id    = (int) ($_POST['parcours_id'] ?? 0);
    $annee_acad     = trim($_POST['annee_academique'] ?? '2026-2027');

    if ($nom === '')    $erreurs['nom'] = 'Le nom est obligatoire.';
    if ($prenom === '') $erreurs['prenom'] = 'Le prénom est obligatoire.';

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $erreurs['email'] = 'E-mail invalide.';
    } else {
        $st = $pdo->prepare('SELECT COUNT(*) FROM students WHERE email = ?');
        $st->execute([$email]);
        if ($st->fetchColumn() > 0) $erreurs['email'] = 'Cet e-mail existe déjà.';
    }

    if ($date_naissance === '') {
        $erreurs['date_naissance'] = 'Date obligatoire.';
    } else {
        $dn = DateTime::createFromFormat('Y-m-d', $date_naissance);
        if (!$dn || $dn > (new DateTime())->modify('-16 years')) {
            $erreurs['date_naissance'] = "L'étudiant doit avoir au moins 16 ans.";
        }
    }

    if (!in_array($sexe, ['M', 'F'], true)) $erreurs['sexe'] = 'Choisissez M ou F.';
    if ($ville === '') $erreurs['ville'] = 'La ville est obligatoire.';

    $st = $pdo->prepare('SELECT COUNT(*) FROM parcours WHERE id = ? AND departement_id = ?');
    $st->execute([$parcours_id, $departement_id]);
    if (!$st->fetchColumn()) {
        $erreurs['parcours_id'] = 'Parcours invalide pour ce département.';
    }

    if (empty($erreurs)) {
        $photo = null;
        try {
            $pdo->beginTransaction();
            $matricule = genererMatricule($pdo, $departement_id);
            $photo = enregistrerPhoto($_FILES['photo']);

            $pdo->prepare('INSERT INTO students (student_id, nom, prenom, date_naissance, sexe, email, telephone, ville, departement_id, parcours_id, photo) VALUES (?,?,?,?,?,?,?,?,?,?,?)')
                ->execute([$matricule, $nom, $prenom, $date_naissance, $sexe, $email, $telephone ?: null, $ville, $departement_id, $parcours_id, $photo]);

            $pdo->prepare("INSERT INTO inscriptions (student_id, annee_academique, type, statut) VALUES (?, ?, 'inscription', 'validee')")
                ->execute([$matricule, $annee_acad]);

            $pdo->commit();
            header('Location: liste.php?ok=' . $matricule);
            exit;
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            supprimerPhoto($photo);
            $erreurs['global'] = $e->getMessage();
        }
    }
}

$prochains = [];
foreach ($departements as $d) {
    try {
        $prochains[$d['id']] = genererMatricule($pdo, (int) $d['id']);
    } catch (Throwable $e) {
        $prochains[$d['id']] = 'Complet';
    }
}

$titre = 'Inscrire un nouvel étudiant';
include '../includes/header.php';
?>

<div class="card">
    <div style="background:#e0f2fe; color:#0369a1; padding:.8rem 1rem; border-radius:8px; margin-bottom:1.2rem; display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:10px;">
        <span>ℹ️ Matricule attribué automatiquement selon le département sélectionné :</span>
        <strong id="previewMatricule" style="font-size:1.1rem; background:#0284c7; color:#fff; padding:.25rem .75rem; border-radius:6px;">
            <?= htmlspecialchars((string) ($prochains[$departement_id] ?? '')) ?>
        </strong>
    </div>

    <?php if (!empty($erreurs['global'])): ?>
        <div class="erreur"><?= htmlspecialchars($erreurs['global']) ?></div>
    <?php endif; ?>

    <form method="POST" enctype="multipart/form-data">
        <input type="hidden" name="csrf" value="<?= htmlspecialchars($_SESSION['csrf']) ?>">
        <div class="form-grid">
            <div>
                <label>Nom *</label>
                <input type="text" name="nom" value="<?= htmlspecialchars($nom) ?>">
                <?php if (isset($erreurs['nom'])): ?><div class="err-champ"><?= htmlspecialchars($erreurs['nom']) ?></div><?php endif; ?>
            </div>
            <div>
                <label>Prénom *</label>
                <input type="text" name="prenom" value="<?= htmlspecialchars($prenom) ?>">
                <?php if (isset($erreurs['prenom'])): ?><div class="err-champ"><?= htmlspecialchars($erreurs['prenom']) ?></div><?php endif; ?>
            </div>
            <div>
                <label>E-mail *</label>
                <input type="email" name="email" value="<?= htmlspecialchars($email) ?>">
                <?php if (isset($erreurs['email'])): ?><div class="err-champ"><?= htmlspecialchars($erreurs['email']) ?></div><?php endif; ?>
            </div>
            <div>
                <label>Téléphone</label>
                <input type="tel" name="telephone" value="<?= htmlspecialchars($telephone) ?>">
            </div>
            <div>
                <label>Date de naissance (≥ 16 ans) *</label>
                <input type="date" name="date_naissance" value="<?= htmlspecialchars($date_naissance) ?>">
                <?php if (isset($erreurs['date_naissance'])): ?><div class="err-champ"><?= htmlspecialchars($erreurs['date_naissance']) ?></div><?php endif; ?>
            </div>
            <div>
                <label>Sexe *</label>
                <div style="margin-top:8px;">
                    <label style="display:inline; margin-right:15px;"><input type="radio" name="sexe" value="M" <?= $sexe === 'M' ? 'checked' : '' ?>> Masculin</label>
                    <label style="display:inline;"><input type="radio" name="sexe" value="F" <?= $sexe === 'F' ? 'checked' : '' ?>> Féminin</label>
                </div>
                <?php if (isset($erreurs['sexe'])): ?><div class="err-champ"><?= htmlspecialchars($erreurs['sexe']) ?></div><?php endif; ?>
            </div>
            <div>
                <label>Ville *</label>
                <input type="text" name="ville" value="<?= htmlspecialchars($ville) ?>">
                <?php if (isset($erreurs['ville'])): ?><div class="err-champ"><?= htmlspecialchars($erreurs['ville']) ?></div><?php endif; ?>
            </div>
            <div>
                <label>Année académique *</label>
                <select name="annee_academique">
                    <?php foreach (['2025-2026', '2026-2027', '2027-2028'] as $an): ?>
                        <option value="<?= $an ?>" <?= $annee_acad === $an ? 'selected' : '' ?>><?= $an ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div>
                <label>Département *</label>
                <select name="departement_id" id="dep">
                    <?php foreach ($departements as $d): ?>
                        <option value="<?= $d['id'] ?>" <?= $departement_id === (int) $d['id'] ? 'selected' : '' ?>>
                            <?= htmlspecialchars($d['nom']) ?> (Préfixe <?= (int) $d['prefixe'] ?>)
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div>
                <label>Parcours *</label>
                <select name="parcours_id" id="par"></select>
                <?php if (isset($erreurs['parcours_id'])): ?><div class="err-champ"><?= htmlspecialchars($erreurs['parcours_id']) ?></div><?php endif; ?>
            </div>
        </div>

        <div style="margin-top:1rem;">
            <label>Photo de profil (JPG, PNG, WEBP — 2 Mo max)</label>
            <input type="file" name="photo" accept="image/jpeg,image/png,image/webp">
            <img id="apercu" alt="Aperçu" style="display:none; width:90px; height:90px; object-fit:cover; border-radius:8px; margin-top:8px;">
        </div>

        <div style="margin-top:1.5rem; display:flex; gap:10px;">
            <button type="submit" class="btn">Enregistrer et générer le matricule</button>
            <a href="liste.php" class="btn" style="background:#64748b;">Annuler</a>
        </div>
    </form>
</div>

<script>
const dep = document.getElementById('dep'), par = document.getElementById('par');
const prochainsMatricules = <?= json_encode($prochains) ?>;

async function chargerParcours(sel = null) {
    const r = await fetch('parcours.php?departement_id=' + dep.value);
    const liste = await r.json();
    par.innerHTML = liste.map(p => `<option value="${p.id}" ${p.id == sel ? 'selected' : ''}>${p.nom}</option>`).join('');
}

dep.addEventListener('change', () => {
    chargerParcours();
    document.getElementById('previewMatricule').textContent = prochainsMatricules[dep.value] || '';
});

chargerParcours(<?= (int) $parcours_id ?>);

document.querySelector('[name=photo]').addEventListener('change', e => {
    const f = e.target.files[0], img = document.getElementById('apercu');
    if (f) { img.src = URL.createObjectURL(f); img.style.display = 'block'; }
});
</script>

<?php include '../includes/footer.php'; ?>