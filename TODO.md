# Plan de développement - Application Mythique+ WoW

## Phase 1 : Configuration et base du projet

### 1.1 Initialisation du projet Symfony
- [X] Créer le projet Symfony 7.2
- [X] Configurer l'environnement (`.env`)
- [X] Installer les dépendances nécessaires :
    - `symfony/http-client` (pour les appels API)
    - `symfony/serializer` (pour JSON)
    - `symfony/console` (pour les commandes)
- [X] Configurer Tailwind CSS

### 1.2 Configuration des fichiers JSON
- [X] Créer `var/config.json` (personnages)
- [X] Créer `var/dungeons.json` (donjons saison)
- [X] Créer `var/data.json` (données de sortie)
- [X] Créer des fixtures de test avec quelques personnages

### 1.3 Configuration API Blizzard
- [X] Service d'authentification OAuth Blizzard
- [X] Service client HTTP pour l'API
- [X] Configuration des credentials dans `.env`
- [X] Test de connexion API basique

## Phase 2 : Services et logique métier

### 2.1 Entités et DTOs
- [X] DTO `Character` (nom, serveur, classe, cote)
- [X] DTO `Dungeon` (id, nom, nom court)
- [X] DTO `CharacterData` (personnage + runs par donjon)
- [X] Service de sérialisation JSON

### 2.2 Services de données

#### 2.2.a Gestion des fichiers JSON
- [X] `ConfigurationService` : lecture des fichiers de config

#### 2.2.b API Blizzard
- [X] `BlizzardApiService` : appels vers l'API Blizzard
    - Authentification automatique
    - Récupération profil saison
    - Récupération profil semaine

#### 2.2.c Traitement des données
- [X] `DataProcessorService` : traitement et agrégation des données

### 2.3 Logique de mise à jour
- [X] `MythicPlusUpdaterService` : orchestration des mises à jour
- [X] Détection du reset hebdomadaire
- [X] Gestion des données manquantes ("N/A")
- [X] Sauvegarde des données dans le fichier JSON de sortie

## Phase 3 : Interface web

### 3.1 Controller et routes
- [X] `MythicPlusController` avec route unique `/`
- [X] Action d'affichage du tableau

### 3.2 Templates Twig
- [X] Template de base avec Tailwind CSS
- [X] Template du tableau principal :
    - Structure avec flex/grid 
    - En-têtes : Personnage, Classe, Cote, Donjons
    - Lignes : données par personnage
    - Distinction visuelle saison/semaine
- [X] Date & heure de dernière mise à jour

### 3.3 Styling avec Tailwind
- [X] Design responsive du tableau
- [X] Couleurs et styles pour les niveaux
- [X] Indicateurs pour données manquantes

## Phase 4 : Commandes et automatisation

### 4.1 Commande de mise à jour
- [X] `mythic-plus:update` - commande principale
- [ ] Logs détaillés des opérations
- [ ] Logs rotatifs

### 4.2 Commandes utilitaires
- [X] `app:mythic-plus:test-api` - test de connexion API
- [X] `app:mythic-plus:validate-config` - validation des fichiers config
- [X] `app:mythic-plus:dungeons` - Récupération des donjons saison (remplissage du `var/dungeons.json`)
- [X] `app:mythic-plus:character` - Ajoute un personnage à suivre (remplissage du `var/config.json`)

## Phase 5 : Tests et finalisation

- [ ] README complet avec installation
- [ ] Documentation des commandes

## Phase 6 : Pour aller plus loin

### Import des membres d'une guilde
- [X] Commande pour importer les membres d'une guilde
  - [X] Factoriser la commande `app:mythic-plus:character` avec un service
  - [X] Ajouter une nouvelle commande `app:mythic-plus:guild-import`
  - [X] Récupération de la liste des membres via l'API Blizzard
  - [X] Ajout des membres dans `var/config.json`
  - [X] Gestion des doublons (vérification par nom + serveur)

## Phase 7 : Autre fournisseur de données
- [ ] Intégration de l'API Raider.IO
  - [ ] Création d'une interface `ApiServiceInterface` (indépendante de l'API utilisée)
  - [ ] Mise à jour `BlizzardApiService` pour implémenter cette interface
  - [ ] Mise à jour des services existants pour utiliser l'interface
  - [ ] Création d'un service `RaiderIoApiService` implementant l'interface
  - [ ] Si nécessaire, adapter les DTOs et autres services
  - [ ] Configuration du choix de l'API à utiliser (dans le fichier `.env` par exemple)


## Étapes de validation par phase

### Validation Phase 1
- ✅ Projet Symfony fonctionnel avec Tailwind
- ✅ Fichiers JSON créés et lisibles
- ✅ Connexion API Blizzard réussie

### Validation Phase 2
- ✅ Récupération données d'un personnage test
- ✅ Traitement et sauvegarde JSON
- ✅ Gestion des erreurs API

### Validation Phase 3
- ✅ Affichage tableau avec données test
- ✅ Interface responsive et lisible
- ✅ Distinction saison/semaine visible

### Validation Phase 4
- ✅ Commande de mise à jour fonctionnelle
- ✅ Commandes utilitaires implémentées
- ✅ Cron configuré et testé
- ✅ Logs exploitables

### Validation Phase 5
- ✅ Documentation à jour
- ✅ Application déployée et stable

### Validation Phase 6
- ✅ Service `CharacterManagementService` créé et fonctionnel
- ✅ Commande `app:mythic-plus:guild-import` implémentée
- ✅ Récupération des membres d'une guilde via l'API Blizzard
- ✅ Import automatique avec gestion des doublons
- ✅ Filtrage par niveau minimum
- ✅ Mode simulation (`--dry-run`) disponible
