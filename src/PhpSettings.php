<?php

namespace Dannertrix\ArgusBundle;

/**
 * The settings of PHP that matter for the operation of an application.
 */
final readonly class PhpSettings
{
    /**
     * Only add settings that never contain a path or a password. For example, "session.save_path" can contain the password of Redis.
     * Symfony overrides the settings of the session, so the values of PHP would be wrong.
     */
    private const NAMES = [
        'memory_limit',
        'max_execution_time',
        'max_input_time',
        'max_input_vars',
        'post_max_size',
        'upload_max_filesize',
        'max_file_uploads',
        'file_uploads',
        'default_socket_timeout',
        'date.timezone',
        'display_errors',
        'display_startup_errors',
        'log_errors',
        'error_reporting',
        'expose_php',
        'allow_url_fopen',
        'allow_url_include',
        'zend.assertions',
        'realpath_cache_size',
        'realpath_cache_ttl',
        'opcache.enable',
        'opcache.memory_consumption',
        'opcache.max_accelerated_files',
        'opcache.interned_strings_buffer',
        'opcache.validate_timestamps',
        'opcache.revalidate_freq',
        'opcache.jit',
        'opcache.jit_buffer_size',
        'apc.enabled',
        'apc.shm_size',
    ];

    /**
     * @return array{sapi: string, ini: array<string, string>, extensions: list<string>} without the settings of missing extensions
     */
    public function find(): array
    {
        $ini = [];
        foreach (self::NAMES as $name) {
            $value = \ini_get($name);
            if (false !== $value) {
                $ini[$name] = $value;
            }
        }
        $extensions = get_loaded_extensions();
        natcasesort($extensions);

        return ['sapi' => \PHP_SAPI, 'ini' => $ini, 'extensions' => array_values($extensions)];
    }
}
