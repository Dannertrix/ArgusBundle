<?php

namespace Dannertrix\ArgusBundle;

use Symfony\Component\DependencyInjection\ParameterBag\ContainerBagInterface;

/**
 * Settings that matter for the security. Only the results leave the application, never the values.
 */
final readonly class Settings
{
    private const MIN_SECRET_LENGTH = 32;

    /** From the recipes and the documentation of Symfony. */
    private const PLACEHOLDERS = ['changeme', '!changeme!', 'change_me', 'changethis', 'thistokenisnotsosecretchangeit', 's$cretf0rt3st', 'test', 'secret'];

    public function __construct(private ContainerBagInterface $parameters)
    {
    }

    /**
     * @return array<string, bool|string|null>
     */
    public function check(): array
    {
        $cookie = $this->get('session.storage.options')['cookie_secure'] ?? null;

        return [
            'secret' => $this->checkSecret(),
            // "auto" means: only over HTTPS, if the visitor uses HTTPS
            'secure-cookie' => null !== $cookie ? 'auto' === $cookie || true === $cookie : null,
            'display-errors' => \in_array(strtolower((string) \ini_get('display_errors')), ['1', 'on', 'yes', 'true', 'stdout'], true),
            'opcache' => \extension_loaded('Zend OPcache') && filter_var(\ini_get('opcache.enable'), \FILTER_VALIDATE_BOOL),
            'writable-cache' => $this->isWritable('kernel.cache_dir'),
            'writable-logs' => $this->isWritable('kernel.logs_dir'),
        ];
    }

    private function checkSecret(): string
    {
        $secret = (string) $this->get('kernel.secret');

        return match (true) {
            '' === $secret => 'missing',
            \in_array(strtolower($secret), self::PLACEHOLDERS, true) => 'placeholder',
            \strlen($secret) < self::MIN_SECRET_LENGTH => 'short',
            default => 'ok',
        };
    }

    /**
     * @return bool|null null if the directory doesn't exist
     */
    private function isWritable(string $parameter): ?bool
    {
        $directory = $this->get($parameter);

        return \is_string($directory) && is_dir($directory) ? is_writable($directory) : null;
    }

    private function get(string $name): mixed
    {
        try {
            return $this->parameters->has($name) ? $this->parameters->get($name) : null;
        } catch (\Throwable) {
            // For example a missing environment variable
            return null;
        }
    }
}
