<?php

namespace JMS\I18nRoutingBundle\Router;

use Symfony\Component\HttpFoundation\Exception\BadRequestException;
use Symfony\Component\HttpFoundation\Exception\SessionNotFoundException;
use Symfony\Component\HttpFoundation\Exception\SuspiciousOperationException;
use Symfony\Component\HttpFoundation\Request;

/**
 * Default Locale Resolver.
 *
 * These checks are performed by this method:
 *
 *     1. Check if the host is associated with a specific locale
 *     2. Check for a query parameter named "hl"
 *     3. Check for a locale in the session
 *     4. Check for a cookie named "hl"
 *     5. Check the Accept header for supported languages
 *
 * @author Johannes M. Schmitt <schmittjoh@gmail.com>
 */
readonly class DefaultLocaleResolver implements LocaleResolverInterface
{
    /**
     * @param array<string, string> $hostMap
     */
    public function __construct(private string $cookieName, private readonly array $hostMap = [])
    {
    }

    /**
     * {@inheritDoc}
     *
     * @throws BadRequestException
     * @throws SessionNotFoundException
     * @throws SuspiciousOperationException
     */
    public function resolveLocale(Request $request, array $availableLocales): ?string
    {
        if ($this->hostMap && isset($this->hostMap[$host = $request->getHost()])) {
            return $this->hostMap[$host];
        }

        // if a locale has been specifically set as a query parameter, use it
        // (the raw value: a hostile ?hl[]=x must be ignored, the typed getter would answer it with a 400)
        $hostLanguage = $request->query->all()['hl'] ?? null;
        if (is_string($hostLanguage) && preg_match('#^[a-z]{2}(?:_[a-z]{2})?$#i', $hostLanguage)) {
            return $hostLanguage;
        }

        // check if a session exists, and if it contains a locale
        if ($request->hasPreviousSession()) {
            $session = $request->getSession();
            if ($session->has('_locale')) {
                return $session->get('_locale');
            }
        }

        // if user sends a cookie, use it
        if ($request->cookies->has($this->cookieName)) {
            $hostLanguage = $request->cookies->get($this->cookieName);

            if (is_string($hostLanguage) && preg_match('#^[a-z]{2}(?:_[a-z]{2})?$#i', $hostLanguage)) {
                return $hostLanguage;
            }
        }

        // use accept header for locale matching if sent
        if ($languages = $request->getLanguages()) {
            foreach ($languages as $lang) {
                if (in_array($lang, $availableLocales, true)) {
                    return $lang;
                }
            }
        }

        return null;
    }
}
