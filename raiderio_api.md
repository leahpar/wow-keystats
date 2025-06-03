# Documentation API Raider.IO

## Vue d'ensemble

L'API Raider.IO fournit un accès aux données de progression Mythique+ et Raid pour World of Warcraft. 
L'API retourne des données JSON et ne nécessite pas d'authentification pour les endpoints publics.

**URL de base :** `https://raider.io/api/v1`

## Endpoints principaux

### 1. Profil de personnage

```http
GET /characters/profile
```

**Paramètres :**
- `region` (string) : Région du personnage (us, eu, kr, tw)
- `realm` (string) : Nom du royaume
- `name` (string) : Nom du personnage
- `fields` (string, optionnel) : Champs additionnels à inclure

**Exemple :**
```javascript
fetch('https://raider.io/api/v1/characters/profile?region=eu&realm=stormscale&name=exemple')
  .then(response => response.json())
  .then(data => console.log(data));
```

### 2. Runs Mythique+ d'un personnage

```http
GET /characters/{region}/{realm}/{characterName}
```

**Exemple :**
```javascript
fetch('https://raider.io/api/v1/characters/eu/stormscale/exemple')
  .then(response => response.json())
  .then(data => console.log(data));
```

### 3. Runs Mythique+ spécifiques

```http
GET /mythic-plus/runs/{region}/{realm}/{characterName}
```

**Exemple :**
```javascript
fetch('https://raider.io/api/v1/mythic-plus/runs/eu/stormscale/exemple')
  .then(response => response.json())
  .then(data => console.log(data));
```

## Champs disponibles (fields)

Vous pouvez enrichir les réponses en ajoutant des champs spécifiques :

- `mythic_plus_scores_by_season` : Scores MM+ par saison
- `mythic_plus_recent_runs` : 10 runs récents
- `mythic_plus_best_runs` : 10 meilleurs runs
- `mythic_plus_alternate_runs` : Runs alternatifs
- `mythic_plus_highest_level_runs` : Runs du plus haut niveau
- `raid_progression` : Progression en raid
- `gear` : Équipement du personnage

**Exemple avec champs :**
```javascript
const fields = 'mythic_plus_scores_by_season:current,mythic_plus_recent_runs,gear';
fetch(`https://raider.io/api/v1/characters/profile?region=eu&realm=stormscale&name=exemple&fields=${fields}`)
```

## Structure de réponse type

```json
{
  "name": "ExemplePersonnage",
  "race": "Human",
  "class": "Warrior",
  "active_spec_name": "Protection",
  "active_spec_role": "TANK",
  "guild": {
    "name": "ExempleGuilde",
    "realm": "Stormscale"
  },
  "region": "eu",
  "realm": "Stormscale",
  "last_crawled_at": "2025-06-02T10:30:00.000Z",
  "profile_url": "https://raider.io/characters/eu/stormscale/ExemplePersonnage",
  "mythic_plus_scores_by_season": [
    {
      "season": "season-df-4",
      "scores": {
        "all": 2145,
        "dps": 2089,
        "healer": 0,
        "tank": 2145,
        "spec_0": 2145,
        "spec_1": 0,
        "spec_2": 0,
        "spec_3": 0
      }
    }
  ],
  "mythic_plus_recent_runs": [
    {
      "dungeon": "The Stonevault",
      "short_name": "SV",
      "mythic_level": 15,
      "completed_at": "2025-06-02T09:15:23.000Z",
      "clear_time_ms": 1834567,
      "par_time_ms": 1800000,
      "num_keystone_upgrades": 1,
      "map_challenge_mode_id": 501,
      "zone_id": 2652,
      "score": 158.7,
      "affixes": [
        {
          "id": 10,
          "name": "Fortified"
        }
      ],
      "roster": [
        {
          "character": {
            "name": "ExemplePersonnage",
            "class": "Warrior",
            "spec": "Protection"
          }
        }
      ]
    }
  ]
}
```

## Limites et considérations

### Limites de taux
- Aucune limite stricte documentée, mais utilisez un throttling raisonnable
- Recommandé : max 100 requêtes/minute


## Gestion d'erreurs

```javascript
async function fetchCharacterData(region, realm, name) {
  try {
    const response = await fetch(`https://raider.io/api/v1/characters/profile?region=${region}&realm=${realm}&name=${name}`);
    
    if (!response.ok) {
      if (response.status === 404) {
        throw new Error('Personnage non trouvé');
      }
      throw new Error(`Erreur API: ${response.status}`);
    }
    
    return await response.json();
  } catch (error) {
    console.error('Erreur lors de la récupération des données:', error);
    throw error;
  }
}
```

## Ressources

- [Site officiel Raider.IO](https://raider.io)
- [Support Raider.IO](https://support.raider.io)
- [Discord Raider.IO](https://discord.gg/raider)
- 
