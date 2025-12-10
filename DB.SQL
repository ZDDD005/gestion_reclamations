SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


CREATE TABLE `categories` (
  `id` int(11) NOT NULL,
  `nom` varchar(100) NOT NULL,
  `description` text DEFAULT NULL,
  `date_creation` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;


INSERT INTO `categories` (`id`, `nom`, `description`, `date_creation`) VALUES
(1, 'Administrative', 'Problèmes administratifs et procédures', '2025-11-19 14:46:14'),
(2, 'Technique', 'Problèmes techniques et informatiques', '2025-11-19 14:46:14'),
(3, 'Financière', 'Questions financières et facturation', '2025-11-19 14:46:14'),
(4, 'Service', 'Problèmes de service client', '2025-11-19 14:46:14'),
(5, 'Autre', 'Autres types de réclamations', '2025-11-19 14:46:14');


CREATE TABLE `commentaires` (
  `id` int(11) NOT NULL,
  `reclamation_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `commentaire` text NOT NULL,
  `type` enum('interne','public') DEFAULT 'public',
  `date_commentaire` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;


CREATE TABLE `historique_statuts` (
  `id` int(11) NOT NULL,
  `reclamation_id` int(11) NOT NULL,
  `ancien_statut` varchar(50) DEFAULT NULL,
  `nouveau_statut` varchar(50) NOT NULL,
  `user_id` int(11) NOT NULL,
  `date_changement` timestamp NOT NULL DEFAULT current_timestamp(),
  `raison` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;


INSERT INTO `historique_statuts` (`id`, `reclamation_id`, `ancien_statut`, `nouveau_statut`, `user_id`, `date_changement`, `raison`) VALUES
(1, 1, 'nouvelle', 'en_cours', 2, '2025-11-19 14:52:34', NULL),
(2, 1, 'en_cours', 'resolue', 2, '2025-11-19 14:53:07', NULL),
(3, 1, 'resolue', 'fermee', 2, '2025-11-20 12:05:57', NULL),
(4, 2, 'nouvelle', 'en_cours', 2, '2025-11-20 12:10:29', NULL),
(5, 3, 'nouvelle', 'en_cours', 2, '2025-12-08 13:44:42', NULL),
(6, 3, 'en_cours', 'resolue', 2, '2025-12-08 13:44:53', NULL),
(7, 2, 'en_cours', 'en_cours', 2, '2025-12-08 13:45:08', NULL),
(8, 2, 'en_cours', 'en_attente', 2, '2025-12-08 13:45:13', NULL),
(9, 2, 'en_attente', 'fermee', 2, '2025-12-08 13:45:18', NULL);


CREATE TABLE `pieces_jointes` (
  `id` int(11) NOT NULL,
  `reclamation_id` int(11) NOT NULL,
  `nom_fichier` varchar(255) NOT NULL,
  `chemin_fichier` varchar(500) NOT NULL,
  `type_fichier` varchar(100) DEFAULT NULL,
  `taille` int(11) DEFAULT NULL,
  `date_upload` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;


CREATE TABLE `reclamations` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `categorie_id` int(11) NOT NULL,
  `objet` varchar(255) NOT NULL,
  `description` text NOT NULL,
  `statut` enum('nouvelle','en_cours','en_attente','resolue','fermee') DEFAULT 'nouvelle',
  `date_soumission` timestamp NOT NULL DEFAULT current_timestamp(),
  `date_modification` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;


INSERT INTO `reclamations` (`id`, `user_id`, `categorie_id`, `objet`, `description`, `statut`, `date_soumission`, `date_modification`) VALUES
(1, 3, 3, 'réclamation1', 'Je me permets de vous contacter afin de signaler une erreur constatée dans le montant facturé', 'fermee', '2025-11-19 14:50:51', '2025-11-20 12:05:57'),
(2, 3, 1, 'réclamation2', 'réclamation concernant les processus administratives ', 'fermee', '2025-11-20 12:09:21', '2025-12-08 13:45:18'),
(3, 3, 3, 'réclamation3', 'description de la réclamation', 'resolue', '2025-12-08 13:43:49', '2025-12-08 13:44:53');


CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `nom` varchar(100) NOT NULL,
  `email` varchar(100) NOT NULL,
  `password` varchar(255) NOT NULL,
  `role` enum('reclamant','gestionnaire','admin') NOT NULL,
  `date_creation` timestamp NOT NULL DEFAULT current_timestamp(),
  `actif` tinyint(1) DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;


INSERT INTO `users` (`id`, `nom`, `email`, `password`, `role`, `date_creation`, `actif`) VALUES
(1, 'Administrateur', 'admin5@gmail.com', 'admin5', 'admin', '2025-11-19 14:46:14', 1),
(2, 'ziad', 'ziad5@gmail.com', 'ziad5', 'gestionnaire', '2025-11-19 14:48:20', 1),
(3, 'aymen', 'aymen5@gmail.com', 'aymen5', 'reclamant', '2025-11-19 14:49:03', 1),
(4, 'ahmed', 'ahmed5@gmail.com', 'ahmed5', 'reclamant', '2025-11-29 20:05:57', 1);


ALTER TABLE `categories`
  ADD PRIMARY KEY (`id`);


ALTER TABLE `commentaires`
  ADD PRIMARY KEY (`id`),
  ADD KEY `reclamation_id` (`reclamation_id`),
  ADD KEY `user_id` (`user_id`);


ALTER TABLE `historique_statuts`
  ADD PRIMARY KEY (`id`),
  ADD KEY `reclamation_id` (`reclamation_id`),
  ADD KEY `user_id` (`user_id`);


ALTER TABLE `pieces_jointes`
  ADD PRIMARY KEY (`id`),
  ADD KEY `reclamation_id` (`reclamation_id`);


ALTER TABLE `reclamations`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`),
  ADD KEY `categorie_id` (`categorie_id`);


ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `email` (`email`);


ALTER TABLE `categories`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;


ALTER TABLE `commentaires`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;


ALTER TABLE `historique_statuts`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=10;


ALTER TABLE `pieces_jointes`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;


ALTER TABLE `reclamations`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;


ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;


ALTER TABLE `commentaires`
  ADD CONSTRAINT `commentaires_ibfk_1` FOREIGN KEY (`reclamation_id`) REFERENCES `reclamations` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `commentaires_ibfk_2` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`);


ALTER TABLE `historique_statuts`
  ADD CONSTRAINT `historique_statuts_ibfk_1` FOREIGN KEY (`reclamation_id`) REFERENCES `reclamations` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `historique_statuts_ibfk_2` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`);


ALTER TABLE `pieces_jointes`
  ADD CONSTRAINT `pieces_jointes_ibfk_1` FOREIGN KEY (`reclamation_id`) REFERENCES `reclamations` (`id`) ON DELETE CASCADE;


ALTER TABLE `reclamations`
  ADD CONSTRAINT `reclamations_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`),
  ADD CONSTRAINT `reclamations_ibfk_2` FOREIGN KEY (`categorie_id`) REFERENCES `categories` (`id`);
COMMIT;