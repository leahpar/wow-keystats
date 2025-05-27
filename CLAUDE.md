# CLAUDE.md

This file provides guidance to Claude Code (claude.ai/code) when working with code in this repository.

## Context

Ce projet est une petite appli entre potes pour suivre l'avancement des donjons MM+ sur World of Warcraft.
Il y a une page listant les personnages et leurs donjons.
Aucune action n'est possible pour les utilisateurs, c'est juste une page de suivi.
Il y a un script qui récupère les données depuis l'API de Blizzard et les met à jour dans la base de données.

## KISS

- This repository is a small personnal Symfony for a side project.
- Don't bother with complexity, it's a simple project.
- KISS is the key.
- Don't hesitate to ask for more details if needed.

## Language, Framework & tools

- **PHP**: 8.2+
- **Symfony**: 7.2+
- **Tailwind CSS**

## Ressources utiles

- [Cahier des charges](specifications.md)
- [Documentation de l'API Blizzard](blizzard_api.md)
- [Tâches de développement](TODO.md)

## Archive

Un précédent projet similaire existe dans l'archive `archive/`.
Il peut être utile pour référence ou inspiration, mais il n'est pas garanti à jour

## Comment travailler

Pour chaque tâche :
- Implémenter la fonctionnalité
- Linter le code et/ou yaml et/ou twig (voir ci-dessous)
- Écrire quelques tests unitaires (si pertinent)
- Proposer un commit avec un message clair et en français
- Attendre ma validation avant continuer

## Lint & Testing

- `php bin/console lint:twig /templates/xxx`: Lint Twig templates
- `php bin/console lint:yaml /config/xxx`: Lint YAML files
- `php vendor/bin/phpstan analyse -c phpstan.neon -l 6`: PhpStan static analysis

## Code Style Guidelines

- **Naming**: Use camelCase for methods/variables, PascalCase for classes
- **Imports**: Group Symfony components first, then other dependencies, then project classes
- **Types**: Include PHP 8 type hints for parameters and return values
- **Error handling**: Use try/catch blocks with specific exception types
- **Controllers**: Make controllers thin, move business logic to services
- **Entities**: Implement LoggableEntity interface for entities that need logging
- **Repository**: Use SearchableEntityRepositoryTrait for searchable entities
- **Templates**: Follow Twig best practices with {% block %} structure

## Code Organization (src/*)

- **Controller/**: Contains all application controllers; one controller per entity/feature
- **Entity/**: Domain models with Doctrine ORM annotations
- **Form/**: Form type definitions and extensions
- **Repository/**: Doctrine repositories with custom query methods
- **Service/**: Business logic and application services
- **Twig/**: Custom Twig extensions and components

## Git

- Les messages de commits doivent être en français.
- Les messages de commits doivent commencer par le picto 🤖 et garder un message concernant les modifications seulement.
