<?php

declare(strict_types=1);

namespace App\Security;

use Lexik\Bundle\JWTAuthenticationBundle\Event\AuthenticationFailureEvent;
use Lexik\Bundle\JWTAuthenticationBundle\Events;
use Lexik\Bundle\JWTAuthenticationBundle\Response\JWTAuthenticationFailureResponse;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Security\Core\Exception\AccountStatusException;
use Symfony\Component\Security\Core\Exception\TooManyLoginAttemptsAuthenticationException;

final class ApiAuthenticationFailureListener
{
    #[AsEventListener(Events::AUTHENTICATION_FAILURE)]
    #[AsEventListener(Events::JWT_INVALID)]
    public function __invoke(AuthenticationFailureEvent $event): void
    {
        $status = match (true) {
            $event->getException() instanceof AccountStatusException => Response::HTTP_FORBIDDEN,
            $event->getException() instanceof TooManyLoginAttemptsAuthenticationException => Response::HTTP_TOO_MANY_REQUESTS,
            default => null,
        };

        $response = $event->getResponse();
        if (null !== $status && $response instanceof JWTAuthenticationFailureResponse) {
            $event->setResponse(new JWTAuthenticationFailureResponse($response->getMessage(), $status));
        }
    }
}
