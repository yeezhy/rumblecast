# Relevés de plugins

Un **relevé** est la mesure, faite dans REAPER, des paramètres d'un plugin : identifiants stables, noms et valeurs affichées pour une série de positions normalisées. Aucun plugin n'entre au catalogue sans relevé (ADR 0002). Les relevés sont produits par `tools/reaper/rumblecast_releve.lua` (voir `tools/reaper/README.md`) et servent de base au catalogue et à ses tests.

## Emplacement

Un fichier JSON par plugin **et par format** (VST3, VST2…) dans ce dossier, nommé d'après le nom du plugin dans REAPER réduit en minuscules, chaque suite de caractères non alphanumériques remplacée par `-` : `VST3: Blue Cat's Free Amp (Blue Cat Audio)` → `vst3-blue-cat-s-free-amp-blue-cat-audio.json`. Seuls les fichiers `*.json` de ce dossier sont des relevés.

## Format (version 1)

JSON encodé en UTF-8, indenté de deux espaces, clés dans un ordre stable (les différences restent lisibles dans git).

| Clé | Type | Contenu |
|---|---|---|
| `format` | chaîne | Toujours `"rumblecast-releve"`. |
| `version` | entier | Version du format : `1`. |
| `plugin.name` | chaîne | Nom du plugin tel que REAPER le connaît, préfixe de format compris (`"VST3: …"`, `"VST: …"`). Nom d'origine, même si le plugin a été renommé sur la piste. |
| `plugin.type` | chaîne | Format selon REAPER (`fx_type`) : `"VST3"`, `"VST"`, `"JS"`… |
| `reaper_version` | chaîne | `GetAppVersion()` au moment du relevé. |
| `surveyed_at` | chaîne | Date du relevé, ISO 8601 en UTC. |
| `grid_step` | nombre | Pas de la grille de positions relevées (`0.05`). |
| `parameters` | liste | Un objet par paramètre, dans l'ordre de leurs indices. |

Clés facultatives (jamais écrites par le script de relevé) :

| Clé | Type | Contenu |
|---|---|---|
| `provisional` | booléen | `true` si le relevé est **provisoire** : simulé ou supposé, pas mesuré dans REAPER. Absente = relevé réel. |
| `provisional_note` | chaîne | Ce qui est documenté et ce qui est supposé dans un relevé provisoire. |

Un relevé provisoire permet d'avancer en attendant la mesure réelle ; il doit être remplacé par un vrai relevé avant toute mise en production. Le code qui lit les relevés (catalogue, tests) doit les signaler (avertissement, marque dans le catalogue) et ne jamais les traiter comme des mesures.

Chaque paramètre :

| Clé | Type | Contenu |
|---|---|---|
| `index` | entier | Indice du paramètre (à partir de 0). **Instable** d'une version du plugin à l'autre : ne pas s'en servir pour régler le paramètre. |
| `ident` | chaîne | Identifiant stable (`TrackFX_GetParamIdent`), à passer à `TrackFX_GetParamFromIdent`. C'est la clé à utiliser dans le catalogue. |
| `name` | chaîne | Nom du paramètre (`TrackFX_GetParamName`). |
| `initial` | nombre | Valeur normalisée (0 à 1) au moment du relevé, normalement la valeur par défaut. |
| `step` | nombre ou `null` | Pas normalisé entre deux crans pour un paramètre à crans (`TrackFX_GetParameterStepSizes`) ; `null` pour un paramètre continu ; `1` pour un interrupteur. |
| `toggle` | booléen | `true` si le paramètre est un interrupteur. |
| `values` | liste | Les positions relevées, triées par `normalized` croissant. |

Chaque position : `normalized` (nombre de 0 à 1, au plus 6 décimales) et `display` (chaîne, valeur affichée par le plugin à cette position, `TrackFX_GetFormattedParamValue`). Les positions sont celles de la grille 0 à 1 par pas de `grid_step`, plus chaque cran d'un paramètre à crans (jusqu'à 128 crans).

Les octets qui ne forment pas de l'UTF-8 valide dans les textes du plugin sont remplacés par U+FFFD.

## Exemple

Relevé abrégé (deux paramètres, positions tronquées ; un vrai relevé liste toutes les positions de la grille) :

```json
{
  "format": "rumblecast-releve",
  "version": 1,
  "plugin": {"name": "VST3: Fake Amp (Rumblecast)", "type": "VST3"},
  "reaper_version": "7.28/win64",
  "surveyed_at": "2026-12-16T10:00:00Z",
  "grid_step": 0.05,
  "parameters": [
    {
      "index": 0,
      "ident": "0:0",
      "name": "Gain",
      "initial": 0.5,
      "step": null,
      "toggle": false,
      "values": [
        {"normalized": 0, "display": "-24.0 dB"},
        {"normalized": 0.05, "display": "-21.6 dB"},
        {"normalized": 1, "display": "24.0 dB"}
      ]
    },
    {
      "index": 1,
      "ident": "1:1",
      "name": "Voicing",
      "initial": 0,
      "step": 0.333333,
      "toggle": false,
      "values": [
        {"normalized": 0, "display": "Vintage"},
        {"normalized": 0.333333, "display": "Modern"},
        {"normalized": 0.666667, "display": "Scooped"},
        {"normalized": 1, "display": "Fat"}
      ]
    }
  ]
}
```

## Plugins relevés

| Plugin | Nom dans REAPER | Téléchargement | Relevé |
|---|---|---|---|
| ReaEQ (natif REAPER) | `VST: ReaEQ (Cockos)` *(provisoire, à confirmer)* | Fourni avec REAPER | `vst-reaeq-cockos.json` **provisoire** |
| Blue Cat's Free Amp v2 | `VST3: Blue Cat's Free Amp (Blue Cat Audio)` *(provisoire, à confirmer ; VST2 : `VST: Blue Cat's Free Amp (Blue Cat Audio)` supposé)* | <https://www.bluecataudio.com/Products/Product_FreeAmp/> (Windows 64 bits VST3 : `https://www.bluecataudio.com/Vault/Products/Product_FreeAmp/BlueCatFreeAmpVST3-x64Setup.exe`) | `vst3-blue-cat-s-free-amp-blue-cat-audio.json` **provisoire** |

Blue Cat's Free Amp v2 : le paramètre **`Model`** sélectionne le modèle d'ampli (« classic clean », « classic drive », « modern drive », « classic bass » d'après le [manuel](https://www.bluecataudio.com/Doc/Product_FreeAmp/)) ; l'ordre des crans et l'identifiant VST3 sont supposés tant que le relevé réel (ticket #5) n'est pas fait.

## Limites connues

- La valeur affichée d'un paramètre peut dépendre d'autres paramètres (mode, plage) : le relevé la mesure avec tous les autres paramètres à leur valeur initiale.
- Les plugins qui ne déclarent pas leurs crans à REAPER apparaissent comme continus (`step: null`) ; leurs crans se lisent alors dans les changements de `display` sur la grille.
