<?php
/**
 * @copyright ShopWhizzy (https://shopwhizzy.com)
 * @license   MIT
 */
declare(strict_types=1);

namespace ShopWhizzy\HealthCheck\Model\Check;

use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Store\Model\ScopeInterface;
use Magento\Store\Model\StoreManagerInterface;
use ShopWhizzy\HealthCheck\Model\Result;

/**
 * Every store view and the admin should be served over HTTPS only.
 */
class Https implements CheckInterface
{
    public function __construct(
        private readonly ScopeConfigInterface $config,
        private readonly StoreManagerInterface $storeManager
    ) {
    }

    public function run(): Result
    {
        $title = (string)__('HTTPS');
        $found = [];
        $status = Result::OK;
        if (!$this->config->isSetFlag('web/secure/use_in_adminhtml')) {
            $status = Result::CRITICAL;
            $found[] = (string)__('The admin is not forced to HTTPS.');
        }
        foreach ($this->storeManager->getStores() as $store) {
            $code = $store->getCode();
            $secure = (string)$this->config->getValue('web/secure/base_url', ScopeInterface::SCOPE_STORE, $code);
            $unsecure = (string)$this->config->getValue('web/unsecure/base_url', ScopeInterface::SCOPE_STORE, $code);
            if (!str_starts_with($secure, 'https://')) {
                $status = Result::CRITICAL;
                $found[] = (string)__('Store view "%1": the secure base URL is not HTTPS.', $code);
            } elseif (!$this->config->isSetFlag('web/secure/use_in_frontend', ScopeInterface::SCOPE_STORE, $code)) {
                $status = Result::worst($status, Result::CRITICAL);
                $found[] = (string)__('Store view "%1": the storefront does not use HTTPS for login and checkout.', $code);
            } elseif (!str_starts_with($unsecure, 'https://')) {
                $status = Result::worst($status, Result::WARNING);
                $found[] = (string)__('Store view "%1": pages are also served over plain HTTP (%2).', $code, $unsecure);
            }
        }
        if (!$found) {
            return new Result('https', $title, Result::OK, (string)__('The admin and every store view use HTTPS.'));
        }
        return new Result('https', $title, $status, implode(' ', $found),
            (string)__('Set both base URLs to https:// and turn on "Use Secure URLs" for the storefront and the admin (Stores > Configuration > General > Web).'));
    }
}
