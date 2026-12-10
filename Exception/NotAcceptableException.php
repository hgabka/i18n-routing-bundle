<?php

namespace JMS\I18nRoutingBundle\Exception;

use Symfony\Component\HttpKernel\Exception\HttpException;
use Throwable;

class NotAcceptableException extends HttpException implements Exception
{
    public function __construct(string $message = '', int $code = 0, ?Throwable $previous = null)
    {
        parent::__construct(406, $message, $previous, [], $code);
    }
}
