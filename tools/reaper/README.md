# Script REAPER de relevé

Outil de développement : `rumblecast_releve.lua` mesure, dans REAPER, les paramètres d'un plugin et écrit son **relevé** dans `catalog/releves/`. Aucun plugin n'entre au catalogue sans relevé (ADR 0002). Format : `catalog/releves/README.md`.

## Lancer le relevé

Prérequis : REAPER 6.37 ou plus récent (`TrackFX_GetParamIdent`), le plugin installé et détecté par REAPER.

1. Créer un projet vide, ajouter une piste, charger le plugin à relever. Le laisser **sur ses réglages par défaut** : le relevé note la valeur initiale de chaque paramètre.
2. Mettre la piste en automation **Trim/Read** (le script refuse de tourner en Touch, Write ou Latch, qui écriraient des enveloppes).
3. Sélectionner la piste.
4. `Actions → Show action list → New action… → Load ReaScript…`, choisir `tools/reaper/rumblecast_releve.lua` **dans le dépôt** (ne pas le copier ailleurs : le script écrit le relevé relativement à son propre emplacement, dans `../../catalog/releves/`), puis `Run`.
5. Si la piste porte plusieurs plugins, le script demande lequel relever (1 = le premier).

Le script règle chaque paramètre sur chaque position, lit la valeur affichée, puis restaure toutes les valeurs initiales, y compris en cas d'erreur. L'ensemble forme un seul point d'annulation.

Relever le même plugin en VST3 **et** en VST2 s'il existe dans les deux formats : les noms et parfois les paramètres diffèrent, et chaque format donne un fichier distinct.

## Committer le relevé

Le fichier écrit s'appelle d'après le nom du plugin dans REAPER, par exemple `catalog/releves/vst3-blue-cat-s-free-amp-blue-cat-audio.json`. Le committer tel quel, sans le retoucher à la main ; pour le mettre à jour (nouvelle version du plugin), relancer le script et committer la différence.

## Structure

- `rumblecast_releve.lua` : point d'entrée REAPER, uniquement les appels à l'API REAPER.
- `lib/releve.lua` : logique pure (positions relevées, restauration, JSON), sans REAPER.
- `tests/releve_test.lua` : tests de la logique pure avec un faux plugin.

## Tests

Avec n'importe quel interpréteur Lua 5.4 (celui de REAPER), depuis la racine du dépôt :

```
lua tools/reaper/tests/releve_test.lua
```

Le script sort avec le code 1 si un test échoue.
