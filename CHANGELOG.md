# Changelog

**FR** Toutes les évolutions notables du paquet sont listées ici. Le format suit [Keep a Changelog](https://keepachangelog.com/fr/1.1.0/) et le projet respecte le [versionnage sémantique](https://semver.org/lang/fr/).

**EN** All important changes of the package are listed here. The format follows [Keep a Changelog](https://keepachangelog.com/en/1.1.0/) and the project uses [semantic versioning](https://semver.org/).

## [Unreleased]

### Added

- **FR** `Lifecycle::forget()` (et `forget()` sur le trait `HasLifecycle`) applique tout de suite la fin de la politique, anonymisation ou suppression, quand une personne demande l'effacement de ses données. Renvoie `false` sur une ligne déjà anonymisée.
  **EN** `Lifecycle::forget()` (and `forget()` on the `HasLifecycle` trait) applies the ending of the policy right away, anonymise or delete, when a person asks for their data to be erased. Returns `false` on a row that is already anonymised.

### Changed

- **FR** Chaque lot d'une étape est écrit dans une seule transaction, et les événements partent après le commit : 5 000 lignes passent de 145 s à 0,2 s avec Doctrine, et de 34 s à 0,5 s avec Eloquent (SQLite sur disque). Un pilote maison peut faire de même en implémentant `Transactional`.
  **EN** Each batch of a step is written in one transaction, and the events go out after the commit: 5,000 rows go from 145 s to 0.2 s with Doctrine, and from 34 s to 0.5 s with Eloquent (SQLite on disk). A custom driver can do the same by implementing `Transactional`.

## [1.0.4] - 2026-10-08

### Documentation

- **FR** L'URL de la bannière du README pointe sur un commit précis, plus sur la branche `main`, pour que les sites qui affichent le README montrent toujours la bannière en cours. Le guide de contribution explique la marche à suivre quand la bannière change.
  **EN** The README banner URL now points to a fixed commit instead of the `main` branch, so sites that show the README always display the current banner. The contributing guide explains what to do when the banner changes.

### Maintenance

- **FR** PHPUnit 13 accepté en développement. Aucun changement dans le code.
  **EN** PHPUnit 13 allowed for development. No code change.
- **FR** Les commentaires du code sont réécrits en anglais simple. Aucun changement dans le code.
  **EN** Code comments are rewritten in simple English. No code change.

## [1.0.3] - 2026-09-29

### Maintenance

- **FR** Configuration Dependabot ajoutée et actions de la CI mises à jour (`actions/checkout` v7, `ramsey/composer-install` v4). Aucun changement dans le code.
  **EN** Dependabot configuration added and CI actions updated (`actions/checkout` v7, `ramsey/composer-install` v4). No code change.

## [1.0.2] - 2026-09-29

### Documentation

- **FR** La description du paquet dans `composer.json` est maintenant en anglais.
  **EN** The package description in `composer.json` is now in English.

## [1.0.1] - 2026-09-29

### Documentation

- **FR** Le README affiché par défaut est maintenant en anglais (`README.md`), le français est dans `README.fr.md`.
  **EN** The default README is now in English (`README.md`), the French version is in `README.fr.md`.

## [1.0.0] - 2026-09-28

### Ajouté / Added

- **FR** Règles de conservation par entité, en attributs (`#[KeepFor]`, `#[WarnBefore]`, `#[DisableFirst]`, `#[ThenAnonymise]`, `#[ThenDelete]`) ou en configuration.
  **EN** Retention policies per entity, as attributes (`#[KeepFor]`, `#[WarnBefore]`, `#[DisableFirst]`, `#[ThenAnonymise]`, `#[ThenDelete]`) or as configuration.
- **FR** Le parcours complet : rappels avant échéance, désactivation, période de grâce avec retour possible, puis anonymisation champ par champ ou suppression.
  **EN** The whole journey: reminders before the deadline, disabling, grace period with a way back, then field by field anonymisation or deletion.
- **FR** Mode observation (`lifecycle:report`, `--dry-run`, `DATA_LIFECYCLE_DRY_RUN`) : rien n'est écrit, aucun événement n'est émis, le rapport dit ce qui se passerait.
  **EN** Observe mode (`lifecycle:report`, `--dry-run`, `DATA_LIFECYCLE_DRY_RUN`): nothing is written, no event is sent, the report says what would happen.
- **FR** Intégration Laravel : fournisseur de services, commandes `lifecycle:run`, `lifecycle:report` et `lifecycle:install`, pilote Eloquent, trait `HasLifecycle`, middleware de signal d'activité.
  **EN** Laravel side: service provider, `lifecycle:run`, `lifecycle:report` and `lifecycle:install` commands, Eloquent driver, `HasLifecycle` trait, activity signal middleware.
- **FR** Intégration Symfony et Doctrine : bundle configurable, commandes console, pilote Doctrine ORM, abonné de signal d'activité.
  **EN** Symfony and Doctrine side: configurable bundle, console commands, Doctrine ORM driver, activity signal listener.
- **FR** Huit stratégies d'anonymisation, cinq événements (`SubjectWarned`, `SubjectDisabled`, `SubjectAnonymised`, `SubjectDeleted`, `SubjectReactivated`) et une horloge remplaçable pour les tests.
  **EN** Eight anonymisation strategies, five events (`SubjectWarned`, `SubjectDisabled`, `SubjectAnonymised`, `SubjectDeleted`, `SubjectReactivated`) and a replaceable clock for tests.

[1.0.3]: https://github.com/kaveraa/data-lifecycle/compare/v1.0.2...v1.0.3
[1.0.2]: https://github.com/kaveraa/data-lifecycle/compare/v1.0.1...v1.0.2
[1.0.1]: https://github.com/kaveraa/data-lifecycle/compare/v1.0.0...v1.0.1
[1.0.0]: https://github.com/kaveraa/data-lifecycle/releases/tag/v1.0.0
