# Rumblecast

Rumblecast aide un bassiste débutant à recréer dans REAPER le son de basse d'un morceau enregistré, à partir de recherches sur le matériel réellement utilisé, en lui expliquant au passage ce que fait chaque effet.

_Code_ donne le nom canonique du terme dans le code (en anglais). _Avoid_ liste les mots à ne pas employer dans la prose (en français) pour ce concept.

## Language

### Entrée

**Morceau** :
Un enregistrement studio original précis, identifié par son artiste et son titre, dont on veut recréer le son de basse.
_Code_ : `Song`
_Avoid_ : chanson, track, titre

**Signal DI** :
Le signal d'une basse branchée directement (DI), propre, sans pédale ni ampli : c'est ce que reçoit toute chaîne d'effets générée.
_Code_ : `DiSignal`
_Avoid_ : signal sec, clean

**Son de basse** :
Le son de basse tel qu'on l'entend sur l'enregistrement studio du morceau : le matériel du bassiste plus le traitement studio (égalisation, compression, mélange DI/ampli au mixage).
_Code_ : `BassTone`
_Avoid_ : tone, timbre

### Recherche

**Matériel** :
Ce que le bassiste a utilisé sur le morceau : basse, cordes, pédales, ampli, baffle, prise de son.
_Code_ : `Gear`
_Avoid_ : setup, rig

**Source** :
Un document trouvé sur internet (interview, forum, Reddit, blog, etc.) qui renseigne sur le matériel ou le son d'un morceau.
_Code_ : `Source`
_Avoid_ : référence, lien

**Rang de source** :
Le poids d'une source selon son origine : 1 le bassiste ou l'ingénieur du son lui-même, 2 la presse spécialisée, 3 les sites participatifs et blogs, 4 les forums et Reddit (et toute origine inconnue). En cas de désaccord, le rang départage.
_Code_ : `SourceRank`
_Avoid_ : priorité, crédibilité, autorité

**Fiche son** :
Le résultat de l'enquête sur un morceau : le matériel identifié, ses réglages, les sources et les niveaux de confiance, exprimés dans le vocabulaire du bassiste (pas en plugins). Une chaîne d'effets est générée à partir d'une fiche son.
_Code_ : `ToneSheet`
_Avoid_ : dossier, analyse

**Citation** :
L'extrait exact d'une source qui justifie un élément de la fiche son ; elle n'est retenue que si son texte figure réellement dans la source.
_Code_ : `Citation`
_Avoid_ : preuve, extrait, quote

**Descripteur de son** :
Un qualificatif du son pris dans une liste fermée (« sombre », « médiums agressifs », « très compressé »…), relevé dans les sources avec sa citation, qui sert à estimer les réglages quand aucune source ne les donne.
_Code_ : `ToneDescriptor`
_Avoid_ : tag, adjectif, caractéristique

**Enquête** :
La recherche de sources sur un morceau et leur synthèse en fiche son.
_Code_ : `Investigation`
_Avoid_ : recherche, analyse, scraping

**Réglage sourcé** / **Réglage estimé** :
Un réglage de matériel est *sourcé* quand une citation le donne explicitement, *estimé* quand il est déduit des descripteurs de son.
_Code_ : `Setting` (provenance `Sourced` / `Estimated`)
_Avoid_ : réglage deviné, réglage approximatif

**Niveau de confiance** :
À quel point les citations vérifiées s'accordent sur un élément de matériel ou de réglage, compte tenu de leur nombre et du rang de leurs sources (élevé, moyen, faible) ; les désaccords sont signalés, pas masqués.
_Code_ : `Confidence`
_Avoid_ : fiabilité, score

### Traduction

**Catalogue** :
La liste fixe des plugins gratuits que Rumblecast sait régler, avec pour chaque matériel couvert le plugin qui l'émule et la correspondance entre ses réglages réels et les paramètres du plugin.
_Code_ : `Catalogue`
_Avoid_ : base de plugins, mapping

**Pack de plugins** :
L'ensemble des plugins du catalogue que l'utilisateur installe une fois pour pouvoir utiliser n'importe quelle chaîne d'effets.
_Code_ : `PluginPack`
_Avoid_ : bundle, kit

**Relevé** :
La mesure, faite dans REAPER, des paramètres d'un plugin (identifiants et valeurs affichées) ; aucun plugin n'entre au catalogue sans relevé.
_Code_ : `PluginSurvey`
_Avoid_ : dump, scan

**Équivalent** :
Le plugin du catalogue utilisé à la place d'un matériel non couvert, le plus proche possible ; la recette le signale toujours.
_Code_ : `Equivalent`
_Avoid_ : substitut, remplacement

### Sortie

**Chaîne d'effets** :
La suite ordonnée de plugins réglés qui, appliquée au signal DI, recrée le son de basse du morceau. Une seule est affichée par morceau.
_Code_ : `FxChain`
_Avoid_ : preset, patch

**Recette** :
La description lisible d'une chaîne d'effets, plugin par plugin et réglage par réglage, avec l'explication de chaque étape.
_Code_ : `Recipe`
_Avoid_ : guide, tutoriel

**Conseils de jeu** :
Le matériel et la technique qu'aucun effet ne reproduit (basse, cordes, doigts/médiator/slap, position de la main), présentés dans la recette pour se rapprocher du son.
_Code_ : `PlayingTips`
_Avoid_ : astuces, tips

**Script** :
Le script Lua (ReaScript) qui, exécuté dans REAPER, construit la chaîne d'effets sur la piste sélectionnée.
_Code_ : `ReaScript`
_Avoid_ : RfxChain, preset

### Qualité

**Jeu de référence** :
Une liste de morceaux au matériel bien documenté, dont la fiche son attendue est validée à l'oreille, utilisée pour mesurer la précision de Rumblecast.
_Code_ : `ReferenceSet`
_Avoid_ : benchmark, dataset, golden set

### Communauté

**Proposition** :
Une fiche son concurrente pour un morceau, soumise par un utilisateur ou issue d'une nouvelle enquête ; elle modifie le matériel et les réglages, jamais les paramètres de plugin.
_Code_ : `Proposal`
_Avoid_ : suggestion, correction, édition

**Fiche son de référence** :
La fiche son la mieux notée d'un morceau : c'est d'elle qu'est générée la chaîne d'effets affichée.
_Code_ : `ReferenceToneSheet`
_Avoid_ : fiche officielle, version validée
