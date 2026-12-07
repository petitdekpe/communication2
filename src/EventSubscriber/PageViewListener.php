<?php

namespace App\EventSubscriber;

use Doctrine\DBAL\Connection;
use Psr\Log\LoggerInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Event\ResponseEvent;
use Symfony\Component\HttpKernel\Event\TerminateEvent;
use Symfony\Component\HttpKernel\KernelEvents;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;

/**
 * Counts the pages of the public site for the "Statistiques" screen of the administration.
 * Robots and signed-in staff are not counted.
 */
final class PageViewListener implements EventSubscriberInterface
{
    private const IGNORED_ROUTES = ['app_login', 'app_logout'];
    private const ROBOTS = '/bot|crawl|spider|slurp|curl|wget|python|headless|monitor|preview|facebookexternalhit/i';

    public function __construct(
        private readonly Connection $connection,
        private readonly TokenStorageInterface $tokens,
        private readonly LoggerInterface $logger,
        #[Autowire('%kernel.secret%')]
        private readonly string $secret,
    ) {
    }

    public static function getSubscribedEvents(): array
    {
        return [KernelEvents::RESPONSE => 'onResponse', KernelEvents::TERMINATE => 'onTerminate'];
    }

    /** Decides while the session is still readable; the writing happens after the page is sent. */
    public function onResponse(ResponseEvent $event): void
    {
        $request = $event->getRequest();
        $route = (string) $request->attributes->get('_route');
        $userAgent = (string) $request->headers->get('User-Agent');

        if (!$event->isMainRequest()
            || !$request->isMethod('GET')
            || 200 !== $event->getResponse()->getStatusCode()
            || !str_starts_with($route, 'app_')
            || \in_array($route, self::IGNORED_ROUTES, true)
            || '' === $userAgent
            || preg_match(self::ROBOTS, $userAgent)
            || str_contains($request->headers->get('Sec-Purpose', '').$request->headers->get('X-Sec-Purpose', ''), 'prefetch')
            || ($request->hasPreviousSession() && $this->tokens->getToken()?->getUser())) {
            return;
        }

        $request->attributes->set('_count_view', true);
    }

    public function onTerminate(TerminateEvent $event): void
    {
        $request = $event->getRequest();
        if (!$request->attributes->get('_count_view')) {
            return;
        }

        try {
            $today = date('Y-m-d');
            $this->connection->executeStatement(
                'INSERT INTO page_view (viewed_on, visitor, path, hits) VALUES (?, ?, ?, 1) ON DUPLICATE KEY UPDATE hits = hits + 1',
                [$today, $this->visitor($request, $today), mb_substr($request->getPathInfo(), 0, 190)],
            );
        } catch (\Throwable $exception) {
            // Statistics must never break a page.
            $this->logger->warning('Page view not counted.', ['exception' => $exception]);
        }
    }

    private function visitor(Request $request, string $day): string
    {
        return substr(hash_hmac('sha256', $day.'|'.$request->getClientIp().'|'.$request->headers->get('User-Agent'), $this->secret), 0, 32);
    }
}
