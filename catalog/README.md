# Catalogue

Le **catalogue** (`catalogue.json`) liste les plugins que Rumblecast sait régler et le matériel qu'ils émulent. Il s'appuie sur les **relevés** de `releves/` (voir `releves/README.md`) : chaque valeur est convertie en valeur normalisée à partir des valeurs affichées mesurées, jamais par une formule supposée. Le chargement (`App\Core\Catalogue\CatalogueLoader`) vérifie chaque identifiant et chaque valeur contre les relevés et refuse un catalogue incohérent.

## Format (version 1)

```json
{
  "format": "rumblecast-catalogue",
  "version": 1,
  "plugins": { "<id du plugin>": { … } },
  "gear": { "<id du matériel>": { … } }
}
```

### Plugin

| Clé | Contenu |
|---|---|
| `name` | Nom affiché dans la recette. |
| `survey` | Fichier du relevé dans `releves/`. Un relevé marqué `provisional` fait afficher un avertissement sur la recette. |
| `reaper_names` | Noms essayés dans l'ordre par le script (`TrackFX_AddByName`) ; doit contenir le nom du relevé. |
| `download_url` | Lien de téléchargement. |
| `parameters` | `{"<id du paramètre>": {"ident": "<identifiant stable du relevé>", "label": "<libellé dans la recette>"}}`. L'ordre des paramètres est celui de la recette et du script. |

### Matériel couvert

| Clé | Contenu |
|---|---|
| `name` | Nom du matériel réel. |
| `category` | `pedal`, `amp`, `cabinet` ou `studio` : la place dans la chaîne d'effets (pédales, ampli, baffle, traitement studio). |
| `plugin` | Id du plugin qui l'émule. |
| `fixed` | Paramètres réglés quel que soit le morceau : `{"<id du paramètre>": <valeur sur l'échelle du plugin>}`, nombre (`4000` pour 4000 Hz) ou texte affiché (`"Classic Bass"`). |
| `settings` | Réglages du matériel réel lus dans la fiche son : `{"<nom>": {"range": [min, max], "default": …, "parameter": "<id du paramètre>", "scale": [a, b]}}`. La valeur réelle, de `range`, est ramenée linéairement sur `scale` (échelle affichée par le plugin ; `range` si absente), puis convertie par le relevé. `default` s'applique quand la fiche son ne donne pas le réglage. |

## Conversion par le relevé

- Valeur numérique : interpolation linéaire entre les deux positions relevées qui l'encadrent, logarithmique pour les fréquences (unité `Hz`). Les positions non numériques (`-inf dB`) sont ignorées.
- Texte affiché (`"Classic Bass"`) : position dont l'affichage correspond, de préférence sur un cran du paramètre.
- Une valeur hors de l'échelle relevée est refusée.

## Tests

Le point de test principal (`tests/Core/ToneOutputTest.php`) utilise une copie figée du catalogue et de ses relevés (`tests/Fixtures/catalog/`) : modifier le catalogue réel ou remplacer un relevé provisoire ne change pas ce test. Le test web (`tests/Web/SongPageTest.php`) charge le catalogue réel.
