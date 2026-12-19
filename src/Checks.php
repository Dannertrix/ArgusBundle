<?php

namespace Dannertrix\ArgusBundle;

use Psr\Log\LoggerInterface;

/**
 * Runs the checks of the application.
 */
final readonly class Checks
{
    /**
     * @param iterable<CheckInterface> $checks
     */
    public function __construct(
        private iterable $checks,
        private ?LoggerInterface $logger,
    ) {
    }

    /**
     * @return list<array{name: string, status: string, text: string}>
     */
    public function run(): array
    {
        $results = [];
        foreach ($this->checks as $check) {
            try {
                $result = $check->run();
            } catch (\Throwable $e) {
                $this->logger?->error('The check "{name}" for Argus has failed.', ['name' => $check->getName(), 'exception' => $e]);
                // The message of the exception can contain secrets
                $result = CheckResult::error('Die Prüfung ist mit einem Fehler abgebrochen. Der Fehler steht im Log der Anwendung.');
            }
            $results[] = ['name' => $check->getName(), 'status' => $result->status, 'text' => $result->text];
        }

        return $results;
    }
}
