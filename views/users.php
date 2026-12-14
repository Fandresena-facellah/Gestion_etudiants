<?php
require_once '../includes/auth_check.php';
$roleActuel = $_SESSION['user_role'] ?? $_SESSION['role'] ?? ($_SESSION['user']['role'] ?? '');
if ($roleActuel !== 'admin') {
    header('Location: dashboard.php');
    exit;
}
require_once '../config/database.php';

$erreur = '';
$succes = '';
$edit = null;

if (isset($_GET['edit'])) {
    $st = $pdo->prepare('SELECT id, nom, email, role FROM users WHERE id = ?');
    $st->execute([(int) $_GET['edit']]);
    $edit = $st->fetch();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!hash_equals($_SESSION['csrf'] ?? '', $_POST['csrf'] ?? '')) die('CSRF invalide.');
    $action = $_POST['action'] ?? '';

    if ($action === 'save') {
        $id    = (int) ($_POST['id'] ?? 0);
        $nom   = trim($_POST['nom'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $role  = in_array($_POST['role'] ?? '', ['admin', 'secretaire'], true) ? $_POST['role'] : 'secretaire';
        $mdp   = $_POST['mot_de_passe'] ?? '';

        if ($nom === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $erreur = 'Nom et e-mail valide obligatoires.';
        } elseif ($id === 0 && strlen($mdp) < 5) {
            $erreur = 'Le mot de passe doit contenir au moins 5 caractères.';
        } else {
            try {
                if ($id > 0) {
                    if ($mdp !== '') {
                        $hash = password_hash($mdp, PASSWORD_DEFAULT);
                        $pdo->prepare('UPDATE users SET nom = ?, email = ?, role = ?, mot_de_passe = ? WHERE id = ?')
                            ->execute([$nom, $email, $role, $hash, $id]);
                    } else {
                        $pdo->prepare('UPDATE users SET nom = ?, email = ?, role = ? WHERE id = ?')
                            ->execute([$nom, $email, $role, $id]);
                    }
                    $succes = 'Utilisateur modifié.';
                } else {
                    $hash = password_hash($mdp, PASSWORD_DEFAULT);
                    $pdo->prepare('INSERT INTO users (nom, email, mot_de_passe, role) VALUES (?, ?, ?, ?)')
                        ->execute([$nom, $email, $hash, $role]);
                    $succes = 'Utilisateur créé.';
                }
                $edit = null;
            } catch (PDOException $e) {
                $erreur = 'Cet e-mail est déjà utilisé par un autre compte.';
            }
        }
    } elseif ($action === 'delete') {
        $id = (int) ($_POST['id'] ?? 0);
        if ($id === (int) ($_SESSION['user_id'] ?? 0)) {
            $erreur = 'Vous ne pouvez pas supprimer votre propre compte connecté.';
        } else {
            $pdo->prepare('DELETE FROM users WHERE id = ?')->execute([$id]);
            $succes = 'Utilisateur supprimé.';
        }
    }
}

$users = $pdo->query('SELECT id, nom, email, role, created_at FROM users ORDER BY id')->fetchAll();

$titre = 'Gestion des utilisateurs';
include '../includes/header.php';
?>

<div class="card">
    <h3 style="margin-bottom:1rem;"><?= $edit ? 'Modifier un utilisateur' : 'Ajouter un utilisateur' ?></h3>
    <?php if ($erreur): ?><div class="erreur"><?= htmlspecialchars($erreur) ?></div><?php endif; ?>
    <?php if ($succes): ?><div style="background:#dcfce7; color:#15803d; padding:.8rem; border-radius:8px; margin-bottom:1rem;"><?= htmlspecialchars($succes) ?></div><?php endif; ?>

    <form method="POST" class="form-grid" style="align-items:end;">
        <input type="hidden" name="csrf" value="<?= htmlspecialchars($_SESSION['csrf'] ?? '') ?>">
        <input type="hidden" name="action" value="save">
        <input type="hidden" name="id" value="<?= (int) ($edit['id'] ?? 0) ?>">

        <div>
            <label>Nom complet *</label>
            <input type="text" name="nom" required value="<?= htmlspecialchars($edit['nom'] ?? '') ?>">
        </div>
        <div>
            <label>E-mail *</label>
            <input type="email" name="email" required value="<?= htmlspecialchars($edit['email'] ?? '') ?>">
        </div>
        <div>
            <label>Rôle *</label>
            <select name="role">
                <option value="secretaire" <?= ($edit['role'] ?? '') === 'secretaire' ? 'selected' : '' ?>>Secrétaire</option>
                <option value="admin" <?= ($edit['role'] ?? '') === 'admin' ? 'selected' : '' ?>>Administrateur</option>
            </select>
        </div>
        <div>
            <label>Mot de passe <?= $edit ? '(laisser vide pour conserver)' : '*' ?></label>
            <input type="password" name="mot_de_passe" <?= $edit ? '' : 'required' ?>>
        </div>
        <div style="display:flex; gap:8px;">
            <button type="submit" class="btn"><?= $edit ? 'Mettre à jour' : 'Créer' ?></button>
            <?php if ($edit): ?><a href="users.php" class="btn" style="background:#64748b;">Annuler</a><?php endif; ?>
        </div>
    </form>
</div>

<div class="card">
    <h3 style="margin-bottom:1rem;">Comptes d'accès (<?= count($users) ?>)</h3>
    <div class="table-wrap">
        <table>
            <tr>
                <th>Nom</th>
                <th>E-mail</th>
                <th>Rôle</th>
                <th>Créé le</th>
                <th>Actions</th>
            </tr>
            <?php foreach ($users as $u): ?>
            <tr>
                <td><strong><?= htmlspecialchars($u['nom']) ?></strong></td>
                <td><?= htmlspecialchars($u['email']) ?></td>
                <td><span class="badge" style="background:<?= $u['role'] === 'admin' ? '#fef3c7;color:#b45309' : '#e0e7ff;color:#3730a3' ?>;"><?= htmlspecialchars($u['role']) ?></span></td>
                <td><?= htmlspecialchars($u['created_at']) ?></td>
                <td>
                    <a href="users.php?edit=<?= (int) $u['id'] ?>" class="btn-sm btn-modifier">✏️ Modifier</a>
                    <button type="button" class="btn-sm btn-supprimer" onclick="supprimerUser(<?= (int) $u['id'] ?>, '<?= htmlspecialchars(addslashes($u['nom'])) ?>')">🗑️ Supprimer</button>
                </td>
            </tr>
            <?php endforeach; ?>
        </table>
    </div>
</div>

<form id="formDelUser" method="POST" style="display:none;">
    <input type="hidden" name="csrf" value="<?= htmlspecialchars($_SESSION['csrf'] ?? '') ?>">
    <input type="hidden" name="action" value="delete">
    <input type="hidden" name="id" id="delUserId">
</form>

<script>
function supprimerUser(id, nom) {
    Swal.fire({
        title: 'Supprimer le compte ' + nom + ' ?',
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#dc2626',
        confirmButtonText: 'Supprimer',
        cancelButtonText: 'Annuler'
    }).then(r => {
        if (r.isConfirmed) {
            document.getElementById('delUserId').value = id;
            document.getElementById('formDelUser').submit();
        }
    });
}
</script>

<?php include '../includes/footer.php'; ?>