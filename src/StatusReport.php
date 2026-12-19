<?php

namespace Dannertrix\ArgusBundle;

use Symfony\Component\HttpKernel\Kernel;

/**
 * Never add secrets, error messages or other values of the configuration: they would leave the application.
 */
final readonly class StatusReport
{
    /** Argus rejects a report with another format. */
    private const FORMAT = 1;

    public function __construct(
        private InstalledPackages $packages,
        private Database $database,
        private Messages $messages,
        private Settings $settings,
        private Checks $checks,
        private Server $server,
        private PhpSettings $phpSettings,
        private string $environment,
        private bool $debug,
        private string $projectDir,
    ) {
    }

    /**
     * @return array<string, mixed>
     */
    public function create(): array
    {
        $isReachable = $this->database->isReachable();

        return [
            'argus' => self::FORMAT,
            'php' => \PHP_VERSION,
            'symfony' => Kernel::VERSION,
            'environment' => $this->environment,
            'debug' => $this->debug,
            'version' => $this->packages->getApplicationVersion(),
            'database' => $isReachable,
            // Without a connection each of these would wait for the timeout again
            'database-server' => $isReachable ? $this->database->getServer() : null,
            'pending-migrations' => $isReachable ? $this->database->countPendingMigrations() : null,
            'messages' => false !== $isReachable ? $this->messages->count() : null,
            'disk' => $this->getDisk(),
            'server' => $this->server->measure(),
            'php-settings' => $this->phpSettings->find(),
            'settings' => $this->settings->check(),
            // Most checks need the database
            'checks' => false !== $isReachable ? $this->checks->run() : null,
            'javascript' => $this->packages->findJavaScript(),
        ] + ($this->packages->find() ?? []);
    }

    /**
     * @return array{free: int, total: int}|null null if the hosting provider has disabled the functions
     */
    private function getDisk(): ?array
    {
        $free = \function_exists('disk_free_space') ? @disk_free_space($this->projectDir) : false;
        $total = \function_exists('disk_total_space') ? @disk_total_space($this->projectDir) : false;

        return $free !== false && $total ? ['free' => (int) $free, 'total' => (int) $total] : null;
    }
}
