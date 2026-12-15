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
 * Admin accounts with names bots guess, and active accounts nobody has used for a long time.
 */
class AdminUsers implements CheckInterface
{
    private const GUESSED = ['admin', 'administrator', 'test', 'demo', 'magento', 'root', 'user'];

    public function __construct(private readonly ResourceConnection $resource)
    {
    }

    public function run(): Result
    {
        $title = (string)__('Admin accounts');
        $db = $this->resource->getConnection();
        $table = $this->resource->getTableName('admin_user');
        $active = $db->fetchAll($db->select()->from($table, ['username', 'logdate'])->where('is_active = ?', 1));
        $guessed = [];
        $stale = [];
        $cutoff = date('Y-m-d H:i:s', strtotime('-180 days'));
        foreach ($active as $u) {
            if (in_array(strtolower((string)$u['username']), self::GUESSED, true)) {
                $guessed[] = $u['username'];
            }
            if (empty($u['logdate']) || $u['logdate'] < $cutoff) {
                $stale[] = $u['username'];
            }
        }
        $status = Result::OK;
        $found = [count($active) === 1 ? (string)__('1 active admin account.') : (string)__('%1 active admin accounts.', count($active))];
        $advice = [];
        if ($guessed) {
            $status = Result::WARNING;
            $found[] = (string)__('Easy to guess user names: %1.', implode(', ', $guessed));
            $advice[] = (string)__('Rename them or create personal accounts and disable these.');
        }
        if ($stale) {
            $status = Result::worst($status, Result::INFO);
            $found[] = (string)__('Not used for 180 days or more: %1.', implode(', ', array_slice($stale, 0, 10)) . (count($stale) > 10 ? ' ...' : ''));
            $advice[] = (string)__('Disable accounts of people who no longer work on the store.');
        }
        return new Result('admin_users', $title, $status, implode(' ', $found), implode(' ', $advice));
    }
}
