<?php

namespace Dannertrix\ArgusBundle;

/**
 * A check of the application itself, for example the age of the last backup. Argus asks every minute, so a check has to be fast.
 *
 * Services with this interface are used automatically.
 */
interface CheckInterface
{
    /**
     * A short name for the list in Argus, for example "Backup". It also identifies the check.
     */
    public function getName(): string;

    public function run(): CheckResult;
}
