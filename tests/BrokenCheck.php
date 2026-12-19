<?php

namespace Dannertrix\ArgusBundle\Tests;

use Dannertrix\ArgusBundle\CheckInterface;
use Dannertrix\ArgusBundle\CheckResult;

final class BrokenCheck implements CheckInterface
{
    public function getName(): string
    {
        return 'Broken';
    }

    public function run(): CheckResult
    {
        throw new \RuntimeException('secret-path');
    }
}
