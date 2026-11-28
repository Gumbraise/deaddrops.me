#!/bin/sh
set -e

# Only prepare the app for the main processes (web server, workers, console), not for one-off shells.
if [ "$1" = 'frankenphp' ] || [ "$1" = 'php' ] || [ "$1" = 'bin/console' ]; then
    if [ "$1" = 'frankenphp' ]; then
        if [ -z "$(ls -A 'vendor/' 2>/dev/null)" ]; then
            composer install --prefer-dist --no-progress --no-interaction
        fi
    else
        # Workers wait for the web container to install the dependencies.
        until [ -f vendor/autoload_runtime.php ]; do
            echo 'Waiting for the dependencies to be installed...'
            sleep 2
        done
    fi

    if grep -q ^DATABASE_URL= .env; then
        echo 'Waiting for the database to be ready...'
        ATTEMPTS_LEFT_TO_REACH_DATABASE=60
        until [ $ATTEMPTS_LEFT_TO_REACH_DATABASE -eq 0 ] || DATABASE_ERROR=$(php bin/console dbal:run-sql -q "SELECT 1" 2>&1); do
            sleep 1
            ATTEMPTS_LEFT_TO_REACH_DATABASE=$((ATTEMPTS_LEFT_TO_REACH_DATABASE - 1))
            echo "Still waiting for the database... $ATTEMPTS_LEFT_TO_REACH_DATABASE attempts left."
        done

        if [ $ATTEMPTS_LEFT_TO_REACH_DATABASE -eq 0 ]; then
            echo 'The database is not up or not reachable:'
            echo "$DATABASE_ERROR"
            exit 1
        fi

        # Only the web container migrates, so workers don't race each other.
        if [ "$1" = 'frankenphp' ] && [ "$(find ./migrations -iname '*.php' -print -quit)" ]; then
            php bin/console doctrine:migrations:migrate --no-interaction --all-or-nothing
        fi
    fi

    setfacl -R -m u:www-data:rwX -m u:"$(whoami)":rwX var 2>/dev/null || true
    setfacl -dR -m u:www-data:rwX -m u:"$(whoami)":rwX var 2>/dev/null || true
fi

exec docker-php-entrypoint "$@"
