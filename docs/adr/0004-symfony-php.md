# Symfony / PHP 8.4, interface Twig + htmx, enquête en tâche de fond

Le développeur (seul sur le projet) maîtrise Symfony et PHP ; la difficulté du projet est dans le domaine (enquête, traduction précise en chaîne d'effets), pas dans la technique, et apprendre un nouveau langage en même temps qu'un domaine nouveau augmente le risque de code peu maîtrisé. On retient donc Symfony (PHP 8.4, `strict_types`, PHPStan niveau max, PHPUnit), Postgres via Doctrine, une interface rendue côté serveur (Twig + htmx), et l'enquête exécutée par un worker Symfony Messenger qui publie sa progression via Mercure (SSE).

## Considered Options

- TypeScript / Next.js : un seul langage front et back, mais inconnu du développeur.
- Kotlin / Spring Boot : typage fort, mais inconnu du développeur.

## Consequences

- Architecture hexagonale : le cœur (fiche son, catalogue, traduction, génération du script) est du PHP pur sans Doctrine ni HTTP, testé unitairement.
- Une seule enquête à la fois par morceau ; une demande concurrente suit l'enquête en cours.
- Développement en local via Docker Compose (PHP, Postgres, Mercure, worker), puis déploiement sur le VPS du développeur une fois l'app fonctionnelle.
