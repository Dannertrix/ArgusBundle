<?php

namespace Dannertrix\ArgusBundle\Tests;

use Dannertrix\ArgusBundle\CheckInterface;
use Dannertrix\ArgusBundle\CheckResult;

final class BackupCheck implements CheckInterface
{
    public function getName(): string
    {
        return 'Backup';
    }

    public function run(): CheckResult
    {
        return CheckResult::warning('vor 3 Tagen');
    }
}
