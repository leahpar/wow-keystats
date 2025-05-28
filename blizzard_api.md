# Documentation API Blizzard - Mythique+

## Vue d'ensemble

L'API Blizzard World of Warcraft fournit plusieurs endpoints pour récupérer les données Mythique+ des personnages.
Cette documentation couvre les endpoints nécessaires pour notre application de suivi.

## Authentification

### Configuration requise
- **Client ID** et **Client Secret** depuis le portail développeur Blizzard
- **Base URL** : `https://eu.api.blizzard.com` (région EU)
- **Authentification** : OAuth 2.0 avec token d'accès
- **Namespace** : `profile-eu` pour les profils de personnages

### Obtention du token
```http
POST https://oauth.battle.net/token
Content-Type: application/x-www-form-urlencoded

grant_type=client_credentials&client_id={CLIENT_ID}&client_secret={CLIENT_SECRET}
```

## Endpoints principaux

### 1. Profil Mythique+ - Saison courante
Récupère les meilleurs runs de la saison pour un personnage.

```http
GET /profile/wow/character/{realmSlug}/{characterName}/mythic-keystone-profile/season/{seasonId}
```

**Paramètres :**
- `realmSlug` : Nom du serveur en minuscules avec tirets (ex: `hyjal`)
- `characterName` : Nom du personnage en minuscules
- `seasonId` : ID de la saison courante (ex: `13`)

**Paramètres de requête :**
- `namespace=profile-eu`
- `locale=fr_FR`

**Headers :**
- `Authorization: Bearer {TOKEN}`

**Structure de réponse :**
```json
{
  "season": {
    "id": 13,
    "key": {...}
  },
  "mythic_rating": {
    "rating": 2847,
    "color": {...}
  },
  "best_runs": [
    {
      "dungeon": {
        "name": "La Voûte de Pierre",
        "id": 12345,
        "key": {...}
      },
      "keystone_level": 15,
      "mythic_rating": {
        "rating": 142.5,
        "color": {...}
      },
      "is_completed_within_time": true,
      "duration": 1894567,
      "completed_timestamp": 1523646535000
    }
  ]
}
```

### 2. Profil Mythique+ - Semaine courante
Récupère les runs de la semaine courante.

```http
GET /profile/wow/character/{realmSlug}/{characterName}/mythic-keystone-profile
```

**Structure de réponse :**
```json
{
  "seasons": [...],
  "current_period": {
    "period": {
      "id": 641
    },
    "best_runs": [
      {
        "dungeon": {
          "name": "La Voûte de Pierre",
          "id": 12345
        },
        "keystone_level": 12,
        "mythic_rating": {...},
        "is_completed_within_time": true,
        "duration": 2104567,
        "completed_timestamp": 1523746535000
      }
    ]
  },
  "current_mythic_rating": {
    "rating": 2847,
    "color": {...}
  }
}
```

### 3. Informations sur les saisons
Récupère les métadonnées d'une saison Mythique+.

```http
GET /data/wow/mythic-keystone/season/{seasonId}
```

**Paramètres de requête :**
- `namespace=dynamic-eu`
- `locale=fr_FR`

**Headers :**
- `Authorization: Bearer {TOKEN}`

### 4. Liste des donjons
Récupère la liste de tous les donjons Mythique+ disponibles.

```http
GET /data/wow/mythic-keystone/dungeon/index
```

**Paramètres de requête :**
- `namespace=dynamic-eu`
- `locale=fr_FR`

**Headers :**
- `Authorization: Bearer {TOKEN}`

**Structure de réponse :**
```json
{
  "dungeons": [
    {
      "key": {
        "href": "https://eu.api.blizzard.com/data/wow/mythic-keystone/dungeon/12345?namespace=dynamic-eu"
      },
      "name": "La Voûte de Pierre",
      "id": 12345
    }
  ]
}
```

### 5. Informations sur un donjon spécifique
Récupère les métadonnées détaillées d'un donjon.

```http
GET /data/wow/mythic-keystone/dungeon/{dungeonId}
```

**Paramètres de requête :**
- `namespace=dynamic-eu`
- `locale=fr_FR`

**Headers :**
- `Authorization: Bearer {TOKEN}`

## Gestion des données

### Mapping des personnages
- Utilisez le `realmSlug` : convertir le nom du serveur en minuscules et remplacer les espaces/apostrophes par des tirets
- Exemple : `"Chants éternels"` → `"chants-eternels"`

### Extraction des données utiles

**Pour la cote Mythique+ :**
```json
"current_mythic_rating": {
  "rating": 2847  // ← Cote à récupérer
}
```

**Pour les niveaux par donjon :**
```json
"best_runs": [
  {
    "dungeon": {"id": 12345},
    "keystone_level": 15  // ← Niveau à récupérer
  }
]
```

### Gestion des données manquantes
- **Personnage sans runs** : L'API retourne une erreur 404
- **Donjon non fait** : Le donjon n'apparaît pas dans `best_runs`
- **Current_period vide** : Parfois `best_runs` peut être absent dans `current_period`


## Notes importantes
- Les noms de personnages et serveurs doivent être en minuscules dans les URLs
