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
 * Developer settings left on in a live store: template hints, debug logging, unminified assets.
 */
class DebugSettings implements CheckInterface
{
    public function __construct(
        private readonly ScopeConfigInterface $config,
        private readonly StoreManagerInterface $storeManager
    ) {
    }

    public function run(): Result
    {
        $title = (string)__('Developer settings');
        $found = [];
        $status = Result::OK;
        foreach ($this->storeManager->getStores() as $store) {
            if ($this->config->isSetFlag('dev/debug/template_hints_storefront', ScopeInterface::SCOPE_STORE, $store->getCode())) {
                $status = Result::CRITICAL;
                $found[] = (string)__('Template hints are on for store view "%1": visitors can see your file paths.', $store->getCode());
            }
        }
        if ($this->config->isSetFlag('dev/debug/debug_logging')) {
            $status = Result::worst($status, Result::WARNING);
            $found[] = (string)__('Debug logging is on: var/log/debug.log grows fast.');
        }
        if (!$this->config->isSetFlag('dev/static/sign')) {
            $status = Result::worst($status, Result::INFO);
            $found[] = (string)__('Static file signing is off: browsers may keep old CSS and JavaScript after a deploy.');
        }
        if (!$found) {
            return new Result('debug', $title, Result::OK, (string)__('No template hints or debug logging, static files signed.'));
        }
        return new Result('debug', $title, $status, implode(' ', $found),
            (string)__('Change them in Stores > Configuration > Advanced > Developer (visible in developer mode) or with bin/magento config:set.'));
    }
}
