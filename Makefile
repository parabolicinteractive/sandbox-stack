# sandbox-stack — one command per intention. `make help` lists them.
SHELL := /bin/bash
.DEFAULT_GOAL := help

APP  = docker compose exec app
SPA  = cd web &&

help: ## List targets
	@grep -E '^[a-zA-Z_-]+:.*?## ' $(MAKEFILE_LIST) | awk 'BEGIN {FS = ":.*?## "}; {printf "  \033[36m%-14s\033[0m %s\n", $$1, $$2}'

up: ## Start the whole bundle
	docker compose up -d --build
	$(MAKE) provision

up-proxy: ## Start the bundle and route sandbox-stack.test through the Chronicle reverse proxy
	docker compose -f compose.yaml -f compose.proxy.yaml up -d --build
	$(MAKE) provision

# Post-boot steps, shared by both entry points above. No ## so `make help`
# lists intentions rather than internals.
provision:
	$(APP) composer install
	$(APP) php artisan migrate --force

down: ## Stop containers (data survives)
	docker compose down

reset: ## DESTROY the database volume and start fresh — asks first
	@printf "This deletes pgdata (all local data). Type yes to continue: " && read a && [ "$$a" = yes ]
	docker compose down -v
	$(MAKE) up

seed-big: ## Seed ~500k order lines for the pagination exercise
	$(APP) php artisan db:seed --class=BigOrderSeeder --force

# ---------- quality gates ----------

fix: ## Apply every auto-fix: Pint (write), ESLint --fix, Prettier --write
	$(APP) ./vendor/bin/pint
	$(WEB) pnpm exec eslint --fix src || true
	$(WEB) pnpm exec prettier --write src
.PHONY: fix

score: ## Report the quality scores both stacks track (advisory — never fails)
	@./bin/score.sh
.PHONY: score

check: ## Everything below, full tree — runs ALL gates and aggregates (red-first: see the whole damage report, not just the first wall)
	@fail=0; \
	$(MAKE) check-php || fail=1; \
	$(MAKE) check-ui || fail=1; \
	$(MAKE) check-shared || fail=1; \
	if [ $$fail -eq 0 ]; then echo; echo "✓ ALL GATES GREEN — this is the definition of done."; \
	else echo; echo "✗ Gates are red. That is the starting state of this workshop: run 'pnpm run exercise -- N=01' and start turning them."; fi; \
	exit $$fail

check-php: ## Pint, Larastan(+ext), dep-analyser, PhpMetrics, Pest — runs all, aggregates
	@fail=0; \
	$(APP) ./vendor/bin/pint --test || { echo "Style drift — 'pnpm run fix' applies all of these automatically."; fail=1; }; \
	$(APP) ./vendor/bin/phpstan analyse --memory-limit=1G || fail=1; \
	$(APP) ./vendor/bin/composer-dependency-analyser || fail=1; \
	$(APP) ./vendor/bin/phpmetrics --report-html=.phpmetrics app >/dev/null 2>&1 || true; \
	$(APP) ./vendor/bin/pest || fail=1; \
	exit $$fail

check-ui: ## Prettier, ESLint, vue-tsc, Fallow, Vitest — runs all, aggregates
	@fail=0; \
	(cd web && pnpm exec prettier --check src) || { echo "Style drift — 'pnpm run fix' applies all of these automatically."; fail=1; }; \
	(cd web && pnpm exec eslint src) || { echo "Fixable? 'pnpm run fix' runs eslint --fix for you."; fail=1; }; \
	(cd web && pnpm exec vue-tsc -b tsconfig.app.json) || fail=1; \
	(cd web && pnpm exec fallow dead-code) || fail=1; \
	(cd web && pnpm exec vitest run) || fail=1; \
	exit $$fail

check-shared: ## jscpd, Opengrep, Betterleaks, dependency CVEs
	@out=$$(pnpm exec jscpd server/app web/src 2>&1); rc=$$?; \
	if [ $$rc -eq 0 ]; then \
	  printf '%s\n' "$$out" | grep 'Total:' | sed $$'s/\x1b\[31m/\x1b\[32m/g'; \
	  echo "✓ jscpd PASS — duplication under the 2% threshold (the small baseline is documented in the README)"; \
	else printf '%s\n' "$$out"; fi; exit $$rc
	$(MAKE) bin/opengrep
	./bin/opengrep scan --config auto --error \
	  --exclude=Training --exclude=training server/app web/src
	betterleaks git --no-banner
	$(APP) composer audit
	$(WEB) pnpm audit --audit-level=high

check-e2e: ## Pest browser tests (Playwright)
	$(APP) ./vendor/bin/pest --group=browser

.PHONY: help up up-proxy provision down reset seed-big check check-php check-ui check-shared check-e2e

RUN ?= check
page: ## Mirror a make run to http://localhost:8081/gates (default RUN=check; e.g. `make page RUN="exercise N=02"`)
	@mkdir -p .gates
	@: > .gates/run.log
	@echo "Watching at http://localhost:8081/gates"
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
