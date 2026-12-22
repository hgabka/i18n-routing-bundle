<?php

namespace JMS\I18nRoutingBundle\EventListener;

use InvalidArgumentException;
use Symfony\Component\HttpFoundation\Cookie;
use Symfony\Component\HttpFoundation\Exception\BadRequestException;
use Symfony\Component\HttpKernel\Event\ResponseEvent;
use Symfony\Component\HttpKernel\HttpKernelInterface;

/**
 * Sets the user's language as a cookie.
 *
 * This is necessary if you are not using a host map, and still would like to
 * use Varnish in front of your Symfony2 application.
 *
 * @author Johannes M. Schmitt <schmittjoh@gmail.com>
 */
readonly class CookieSettingListener
{
    public function __construct(
        private string $cookieName,
        private int|string $cookieLifetime,
        private ?string $cookiePath,
        private ?string $cookieDomain,
        private bool $cookieSecure,
        private bool $cookieHttponly,
    ) {
    }

    /**
     * @throws BadRequestException
     * @throws InvalidArgumentException
     */
    public function onKernelResponse(ResponseEvent $event): void
    {
        // Check if the current response contains an error. If it does, do not set the cookie as the Locale may not be properly set
        if (HttpKernelInterface::MAIN_REQUEST !== $event->getRequestType() || !($event->getResponse()->isSuccessful() || $event->getResponse()->isRedirection())) {
            return;
        }

        $request = $event->getRequest();

        if (!$request->cookies->has($this->cookieName)
                || $request->cookies->get($this->cookieName) !== $request->getLocale()) {
            $event->getResponse()->headers->setCookie(new Cookie($this->cookieName, $request->getLocale(), time() + (int) $this->cookieLifetime, $this->cookiePath, $this->cookieDomain, $this->cookieSecure, $this->cookieHttponly));
        }
    }
}
