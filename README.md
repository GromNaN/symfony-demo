Symfony Demo with MongoDB Queryable Encryption
==============================================

This branch is an adaptation of [symfony/demo](https://github.com/symfony/demo)
for the [SymfonyCon Warsaw 2026](https://live.symfony.com/2026-warsaw-con/) talk
[Protect Your Data with Queryable Encryption](https://jerome.tamarelle.net/slides/2026-11-27-SymfonyCon-Warsaw-Queryable-Encryption-with-Doctrine.pdf).

It enables MongoDB Queryable Encryption on the user email field. The email is
encrypted at rest and stays queryable with equality, so the login form and the
user lookups still work. The full name is encrypted as well, and the email is
used as the login identifier.

Demos and slides
----------------

- MongoDB demo, this branch:
  <https://github.com/GromNaN/symfony-demo/tree/symfonycon-2026-encryption-mongodb>
- PostgreSQL demo:
  <https://github.com/GromNaN/symfony-demo/tree/symfonycon-2026-encryption-postgres>
- Slides:
  <https://jerome.tamarelle.net/slides/2026-11-27-SymfonyCon-Warsaw-Queryable-Encryption-with-Doctrine.pdf>

Requirements
------------

  * PHP 8.4.0 or higher;
  * MongoDB PHP driver extension (`ext-mongodb`) enabled;
  * MongoDB Atlas Local, MongoDB Atlas, or MongoDB Enterprise 7.0 or higher
    on a replica set or a sharded cluster;
  * the Automatic Encryption Shared Library (`mongo_crypt_v1`) installed;
  * Docker, to run MongoDB Atlas Local with the provided compose file;
  * and the [usual Symfony application requirements](https://symfony.com/doc/current/setup.html#technical-requirements).

Setup
-----

```bash
git clone --branch symfonycon-2026-encryption-mongodb https://github.com/GromNaN/symfony-demo.git
cd symfony-demo
composer install
docker compose up -d mongodb
php bin/console doctrine:mongodb:schema:create
php bin/console doctrine:mongodb:fixtures:load --purge-with-delete
```

Set `MONGODB_URI` if MongoDB does not run at
`mongodb://127.0.0.1:27017/?directConnection=true`. Set
`CRYPT_SHARED_LIB_PATH` to the path of the `mongo_crypt_v1` shared library
installed on the machine.

The application uses a local KMS provider for development: `MONGODB_KMS_KEY`
contains a base64 encoded 96-byte key. The local provider is one of the KMS
types supported by Queryable Encryption, with AWS, Azure, GCP and KMIP.
HashiCorp Vault Transit is not a Queryable Encryption KMS provider. Using
Vault as a KMS requires its KMIP secrets engine, which is only available in
Vault Enterprise.

The `--purge-with-delete` option keeps the collections created by the schema
command. Dropping and recreating an encrypted collection creates new data
encryption keys.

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

Log in with an email from the fixtures and the password `kitten`:

- `jane_admin@symfony.com` (`ROLE_ADMIN`)
- `john_user@symfony.com` (`ROLE_USER`)

Tests
-----

The tests rebuild the `symfony_demo_test` database before each test, so the
MongoDB Atlas Local replica set must be running and `CRYPT_SHARED_LIB_PATH`
must point to the encryption library:

```bash
./bin/phpunit
```
