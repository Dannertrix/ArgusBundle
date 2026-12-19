<?php

namespace Dannertrix\ArgusBundle;

final readonly class CheckResult
{
    private function __construct(
        public string $status,
        public string $text,
    ) {
    }

    /**
     * @param string $text is shown in Argus and sent in messages, so it must not contain secrets
     */
    public static function ok(string $text = ''): self
    {
        return new self('ok', $text);
    }

    /**
     * Argus shows a warning, but sends no message.
     */
    public static function warning(string $text): self
    {
        return new self('warning', $text);
    }

    /**
     * Argus sends a message if the error lasts for several minutes.
     */
    public static function error(string $text): self
    {
        return new self('error', $text);
    }
}
