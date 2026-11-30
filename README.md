Symfony Demo with Queryable Encryption on PostgreSQL
====================================================

This branch is an adaptation of [symfony/demo](https://github.com/symfony/demo)
for the [SymfonyCon Warsaw 2026](https://live.symfony.com/2026-warsaw-con/) talk
[Protect Your Data with Queryable Encryption](https://jerome.tamarelle.net/slides/2026-11-27-SymfonyCon-Warsaw-Queryable-Encryption-with-Doctrine.pdf).

It applies Queryable Encryption to the user email field. The email column is
encrypted by Symfony KeyManagement, with HashiCorp Vault as the KMS, and a
blind index keeps equality lookups working. The full name is encrypted too,
and the email is used as the login identifier.

Demos and slides
----------------

- PostgreSQL demo, this branch:
  <https://github.com/GromNaN/symfony-demo/tree/symfonycon-2026-encryption-postgres>
- MongoDB demo:
  <https://github.com/GromNaN/symfony-demo/tree/symfonycon-2026-encryption-mongodb>
- Slides:
  <https://jerome.tamarelle.net/slides/2026-11-27-SymfonyCon-Warsaw-Queryable-Encryption-with-Doctrine.pdf>

Requirements
------------

  * PHP 8.4.0 or higher;
  * PDO PostgreSQL extension (`ext-pdo_pgsql`) enabled;
  * Docker, to run PostgreSQL 17 and HashiCorp Vault;
  * and the [usual Symfony application requirements](https://symfony.com/doc/current/setup.html#technical-requirements).

Setup
-----

```bash
git clone --branch symfonycon-2026-encryption-postgres https://github.com/GromNaN/symfony-demo.git
cd symfony-demo
composer install
docker compose up -d postgres vault vault-init
php bin/console doctrine:database:create --if-not-exists
php bin/console doctrine:schema:update --force
php bin/console dbal:run-sql "CREATE INDEX IF NOT EXISTS post_title_indexes_gin ON symfony_demo_post USING GIN (title_indexes)"
php bin/console doctrine:fixtures:load --no-interaction
```

The GIN index is required by the substring search on the encrypted post
titles. The schema command creates the `title_indexes` column but not the GIN
operator class.

Vault runs in development mode at `http://127.0.0.1:8200` with the root token
`root`. Export these variables when you use the Vault CLI:

```bash
export VAULT_ADDR=http://127.0.0.1:8200
export VAULT_TOKEN=root
```

The Vault development server stores everything in memory. Restarting it
invalidates the data keys and `APP_INDEX_KEY`, so reset the database and
regenerate the keys after a restart.

Run the application with the Symfony CLI:

```bash
symfony serve
```

Or use the built-in PHP web server:

```bash
php -S 127.0.0.1:8000 -t public/
```

Demo accounts
-------------

The final state logs in with the email and the password `kitten`:

- `jane_admin@symfony.com` (`ROLE_ADMIN`)
- `john_user@symfony.com` (`ROLE_USER`)

The first commits of the demo log in with the username, `jane_admin` and
`john_user`.

Tests
-----

The functional tests need PostgreSQL and Vault, so start them with the compose
file before running the suite:

```bash
./bin/phpunit
```
