<?php

namespace Dannertrix\ArgusBundle;

use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpKernel\Event\RequestEvent;

final readonly class StatusListener
{
    public const PATH = '/_argus/status';

    /**
     * @param \Closure(): StatusReport $report so that other requests don't create the services of the report
     */
    public function __construct(
        private \Closure $report,
        private ?string $token,
    ) {
    }

    public function __invoke(RequestEvent $event): void
    {
        $request = $event->getRequest();
        if (!$event->isMainRequest() || self::PATH !== $request->getPathInfo() || null === $this->token || '' === $this->token) {
            return;
        }

        // Not the "Authorization" header, because some servers remove it or use it for their own password
        if (!hash_equals($this->token, $request->headers->get('X-Argus-Token', ''))) {
            // The application answers as for any unknown address, so that strangers don't learn about the bundle
            return;
        }

        $response = new JsonResponse(($this->report)()->create());
        $response->headers->set('Cache-Control', 'no-store');
        $event->setResponse($response);
    }
}
