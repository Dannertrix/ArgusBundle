<?php

namespace Dannertrix\ArgusBundle;

use Composer\InstalledVersions;

/**
 * Reads what Composer has installed. This can differ from the composer.lock, for example without the dev packages.
 */
final readonly class InstalledPackages
{
    /**
     * Uses the structure of a composer.lock.
     *
     * @return array{packages: list<array<string, string>>, packages-dev: list<array<string, string>>}|null
     */
    public function find(): ?array
    {
        // InstalledVersions doesn't know the notification URL, which tells public and private packages apart
        $path = \dirname((string) (new \ReflectionClass(InstalledVersions::class))->getFileName()).'/installed.json';
        $data = is_file($path) ? json_decode((string) file_get_contents($path), true) : null;
        if (!\is_array($data['packages'] ?? null)) {
            return null;
        }

        $result = ['packages' => [], 'packages-dev' => []];
        $isDev = array_flip($data['dev-package-names'] ?? []);
        foreach ($data['packages'] as $package) {
            $result[isset($isDev[$package['name']]) ? 'packages-dev' : 'packages'][] = array_intersect_key($package, ['name' => 1, 'version' => 1, 'notification-url' => 1]);
        }

        return $result;
    }
}
