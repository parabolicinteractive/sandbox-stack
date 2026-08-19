# lb-starter — one command per intention. `make help` lists them.
SHELL := /bin/bash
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

fix: ## Apply every auto-fix: Pint (write), ESLint --fix, Prettier --write
	$(APP) ./vendor/bin/pint
	$(SPA) pnpm exec eslint --fix src || true
	$(SPA) pnpm exec prettier --write src
.PHONY: fix

check: check-php check-spa check-shared ## Everything below, full tree

check-php: ## Pint, Larastan(+ext), dep-analyser, PhpMetrics, Pest
	$(APP) ./vendor/bin/pint --test || { echo "Style drift — 'pnpm run fix' applies all of these automatically."; exit 1; }
	$(APP) ./vendor/bin/phpstan analyse --memory-limit=1G
	$(APP) ./vendor/bin/composer-dependency-analyser
	# PhpMetrics is ADVISORY for now (report, not gate) — ratchet once a
	# baseline exists. See design doc open item 7. Report: api/.phpmetrics/
	$(APP) ./vendor/bin/phpmetrics --report-html=.phpmetrics app || true
	$(APP) ./vendor/bin/pest

check-spa: ## Prettier, ESLint, vue-tsc, Fallow, Vitest
	$(SPA) pnpm exec prettier --check src || { echo "Style drift — 'pnpm run fix' applies all of these automatically."; exit 1; }
	$(SPA) pnpm exec eslint src || { echo "Fixable? 'pnpm run fix' runs eslint --fix for you."; exit 1; }
	$(SPA) pnpm exec vue-tsc --noEmit
	$(SPA) pnpm exec fallow dead-code
	$(SPA) pnpm exec vitest run

check-shared: ## jscpd, Opengrep, Betterleaks, dependency CVEs
	@out=$$(pnpm exec jscpd api/app spa/src 2>&1); rc=$$?; \
	if [ $$rc -eq 0 ]; then \
	  printf '%s\n' "$$out" | grep 'Total:' | sed $$'s/\x1b\[31m/\x1b\[32m/g'; \
	  echo "✓ jscpd PASS — duplication under the 2% threshold (the small baseline is documented in the README)"; \
	else printf '%s\n' "$$out"; fi; exit $$rc
	$(MAKE) bin/opengrep
	./bin/opengrep scan --config auto --error api/app spa/src
	betterleaks git --no-banner
	$(APP) composer audit
	$(SPA) pnpm audit --audit-level=high

check-e2e: ## Pest browser tests (Playwright)
	$(APP) ./vendor/bin/pest --group=browser

.PHONY: help up down reset seed-big check check-php check-spa check-shared check-e2e

RUN ?= check
page: ## Mirror a make run to http://localhost:8080/gates (default RUN=check; e.g. `make page RUN="exercise N=02"`)
	@mkdir -p .gates
	@: > .gates/run.log
	@echo "Watching at http://localhost:8080/gates"
	@script -q .gates/run.log sh -c '$(MAKE) $(RUN); s=$$?; echo; echo "== EXIT $$s =="; exit $$s'
.PHONY: page

exercise: ## Run one training exercise's gate, e.g. `make exercise N=01`
	./bin/exercise.sh $(N)
.PHONY: exercise

# Opengrep ships signed static binaries, not a Docker image. Pinned version;
# bump deliberately. Binary lands in bin/ (gitignored).
OPENGREP_VERSION = v1.27.1
UNAME_S := $(shell uname -s)
UNAME_M := $(shell uname -m)
ifeq ($(UNAME_S),Darwin)
  OPENGREP_ASSET = opengrep_osx_$(if $(filter arm64,$(UNAME_M)),arm64,x86)
else
  OPENGREP_ASSET = opengrep_manylinux_$(if $(filter aarch64 arm64,$(UNAME_M)),aarch64,x86)
endif
bin/opengrep:
	curl -fsSL -o $@ https://github.com/opengrep/opengrep/releases/download/$(OPENGREP_VERSION)/$(OPENGREP_ASSET)
	chmod +x $@
