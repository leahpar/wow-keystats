# Spécifications - Application de Suivi Mythique+ WoW

## Vue d'ensemble
Application web simple pour suivre l'avancement des donjons Mythique+ entre amis sur World of Warcraft.
Interface en lecture seule avec mise à jour automatique des données via l'API Blizzard.

## Fonctionnalités

### Données trackées
**Liste des personnages :** `characters.json`
- Nom du personnage
- Classe
- Cote Mythique+ globale (score total)
- Serveur et région

```json
{
  "characters": [
    {
      "name": "Pseudonyme",
      "realm": "Hyjal",
      "region": "eu",
      "class": "Death Knight"
    }
  ]
}
```

**Liste des donjons :** `dungeons.json`
- ID du donjon
- Nom du donjon en français

```json
{
  "season_info": {
    "id": 13,
    "name": "The War Within Season 1"
  },
  "dungeons": [
    {
      "id": 12345,
      "name": "La Voûte de Pierre",
      "short_name": "VS"
    },
    {
      "id": 12347,
      "name": "L'Aurore",
      "short_name": "Aurore"
    }
  ]
}
``` 
 
**Données par joueur et par donjon :** `data.json`
- Nom du donjon
- Niveau Mythique+ maximum atteint (saison courante)
- Niveau Mythique+ maximum atteint (semaine courante)

```json
{
  "last_updated": "2025-05-27T14:30:00Z",
  "characters": [
    {
      "name": "Pseudonyme",
      "mythic_plus_score": 2847,
      "dungeons": [
        {
          "dungeon_id": 12345,
          "season_best": 15,
          "weekly_best": 12
        },
        {
          "dungeon_id": 12346,
          "season_best": 14,
          "weekly_best": 14
        }
      ]
    }
  ]
}
```

### Scope
- Saison courante uniquement (pas d'historique)
- Données publiques uniquement
- Pas d'authentification requise
- Interface simple sans fioritures

## Architecture technique

### Stockage des données
- **Fichiers JSON séparés :**
    - Configuration des personnages à suivre
    - Données de suivi mises à jour automatiquement
- Pas de base de données

### Mise à jour des données
- Script automatisé (cron) exécuté toutes les heures
- Récupération via l'API Blizzard Entertainment
- Gestion automatique du reset hebdomadaire

### Interface utilisateur
- Page web unique avec tableau simple
- **Structure :**
    - Lignes : personnages
    - Colonnes : donjons + cote
- Distinction entre niveaux saison/semaine
- Aucune interactivité (consultation uniquement)
- Pas de tri, filtre ou pagination nécessaire

## Configuration
- Liste des personnages définie manuellement dans un fichier JSON
- Configuration statique (modifications rares)
- Format : nom, serveur, région, classe par personnage

## Objectif
Comparaison simple et rapide des progressions Mythique+ entre amis, sans complexité technique inutile.
