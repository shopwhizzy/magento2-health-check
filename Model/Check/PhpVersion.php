<?php
/**
 * @copyright ShopWhizzy (https://shopwhizzy.com)
 * @license   MIT
 */
declare(strict_types=1);

namespace ShopWhizzy\HealthCheck\Model\Check;

use Magento\Framework\Stdlib\DateTime\DateTime;
use ShopWhizzy\HealthCheck\Model\Result;

/**
 * Does the PHP version still get security fixes from the PHP project?
 */
class PhpVersion implements CheckInterface
{
    /** End of security support of each PHP branch (php.net/supported-versions). */
    private const EOL = [
        '7.4' => '2022-11-28',
        '8.0' => '2023-11-26',
        '8.1' => '2025-12-31',
        '8.2' => '2026-12-31',
        '8.3' => '2027-12-31',
        '8.4' => '2028-12-31',
        '8.5' => '2029-12-31',
    ];

    public function __construct(private readonly DateTime $date)
    {
    }

    public function run(): Result
    {
        $title = (string)__('PHP version');
        $branch = PHP_MAJOR_VERSION . '.' . PHP_MINOR_VERSION;
        $ends = self::EOL[$branch] ?? null;
        $today = $this->date->gmtDate('Y-m-d');
        if (!$ends) {
            return new Result('php', $title, Result::INFO, (string)__('PHP %1.', PHP_VERSION));
        }
        if ($ends < $today) {
            return new Result('php', $title, Result::CRITICAL,
                (string)__('PHP %1 stopped getting security fixes on %2.', PHP_VERSION, $ends),
                (string)__('Move to a PHP version your Magento release supports and that still gets security fixes.'));
        }
        $days = (int)floor((strtotime($ends) - strtotime($today)) / 86400);
        if ($days < 180) {
            return new Result('php', $title, Result::WARNING,
                (string)__('PHP %1 stops getting security fixes on %2.', PHP_VERSION, $ends),
                (string)__('Plan the move to a newer PHP version, together with the Magento upgrade that supports it.'));
        }
        return new Result('php', $title, Result::OK, (string)__('PHP %1 gets security fixes until %2.', PHP_VERSION, $ends));
    }
}
