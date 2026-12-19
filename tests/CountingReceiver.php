<?php

namespace Dannertrix\ArgusBundle\Tests;

use Symfony\Component\Messenger\Envelope;
use Symfony\Component\Messenger\Transport\Receiver\MessageCountAwareInterface;
use Symfony\Component\Messenger\Transport\Receiver\ReceiverInterface;

final readonly class CountingReceiver implements MessageCountAwareInterface, ReceiverInterface
{
    public function __construct(private int $count)
    {
    }

    public function getMessageCount(): int
    {
        return $this->count;
    }

    public function get(): iterable
    {
        return [];
    }

    public function ack(Envelope $envelope): void
    {
    }

    public function reject(Envelope $envelope): void
    {
    }
}
