<?php
/**
 * @copyright ShopWhizzy (https://shopwhizzy.com)
 * @license   MIT
 */
declare(strict_types=1);

namespace ShopWhizzy\HealthCheck\Model\Check;

use Magento\Framework\App\State;
use ShopWhizzy\HealthCheck\Model\Result;

/**
 * A live store should run in production mode.
 */
class DeployMode implements CheckInterface
{
    public function __construct(private readonly State $state)
    {
    }

    public function run(): Result
    {
        $title = (string)__('Deploy mode');
        $mode = $this->state->getMode();
        if ($mode === State::MODE_PRODUCTION) {
            return new Result('deploy_mode', $title, Result::OK, (string)__('Production mode.'));
        }
        if ($mode === State::MODE_DEVELOPER) {
            return new Result('deploy_mode', $title, Result::CRITICAL,
                (string)__('Developer mode: errors and file paths can be shown to visitors, and pages are slower.'),
                (string)__('On a live store run: bin/magento deploy:mode:set production. On a staging copy this is expected.'));
        }
        return new Result('deploy_mode', $title, Result::WARNING,
            (string)__('Default mode: static files are generated on the fly and the store is slower than it should be.'),
            (string)__('Run bin/magento deploy:mode:set production.'));
    }
}
