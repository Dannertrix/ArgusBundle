<?php

namespace Dannertrix\ArgusBundle;

use Composer\InstalledVersions;

/**
 * Reads what Composer and the AssetMapper have installed. This can differ from the composer.lock, for example without the dev packages.
 */
final readonly class InstalledPackages
{
    public function __construct(private string $projectDir)
    {
    }

    /**
     * Uses the structure of a composer.lock. The key "direct" is added if the composer.json exists.
     *
     * @return array{packages: list<array<string, string|bool>>, packages-dev: list<array<string, string|bool>>}|null
     */
    public function find(): ?array
    {
        // InstalledVersions doesn't know the notification URL, which tells public and private packages apart
        $path = \dirname((string) (new \ReflectionClass(InstalledVersions::class))->getFileName()).'/installed.json';
        $data = $this->readJson($path);
        if (!\is_array($data['packages'] ?? null)) {
            return null;
        }

        $result = ['packages' => [], 'packages-dev' => []];
        $isDev = array_flip($data['dev-package-names'] ?? []);
        $root = $this->readJson($this->projectDir.'/composer.json');
        $required = null !== $root ? array_change_key_case(($root['require'] ?? []) + ($root['require-dev'] ?? [])) : null;
        foreach ($data['packages'] as $package) {
            $item = array_intersect_key($package, ['name' => 1, 'version' => 1, 'notification-url' => 1]);
            if (null !== $required) {
                $item['direct'] = isset($required[strtolower($package['name'])]);
            }
            $result[isset($isDev[$package['name']]) ? 'packages-dev' : 'packages'][] = $item;
        }

        return $result;
    }

    /**
     * @return list<array{name: string, version: string}>|null null without an importmap.php
     */
    public function findJavaScript(): ?array
    {
        $path = $this->projectDir.'/importmap.php';
        try {
            $entries = is_file($path) ? (static fn () => include func_get_arg(0))($path) : null;
        } catch (\Throwable) {
            return null;
        }
        if (!\is_array($entries)) {
            return null;
        }

        $packages = [];
        foreach ($entries as $name => $entry) {
            // Local files have a path instead of a version
            if (!\is_string($entry['version'] ?? null)) {
                continue;
            }
            // "bootstrap/dist/css/bootstrap.min.css" belongs to the package "bootstrap"
            if (preg_match('~^(@[^/]+/)?[^/]+~', $entry['package_specifier'] ?? $name, $matches)) {
                $packages[$matches[0].'@'.$entry['version']] = ['name' => $matches[0], 'version' => $entry['version']];
            }
        }

        return array_values($packages);
    }

    /**
     * @return string|null the version in the composer.json of the application
     */
    public function getApplicationVersion(): ?string
    {
        $version = InstalledVersions::getRootPackage()['pretty_version'];

        return str_contains($version, 'no-version-set') ? null : $version;
    }

    /**
     * @return array<string, mixed>|null
     */
    private function readJson(string $path): ?array
    {
        $data = is_file($path) ? json_decode((string) file_get_contents($path), true) : null;

        return \is_array($data) ? $data : null;
    }
}
