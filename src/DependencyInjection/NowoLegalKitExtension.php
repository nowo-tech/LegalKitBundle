<?php

declare(strict_types=1);

namespace Nowo\LegalKitBundle\DependencyInjection;

use Doctrine\Bundle\DoctrineBundle\DependencyInjection\Configuration as DoctrineConfiguration;
use Nowo\Brand\Contract\BrandProviderInterface;
use Nowo\Ckeditor5EditorBundle\Form\Ckeditor5EditorType;
use Nowo\Ckeditor5EditorBundle\Security\AllowlistCkeditor5HtmlSanitizer;
use Nowo\InstanceSettingsBundle\NowoInstanceSettingsBundle;
use Nowo\InstanceSettingsBundle\Settings\InstanceSettingsInterface;
use Nowo\LegalKitBundle\Acceptance\AcceptanceRequestMatcher;
use Nowo\LegalKitBundle\Acceptance\CurrentLegalSubject;
use Nowo\LegalKitBundle\Acceptance\LegalAcceptanceExemptionInterface;
use Nowo\LegalKitBundle\Acceptance\LegalAcceptanceManager;
use Nowo\LegalKitBundle\Acceptance\LegalAcceptanceManagerInterface;
use Nowo\LegalKitBundle\Acceptance\LegalAcceptanceRepository;
use Nowo\LegalKitBundle\Acceptance\LegalAcceptanceRequestExemptionInterface;
use Nowo\LegalKitBundle\Acceptance\RelativeTargetValidator;
use Nowo\LegalKitBundle\Blame\ActorIdBlameListener;
use Nowo\LegalKitBundle\Blame\BlameMappingListener;
use Nowo\LegalKitBundle\Blame\LegalActorIdResolverInterface;
use Nowo\LegalKitBundle\Blame\SecurityLegalActorIdResolver;
use Nowo\LegalKitBundle\Brand\LegalBrand;
use Nowo\LegalKitBundle\Catalog\LegalPageCatalogInterface;
use Nowo\LegalKitBundle\Command\AdaptSeedCommand;
use Nowo\LegalKitBundle\Command\CheckPlaceholdersCommand;
use Nowo\LegalKitBundle\Command\DoctorCommand;
use Nowo\LegalKitBundle\Command\SeedCommand;
use Nowo\LegalKitBundle\Command\SnapshotSeedCommand;
use Nowo\LegalKitBundle\Command\UpgradeSeedCommand;
use Nowo\LegalKitBundle\Command\VerifyAcceptanceHashCommand;
use Nowo\LegalKitBundle\Controller\Admin\LegalDocumentAdminController;
use Nowo\LegalKitBundle\Controller\Admin\LegalSeedCompareController;
use Nowo\LegalKitBundle\Controller\LegalAcceptanceController;
use Nowo\LegalKitBundle\Controller\LegalPageController;
use Nowo\LegalKitBundle\DependencyInjection\Compiler\AfterCommitMiddlewarePass;
use Nowo\LegalKitBundle\Doctrine\AfterCommitEventDispatcher;
use Nowo\LegalKitBundle\Doctrine\AfterCommitMiddleware;
use Nowo\LegalKitBundle\Doctrine\LegalKitEntityManager;
use Nowo\LegalKitBundle\Doctrine\LegalKitEntityManagerSubscriber;
use Nowo\LegalKitBundle\Doctrine\LegalKitManagerRegistry;
use Nowo\LegalKitBundle\Doctrine\LegalPendingEventsInterface;
use Nowo\LegalKitBundle\Doctrine\OwnEntityManagerSubscriber;
use Nowo\LegalKitBundle\Doctrine\TablePrefixListener;
use Nowo\LegalKitBundle\Doctrine\VersioningMappingListener;
use Nowo\LegalKitBundle\Document\LegalDocumentResolver;
use Nowo\LegalKitBundle\Event\LegalPageRenderEvent;
use Nowo\LegalKitBundle\EventListener\SeoKitHeadListener;
use Nowo\LegalKitBundle\EventSubscriber\AcceptanceGateSubscriber;
use Nowo\LegalKitBundle\EventSubscriber\LegalKitConflictListener;
use Nowo\LegalKitBundle\Form\LegalAcceptanceType;
use Nowo\LegalKitBundle\Header\LegalPublicHeader;
use Nowo\LegalKitBundle\Locale\LegalLocales;
use Nowo\LegalKitBundle\PersonalData\AcceptanceSubjectPersonalDataResolver;
use Nowo\LegalKitBundle\PersonalData\LegalAcceptancesPersonalDataEraser;
use Nowo\LegalKitBundle\PersonalData\LegalAcceptancesPersonalDataExportProvider;
use Nowo\LegalKitBundle\PersonalData\LegalPersonalDataSubjectResolverInterface;
use Nowo\LegalKitBundle\Portability\LegalDocumentPortability;
use Nowo\LegalKitBundle\Repository\LegalDocumentRepository;
use Nowo\LegalKitBundle\Routing\LegalRouteLoader;
use Nowo\LegalKitBundle\Sanitizer\LegalHtmlSanitizerInterface;
use Nowo\LegalKitBundle\Seed\LegalSeedProviderInterface;
use Nowo\LegalKitBundle\Seo\LegalSitemapProvider;
use Nowo\LegalKitBundle\Settings\ConfiguredLegalKitConfigProvider;
use Nowo\LegalKitBundle\Settings\InstanceSettingsLegalKitConfigProvider;
use Nowo\LegalKitBundle\Settings\LegalKitConfigProviderInterface;
use Nowo\LegalKitBundle\Settings\LegalKitRuntimeSettingsSection;
use Nowo\LegalKitBundle\Token\BuiltinTokenResolver;
use Nowo\LegalKitBundle\Token\LegalTokenResolverInterface;
use Nowo\LegalKitBundle\Twig\LegalKitExtension;
use Nowo\LegalKitBundle\Versioning\AccessLegalVersionPublisherChecker;
use Nowo\LegalKitBundle\Versioning\LegalPageVersionRepository;
use Nowo\LegalKitBundle\Versioning\LegalPageVersions;
use Nowo\LegalKitBundle\Versioning\LegalPageVersionsInterface;
use Nowo\LegalKitBundle\Versioning\LegalSeedHasher;
use Nowo\LegalKitBundle\Versioning\LegalSeedTracker;
use Nowo\LegalKitBundle\Versioning\LegalSeedUpgrader;
use Nowo\LegalKitBundle\Versioning\LegalVersionPublisherCheckerInterface;
use Nowo\LegalKitBundle\Versioning\SeedSnapshotStore;
use Nowo\OutboundUrlGuardBundle\Guard\OutboundUrlGuard;
use Nowo\SeoKitBundle\Service\SeoRuntime;
use Nowo\SeoKitBundle\Service\SitemapUrlProviderInterface;
use Nowo\TransactionDoctrine\Symfony\Conflict\ConflictResponsePolicy;
use Nowo\TransactionDoctrine\WriteUnit\CommitLedger;
use Nowo\TransactionDoctrine\WriteUnit\Dbal\CommitTrackingMiddleware;
use Nowo\UserKitBundle\PersonalData\PersonalDataEraserInterface;
use Symfony\Component\Config\Definition\ArrayNode;
use Symfony\Component\Config\Definition\ConfigurationInterface;
use Symfony\Component\Config\Definition\Exception\InvalidConfigurationException;
use Symfony\Component\Config\Definition\PrototypedArrayNode;
use Symfony\Component\Config\FileLocator;
use Symfony\Component\DependencyInjection\Argument\TaggedIteratorArgument;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Symfony\Component\DependencyInjection\Definition;
use Symfony\Component\DependencyInjection\Extension\Extension;
use Symfony\Component\DependencyInjection\Extension\PrependExtensionInterface;
use Symfony\Component\DependencyInjection\Loader\PhpFileLoader;
use Symfony\Component\DependencyInjection\Reference;
use Symfony\Component\HttpKernel\KernelEvents;
use Throwable;

use function array_fill_keys;
use function array_key_exists;
use function array_unique;
use function array_values;
use function class_exists;
use function implode;
use function in_array;
use function interface_exists;
use function is_a;
use function is_array;
use function is_string;
use function ltrim;
use function preg_quote;
use function rtrim;
use function sprintf;

/**
 * Loads `nowo_legal_kit`: services, the resolved optional integrations (CKEditor 5, OutboundUrlGuard, SeoKit,
 * CookieConsent, AuditKit action log) and the prepended host configuration (asset package, Doctrine mapping,
 * FormKit profile `legal_kit`, CKEditor profile `legal`, CookieConsent legal routes).
 *
 * @author Héctor Franco Aceituno <hectorfranco@nowo.tech>
 * @copyright 2026 Nowo.tech
 */
final class NowoLegalKitExtension extends Extension implements PrependExtensionInterface
{
    /**
     * @param string $cookieConsentConfiguration CookieConsent configuration class to probe (tests pass another one)
     * @param string $instanceSettingsInterface InstanceSettings interface to probe (tests pass another one)
     */
    public function __construct(
        private readonly string $cookieConsentConfiguration = self::COOKIE_CONSENT_CONFIGURATION,
        private readonly string $instanceSettingsInterface = InstanceSettingsInterface::class,
    ) {
    }

    /** Public path created by `assets:install` (REQ-ASSETS-004). */
    public const string ASSET_BASE_PATH = '/bundles/nowolegalkit';

    public const string CKEDITOR_BUNDLE = 'Nowo\\Ckeditor5EditorBundle\\NowoCkeditor5EditorBundle';

    public const string COOKIE_CONSENT_BUNDLE = 'Nowo\\CookieConsentBundle\\NowoCookieConsentBundle';

    public const string SEO_KIT_BUNDLE = 'Nowo\\SeoKitBundle\\SeoKitBundle';

    public const string OUTBOUND_URL_GUARD_BUNDLE = 'Nowo\\OutboundUrlGuardBundle\\NowoOutboundUrlGuardBundle';

    /** CookieConsentBundle configuration class (probed for the 1.17 `privacy_route` node). */
    public const string COOKIE_CONSENT_CONFIGURATION = 'Nowo\\CookieConsentBundle\\DependencyInjection\\Configuration';

    /** Container parameter holding `doctrine.entity_manager` (null = the autowired default manager; 1.10). */
    public const string ENTITY_MANAGER_PARAMETER = 'nowo_legal_kit.doctrine.entity_manager';

    /** Container parameter holding `doctrine.connection` (null = the connection of the manager that maps the entities; 1.12). */
    public const string CONNECTION_PARAMETER = 'nowo_legal_kit.doctrine.connection';

    /** Container parameter: true when the bundle writes through its private entity manager (1.12). */
    public const string PRIVATE_ENTITY_MANAGER_PARAMETER = 'nowo_legal_kit.doctrine.private_entity_manager';

    /** 1.14: real commits counted by {@see self::COMMIT_TRACKING_MIDDLEWARE}, read by the conflict answer. */
    public const string COMMIT_LEDGER_SERVICE = 'nowo_legal_kit.commit_ledger';

    /** 1.14: transaction-doctrine's commit-tracking DBAL middleware (scoped by {@see AfterCommitMiddlewarePass}). */
    public const string COMMIT_TRACKING_MIDDLEWARE = 'nowo_legal_kit.commit_tracking_middleware';

    /** 1.14: container parameter holding `conflict_response.commit_tracking` (bundle, all or off). */
    public const string COMMIT_TRACKING_PARAMETER = 'nowo_legal_kit.conflict_response.commit_tracking';

    /** Bundle repositories whose `$registry` argument resolves the bundle entities to the private manager (1.12). */
    private const array REPOSITORY_SERVICES = [
        LegalDocumentRepository::class,
        LegalPageVersionRepository::class,
        LegalAcceptanceRepository::class,
    ];

    /** Set by prepend() with `doctrine.entity_manager`: the legal document entity is mapped on that manager only. */
    public const string DEDICATED_MAPPING_PARAMETER = 'nowo_legal_kit.doctrine.dedicated_mapping';

    /** Set by prepend() with `doctrine.entity_manager` and `versioning.enabled`. */
    public const string DEDICATED_VERSIONING_MAPPING_PARAMETER = 'nowo_legal_kit.doctrine.dedicated_versioning_mapping';

    /** Set by prepend() with `doctrine.entity_manager` and `acceptance.enabled`. */
    public const string DEDICATED_ACCEPTANCE_MAPPING_PARAMETER = 'nowo_legal_kit.doctrine.dedicated_acceptance_mapping';

    /** Services whose `$entityManager` argument follows `doctrine.entity_manager`. */
    private const array ENTITY_MANAGER_SERVICES = [
        LegalAcceptanceManager::class,
        LegalDocumentAdminController::class,
        LegalDocumentPortability::class,
        LegalPageVersions::class,
        LegalSeedUpgrader::class,
        SeedCommand::class,
    ];

    /** UserKit tag of the personal-data erasers (1.11). */
    public const string USER_KIT_ERASER_TAG = 'nowo_user_kit.personal_data.eraser';

    /** UserKit tag of the personal-data export providers (1.11). */
    public const string USER_KIT_EXPORT_PROVIDER_TAG = 'nowo_user_kit.personal_data.export_provider';

    /** FormKit profile of the editor form. */
    public const string FORM_KIT_PROFILE = 'legal_kit';

    /**
     * Prepends the host configuration the kit needs (never overriding what the host set).
     *
     * @param ContainerBuilder $container The container being built
     *
     * @return void Nothing (side effects only)
     */
    public function prepend(ContainerBuilder $container): void
    {
        if ($container->hasExtension('framework')) {
            $container->prependExtensionConfig('framework', [
                'assets' => ['packages' => [Configuration::ALIAS => ['base_path' => self::ASSET_BASE_PATH]]],
            ]);
        }

        $raw       = $this->rawConfig($container);
        $dedicated = $container->hasExtension('doctrine') && self::rawEntityManager($raw) !== null;
        if ($dedicated) {
            // 1.10 (rule 6): the bundle maps its entities on doctrine.entity_manager itself (DoctrineOrmMappingsPass +
            // EntityManagerMappingPass, registered by the bundle class); nothing is prepended to the default manager.
            $container->setParameter(self::DEDICATED_MAPPING_PARAMETER, true);
            if (self::flag($raw, 'versioning')) {
                $container->setParameter(self::DEDICATED_VERSIONING_MAPPING_PARAMETER, true);
            }
            if (self::flag($raw, 'acceptance')) {
                $container->setParameter(self::DEDICATED_ACCEPTANCE_MAPPING_PARAMETER, true);
            }
            $this->disableEntityAutoDiscovery($container, (string) self::rawEntityManager($raw));
        }

        if (!$dedicated && $container->hasExtension('doctrine') && !$this->hostHasKey($container, 'doctrine', ['orm', 'entity_managers'])) {
            $container->prependExtensionConfig('doctrine', ['orm' => ['mappings' => ['NowoLegalKitBundle' => [
                'type'      => 'attribute',
                'is_bundle' => false,
                'dir'       => __DIR__ . '/../Entity',
                'prefix'    => 'Nowo\\LegalKitBundle\\Entity',
            ]]]]);
        }

        if (!$dedicated && $container->hasExtension('doctrine') && !$this->hostHasKey($container, 'doctrine', ['orm', 'entity_managers'])) {
            $mappings = [];
            if (self::flag($raw, 'versioning')) {
                $mappings['NowoLegalKitVersioning'] = ['type' => 'attribute', 'is_bundle' => false, 'dir' => __DIR__ . '/../Versioning/Entity', 'prefix' => 'Nowo\\LegalKitBundle\\Versioning\\Entity'];
            }
            if (self::flag($raw, 'acceptance')) {
                $mappings['NowoLegalKitAcceptance'] = ['type' => 'attribute', 'is_bundle' => false, 'dir' => __DIR__ . '/../Acceptance/Entity', 'prefix' => 'Nowo\\LegalKitBundle\\Acceptance\\Entity'];
            }
            if ($mappings !== []) {
                $container->prependExtensionConfig('doctrine', ['orm' => ['mappings' => $mappings]]);
            }
        }

        if ($container->hasExtension('nowo_form_kit') && !$this->hostHasKey($container, 'nowo_form_kit', ['profiles', self::FORM_KIT_PROFILE])) {
            $container->prependExtensionConfig('nowo_form_kit', ['profiles' => [self::FORM_KIT_PROFILE => [
                'alias'              => self::FORM_KIT_PROFILE,
                'translation_domain' => 'NowoLegalKitBundle',
                'auto_placeholder'   => false,
                'auto_help'          => false,
            ]]]);
        }

        if ($container->hasExtension('nowo_ckeditor5_editor')) {
            $profile = $raw['editor']['ckeditor5_profile'] ?? 'legal';
            if (!$this->hostHasKey($container, 'nowo_ckeditor5_editor', ['profiles', $profile]) && !$this->hostHasKey($container, 'nowo_ckeditor5_editor', ['configs', $profile])) {
                $profiles = [$profile => ['preset' => 'standard', 'toolbar' => true, 'min_height' => '420px']];
                // The editor bundle requires its default profile to exist: keep it when the host defines no profiles.
                if (!$this->hostHasKey($container, 'nowo_ckeditor5_editor', ['profiles', 'default']) && !$this->hostHasKey($container, 'nowo_ckeditor5_editor', ['configs', 'default'])) {
                    $profiles = ['default' => []] + $profiles;
                }
                $container->prependExtensionConfig('nowo_ckeditor5_editor', ['profiles' => $profiles]);
            }
        }

        $prepend = $raw['cookie_consent']['prepend_routes'] ?? 'auto';
        if ($prepend !== false && $container->hasExtension('nowo_cookie_consent')) {
            $this->prependCookieConsent($container, $raw);
        }
    }

    /**
     * Processes the configuration and loads `Resources/config/services.php`.
     *
     * @param array<array<string, mixed>> $configs Raw `nowo_legal_kit` configs
     * @param ContainerBuilder $container The container being built
     *
     * @return void Nothing (side effects only)
     */
    public function load(array $configs, ContainerBuilder $container): void
    {
        /** @var array<string, mixed> $config */
        $config = $this->processConfiguration(new Configuration(), $configs);
        /** @var array{path_prefix: string, default_locale_style: string, legacy_admin_aliases: bool} $routing */
        $routing = $config['routing'];
        /** @var array{materialize: bool, fallback_locale: string|null, date: string} $seed */
        $seed = $config['seed'];
        /** @var array{type: string, ckeditor5_profile: string} $editor */
        $editor = $config['editor'];
        /** @var array{outbound_url_guard: bool|string, ckeditor5_first_pass: bool, allowed_elements: array<string, list<string>>, heading_anchors: list<string>} $sanitizer */
        $sanitizer = $config['sanitizer'];
        /** @var array{builtin_markers: bool, extra_markers: list<string>} $placeholders */
        $placeholders = $config['placeholders'];
        /** @var array{layout_template: string|null, prose_class: string|null, header: array{enabled: bool, logo: bool, home: string|null, sign_in: string|null}, cache: array{max_age: int, shared_max_age: int}} $public */
        $public = $config['public'];
        /** @var array{enabled: bool, path_prefix: string, layout_template: string|null, templates: array{index: string, edit: string, public_page: string}} $webUi */
        $webUi = $config['web_ui'];
        /** @var array{access_roles: list<string>, access_checker: string|null, allow_unauthenticated: bool} $security */
        $security = $config['security'];

        $bundles = $container->hasParameter('kernel.bundles') ? (array) $container->getParameter('kernel.bundles') : [];
        $has     = static fn (string $bundleClass): bool => in_array($bundleClass, $bundles, true);

        $p = Configuration::ALIAS . '.';
        $container->setParameter($p . 'locales', $config['locales']);
        $container->setParameter($p . 'default_locale', $config['default_locale']);
        $container->setParameter($p . 'brand_name', $config['brand_name']);
        $container->setParameter($p . 'pages', $config['pages']);
        $container->setParameter($p . 'slug_requirement', self::slugRequirement($config['pages']));
        $container->setParameter($p . 'routing.path_prefix', $routing['path_prefix']);
        $container->setParameter($p . 'routing.default_locale_style', $routing['default_locale_style']);
        $container->setParameter($p . 'routing.legacy_admin_aliases', $routing['legacy_admin_aliases']);
        $container->setParameter($p . 'seed.materialize', $seed['materialize']);
        $container->setParameter($p . 'seed.fallback_locale', $seed['fallback_locale']);
        $container->setParameter($p . 'seed.date', $seed['date']);
        $container->setParameter($p . 'editor.type', $this->editorType($editor['type'], $has(self::CKEDITOR_BUNDLE)));
        $container->setParameter($p . 'editor.ckeditor5_profile', $editor['ckeditor5_profile']);
        $container->setParameter($p . 'sanitizer.allowed_elements', $sanitizer['allowed_elements']);
        $container->setParameter($p . 'sanitizer.heading_anchors', $sanitizer['heading_anchors']);
        $container->setParameter($p . 'placeholders.builtin_markers', $placeholders['builtin_markers']);
        $container->setParameter($p . 'placeholders.extra_markers', $placeholders['extra_markers']);
        $container->setParameter($p . 'public.layout_template', $public['layout_template']);
        $container->setParameter($p . 'public.prose_class', $public['prose_class']);
        $container->setParameter($p . 'public.header.enabled', $public['header']['enabled']);
        $container->setParameter($p . 'public.header.logo', $public['header']['logo']);
        $container->setParameter($p . 'public.header.home', $public['header']['home']);
        $container->setParameter($p . 'public.header.sign_in', $public['header']['sign_in']);
        $container->setParameter($p . 'public.cache.max_age', $public['cache']['max_age']);
        $container->setParameter($p . 'public.cache.shared_max_age', $public['cache']['shared_max_age']);
        $container->setParameter($p . 'web_ui.enabled', $webUi['enabled']);
        $container->setParameter($p . 'web_ui.path_prefix', $webUi['path_prefix']);
        $container->setParameter($p . 'web_ui.route_path', ltrim($webUi['path_prefix'], '/'));
        $container->setParameter($p . 'web_ui.layout_template', $webUi['layout_template']);
        $container->setParameter($p . 'web_ui.templates', $webUi['templates']);
        $container->setParameter($p . 'web_ui.templates.public_page', $webUi['templates']['public_page']);
        $container->setParameter($p . 'security.access_roles', $security['access_roles']);
        $container->setParameter($p . 'security.access_checker', $security['access_checker']);
        $container->setParameter($p . 'security.allow_unauthenticated', $security['allow_unauthenticated']);
        $container->setParameter($p . 'cookie_consent.installed', $has(self::COOKIE_CONSENT_BUNDLE));

        $container->registerForAutoconfiguration(LegalSeedProviderInterface::class)->addTag(LegalSeedProviderInterface::TAG);
        $container->registerForAutoconfiguration(LegalTokenResolverInterface::class)->addTag(LegalTokenResolverInterface::TAG);

        (new PhpFileLoader($container, new FileLocator(__DIR__ . '/../Resources/config')))->load('services.php');

        /** @var array{source: string} $runtimeSettings */
        $runtimeSettings = $config['runtime_settings'];
        $this->registerConfigProvider($container, $runtimeSettings['source'], $public['cache']['max_age'], $public['cache']['shared_max_age']);

        /** @var array{mode: string} $brand */
        $brand = $config['brand'];
        $this->configureBrand($container, $brand['mode']);
        $this->configureSanitizer($container, $sanitizer, $has);
        $this->configureVersioning($container, $config, $configs);
        $this->configureCommands($container, (bool) ($config['console']['legacy_aliases'] ?? true));

        /** @var array{table_prefix: string, blame: string, accepted_user_classes: list<string>, entity_manager: string|null, private_entity_manager: bool, connection: string|null} $doctrine */
        $doctrine = $config['doctrine'];
        $this->configureEntityManager($container, $doctrine['entity_manager'], $doctrine['blame'], $doctrine['private_entity_manager'], $doctrine['connection']);
        if ($doctrine['table_prefix'] !== '') {
            $container->register(TablePrefixListener::class, TablePrefixListener::class)
                ->setArguments([$doctrine['table_prefix']])
                // Conditional registration (non-empty prefix only): tagged here, not through an attribute.
                ->addTag('doctrine.event_listener', ['event' => 'loadClassMetadata']);
        }
        $this->configureBlame($container, $doctrine['blame'], $doctrine['accepted_user_classes']);
        $this->wireEntityManager($container, $doctrine['entity_manager'], $doctrine['private_entity_manager']);
        /** @var array{status: int|null, retry_after: int|null, commit_tracking: string} $conflictResponse */
        $conflictResponse = $config['conflict_response'];
        $this->registerConflictAnswer($container, $conflictResponse);
        $container->getDefinition(SeedCommand::class)->setArgument('$dispatcher', new Reference('event_dispatcher', ContainerInterface::NULL_ON_INVALID_REFERENCE));

        /** @var array{sitemap: bool|string, head: bool|string} $seo */
        $seo          = $config['seo'];
        $seoKit       = $has(self::SEO_KIT_BUNDLE);
        $defaultStyle = $routing['default_locale_style'];
        if ($seoKit && $seo['sitemap'] !== false && interface_exists(SitemapUrlProviderInterface::class)) {
            $container->register(LegalSitemapProvider::class, LegalSitemapProvider::class)
                ->setAutowired(true)
                ->setArgument('$defaultLocaleStyle', $defaultStyle)
                ->addTag('nowo_seo_kit.sitemap_url_provider');
        }
        if ($seoKit && $seo['head'] !== false && class_exists(SeoRuntime::class)) {
            $container->register(SeoKitHeadListener::class, SeoKitHeadListener::class)
                ->setArguments([new Reference(SeoRuntime::class), new Reference(LegalLocales::class)])
                ->addTag('kernel.event_listener', ['event' => LegalPageRenderEvent::class, 'method' => '__invoke']);
        }
    }

    /**
     * 1.16 (REQ-RUNTIME-004): the settings port. {@see ConfiguredLegalKitConfigProvider} gets the raw configured values
     * (an `%env(int:…)%` placeholder is resolved by the container, never cast here); with
     * `runtime_settings.source: instance_settings` the Instance Settings provider and its `legal_kit` section are
     * registered on top of it. The alias is set here, so a host alias in its own services wins.
     */
    private function registerConfigProvider(ContainerBuilder $container, string $source, mixed $maxAge, mixed $sharedMaxAge): void
    {
        $container->setDefinition(ConfiguredLegalKitConfigProvider::class, new Definition(ConfiguredLegalKitConfigProvider::class, [$maxAge, $sharedMaxAge]));
        $default = ConfiguredLegalKitConfigProvider::class;
        if ($source === 'instance_settings') {
            if (!interface_exists($this->instanceSettingsInterface)) {
                throw new InvalidConfigurationException('nowo_legal_kit.runtime_settings.source is "instance_settings", but nowo-tech/instance-settings-bundle is not installed. Install and enable it, or use source "config".');
            }
            $container->setDefinition(InstanceSettingsLegalKitConfigProvider::class, new Definition(InstanceSettingsLegalKitConfigProvider::class, [
                new Reference(InstanceSettingsInterface::class),
                new Reference(ConfiguredLegalKitConfigProvider::class),
                new Reference('logger', ContainerInterface::NULL_ON_INVALID_REFERENCE),
            ]));
            $container->setDefinition(LegalKitRuntimeSettingsSection::class, (new Definition(LegalKitRuntimeSettingsSection::class))->addTag(NowoInstanceSettingsBundle::SECTION_TAG));
            $default = InstanceSettingsLegalKitConfigProvider::class;
        }
        $container->setAlias(LegalKitConfigProviderInterface::class, $default)->setPublic(true);
    }

    /**
     * 1.10 (rules 6 and 7): the after-commit dispatcher and its DBAL middleware (on the bundle's connection only, see
     * AfterCommitMiddlewarePass), and `doctrine.entity_manager`: every bundle service that takes an entity manager gets
     * that one (the repositories resolve it by entity class: the mapping lives on that manager only). 1.12 (rules 6 and
     * 8): without it, the private entity manager ({@see LegalKitEntityManager}, optionally on `doctrine.connection`)
     * and its boundary subscriber.
     */
    private function configureEntityManager(ContainerBuilder $container, ?string $entityManager, string $blame, bool $private, ?string $connection): void
    {
        if ($entityManager !== null && $blame === Configuration::BLAME_RELATION) {
            throw new InvalidConfigurationException(sprintf('nowo_legal_kit.doctrine.entity_manager "%s" needs nowo_legal_kit.doctrine.blame: actor_id or none: the default "relation" blame points at your user entity, which the bundle\'s own entity manager does not map.', $entityManager));
        }
        if ($connection !== null && ($entityManager !== null || !$private)) {
            throw new InvalidConfigurationException(sprintf('nowo_legal_kit.doctrine.connection "%s" sets the connection of the bundle\'s private entity manager: remove doctrine.entity_manager (that manager has its own connection) and keep private_entity_manager true.', $connection));
        }
        if ($connection !== null && $blame === Configuration::BLAME_RELATION) {
            throw new InvalidConfigurationException(sprintf('nowo_legal_kit.doctrine.connection "%s" needs nowo_legal_kit.doctrine.blame: actor_id or none: the default "relation" blame is a foreign key to your user table, which another connection does not hold.', $connection));
        }
        $private = $private && $entityManager === null;
        $container->setParameter(self::ENTITY_MANAGER_PARAMETER, $entityManager);
        $container->setParameter(self::CONNECTION_PARAMETER, $connection);
        $container->setParameter(self::PRIVATE_ENTITY_MANAGER_PARAMETER, $private);
        if ($private) {
            // 1.12 (rule 6): the bundle never flushes the application's managers (see LegalKitEntityManager).
            $container->register(LegalKitEntityManager::class, LegalKitEntityManager::class)
                ->setArguments([new Reference('doctrine'), $connection])
                ->addTag('kernel.reset', ['method' => 'reset']);
            $container->register(LegalKitManagerRegistry::class, LegalKitManagerRegistry::class)
                ->setArguments([new Reference('doctrine'), new Reference(LegalKitEntityManager::class)]);
            $container->register(LegalKitEntityManagerSubscriber::class, LegalKitEntityManagerSubscriber::class)
                ->setArguments([new Reference(LegalKitEntityManager::class)])
                ->addTag('kernel.event_subscriber');
        }
        if ($entityManager !== null) {
            // LG-LK-M1: recover (reset when closed) and clear the bundle's own manager at every unit-of-work boundary.
            // Tagged as a subscriber by EntityManagerMappingPass only once the manager is known to be the bundle's own.
            $container->register(OwnEntityManagerSubscriber::class, OwnEntityManagerSubscriber::class)
                ->setArguments([new Reference('doctrine'), $entityManager]);
        }
        $container->register(AfterCommitEventDispatcher::class, AfterCommitEventDispatcher::class)
            ->setArguments([
                new Reference('event_dispatcher', ContainerInterface::NULL_ON_INVALID_REFERENCE),
                new Reference('logger', ContainerInterface::NULL_ON_INVALID_REFERENCE),
                null, // the bundle connection (lazy), set by AfterCommitMiddlewarePass
            ])
            ->addTag('kernel.reset', ['method' => 'reset'])
            // Safe points of the committed events: the end of the request / command / message, and postFlush.
            ->addTag('kernel.event_subscriber')
            ->addTag('doctrine.event_listener', ['event' => 'postFlush']);
        $container->setAlias(LegalPendingEventsInterface::class, AfterCommitEventDispatcher::class)->setPublic(true);
        $container->register(AfterCommitMiddleware::class, AfterCommitMiddleware::class)
            ->setArguments($private
                // 1.12: the private manager is also told about rollbacks (it is replaced after one).
                ? [new Reference(AfterCommitEventDispatcher::class), new Reference(LegalKitEntityManager::class)]
                : [new Reference(AfterCommitEventDispatcher::class)])
            ->addTag('doctrine.middleware');

        if ($container->hasExtension('doctrine') && $container->hasParameter(self::DEDICATED_MAPPING_PARAMETER) !== ($entityManager !== null)) {
            throw new InvalidConfigurationException('nowo_legal_kit.doctrine.entity_manager must be a literal manager name set in the host configuration (config/packages/nowo_legal_kit.yaml): the entity mapping is decided before the configuration is processed.');
        }
    }

    /**
     * 1.14 (REQ-RUNTIME-003 rule 6): 409 (or 503) + CONFLICT_001 / CONFLICT_002 instead of a 500 for lock conflicts on
     * the bundle's routes. Unset options follow transaction-doctrine's policy service when its bundle is registered.
     *
     * Commit tracking (`conflict_response.commit_tracking`): `bundle` (default) and `all` register transaction-doctrine's
     * commit-tracking middleware; {@see AfterCommitMiddlewarePass} scopes it to the bundle's connection (`bundle`, the
     * connection the after-commit middleware follows), or drops it and reuses transaction-doctrine's own ledger when
     * that bundle's `commit_detection` is on (audit UE-CF-1: never a second wrapper, never every host connection by
     * default). `off` registers neither the ledger nor the middleware.
     *
     * @param array{status: int|null, retry_after: int|null, commit_tracking: string} $conflictResponse
     */
    private function registerConflictAnswer(ContainerBuilder $container, array $conflictResponse): void
    {
        $container->setParameter(self::COMMIT_TRACKING_PARAMETER, $conflictResponse['commit_tracking']);
        $tracking = $conflictResponse['commit_tracking'] !== 'off';
        if ($tracking) {
            $container->register(self::COMMIT_LEDGER_SERVICE, CommitLedger::class);
            $container->register(self::COMMIT_TRACKING_MIDDLEWARE, CommitTrackingMiddleware::class)
                ->setArguments([new Reference(self::COMMIT_LEDGER_SERVICE)])
                ->addTag('doctrine.middleware');
        }

        $policy = $conflictResponse['status'] === null && $conflictResponse['retry_after'] === null
            ? new Reference(ConflictResponsePolicy::class, ContainerInterface::NULL_ON_INVALID_REFERENCE)
            : new Definition(ConflictResponsePolicy::class, [
                $conflictResponse['status'] ?? ConflictResponsePolicy::STATUS_CONFLICT,
                $conflictResponse['retry_after'] ?? ConflictResponsePolicy::DEFAULT_RETRY_AFTER,
            ]);

        $container->register(LegalKitConflictListener::class, LegalKitConflictListener::class)
            ->setArguments([
                $policy,
                $tracking ? new Reference(self::COMMIT_LEDGER_SERVICE) : null,
                new Reference('request_stack', ContainerInterface::NULL_ON_INVALID_REFERENCE),
            ])
            ->addTag('kernel.event_listener', ['event' => KernelEvents::REQUEST, 'method' => 'onRequest', 'priority' => LegalKitConflictListener::REQUEST_PRIORITY])
            ->addTag('kernel.event_listener', ['event' => KernelEvents::EXCEPTION, 'method' => 'onException', 'priority' => LegalKitConflictListener::PRIORITY]);
    }

    /**
     * Points the `$entityManager` argument of the bundle services at `doctrine.entity_manager`, or (1.12) at the
     * private manager and the repositories at its registry (after every service is registered).
     */
    private function wireEntityManager(ContainerBuilder $container, ?string $entityManager, bool $private): void
    {
        if ($entityManager === null && $private) {
            $reference = new Reference(LegalKitEntityManager::class);
            foreach (self::REPOSITORY_SERVICES as $service) {
                if ($container->hasDefinition($service)) {
                    $container->getDefinition($service)->setArgument('$registry', new Reference(LegalKitManagerRegistry::class));
                }
            }
        } elseif ($entityManager !== null) {
            $reference = new Reference(sprintf('doctrine.orm.%s_entity_manager', $entityManager));
        } else {
            return;
        }
        foreach (self::ENTITY_MANAGER_SERVICES as $service) {
            if ($container->hasDefinition($service)) {
                $container->getDefinition($service)->setArgument('$entityManager', $reference);
            }
        }
    }

    /**
     * DoctrineBundle 3.4 `auto_discover_entities` is on by default for a manager without `mappings` and `auto_mapping`,
     * which is how the bundle's own manager is declared (the bundle maps its entities on it in a compiler pass): its
     * default driver would claim every entity class and {@see EntityManagerMappingPass} would refuse the manager as
     * shared. Turns it off on that manager, through DoctrineBundle's configuration, unless the host set it (an explicit
     * `true` keeps failing the build) or the manager is not declared (the pass reports it). Appended, not prepended: a
     * prepended entry would make the bundle manager the first one, i.e. the default one when
     * `doctrine.orm.default_entity_manager` is not set.
     */
    private function disableEntityAutoDiscovery(ContainerBuilder $container, string $manager): void
    {
        if (!$this->hostHasKey($container, 'doctrine', ['orm', 'entity_managers', $manager])
            || $this->hostHasKey($container, 'doctrine', ['orm', 'entity_managers', $manager, 'auto_discover_entities'])
            || !$this->supportsEntityAutoDiscovery()) {
            return;
        }

        $container->loadFromExtension('doctrine', ['orm' => ['entity_managers' => [$manager => ['auto_discover_entities' => false]]]]);
    }

    /**
     * Whether the installed DoctrineBundle has the per-manager `auto_discover_entities` option (3.4+).
     */
    private function supportsEntityAutoDiscovery(): bool
    {
        if (!class_exists(DoctrineConfiguration::class)) {
            return false;
        }
        $tree     = (new DoctrineConfiguration(false))->getConfigTreeBuilder()->buildTree();
        $orm      = $tree instanceof ArrayNode ? ($tree->getChildren()['orm'] ?? null) : null;
        $managers = $orm instanceof ArrayNode ? ($orm->getChildren()['entity_managers'] ?? null) : null;
        $manager  = $managers instanceof PrototypedArrayNode ? $managers->getPrototype() : null;

        return $manager instanceof ArrayNode && isset($manager->getChildren()['auto_discover_entities']);
    }

    /**
     * The literal, non-empty `doctrine.entity_manager` of the merged raw configuration (null = not set).
     *
     * @param array<string, mixed> $raw Merged raw configuration
     */
    public static function rawEntityManager(array $raw): ?string
    {
        $doctrine = $raw['doctrine'] ?? null;
        $name     = is_array($doctrine) ? ($doctrine['entity_manager'] ?? null) : null;

        return is_string($name) && $name !== '' ? $name : null;
    }

    /**
     * `doctrine.blame`: `relation` (default) keeps AuditKit's ManyToOne untouched and registers nothing; `actor_id` /
     * `none` rewrite the mapping, and `actor_id` stamps string actor ids through {@see LegalActorIdResolverInterface}.
     *
     * @param string $mode `doctrine.blame`
     * @param list<string> $acceptedUserClasses `doctrine.accepted_user_classes`
     */
    private function configureBlame(ContainerBuilder $container, string $mode, array $acceptedUserClasses): void
    {
        $container->setParameter(Configuration::ALIAS . '.doctrine.blame', $mode);
        if ($mode === Configuration::BLAME_RELATION) {
            return;
        }
        $container->register(BlameMappingListener::class, BlameMappingListener::class)
            ->setArguments([$mode])
            ->addTag('doctrine.event_listener', ['event' => 'loadClassMetadata']);
        if ($mode !== Configuration::BLAME_ACTOR_ID) {
            return;
        }
        $container->register(SecurityLegalActorIdResolver::class, SecurityLegalActorIdResolver::class)
            ->setArguments([new Reference('security.token_storage', ContainerInterface::NULL_ON_INVALID_REFERENCE), $acceptedUserClasses]);
        // Alias: a host service definition / alias for the interface wins over this one.
        $container->setAlias(LegalActorIdResolverInterface::class, SecurityLegalActorIdResolver::class);
        $container->register(ActorIdBlameListener::class, ActorIdBlameListener::class)
            ->setArguments([new Reference(LegalActorIdResolverInterface::class)])
            ->addTag('doctrine.event_listener', ['event' => 'onFlush']);
        $container->getDefinition(LegalDocumentPortability::class)->setArgument('$actorIds', new Reference(LegalActorIdResolverInterface::class));
    }

    /**
     * Spec 220 S5: the brand consumer, only with `brand.mode: auto` and nowo-tech/brand-contracts installed. The
     * provider is an optional reference: without a BrandProviderInterface service `%brand%` stays `brand_name`, and the
     * public page keeps its 1.5 cache headers.
     *
     * @param string $mode `brand.mode`
     */
    private function configureBrand(ContainerBuilder $container, string $mode): void
    {
        if ($mode !== Configuration::BRAND_AUTO || !interface_exists(BrandProviderInterface::class)) {
            return;
        }

        $container->register(LegalBrand::class, LegalBrand::class)
            ->setArguments([
                new Reference(BrandProviderInterface::class, ContainerInterface::NULL_ON_INVALID_REFERENCE),
                new Reference('logger', ContainerInterface::NULL_ON_INVALID_REFERENCE),
            ]);
        $container->getDefinition(BuiltinTokenResolver::class)->setArgument('$brand', new Reference(LegalBrand::class));
        $container->getDefinition(LegalPageController::class)->setArgument('$brand', new Reference(LegalBrand::class));
        $container->getDefinition(LegalPublicHeader::class)->setArgument('$brand', new Reference(LegalBrand::class));
    }

    /**
     * Whether a raw `nowo_legal_kit.<section>.enabled` is the literal true (the Doctrine mapping is decided at prepend
     * time, before parameters or env vars are resolved).
     *
     * @param array<string, mixed> $raw Merged raw configuration
     */
    public static function flag(array $raw, string $section): bool
    {
        $node = $raw[$section] ?? null;

        return is_array($node) && ($node['enabled'] ?? false) === true;
    }

    /**
     * Route requirement of the enabled slugs (`notice|privacy|…`).
     *
     * @param mixed $pages Processed `pages` configuration
     *
     * @return string The requirement
     */
    public static function slugRequirement(mixed $pages): string
    {
        $slugs = [];
        foreach (is_array($pages) ? $pages : [] as $slug => $options) {
            if (!is_array($options) || ($options['enabled'] ?? true) !== false) {
                $slugs[] = preg_quote((string) $slug, '#');
            }
        }

        return $slugs === [] ? '(?!)' : implode('|', $slugs);
    }

    /**
     * Returns the configuration alias (`nowo_legal_kit`).
     *
     * @return string The value
     */
    public function getAlias(): string
    {
        return Configuration::ALIAS;
    }

    /**
     * Versioning (`versioning.enabled`) and acceptance (`acceptance.enabled` / `enforce`) services: registered only
     * when enabled, so a host that does not opt in gets the 1.3 container and schema.
     *
     * @param array<string, mixed> $config Processed configuration
     * @param array<array<string, mixed>> $configs Raw configs (literal-boolean check)
     */
    private function configureVersioning(ContainerBuilder $container, array $config, array $configs): void
    {
        /** @var array{date: string, revision: string|null, snapshots_dir: string} $seed */
        $seed = $config['seed'];
        /** @var array{enabled: bool, publisher_checker: string|null} $versioning */
        $versioning = $config['versioning'];
        /** @var array{enabled: bool, enforce: bool, subject_resolver: string|null, exempt_routes: list<string>, exempt_paths: list<string>, context_cookies: list<string>, non_html: string, default_target: string|null, logout_route: string|null, layout_template: string|null, template: string, cache_pool: string|null, action_log: bool} $acceptance */
        $acceptance = $config['acceptance'];
        /** @var array{path_prefix: string, default_locale_style: string} $routing */
        $routing = $config['routing'];
        /** @var array{table_prefix: string} $doctrine */
        $doctrine = $config['doctrine'];
        $p        = Configuration::ALIAS . '.';

        $raw = [];
        foreach ($configs as $one) {
            foreach (['versioning', 'acceptance'] as $section) {
                if (is_array($one[$section] ?? null) && array_key_exists('enabled', $one[$section])) {
                    $raw[$section] = ['enabled' => $one[$section]['enabled']];
                }
            }
        }
        foreach (['versioning' => $versioning['enabled'], 'acceptance' => $acceptance['enabled']] as $section => $enabled) {
            if ($enabled && !self::flag($raw, $section)) {
                throw new InvalidConfigurationException(sprintf('nowo_legal_kit.%s.enabled must be the literal true (the Doctrine mapping is decided before parameters and env vars resolve).', $section));
            }
        }

        $revision = $seed['revision'] ?? $seed['date'];
        $container->setParameter($p . 'seed.revision', $revision);
        $container->setParameter($p . 'seed.snapshots_dir', $seed['snapshots_dir']);
        $container->setParameter($p . 'versioning.enabled', $versioning['enabled']);
        $container->setParameter($p . 'acceptance.enabled', $acceptance['enabled']);
        $container->setParameter($p . 'acceptance.enforce', $acceptance['enforce']);
        $container->setParameter($p . 'acceptance.action_log', $acceptance['action_log']);
        $container->getDefinition(LegalRouteLoader::class)
            ->setArgument('$versioning', $versioning['enabled'])
            ->setArgument('$acceptance', $acceptance['enabled']);
        if (!$versioning['enabled']) {
            return;
        }

        $register = static fn (string $id, ?string $class = null): Definition => $container->register($id, $class ?? $id)->setAutowired(true)->setAutoconfigured(true);
        $register(VersioningMappingListener::class)->setAutoconfigured(false)->addTag('doctrine.event_listener', ['event' => 'loadClassMetadata']);
        $register(LegalSeedHasher::class)
            ->setArgument('$sanitizer', new Reference(LegalHtmlSanitizerInterface::class))
            ->setArgument('$catalog', new Reference(LegalPageCatalogInterface::class))
            ->setArgument('$pathPrefix', $routing['path_prefix']);
        $register(LegalPageVersionRepository::class);
        $register(LegalPageVersions::class)
            ->setArgument('$cache', $acceptance['cache_pool'] !== null && $acceptance['cache_pool'] !== '' ? new Reference($acceptance['cache_pool'], ContainerInterface::NULL_ON_INVALID_REFERENCE) : null)
            ->setArgument('$dispatcher', new Reference('event_dispatcher', ContainerInterface::NULL_ON_INVALID_REFERENCE))
            ->setArgument('$tablePrefix', $doctrine['table_prefix'])
            ->setPublic(true);
        // 1.10 (rule 1): the DTO port of the versions.
        $container->setAlias(LegalPageVersionsInterface::class, LegalPageVersions::class)->setPublic(true);
        $register(LegalSeedTracker::class)->setArgument('$revision', $revision);
        $register(SeedSnapshotStore::class)->setArgument('$directory', $seed['snapshots_dir']);
        $register(LegalSeedUpgrader::class)->setArgument('$dispatcher', new Reference('event_dispatcher', ContainerInterface::NULL_ON_INVALID_REFERENCE));
        $register(SnapshotSeedCommand::class);
        $register(UpgradeSeedCommand::class);
        $register(AccessLegalVersionPublisherChecker::class);
        $container->setParameter($p . 'versioning.publisher_checker', $versioning['publisher_checker']);
        $register(LegalSeedCompareController::class)
            ->setAutoconfigured(false)
            ->addTag('controller.service_arguments')
            ->setPublic(true)
            ->setArgument('$layoutTemplate', '%' . $p . 'web_ui.layout_template%');

        $container->getDefinition(LegalDocumentAdminController::class)
            ->setArgument('$seedTracker', new Reference(LegalSeedTracker::class))
            ->setArgument('$versions', new Reference(LegalPageVersions::class))
            ->setArgument('$publisherChecker', new Reference(LegalVersionPublisherCheckerInterface::class, ContainerInterface::NULL_ON_INVALID_REFERENCE))
            ->setArgument('$entityManager', new Reference('doctrine.orm.entity_manager'));
        $container->getDefinition(LegalDocumentResolver::class)->setArgument('$versions', new Reference(LegalPageVersions::class));
        $container->getDefinition(LegalKitExtension::class)->setArgument('$seedRevision', $revision);
        $container->getDefinition(SeedCommand::class)->setArgument('$seedTracker', new Reference(LegalSeedTracker::class));
        $container->getDefinition(LegalDocumentPortability::class)->setArgument('$seedTracker', new Reference(LegalSeedTracker::class));
        $container->getDefinition(DoctorCommand::class)->setArgument('$documents', new Reference(LegalDocumentRepository::class));

        if (!$acceptance['enabled']) {
            return;
        }
        /** @var string $resolver */
        $resolver = $acceptance['subject_resolver'];
        $container->registerForAutoconfiguration(LegalAcceptanceExemptionInterface::class)->addTag(LegalAcceptanceExemptionInterface::TAG);
        $container->registerForAutoconfiguration(LegalAcceptanceRequestExemptionInterface::class)->addTag(LegalAcceptanceRequestExemptionInterface::TAG);
        $register(LegalAcceptanceRepository::class);
        $container->getDefinition(LegalDocumentAdminController::class)->setArgument('$acceptances', new Reference(LegalAcceptanceRepository::class));
        // 1.10 (rule 7): LegalAcceptedEvent / LegalAcceptancesErasedEvent after the outermost commit (dropped on rollback).
        $register(LegalAcceptanceManager::class)
            ->setArgument('$dispatcher', new Reference(AfterCommitEventDispatcher::class))
            ->setPublic(true);
        $container->setAlias(LegalAcceptanceManagerInterface::class, LegalAcceptanceManager::class)->setPublic(true);
        $register(CurrentLegalSubject::class)
            ->setArgument('$resolver', new Reference($resolver))
            ->setArgument('$tokenStorage', new Reference('security.token_storage', ContainerInterface::NULL_ON_INVALID_REFERENCE));
        $register(RelativeTargetValidator::class)->setArgument('$acceptPath', rtrim($routing['path_prefix'], '/') . '/' . Configuration::ACCEPTANCE_PATH);
        $register(AcceptanceRequestMatcher::class)
            ->setArgument('$exemptRoutes', $acceptance['exempt_routes'])
            ->setArgument('$exemptPaths', $acceptance['exempt_paths'])
            ->setArgument('$voters', new TaggedIteratorArgument(LegalAcceptanceExemptionInterface::TAG))
            ->setArgument('$requestVoters', new TaggedIteratorArgument(LegalAcceptanceRequestExemptionInterface::TAG))
            ->setArgument('$contextCookies', array_values(array_unique($acceptance['context_cookies'])));
        $register(VerifyAcceptanceHashCommand::class);
        $register(LegalAcceptanceType::class);
        $register(LegalAcceptanceController::class)
            ->setAutoconfigured(false)
            ->addTag('controller.service_arguments')
            ->setPublic(true)
            ->setArgument('$template', $acceptance['template'])
            ->setArgument('$layoutTemplate', $acceptance['layout_template'])
            ->setArgument('$defaultTarget', $acceptance['default_target'])
            ->setArgument('$logoutRoute', $acceptance['logout_route'])
            ->setArgument('$logoutUrls', new Reference('security.logout_url_generator', ContainerInterface::NULL_ON_INVALID_REFERENCE))
            ->setArgument('$defaultLocaleStyle', $routing['default_locale_style']);
        if ($acceptance['enforce']) {
            $register(AcceptanceGateSubscriber::class)
                ->setArgument('$nonHtml', $acceptance['non_html'])
                ->setArgument('$defaultLocaleStyle', $routing['default_locale_style']);
        }
        /** @var array{enabled: bool, subject_resolver: string|null} $personalData */
        $personalData = $config['personal_data'];
        $this->configurePersonalData($container, $personalData, $resolver);
    }

    /**
     * 1.11: the subject SPI of the personal-data adapters and, with UserKit installed, the `legal_acceptances` eraser
     * and export section (`personal_data.enabled: true`, opt-in since LY-L1; acceptance on).
     *
     * @param array{enabled: bool, subject_resolver: string|null} $personalData `personal_data`
     * @param string $acceptanceResolver Service id of `acceptance.subject_resolver`
     */
    private function configurePersonalData(ContainerBuilder $container, array $personalData, string $acceptanceResolver): void
    {
        $container->setParameter(Configuration::ALIAS . '.personal_data.enabled', $personalData['enabled']);
        if (!$personalData['enabled']) {
            return;
        }
        $container->register(AcceptanceSubjectPersonalDataResolver::class, AcceptanceSubjectPersonalDataResolver::class)
            ->setArguments([new Reference($acceptanceResolver)]);
        $custom = $personalData['subject_resolver'];
        $container->setAlias(LegalPersonalDataSubjectResolverInterface::class, $custom !== null && $custom !== '' ? $custom : AcceptanceSubjectPersonalDataResolver::class)->setPublic(true);
        if (!interface_exists(PersonalDataEraserInterface::class)) {
            return; // @codeCoverageIgnore
        }
        $arguments = [new Reference(LegalAcceptanceManagerInterface::class), new Reference(LegalPersonalDataSubjectResolverInterface::class)];
        $container->register(LegalAcceptancesPersonalDataEraser::class, LegalAcceptancesPersonalDataEraser::class)
            ->setArguments($arguments)
            ->addTag(self::USER_KIT_ERASER_TAG, ['priority' => LegalAcceptancesPersonalDataEraser::PRIORITY]);
        $container->register(LegalAcceptancesPersonalDataExportProvider::class, LegalAcceptancesPersonalDataExportProvider::class)
            ->setArguments($arguments)
            ->addTag(self::USER_KIT_EXPORT_PROVIDER_TAG, ['priority' => LegalAcceptancesPersonalDataExportProvider::PRIORITY]);
    }

    /**
     * @param array{outbound_url_guard: bool|string, ckeditor5_first_pass: bool, allowed_elements: array<string, list<string>>, heading_anchors: list<string>} $sanitizer
     * @param callable(string): bool $has
     */
    private function configureSanitizer(ContainerBuilder $container, array $sanitizer, callable $has): void
    {
        $definition = $container->getDefinition('nowo_legal_kit.url_policy');
        $guard      = $sanitizer['outbound_url_guard'];
        if ($guard === true || ($guard === 'auto' && $has(self::OUTBOUND_URL_GUARD_BUNDLE) && class_exists(OutboundUrlGuard::class))) {
            $definition->setArgument('$guard', new Reference(OutboundUrlGuard::class));
        }

        $firstPass = $sanitizer['ckeditor5_first_pass'];
        if ($firstPass && class_exists(AllowlistCkeditor5HtmlSanitizer::class)) {
            $container->register('nowo_legal_kit.ckeditor5_strict_sanitizer', AllowlistCkeditor5HtmlSanitizer::class)->setArguments([false]);
            $container->getDefinition('nowo_legal_kit.sanitizer')->setArgument('$firstPass', new Reference('nowo_legal_kit.ckeditor5_strict_sanitizer'));
        }
    }

    /**
     * Legacy console aliases (#[AsCommand] aliases) are dropped with `console.legacy_aliases: false`: the command is
     * then tagged explicitly with its name only.
     */
    private function configureCommands(ContainerBuilder $container, bool $legacyAliases): void
    {
        if ($legacyAliases) {
            return;
        }
        foreach ([CheckPlaceholdersCommand::class, AdaptSeedCommand::class] as $command) {
            $container->getDefinition($command)->setAutoconfigured(false)->addTag('console.command', ['command' => $command::NAME]);
        }
    }

    private function editorType(string $type, bool $ckeditorBundle): string
    {
        if ($type !== 'auto') {
            return $type;
        }

        return $ckeditorBundle && class_exists(Ckeditor5EditorType::class) ? 'ckeditor5' : 'textarea';
    }

    /**
     * Legal routes in CookieConsent: no auto-open on legal pages (disabled_routes), render whitelist (when the host
     * uses one) and `legal_privacy` as the modal privacy link fallback (CookieConsent 1.17+ `privacy_route`).
     *
     * @param array<string, mixed> $raw Merged raw nowo_legal_kit config
     */
    private function prependCookieConsent(ContainerBuilder $container, array $raw): void
    {
        $pages = $raw['pages'] ?? null;
        $pages = (is_array($pages) ? $pages : []) + array_fill_keys(Configuration::DEFAULT_PAGES, []);
        $slugs = [];
        foreach ($pages as $slug => $options) {
            if (!is_array($options) || ($options['enabled'] ?? true) !== false) {
                $slugs[] = (string) $slug;
            }
        }
        $routes = [];
        foreach ($slugs as $slug) {
            $routes[] = 'legal_' . $slug;
            $routes[] = 'legal_' . $slug . '_unlocalized';
            $routes[] = 'legal_' . $slug . '_bare';
        }

        $prepend = ['disabled_routes' => $routes];
        if ($this->hostRenderWhitelist($container)) {
            $prepend['render_routes'] = ['legal_*'];
        }
        if (in_array('privacy', $slugs, true) && $this->cookieConsentHasPrivacyRoute() && !$this->hostHasKey($container, 'nowo_cookie_consent', ['privacy_route'])) {
            $prepend['privacy_route'] = 'legal_privacy';
        }
        $container->prependExtensionConfig('nowo_cookie_consent', $prepend);
    }

    private function hostRenderWhitelist(ContainerBuilder $container): bool
    {
        foreach ($container->getExtensionConfig('nowo_cookie_consent') as $config) {
            if (isset($config['render_routes']) && is_array($config['render_routes']) && $config['render_routes'] !== []) {
                return true;
            }
        }

        return false;
    }

    /**
     * Whether the installed CookieConsentBundle has the `privacy_route` config fallback (1.17+).
     */
    private function cookieConsentHasPrivacyRoute(): bool
    {
        $class = $this->cookieConsentConfiguration;
        if (!is_a($class, ConfigurationInterface::class, true)) {
            return false;
        }
        try {
            $tree = (new $class())->getConfigTreeBuilder()->buildTree();
        } catch (Throwable) {
            return false;
        }

        return $tree instanceof ArrayNode && isset($tree->getChildren()['privacy_route']);
    }

    /**
     * Whether any host config of `$extension` defines the nested key path.
     *
     * @param list<string> $path
     */
    private function hostHasKey(ContainerBuilder $container, string $extension, array $path): bool
    {
        foreach ($container->getExtensionConfig($extension) as $config) {
            $node  = $config;
            $found = true;
            foreach ($path as $key) {
                if (!is_array($node) || !array_key_exists($key, $node)) {
                    $found = false;

                    break;
                }
                $node = $node[$key];
            }
            if ($found) {
                return true;
            }
        }

        return false;
    }

    /**
     * The raw nowo_legal_kit configs merged shallowly (prepend runs before processing; only plain keys are read).
     *
     * @return array<string, mixed>
     */
    private function rawConfig(ContainerBuilder $container): array
    {
        $merged = [];
        foreach ($container->getExtensionConfig(Configuration::ALIAS) as $config) {
            foreach ($config as $key => $value) {
                $merged[$key] = is_array($value) && is_array($merged[$key] ?? null) ? $value + $merged[$key] : $value;
            }
        }

        return $merged;
    }
}
