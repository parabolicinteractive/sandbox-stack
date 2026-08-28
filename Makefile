# sandbox-stack — one command per intention. `make help` lists them.
SHELL := /bin/bash
.DEFAULT_GOAL := help

# Every gate runs inside a container. APP carries the PHP tooling (composer
# installed it), WEB carries the JS tooling (pnpm installed it, into the
# container's own node_modules volume), and TOOLS carries the two scanners that
# ship as standalone binaries rather than as a composer or pnpm package.
#
# The exceptions are deliberate and documented in the README: jscpd and
# lefthook run on the host, because both arrive with the `pnpm install` a
# developer already runs, and git executes hooks host-side by definition.

# laravel/pao reshapes PHPStan and Pest output into structured JSON when it
# detects an agent, which is a genuine convenience for anyone driving this
# through one. It reads environment variables that exist on the HOST, and every
# gate runs in a container, so the signal reaches nothing unless it is
# forwarded. That is why the package looked inert.
#
# One derived value crosses the boundary and never the raw variables:
# agent-detector treats AI_AGENT as its vendor-neutral hook and checks it
# first, and some of the vendor variables it would otherwise read are
# credentials (COPILOT_GITHUB_TOKEN) that have no business inside a container.
# The list mirrors AgentDetector::AGENT_ENV_VARS; a newer agent that is missing
# from it simply gets the human output, which is the safe way to be wrong.
AGENT_VARS = CLAUDECODE CLAUDE_CODE CURSOR_AGENT GEMINI_CLI CODEX_SANDBOX \
             CODEX_CI CODEX_THREAD_ID AUGMENT_AGENT OPENCODE OPENCODE_CLIENT \
             AMP_CURRENT_THREAD_ID REPL_ID COPILOT_MODEL COPILOT_ALLOW_ALL \
             COPILOT_GITHUB_TOKEN COPILOT_CLI ANTIGRAVITY_AGENT \
             PI_CODING_AGENT KIRO_AGENT_PATH
AI_AGENT ?= $(if $(strip $(foreach v,$(AGENT_VARS),$($(v)))),agent,)
AGENT_ENV = $(if $(AI_AGENT),-e AI_AGENT=$(AI_AGENT),)

APP   = docker compose exec $(AGENT_ENV) app
WEB   = docker compose exec -T web
TOOLS = docker compose exec -T tools

help: ## List targets
	@grep -E '^[a-zA-Z_-]+:.*?## ' $(MAKEFILE_LIST) | awk 'BEGIN {FS = ":.*?## "}; {printf "  \033[36m%-14s\033[0m %s\n", $$1, $$2}'

# The one name this project and the Chronicle proxy agree on. Label-based
# routing has no way around it: a container cannot be routed without declaring
# the network it joins. It is the whole contract in both directions — the proxy
# names no project, and this names nothing of the proxy but the network and its
# two label namespaces. Must match the network compose.proxy.yaml declares.
PROXY_NETWORK = reverse-proxy

# The hostname overlay is layered on only when that network already exists.
# reverse-proxy/ creates it and nothing else does, so this joins one that is
# already up and never makes one — which is also why compose.proxy.yaml marks
# it `external: true`, a hard failure when absent rather than a silent create.
#
# One `up` therefore serves both audiences. Run the Chronicle proxy and the
# .test hostnames appear; run without it and the published ports are the whole
# story. The ports work either way, because the overlay only ever adds.
COMPOSE_FILES = $(shell docker network inspect $(PROXY_NETWORK) >/dev/null 2>&1 \
	&& echo "-f compose.yaml -f compose.proxy.yaml")

# Configuration, dependencies, migrations and seed data are the `init`
# service's job, not this target's — see compose.yaml. That keeps `docker
# compose up` and `make up` on the same boot path instead of leaving the
# former subtly broken.
up: ## Start the whole bundle (adds .test hostnames when the Chronicle proxy is running)
	@$(FIRST_BOOT_NOTICE)
	docker compose $(COMPOSE_FILES) up -d --build --wait

# First boot installs dependencies and seeds half a million rows inside the
# init container, which is detached, so the terminal sits still for a few
# minutes with nothing to show. Say so rather than letting it read as a hang.
FIRST_BOOT_NOTICE = echo "Booting. First run installs dependencies and seeds ~500k rows — several minutes, and quiet. Watch it with: docker compose logs -f init"

down: ## Stop containers (data survives)
	docker compose $(COMPOSE_FILES) down

reset: ## DESTROY the database volume and start fresh — asks first
	@printf "This deletes pgdata (all local data). Type yes to continue: " && read a && [ "$$a" = yes ]
	docker compose down -v
	$(MAKE) up

seed-big: ## Rebuild the ~500k-row exercise-04 dataset from scratch (truncates orders first)
	docker compose exec -e BIG_SEED_FRESH=1 app php artisan db:seed --class=BigOrderSeeder --force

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
	else echo; echo "✗ Gates are red. Read the whole report above: every gate ran, so this is the full damage, not the first wall."; fi; \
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
	$(WEB) pnpm exec prettier --check src || { echo "Style drift — 'pnpm run fix' applies all of these automatically."; fail=1; }; \
	$(WEB) pnpm exec eslint src || { echo "Fixable? 'pnpm run fix' runs eslint --fix for you."; fail=1; }; \
	$(WEB) pnpm exec vue-tsc -b tsconfig.app.json || fail=1; \
	$(WEB) pnpm exec fallow dead-code || fail=1; \
	$(WEB) pnpm exec vitest run || fail=1; \
	exit $$fail

check-shared: ## jscpd, Opengrep, Betterleaks, dependency CVEs — runs all, aggregates
	@fail=0; \
	out=$$(pnpm exec jscpd server/app web/src 2>&1); rc=$$?; \
	if [ $$rc -eq 0 ]; then \
	  printf '%s\n' "$$out" | grep 'Total:' | sed $$'s/\x1b\[31m/\x1b\[32m/g'; \
	  echo "✓ jscpd PASS — duplication under the 2% threshold (the small baseline is documented in the README)"; \
	else printf '%s\n' "$$out"; fail=1; fi; \
	$(TOOLS) opengrep scan --config auto --error \
	  --exclude=Training --exclude=training server/app web/src || fail=1; \
	$(TOOLS) betterleaks git --no-banner || fail=1; \
	$(APP) composer audit || fail=1; \
	$(WEB) pnpm audit --audit-level=high || fail=1; \
	exit $$fail

check-e2e: ## Pest browser tests (Playwright)
	$(APP) ./vendor/bin/pest --group=browser

.PHONY: help up down reset seed-big check check-php check-ui check-shared check-e2e

RUN ?= check

# `script` hands the run a pseudo-tty, which is the only reason the mirrored
# output keeps its colors: every tool here turns color off when stdout is a
# pipe. Its arguments are not portable, and the difference is not a warning.
# BSD (macOS) takes `script -q FILE CMD...`; util-linux (Linux) takes
# `script -q -e -c CMD FILE` and rejects the BSD form with "unexpected number
# of arguments". -e is what makes util-linux return the command's exit code,
# which BSD does by default.
PAGE_CMD = $(MAKE) $(RUN); s=$$?; echo; echo "== EXIT $$s =="; exit $$s
UNAME_S := $(shell uname -s)
ifeq ($(UNAME_S),Darwin)
  PAGE_RUN = script -q .gates/run.log sh -c '$(PAGE_CMD)'
else
  PAGE_RUN = script -q -e -c '$(PAGE_CMD)' .gates/run.log
endif

page: ## Mirror a make run to http://localhost:8081/gates (default RUN=check; e.g. `make page RUN="exercise N=02"`)
	@mkdir -p .gates
	@: > .gates/run.log
	@echo "Watching at http://localhost:8081/gates"
	@$(PAGE_RUN)
.PHONY: page

exercise: ## Run one training exercise's gate, e.g. `make exercise N=01`
	./bin/exercise.sh $(N)
.PHONY: exercise
