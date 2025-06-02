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
- `seasonId` : ID de la saison courante (ex: `14` pour "The War Within - saison 2")

**Paramètres de requête :**
- `namespace=profile-eu`
- `locale=fr_FR`

**Headers :**
- `Authorization: Bearer {TOKEN}`

**Structure de réponse :**
```json
{
  "_links": {...},
  "season": {
    "id": 14,
    "key": {...}
  },
  "mythic_rating": {
    "rating": 639.4719,
    "color": {
      "r": 255,
      "g": 255,
      "b": 255,
      "a": 0
    }
  },
  "best_runs": [
    {
      "completed_timestamp": 1743858239000,
      "duration": 1560751,
      "keystone_level": 2,
      "dungeon": {
        "key": {...},
        "name": "Hydromellerie de Brassecendre",
        "id": 506
      },
      "is_completed_within_time": true,
      "mythic_rating": {
        "color": {...},
        "rating": 162.94032
      },
      "map_rating": {
        "color": {...},
        "rating": 162.94032
      },
      "members": [...]
    }
  ],
  "character": {
    "key": {...},
    "name": "Mekaree",
    "id": 115107902,
    "realm": {...}
  }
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
```[qcm.md](../../__projectStarter/qcm.md)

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
"mythic_rating": {
  "rating": 639.4719  // ← Score M+ total du personnage
}
```

**Pour les niveaux par donjon :**
```json
"best_runs": [
  {
    "dungeon": {
      "id": 506,
      "name": "Hydromellerie de Brassecendre"
    },
    "keystone_level": 2,  // ← Niveau de clé à récupérer
    "mythic_rating": {
      "rating": 162.94032  // ← Score M+ pour ce donjon
    }
  }
]
```

**Points importants :**
- `mythic_rating.rating` au niveau racine = score M+ total du personnage
- `best_runs[].keystone_level` = niveau de clé le plus haut complété pour ce donjon
- `best_runs[].mythic_rating.rating` = score M+ spécifique à ce donjon

### Gestion des données manquantes
- **Personnage sans runs** : L'API retourne une erreur 404
- **Donjon non fait** : Le donjon n'apparaît pas dans `best_runs`
- **Current_period vide** : Parfois `best_runs` peut être absent dans `current_period`


### 6. Roster d'une guilde
Récupère la liste des membres d'une guilde.

```http
GET /data/wow/guild/{realmSlug}/{guildNameSlug}/roster
```

**Paramètres :**
- `realmSlug` : Nom du serveur en minuscules avec tirets (ex: `varimathras`)
- `guildNameSlug` : Nom de la guilde en minuscules avec tirets (ex: `renouveau`)

**Paramètres de requête :**
- `namespace=profile-eu`
- `locale=fr_FR`

**Headers :**
- `Authorization: Bearer {TOKEN}`

**Structure de réponse :**
```json
{
  "_links": {
    "self": {
      "href": "https://eu.api.blizzard.com/data/wow/guild/varimathras/renouveau/roster?namespace=profile-eu"
    }
  },
  "guild": {
    "key": {...},
    "name": "Renouveau",
    "id": 36821412,
    "realm": {
      "key": {...},
      "name": "Varimathras",
      "id": 645,
      "slug": "varimathras"
    },
    "faction": {
      "type": "HORDE",
      "name": "Horde"
    }
  },
  "members": [
    {
      "character": {
        "key": {...},
        "name": "Danark",
        "id": 81827414,
        "realm": {
          "key": {...},
          "id": 647,
          "slug": "les-sentinelles"
        },
        "level": 80,
        "playable_class": {
          "key": {...},
          "id": 5
        },
        "playable_race": {
          "key": {...},
          "id": 10
        },
        "faction": {
          "type": "HORDE"
        }
      },
      "rank": 3
    }
  ]
}
```

**Extraction des données utiles :**
- `guild.name` : Nom de la guilde
- `guild.realm.name` : Serveur de la guilde
- `guild.faction.type` : Faction (HORDE/ALLIANCE)
- `members[].character.name` : Nom du personnage
- `members[].character.realm.slug` : Serveur du personnage (slug)
- `members[].character.level` : Niveau du personnage
- `members[].character.playable_class.id` : ID de la classe (à mapper)
- `members[].rank` : Rang dans la guilde

**Mapping des IDs de classe vers noms français :**
- `1` : Guerrier
- `2` : Paladin
- `3` : Chasseur
- `4` : Voleur
- `5` : Prêtre
- `6` : Chevalier de la mort
- `7` : Chaman
- `8` : Mage
- `9` : Démoniste
- `10` : Moine
- `11` : Druide
- `12` : Chasseur de démons
- `13` : Évocateur

## Notes importantes
- Les noms de personnages et serveurs doivent être en minuscules dans les URLs
- Les personnages d'une guilde peuvent être sur différents serveurs connectés
- Utiliser `character.realm.slug` pour le serveur du personnage (pas le serveur de la guilde)
