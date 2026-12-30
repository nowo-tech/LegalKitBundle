# Upgrading

This guide lists the changes integrators must apply when upgrading between versions.

## Table of contents

- [Unreleased](#unreleased)
- [To 1.16.1](#to-1161)
- [To 1.16.0](#to-1160)
  - [Runtime settings (REQ-RUNTIME-004, 1.16)](#runtime-settings-req-runtime-004-116)
- [To 1.15.4](#to-1154)
- [To 1.15.3](#to-1153)
- [To 1.15.2](#to-1152)
- [To 1.15.1](#to-1151)
- [To 1.15.0](#to-1150)
- [To 1.14.0](#to-1140)
  - [Acceptances recorded against a stale version (1.4.0 to 1.13.2)](#acceptances-recorded-against-a-stale-version-140-to-1132)
- [To 1.13.2](#to-1132)
- [To 1.13.1](#to-1131)
- [To 1.13.0](#to-1130)
  - [Cookies in the request context (opt-in)](#cookies-in-the-request-context-opt-in)
- [To 1.12.0](#to-1120)
- [To 1.11.1](#to-1111)
- [To 1.11.0](#to-1110)
- [To 1.10.0](#to-1100)
- [To 1.9.0](#to-190)
- [To 1.8.0](#to-180)
- [To 1.8.0](#to-180-1)
- [To 1.7.0](#to-170)
- [To 1.6.0](#to-160)
- [To 1.5.0](#to-150)
- [To 1.4.1](#to-141)
- [To 1.4.0](#to-140)
  - [Versions and re-acceptance](#versions-and-re-acceptance)
- [To 1.3.2](#to-132)
- [To 1.3.1](#to-131)
- [To 1.3.0](#to-130)
- [To 1.2.0](#to-120)
- [To 1.1.1](#to-111)
- [To 1.1.0](#to-110)
- [1.0.1 (2026-10-18)](#101-2026-10-18)
- [1.0.0 (2026-10-18)](#100-2026-10-18)
  - [From a legal copy (`src/Shared/Legal`)](#from-a-legal-copy-srcsharedlegal)
  - [Template contract (1.0)](#template-contract-10)
  - [Deprecations (removed in 2.0)](#deprecations-removed-in-20)

## Unreleased

## To 1.16.1

From **1.16.0**:

```bash
composer update nowo-tech/legal-kit-bundle
```

With `public.cache.max_age: 0` (the default) a `cache_max_age` stored in Instance Settings no longer adds `max-age`; set
the configured value above 0 to allow a stored one (it can then only shorten or zero it). No other change.

## To 1.16.0

From **1.15.4**:

```bash
composer update nowo-tech/legal-kit-bundle
```

### Runtime settings (REQ-RUNTIME-004, 1.16)

Nothing is required: without any change `public.cache.max_age` and `public.cache.shared_max_age` come from the
configuration as in 1.15.

To serve them from the database, install `nowo-tech/instance-settings-bundle` `^1.25` and set:

```yaml
nowo_legal_kit:
    runtime_settings:
        source: instance_settings
```

The `legal_kit` section then holds `cache_max_age` and `cache_shared_max_age`; a field left empty keeps the configured
value. The stored shared lifetime applies only while the configured `public.cache.shared_max_age` is above 0: keep it
at 0 when your layout must never be stored by a shared cache. To use your own store, alias
`Nowo\LegalKitBundle\Settings\LegalKitConfigProviderInterface` to your service. A configured lifetime above 31536000
seconds (one year) is now clamped to that value. See [CONFIGURATION](CONFIGURATION.md#runtime-settings-req-runtime-004).

## To 1.15.4

From **1.15.3**:

```bash
composer update nowo-tech/legal-kit-bundle
```

If your host mapping still sets the ORM mapping `alias` option (deprecated since DoctrineBundle 3.4), remove it: hosts using the `Xxx:` short alias must use FQCNs. The bundle's own mappings carry no `alias`.

## To 1.15.3

From **1.15.2**:

```bash
composer update nowo-tech/legal-kit-bundle
```

## To 1.15.2

From **1.15.1**:

```bash
composer update nowo-tech/legal-kit-bundle
```

## To 1.15.1

From **1.15.0**:

```bash
composer update nowo-tech/legal-kit-bundle
```

## To 1.15.0

From **1.14.0**:

```bash
composer update nowo-tech/legal-kit-bundle
```

```bash
composer update nowo-tech/legal-kit-bundle
```

- **No schema change, no new option.** The editor form gets a hidden `base_token` field (a hash of the stored title and
  body) in every mode, and the save refuses a stale form: the admin sees "changed meanwhile" and nothing is overwritten.
  Before, with `versioning.enabled: false`, the last save won.
- A form rendered before the upgrade has no token: its first submit after the deploy is refused once with "changed
  meanwhile" (reload the page and save again).
- If you override `@NowoLegalKitBundle/admin/edit.html.twig` and render the fields one by one, render the whole form (or
  `base_token`), otherwise every save of that page is refused.
- Two admins creating the same page text at once: the loser now sees "changed meanwhile" (before, the admin answered 409
  `LEGAL_KIT_DUPLICATE_KEY`).

## To 1.14.0

From **1.13.2**:

```bash
composer update nowo-tech/legal-kit-bundle
```

From **1.13.x** (minor, REQ-RUNTIME-003):

```bash
composer update nowo-tech/legal-kit-bundle -W
```

- **New dependencies:** nowo-tech/transaction-doctrine ^1.6 and nowo-tech/transaction-contract ^1.0 (pulled in by
  Composer; registering `NowoTransactionDoctrineBundle` is optional).
- **Lock conflicts answer 409, not 500.** On the bundle's routes, a deadlock, lock wait timeout or serialization
  failure now answers 409 with `X-Conflict-Code: CONFLICT_001` + `Retry-After` (nothing committed) or `CONFLICT_002`
  without `Retry-After` (part committed). To keep a "try later" status, set
  `nowo_legal_kit.conflict_response.status: 503`. The host's own routes are unchanged.
- **Commit tracking.** By default the bundle registers transaction-doctrine's `CommitTrackingMiddleware` on the
  bundle's connection only (`doctrine.connection`, else the connection of `doctrine.entity_manager`, else of the
  default manager: in a zero-config install that is your default connection, which the bundle shares). It counts
  commits for `CONFLICT_002` and changes nothing else (the bundle requires DBAL 4, where `Connection::commit()`
  returns `void`). Use `conflict_response.commit_tracking: off` to register nothing, or `all` for every connection.
  With transaction-doctrine's `commit_detection` on, its ledger is reused and the bundle adds no middleware.
- **`record()` / `recordInTransaction()` may throw `StaleLegalOfferException`** when an offered page is no longer at
  the offered version (read from the database inside the batch's transaction). Nothing is recorded, and the bundle
  drops the cached map; call `pendingFor()` again and show the new offer. The bundle's re-acceptance page does this
  itself. Implementations of `LegalAcceptanceManagerInterface` keep their signatures.
- **Several servers:** set `acceptance.cache_pool` to a pool the servers share (see
  [CONCURRENCY.md](CONCURRENCY.md#host-options)).

### Acceptances recorded against a stale version (1.4.0 to 1.13.2)

Security advisory (Low). From 1.4.0 to 1.13.2, an acceptance could be recorded with **version N** and the
`content_hash` of the text of a **newer version**, when the cached requirements map was stale: between a publication's
commit and its cache delete, after a failed cache delete, or, most often, on another server of a deployment whose
`acceptance.cache_pool` is per server (the default `cache.app` filesystem pool), for up to one hour after a
publication. The hash still identifies the text that was shown; the version label is wrong. 1.14.0 refuses such an
offer.

**Detection.** Candidates are acceptances recorded after a newer version of the same page was published (add your
`doctrine.table_prefix` to both table names):

```sql
SELECT a.id, a.subject_id, a.slug, a.version, a.locale, a.content_hash, a.accepted_at,
       v.version AS newer_version, v.published_at
FROM legal_acceptance a
JOIN legal_page_version v
  ON v.slug = a.slug AND v.version > a.version AND v.published_at <= a.accepted_at
ORDER BY a.accepted_at;
```

Confirm a candidate by comparing its `content_hash` with the hashes recorded for the newer version in the same locale
(`SELECT DISTINCT content_hash FROM legal_acceptance WHERE slug = :slug AND version = :newer_version AND locale = :locale`):
a match means the row carries the newer text under the older version number. A candidate whose hash matches the other
rows of its own version is an ordinary acceptance of an offer read just before the publication.

**Remediation.**

- Keep the rows: they are evidence of what was shown (the hash) and when.
- Where the exact version matters legally, ask the affected subjects to accept again: for example publish a new version
  that requires acceptance, or handle it in your application for those subject ids.
- **Multi-server deployments:** set `acceptance.cache_pool` to a shared pool (Redis, database), then clear that pool once
  after upgrading (`bin/console cache:pool:clear <pool>`).

## To 1.13.2

From **1.13.1**:

```bash
composer update nowo-tech/legal-kit-bundle
```

## To 1.13.1

From **1.13.0**:

```bash
composer update nowo-tech/legal-kit-bundle
```

## To 1.13.0

From **1.12.0**:

```bash
composer update nowo-tech/legal-kit-bundle
```

Target **1.13.0**, from **1.12.0**:

```bash
composer update nowo-tech/legal-kit-bundle
```

Nothing to change: the new `acceptance.context_cookies` allowlist defaults to `[]`, and the `LegalRequestContext`
given to exemption voters is then exactly the 1.12 one (no cookies).

### Cookies in the request context (opt-in)

A voter migrating from the deprecated `LegalAcceptanceExemptionInterface::isExempt(Request)` that read a cookie names
it and reads it with `LegalRequestContext::cookie()`. Cookie values are set by the client; never grant an exemption because of a cookie outside test environments; use cookies only to make the gate stricter. Keep both under `when@test`:

```yaml
# config/packages/nowo_legal_kit.yaml — test environment only
when@test:
    nowo_legal_kit:
        acceptance:
            context_cookies: ['app_e2e_legal_gate']

# config/services.yaml — the voter exists only in the test container
when@test:
    services:
        App\Tests\Support\Legal\LegalGateOptIn:
            autoconfigure: true
```

```php
final class LegalGateOptIn implements LegalAcceptanceRequestExemptionInterface
{
    public function isExemptRequest(LegalRequestContext $request): bool
    {
        return '1' !== $request->cookie('app_e2e_legal_gate');
    }
}
```

The session cookie is never copied, even when listed. `REMEMBERME`, `PHPSESSID` and every firewall's remember-me
cookie fail the container build; never list any other authentication cookie: a voter must not depend on a
credential. The values never appear in a dump, `var_export()`, `(array)` cast,
`json_encode()` or `serialize()` of the context.

## To 1.12.0

From **1.11.1**:

```bash
composer update nowo-tech/legal-kit-bundle
```

Next minor: 1.12.0. From **1.11.x**:

```bash
composer update nowo-tech/legal-kit-bundle
```

No schema change, no data move: the tables, columns and mapping stay where they are.

1. **The bundle writes through a private entity manager** when `doctrine.entity_manager` is not set (the zero-config
   path). Nothing to configure. What changes for your code:
   - A bundle call never flushes your pending changes any more. If your code relied on the bundle's flush to write
     **your own** entities (for example a `publishVersion()` or an import used as the flush of your unit of work),
     flush your manager yourself.
   - Change the legal entities through the bundle (`LegalDocumentRepository::save()`, the ports). A `LegalDocument`
     loaded through the bundle's repository, or through `$yourEntityManager->getRepository(LegalDocument::class)`
     (same service), belongs to the private manager: `$yourEntityManager->flush()` does not write a change made to it.
   - `publishVersion(..., flush: false)`, `apply(..., flush: false)` / `import()` and `save(..., flush: false)` write the
     bundle's rows at once (inside your transaction when one is open; your rollback undoes them). Keep calling
     `afterPublish()` / `afterCommit()` after your commit for the events. Without an open transaction the row is
     committed at once; wrap the call and your own writes in `$connection->transactional()` to stay atomic with them.
   - `LegalDocument::getCreatedBy()` / `getUpdatedBy()` (and the same on `LegalPageVersion`, blame `relation`) return a
     reference (proxy) of the bundle's private manager, not the object your manager holds: compare users by id, not
     with `===`, and do not flush your manager expecting a change made through it to be written.
   - The private manager mirrors the SQL filters enabled on your manager (and their parameters) on every call, so a
     tenant or soft-delete filter applies to the bundle's reads as before. It also shares your manager's event
     manager: your Doctrine listeners see the bundle's flushes, as they did when the bundle used your manager.
   - Escape hatch: `nowo_legal_kit.doctrine.private_entity_manager: false` restores the 1.11 behaviour. Deprecated,
     removed in 2.0.
2. **Optional `doctrine.connection`** (DDD hosts): put the private manager on another DBAL connection (actor-id or no
   blame). Existing tables are not moved: create them on that connection yourself, and copy the rows if you switch an
   existing installation. Acceptances (`record()`, `recordInTransaction()`) then run on that connection: they are no
   longer atomic with a transaction you open on your default connection (for example "create account + accept terms").
   Keep the default connection when that atomicity matters.
3. **Deprecations** (removed in 2.0):
   - `LegalAcceptanceSubjectResolverInterface::resolve(UserInterface)` → implement
     `LegalSubjectIdResolverInterface::subjectIdFor(LegalSubjectUser $user)`; read `$user->principal` (your user object)
     or `$user->identifier`. `acceptance.subject_resolver` accepts both; the new form wins when a service implements
     both.
   - `LegalAcceptanceExemptionInterface::isExempt(Request)` → implement
     `LegalAcceptanceRequestExemptionInterface::isExemptRequest(LegalRequestContext $request)` (autoconfigured; read
     `$request->route`, `$request->path`, `$request->method`, ...).
   - `doctrine.private_entity_manager` (the option itself: setting it triggers a deprecation; remove it).
   - A deprecation is triggered at container build for an `acceptance.subject_resolver` that implements only
     `LegalAcceptanceSubjectResolverInterface` and for each exemption voter that implements only
     `LegalAcceptanceExemptionInterface`.
   - `LegalSubjectUser::$principal` is typed `object` on purpose (no security type in the port): check it against your
     own user class with `instanceof`, or ignore it and resolve from `$identifier`.
   - A user object as the import `$actor` (since 1.10): use `LegalDocumentImportInterface::import($rows, new
     LegalActorId($id))`; 2.0 types `apply()`'s `$actor` as `?LegalActorId`.

## To 1.11.1

From **1.11.0**:

```bash
composer update nowo-tech/legal-kit-bundle
```

Next patch: 1.11.1. No configuration change.

- The placeholder scanner memo is now also forgotten at the start of each main request, at `kernel.terminate`, at
  every Messenger message boundary and when a console command starts and terminates. Inside one unit of work nothing
  changes: after editing a page in the same request or command, call `LegalPlaceholderScanner::reset()` as before.
- Hosts that disable or bypass the services resetter must also clear their own entity managers at every boundary
  (see `docs/FRANKENPHP-WORKER-AUDIT.md`, "Host rule").

## To 1.11.0

From **1.10.0**:

```bash
composer update nowo-tech/legal-kit-bundle
```

Nothing to change by default. The new UserKit bridge (`legal_acceptances` personal-data eraser and export section) is
opt-in: `nowo_legal_kit.personal_data.enabled: true` (with `nowo-tech/user-kit-bundle` installed and
`acceptance.enabled: true`) makes UserKit's erasure delete the user's acceptance records and its export include them.
Leave it off if you must keep acceptance records as proof (GDPR Art. 17(3)). When you turn it on, remove your own
`legal_acceptances` export provider in the same upgrade: UserKit's exporter throws a `LogicException` on two sections
with the same key, so the whole export would fail (two erasers with the same key both run; the second finds nothing).
`exportFor()` / `eraseFor()` now match
the subject id exactly: on MySQL / MariaDB a look-alike id (other case, accents, trailing spaces) is no longer
included.

## To 1.10.0

Target **1.10.0**, from **1.9.0**:

```bash
composer update nowo-tech/legal-kit-bundle
```

No configuration change for a standard application.

1. **`record()` inside your transaction.** The `LegalAcceptedEvent`s now arrive after your outermost commit (none
   after a rollback) instead of before it: at the next point where the connection has no open transaction (the end of
   the request at the latest); call `LegalPendingEventsInterface::dispatchPending()` after your commit to get them at
   once. Outside a transaction `record()` writes all pages in one transaction (all or
   none). A listener that needed to run inside your transaction must move its work after the commit.
2. **`eraseFor()`** now dispatches `LegalAcceptancesErasedEvent`; `nowo:legal-kit:seed` dispatches
   `LegalDocumentsImportedEvent`. Listeners of the import event see seed runs too.
3. **Optional `doctrine.entity_manager`.** Set it to give the bundle its own entity manager (literal name, configured
   under `doctrine.orm.entity_managers`, with `doctrine.blame: actor_id` or `none`: the build fails with the default
   `relation`). It must be a separate manager that maps only the bundle entities: the build refuses your default
   manager and a manager that maps other classes too. The bundle recovers that manager after a failed write at the next
   request, command or message, and clears it at the end of each. If you mapped the bundle entities
   by hand on a second manager, you may drop that mapping and set the option instead.
4. **Deprecations** (removed in 2.0): `LegalPageVersions::latest()` / `publish()` / `afterCommit()` → inject
   `LegalPageVersionsInterface` and use `latestVersion()` / `publishVersion()` / `afterPublish()`; a user object as the
   import `$actor` → `new LegalActorId($id)`; `LegalDocumentResolverInterface::effective()` as a public API.
5. **`doctrine/dbal ^4.0`** is now required. Hosts on DBAL 3 stay on 1.9.x (Composer will not offer 1.10); upgrade
   DBAL to 4 first.

## To 1.9.0

From **1.8.x**: nothing to change. The services, their ids and behaviour are unchanged.

Optional, for DDD / hexagonal hosts ([USAGE](USAGE.md#using-it-from-a-ddd--hexagonal-application)): type-hint
`LegalDocumentResolverInterface` instead of `LegalDocumentResolver` and `LegalDocumentPortabilityInterface` instead of
`LegalDocumentPortability`. To replace or decorate one, alias the interface to your service: the bundle's own
controllers and commands then use it as well (they type-hint the interfaces since 1.9). Code that type-hints the
classes keeps getting the bundle's classes.

## To 1.8.0

From **1.7.0**:

```bash
composer update nowo-tech/legal-kit-bundle
```

## To 1.8.0

From **1.7.x**: nothing to change. Defaults keep the 1.7 schema and behaviour (`doctrine.blame: relation`,
`record()` dispatches `LegalAcceptedEvent` right after its autocommitted inserts).

Optional, for DDD / hexagonal hosts ([USAGE](USAGE.md#using-it-from-a-ddd--hexagonal-application)):

- Type-hint `LegalAcceptanceManagerInterface` instead of `LegalAcceptanceManager`.
- Recording acceptances inside your own transaction: replace `record()` by `recordInTransaction()` and call
  `afterCommit($batch)` after your commit, so listeners never see an acceptance that was rolled back.
- `apply(..., flush: false)` callers: call `LegalDocumentPortability::afterCommit($rows)` after your commit to get
  `LegalDocumentsImportedEvent` (and the AuditKit action-log row).
- A user that is no Doctrine entity: `doctrine.blame: actor_id` (or `none`) and a schema migration
  ([CONFIGURATION](CONFIGURATION.md#doctrine-blame)).

## To 1.7.0

From **1.6.0**:

```bash
composer update nowo-tech/legal-kit-bundle
```

From **1.6.x**: nothing to change. The public pages print exactly the 1.6 markup until you opt into the new header
(MUX-150):

```yaml
nowo_legal_kit:
    public:
        header:
            enabled: true
            home: app_home          # route name, root-relative path or http(s) URL; default "/"
            sign_in: app_login      # same rule; default none (no link)
            logo: true              # the brand provider's light logo instead of the name, when it has one
```

A host that already prints a brand or a way back in its own `public.layout_template` keeps the header off. A value
with another scheme (`javascript:`, `data:`, `mailto:`), a protocol-relative URL (`//host`), quotes, angle brackets,
backslashes or whitespace fails the container build.

## To 1.6.0

From **1.5.0**:

```bash
composer update nowo-tech/legal-kit-bundle
```

Target 1.6.0 (spec 220 S5). From **1.5.0**: `composer update nowo-tech/legal-kit-bundle`.

Nothing changes unless the app has a `Nowo\Brand\Contract\BrandProviderInterface` service (package
`nowo-tech/brand-contracts`, for example InstanceSettings 1.5 with `nowo_instance_settings.brand.enabled: true`).
With one, and the default `nowo_legal_kit.brand: auto`:

- **`%brand%` is the provider's brand name**, in the seed and in stored documents, also while the brand is still the
  default one (nothing stored). `brand_name` is only the fallback: without a provider, when the provider throws (logged)
  and with `brand: off`. Hosts whose `brand_name` differs from the brand on purpose (a legal entity name, for example)
  either set `brand: off` or use their own token (`%legal_name%`, see [USAGE](USAGE.md#tokens)).
- **Legal evidence.** `legal_acceptance.content_hash` covers the rendered text, so a different name (on upgrade, or a
  rename later) changes the hash recorded for the same version. Nobody is asked to accept again (the version decides).
  The acceptance row does not record the name in effect (no schema change in 1.6), so keep an audit trail of brand
  renames with their dates (InstanceSettings logs and dispatches every setting change; AuditKit can record it) and note
  the date of the switch. To check a hash recorded before a rename, pass the past names:
  `nowo:legal-kit:verify-acceptance-hash <slug> <locale> <hash> --brand-name="Old name" [--brand-name=…]`. A host
  resolver for `brand` (priority above -100) still wins over `--brand-name`.
- **Keep `brand_name` set** to the brand name as the fallback. With `brand_name: ''`, a provider that fails at run time
  leaves `%brand%` printed literally, although the placeholder gate passed while the provider answered.
- **HTTP caching.** The public page carries an `ETag` and no `Last-Modified`. Shared caches (`public.cache.shared_max_age`)
  may still serve the old name until they expire. The ETag hashes the whole page, so a layout with per-request content
  (a CSRF or logout token, flashes) never gets a 304 while a brand applies.
- **The placeholder gate** (`check-placeholders`, `doctor`) counts `%brand%` as resolved when the provider answers.

**Host application:** delete `App\Shared\Appearance\LegalBrandTokenResolver` once the InstanceSettings brand bridge
serves the brand (spec 220 B4); until then it keeps winning (host resolvers run before the built-in one).

## To 1.5.0

From **1.4.1**:

```bash
composer update nowo-tech/legal-kit-bundle
```

No action needed by default: all three additions are opt-in, and a host that changes nothing gets the same pages. The
exceptions are rare: see **Other changes** below.

- **`sanitizer.heading_anchors`.** Mark headings with `legal-anchor--<anchor>` and list the anchors. An `h1`–`h4` or
  `section` qualifies; `h5` and `h6` too if `allowed_elements` adds them with `class`.

  **Legal evidence.** If the text already carries these classes, `legal_acceptance.content_hash` also changes: rows stay
  as they are and nobody is asked to accept again, but later acceptances of the same version record another hash, and an
  old hash matches the current render only after removing the anchor `id` attributes.
  `nowo:legal-kit:verify-acceptance-hash <slug> <locale> <hash>` does that comparison, against the current text only
  (page versions do not keep their text, so a mismatch does not show what was accepted). Keep a note of the date you
  turned the option on, with your records. A page open during the switch asks the user to review again; nothing is
  recorded.

  **Seed upgrades.** Stored `seed_hash` values and snapshots from before the switch stay usable, because they are also
  compared without the ids: `upgrade-seed --requires-acceptance` publishes no version for unchanged text, and an unedited
  copy still takes a new seed. This works in one direction only. If you turn the option **off** again, bases and snapshots
  written while it was on stop matching, and `--requires-acceptance` publishes a new version of unchanged text, so users
  must act again. Check first with `--requires-acceptance --dry-run`.

  Do the switch in a deploy of its own, with no seed change, so the date in your note separates the two hashes cleanly:
  (1) turn the option on; (2) run `nowo:legal-kit:upgrade-seed --from=<revision> --requires-acceptance --dry-run` and check
  that it lists no "Version published" line and `seed_unknown: 0`. Without a version flag the dry run never lists a
  version, so it proves nothing. There is no need to retake snapshots. If you do, run `snapshot-seed --revision=<same revision> --force` only
  while the seed text is still that revision, or new text is frozen under the old name.

  **Replacing a sanitiser decorator.** A decorator that prints `id` first and then `class` on `h2`, `h3` and `section`
  gets identical output and hashes, for those elements only. An `h1` or `h4` carrying a class now gets the id too (and can
  take it from a later `h2`), and a class followed by a newline differs. Search your stored bodies for such elements
  first; the bundle cannot check them for you. Remove the decorator and set the option in the same deploy: with both on,
  elements get the `id` attribute twice and hashes change. The bundle cannot detect this at build, because a decorator of
  the sanitiser may have other purposes.
- **Compact re-acceptance page.** Set `acceptance.template: '@NowoLegalKitBundle/acceptance/compact.html.twig'`. It
  loads `css/nowo-legal-kit.css`, so run `assets:install` and keep `nowo_ui_styles` in your layout. The card uses the
  `card` slot and the page type `auth`; set `theme.pages.auth` or `theme.bundles.NowoLegalKitBundle` for your own classes.
- **Document typography.** Set `public.prose_class: nowo-legal-doc--typography` and any of the tokens listed in
  [CONFIGURATION](CONFIGURATION.md#public-pages-and-cache). Rules of your own on `.nowo-legal-doc h1` that load later
  still win.
- **Template contract.** `public/page.html.twig` receives a new variable, `prose_class`. A host that overrides the
  template can ignore it.

**Other changes**, none of which needs a config change unless it applies to you:

- `sanitizer.allowed_elements` now refuses an invalid attribute name at container build (for example `data-@x` or
  `@click`). Until now such an attribute could reach the output, depending on the parser. Fix or remove it.
- A body whose estimated element nesting exceeds 512 is refused, because very deep text crashes PHP 8.4 in native code. A
  stored row or seed with no text left after the sanitiser, for this reason or any other, is treated the same way. An image alone does not count as text, so a seed with only an image is refused too. The
  page then answers 404 and an error is logged, and users are not asked to accept it until it is fixed; nothing blank is
  shown or recorded. On PHP 8.3 the libxml parser stops at depth 256 and drops what is deeper, so a text whose only words sit below that depth is refused too. A row refused this way does not fall back to the seed. A stored row with no text of its own still
  shows the seed, as before. Run `nowo:legal-kit:doctor` after upgrading: it lists any stored text or seed in this state and
  exits 1. If it cannot read the database, for example before migrations, it warns and exits 0 (1 with `--strict`) and nothing has been checked, so run it again once the database is there. Footer links and the sitemap keep listing such a page until it is fixed.
- PHP 8.3 and any host using the libxml parser: `xmlns` and `xmlns:*` attributes are now removed. They had no effect in
  the browser. A snapshot of such text becomes unknown, so `--requires-acceptance` would publish a new version of it;
  `content_hash` of that text changes too, and `verify-acceptance-hash` cannot explain that difference.
- A seed snapshot entry whose `hash` key is missing now counts as unknown, so `--requires-acceptance` would publish a new
  version of it. Snapshots written by `snapshot-seed` always have the key; only a hand-made manifest is affected.
- A `pages.<slug>.path` with a trailing newline is refused at build.

## To 1.4.1

From **1.4.0**:

```bash
composer update nowo-tech/legal-kit-bundle
```

No host change. After accepting, a stored target with a `.` / `..` segment (also `%2e`-encoded), an empty segment
(`/a//b`), an encoded backslash (`%5c`) or an encoded control character is no longer restored: the user lands on
`acceptance.default_target` (or `/`) instead.

## To 1.4.0

From **1.3.2**:

```bash
composer update nowo-tech/legal-kit-bundle
```

### Versions and re-acceptance

```bash
composer update nowo-tech/legal-kit-bundle
```

Nothing changes until you opt in: no new column, table, route, listener or admin field.

- New runtime dependencies `symfony/clock` and `psr/clock` (already present in Symfony apps).
- **Versioning** (`versioning.enabled: true`, a literal boolean): run `doctrine:migrations:diff` (two nullable columns
  on `legal_document`, table `legal_page_version`; reference DDL in [INSTALLATION](INSTALLATION.md#versioning-and-acceptance-tables)).
  Rows that existed before have no seed base:
  1. **before** you change your seed texts, freeze them: `nowo:legal-kit:snapshot-seed --revision=<current revision>`
     (default `seed.revision` = `seed.date`) and commit `config/legal-kit/seed-snapshots/<revision>/`;
  2. change the texts and `seed.date` / `seed.revision`;
  3. deploy step: `nowo:legal-kit:upgrade-seed --from=<old revision> [--requires-acceptance]`.
  If your texts already changed, write the snapshot of the old texts yourself in the documented format (see
  [USAGE](USAGE.md#snapshots)).
- **Acceptance** (`acceptance.enabled: true` + `acceptance.subject_resolver`; `acceptance.enforce: true` for the
  gate): migration for `legal_acceptance`; implement `LegalAcceptanceSubjectResolverInterface`; exempt your MFA /
  verification / account export and deletion flows (`exempt_routes`, `exempt_paths` or a
  `LegalAcceptanceExemptionInterface` voter); call `LegalAcceptanceManager::exportFor()` / `eraseFor()` from your
  personal-data export and erasure. A page path `accept` is reserved while acceptance is on.
- `pages.privacy.acceptance: accept` is refused (privacy information is acknowledged).
- Template contract: `admin/index` cells gain `outdated` / `compare_href`; `admin/edit` fills `nowo_ui_form_aside`
  (variable `legal_versioning`); `public/page` prints "Version N" when `document.version` is set; new templates
  `admin/compare.html.twig`, `admin/_diff.html.twig`, `acceptance/interstitial.html.twig` (see
  [TEMPLATES](TEMPLATES.md)). Overridden templates keep working.
- PHP: appended optional arguments only (`LegalDocumentSavedEvent`, `ResolvedLegalDocument`, `LegalPage`,
  `LegalDocumentResolver`, `LegalDocumentAdminController`, `LegalKitExtension`, `SeedCommand`, `DoctorCommand`,
  `LegalDocumentPortability`). `LegalKitAccessCheckerInterface` is unchanged.

## To 1.3.2

From **1.3.1**:

```bash
composer update nowo-tech/legal-kit-bundle
```

## To 1.3.1

From **1.3.0**:

```bash
composer update nowo-tech/legal-kit-bundle
```

From **1.3.0**: no action needed if you import the `nowo_legal_kit` route type (see [INSTALLATION](INSTALLATION.md)).
If the admin was reachable in your app only through the default `routing.controllers` import (Symfony >= 7.3), import
the route type explicitly; with `web_ui.enabled: false` the admin routes are no longer registered at all.

## To 1.3.0

From **1.2.0**:

```bash
composer update nowo-tech/legal-kit-bundle
```

## To 1.2.0

From **1.1.1**:

```bash
composer update nowo-tech/legal-kit-bundle
```

## To 1.1.1

From **1.1.0**:

```bash
composer update nowo-tech/legal-kit-bundle
```

## To 1.1.0

From **1.0.1**:

```bash
composer update nowo-tech/legal-kit-bundle
```

No change is required.

- **Render-time sanitising (REQ-PBK-009).** `public/page.html.twig` prints the body with
  `|nowo_legal_kit_sanitize_html` instead of `|raw`. Overrides of that template that print `document.body|raw`
  should switch to the filter. Cost: one more sanitiser pass per page view, about 1.5 ms for a 20 KB page on PHP 8.4
  (HTML5 parser; about 5 ms with libxml on PHP 8.3). With `public.cache.shared_max_age` the cost is paid once per
  cache entry.
- **HTML5 parser on PHP 8.4+.** The sanitiser output can differ slightly from 1.0 (browser parsing rules, empty
  attributes written as `attr=""`, SVG / MathML removed). Stored rows need no migration: they are re-sanitised on
  every render.
- **Cookie inventory labels.** The category column shows `cookies.category.<key>` (domain `NowoLegalKitBundle`).
  Delete a host copy of `_cookie_inventory.html.twig` that only translated the category; to change just the label,
  extend `@!NowoLegalKitBundle/_cookie_inventory.html.twig` and redefine `nowo_legal_kit_cookie_category_label`
  (variables `cookie`, `category_label`). Custom categories: add `cookies.category.<key>` to the
  `NowoLegalKitBundle` domain of the application.

## 1.0.1 (2026-10-18)

No change for integrators (test kernel fix for Symfony 7.4). Hosts on Symfony 7.4 need a PSR-20 `clock` service for
AuditKit: require `symfony/clock` in the application (Flex applications already do).

## 1.0.0 (2026-10-18)

First release. New installations follow [INSTALLATION.md](INSTALLATION.md).

### From a legal copy (`src/Shared/Legal`)

Applications that copied the host application's legal feature switch without a data migration — see
[INSTALLATION.md — Adopting the bundle](INSTALLATION.md#adopting-the-bundle-from-a-legal-copy):

| Before (copy) | After (bundle) |
| --- | --- |
| `App\Shared\Legal\Entity\LegalDocument` + mapping | `Nowo\LegalKitBundle\Entity\LegalDocument` (same table; delete the host entity in the same commit) |
| `controllers_legal` route import | `type: nowo_legal_kit` route import |
| `admin_legal_index` / `admin_legal_edit` / `admin_legal_reset` | `nowo_legal_kit_admin_index` / `_edit` / `_reset` (old names: deprecated aliases) |
| `app:legal:check-placeholders` | `nowo:legal-kit:check-placeholders` (alias kept) |
| `app:ops-seed:adapt-legal` | `nowo:legal-kit:adapt-seed` (alias kept) |
| `LegalPlaceholderScanner::MARKERS` | `Placeholder\BuiltinMarkers::MARKERS` (+ `placeholders.extra_markers`) |
| `LegalPublishedHtml::sanitize()` (regex `stripHazards`) | `LegalHtmlSanitizerInterface` (DOM allowlist; drops `style`) |
| `legal.*` keys in `messages` | `NowoLegalKitSeed` (seed) and `NowoLegalKitBundle` (UI) domains |
| `nowo_cookie_consent.disabled_routes` legal entries | prepended by the bundle (delete them from the host) |
| Ops-seed `legal_documents` code | `LegalDocumentPortability::export()` / `normalize()` / `apply()` |

Stored HTML is re-sanitised on render: inline `style` attributes written by older editors disappear from the public
page without changing the rows.

### Template contract (1.0)

Initial contract: pages, blocks and variables in [TEMPLATES.md](TEMPLATES.md).

### Deprecations (removed in 2.0)

- Route aliases `admin_legal_index`, `admin_legal_edit`, `admin_legal_reset` (`routing.legacy_admin_aliases`).
- Console aliases `app:legal:check-placeholders`, `app:ops-seed:adapt-legal` (`console.legacy_aliases`).
