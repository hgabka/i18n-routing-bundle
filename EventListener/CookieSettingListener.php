<?php

namespace JMS\I18nRoutingBundle\EventListener;

use Symfony\Component\HttpFoundation\Cookie;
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
class CookieSettingListener
{
    public function __construct(
        private readonly string $cookieName,
        private readonly int|string $cookieLifetime,
        private readonly ?string $cookiePath,
        private readonly ?string $cookieDomain,
        private readonly bool $cookieSecure,
        private readonly bool $cookieHttponly,
    ) {
    }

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
