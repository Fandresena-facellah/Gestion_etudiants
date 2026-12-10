-- phpMyAdmin SQL Dump
-- version 5.2.2
-- https://www.phpmyadmin.net/
--
-- Hôte : 127.0.0.1:3306
-- Généré le : jeu. 10 déc. 2026 à 13:56
-- Version du serveur : 8.0.46
-- Version de PHP : 8.3.36

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Base de données : `gestion_etudiants`
--

-- --------------------------------------------------------

--
-- Structure de la table `departements`
--

CREATE TABLE `departements` (
  `id` int NOT NULL,
  `nom` varchar(100) NOT NULL,
  `code` varchar(10) NOT NULL,
  `prefixe` tinyint UNSIGNED NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Déchargement des données de la table `departements`
--

INSERT INTO `departements` (`id`, `nom`, `code`, `prefixe`) VALUES
(1, 'Informatique', 'INFO', 30),
(2, 'Théologie', 'THEO', 10),
(3, 'Gestion', 'GEST', 20),
(4, 'Droit', 'DROI', 40);

-- --------------------------------------------------------

--
-- Structure de la table `inscriptions`
--

CREATE TABLE `inscriptions` (
  `id` int NOT NULL,
  `student_id` int UNSIGNED NOT NULL,
  `annee_academique` varchar(9) NOT NULL,
  `type` enum('inscription','reinscription') NOT NULL DEFAULT 'inscription',
  `statut` enum('en_attente','validee','refusee') NOT NULL DEFAULT 'validee',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Déchargement des données de la table `inscriptions`
--

INSERT INTO `inscriptions` (`id`, `student_id`, `annee_academique`, `type`, `statut`, `created_at`) VALUES
(1, 30000, '2025-2026', 'inscription', 'validee', '2026-12-03 15:40:44'),
(2, 30000, '2026-2027', 'reinscription', 'validee', '2026-12-03 15:40:44'),
(3, 30001, '2025-2026', 'inscription', 'validee', '2026-12-03 15:40:44'),
(4, 30001, '2026-2027', 'reinscription', 'en_attente', '2026-12-03 15:40:44'),
(5, 30002, '2026-2027', 'inscription', 'validee', '2026-12-03 15:40:44'),
(6, 30003, '2026-2027', 'inscription', 'validee', '2026-12-03 15:40:44'),
(7, 30004, '2026-2027', 'inscription', 'validee', '2026-12-03 15:40:44'),
(8, 30005, '2026-2027', 'inscription', 'validee', '2026-12-03 15:40:44'),
(9, 10000, '2025-2026', 'inscription', 'validee', '2026-12-03 15:40:44'),
(10, 10000, '2026-2027', 'reinscription', 'validee', '2026-12-03 15:40:44'),
(11, 10001, '2026-2027', 'inscription', 'validee', '2026-12-03 15:40:44'),
(12, 10002, '2026-2027', 'inscription', 'validee', '2026-12-03 15:40:44'),
(13, 10003, '2026-2027', 'inscription', 'validee', '2026-12-03 15:40:44'),
(14, 10004, '2026-2027', 'inscription', 'validee', '2026-12-03 15:40:44'),
(15, 20000, '2026-2027', 'inscription', 'validee', '2026-12-03 15:40:44'),
(16, 20001, '2026-2027', 'inscription', 'validee', '2026-12-03 15:40:44'),
(17, 20002, '2026-2027', 'inscription', 'validee', '2026-12-03 15:40:44'),
(18, 20003, '2026-2027', 'inscription', 'validee', '2026-12-03 15:40:44'),
(19, 20004, '2026-2027', 'inscription', 'validee', '2026-12-03 15:40:44'),
(20, 40000, '2026-2027', 'inscription', 'validee', '2026-12-03 15:40:44'),
(21, 40001, '2026-2027', 'inscription', 'validee', '2026-12-03 15:40:44'),
(22, 40002, '2026-2027', 'inscription', 'validee', '2026-12-03 15:40:44'),
(23, 40003, '2026-2027', 'inscription', 'validee', '2026-12-03 15:40:44'),
(24, 20005, '2026-2027', 'inscription', 'validee', '2026-12-03 16:11:15'),
(26, 10000, '2027-2028', 'reinscription', 'validee', '2026-12-04 02:44:17');

-- --------------------------------------------------------

--
-- Structure de la table `parcours`
--

CREATE TABLE `parcours` (
  `id` int NOT NULL,
  `nom` varchar(100) NOT NULL,
  `departement_id` int NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Déchargement des données de la table `parcours`
--

INSERT INTO `parcours` (`id`, `nom`, `departement_id`) VALUES
(1, 'Génie Logiciel', 1),
(2, 'Réseaux et Systèmes', 1),
(4, 'Sciences Bibliques', 2),
(3, 'Théologie Pastorale', 2),
(5, 'Comptabilité et Finance', 3),
(6, 'Marketing et Commerce', 3),
(7, 'Droit Privé', 4),
(8, 'Droit Public', 4);

-- --------------------------------------------------------

--
-- Structure de la table `students`
--

CREATE TABLE `students` (
  `student_id` int UNSIGNED NOT NULL,
  `nom` varchar(100) NOT NULL,
  `prenom` varchar(100) NOT NULL,
  `date_naissance` date NOT NULL,
  `sexe` enum('M','F') NOT NULL,
  `email` varchar(150) NOT NULL,
  `telephone` varchar(20) DEFAULT NULL,
  `ville` varchar(100) NOT NULL DEFAULT 'Antananarivo',
  `departement_id` int NOT NULL,
  `parcours_id` int NOT NULL,
  `photo` varchar(255) DEFAULT NULL,
  `statut` enum('actif','archive') NOT NULL DEFAULT 'actif',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `deleted_at` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Déchargement des données de la table `students`
--

INSERT INTO `students` (`student_id`, `nom`, `prenom`, `date_naissance`, `sexe`, `email`, `telephone`, `ville`, `departement_id`, `parcours_id`, `photo`, `statut`, `created_at`, `deleted_at`) VALUES
(10000, 'RAZAFY', 'Samuel', '2001-05-18', 'M', 'samuel.razafy@etu.mg', '0337788990', 'Antsirabe', 2, 3, NULL, 'actif', '2026-12-03 15:40:44', NULL),
(10001, 'RAMANANA', 'Esther', '2002-08-25', 'F', 'esther.ramanana@etu.mg', '0348899001', 'Antananarivo', 2, 4, NULL, 'actif', '2026-12-03 15:40:44', NULL),
(10002, 'SOLOFO', 'Daniel', '2000-12-03', 'M', 'daniel.solofo@etu.mg', '0329900112', 'Fianarantsoa', 2, 3, NULL, 'actif', '2026-12-03 15:40:44', NULL),
(10003, 'RAHARI', 'Sarah', '2003-04-17', 'F', 'sarah.rahari@etu.mg', '0381011121', 'Toliara', 2, 4, NULL, 'actif', '2026-12-03 15:40:44', NULL),
(10004, 'NIRINA', 'David', '2001-10-09', 'M', 'david.nirina@etu.mg', '0341314151', 'Antananarivo', 2, 3, NULL, 'actif', '2026-12-03 15:40:44', NULL),
(20000, 'RAJAONA', 'Lanto', '2004-06-12', 'F', 'lanto.rajaona@etu.mg', '0331617181', 'Antananarivo', 3, 5, NULL, 'actif', '2026-12-03 15:40:44', NULL),
(20001, 'TSIRESY', 'Kevin', '2005-03-28', 'M', 'kevin.tsiresy@etu.mg', '0341920212', 'Toamasina', 3, 6, NULL, 'actif', '2026-12-03 15:40:44', NULL),
(20002, 'VOLOLONA', 'Aina', '2004-11-15', 'F', 'aina.vololona@etu.mg', '0322223242', 'Antsirabe', 3, 5, NULL, 'actif', '2026-12-03 15:40:44', NULL),
(20003, 'MAMINIAINA', 'Rija', '2003-07-04', 'M', 'rija.maminiaina@etu.mg', '0382526272', 'Antananarivo', 3, 6, NULL, 'actif', '2026-12-03 15:40:44', NULL),
(20004, 'HARISOA', 'Tiana', '2005-09-21', 'F', 'tiana.harisoa@etu.mg', '0342829303', 'Mahajanga', 3, 5, NULL, 'actif', '2026-12-03 15:40:44', NULL),
(20005, 'FAFA', 'FAFA', '2005-07-14', 'M', 'nomenjanahary.amb@zurcher.edu.mg', '0380000000', 'Antananarivo', 3, 5, '6aef41e92a4ab7e109a26dae9010e027.jpg', 'archive', '2026-12-03 16:11:15', NULL),
(30000, 'RAKOTO', 'Jean Luc', '2004-03-14', 'M', 'jean.rakoto@etu.mg', '0341122334', 'Antananarivo', 1, 1, NULL, 'actif', '2026-12-03 15:40:44', NULL),
(30001, 'RASOA', 'Mialy', '2005-07-22', 'F', 'mialy.rasoa@etu.mg', '0332233445', 'Antsirabe', 1, 1, NULL, 'actif', '2026-12-03 15:40:44', NULL),
(30002, 'RANDRIA', 'Tojo', '2003-11-05', 'M', 'tojo.randria@etu.mg', '0323344556', 'Fianarantsoa', 1, 2, NULL, 'actif', '2026-12-03 15:40:44', NULL),
(30003, 'RAVELO', 'Nomena', '2005-01-19', 'F', 'nomena.ravelo@etu.mg', '0344455667', 'Antananarivo', 1, 2, NULL, 'actif', '2026-12-03 15:40:44', NULL),
(30004, 'ANDRIA', 'Hery', '2004-09-30', 'M', 'hery.andria@etu.mg', '0385566778', 'Toamasina', 1, 1, NULL, 'actif', '2026-12-03 15:40:44', NULL),
(30005, 'RABE', 'Fanja', '2006-02-11', 'F', 'fanja.rabe@etu.mg', '0346677889', 'Mahajanga', 1, 2, NULL, 'actif', '2026-12-03 15:40:44', NULL),
(40000, 'RATSIMBA', 'Patrick', '2003-02-14', 'M', 'patrick.ratsimba@etu.mg', '0333132333', 'Antananarivo', 4, 7, NULL, 'actif', '2026-12-03 15:40:44', NULL),
(40001, 'ONISOA', 'claire', '2004-12-29', 'F', 'claire.onisoa@etu.mg', '0343435363', 'Fianarantsoa', 4, 8, NULL, 'actif', '2026-12-03 15:40:44', NULL),
(40002, 'HERINIAINA', 'Marc', '2002-04-08', 'M', 'marc.heriniaina@etu.mg', '0323738393', 'Antananarivo', 4, 7, NULL, 'actif', '2026-12-03 15:40:44', NULL),
(40003, 'DOMOINA', 'Fara', '2005-05-19', 'F', 'fara.domoina@etu.mg', '0384041424', 'Antsiranana', 4, 8, NULL, 'actif', '2026-12-03 15:40:44', NULL);

-- --------------------------------------------------------

--
-- Structure de la table `users`
--

CREATE TABLE `users` (
  `id` int NOT NULL,
  `nom` varchar(100) NOT NULL,
  `email` varchar(150) NOT NULL,
  `mot_de_passe` varchar(255) NOT NULL,
  `role` enum('admin','secretaire') NOT NULL DEFAULT 'secretaire',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Déchargement des données de la table `users`
--

INSERT INTO `users` (`id`, `nom`, `email`, `mot_de_passe`, `role`, `created_at`) VALUES
(1, 'Fandresena Admin', 'fandresena@gmail.com', '$2y$10$uFzyrDZ6ohHLCQDQ0GWteewOGfav532oaAsDUzWYYoDuMwpxigpuu', 'admin', '2026-12-03 15:40:44'),
(2, 'Secrétariat Scolarité', 'secretaire@gmail.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'secretaire', '2026-12-03 15:40:44');

--
-- Index pour les tables déchargées
--

--
-- Index pour la table `departements`
--
ALTER TABLE `departements`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `nom` (`nom`),
  ADD UNIQUE KEY `code` (`code`),
  ADD UNIQUE KEY `prefixe` (`prefixe`);

--
-- Index pour la table `inscriptions`
--
ALTER TABLE `inscriptions`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `student_id` (`student_id`,`annee_academique`);

--
-- Index pour la table `parcours`
--
ALTER TABLE `parcours`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `departement_id` (`departement_id`,`nom`);

--
-- Index pour la table `students`
--
ALTER TABLE `students`
  ADD PRIMARY KEY (`student_id`),
  ADD UNIQUE KEY `email` (`email`),
  ADD KEY `fk_students_departement` (`departement_id`),
  ADD KEY `fk_students_parcours` (`parcours_id`);

--
-- Index pour la table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `email` (`email`);

--
-- AUTO_INCREMENT pour les tables déchargées
--

--
-- AUTO_INCREMENT pour la table `departements`
--
ALTER TABLE `departements`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT pour la table `inscriptions`
--
ALTER TABLE `inscriptions`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=29;

--
-- AUTO_INCREMENT pour la table `parcours`
--
ALTER TABLE `parcours`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT pour la table `users`
--
ALTER TABLE `users`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- Contraintes pour les tables déchargées
--

--
-- Contraintes pour la table `inscriptions`
--
ALTER TABLE `inscriptions`
  ADD CONSTRAINT `fk_inscriptions_student` FOREIGN KEY (`student_id`) REFERENCES `students` (`student_id`) ON DELETE RESTRICT ON UPDATE CASCADE;

--
-- Contraintes pour la table `parcours`
--
ALTER TABLE `parcours`
  ADD CONSTRAINT `fk_parcours_departement` FOREIGN KEY (`departement_id`) REFERENCES `departements` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE;

--
-- Contraintes pour la table `students`
--
ALTER TABLE `students`
  ADD CONSTRAINT `fk_students_departement` FOREIGN KEY (`departement_id`) REFERENCES `departements` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_students_parcours` FOREIGN KEY (`parcours_id`) REFERENCES `parcours` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
