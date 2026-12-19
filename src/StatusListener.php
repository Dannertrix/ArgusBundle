<?php

namespace Dannertrix\ArgusBundle;

use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Event\RequestEvent;

final readonly class StatusListener
{
    public const PATH = '/_argus/status';

    /** Argus sends this header when it tests whether files like "/.env" are public. */
    public const PROBE_HEADER = 'X-Argus-Probe';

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
        $isProbe = $request->headers->has(self::PROBE_HEADER);
        if (!$event->isMainRequest() || (!$isProbe && self::PATH !== $request->getPathInfo()) || null === $this->token || '' === $this->token) {
            return;
        }

        // Not the "Authorization" header, because some servers remove it or use it for their own password
        if (!hash_equals($this->token, $request->headers->get('X-Argus-Token', ''))) {
            // The application answers as for any unknown address, so that strangers don't learn about the bundle
            return;
        }

        if ($isProbe) {
            // The web server did not deliver the file itself, so it is not public. The application must not see the request,
            // because it could take Argus for an attacker and block it.
            $event->setResponse(new Response('Not found', Response::HTTP_NOT_FOUND, ['Content-Type' => 'text/plain', 'Cache-Control' => 'no-store']));

            return;
        }

        $response = new JsonResponse(($this->report)()->create());
        $response->headers->set('Cache-Control', 'no-store');
        $event->setResponse($response);
    }
}
