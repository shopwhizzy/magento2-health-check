<?php
/**
 * @copyright ShopWhizzy (https://shopwhizzy.com)
 * @license   MIT
 */
declare(strict_types=1);

namespace ShopWhizzy\HealthCheck\Model\Check;

use Magento\Framework\App\ResourceConnection;
use ShopWhizzy\HealthCheck\Model\Result;

/**
 * Magento's cron: emails, indexers, sitemaps and cleanup all depend on it.
 */
class Cron implements CheckInterface
{
    public function __construct(private readonly ResourceConnection $resource)
    {
    }

    public function run(): Result
    {
        $title = (string)__('Cron');
        $db = $this->resource->getConnection();
        $table = $this->resource->getTableName('cron_schedule');
        $last = $db->fetchOne($db->select()->from($table, ['MAX(finished_at)'])->where('status = ?', 'success'));
        $now = $db->fetchOne('SELECT UTC_TIMESTAMP()');
        if (!$last) {
            return new Result('cron', $title, Result::CRITICAL,
                (string)__('No cron job has ever finished: Magento cron is not running.'),
                (string)__('Install it with bin/magento cron:install as the web server user.'));
        }
        $minutes = (int)floor((strtotime((string)$now) - strtotime((string)$last)) / 60);
        $errors = (int)$db->fetchOne($db->select()->from($table, ['COUNT(*)'])
            ->where('status = ?', 'error')->where('scheduled_at > ?', date('Y-m-d H:i:s', strtotime((string)$now) - 86400)));
        if ($minutes > 60) {
            $ago = $minutes >= 2880 ? (string)__('%1 days', (int)floor($minutes / 1440)) : (string)__('%1 minutes', $minutes);
            return new Result('cron', $title, Result::CRITICAL,
                (string)__('The last cron job finished %1 ago: cron has stopped.', $ago),
                (string)__('Check the crontab of the web server user (crontab -l) and var/log/magento.cron.log.'));
        }
        if ($errors > 0) {
            return new Result('cron', $title, Result::WARNING,
                (string)__('Cron runs, but %1 jobs ended in an error in the last 24 hours.', $errors),
                (string)__('See the messages in the cron_schedule table or var/log/exception.log.'));
        }
        return new Result('cron', $title, Result::OK, (string)__('Cron is running (last job finished %1 minutes ago).', $minutes));
    }
}
