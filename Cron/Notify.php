<?php
/**
 * @copyright ShopWhizzy (https://shopwhizzy.com)
 * @license   MIT
 */
declare(strict_types=1);

namespace ShopWhizzy\HealthCheck\Cron;

use Magento\Backend\Model\UrlInterface;
use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Framework\FlagManager;
use Magento\Framework\Notification\NotifierInterface;
use ShopWhizzy\HealthCheck\Model\Result;
use ShopWhizzy\HealthCheck\Model\Runner;

/**
 * Daily: runs the checks and, when something critical or a warning is new since the last run, puts one message in
 * the admin's notification inbox (the bell). Nothing leaves the server.
 */
class Notify
{
    private const FLAG = 'shopwhizzy_healthcheck_last';
    private const CONFIG = 'shopwhizzy_healthcheck/general/admin_notify';

    public function __construct(
        private readonly Runner $runner,
        private readonly NotifierInterface $notifier,
        private readonly FlagManager $flags,
        private readonly ScopeConfigInterface $config,
        private readonly UrlInterface $backendUrl
    ) {
    }

    public function execute(): void
    {
        if (!$this->config->isSetFlag(self::CONFIG)) {
            return;
        }
        $bad = [];
        $critical = false;
        foreach ($this->runner->run() as $r) {
            if ($r->getStatus() === Result::CRITICAL || $r->getStatus() === Result::WARNING) {
                $bad[$r->getCode()] = $r->getTitle();
                $critical = $critical || $r->getStatus() === Result::CRITICAL;
            }
        }
        ksort($bad);
        $key = implode(',', array_keys($bad));
        $before = (string)$this->flags->getFlagData(self::FLAG);
        $this->flags->saveFlag(self::FLAG, $key);
        $new = array_diff(array_keys($bad), $before === '' ? [] : explode(',', $before));
        if (!$new) {
            return;
        }
        $title = (string)__('Store Health Check: %1 need attention', implode(', ', array_intersect_key($bad, array_flip($new))));
        $text = (string)__('Open System > Tools > Store Health Check to see what was found and what to do.');
        $url = $this->backendUrl->getUrl('shopwhizzy_healthcheck/report/index', ['_nosecret' => true]);
        $critical ? $this->notifier->addCritical($title, $text, $url) : $this->notifier->addMajor($title, $text, $url);
    }
}
