<?php
/**
 * @copyright ShopWhizzy (https://shopwhizzy.com)
 * @license   MIT
 */
declare(strict_types=1);

namespace ShopWhizzy\HealthCheck\Model\Check;

use Magento\Framework\Module\Manager;
use ShopWhizzy\HealthCheck\Model\Result;

/**
 * Two-factor authentication for admin users (Magento_TwoFactorAuth) should stay on.
 */
class TwoFactor implements CheckInterface
{
    public function __construct(private readonly Manager $moduleManager)
    {
    }

    public function run(): Result
    {
        $title = (string)__('Two-factor login for the admin');
        if ($this->moduleManager->isEnabled('Magento_TwoFactorAuth')) {
            return new Result('two_factor', $title, Result::OK, (string)__('Magento_TwoFactorAuth is enabled.'));
        }
        return new Result('two_factor', $title, Result::CRITICAL,
            (string)__('Magento_TwoFactorAuth is disabled: one stolen password is enough to get into the admin.'),
            (string)__('Enable it again (bin/magento module:enable Magento_TwoFactorAuth, then setup:upgrade) or use another 2FA module.'));
    }
}
