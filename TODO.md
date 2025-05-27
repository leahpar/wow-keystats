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
- [ ] Créer `var/config.json` (personnages)
- [ ] Créer `var/dungeons.json` (donjons saison)
- [ ] Créer `var/data.json` (données de sortie)
- [ ] Créer des fixtures de test avec quelques personnages

### 1.3 Configuration API Blizzard
- [ ] Service d'authentification OAuth Blizzard
- [ ] Service client HTTP pour l'API
- [ ] Configuration des credentials dans `.env`
- [ ] Test de connexion API basique

## Phase 2 : Services et logique métier

### 2.1 Entités et DTOs
- [ ] DTO `Character` (nom, serveur, classe, cote)
- [ ] DTO `Dungeon` (id, nom, nom court)
- [ ] DTO `CharacterData` (personnage + runs par donjon)
- [ ] Service de sérialisation JSON

### 2.2 Services de données

#### 2.2.a Gestion des fichiers JSON
- [ ] `ConfigurationService` : lecture des fichiers de config

#### 2.2.b API Blizzard
- [ ] `BlizzardApiService` : appels vers l'API Blizzard
    - Authentification automatique
    - Récupération profil saison
    - Récupération profil semaine

#### 2.2.c Traitement des données
- [ ] `DataProcessorService` : traitement et agrégation des données

### 2.3 Logique de mise à jour
- [ ] `MythicPlusUpdaterService` : orchestration des mises à jour
- [ ] Détection du reset hebdomadaire
- [ ] Gestion des données manquantes ("N/A")
- [ ] Sauvegarde des données dans le fichier JSON de sortie

## Phase 3 : Interface web

### 3.1 Controller et routes
- [ ] `MythicPlusController` avec route unique `/`
- [ ] Action d'affichage du tableau

### 3.2 Templates Twig
- [ ] Template de base avec Tailwind CSS
- [ ] Template du tableau principal :
    - Structure avec flex/grid 
    - En-têtes : Personnage, Classe, Cote, Donjons
    - Lignes : données par personnage
    - Distinction visuelle saison/semaine
- [ ] Date & heure de dernière mise à jour

### 3.3 Styling avec Tailwind
- [ ] Design responsive du tableau
- [ ] Couleurs et styles pour les niveaux
- [ ] Indicateurs pour données manquantes

## Phase 4 : Commandes et automatisation

### 4.1 Commande de mise à jour
- [ ] `app:mythic-plus:update` - commande principale
- [ ] Options : `--character=nom`, `--verbose`
- [ ] Logs détaillés des opérations
- [ ] Logs rotatifs

### 4.2 Commandes utilitaires
- [ ] `app:mythic-plus:test-api` - test de connexion API
- [ ] `app:mythic-plus:validate-config` - validation des fichiers config
- [ ] `app:mythic-plus:dungeons` - Récupération des donjons saison (remplissage du `var/dungeons.json`)
- [ ] `app:mythic-plus:character` - Ajoute un personnage à suivre (remplissage du `var/config.json`)
- [ ] `app:mythic-plus:clear-data` - remise à zéro des données

## Phase 5 : Tests et finalisation

- [ ] README complet avec installation
- [ ] Documentation des commandes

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
- ✅ Cron configuré et testé
- ✅ Logs exploitables

### Validation Phase 5
- ✅ Documentation à jour
- ✅ Application déployée et stable
