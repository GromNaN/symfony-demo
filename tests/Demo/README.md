# Demo step tests

These tests follow the demo commits. Prepare the test database for the commit
under test:

```bash
php bin/console doctrine:database:drop --force --if-exists --env=test
php bin/console doctrine:database:create --env=test
php bin/console doctrine:schema:update --force --env=test
php bin/console doctrine:fixtures:load --env=test --no-interaction
php bin/phpunit tests/Demo
```

PostgreSQL must be running. From the user encryption step, Vault must be
running too. From the email blind index step, `APP_INDEX_KEY` must be set in
`.env.local`.
