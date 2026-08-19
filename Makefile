# lb-starter — one command per intention. `make help` lists them.
.DEFAULT_GOAL := help

APP  = docker compose exec app
SPA  = cd spa &&

help: ## List targets
	@grep -E '^[a-zA-Z_-]+:.*?## ' $(MAKEFILE_LIST) | awk 'BEGIN {FS = ":.*?## "}; {printf "  \033[36m%-14s\033[0m %s\n", $$1, $$2}'

up: ## Start the whole bundle
	docker compose up -d --build
	$(APP) composer install
	$(APP) php artisan migrate --force

down: ## Stop containers (data survives)
	docker compose down

reset: ## DESTROY the database volume and start fresh — asks first
	@printf "This deletes lb-pgdata (all local data). Type yes to continue: " && read a && [ "$$a" = yes ]
	docker compose down -v
	$(MAKE) up

seed-big: ## Seed ~500k order lines for the pagination exercise
	$(APP) php artisan db:seed --class=BigOrderSeeder --force

# ---------- quality gates ----------

check: check-php check-spa check-shared ## Everything below, full tree

check-php: ## Pint, Larastan(+ext), Insights, Pest
	$(APP) ./vendor/bin/pint --test
	$(APP) ./vendor/bin/phpstan analyse --memory-limit=1G
	$(APP) ./vendor/bin/phpinsights analyse --no-interaction --min-quality=0 --min-complexity=0 --min-architecture=0 --min-style=0
	$(APP) ./vendor/bin/pest

check-spa: ## Prettier, ESLint, vue-tsc, Fallow, Vitest
	$(SPA) npx prettier --check src
	$(SPA) npx eslint src
	$(SPA) npx vue-tsc --noEmit
	$(SPA) npx fallow check || true   # SHORTCUT: advisory until baseline agreed — see design doc open item 7
	$(SPA) npx vitest run

check-shared: ## jscpd, Opengrep, Betterleaks, dependency CVEs
	npx jscpd api/app spa/src
	docker run --rm -v "$$PWD":/src opengrep/opengrep opengrep scan --config auto --error /src/api/app /src/spa/src
	betterleaks git --no-banner || betterleaks dir --no-banner .
	$(APP) composer audit
	$(SPA) npm audit --audit-level=high

check-e2e: ## Pest browser tests (Playwright)
	$(APP) ./vendor/bin/pest --group=browser

.PHONY: help up down reset seed-big check check-php check-spa check-shared check-e2e
