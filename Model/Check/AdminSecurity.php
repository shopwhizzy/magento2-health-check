<?php
/**
 * @copyright ShopWhizzy (https://shopwhizzy.com)
 * @license   MIT
 */
declare(strict_types=1);

namespace ShopWhizzy\HealthCheck\Model\Check;

use Magento\Framework\App\Config\ScopeConfigInterface;
use ShopWhizzy\HealthCheck\Model\Result;

/**
 * Admin security settings under Stores > Configuration > Advanced > Admin.
 */
class AdminSecurity implements CheckInterface
{
    public function __construct(private readonly ScopeConfigInterface $config)
    {
    }

    public function run(): Result
    {
        $title = (string)__('Admin security settings');
        $status = Result::OK;
        $found = [];
        if (!$this->config->isSetFlag('admin/security/use_form_key')) {
            $status = Result::worst($status, Result::WARNING);
            $found[] = (string)__('"Add Secret Key to URLs" is off.');
        }
        if ($this->config->isSetFlag('admin/security/admin_account_sharing')) {
            $status = Result::worst($status, Result::WARNING);
            $found[] = (string)__('"Admin Account Sharing" is on: one login can be used from several places at once.');
        }
        if (!$this->config->isSetFlag('admin/captcha/enable')) {
            $status = Result::worst($status, Result::INFO);
            $found[] = (string)__('The admin login has no CAPTCHA.');
        }
        $lifetime = (int)$this->config->getValue('admin/security/session_lifetime');
        if ($lifetime > 14400) {
            $status = Result::worst($status, Result::INFO);
            $found[] = (string)__('Admin sessions last %1 hours.', round($lifetime / 3600, 1));
        }
        if (!$found) {
            return new Result('admin_security', $title, Result::OK, (string)__('Secret keys in URLs, no account sharing, CAPTCHA on login, sessions of 4 hours or less.'));
        }
        return new Result('admin_security', $title, $status, implode(' ', $found),
            (string)__('Change them in Stores > Configuration > Advanced > Admin > Security.'));
    }
}
