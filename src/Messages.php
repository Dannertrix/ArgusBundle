<?php

namespace Dannertrix\ArgusBundle;

use Psr\Log\LoggerInterface;
use Symfony\Component\Messenger\Transport\Receiver\MessageCountAwareInterface;

/**
 * Counts the messages in the transports of Messenger.
 */
final readonly class Messages
{
    /**
     * @param iterable<string, object> $receivers
     * @param list<string>             $failureTransports
     */
    public function __construct(
        private iterable $receivers,
        private array $failureTransports,
        private Database $database,
        private ?LoggerInterface $logger,
    ) {
    }

    /**
     * @return array{waiting: int, failed: int}|null null if no transport can count its messages
     */
    public function count(): ?array
    {
        $counts = null;
        try {
            foreach ($this->receivers as $name => $receiver) {
                if ($receiver instanceof MessageCountAwareInterface) {
                    $counts ??= ['waiting' => 0, 'failed' => 0];
                    // Outside of a transaction, the Doctrine transport creates its table if the table is missing
                    $counts[\in_array($name, $this->failureTransports, true) ? 'failed' : 'waiting'] += $this->database->rollBackAfter($receiver->getMessageCount(...));
                }
            }
        } catch (\Throwable $e) {
            // Not an error: the table of a transport that was never used can be missing, and Argus asks every minute
            $this->logger?->notice('Argus can\'t count the messages.', ['exception' => $e]);

            return null;
        }

        return $counts;
    }
}
