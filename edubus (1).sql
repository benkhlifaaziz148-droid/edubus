-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Hôte : 127.0.0.1
-- Généré le : mar. 24 fév. 2026 à 01:13
-- Version du serveur : 10.4.32-MariaDB
-- Version de PHP : 8.2.12

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Base de données : `edubus`
--

-- --------------------------------------------------------

--
-- Structure de la table `admin`
--

CREATE TABLE `admin` (
  `idAdmin` int(11) NOT NULL,
  `nomadmin` varchar(100) NOT NULL,
  `email` varchar(100) NOT NULL,
  `password` varchar(255) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Structure de la table `bus`
--

CREATE TABLE `bus` (
  `idBus` int(11) NOT NULL,
  `immatriculation` varchar(50) NOT NULL,
  `numbus` int(11) NOT NULL,
  `capacite` int(11) DEFAULT NULL,
  `modele` varchar(100) DEFAULT NULL,
  `idchauffeur` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Déchargement des données de la table `bus`
--

INSERT INTO `bus` (`idBus`, `immatriculation`, `numbus`, `capacite`, `modele`, `idchauffeur`) VALUES
(2, 'TN-3.032', 1, 45, 'mercedes', NULL);

-- --------------------------------------------------------

--
-- Structure de la table `chauffeur`
--

CREATE TABLE `chauffeur` (
  `idchauffeur` int(11) NOT NULL,
  `nomchauffeur` varchar(100) NOT NULL,
  `prenomchauffeur` varchar(100) NOT NULL,
  `email_chauffeur` varchar(100) DEFAULT NULL,
  `password_chauffeur` varchar(100) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Déchargement des données de la table `chauffeur`
--

INSERT INTO `chauffeur` (`idchauffeur`, `nomchauffeur`, `prenomchauffeur`, `email_chauffeur`, `password_chauffeur`) VALUES
(1, 'chauff', 'chauff', 'chauff@gmail.com', NULL);

-- --------------------------------------------------------

--
-- Structure de la table `cours`
--

CREATE TABLE `cours` (
  `idCours` int(11) NOT NULL,
  `titre` varchar(150) NOT NULL,
  `description` text DEFAULT NULL,
  `typeContenu` enum('audio','pdf','video','quiz') NOT NULL,
  `fichier` varchar(255) NOT NULL,
  `dateAjout` datetime DEFAULT current_timestamp(),
  `idAdmin` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Structure de la table `eleve`
--

CREATE TABLE `eleve` (
  `idEleve` int(11) NOT NULL,
  `nomeleve` varchar(100) NOT NULL,
  `prenomeleve` varchar(100) NOT NULL,
  `classe` varchar(50) DEFAULT NULL,
  `email_eleve` varchar(100) DEFAULT NULL,
  `password_eleve` varchar(255) NOT NULL,
  `datedenaissance` date DEFAULT NULL,
  `idparent` int(11) DEFAULT NULL,
  `idBus` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Déchargement des données de la table `eleve`
--

INSERT INTO `eleve` (`idEleve`, `nomeleve`, `prenomeleve`, `classe`, `email_eleve`, `password_eleve`, `datedenaissance`, `idparent`, `idBus`) VALUES
(7, 'aziz', 'aziz', 'CE1', NULL, '', '0005-05-18', 7, NULL),
(8, 'aziz', 'aziz', 'CE1', NULL, '', '2003-05-16', 8, NULL),
(10, 'aziz', 'aziz', 'CE2', NULL, '', '2003-08-15', 10, NULL),
(12, 'aziz', 'aziz', 'CP', NULL, '', '2003-06-18', 12, NULL),
(13, 'vistula', 'moza', 'CE2', NULL, '', '2001-07-16', 13, NULL),
(14, 'test', 'test', 'CE1', NULL, '', '2001-04-16', 14, NULL);

-- --------------------------------------------------------

--
-- Structure de la table `gps`
--

CREATE TABLE `gps` (
  `idPosition` int(11) NOT NULL,
  `latitude` double NOT NULL,
  `longitude` double NOT NULL,
  `vitesse` double DEFAULT NULL,
  `dateHeure` datetime DEFAULT current_timestamp(),
  `idBus` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Structure de la table `parent`
--

CREATE TABLE `parent` (
  `idparent` int(11) NOT NULL,
  `nomparent` varchar(100) NOT NULL,
  `prenomparent` varchar(100) NOT NULL,
  `tel` varchar(20) DEFAULT NULL,
  `email_parent` varchar(100) DEFAULT NULL,
  `password_parent` varchar(255) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Déchargement des données de la table `parent`
--

INSERT INTO `parent` (`idparent`, `nomparent`, `prenomparent`, `tel`, `email_parent`, `password_parent`) VALUES
(1, 'azaz', '', '5959595959', NULL, ''),
(2, 'azaz', '', '5959595959', NULL, ''),
(3, 'azaz', '', '5959595959', NULL, ''),
(4, 'azaz', '', '5959595959', NULL, ''),
(5, 'azaz', '', '5959595959', NULL, ''),
(6, 'azaz', '', '5959595959', NULL, ''),
(7, 'azaz', '', '6489998', NULL, ''),
(8, 'azaz', '', '29154109', NULL, ''),
(9, 'azaz', '', '29154109', NULL, ''),
(10, 'azaz', '', '29154109', NULL, ''),
(11, 'azaz', '', '29154109', NULL, ''),
(12, 'azaz', '', '29154109', NULL, ''),
(13, 'azaz', '', '29154109', NULL, ''),
(14, 'azaz', '', '29154109', NULL, '');

-- --------------------------------------------------------

--
-- Structure de la table `quiz`
--

CREATE TABLE `quiz` (
  `idquiz` int(11) NOT NULL,
  `nomQuiz` varchar(100) NOT NULL,
  `note` int(11) DEFAULT NULL,
  `idEleve` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Structure de la table `rfid`
--

CREATE TABLE `rfid` (
  `idRfid` int(11) NOT NULL,
  `codeRfid` varchar(100) NOT NULL,
  `dateActivation` datetime DEFAULT current_timestamp(),
  `statut` enum('actif','desactive') DEFAULT 'actif',
  `idEleve` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Index pour les tables déchargées
--

--
-- Index pour la table `admin`
--
ALTER TABLE `admin`
  ADD PRIMARY KEY (`idAdmin`),
  ADD UNIQUE KEY `email` (`email`);

--
-- Index pour la table `bus`
--
ALTER TABLE `bus`
  ADD PRIMARY KEY (`idBus`),
  ADD UNIQUE KEY `idchauffeur` (`idchauffeur`);

--
-- Index pour la table `chauffeur`
--
ALTER TABLE `chauffeur`
  ADD PRIMARY KEY (`idchauffeur`),
  ADD UNIQUE KEY `email` (`email_chauffeur`),
  ADD UNIQUE KEY `password_chauffeur` (`password_chauffeur`);

--
-- Index pour la table `cours`
--
ALTER TABLE `cours`
  ADD PRIMARY KEY (`idCours`),
  ADD KEY `idAdmin` (`idAdmin`);

--
-- Index pour la table `eleve`
--
ALTER TABLE `eleve`
  ADD PRIMARY KEY (`idEleve`),
  ADD UNIQUE KEY `email_eleve` (`email_eleve`),
  ADD KEY `idparent` (`idparent`),
  ADD KEY `idBus` (`idBus`);

--
-- Index pour la table `gps`
--
ALTER TABLE `gps`
  ADD PRIMARY KEY (`idPosition`),
  ADD KEY `idBus` (`idBus`);

--
-- Index pour la table `parent`
--
ALTER TABLE `parent`
  ADD PRIMARY KEY (`idparent`),
  ADD UNIQUE KEY `email` (`email_parent`);

--
-- Index pour la table `quiz`
--
ALTER TABLE `quiz`
  ADD PRIMARY KEY (`idquiz`),
  ADD KEY `idEleve` (`idEleve`);

--
-- Index pour la table `rfid`
--
ALTER TABLE `rfid`
  ADD PRIMARY KEY (`idRfid`),
  ADD UNIQUE KEY `codeRfid` (`codeRfid`),
  ADD UNIQUE KEY `idEleve` (`idEleve`);

--
-- AUTO_INCREMENT pour les tables déchargées
--

--
-- AUTO_INCREMENT pour la table `admin`
--
ALTER TABLE `admin`
  MODIFY `idAdmin` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT pour la table `bus`
--
ALTER TABLE `bus`
  MODIFY `idBus` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT pour la table `chauffeur`
--
ALTER TABLE `chauffeur`
  MODIFY `idchauffeur` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT pour la table `cours`
--
ALTER TABLE `cours`
  MODIFY `idCours` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT pour la table `eleve`
--
ALTER TABLE `eleve`
  MODIFY `idEleve` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=15;

--
-- AUTO_INCREMENT pour la table `gps`
--
ALTER TABLE `gps`
  MODIFY `idPosition` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT pour la table `parent`
--
ALTER TABLE `parent`
  MODIFY `idparent` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=15;

--
-- AUTO_INCREMENT pour la table `quiz`
--
ALTER TABLE `quiz`
  MODIFY `idquiz` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT pour la table `rfid`
--
ALTER TABLE `rfid`
  MODIFY `idRfid` int(11) NOT NULL AUTO_INCREMENT;

--
-- Contraintes pour les tables déchargées
--

--
-- Contraintes pour la table `bus`
--
ALTER TABLE `bus`
  ADD CONSTRAINT `bus_ibfk_1` FOREIGN KEY (`idchauffeur`) REFERENCES `chauffeur` (`idchauffeur`) ON DELETE SET NULL;

--
-- Contraintes pour la table `cours`
--
ALTER TABLE `cours`
  ADD CONSTRAINT `cours_ibfk_1` FOREIGN KEY (`idAdmin`) REFERENCES `admin` (`idAdmin`) ON DELETE SET NULL;

--
-- Contraintes pour la table `eleve`
--
ALTER TABLE `eleve`
  ADD CONSTRAINT `eleve_ibfk_1` FOREIGN KEY (`idparent`) REFERENCES `parent` (`idparent`) ON DELETE SET NULL,
  ADD CONSTRAINT `eleve_ibfk_2` FOREIGN KEY (`idBus`) REFERENCES `bus` (`idBus`) ON DELETE SET NULL;

--
-- Contraintes pour la table `gps`
--
ALTER TABLE `gps`
  ADD CONSTRAINT `gps_ibfk_1` FOREIGN KEY (`idBus`) REFERENCES `bus` (`idBus`) ON DELETE CASCADE;

--
-- Contraintes pour la table `quiz`
--
ALTER TABLE `quiz`
  ADD CONSTRAINT `quiz_ibfk_1` FOREIGN KEY (`idEleve`) REFERENCES `eleve` (`idEleve`) ON DELETE CASCADE;

--
-- Contraintes pour la table `rfid`
--
ALTER TABLE `rfid`
  ADD CONSTRAINT `rfid_ibfk_1` FOREIGN KEY (`idEleve`) REFERENCES `eleve` (`idEleve`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
