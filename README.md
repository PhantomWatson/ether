# theEther.com

This is the code base for [theEther.com](https://theEther.com), an experimental "thought repository" developed in 2006 by Graham "Phantom" Watson. This version of Ether is developed in the free, open-source web development framework [CakePHP](http://cakephp.org/).

## Running tests

The tests use their own database, named by `MYSQL_TEST_DATABASE` in `docker/.env`. The test suite can drop any table in
that database, so don't store anything there that you want to keep.

Running `build.sh` from the `docker` directory starts the containers and creates the test database. To do this without
rebuilding the images, run these commands from the `docker` directory:

```bash
docker compose up -d
docker compose exec mysql /docker-entrypoint-initdb.d/create-test-database.sh
```

Then run the tests:

```bash
docker compose exec -u www-data php vendor/bin/phpunit
```

The PHP container sets `DATABASE_TEST_URL`, which configures the `test` database connection. If `config/app_local.php`
doesn't read that variable, add `'url' => env('DATABASE_TEST_URL', null),` to its `test` connection.

GitHub Actions runs the tests on pull requests and on pushes to `dev` and `master`
(see `.github/workflows/php-tests.yml`).
