<?php

namespace Dannertrix\ArgusBundle;

/**
 * Memory, processor and uptime. Only Linux has the files, and a hosting provider can block them.
 */
final readonly class Server
{
    public function __construct(private string $procDir = '/proc')
    {
    }

    /**
     * @return array<string, int|float>|null the sizes are in bytes, "uptime" is in seconds
     */
    public function measure(): ?array
    {
        return ($this->getMemory() + $this->getProcessor() + $this->getLoad() + $this->getUptime()) ?: null;
    }

    /**
     * @return array<string, int>
     */
    private function getMemory(): array
    {
        preg_match_all('/^(\w+): +(\d+) kB$/m', $this->read('meminfo'), $matches);
        $values = array_map(static fn (string $value) => (int) $value * 1024, array_combine($matches[1], $matches[2]));

        $memory = [];
        // "MemFree" would be too low, because Linux uses free memory as a cache
        if (isset($values['MemTotal'], $values['MemAvailable'])) {
            $memory += ['memory-total' => $values['MemTotal'], 'memory-available' => $values['MemAvailable']];
        }
        if (isset($values['SwapTotal'], $values['SwapFree'])) {
            $memory += ['swap-total' => $values['SwapTotal'], 'swap-free' => $values['SwapFree']];
        }

        return $memory;
    }

    /**
     * The times count from the start of the server. Argus computes the usage from two reports, so the request doesn't have to wait.
     *
     * @return array<string, int>
     */
    private function getProcessor(): array
    {
        $stat = $this->read('stat');
        if (!preg_match('/^cpu +([\d ]+)$/m', $stat, $matches)) {
            return [];
        }

        // user, nice, system, idle, iowait, irq, softirq, steal. The next ones are already part of "user".
        $times = array_map(intval(...), \array_slice(explode(' ', $matches[1]), 0, 8));
        $total = array_sum($times);
        $cores = preg_match_all('/^cpu\d+ /m', $stat);

        return ['cpu-busy' => $total - ($times[3] ?? 0) - ($times[4] ?? 0), 'cpu-total' => $total] + ($cores ? ['cores' => $cores] : []);
    }

    /**
     * @return array<string, float>
     */
    private function getLoad(): array
    {
        $load = \function_exists('sys_getloadavg') ? @sys_getloadavg() : false;

        return $load ? ['load-1' => round($load[0], 2), 'load-5' => round($load[1], 2), 'load-15' => round($load[2], 2)] : [];
    }

    /**
     * @return array<string, int>
     */
    private function getUptime(): array
    {
        $uptime = (int) $this->read('uptime');

        return $uptime > 0 ? ['uptime' => $uptime] : [];
    }

    private function read(string $file): string
    {
        return (string) @file_get_contents($this->procDir.'/'.$file);
    }
}
