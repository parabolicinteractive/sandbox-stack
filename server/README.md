# server — the Laravel API

Runs in the `app` container, served by FrankenPHP in Octane worker mode.
Nothing here is started by hand: `make up` at the repo root boots this along
with the database, queue worker, Vite dev server and everything else. The root
[README](../README.md) is the way in.

## Layering

Three layers, and the direction of dependency between them is enforced by a
test rather than by convention.

| Directory | Holds | May depend on |
|---|---|---|
| `app/Domain/` | Eloquent models, business rules | nothing above it |
| `app/Application/` | Jobs, listeners, mail — the work a request sets in motion | Domain |
| `app/Http/` | Controllers, form requests, API resources | Application, Domain |

`tests/Feature/ArchTest.php` states those rules as executable assertions and
`make check` runs them, so a Domain class that imports a controller fails the
build the way a broken test does. The rules read plainly:

```
domain never reaches upward
application never reaches into http
eloquent models live in the domain
models appear nowhere outside the domain
http never leaks into the domain via facades either
no debug output or raw env reads in shipped code
```

That last one is why `env()` appears only in `config/`. Anywhere else it
returns null once config is cached, so the rule catches a class of bug that is
invisible in development and total in production.

## Running things

Every command runs in the container. From the repo root:

```sh
make check-php                                   # Pint, Larastan, Pest, the arch tests
docker compose exec app php artisan tinker       # a REPL against the live database
docker compose exec app php artisan horizon:list # what the queue worker is doing
```

`make help` lists the rest.

## Configuration

`.env` is created from `.env.example` on first boot by the `init` service,
which also generates `APP_KEY`, migrates, and seeds. It is not committed, and
`make up` never overwrites one that exists.

Config lives in `server/.env` rather than as compose environment variables, on
purpose: real environment variables override `phpunit.xml`'s test settings, and
the suite would then run against the development database instead of sqlite in
memory.

## The training tree

`app/Training/` holds the six exercises and is throwaway. Its own
[README](app/Training/README.md) covers the house rules, including why the main
gates deliberately exclude it and what to delete when real work begins.
