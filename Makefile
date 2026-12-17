# Recipes run in bash with pipefail: a failing test piped through tee fails the target (REQ-TEST-003).
SHELL := /bin/bash
.SHELLFLAGS := -o pipefail -c

# Prefer Compose V2; fall back to docker-compose V1 (REQ-MAKE-010).
COMPOSE_BIN := $(shell docker compose version >/dev/null 2>&1 && echo "docker compose" || echo "docker-compose")
COMPOSE     := $(COMPOSE_BIN)
dc = $(SHELL) -c '$(COMPOSE_BIN) $(1)'
SERVICE_PHP = php

BUNDLE_ROOT := $(abspath $(dir $(lastword $(MAKEFILE_LIST))))
export DOCKER_CONFIG := $(BUNDLE_ROOT)/.docker

.PHONY: help ensure-up up down down-dev build shell install test test-coverage \
	check-twig-extra test-with-db test-coverage-with-db db-up db-down coverage-check test-coverage-100 cs-check cs-fix \
	rector rector-dry phpstan validate-phpdoc qa release-check release-check-demos demo-smoke composer-sync \
	clean update update-deps validate validate-translations setup-hooks check-no-cursor-coauthor check-open-prs \
	strip-cursor-coauthor-from-history igor check-no-raw-html-form

help:
	@echo "Legal Kit Bundle - Development Commands"
	@echo ""
	@echo "Usage: make <target>"
	@echo ""
	@echo "Container:"
	@echo "  up             Start Docker container (installs Composer deps when missing)"
	@echo "  down           Stop Docker container"
	@echo "  build          Rebuild Docker image (no cache)"
	@echo "  shell          Open shell in container"
	@echo ""
	@echo "Dependencies:"
	@echo "  install        Install Composer dependencies (starts container if needed)"
	@echo ""
	@echo "Tests:"
	@echo "  test           Run PHPUnit tests"
	@echo "  test-coverage  Run tests with code coverage"
	@echo "  test-with-db   Database group on MySQL 8.4 and PostgreSQL 16 (compose profile db, REQ-TEST-005)"
	@echo "  test-coverage-with-db  Same database group with coverage text"
	@echo ""
	@echo "Quality:"
	@echo "  cs-check       Check code style"
	@echo "  cs-fix         Fix code style"
	@echo "  rector         Apply Rector refactoring"
	@echo "  rector-dry     Run Rector in dry-run mode"
	@echo "  phpstan        Run PHPStan static analysis"
	@echo "  igor           Run Igor worker-state audit (REQ-CS-008)"
	@echo "  qa             Run cs-check, phpstan and test"
	@echo ""
	@echo "Release:"
	@echo "  release-check  Pre-release chain (REQ-MAKE-002): hygiene, QA, Igor, coverage gate,"
	@echo "                 translations, demos (tests + Playwright e2e + smoke)"
	@echo "  composer-sync  Validate composer.json and align composer.lock (no install)"
	@echo ""
	@echo "Cleanup:"
	@echo "  clean          Remove vendor, node_modules, caches and coverage reports"
	@echo ""
	@echo "Composer:"
	@echo "  update         Update composer.lock (composer update, bundle only)"
	@echo "  update-deps    Update bundle and demo dependencies (REQ-MAKE-008)"
	@echo "  validate       Run composer validate --strict"
	@echo ""
	@echo "Bundle-specific:"
	@echo "  down-dev       Stop root container (alias of down; non-destructive)"
	@echo "  ensure-up      Start the container if needed (+ install deps when missing)"
	@echo "  coverage-check Enforce PHP line coverage >= 99% (REQ-TEST-003)"
	@echo "  test-coverage-100  Enforce 100% PHP line coverage (REQ-TEST-006)"
	@echo "  validate-translations  Check translation key parity (7 locales) + YAML parse"
	@echo "  check-no-cursor-coauthor  Fail on AI co-author trailers (REQ-GIT-001)"
	@echo "  check-open-prs Fail if unresolved open GitHub PRs remain (REQ-REL-003)"
	@echo "  check-twig-extra        Twig Extra installed/configured (REQ-TWIG-004)"
	@echo "  check-no-raw-html-form  Fail on raw form controls in Twig (REQ-TWIG-005)"
	@echo "  validate-phpdoc    Check that every class and public method in src/ has PHPDoc (read-only)"
	@echo "  setup-hooks    Install git hooks from .githooks/ (REQ-MAKE-006)"
	@echo ""
	@echo "Demos:"
	@echo "  demo-smoke     Boot demo/symfony8 and assert HTTP 200 (REQ-TEST-011)"
	@echo "  release-check-demos  Demo release-check: tests, Playwright e2e, release-verify"
	@echo "  (or: make -C demo up | down | test-symfony8 | release-check"
	@echo "   or: make -C demo/symfony8 up | verify | setup | test | test-e2e | demo-screenshots)"
	@echo ""

ensure-up:
	@mkdir -p "$(BUNDLE_ROOT)/.docker"
	@test -f "$(BUNDLE_ROOT)/.docker/config.json" || printf '%s\n' '{}' > "$(BUNDLE_ROOT)/.docker/config.json"
	@$(COMPOSE) ps -q $(SERVICE_PHP) >/dev/null 2>&1 || true
	@$(COMPOSE) up -d --build
	@sleep 2
	@$(COMPOSE) exec -T $(SERVICE_PHP) sh -lc 'test -d vendor || composer install --no-interaction'

up:
	@$(MAKE) ensure-up

down:
	@$(COMPOSE) down

down-dev: down

build:
	@$(COMPOSE) build --no-cache

shell:
	@$(COMPOSE) exec $(SERVICE_PHP) sh

install: ensure-up
	@$(COMPOSE) exec -T $(SERVICE_PHP) composer install --no-interaction

test: ensure-up
	@$(COMPOSE) exec -T $(SERVICE_PHP) composer test

# REQ-TEST-005: the `database` group (tests/Integration/*DatabaseTest) against real servers, like the CI job
# "Subject ids on database servers": MySQL 8.4 and PostgreSQL 16 from the root compose (profile db), then stopped.
LEGAL_KIT_MYSQL_URL    ?= mysql://root@mysql:3306/legal_kit?serverVersion=8.4.0
LEGAL_KIT_POSTGRES_URL ?= pgsql://postgres@postgres:5432/legal_kit?serverVersion=16

db-up: ensure-up
	@$(COMPOSE) --profile db up -d --wait mysql postgres

db-down:
	@$(COMPOSE) --profile db stop mysql postgres

test-with-db: db-up
	@$(COMPOSE) exec -T -e LEGAL_KIT_TEST_DATABASE_URL='$(LEGAL_KIT_MYSQL_URL)' $(SERVICE_PHP) vendor/bin/phpunit --group database --no-coverage
	@$(COMPOSE) exec -T -e LEGAL_KIT_TEST_DATABASE_URL='$(LEGAL_KIT_POSTGRES_URL)' $(SERVICE_PHP) vendor/bin/phpunit --group database --no-coverage

test-coverage: ensure-up
	@$(COMPOSE) exec -T $(SERVICE_PHP) composer test-coverage | tee coverage-php.txt
	@./.scripts/php-coverage-percent.sh coverage-php.txt

coverage-check: ensure-up
	@# The pipe runs on the host (bash + pipefail), so a failing test fails the target; the report is recreated by the
	@# host user (an older one written by the container's root would not be writable).
	@rm -f coverage-php.txt
	@$(COMPOSE) exec -T $(SERVICE_PHP) composer test-coverage | tee coverage-php.txt
	@./.scripts/coverage-fail-under.sh coverage-php.txt 99

# REQ-TEST-006: strict 100% line gate (coverage-check is the >= 99% REQ-TEST-003 gate).
test-coverage-100: ensure-up
	@rm -f coverage-php.txt
	@$(COMPOSE) exec -T $(SERVICE_PHP) composer test-coverage | tee coverage-php.txt
	@./.scripts/coverage-fail-under.sh coverage-php.txt 100

test-coverage-with-db: db-up
	@$(COMPOSE) exec -T -e LEGAL_KIT_TEST_DATABASE_URL='$(LEGAL_KIT_MYSQL_URL)' $(SERVICE_PHP) vendor/bin/phpunit --group database --coverage-text
	@$(COMPOSE) exec -T -e LEGAL_KIT_TEST_DATABASE_URL='$(LEGAL_KIT_POSTGRES_URL)' $(SERVICE_PHP) vendor/bin/phpunit --group database --coverage-text

cs-check: ensure-up
	@$(COMPOSE) exec -T $(SERVICE_PHP) composer cs-check

cs-fix: ensure-up
	@$(COMPOSE) exec -T $(SERVICE_PHP) composer cs-fix

rector-dry: ensure-up
	@$(COMPOSE) exec -T $(SERVICE_PHP) composer rector-dry

rector: ensure-up
	@$(COMPOSE) exec -T $(SERVICE_PHP) composer rector

validate-phpdoc: ensure-up
	@$(COMPOSE) exec -T $(SERVICE_PHP) php .scripts/complete-public-phpdoc.php

phpstan: ensure-up
	@$(COMPOSE) exec -T $(SERVICE_PHP) composer phpstan

qa: cs-check phpstan test

check-twig-extra:
	@chmod +x .scripts/check-twig-extra.sh
	@./.scripts/check-twig-extra.sh


# Run Igor worker-state audit (REQ-CS-008)
igor: ensure-up
	@$(COMPOSE) exec -T $(SERVICE_PHP) composer igor

# REQ-MAKE-002: sequential chain in spec order (safe under make -j).
release-check: check-no-cursor-coauthor
	@$(MAKE) ensure-up
	@$(MAKE) check-open-prs
	@$(MAKE) check-twig-extra
	@$(MAKE) check-no-raw-html-form
	@$(MAKE) composer-sync
	@$(MAKE) cs-fix
	@$(MAKE) cs-check
	@$(MAKE) rector-dry
	@$(MAKE) phpstan
	@$(MAKE) igor
	@$(MAKE) validate-phpdoc
	@$(MAKE) coverage-check
	@$(MAKE) validate-translations
	@$(MAKE) release-check-demos
	@echo "release-check: OK"

release-check-demos:
	@if [ -f demo/Makefile ]; then $(MAKE) -C demo release-check; else true; fi

demo-smoke:
	@if [ -f demo/Makefile ]; then $(MAKE) -C demo release-verify; else echo "No demo/Makefile"; exit 1; fi

composer-sync: ensure-up
	@$(COMPOSE) exec -T $(SERVICE_PHP) composer validate --strict
	@$(COMPOSE) exec -T $(SERVICE_PHP) composer install --no-interaction --prefer-dist

clean:
	rm -rf vendor coverage .phpunit.cache coverage.xml .php-cs-fixer.cache coverage-php.txt

update: ensure-up
	@$(COMPOSE) exec -T $(SERVICE_PHP) composer update

validate: ensure-up
	@$(COMPOSE) exec -T $(SERVICE_PHP) composer validate --strict

validate-translations: ensure-up
	@python3 .scripts/check-translation-key-parity.py
	@$(COMPOSE) exec -T $(SERVICE_PHP) php -r 'require "vendor/autoload.php"; foreach (glob("src/Resources/translations/*.yaml") as $$f) { Symfony\Component\Yaml\Yaml::parseFile($$f); } echo "YAML parse OK\n";'

# REQ-MAKE-006: copy versioned hooks into .git/hooks (chmod +x) and point core.hooksPath at .githooks.
# commit-msg strips AI co-author trailers (REQ-GIT-001).
setup-hooks:
	@mkdir -p .git/hooks
	@if [ -f .githooks/pre-commit ]; then \
		cp -f .githooks/pre-commit .git/hooks/pre-commit; \
		chmod +x .git/hooks/pre-commit; \
	fi
	@if [ -f .githooks/commit-msg ]; then \
		cp -f .githooks/commit-msg .git/hooks/commit-msg; \
		chmod +x .git/hooks/commit-msg; \
	fi
	@chmod +x .githooks/pre-commit .githooks/commit-msg 2>/dev/null || true
	@git config core.hooksPath .githooks
	@echo "Git hooks installed (.git/hooks copy + core.hooksPath=.githooks; commit-msg for REQ-GIT-001)."

# REQ-MAKE-008: update-deps — optional monorepo helper (REQ-MAKE-009: soft include, never a hard include).
# A standalone clone (GitHub Actions, Packagist checkout) gets the in-repo fallback below instead.
UPDATE_DEPS_MK := $(BUNDLE_ROOT)/../.scripts/Makefile.update-deps.mk
ifneq (,$(wildcard $(UPDATE_DEPS_MK)))
-include $(UPDATE_DEPS_MK)
else
.PHONY: update-deps-demos
update-deps: ensure-up
	@$(COMPOSE) exec -T -e COMPOSER_MEMORY_LIMIT=-1 $(SERVICE_PHP) composer update --no-interaction
	@$(MAKE) update-deps-demos

update-deps-demos:
	@for mk in demo/*/Makefile; do \
		d=$$(dirname "$$mk"); \
		[ -f "$$d/docker-compose.yml" ] || continue; \
		echo "=== $$d: composer update ==="; \
		$(MAKE) -C "$$d" update-deps || exit 1; \
	done
endif

check-no-cursor-coauthor:
	@chmod +x .scripts/check-no-cursor-coauthor.sh
	@./.scripts/check-no-cursor-coauthor.sh HEAD

check-open-prs:
	@chmod +x .scripts/check-open-prs.sh
	@./.scripts/check-open-prs.sh

strip-cursor-coauthor-from-history:
	@chmod +x .scripts/strip-cursor-coauthor-from-history.sh
	@./.scripts/strip-cursor-coauthor-from-history.sh main

# REQ-TWIG-005: no raw <form> / <input> / <textarea> / <select> in bundle or demo Twig.
check-no-raw-html-form:
	@chmod +x .scripts/check-no-raw-html-form.sh
	@./.scripts/check-no-raw-html-form.sh
