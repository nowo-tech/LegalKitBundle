# Changelog

All notable changes to this project are documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/), and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## Table of contents

- [[Unreleased]](#unreleased)
- [[1.16.1] - 2026-12-14](#1161---2026-12-14)
  - [Fixed](#fixed)
- [[1.16.0] - 2026-12-14](#1160---2026-12-14)
  - [Added](#added)
- [[1.15.4] - 2026-12-13](#1154---2026-12-13)
  - [Changed](#changed)
  - [Fixed](#fixed-1)
- [[1.15.3] - 2026-11-21](#1153---2026-11-21)
  - [Changed](#changed-1)
- [[1.15.2] - 2026-11-20](#1152---2026-11-20)
  - [Fixed](#fixed-2)
- [[1.15.1] - 2026-11-20](#1151---2026-11-20)
  - [Fixed](#fixed-3)
- [[1.15.0] - 2026-11-20](#1150---2026-11-20)
  - [Fixed](#fixed-4)
  - [Tests](#tests)
  - [Changed](#changed-2)
- [[1.14.0] - 2026-11-19](#1140---2026-11-19)
  - [Added](#added-1)
  - [Fixed](#fixed-5)
  - [Changed](#changed-3)
  - [Documentation](#documentation)
- [[1.13.2] - 2026-11-13](#1132---2026-11-13)
  - [Fixed](#fixed-6)
  - [Changed](#changed-4)
- [[1.13.1] - 2026-11-13](#1131---2026-11-13)
  - [Fixed](#fixed-7)
- [[1.13.0] - 2026-11-12](#1130---2026-11-12)
  - [Added](#added-2)
- [[1.12.0] - 2026-11-11](#1120---2026-11-11)
  - [Changed](#changed-5)
  - [Added](#added-3)
  - [Deprecated](#deprecated)
  - [Tests](#tests-1)
- [[1.11.1] - 2026-11-11](#1111---2026-11-11)
  - [Fixed](#fixed-8)
  - [Tests](#tests-2)
  - [Documentation](#documentation-1)
- [[1.11.0] - 2026-11-11](#1110---2026-11-11)
  - [Added](#added-4)
  - [Changed](#changed-6)
- [[1.10.0] - 2026-11-11](#1100---2026-11-11)
  - [Added](#added-5)
  - [Changed](#changed-7)
  - [Deprecated](#deprecated-1)
- [[1.9.0] - 2026-11-10](#190---2026-11-10)
  - [Added](#added-6)
- [[1.8.0] - 2026-11-09](#180---2026-11-09)
  - [Added](#added-7)
  - [Fixed](#fixed-9)
- [[1.7.0] - 2026-11-09](#170---2026-11-09)
  - [Added](#added-8)
- [[1.6.0] - 2026-11-09](#160---2026-11-09)
  - [Added](#added-9)
  - [Changed](#changed-8)
  - [Security](#security)
- [[1.5.0] - 2026-11-06](#150---2026-11-06)
  - [Added](#added-10)
  - [Changed](#changed-9)
  - [Security](#security-1)
- [[1.4.1] - 2026-11-05](#141---2026-11-05)
  - [Security](#security-2)
- [[1.4.0] - 2026-11-04](#140---2026-11-04)
  - [Added](#added-11)
  - [Changed](#changed-10)
- [[1.3.2] - 2026-11-04](#132---2026-11-04)
  - [Security](#security-3)
- [[1.3.1] - 2026-10-30](#131---2026-10-30)
  - [Fixed](#fixed-10)
- [[1.3.0] - 2026-10-28](#130---2026-10-28)
  - [Security](#security-4)
- [[1.2.0] - 2026-10-28](#120---2026-10-28)
  - [Security](#security-5)
  - [Changed](#changed-11)
- [[1.1.1] - 2026-10-22](#111---2026-10-22)
  - [Changed](#changed-12)
- [[1.1.0] - 2026-10-20](#110---2026-10-20)
  - [Added](#added-12)
  - [Changed](#changed-13)
  - [Fixed](#fixed-11)
  - [Security](#security-6)
- [[1.0.1] - 2026-10-18](#101---2026-10-18)
  - [Fixed](#fixed-12)
- [[1.0.0] - 2026-10-18](#100---2026-10-18)
  - [Added](#added-13)

## [Unreleased]

## [1.16.1] - 2026-12-14

### Fixed

- Audit ZJT-L1 (Low): a `cache_max_age` stored in Instance Settings (1.16.0) could turn on `Cache-Control: private, max-age=N`
  (up to one year) while the configured `public.cache.max_age` was 0, including for signed-in renders under stateless
  authenticators (HTTP basic, tokens), which a browser on a shared device could keep. The port's `maxAge` now applies only
  while the configured value is above 0, like `shared_max_age`; a stored value can still shorten or zero it.
- Docs (ZJT-I1): purge the CDN after editing a legal text.

## [1.16.0] - 2026-12-14

### Added

- Runtime settings through a provider port (REQ-RUNTIME-004): `Nowo\LegalKitBundle\Settings\LegalKitConfigProviderInterface::current(): LegalKitConfig`
  serves `public.cache.max_age` and `public.cache.shared_max_age`. The public page controller asks it on every page
  view, so a value saved in the database applies to the next request without a cache clear or a worker restart.
  `LegalKitConfig` clamps both lifetimes to 0..31536000 seconds and turns a non-integer into 0 (no caching).
- Shared caching stays an env-only switch: the shared lifetime from the port applies only while the configured
  `public.cache.shared_max_age` is above 0, so a stored value can shorten or switch off shared caching but never switch
  it on.
- `ConfiguredLegalKitConfigProvider` (default: the bundle configuration, the 1.15 behaviour) and, with the new env-only
  `runtime_settings.source: instance_settings`, `InstanceSettingsLegalKitConfigProvider` and the `legal_kit` Instance
  Settings section (7 languages). A host can alias the port to its own provider instead.
- `LegalKitSettings::SETTINGS` / `settings()` / `runtimeKeys()`: the env-style settings with their type, default, secret
  flag and env-only flag; docs/CONFIGURATION.md has the full table, every configuration key included.
- `conflict` with `nowo-tech/instance-settings-bundle` < 1.25 and a `suggest` entry for it.
- `LegalPageController` takes an optional trailing `?LegalKitConfigProviderInterface $settings` constructor argument;
  without it the constructor values apply as before (no BC break).

## [1.15.4] - 2026-12-13

### Changed

- Dependency updates (2026-12) and the code/test fixes the new tool versions require; no runtime change.
- PHP 8.6: `composer.json` allows PHP below 8.7 (was below 8.6). CI adds a forward-compatibility workflow with a
  PHP 8.6 cell and a Symfony 8.2 cell (stable Symfony 8.2.0).
- CI: a new `release-gates` job runs `make rector-dry`, `validate-phpdoc`, `validate-translations` and `check-twig-extra` (full mode only, one matrix cell each), so a gate cannot fail only at release time. CI only, no change to the shipped bundle.

### Fixed

- demo: the demo `doctrine.yaml` no longer sets the ORM mapping `alias` option, deprecated since DoctrineBundle 3.4 (`doctrine.orm.entity_managers.<em>.mappings.<name>.alias`). The bundle itself prepends its mappings without `alias`; a test now asserts it. Demo and tests only, no release needed.

- A new strict `TranslationCatalogueTest` fails on a non-en locale missing a key, on a non-en value identical to English (any length, placeholders included; values without letters are skipped) unless allow-listed per locale (brands, units, protocols, loanwords, true cognates), and on stale allow-list entries. No translation changed.
- PHPDoc added to 23 public methods that had none (`make validate-phpdoc` failed on them): the manager registry, the after-commit dispatcher, the entity manager transaction hooks, the personal data export provider, resolver and eraser, and `LegalDocumentPortability::import()`. Docblocks only, no behaviour change.
- Demo: Symfony 8.2.

## [1.15.3] - 2026-11-21

### Changed

- composer: `nowo-tech/audit-kit-bundle` is now `^1.7 || ^2.0`, so hosts can install AuditKit 2.0 (private/isolated flush by default, `attribute_opt_in` true, legacy blame bridge removed in id mode). The bundle does not rely on AuditKit flushing the host entity manager: its writes go through its own manager and are committed before the action log listener runs, and it uses only `ActionLogRecorder::recordAndFlush()`, the blame traits and `AuditableInterface`, which 2.0 keeps. A new integration test runs the action log with `flush_mode: isolated` and asserts the saved pages are persisted.

- demo: the demo runs inside UiKit's demo platform shell (`@NowoUiKit/demo_platform/layout.html.twig`, UiKit ^2.60): shared top bar, aside navigation and section cards, no demo masthead markup; the Web Debug Toolbar and the CDN hot-reload scripts are off in the demo and its README screenshots. Demo only, no release.

## [1.15.2] - 2026-11-20

### Fixed

- The Doctrine mappings the bundle prepends (`NowoLegalKitBundle`, `NowoLegalKitVersioning`, `NowoLegalKitAcceptance`) no longer set the ORM mapping `alias` option, deprecated in DoctrineBundle 3.4 (removed in 4.0, ORM has no entity namespace aliases). The alias was not used anywhere (the bundle needs ORM 3); a test pins that booting raises no such deprecation and the entities stay mapped.

## [1.15.1] - 2026-11-20

### Fixed

- `IntegrationPass` no longer reads the container parameter `router.request_context.host` on framework-bundle 8.1+, where it is deprecated (a deprecation notice at every container build). The host the seed hash counts as internal now comes from `framework.router.default_uri` (parsed at compile time; an env or parameter placeholder gives no host, as before an unusable one did). Before 8.1 the parameter is still read, so Symfony 7.4 behaves as before (a host set by hand included).
- The editor paths that end without saving (an invalid form, an empty body after sanitising, a missing change summary) leave the bound managed row dirty; it now gets its stored values back (`discardChanges()`), so a later flush of the same manager cannot store the refused text (audit WB-LegalKit-1).
- With versioning, a stale version or text inside the save transaction threw `StaleVersionException` out of `wrapInTransaction()`, which closes the manager (the host's, when `doctrine.entity_manager` names it). It now returns a sentinel, as the unversioned save does, after giving the row its stored values back (audit WB-LegalKit-2). `StaleVersionException` stays for BC but the editor no longer throws it.

## [1.15.0] - 2026-11-20

### Fixed

- **Editor save is no longer last-writer-wins, with or without versioning** (REQ-RUNTIME-003 rule 4). With the default `versioning.enabled: false`, a stale edit page could overwrite the legal text another admin had just saved. The editor form now carries `base_token`, a hash of the stored title and body, and the save checks it again inside one transaction, with the row locked (`PESSIMISTIC_WRITE`), before the flush. A stale edit changes nothing, the managed row gets its stored values back, and the admin sees the existing "changed meanwhile" message. With versioning the same token is checked next to `base_version` / `base_updated` (the second-precision stamp could not tell two saves of the same second apart). Two admins creating the same page text at once: the loser also gets "changed meanwhile" (it was a 409 `LEGAL_KIT_DUPLICATE_KEY`). No schema change.

### Tests

- `tests/Integration/EditorRaceDatabaseTest.php` (group `database`): two connections on MySQL, MariaDB and PostgreSQL: stale edit refused, lock wait answers `CONFLICT_001`, the retry is a domain answer, two creations store one row.

### Changed

- Comment in `LegalAcceptanceManager::pendingFor()` states why the version map is read before the texts and why the resolver stays uncached (audit UJ-LK-3). No behaviour change; a unit test was not added because `LegalPageVersions` and the manager are final classes.
- Requires `nowo-tech/transaction-doctrine` ^1.8.1 (fixes GHSA-9wh3-m3m5-jffx and GHSA-65w2-9r4h-848g).

## [1.14.0] - 2026-11-19

### Added

- REQ-RUNTIME-003: a lock conflict (deadlock, lock wait timeout, serialization failure) on the bundle's routes (re-acceptance page, public pages, admin) answers **409** with `X-Conflict-Code: CONFLICT_001` and `Retry-After` when nothing of the request was committed, or `CONFLICT_002` without `Retry-After` when part of it may be (`LegalKitConflictListener`, nowo-tech/transaction-doctrine ^1.6). New `conflict_response` options: `status` (409 or 503), `retry_after`, `commit_tracking` (`bundle` default: only the bundle's connection is wrapped; `all`; `off`). With transaction-doctrine's `commit_detection` on, its commit ledger is reused and no connection is wrapped twice (audit UE-CF-1).
- An admin write refused by a unique key the editor does not already handle (two admins creating the same page text at once) answers a domain 409 with `X-Error-Code: LEGAL_KIT_DUPLICATE_KEY`, never a `CONFLICT_*` code.
- `StaleLegalOfferException` and `LegalPageVersions::requirementsUncached()`.
- Two-connection race tests on MySQL, MariaDB and PostgreSQL (`AcceptanceRaceDatabaseTest`, group `database`); the database CI job also runs on MySQL 8.4 and PostgreSQL 16. New CI job "Dependency floor (nowo-tech/transaction-* lowest, demo lock)" and `.scripts/check-demo-lock.py`.
- `docs/CONCURRENCY.md`: write paths, codes, host options, residual risks.

### Fixed

- Acceptances are evidence: the acceptance batch now re-reads the current version of every offered page from the database (never the cached requirements map) inside its transaction, before the first insert. An offer whose version is no longer current records nothing (`StaleLegalOfferException`) and the re-acceptance page shows the current offer. Before, a stale cached map (the moment between a publication's commit and its cache delete, a failed cache delete, or a cache pool not shared between servers) could record version N with the content hash of the text of version N+1. The batch also drops the cached map before refusing, so the next `pendingFor()` returns the current offer. Affected: 1.4.0–1.13.2 (security advisory, Low). Finding and repairing affected rows: [UPGRADING](UPGRADING.md#acceptances-recorded-against-a-stale-version-140-to-1132).

### Changed

- Requires nowo-tech/transaction-doctrine ^1.6 and nowo-tech/transaction-contract ^1.0. The demo lock installs them.
- Demo lock: symfony/html-sanitizer, symfony/http-client and symfony/security-http 8.1.11 (clears the 7 advisories `composer audit` reported for the demo).

### Documentation

- Spec Kit baseline: the code inventory maps all 173 files under `src/` (acceptance, versioning, architecture-bar entity manager / after-commit / actor-id / ports, public header, validator messages added since 1.7) with `FR-033`, `FR-090`–`FR-093`, `FR-100`/`FR-101`, `FR-110`–`FR-114` in the spec; the non-goals no longer list versioning and acceptance (REQ-SPECKIT-001/003). README and Coverage badge show the CI figure (99.53%, 4044/4063 lines; REQ-TEST-007).

## [1.13.2] - 2026-11-13

### Fixed

- Documentation: the manual DDL in `docs/INSTALLATION.md` (`legal_document` slug/locale, `legal_page_version.slug`, and `legal_acceptance.subject_id` / `slug`, the latter host-supplied) now uses a binary NO PAD collation (`utf8mb4_0900_bin` on MySQL 8.0.17+, `utf8mb4_nopad_bin` on MariaDB, `utf8mb4_bin` only on MySQL 5.7) instead of the case- and trailing-space-insensitive default `utf8mb4_unicode_ci` (REQ-SEC-006).

### Changed

- Demo uses the UiKit base style and FormKit forms (REQ-DEMO-014/015). The bundle's legal pages, admin pages and CookieConsent widget are unchanged; the host-theme tokens, the Bootstrap CDN and the layout bridge files are gone.
- docs: demo screenshots regenerated on the UiKit base style

## [1.13.1] - 2026-11-13

### Fixed

- DoctrineBundle 3.4: bundle entities resolved to the default manager when a dedicated manager is configured.
  DoctrineBundle 3.4 `auto_discover_entities` (on by default for a manager without `mappings` and `auto_mapping`, with
  Symfony 7.3+ and doctrine/orm 3.6+) gives that manager's metadata driver chain a default attribute driver, which
  claims every `#[ORM\Entity]` class. Two effects with `doctrine.entity_manager` set: the bundle's own manager
  (declared without mappings, as documented) got that default driver too, so the build failed with "also maps a
  default driver (every class)"; and a host manager without mappings listed before it made `getManagerForClass()`
  answer that host manager, so the bundle repositories and `getRepository()` used its database. The bundle now turns
  `auto_discover_entities` off on its own manager through DoctrineBundle's configuration (unless the host set the
  option; an explicit `true` still fails the build), and `EntityManagerMappingPass` registers a driver that maps nothing
  for the three bundle entity namespaces, first in the chain of every other manager
  (`Doctrine\ExcludedEntityNamespaceDriver`, only the public `addDriver()` of the
  `doctrine.orm.<manager>_metadata_driver` chain), so the entities resolve to the configured manager on DoctrineBundle
  2.x, 3.3 and 3.4+. Nothing changes without the option. Affected in practice:
  1.10.0 to 1.13.0 (every release with `doctrine.entity_manager`; all allow `doctrine/doctrine-bundle` `^3.0`) with
  DoctrineBundle 3.4.0 or later.

## [1.13.0] - 2026-11-12

Target **1.13.0** (minor; opt-in, no behaviour change for existing hosts).

### Added

- `acceptance.context_cookies` (default `[]`): an explicit allowlist of cookie names (exact) copied into the
  `LegalRequestContext` given to `LegalAcceptanceRequestExemptionInterface` voters, read through the new
  `LegalRequestContext::cookie(string): ?string` / `hasCookie(string): bool` (for example an e2e opt-in cookie). Only
  string values are copied; the session cookie is never copied, even when listed, and no cookie (session, remember-me
  or any other auth cookie) is ever copied unless the host names it. The values are kept outside the context's
  properties (an internal `WeakMap` keyed by the context), so VarDumper, `var_export()`, `(array)`, `json_encode()` and
  `serialize()` never show them; a clone or unserialized copy has none. The context is built per call
  (REQ-RUNTIME-002). `AcceptanceRequestMatcher::context()` takes the names as a new optional second argument. With the
  default empty list the context is exactly as in 1.12.0. Cookie values are set by the client; never grant an exemption because of a cookie outside test environments; use cookies only to make the gate stricter. The
  documented example is scoped to `when@test` (audit MU-L-L1). Non-string entries, `REMEMBERME`, `PHPSESSID` and
  every firewall's remember-me cookie fail the container build (new `ContextCookiesPass`, MU-L-I1), and the
  `LegalRequestContext` constructor keeps string cookie values only (MU-L-I2).

## [1.12.0] - 2026-11-11

Next minor: 1.12.0. Architecture bar REQ-ARCH-001 (rules 3, 6 and 8), BC-safe. See
[UPGRADING](UPGRADING.md#unreleased).

### Changed

- **The bundle never flushes your entity manager on the zero-config path (rule 6).** Without
  `doctrine.entity_manager`, the bundle used to write through the manager that maps its entities (usually your default
  one), so the admin editor, `publishVersion(flush: true)`, imports with `flush: true`, the seed and upgrade commands
  and `LegalDocumentRepository::save()` / `remove()` also committed every change your application had left pending.
  The bundle now writes through a private entity manager (`Doctrine\LegalKitEntityManager`) created on the connection,
  configuration (mapping, metadata cache, repository factory) and event manager (AuditKit blame, table prefix, the
  after-commit dispatcher) of the manager that maps its entities; the bundle repositories resolve the entities to it.
  Its unit of work holds only legal rows. The connection is shared, so a bundle write inside your transaction joins it
  and is undone by your rollback; the after-commit events are unchanged. With `flush: false`,
  `publishVersion()`, `apply()` and `LegalDocumentRepository::save()` write the bundle's rows at once (nobody else
  flushes the private manager); you still call `afterPublish()` / `afterCommit()` after your commit. A user entity of
  your manager given as the deprecated import `$actor` becomes a reference of the private manager. A
  `LegalDocument` loaded through the bundle's repository (also what `$yourEntityManager->getRepository(LegalDocument::class)`
  returns) belongs to the private manager: save it through the repository, not with your manager's `flush()`.
  `doctrine.entity_manager` (1.10) is unchanged. The private manager mirrors the SQL filters enabled on the source
  manager and their parameters (a filter whose parameters differ is disabled and enabled again before copying; a
  filter the source disabled is disabled). After a rollback on its connection its identity map is cleared at the next
  call, unless managed rows have changes waiting to be written (kept until written). `getCreatedBy()` /
  `getUpdatedBy()` return references of the private manager.
- **Worker mode (REQ-RUNTIME-002) for the private manager.** `Doctrine\LegalKitEntityManagerSubscriber` drops a
  closed or stale manager and clears it at the main `kernel.request`, `console.command` and
  `WorkerMessageReceivedEvent`, and clears it at `kernel.terminate`, `console.terminate`, `WorkerMessageHandledEvent`
  and `WorkerMessageFailedEvent`; the manager is replaced on the next call after a failed write closed it or after a
  rollback (transaction or savepoint) on its connection (told by the after-commit middleware), and `kernel.reset` drops
  it. The 1.11.1 placeholder-scanner boundaries are unchanged.

### Added

- `doctrine.private_entity_manager` (default `true`): `false` keeps the 1.11 behaviour (deprecated, see below).
- `doctrine.connection` (rule 8): the DBAL connection of the private manager (actor-id or no blame; the build fails
  with `relation`, with `doctrine.entity_manager`, with `private_entity_manager: false` or for an unknown connection).
  The after-commit middleware follows it.
- Framework-free ports (rule 3): `Acceptance\LegalSubjectIdResolverInterface::subjectIdFor(LegalSubjectUser)` (VO with
  identifier, user class, roles and the authenticated object typed `object`), accepted by `acceptance.subject_resolver`
  next to the deprecated form; `Acceptance\LegalAcceptanceRequestExemptionInterface::isExemptRequest(LegalRequestContext)`
  (autoconfigured, tag `nowo_legal_kit.acceptance_request_exemption`; VO with path, method, route, scalar route
  parameters, format, XHR flag and locale); `Portability\LegalDocumentImportInterface::import(rows, ?LegalActorId,
  flush)` (public alias of `LegalDocumentPortability`).

### Deprecated

- `LegalAcceptanceSubjectResolverInterface` → `LegalSubjectIdResolverInterface` (removed in 2.0).
- `LegalAcceptanceExemptionInterface` → `LegalAcceptanceRequestExemptionInterface` (removed in 2.0).
- `doctrine.private_entity_manager` (the option is deprecated: `setDeprecated()`; removed in 2.0).
- Runtime deprecations (container build, `symfony/deprecation-contracts` now required): a subject resolver or an
  exemption voter wired with only the deprecated interface.
- 2.0 narrows `LegalDocumentPortabilityInterface::apply()`'s `$actor` to `?LegalActorId` (a user object has been
  deprecated since 1.10); `import()` is the typed form now.

### Tests

- `tests/Integration/PrivateEntityManagerTest.php`: wiring of every service and repository; a pending host entity
  stays scheduled and unwritten across `publishVersion()` (both flush modes), the deprecated `publish()`, `import()`
  (both modes), `apply()` with a user entity of the host manager on an existing row, `save(flush: false)`, `remove()`
  and the seed command, and the host flush still writes it; writes inside a host transaction are undone by its
  rollback and by a savepoint rollback without a stale identity; a closed private manager is replaced (same unit of
  work and at a boundary) while the host manager stays open; boundaries through `http_kernel`, `kernel.reset`; the
  `private_entity_manager: false` escape hatch; `doctrine.connection` on a second connection and its build errors.
- `tests/Integration/DddHostKernelTest.php`: DDD host kernel (XML-mapped plain-PHP `Account`, actor-id blame, the new
  ports, HTTP gate with the request-context voter and the subject-id resolver).
- `WorkerBoundariesTest` edits through DBAL (another worker), so the private manager's boundary clears are proven too.

## [1.11.1] - 2026-11-11

Next patch: 1.11.1.

### Fixed

- **Placeholder scanner answered from hits computed before another worker's edit (REQ-RUNTIME-002).**
  `LegalPlaceholderScanner` memoises the seed markers and unknown `%tokens%` it finds per locale; only `kernel.reset`
  (and an admin save in the same worker) forgot them. Where the services resetter does not run between units of work
  (a host that removes, replaces or bypasses `services_resetter` or drives `http_kernel` directly, a consumer started
  with `messenger:consume --no-reset`, or a long-running process that runs several console commands), the Twig
  extension, the admin and `check-placeholders` kept answering from the hits of an earlier request, message or command
  after another worker edited a page. New `PlaceholderScannerResetSubscriber` forgets the memo at the start of every
  main request, at `kernel.terminate`, at `WorkerMessageReceivedEvent`, `WorkerMessageHandledEvent`,
  `WorkerMessageFailedEvent`, `console.command` and `console.terminate` (Messenger and console events subscribed by
  name; both components stay optional). The scanner is injected as an iterator of `IGNORE_ON_UNINITIALIZED_REFERENCE`
  references, so a boundary never builds it. `ResetInterface` / `kernel.reset` are kept. Affected: 1.0.0 to 1.11.0,
  only on those paths; no personal data (site-wide page text only). The REQ-ARCH-001 part of the sweep is not in this
  release.

### Tests

- `tests/Integration/WorkerBoundariesTest.php`: one booted kernel, services resetter never called; 500 HTTP requests
  through `http_kernel` (with a sub-request), 500 messages through a real Messenger `Worker` without
  `ResetServicesListener` (every 7th fails) and 500 console `Application` runs; before each unit another worker
  alternates the "notice" page between a version with a seed marker and a clean one; asserts each unit sees the stored
  version and memory grows less than 1 MiB after a 50-unit warm-up. Unit test of the subscriber (`reset()` called
  directly, main requests only).
- `symfony/messenger` added to `require-dev` (tests only).

### Documentation

- `docs/FRANKENPHP-WORKER-AUDIT.md` rewritten for 1.11.1: precise precondition, stateful services and how each is
  cleared, boundary events, worker tests, host rule for entity managers.

## [1.11.0] - 2026-11-11

### Added

- GDPR personal-data erasure and export of the acceptance records through UserKit: with
  `nowo-tech/user-kit-bundle` installed and `acceptance.enabled`, the eraser and the export section `legal_acceptances`
  register with `personal_data.enabled: true` (opt-in; `nowo_user_kit.personal_data.eraser` priority 150, before host
  identity erasers; `nowo_user_kit.personal_data.export_provider` priority 50). New `personal_data` node: `enabled`
  (default `false`) and
  `subject_resolver` (service implementing the new SPI `PersonalData\LegalPersonalDataSubjectResolverInterface`; the
  default returns the id of `acceptance.subject_resolver`).
- `LegalAcceptanceManager::isStorableSubjectId()`.

### Changed

- **Behaviour change:** none for existing hosts; the UserKit bridge is opt-in (`personal_data.enabled` defaults to
  `false`) because acceptance records may have to be kept as proof under GDPR Art. 17(3). Turning it on makes UserKit's
  account erasure delete the user's acceptance records; remove your own `legal_acceptances` export provider then
  (UserKit refuses duplicate export section keys).

- `LegalAcceptanceManagerInterface::exportFor()` / `eraseFor()` and the acceptance lookups match the subject id
  exactly (audit LQ "identifier columns"): a case / accent / trailing-space look-alike on a MySQL / MariaDB `_ci`
  collation is no longer exported, erased or counted as accepted. `eraseFor()` deletes by primary key in batches of
  500, runs in its own transaction when none is open (event after its commit; inside yours it still waits for your
  outermost commit) and returns `0` without a query for an id that can never be stored. `exportFor()` hydrates arrays
  (nothing kept in the identity map).

## [1.10.0] - 2026-11-11

Real `entity_manager` option, a versions port and ID-carrying events dispatched only after commit. See [UPGRADING](https://github.com/nowo-tech/LegalKitBundle/blob/v1.10.0/docs/UPGRADING.md#to-1100).

### Added

- **`doctrine.entity_manager`** (default `null`, unchanged behaviour): maps the bundle entities on that manager only
  (`DoctrineOrmMappingsPass` + `EntityManagerMappingPass`, also removing them from a default manager with
  `auto_mapping: true`), wires every bundle service that takes an entity manager to it and fails the build when the
  manager is missing or does not map the entities. The default manager is then never flushed by the bundle. The build
  also fails when the option is combined with the default `doctrine.blame: relation` (use `actor_id` or `none`), when
  it names the default manager (`doctrine.default_entity_manager`), or when that manager maps other classes too: it
  must be a manager that maps only the bundle entities.
  `OwnEntityManagerSubscriber` resets that manager when a failed write closed it (at the next request, console command
  or Messenger message) and clears it at the end of each, so a kept-alive worker without the services resetter
  recovers; it is wired only once the build has checked the manager is the bundle's own, so the host's managers are
  never reset nor cleared.
- `Versioning\LegalPageVersionsInterface` (public alias of `LegalPageVersions`) with the `LegalPageVersionView` DTO:
  `latestVersion()`, `publishVersion(..., bool $flush = true)` (`false` = persist only, the host flushes and calls
  `afterPublish()`), `afterPublish()`.
- `Event\LegalAcceptancesErasedEvent` (`subjectId`, `count`) from `eraseFor()`, after the commit;
  `nowo:legal-kit:seed` dispatches `LegalDocumentsImportedEvent` with the rows it stored.
- `Blame\LegalActorId`: pass `new LegalActorId('…')` as the `$actor` of `LegalDocumentPortabilityInterface::apply()`
  to write the actor-id columns without a user object.
- `Doctrine\AfterCommitEventDispatcher` + `AfterCommitMiddleware` (DBAL middleware on the bundle's connection only):
  events held until the outermost commit, dropped on rollback, and dispatched at the next point where DBAL reports no
  open transaction (never from inside the driver commit, so a listener's own write is not nested into the ending
  transaction): the next bundle event, `postFlush`, the end of the request / command / message, or
  `Doctrine\LegalPendingEventsInterface::dispatchPending()` (public alias). `kernel.reset` clears pending events.

### Changed

- `LegalAcceptanceManager::record()` writes the batch in one transaction of its own when none is open (all pages or
  none; before, each row was autocommitted), and inside a host transaction its `LegalAcceptedEvent`s now wait for the
  outermost commit (dropped on rollback) instead of being dispatched before it. The bundle wires the acceptance
  manager's `$dispatcher` to the after-commit dispatcher.
- Requires `doctrine/dbal ^4.0` (the after-commit middleware uses the DBAL 4 driver API). `doctrine/orm` 3 still
  allows DBAL 3, so hosts on DBAL 3 stay on 1.9.x: Composer will not offer 1.10.

### Deprecated

- `LegalPageVersions::latest()`, `publish()` and `afterCommit()` (entity-typed): use the `LegalPageVersionsInterface`
  methods. Removed in 2.0.
- Passing a user object as the `$actor` of `LegalDocumentPortabilityInterface::apply()`: pass a `LegalActorId`.
- `LegalDocumentResolverInterface::effective()` as a public API (takes the entity; bundle-internal in 2.0).

## [1.9.0] - 2026-11-10

Target: 1.9.0 (DDD / hexagonal P2 round). See [UPGRADING](UPGRADING.md#to-190).

### Added

- `LegalDocumentResolverInterface` (alias of `LegalDocumentResolver`) and `LegalDocumentPortabilityInterface`
  (public alias of `LegalDocumentPortability`): the published-text and import / export ports. Both classes stay
  `final` and implement them; the public page, admin, seed compare, acceptance manager, placeholder scanner and the
  doctor, verify-hash, export and import commands now type-hint the interfaces, so a host alias or decorator applies
  to them too. Neither port checks access (unchanged).

## [1.8.0] - 2026-11-09

Target: 1.8.0 (DDD / hexagonal adapter fixes, audit 2026-11-09). See [UPGRADING](UPGRADING.md#to-180).

### Added

- `LegalAcceptanceManagerInterface` (public alias of `LegalAcceptanceManager`): the acceptance port (`pendingFor`,
  `record`, `recordInTransaction`, `afterCommit`, `exportFor`, `eraseFor`). The re-acceptance gate and page depend on
  it, so a host decorator applies to them too.
- `LegalAcceptanceManager::recordInTransaction()` + `afterCommit(LegalAcceptanceBatch ...)`: record acceptances
  inside the host transaction (sign-up flows) and dispatch `LegalAcceptedEvent` only after the host commit; a
  rollback leaves no row and no event. New DTO `LegalAcceptanceBatch`.
- `LegalDocumentPortability::afterCommit($rows)`: dispatches `LegalDocumentsImportedEvent` after the host committed an
  `apply(..., flush: false)` (before, that path never dispatched the event, so no AuditKit action-log row either).
- `nowo_legal_kit.doctrine.blame: relation|actor_id|none` (default `relation`, unchanged): `actor_id` maps string
  columns `created_by` / `updated_by` filled from the new `LegalActorIdResolverInterface` port (default
  `SecurityLegalActorIdResolver`, works with security users that are no Doctrine entity); `none` drops the blame
  columns. Neither needs `AuditUserInterface` nor `resolve_target_entities`. `doctrine.accepted_user_classes`
  (default `[]` = any actor, one identity domain) limits the recorded actors to the listed classes (audit JX-L1);
  ids ≤ 0 and blank ids are never recorded. Without a signed-in user (CLI) the row keeps its values; a signed-in user
  that cannot be recorded writes null (`LegalActorIdResolverInterface::hasCurrentActor()`, JX-L4).
- Docs: USAGE section "Using it from a DDD / hexagonal application"; CONFIGURATION "Doctrine blame".

### Fixed

- `record()` / `recordInTransaction()` called inside an open transaction insert each row in a savepoint: a duplicate
  row (double submit) no longer aborts the caller's transaction on PostgreSQL.

## [1.7.0] - 2026-11-09

Target: 1.7.0 (MUX-150, mobile UX audit 2026-11-09). See [UPGRADING](UPGRADING.md#unreleased).

### Added

- Optional header on the public legal pages (`nowo_legal_kit.public.header`, off by default): the brand linked to
  the home page and a sign-in link, so a visitor who lands on a legal page has a way back besides the browser. The
  brand is the brand provider's name (spec 220, `LegalBrand`), else `brand_name`. With `logo: true` (the default)
  the provider's light logo prints as an `<img src>` (alt = the brand name); the URL is checked with
  `BrandAsset::isSafeUrl()` again and escaped, and is never inlined. `home` (default `/`) and `sign_in` (default
  none) take a route name, a root-relative path or an `http(s)://` URL; any other scheme (`javascript:`, `data:`…),
  protocol-relative URLs, quotes, angle brackets, backslashes and whitespace fail the configuration. An unknown route
  is logged and its link left out. No sign-in link for a signed-in user; that variant is always `Cache-Control:
  private`, also with `public.cache.shared_max_age` and no session, so a shared cache never serves it to guests.
  With the header off the output is byte-identical to 1.6. `public.header: true` is a shorthand.
- `Header\LegalPublicHeader`, the `legal_header` variable of `public/page.html.twig`, the partial
  `public/_header.html.twig` (printed in `nowo_ui_page_header`, before the layout's own page header), the classes
  `nowo-legal-header*`, the token `--nowo-legal-header-logo-height` and the translations `header.home`,
  `header.sign_in`, `header.account` (7 locales).

## [1.6.0] - 2026-11-09

Target: 1.6.0 (spec 220 S5). See [UPGRADING](UPGRADING.md#unreleased).

### Added

- `%brand%` from the brand contract: when the app has a `nowo-tech/brand-contracts` `BrandProviderInterface` service
  (for example InstanceSettings 1.5 with `brand.enabled: true`), the token is the brand name. `brand_name` stays the
  fallback without a provider, when the provider fails and with `brand: off`.
- `nowo_legal_kit.brand` (`auto` default, or `off`; also `{mode: …}`).
- `nowo:legal-kit:verify-acceptance-hash --brand-name=<name>` (repeatable): also checks the text rendered with a past
  `%brand%` name, for acceptances recorded before a brand rename (audit IW-L1). `LegalTokenContext::$brandName` and
  the optional `$brandName` argument of `LegalDocumentResolver::resolve()` carry it.
- `nowo-tech/brand-contracts` in `suggest` (optional; `conflict` below 1.0 and from 2.0).

### Changed

- With a brand provider, the public page is validated by an `ETag` (`"<brand version>-<body hash>"`) instead of
  `Last-Modified`, so a renamed brand is never answered with a 304 of the old text. Without a provider the headers do
  not change.

### Security

- The brand name is plain text: escaped in the body by the token renderer and auto-escaped in titles. A failing provider
  is logged (warning, or error for a PHP `Error`) and never reaches the page. No brand image is read, inlined or linked.
  Audit: Appendix IW Pass-Low; the IW-L1 follow-up (`--brand-name`) is re-verification pending.

## [1.5.0] - 2026-11-06

### Added

- `sanitizer.heading_anchors` (default empty): an allowlist of anchors; an `h1`–`h4` or `section` with the class
  `legal-anchor--<anchor>` gets `id="<anchor>"`, first occurrence only (`h5`, `h6` if `allowed_elements` adds them with
  `class`). Every input `id` is still dropped.
- `@NowoLegalKitBundle/acceptance/compact.html.twig`: the re-acceptance page as one card that fits a phone, opt-in
  through `acceptance.template`. The default page does not change.
- `public.prose_class` (default null): extra classes of the public article, and `nowo-legal-doc--typography` with the
  tokens `--nowo-legal-doc-h1-size`, `-h2-size`, `-list-indent` and `-gap`. Nothing applies without the class.
- `nowo:legal-kit:verify-acceptance-hash <slug> <locale> <hash>` (with `acceptance.enabled`): compares a recorded
  `content_hash` with the current text, with and without the anchor ids. Read-only.

### Changed

- Snapshots and stored `seed_hash` values also match when the only difference is the anchor ids, so turning
  `sanitizer.heading_anchors` on does not publish a new version of unchanged text.
- `sanitizer.allowed_elements` refuses an invalid attribute name at container build.
- A page path with a trailing newline is refused at container build.

### Security

- `sanitizer.heading_anchors` is the only way an `id` reaches sanitised output. See
  [SECURITY](SECURITY.md#threat-model-and-mitigations). Audited: Appendix HB, Pass (good) / Low, re-verified at `2b0c525`.
  Read [UPGRADING](UPGRADING.md#to-150) before turning it on for text that already carries the classes (legal evidence).
- `xmlns` and `xmlns:*` attributes no longer survive the allowlist on the libxml parser (inert, values stayed escaped).
- A body with an estimated element nesting above 512 is refused, which stops the plain cases of very deep text crashing
  PHP 8.4 on the HTML5 parser. It is an estimate: purpose-built text from an administrator or a seed can still crash
  PHP 8.4.
- A stored row or seed with no text left after the sanitiser is no longer a blank page that users could accept: the page
  answers 404, an error is logged, nobody is asked to accept it, and `nowo:legal-kit:doctor` reports it.
- A seed snapshot entry with no declared hash, or no text left after the sanitiser, counts as unknown.

## [1.4.1] - 2026-11-05

Patch release. See [UPGRADING](UPGRADING.md#to-141).

### Security

- **Re-acceptance target: dot segments refused (SEC-LEGAL-TARGET-DOTSEG).** `RelativeTargetValidator` now refuses
  `.` / `..` segments (also `%2e` / `%2E`-encoded, either case), `//` anywhere in the path, `%5c` backslashes and
  encoded control characters, checking the path raw and once percent-decoded. Browsers normalise `/..//evil.example`
  to `//evil.example`; such targets are refused (fallback to `acceptance.default_target` or `/`), never normalised.
  The encoded form of the re-acceptance page is refused too. One unit case per form.
- README: the re-acceptance gate redirects HTML navigations only (XHR / `fetch` / JSON / Turbo pass unless
  `acceptance.non_html: deny`); it is a UX gate, not an access control (SEC-LEGAL-GATE-NONHTML).

## [1.4.0] - 2026-11-04

### Added

- **Versions and seed upgrades (opt-in, `versioning.enabled`).** Stored copies record the seed they started from
  (`legal_document.seed_revision` / `seed_hash`, mapped only when enabled); a version per page
  (`legal_page_version`); `seed.revision` (default `seed.date`) and `seed.snapshots_dir`.
  - `nowo:legal-kit:snapshot-seed` freezes the current built-in texts (`legalkit-seed-snapshot-v1`: manifest + one
    sanitized body per page and locale; documented so hosts on older versions can produce it).
  - `nowo:legal-kit:upgrade-seed [--from] [--dry-run] [--new-version|--requires-acceptance] [--fail-on-outdated]`
    replaces copies that still equal their base, flags edited ones, publishes one version per changed page; one
    transaction, write-locked rows, idempotent. A copy whose base is unknown is never overwritten.
  - Seed hash `legalkit-seed-v1`: sanitized body with tokens kept, links to LegalKit pages canonicalised (a snapshot
    taken under one default locale matches copies stored under another), whitespace / NBSP collapsed.
  - Admin: "Built-in text changed" badge, compare page (text diff, side by side, built-in changes from the snapshot),
    "Keep my text" (POST + CSRF) and "Use the new text"; the editor asks for *minor correction* or *new version*
    (no preselection where users accept), "users must accept this version" and a per-locale change summary;
    optimistic guard; `LegalVersionPublisherCheckerInterface` (`versioning.publisher_checker`).
  - Twig `nowo_legal_kit_outdated_count()` / `nowo_legal_kit_outdated()`; the public page shows "Version N".
- **Re-acceptance (opt-in, `acceptance.enabled` / `acceptance.enforce`).** `pages.<slug>.acceptance`
  (`accept` for terms, `acknowledge` for privacy, `none`); `legal_acceptance` records (subject, page, version, locale,
  kind, content hash, time; no IP or user agent); the page `<routing.path_prefix>/accept` (accept checkbox for terms,
  statement for privacy, CSRF, stale-offer guard, session-stored relative target, sign-out link); the request gate
  (main GET/HEAD HTML navigations with a session only; built-in and configured exemptions,
  `LegalAcceptanceExemptionInterface`; `non_html: pass|deny`; fails open; satisfied state cached in the session).
  Host contract `LegalAcceptanceSubjectResolverInterface` (required); `LegalAcceptanceManager::pendingFor()`,
  `record()`, `exportFor()`, `eraseFor()`.
- Events `LegalVersionPublishedEvent`, `LegalDocumentRebasedEvent`, `LegalSeedUpgradedEvent`, `LegalAcceptedEvent`;
  AuditKit actions `legal_document.version_published|rebased|seed_upgraded` (and `accepted` with
  `acceptance.action_log: true`).
- Translations of every new string in en, es, de, fr, it, nl, pt (domains `NowoLegalKitBundle` and `validators`).
- Security audit (REQ-SEC-004, appendix EM) fixes before the first release: the requirements cache is deleted again and
  `LegalVersionPublishedEvent` dispatched after the publishing transaction commits; "Use the new text" never changes
  the stored row on GET; the version guard runs inside the save transaction and publishes base + 1; `snapshot-seed
  --force` refuses a symlinked revision; a `|raw` lint and test over the templates; the re-acceptance page reads the
  fingerprint before the pending pages; host exemption voters fail open; summaries of accepted versions are frozen;
  `action_log` documents the AuditKit IP.

### Changed

- `symfony/clock` and `psr/clock` are runtime dependencies (version and acceptance timestamps).
- `LegalDocumentSavedEvent`, `ResolvedLegalDocument`, `LegalPage`, `LegalDocumentResolver` and the admin controller
  get appended optional arguments (BC). `TablePrefixListener` also prefixes the new tables.

## [1.3.2] - 2026-11-04

### Security

- **URL verdict independent of the libxml version:** `UrlPolicy` now judges an `href` / `src` both as parsed and after
  decoding the HTML character references left in it (up to four steps; a value still changing is refused). libxml
  2.14+ decodes HTML5 named entities such as `&colon;` while 2.9 kept them as text, so on the PHP 8.3 fallback parser
  `javascript&colon;alert(1)` used to be kept as an inert relative link on older libxml and dropped on newer; it is now
  dropped everywhere, as are double-encoded forms (`javascript&amp;colon;`, `&amp;#58;`) on both parsers. Query
  strings with `&amp;` are unchanged. New corpus cases.

## [1.3.1] - 2026-10-30

Bundle routes are opt-in again: controllers are no longer autoconfigured, so a host's routing.controllers import does not expose them (REQ-SF-004 rule 7). See [UPGRADING](UPGRADING.md#to-131).

### Fixed

- **Admin routes registered without the route import:** on Symfony >= 7.3 the `#[Route]` attributes (plus
  `#[AsController]`) on the autoconfigured `LegalDocumentAdminController` gave it the `routing.controller` tag, so the
  host's default `controllers: { resource: routing.controllers }` registered `nowo_legal_kit_admin_index`,
  `nowo_legal_kit_admin_edit` and `nowo_legal_kit_admin_reset` even when the host never imported the
  `nowo_legal_kit` route type, and regardless of `web_ui.enabled` (access was still enforced by
  `AdminAccessSubscriber`). `LegalDocumentAdminController` and `LegalPageController` are no longer autoconfigured
  and no longer carry `#[AsController]` (explicit `controller.service_arguments` tag); the routes exist only through
  the documented import (REQ-SF-004 rule 7). Regression test with a kernel that only loads `routing.controllers`.

## [1.3.0] - 2026-10-28

Security: allow_unauthenticated is refused in production (prod or non-debug kernels). See [UPGRADING](UPGRADING.md#to-130).

### Security

- **`allow_unauthenticated` refused in production.** The switch opens the legal documents admin to anonymous users; the
  container now refuses to compile with it in the `prod` environment or in any non-debug kernel outside `test*`
  environments (as ContactFormBundle).

## [1.2.0] - 2026-10-28

Security: admin CSRF fails closed; the opt-in shared cache skips visitors with a session. See [UPGRADING](UPGRADING.md#to-120).

### Security

- **Admin CSRF fails closed.** With the admin UI enabled the container refuses to compile without
  `security.csrf.token_manager` + `form.type_extension.csrf`, or with `framework.form.csrf_protection: false`
  (`SecurityPass`): save / restore would otherwise accept cross-site posts.
- **Opt-in shared cache never stores a personalised page.** With `public.cache.shared_max_age`, a page was made
  `public` and Symfony's session auto-private was suppressed even for visitors with a session (layout flashes, user
  menu, logout CSRF token). Visitors that send a session cookie now get a `private` response.

### Changed

- **Developer tooling (REQ-CS-001):** `make validate-phpdoc` is read-only and now part of `make release-check`: it fails when a class or public method in `src/` has no PHPDoc block (the former `@return` check asked for tags that `cs-fix` (`no_superfluous_phpdoc_tags`) removes; `make fix-phpdoc` is gone). Added the 22 missing docblocks.

## [1.1.1] - 2026-10-22

Wave-2 REQ compliance: logged import and seed commands, pinned CI matrix, demo release-check refreshes the bundle. See [UPGRADING](UPGRADING.md#to-111).

### Changed

- `nowo:legal-kit:import` and `nowo:legal-kit:seed` log their start / outcome with counts only through the autowired PSR-3 logger; runtime dependency `psr/log` (REQ-OBS-001).
- CI: Symfony 8.0 cell dropped (end of maintenance, advisories) and every `symfony/*` package pinned to the cell minor (REQ-SF-002).
- Demo `release-check` refreshes the bundle (`update-bundle`) before its tests (REQ-DEMO-007).
- Docs: why the seed uses its own `NowoLegalKitSeed` domain (REQ-I18N-003).
- `.scripts/check-no-cursor-coauthor.sh` accepts git worktrees (REQ-GIT-001).

## [1.1.0] - 2026-10-20

Render-time sanitising of the legal body with the HTML5 parser (REQ-PBK-009, Twig filter nowo_legal_kit_sanitize_html) and translated cookie category labels with an override block. See [UPGRADING](UPGRADING.md#to-110).

### Added

- Twig filter `nowo_legal_kit_sanitize_html` (safe HTML through `LegalHtmlSanitizerInterface`); the public page prints
  the body with it instead of a bare `|raw`.
- Block `nowo_legal_kit_cookie_category_label` in `_cookie_inventory.html.twig` (variables `cookie`,
  `category_label`) so hosts override only the category label.
- `NowoLegalKitBundle` translations `cookies.category.<key>` for the CookieConsent categories (`required`,
  `functionality`, `preferences`, `analytics`, `marketing`, `tracking`) in en, es, de, nl, fr, it, pt.

### Changed

- `DomAllowlistSanitizer` parses with the HTML5 algorithm (`Dom\HTMLDocument` fragment parsing, HTML5 serialiser) on
  PHP 8.4+, so the allowlist sees what the browser sees (REQ-PBK-009); foreign SVG / MathML content is removed. PHP
  8.3 keeps libxml's parser. New constructor argument `html5` (null: automatic). Empty attributes are now written as
  `attr=""` on PHP 8.4+.
- `.php-cs-fixer.dist.php`: `new ParallelConfig(2)` instead of `ParallelConfigFactory::detect()` (REQ-CS-001).

### Fixed

- The cookie inventory table (`%cookie_inventory%`) printed the raw CookieConsent category key (`required`,
  `analytics`…) instead of a translated label; unknown keys still print as they are.

### Security

- Defence in depth for stored legal HTML (REQ-PBK-009): the body is sanitised again at render time in the template
  (on top of the resolver pass), so markup written by SQL, restores or a custom resolver never reaches the page
  unsanitised. Corpus extended with HTML5 named entities (`java&colon;script:`), SVG animation handlers, style
  injection and raw-text elements.

## [1.0.1] - 2026-10-18

### Fixed

- Test suite on Symfony 7.4: the test kernel registers a PSR-20 `clock` service when FrameworkBundle does not (7.4
  only registers it when `symfony/clock` is a root requirement; AuditKit autowires it). No change in the bundle code;
  the GitHub CI matrix (PHP 8.3–8.5 × Symfony 7.4 / 8.0 / 8.1 / 8.2) is green.

## [1.0.0] - 2026-10-18

First release: the legal pages feature extracted from Beacon (spec 155) and the five applications that copied it.

### Added

- Page catalogue (`pages`: notice, privacy, terms, cookies + extra slugs; path, enabled, nav, seed template) and
  locales from a list or a parameter, default locale first.
- Route loader `type: nowo_legal_kit`: `legal_<slug>` (`/{_locale}/legal/<path>`), `unprefixed` style with
  `legal_<slug>_unlocalized` twins and 301 from `/{default}/…`, `prefixed` style with a 302 bare redirect.
- Entity `LegalDocument` mapping the existing `legal_document` table (AuditKit `TimestampableTrait` +
  `BlameableTrait`, explicit index names), repository, `doctrine.table_prefix` listener (tables and index names).
- Resolution stored row → seed → `seed.fallback_locale`, `_content_locale` request attribute, `Cache-Control: private`
  (shared cache opt-in), `Last-Modified`.
- Generic GDPR / LSSI seed (`NowoLegalKitSeed`) in en, es, de, nl, fr, it, pt; `TwigSeedProvider`;
  `LegalSeedProviderInterface`; `seed.materialize` + `nowo:legal-kit:seed --missing-only`.
- Tokens at render time (`LegalTokenResolverInterface`): `%brand%`, `%last_updated%`, `%cookie_inventory%`.
- DOM allowlist sanitiser (podologiapriego-web allowlist + `code`, `pre`, `mark`, `sup`, `sub`), URL policy,
  optional CKEditor 5 strict first pass and OutboundUrlGuard; applied on every write and render; XSS corpus tests.
- Admin pages on the UiKit 2.4 page contract: page × locale matrix, editor with locale tabs (CKEditor 5 or textarea,
  FormKit profile `legal_kit`), restore through the confirm contract (POST + CSRF); REQ-UI-002 security keys;
  deprecated `admin_legal_*` route aliases.
- Public page (unique page on the guest layout), cross navigation, footer partial with "Manage cookies".
- Placeholder gate: `LegalPlaceholderScanner`, `nowo:legal-kit:check-placeholders` (table / JSON, exit codes), Ops
  banner partial, `nowo_legal_kit_placeholder_hits()`.
- Portability: `LegalDocumentPortability` (export / normalize / apply without implicit flush),
  `nowo:legal-kit:adapt-seed`, `nowo:legal-kit:export`, `nowo:legal-kit:import`; legacy aliases
  `app:legal:check-placeholders` and `app:ops-seed:adapt-legal`.
- Integrations: CookieConsent (legal routes prepended to `disabled_routes` / `render_routes`, `privacy_route`
  fallback with CookieConsent 1.17+), SeoKit (head bridge + sitemap provider), AuditKit action log,
  `nowo:legal-kit:doctor`.
- Events `LegalPageRenderEvent`, `LegalDocumentSavedEvent`, `LegalDocumentRestoredEvent`,
  `LegalDocumentsImportedEvent`.
- Demo `demo/symfony8` (FrankenPHP, MySQL 8.4, CookieConsent, CKEditor 5), Playwright e2e and WebP screenshots;
  schema adoption tests (SQLite in the bundle, MySQL with Beacon's DDL in the demo); Spec Kit baseline
  `specs/001-baseline`.
