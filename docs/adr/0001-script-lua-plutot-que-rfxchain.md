# Livrer la chaîne d'effets en script Lua (ReaScript), pas en fichier .RfxChain

Un fichier `.RfxChain` stocke l'état des plugins tiers sous forme de blob binaire (base64) propre à chaque plugin, impossible à générer de façon fiable avec des réglages précis. Un script Lua ajoute chaque plugin par son nom (`TrackFX_AddByName`) et règle ses paramètres un par un (`TrackFX_SetParam`), ce qui fonctionne pour tout plugin installé. On livre donc uniquement le script Lua (accompagné de la recette), sans `.RfxChain`.
