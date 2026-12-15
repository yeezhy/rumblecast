# Le LLM enquête, le catalogue traduit : usage du LLM minimal

La valeur de Rumblecast dépend entièrement de la fiabilité des chaînes d'effets, et chaque sortie de LLM est une source possible d'hallucination. Principe : le LLM n'est utilisé que là où rien d'autre ne peut faire le travail, c'est-à-dire extraire des informations de sources en texte libre pour produire une fiche son (matériel, réglages, sources, niveaux de confiance) dans le vocabulaire du bassiste. Tout le reste est déterministe : un code s'appuyant sur un catalogue fixe de plugins gratuits traduit la fiche son en chaîne d'effets et en script, et les contenus pédagogiques réutilisables (explications d'effets, « Essaie toi-même ») sont rédigés et relus à la main dans le catalogue. Le LLM n'écrit jamais de Lua, de valeur de paramètre de plugin, ni de texte pédagogique générique.

## Considered Options

- Laisser le LLM choisir librement n'importe quel plugin gratuit et ses réglages : plus de couverture, mais aucune garantie de précision.
- Plugins REAPER natifs uniquement : déjà testé, le son obtenu était mauvais.
- Faire générer les explications pédagogiques par le LLM : ton inégal, erreurs possibles, coût.

## Consequences

- Le seul travail du LLM est d'extraire des éléments pris dans des listes fermées (matériel connu du catalogue, descripteurs de son), chacun accompagné d'une citation exacte ; le code vérifie que chaque citation figure dans la page lue, sinon l'élément est déclassé ou rejeté.
- Les réglages estimés sont dérivés des descripteurs de son par le catalogue, jamais devinés par le LLM.
- Le LLM ne juge rien : le niveau de confiance est calculé à partir des citations vérifiées, et les désaccords entre sources sont tranchés par le rang de source (déduit du domaine de la page), selon des règles fixes du code.
- La recette ne contient aucun texte écrit par le LLM : la phrase propre au morceau est construite par modèle de phrase à partir de la fiche son.

- Le matériel absent du catalogue ne peut pas être traduit directement : il est remplacé par un équivalent, signalé dans la recette.
- La traduction et les contenus pédagogiques sont testables et relisibles indépendamment du LLM.
