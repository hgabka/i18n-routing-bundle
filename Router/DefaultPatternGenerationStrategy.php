<?php

namespace JMS\I18nRoutingBundle\Router;

use Symfony\Component\Routing\Route;
use Symfony\Component\Routing\RouteCollection;
use Symfony\Component\Translation\Exception\InvalidArgumentException;
use Symfony\Component\Translation\TranslatorBagInterface;
use Symfony\Contracts\Translation\TranslatorInterface;

/**
 * The default strategy supports 3 different scenarios, and makes use of the
 * Symfony2 Translator Component.
 *
 * @author Johannes M. Schmitt <schmittjoh@gmail.com>
 */
readonly class DefaultPatternGenerationStrategy implements PatternGenerationStrategyInterface
{
    public const string STRATEGY_PREFIX = 'prefix';
    public const string STRATEGY_PREFIX_EXCEPT_DEFAULT = 'prefix_except_default';
    public const string STRATEGY_CUSTOM = 'custom';

    /**
     * @param array<int, string> $locales
     */
    public function __construct(
        private readonly string $strategy,
        private readonly TranslatorInterface&TranslatorBagInterface $translator,
        private readonly array $locales,
        private readonly string $cacheDir,
        private readonly string $translationDomain = 'routes',
        private readonly string $defaultLocale = 'en',
    ) {
    }

    /**
     * {@inheritDoc}
     *
     * @throws InvalidArgumentException
     * @throws \InvalidArgumentException
     */
    public function generateI18nPatterns(string $routeName, Route $route): array
    {
        $patterns = [];
        foreach ($route->getOption('i18n_locales') ?: $this->locales as $locale) {
            // Check if the route is translated in the catalogue (translating a missing route would be logged as an error).
            if (!$this->translator->getCatalogue($locale)->has($routeName, $this->translationDomain)) {
                $i18nPattern = $route->getPath();
            } else {
                $i18nPattern = $this->translator->trans($routeName, [], $this->translationDomain, $locale);
            }

            // prefix with locale if requested
            if (self::STRATEGY_PREFIX === $this->strategy
                || (self::STRATEGY_PREFIX_EXCEPT_DEFAULT === $this->strategy && $this->defaultLocale !== $locale)) {
                $i18nPattern = '/' . $locale . $i18nPattern;
                if (null !== $route->getOption('i18n_prefix')) {
                    $i18nPattern = $route->getOption('i18n_prefix') . $i18nPattern;
                }
            }

            $patterns[$i18nPattern][] = $locale;
        }

        return $patterns;
    }

    /**
     * {@inheritDoc}
     */
    public function addResources(RouteCollection $i18nCollection): void
    {
        foreach ($this->locales as $locale) {
            $metadata = $this->cacheDir . '/translations/catalogue.' . $locale . '.php.meta';
            $contents = file_exists($metadata) ? file_get_contents($metadata) : false;
            if (false !== $contents) {
                foreach (unserialize($contents) as $resource) {
                    $i18nCollection->addResource($resource);
                }
            }
        }
    }
}
