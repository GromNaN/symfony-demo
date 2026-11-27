Symfony Demo Application
========================

The "Symfony Demo Application" is a reference application created to show how
to develop applications following the [Symfony Best Practices][1].

You can also learn about these practices in [the official Symfony Book][5].

Requirements
------------

  * PHP 8.4.0 or higher;
  * MongoDB PHP driver extension (`ext-mongodb`) enabled;
  * MongoDB Atlas Local, MongoDB Atlas, or MongoDB Enterprise 7.0 or higher
    on a replica set or a sharded cluster;
  * the Automatic Encryption Shared Library (`mongo_crypt_v1`) installed;
  * Docker, to run MongoDB Atlas Local with the provided compose file;
  * and the [usual Symfony application requirements][2].

Installation
------------

There are 3 different ways of installing this project depending on your needs:

**Option 1.** [Download Symfony CLI][4] and use the `symfony` binary installed
on your computer to run this command:

```bash
symfony new --demo my_project
```

**Option 2.** [Download Composer][6] and use the `composer` binary installed
on your computer to run these commands:

```bash
# you can create a new project based on the Symfony Demo project...
composer create-project symfony/symfony-demo my_project

# ...or you can clone the code repository and install its dependencies
git clone https://github.com/symfony/demo.git my_project
cd my_project/
composer install
```

Usage
-----

The user email and full name are encrypted with Queryable Encryption. The
application uses a local KMS provider for development: `MONGODB_KMS_KEY`
contains a base64 encoded 96-byte key. Set `CRYPT_SHARED_LIB_PATH` to the
path of the `mongo_crypt_v1` shared library installed on the machine.

The local provider is one of the KMS types supported by Queryable Encryption,
with AWS, Azure, GCP and KMIP. HashiCorp Vault Transit is not a Queryable
Encryption KMS provider. Using Vault as a KMS requires its KMIP secrets
engine, which is only available in Vault Enterprise.

Start the MongoDB Atlas Local replica set with Docker:

```bash
docker compose up -d mongodb
```

Set `MONGODB_URI` if MongoDB does not run at
`mongodb://127.0.0.1:27017/?directConnection=true`. Then create the
collections and load the sample data:

```bash
cd my_project/
php bin/console doctrine:mongodb:schema:create
php bin/console doctrine:mongodb:fixtures:load --purge-with-delete
```

The `--purge-with-delete` option keeps the collections created by the schema
command. Dropping and recreating an encrypted collection creates new data
encryption keys.

Log in with an email from the fixtures, for example `jane_admin@symfony.com`
and the password `kitten`.

There are 2 different ways of running this application depending on your needs:

**Option 1.** [Download Symfony CLI][4] and run this command:

```bash
cd my_project/
symfony serve
```

Then access the application in your browser at the given URL (<https://localhost:8000> by default).

**Option 2.** Use a web server like Nginx or Apache to run the application
(read the documentation about [configuring a web server for Symfony][3]).

On your local machine, you can run this command to use the built-in PHP web server:

```bash
cd my_project/
php -S localhost:8000 -t public/
```

Tests
-----

The tests rebuild the `symfony_demo_test` database before each test, so the
MongoDB Atlas Local replica set must be running and `CRYPT_SHARED_LIB_PATH`
must point to the encryption library. Execute this command to run tests:

```bash
cd my_project/
./bin/phpunit
```

[1]: https://symfony.com/doc/current/best_practices.html
[2]: https://symfony.com/doc/current/setup.html#technical-requirements
[3]: https://symfony.com/doc/current/setup/web_server_configuration.html
[4]: https://symfony.com/download
[5]: https://symfony.com/book
[6]: https://getcomposer.org/
