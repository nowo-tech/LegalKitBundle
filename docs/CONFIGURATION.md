# Configuration

## Table of contents

- [Full reference](#full-reference)
- [Locales](#locales)
- [Pages](#pages)
- [Routing](#routing)
- [Seed](#seed)
- [Versioning](#versioning)
- [Acceptance](#acceptance)
- [Personal data (GDPR)](#personal-data-gdpr)
- [Editor](#editor)
- [Sanitizer](#sanitizer)
- [Placeholders](#placeholders)
- [Public pages and cache](#public-pages-and-cache)
  - [Public header (1.7, MUX-150)](#public-header-17-mux-150)
- [Admin UI and security](#admin-ui-and-security)
- [Integrations](#integrations)
- [Console](#console)
- [Doctrine table prefix](#doctrine-table-prefix)
- [Doctrine entity manager](#doctrine-entity-manager)
- [Doctrine blame](#doctrine-blame)
- [Conflict answer (1.14)](#conflict-answer-114)
- [Timeouts](#timeouts)
- [Runtime settings (REQ-RUNTIME-004)](#runtime-settings-req-runtime-004)
  - [Settings table](#settings-table)
  - [Serving them from the database](#serving-them-from-the-database)

The tree is strict (unknown keys fail the container build) and validated at compile time (REQ-SF-006).

## Full reference

```yaml
nowo_legal_kit:
    locales: [en]                         # list, "%parameter%", "en,es", "en|es" or a JSON list
    default_locale: null                  # null = first locale
    brand_name: ''                        # %brand% token ('' = unresolved, reported by the gate); fallback of `brand`
    brand: auto                           # auto | off (or {mode: auto|off}); auto: %brand% from a brand-contracts provider
    pages:                                # ordered; defaults shown
        notice:  { path: notice,  enabled: true, nav: true, seed_template: null, acceptance: none }
        privacy: { path: privacy, enabled: true, nav: true, seed_template: null, acceptance: acknowledge }
        terms:   { path: terms,   enabled: true, nav: true, seed_template: null, acceptance: accept }
        cookies: { path: cookies, enabled: true, nav: true, seed_template: null, acceptance: none }
    routing:
        path_prefix: /legal
        default_locale_style: unprefixed  # unprefixed | prefixed
        legacy_admin_aliases: true        # admin_legal_* (deprecated, removed in 2.0)
    seed:
        materialize: false                # nowo:legal-kit:seed stores the seed as rows
        fallback_locale: null             # e.g. es
        date: '2026-10-18'                # %last_updated% of seed pages
        revision: null                    # versioning: seed revision (null = date)
        snapshots_dir: '%kernel.project_dir%/config/legal-kit/seed-snapshots'
    versioning:
        enabled: false                    # literal boolean; maps seed_revision / seed_hash + legal_page_version
        publisher_checker: null           # service id implementing LegalVersionPublisherCheckerInterface
    acceptance:
        enabled: false                    # literal boolean; requires versioning; maps legal_acceptance
        enforce: false                    # request gate
        subject_resolver: null            # REQUIRED when enabled: LegalSubjectIdResolverInterface (1.12) or the deprecated LegalAcceptanceSubjectResolverInterface service id
        exempt_routes: []                 # route names or "prefix*"
        exempt_paths: []                  # "/api" matches /api and /api/…, not /apix
        context_cookies: []               # cookies a LegalAcceptanceRequestExemptionInterface voter may read (1.13, opt-in, when@test only)
        non_html: pass                    # pass | deny (403 JSON for session JSON / XHR GETs)
        default_target: null              # route name after accepting without a stored target; null = "/"
        logout_route: null                # null = the firewall logout path (none without one)
        layout_template: null             # null = nowo_ui_layout.guest
        template: '@NowoLegalKitBundle/acceptance/interstitial.html.twig' # or acceptance/compact.html.twig (one card)
        cache_pool: cache.app             # requirements map; null = no cache
        action_log: false                 # AuditKit legal_document.accepted per acceptance
    personal_data:                        # 1.11, GDPR erasure / export of the acceptance records
        enabled: false                    # opt-in: with UserKit installed and acceptance.enabled, register the legal_acceptances eraser / export section
        subject_resolver: null            # LegalPersonalDataSubjectResolverInterface service id; null = the id of acceptance.subject_resolver
    editor:
        type: auto                        # auto | ckeditor5 | textarea
        ckeditor5_profile: legal
    sanitizer:
        outbound_url_guard: auto          # auto | true | false
        ckeditor5_first_pass: false       # true: CKEditor strict sanitiser before the allowlist
        allowed_elements: {}              # element => [attributes], merged into the allowlist
        heading_anchors: []               # anchors: class legal-anchor--<anchor> on a heading gets id="<anchor>"
    placeholders:
        builtin_markers: true
        extra_markers: []
    public:
        layout_template: null             # null = nowo_ui_layout.guest
        prose_class: null                 # extra classes of the article, e.g. nowo-legal-doc--typography
        header:                           # 1.7 (MUX-150); `header: true` is a shorthand for enabled
            enabled: false                # brand linked home + sign-in link above the article
            logo: true                    # the brand provider's light logo (<img>) instead of the name
            home: /                       # route name, root-relative path or http(s) URL; null = brand not linked
            sign_in: null                 # route name, root-relative path or http(s) URL; null = no link
        cache: { max_age: 0, shared_max_age: 0 }   # 1.16: asked from the settings port on every view (REQ-RUNTIME-004)
    web_ui:
        enabled: true
        path_prefix: /admin/legal
        layout_template: null             # null = nowo_ui_layout.admin
        templates:
            index: '@NowoLegalKitBundle/admin/index.html.twig'
            edit: '@NowoLegalKitBundle/admin/edit.html.twig'
            public_page: '@NowoLegalKitBundle/public/page.html.twig'
    security:
        access_roles: [ROLE_ADMIN]
        access_checker: null              # service id implementing LegalKitAccessCheckerInterface
        allow_unauthenticated: false      # DEV / DEMO ONLY
    seo: { sitemap: auto, head: auto }
    cookie_consent: { prepend_routes: auto }
    console: { legacy_aliases: true }
    doctrine: { table_prefix: '', blame: relation, accepted_user_classes: [], entity_manager: null, private_entity_manager: true, connection: null }   # blame: relation | actor_id | none; entity_manager: 1.10; private_entity_manager, connection: 1.12
    conflict_response:                    # 1.14 (REQ-RUNTIME-003), see docs/CONCURRENCY.md
        status: null                      # 409 or 503; null = transaction-doctrine's conflict_response, else 409
        retry_after: null                 # seconds of a CONFLICT_001 answer; null = transaction-doctrine's, else 1
        commit_tracking: bundle           # bundle | all | off (ignored when transaction-doctrine's commit_detection is on)
    runtime_settings:                     # 1.16 (REQ-RUNTIME-004), env-only
        source: config                    # config | instance_settings
```

## Locales

`locales` accepts a list or the value of a parameter / env var (`'%app.locales%'`, `'%kernel.enabled_locales%'`,
`'%env(csv:APP_LOCALES)%'`). Codes match `^[a-z]{2,3}([_-][A-Za-z0-9]{2,4})?$` (the column holds 8 characters).
Admin tabs, scanners and exports list them **default locale first**. A locale without seed text in the bundle (other
than en es de nl fr it pt) needs `seed.fallback_locale` or `NowoLegalKitSeed` keys in the host.

## Pages

Ordered map `slug => options`. Slugs: lowercase letters, digits and `-`, at most 32 characters. Extra pages (for
example `accessibility`) need a seed: `seed_template` and the `NowoLegalKitSeed` key `<slug>.title` (or a seed
provider), plus the label `page.<slug>` in the `NowoLegalKitBundle` domain.

| Option | Default | Meaning |
| --- | --- | --- |
| `path` | slug | URL segment after `routing.path_prefix` |
| `enabled` | `true` | `false` removes the page (routes, admin, scanner) |
| `nav` | `true` | listed by `nowo_legal_kit_links()` and the footer / cross navigation |
| `seed_template` | `@NowoLegalKitBundle/seed/<slug>.html.twig` | Twig template of the built-in body |
| `acceptance` | `accept` (terms), `acknowledge` (privacy), `none` | re-acceptance mode (only with `acceptance.enabled`). `privacy: accept` is refused: privacy information is acknowledged, never accepted |

## Routing

| Style | Routes | Behaviour |
| --- | --- | --- |
| `unprefixed` (default) | `legal_<slug>` `/{_locale}/legal/<path>`, `legal_<slug>_unlocalized` `/legal/<path>` | the default locale lives on the bare path; `/{default}/legal/<path>` answers **301** (query kept). With RoutingKit's `default_locale_unprefixed`, its router generates the twins and its subscriber redirects |
| `prefixed` | `legal_<slug>`, `legal_<slug>_bare` `/legal/<path>` | every locale prefixed; the bare path answers **302** to the default locale |

## Seed

The seed is the generic scaffold rendered by `TwigSeedProvider` (domain `NowoLegalKitSeed`). The seed has its own translation domain on purpose (REQ-I18N-003 exception): it holds long legal scaffold text that hosts override key by key or drop entirely, while the UI strings stay in `NowoLegalKitBundle`; keeping them apart lets a host replace the whole seed without touching the admin / page UI catalogue. `materialize: true`
reproduces "rows seeded at install" (`bin/console nowo:legal-kit:seed --missing-only`, never overwrites). Restore
deletes the row in both modes. `fallback_locale` shows that locale's seed when none exists for the requested one (the
page then declares `lang` = the fallback locale, request attribute `_content_locale`).

## Versioning

Opt-in, see [USAGE: Versions and seed upgrades](USAGE.md#versions-and-seed-upgrades). `versioning.enabled` must be the
literal `true` (the Doctrine mapping is decided before parameters and env vars resolve). `seed.revision` (pattern
`^[A-Za-z0-9][A-Za-z0-9._-]{0,31}$`) defaults to `seed.date`; change it with your seed texts.

## Acceptance

Opt-in, see [USAGE: Re-acceptance](USAGE.md#re-acceptance). Build-time errors: `acceptance.enabled` without
`versioning.enabled` or without `subject_resolver`; `enforce` without `enabled`; a page whose `path` is `accept`
(the re-acceptance page lives at `<routing.path_prefix>/accept`); `exempt_paths` entries that do not start with `/`
or contain wildcards, `?`, `#` or `..`.

`context_cookies` (1.13, default `[]`): cookie names (exact) copied into the `LegalRequestContext` that
`LegalAcceptanceRequestExemptionInterface` voters receive, read through `LegalRequestContext::cookie()`. Cookie values are set by the client; never grant an exemption because of a cookie outside test environments; use cookies only to make the gate stricter.
Set it under `when@test`. Nothing is copied unless named; the session cookie is never copied, even when listed;
non-string entries, `REMEMBERME`, `PHPSESSID` and every firewall's remember-me cookie fail the container build; never
list any other authentication cookie. The values never show in a dump of the context.

## Personal data (GDPR)

`personal_data` (1.11) only matters with `acceptance.enabled: true`. See
[USAGE: GDPR erasure and export](USAGE.md#gdpr-erasure-and-export).

| Key | Default | |
| --- | --- | --- |
| `enabled` | `false` | Opt-in (acceptance records may have to be kept as proof that the terms were accepted, GDPR Art. 17(3)). `true`: with `nowo-tech/user-kit-bundle` installed, register the UserKit eraser and export section `legal_acceptances` (tags `nowo_user_kit.personal_data.eraser`, priority 150, and `nowo_user_kit.personal_data.export_provider`, priority 50). `false`: nothing is registered (your application keeps the records, or erases / exports them itself through `LegalAcceptanceManagerInterface`). Without UserKit nothing is registered either. UserKit refuses two export sections with the same key: remove your own `legal_acceptances` export provider when you set `true`. |
| `subject_resolver` | `null` | Service id implementing `PersonalData\LegalPersonalDataSubjectResolverInterface` (the acceptance subject ids of a user). `null`: the id `acceptance.subject_resolver` gives for the user. |

## Editor

`auto` uses CKEditor 5 when `nowo-tech/ckeditor5-editor-bundle` is registered (the bundle prepends a `legal` profile:
`standard` preset, toolbar, 420 px), else a textarea. The CKEditor script loads on the edit page only.

## Sanitizer

The DOM allowlist keeps p, br, strong, b, em, i, u, s, h1–h4, ul, ol, li, blockquote, a, img, table / thead / tbody /
tr / th / td, hr, span, div, section, article, header, footer, address, figure, figcaption, code, pre, mark, sup, sub
with `class` (and per element: `href`, `title`, `rel`, `target`, `data-nowo-open-consent`, `src`, `alt`, `width`,
`height`, `loading`, `colspan`, `rowspan`, `scope`). `allowed_elements` adds elements / attributes (an invalid attribute name fails the build); `style`, `on*`,
`srcdoc`, `formaction` and the removed elements (script, style, iframe, object, embed, svg, math, form controls,
template, noscript…) can never be allowed. `outbound_url_guard: auto` drops private-network and cloud-metadata targets
when OutboundUrlGuardBundle is registered; `ckeditor5_first_pass: true` runs CKEditor's strict sanitiser first (off by
default: the allowlist is the stricter one, and CKEditor's pass would drop the `data-nowo-open-consent` opener).
A body with an estimated element nesting above 512 is refused: the page answers 404, see [UPGRADING](UPGRADING.md#to-180).

`heading_anchors` (default empty: no `id` is ever printed) gives legal pages stable deep links such as
`/legal/privacy#retention`, which the allowlist otherwise cannot keep because every input `id` is dropped (DOM
clobbering). The text marks an `h1`–`h4` or `section` (or `h5`, `h6` if `allowed_elements` adds them with `class`) with the class `legal-anchor--<anchor>`; when `<anchor>` is in the
list, the element gets `id="<anchor>"` as its first attribute. Names outside the list are ignored and each name is
printed once (first occurrence in document order). Names match `^[a-z][a-z0-9_-]{0,63}$`. Pick names your layout does not
use as ids: the bundle cannot see the layout. See [UPGRADING](UPGRADING.md#to-180) if stored copies already carry
these classes.

## Placeholders

`builtin_markers` are the 29 markers of the shipped seed (`privacy@example.com` + 4 per locale). Seeds with a real
identity set `builtin_markers: false` and list their own `extra_markers`. Unresolved `%tokens%` are always reported.

## Public pages and cache

`Cache-Control: private` by default; `shared_max_age > 0` makes the response public with `s-maxage`. `Last-Modified`
follows the stored row. Since 1.16 both lifetimes are asked from the [settings port](#runtime-settings-req-runtime-004)
on every view (clamped to 0..31536000 s); a value from the port can shorten or switch off caching, never switch it on
(1.16.1: also for `max_age`). After editing a legal text, purge the CDN or reverse proxy yourself when shared caching
is on: a shared copy lives until `s-maxage` expires and the bundle cannot purge it. `layout_template` replaces the UiKit guest layout for these pages only.

`public.prose_class` adds classes to the public `<article class="nowo-legal-doc">`: the host's own prose classes, or
`nowo-legal-doc--typography`, the bundle's document typography (loaded with `css/nowo-legal-kit.css`):

| Token | Without a value | Applies to |
| --- | --- | --- |
| `--nowo-legal-doc-h1-size` | `1.875rem` | `h1` |
| `--nowo-legal-doc-h2-size` | `1.125rem` | `h2` |
| `--nowo-legal-doc-list-indent` | `1.25rem` | `ul`, `ol` |
| `--nowo-legal-doc-gap` | `0.5rem` | below `h1` and `h2`, around lists (above `h2`: 3.5 times the gap) |

The tokens only act under that class, so a host that sets nothing keeps its own heading and list styles.

### Public header (1.7, MUX-150)

`public.header.enabled: true` prints `public/_header.html.twig` in the layout's `nowo_ui_page_header` block, before
the article (and before whatever the layout itself puts there): the brand linked to `home` and, when `sign_in` is set,
a sign-in link (UiKit slot `btn_secondary`). Off by default, so the 1.6 markup is unchanged.

- **Brand:** the brand provider's name (spec 220, with `brand: auto` and a `BrandProviderInterface` service), else
  `brand_name`, else the `header.home` label. Always auto-escaped. With `logo: true` and a provider whose brand has a
  `logo_light` asset, an `<img class="nowo-legal-header__logo" src="…" alt="{brand}">` replaces the name; the URL is the
  contract's (a root-relative path or `https://`), checked again with `BrandAsset::isSafeUrl()` and escaped. Logos are
  never inlined or fetched.
- **Links:** `home` and `sign_in` accept a route name (`[A-Za-z0-9_.-]`, generated without parameters), a
  root-relative path (`/…`, not `//`) or an `http(s)://` URL. Anything else fails the configuration: other schemes
  (`javascript:`, `data:`, `mailto:`), quotes, angle brackets, backslashes, backticks, whitespace. A route that does not
  exist at run time is logged (warning) and its link is left out; the page never fails.
- **Signed-in users:** no sign-in link when the security token storage holds a user.
- **Cache:** with a brand provider the page keeps its brand ETag. With `public.cache.shared_max_age > 0` and a
  `sign_in` target, a request with a signed-in user (even without a session: HTTP basic, stateless authenticators)
  is answered `Cache-Control: private`, so a shared cache only ever stores the guest variant. A guest variant cached
  earlier can still show *Sign in* to a member who reaches the page through that cache; the link is harmless there.
- **Styles:** `nowo-legal-header`, `__brand`, `__logo`, `__name`, `__nav`, `__sign-in` in `css/nowo-legal-kit.css`
  (44px tap targets, wraps on phones); token `--nowo-legal-header-logo-height` (default `2rem`).

UiKit 2.41 adds a generic guest header region (`nowo_ui_guest_header`); a host on that version may use it from its own
layout instead and leave this option off.

## Admin UI and security

REQ-UI-002 vocabulary. `allow_unauthenticated: true` is for demos only; with the admin UI enabled and no
SecurityBundle the build fails unless it is set. Host firewall rule:

```yaml
security:
    access_control:
        - { path: ^/admin/legal, roles: ROLE_ADMIN }
```

## Integrations

| Key | `auto` means |
| --- | --- |
| `seo.sitemap` | register `LegalSitemapProvider` (every page × locale, hreflang) when SeoKit is registered |
| `seo.head` | set SeoKit title, canonical and hreflang alternates on legal pages |
| `cookie_consent.prepend_routes` | prepend every legal route to `nowo_cookie_consent.disabled_routes`, add `legal_*` to a host `render_routes` whitelist and `privacy_route: legal_privacy` (CookieConsent 1.17+) unless the host sets them |

## Console

`legacy_aliases: true` registers `app:legal:check-placeholders` and `app:ops-seed:adapt-legal` (removed in 2.0).

## Doctrine table prefix

`doctrine.table_prefix: app_` → table `app_legal_document`, indexes `app_uniq_legal_document_slug_locale`,
`app_idx_legal_document_created_by`, `app_idx_legal_document_updated_by` (REQ-ORM-002). Adopters of an existing table
keep it empty.

## Doctrine entity manager

`doctrine.entity_manager` (1.10, default `null`): the Doctrine entity manager of the bundle entities. `null` keeps the
mapping of earlier versions (prepended to the default manager unless the host declares `doctrine.orm.entity_managers`)
and, since 1.12, writes through the bundle's private manager (see below). A literal manager name maps `legal_document`, `legal_page_version` and
`legal_acceptance` on that manager only (also removed from a default manager with `auto_mapping: true`), wires every
bundle service (versions, acceptances, admin editor, portability, seed and upgrade commands) to it, attaches the
after-commit DBAL middleware to its connection, and fails the build when the manager does not exist or does not map
the entities. It must name a manager that maps **only the bundle entities**: the build also fails when it is your default
manager (`doctrine.default_entity_manager`, for example `default` on a single-manager Flex application) or when that
manager maps anything else (other mappings, `auto_mapping`, a default driver), because the bundle owns it and resets /
clears it between requests. With DoctrineBundle 3.4+ the bundle turns `auto_discover_entities` off on that manager
unless you set it (fixed in Unreleased); other managers never claim the bundle entities, even with a default driver. It must be set in the host configuration (the mapping is decided before parameters resolve). Combine it
with `doctrine.blame: actor_id` or `none` (the build fails with `relation`). The bundle owns that manager: when a
failed write closed it, it is reset at the next request, console command or Messenger message, and cleared at the end
of each (worker safe without the services resetter). See [USAGE](USAGE.md#entity-managers-standard-and-ddd-hosts-110).

`doctrine.private_entity_manager` (1.12, default `true`; used when `doctrine.entity_manager` is `null`): the bundle
reads and writes its entities through a private entity manager created on the connection, configuration (mapping,
metadata cache, repository factory) and event manager of the manager that maps them. A bundle flush therefore commits
only the legal rows, never a change your application left pending (architecture bar rule 6); the shared connection
keeps your transactions around bundle calls all-or-nothing. The bundle repositories resolve the entities to that
manager. It is cleared at every request, command and message boundary, replaced after a failed write or a rollback on
its connection, and dropped at `kernel.reset`. `false` keeps the 1.11 behaviour (writes through, and flushes, the
manager that maps the entities); deprecated, removed in 2.0.

`doctrine.connection` (1.12, default `null`): the DBAL connection of the private manager (null = the connection of the
manager that maps the entities). The after-commit middleware follows it. Create the bundle tables on that connection
yourself (the mapping stays on your manager, so its migrations do not see the other connection). Needs
`doctrine.blame: actor_id` or `none` (a foreign key cannot reach your users table on another connection); the build
fails with `relation`, with `doctrine.entity_manager`, with `private_entity_manager: false`, or when the connection does
not exist. Acceptances are written on that connection too, so they are **no longer atomic** with a transaction you open
on your default connection (a sign-up that creates the account and records the acceptance): keep the default
connection when you need that.

The private manager mirrors the SQL filters enabled on your manager and their parameters on every call (a filter whose
parameters changed is re-enabled before they are copied, so no stale parameter survives; a filter you disabled is
disabled), and shares your manager's event manager (your listeners see its flushes). Setting
`private_entity_manager` triggers a deprecation (1.12).

## Doctrine blame

`doctrine.blame` chooses the blame columns of `legal_document` and `legal_page_version` (since 1.8):

| Value | Columns | Host requirements |
| --- | --- | --- |
| `relation` (default) | `created_by_id` / `updated_by_id` → host users table (`ON DELETE SET NULL`), indexes `idx_<table>_created_by` / `_updated_by` | AuditKit `user_class` implementing `AuditUserInterface` (`resolve_target_entities`); unchanged from 1.7 |
| `actor_id` | `created_by` / `updated_by` VARCHAR(191) NULL, no foreign key, no index | none; `LegalActorIdResolverInterface` (default `SecurityLegalActorIdResolver`: the signed-in user's `getId()`, else its user identifier) — alias it to your own service |
| `none` | no blame columns | none |

In `actor_id` mode the ids are stamped on flush; without a signed-in user (CLI) the value already on the row is kept,
for example the id of the `$actor` given to `LegalDocumentPortability::apply()`; a signed-in user whose id cannot be
recorded (class not in `accepted_user_classes`, unusable id) writes null, so the edit is never credited to the
previous editor. The admin index shows the actor id. A custom resolver implements `hasCurrentActor()` (is anyone
signed in?) next to `currentActorId()`.

The default resolver writes `getId()` (else the user identifier) of whoever is signed in, and ids of every user class
share one column: with `accepted_user_classes: []` (default) it suits **one identity domain only**. A host with several
user classes or providers (Admin#5 next to Customer#5) lists the class whose ids it records — actors of other classes
are then recorded as unknown (null) — or aliases `LegalActorIdResolverInterface` to a resolver that prefixes the
domain (`admin:5`). An id of 0, a negative id or a blank id is never recorded (null, no fallback to the identifier).

```yaml
nowo_legal_kit:
    doctrine:
        blame: actor_id
        accepted_user_classes: [App\Security\BackOfficeUser]
```

```yaml
nowo_legal_kit:
    doctrine:
        blame: actor_id
services:
    Nowo\LegalKitBundle\Blame\LegalActorIdResolverInterface: '@App\Infrastructure\Legal\AccountActorIdResolver'
```

Switching an existing table changes the schema: run `doctrine:migrations:diff` (the old `created_by_id` /
`updated_by_id` columns, their foreign keys and indexes are dropped by the diff; copy them into the new columns first
if you need the history).

## Conflict answer (1.14)

A lock conflict (deadlock, lock wait timeout, serialization failure) on one of the bundle's routes answers **409**
with `X-Conflict-Code: CONFLICT_001` and `Retry-After` when nothing of the request was committed, or `CONFLICT_002`
without `Retry-After` when part of it may be. `conflict_response.status: 503` keeps the pre-1.14 "try later" status for
hosts that want it. `commit_tracking` decides which commits count for `CONFLICT_002` when nowo-tech/transaction-doctrine's
`commit_detection` is off: `bundle` (default) wraps only the bundle's connection, `all` every connection, `off` none.
With `commit_detection` on, the bundle reuses transaction-doctrine's ledger and adds no middleware. See
[CONCURRENCY.md](CONCURRENCY.md).

## Timeouts

The bundle makes no outbound HTTP request and starts no process (REQ-RUNTIME-001 not applicable); OutboundUrlGuard is
used without DNS resolution.

## Runtime settings (REQ-RUNTIME-004)

Since 1.16 the two env-style settings that are not security controls or wiring are served by one port,
`Nowo\LegalKitBundle\Settings\LegalKitConfigProviderInterface::current(): LegalKitConfig`. The public page controller
asks it on every page view, never when the container is built, so a value saved in the database applies to the next
request without a cache clear or a worker restart (FrankenPHP worker mode, no kernel reset). `LegalKitConfig` clamps
every value to 0..31536000 seconds and turns a value that is not an integer into 0 (no caching): a provider is never
trusted. The same list is exposed in code as `LegalKitSettings::SETTINGS` / `settings()`, and
`LegalKitSettings::runtimeKeys()` lists the keys the port serves.

**Caching stays an env-only switch (1.16.1: for both lifetimes).** Whether a shared cache (CDN, reverse proxy) may store a legal page at all is
decided by the configured `public.cache.shared_max_age`: only while it is above 0 does the shared lifetime from the port
apply. A stored value can shorten the lifetime or switch shared caching off (0), never switch it on for a host that
configured private pages (the layout may show the signed-in user). The same holds for `max_age`: with a configured 0
a stored value cannot add `max-age`, so a signed-in render is never kept by the browser.

### Settings table

**Served by the port (may come from the database).** The key is the Instance Settings field of the `legal_kit` section.

| Key | Configuration | Type and range | Default | Secret | Env-only |
| --- | --- | --- | --- | --- | --- |
| `cache_max_age` | `public.cache.max_age` | int, 0..31536000 s; applies only while the configured value > 0 (a stored non-integer falls back to the configured value) | `0` | no | no |
| `cache_shared_max_age` | `public.cache.shared_max_age` | int, 0..31536000 s; applies only while the configured value > 0 | `0` | no | no (the on/off switch is the configured value) |

**Env-only (rule 6): read when the container is built, never from the database.** The bundle owns no secret and makes
no outbound request.

| Key | Why env-only |
| --- | --- |
| `runtime_settings.source` | selects the provider (wiring) |
| `locales`, `default_locale`, `routing.*` (`path_prefix`, `default_locale_style`, `legacy_admin_aliases`), `pages.*` (`path`, `enabled`, `nav`, `seed_template`, `acceptance`) | routes and their requirements are built when the container is compiled (`locales` may already be a runtime `%parameter%`) |
| `brand_name`, `brand` (`mode`) | the `%brand%` fallback and the brand-provider wiring; a runtime brand already comes from a `nowo-tech/brand-contracts` provider (for example the Instance Settings brand bridge) |
| `seed.*` (`materialize`, `fallback_locale`, `date`, `revision`, `snapshots_dir`) | seed text and its revision: part of the evidence hash of an acceptance, and `snapshots_dir` is a path on disk |
| `versioning.*` (`enabled`, `publisher_checker`), `acceptance.*` (`enabled`, `enforce`, `subject_resolver`, `exempt_routes`, `exempt_paths`, `context_cookies`, `non_html`, `default_target`, `logout_route`, `layout_template`, `template`, `cache_pool`, `action_log`), `personal_data.*` (`enabled`, `subject_resolver`) | **security controls** and table mappings: who must re-accept, which requests the gate lets through, who may publish, GDPR erasure |
| `editor.*` (`type`, `ckeditor5_profile`), `sanitizer.*` (`outbound_url_guard`, `ckeditor5_first_pass`, `allowed_elements`, `heading_anchors`), `placeholders.*` (`builtin_markers`, `extra_markers`) | **security controls**: what HTML a stored legal text may contain, and the SSRF / private-URL switch |
| `security.*` (`access_roles`, `access_checker`, `allow_unauthenticated`) | **security controls**: who may open the admin UI |
| `web_ui.*` (`enabled`, `path_prefix`, `layout_template`, `templates.*`), `public.layout_template`, `public.header.*` (`enabled`, `logo`, `home`, `sign_in`) | existence of routes and templates, and link targets validated when the container is built |
| `public.prose_class` | presentation (validated class list) |
| `seo.*` (`sitemap`, `head`), `cookie_consent.prepend_routes`, `console.legacy_aliases` | integration wiring with other bundles and commands |
| `doctrine.*` (`table_prefix`, `blame`, `accepted_user_classes`, `entity_manager`, `private_entity_manager`, `connection`) | database wiring: connection, entity manager, table prefix, blame columns |
| `conflict_response.*` (`status`, `retry_after`, `commit_tracking`) | how the lock-conflict answer and the commit tracking are wired |

### Serving them from the database

- **Do nothing**: the configuration (and the `%env()%` values in it) serves the settings, exactly as in 1.15.
- **Instance Settings** (`nowo-tech/instance-settings-bundle` `^1.25` installed and enabled):

  ```yaml
  nowo_legal_kit:
      runtime_settings:
          source: instance_settings
  ```

  The `legal_kit` section appears in the settings admin (7 languages). A field left empty falls back to the
  configuration; a stored value outside its range is clamped; a store that cannot be read falls back to the
  configuration (the warning carries the exception class only). Without the bundle the build fails.
- **Your own store**: alias the port to your service (no other override is needed):

  ```yaml
  services:
      Nowo\LegalKitBundle\Settings\LegalKitConfigProviderInterface: '@App\Legal\DbLegalKitConfigProvider'
  ```

  Return a `LegalKitConfig`; the bundle clamps it again and still only lets the shared lifetime apply while the
  configuration allows shared caching. Keep the implementation worker-safe: no memo across requests, or reset it on
  `kernel.reset`.
