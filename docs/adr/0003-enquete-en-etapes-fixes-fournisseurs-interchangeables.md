# Enquête en étapes fixes, fournisseurs interchangeables

Le projet n'a aucun budget : la v1 tourne sur des offres gratuites (Tavily pour la recherche, Jina Reader pour la lecture de pages, Gemini Flash gratuit pour la synthèse, OpenRouter/Groq en repli), dont les quotas sont serrés et qui changent souvent. L'enquête est donc pilotée par notre code en étapes fixes (requêtes types, lecture des meilleures pages, un seul appel LLM de synthèse) plutôt que par un agent LLM autonome, et chaque fournisseur (recherche, lecture, LLM) est derrière une interface avec un adaptateur, pour passer à l'API Claude plus tard sans toucher au cœur.

## Consequences

- Le niveau gratuit de Gemini ne peut pas servir une app publique dans l'UE/UK/Suisse et utilise les requêtes pour l'entraînement : il sert au développement uniquement, le lancement public exige un fournisseur payant.
- Les résultats de recherche et les pages lues sont mis en cache pour ménager les quotas.
- L'enquête par agent autonome (le LLM choisit quoi chercher et lire) est repoussée au passage à un fournisseur payant.
