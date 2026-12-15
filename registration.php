<?php
/**
 * ShopWhizzy Health Check for Magento 2.
 *
 * @copyright ShopWhizzy (https://shopwhizzy.com)
 * @license   MIT
 */
declare(strict_types=1);

use Magento\Framework\Component\ComponentRegistrar;

ComponentRegistrar::register(ComponentRegistrar::MODULE, 'ShopWhizzy_HealthCheck', __DIR__);
