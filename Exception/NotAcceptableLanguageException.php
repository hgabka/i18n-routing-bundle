<?php

namespace JMS\I18nRoutingBundle\Exception;

class NotAcceptableLanguageException extends NotAcceptableException
{
    /**
     * @param list<string> $availableLanguages
     */
    public function __construct(private readonly string $requestedLanguage, private readonly array $availableLanguages)
    {
        parent::__construct(sprintf('The requested language "%s" was not available. Available languages: "%s"', $requestedLanguage, implode(', ', $availableLanguages)));
    }

    public function getRequestedLanguage(): string
    {
        return $this->requestedLanguage;
    }

    /**
     * @return list<string>
     */
    public function getAvailableLanguages(): array
    {
        return $this->availableLanguages;
    }
}
