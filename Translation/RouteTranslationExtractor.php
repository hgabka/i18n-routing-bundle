<?php

namespace JMS\I18nRoutingBundle\Translation;

use JMS\I18nRoutingBundle\Router\I18nRouter;
use JMS\I18nRoutingBundle\Router\RouteExclusionStrategyInterface;
use JMS\TranslationBundle\Model\Message;
use JMS\TranslationBundle\Model\MessageCatalogue;
use JMS\TranslationBundle\Translation\ExtractorInterface;
use Symfony\Component\Routing\RouterInterface;

class RouteTranslationExtractor implements ExtractorInterface
{
    private string $domain = 'routes';

    public function __construct(private readonly RouterInterface $router, private readonly RouteExclusionStrategyInterface $routeExclusionStrategy)
    {
    }

    public function setDomain(string $domain): void
    {
        $this->domain = $domain;
    }

    public function extract(): MessageCatalogue
    {
        $catalogue = new MessageCatalogue();

        $collection = $this->router instanceof I18nRouter ? $this->router->getOriginalRouteCollection()
            : $this->router->getRouteCollection();

        foreach ($collection->all() as $name => $route) {
            if ($this->routeExclusionStrategy->shouldExcludeRoute($name, $route)) {
                continue;
            }

            $message = new Message($name, $this->domain);
            $message->setDesc($route->getPath());
            $catalogue->add($message);
        }

        return $catalogue;
    }
}
