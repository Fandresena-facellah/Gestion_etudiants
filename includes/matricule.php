<?php
function genererMatricule(PDO $pdo, int $departementId): int
{
    $st = $pdo->prepare('SELECT prefixe FROM departements WHERE id = ?');
    $st->execute([$departementId]);
    $prefixe = $st->fetchColumn();

    if ($prefixe === false) {
        throw new RuntimeException('Département introuvable.');
    }

    $debut = (int) $prefixe * 1000;
    $fin   = $debut + 999;

    // On cherche le plus grand matricule du département (actifs ET archivés) pour ne jamais réattribuer un ancien numéro
    $st = $pdo->prepare('SELECT MAX(student_id) FROM students WHERE departement_id = ?');
    $st->execute([$departementId]);
    $dernier = $st->fetchColumn();

    if ($dernier === null) {
        return $debut; // Ex: 30000 pour Informatique, 10000 pour Théologie
    }
    if ((int) $dernier >= $fin) {
        throw new RuntimeException('Département complet : plage de matricules (' . $debut . '-' . $fin . ') atteinte.');
    }

    return (int) $dernier + 1;
}