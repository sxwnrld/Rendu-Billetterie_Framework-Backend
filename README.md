# Billetterie d'événements

Plateforme de réservation d'événements (concerts, conférences, spectacles, ateliers…) réalisée avec Symfony 7.4.

## Membres

Projet réalisé individuellement par [sxwnrld](https://github.com/sxwnrld).

## Prérequis

- PHP 8.2 ou supérieur, avec les extensions `intl`, `fileinfo`, `pdo_mysql` et `zip`
- Composer
- MySQL 8
- Symfony CLI (facultatif)

## Installation

```bash
git clone https://github.com/sxwnrld/Rendu-Billetterie_Framework-Backend.git
cd Rendu-Billetterie_Framework-Backend
composer install
```

Dupliquer le fichier `.env` en le renommant `.env.local`, puis y renseigner l'accès à la base de données :

```dotenv
DATABASE_URL="mysql://utilisateur:motdepasse@127.0.0.1:3306/billetterie?serverVersion=8.0.32&charset=utf8mb4"
```

Créer la base de données et exécuter les migrations :

```bash
php bin/console d:d:c
php bin/console d:m:m
```

(Facultatif) Charger les données de démonstration :

```bash
php bin/console doctrine:fixtures:load
```

Comptes de démonstration (mot de passe : `Password123`) :

| Email                       | Rôle               |
|-----------------------------|--------------------|
| user@billetterie.fr         | ROLE_USER          |
| admin@billetterie.fr        | ROLE_ADMIN         |
| superadmin@billetterie.fr   | ROLE_SUPER_ADMIN   |

Lancer le serveur, avec la Symfony CLI :

```bash
symfony serve -d
```

ou avec le serveur intégré de PHP :

```bash
php -S 127.0.0.1:8000 -t public
```

Le site est alors accessible sur http://127.0.0.1:8000 (redirection automatique vers `/fr/`).

## Tests

Créer un fichier `.env.test.local` avec la même `DATABASE_URL` que `.env.local`, puis :

```bash
php bin/console d:d:c --env=test
php bin/console d:m:m --env=test -n
php bin/phpunit
```

## Langues

L'application est disponible en français (par défaut) et en anglais.
