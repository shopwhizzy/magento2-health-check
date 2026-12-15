<?php
/**
 * @copyright ShopWhizzy (https://shopwhizzy.com)
 * @license   MIT
 */
declare(strict_types=1);

namespace ShopWhizzy\HealthCheck\Model\Check;

use ShopWhizzy\HealthCheck\Model\Result;

/**
 * One health check. Checks only read: they never change the store.
 */
interface CheckInterface
{
    public function run(): Result;
}
