<?php

namespace Dannertrix\ArgusBundle\Tests;

use Dannertrix\ArgusBundle\Server;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Filesystem\Filesystem;

final class ServerTest extends TestCase
{
    private string $directory;

    protected function setUp(): void
    {
        $this->directory = sys_get_temp_dir().'/argus-proc-'.bin2hex(random_bytes(4));
        mkdir($this->directory);
    }

    protected function tearDown(): void
    {
        (new Filesystem())->remove($this->directory);
    }

    public function testMeasure(): void
    {
        file_put_contents($this->directory.'/meminfo', "MemTotal:        8000 kB\nMemFree:          500 kB\nMemAvailable:    3000 kB\nSwapTotal:       2000 kB\nSwapFree:        1500 kB\nHugePages_Total:       0\n");
        file_put_contents($this->directory.'/stat', "cpu  100 10 50 800 40 5 5 10 70 0\ncpu0 50 5 25 400 20 0 5 5 0 0\ncpu1 50 5 25 400 20 5 0 5 0 0\nintr 1 2 3\n");
        file_put_contents($this->directory.'/uptime', "3600.55 7000.10\n");

        $values = (new Server($this->directory))->measure();

        unset($values['load-1'], $values['load-5'], $values['load-15']);
        self::assertSame([
            'memory-total' => 8192000,
            'memory-available' => 3072000,
            'swap-total' => 2048000,
            'swap-free' => 1536000,
            'cpu-busy' => 180,
            'cpu-total' => 1020,
            'cores' => 2,
            'uptime' => 3600,
        ], $values);
    }

    public function testBlockedFiles(): void
    {
        self::assertSame([], array_diff_key((new Server($this->directory))->measure() ?? [], ['load-1' => 0, 'load-5' => 0, 'load-15' => 0]));
    }
}
