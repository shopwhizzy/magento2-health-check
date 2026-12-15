<?php
/**
 * @copyright ShopWhizzy (https://shopwhizzy.com)
 * @license   MIT
 */
declare(strict_types=1);

namespace ShopWhizzy\HealthCheck\Model\Check;

use Magento\Framework\App\Filesystem\DirectoryList;
use ShopWhizzy\HealthCheck\Model\Result;

/**
 * A full disk takes the store down: no orders, no sessions, broken cache.
 */
class DiskSpace implements CheckInterface
{
    public function __construct(private readonly DirectoryList $dirs)
    {
    }

    public function run(): Result
    {
        $title = (string)__('Disk space');
        $root = $this->dirs->getRoot();
        $free = @disk_free_space($root);
        $total = @disk_total_space($root);
        if (!$free || !$total) {
            return new Result('disk_space', $title, Result::INFO, (string)__('Could not read the free disk space.'));
        }
        $pct = $free / $total * 100;
        $gb = round($free / 1073741824, 1);
        if ($pct < 5 || $gb < 2) {
            return new Result('disk_space', $title, Result::CRITICAL,
                (string)__('Only %1 GB free (%2%).', $gb, round($pct)),
                (string)__('Free space now: old logs in var/log, var/report, old database dumps and backups are the usual suspects.'));
        }
        if ($pct < 15) {
            return new Result('disk_space', $title, Result::WARNING,
                (string)__('%1 GB free (%2%).', $gb, round($pct)),
                (string)__('Clean up old logs, reports and backups before the disk fills.'));
        }
        return new Result('disk_space', $title, Result::OK, (string)__('%1 GB free (%2%).', $gb, round($pct)));
    }
}
