# fabienclement.dev

Ce dépôt est le thème de blocs `fabienclement-dev`, écrit de zéro pour le site fabienclement.dev. Local, l'application qui fait tourner les sites WordPress de Fabien, fait tourner ce site sous `~/Sites/fabienclement-dev`. Le fichier `.claude/vault` nomme le dossier du projet dans le vault.

## Ce que le code du thème respecte

Les ADR et `decisions-mineures.md`, dans le dossier du vault, portent les décisions du thème. Les décisions suivantes règlent l'écriture du code :

-   Le thème emploie les seuls blocs du cœur de WordPress. La page d'accueil doit rester sous 200 Ko compressés.
-   Le thème se livre tel qu'il est écrit, sans étape de build. Fabien envoie le thème par FTP, fichier par fichier.
-   Un gabarit se modifie dans `templates/` ou `parts/`, puis entre dans git.

## Composer sert au seul développement

WordPress charge le PHP du thème sans passer par Composer. Les dossiers `vendor/`, `bin/` et `tests/` portent les outils de développement. Le serveur ne reçoit pas ces dossiers.

> POURQUOI : le 15/10/2026, une recherche de Claude a trouvé trois pannes d'un `vendor/` chargé à l'exécution. Chacune de ces pannes bloque tout le site. Le `CLAUDE.md` du starter de thème enfant d'Astra, `astra-child-starter-theme`, détaille ces pannes.

## Ce qui fait vert

`composer lint` lance PHPCS, qui contrôle les standards de WordPress sur la configuration de `phpcs.xml.dist`. Composer lance ensuite PHPStan, qui contrôle les types. `composer format` corrige ce qui se corrige seul. `composer test` lance PHPUnit sur `tests/`. Le sous-agent `verify-theme` lance ces contrôles avant un commit.

Une valeur du design, dans `theme.json` ou dans un gabarit, se change sans test. Les tests couvrent le PHP du thème et les scripts de `bin/`.

> POURQUOI : le 05/12/2026, Fabien a jugé qu'un test de couleur ou de taille recopie la valeur qu'il contrôle. Fabien relit lui-même le design du site. Ce choix déroge à la règle globale « tout changement de comportement s'accompagne d'un test ».

`tests/controle-surcharges.test.sh` éprouve le script `bin/controle-surcharges` sur le site Local, qui doit tourner. Ce test exporte la base dans `app/sql/`. Ce test crée ensuite une copie du gabarit `index`, puis supprime cette copie. Lance ce test avant de merger une pull request qui touche `bin/`.

`functions.php` retire du HTML des pages et des en-têtes HTTP ce que WordPress y écrit sans utilité pour le site. `functions.php` ferme aussi les commentaires et les rétroliens. `functions.php` écrit enfin dans l'en-tête HTML la balise qui précharge la police romaine du thème. `tests/en-tete-html.test.sh` éprouve ce retrait et ce préchargement. `tests/commentaires.test.sh` éprouve cette fermeture. Ces tests interrogent le site Local, qui doit tourner. Lance ces tests avant de merger une pull request qui touche `functions.php` ou `bin/`.

Attends trois secondes entre une écriture de `functions.php` et ces tests. PHP garde ce fichier en cache pendant deux secondes.

> POURQUOI : le 22/11/2026, Claude a retiré une à une les lignes de `functions.php`, sans attendre. Le test a jugé le fichier d'avant l'écriture. Le réglage `opcache.revalidate_freq` de PHP vaut 2 sur le site Local.

Aucun test ne couvre `bin/controle-accessibilite` et `bin/controle-vitesse`, les scripts qui lancent axe et Lighthouse. Lance `bin/avant-mise-en-ligne` sur le site Local avant de merger une pull request qui touche l'un de ces deux scripts.

`tests/stubs/wp-cli.php` déclare à PHPStan les méthodes de `WP_CLI` que le thème appelle. Une méthode de `WP_CLI` que le thème appelle pour la première fois s'ajoute à ce fichier.

> POURQUOI : le 10/11/2026, Composer a refusé le paquet `php-stubs/wp-cli-stubs`. Toutes ses versions exigent les stubs de WordPress 6 au plus. Le thème déclare ceux de WordPress 7.

## Git

-   Conventional Commits, sujet en anglais, à l'impératif, 72 caractères au plus.
-   Le travail part de `main` sur une branche `feature/<nom-court>`. Le travail revient sur `main` par une pull request.
-   **Une pull request se merge avec ses commits**, jamais en squash : l'historique est fait de commits de merge.
