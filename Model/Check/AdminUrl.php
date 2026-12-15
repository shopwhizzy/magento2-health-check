<?php
/**
 * @copyright ShopWhizzy (https://shopwhizzy.com)
 * @license   MIT
 */
declare(strict_types=1);

namespace ShopWhizzy\HealthCheck\Model\Check;

use Magento\Framework\App\DeploymentConfig;
use ShopWhizzy\HealthCheck\Model\Result;

/**
 * An admin path that bots guess first draws brute-force attempts.
 */
class AdminUrl implements CheckInterface
{
    private const GUESSED = ['admin', 'backend', 'admin_1', 'administrator', 'adminpanel', 'manage', 'management', 'magento'];

    public function __construct(private readonly DeploymentConfig $deploymentConfig)
    {
    }

    public function run(): Result
    {
        $title = (string)__('Admin URL');
        $front = strtolower((string)$this->deploymentConfig->get('backend/frontName'));
        if (in_array($front, self::GUESSED, true)) {
            return new Result('admin_url', $title, Result::WARNING,
                (string)__('The admin is at /%1, the first path bots try.', $front),
                (string)__('Choose a path nobody can guess: bin/magento setup:config:set --backend-frontname="your-own-path".'));
        }
        return new Result('admin_url', $title, Result::OK, (string)__('The admin path is not a common one.'));
    }
}
