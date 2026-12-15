<?php
/**
 * @copyright ShopWhizzy (https://shopwhizzy.com)
 * @license   MIT
 */
declare(strict_types=1);

namespace ShopWhizzy\HealthCheck\Model\Check;

use ShopWhizzy\HealthCheck\Model\Result;

/**
 * OPcache should be on and big enough for Magento's code base.
 * Note: from the CLI this reads the CLI settings, which can differ from PHP-FPM; the admin page reads the web ones.
 */
class Opcache implements CheckInterface
{
    public function run(): Result
    {
        $title = (string)__('PHP OPcache');
        if (PHP_SAPI === 'cli') {
            return new Result('opcache', $title, Result::INFO,
                (string)__('Run from the command line: open the admin report to see the web server\'s OPcache.'));
        }
        if (!function_exists('opcache_get_status')) {
            return new Result('opcache', $title, Result::WARNING,
                (string)__('OPcache is not installed: every request compiles PHP again.'),
                (string)__('Install and enable the OPcache extension for PHP-FPM.'));
        }
        $status = @opcache_get_status(false);
        if (!$status || empty($status['opcache_enabled'])) {
            return new Result('opcache', $title, Result::WARNING,
                (string)__('OPcache is installed but off.'),
                (string)__('Set opcache.enable=1 for PHP-FPM.'));
        }
        $found = [];
        $state = Result::OK;
        $mem = (int)ini_get('opcache.memory_consumption');
        $files = (int)ini_get('opcache.max_accelerated_files');
        if ($mem && $mem < 512) {
            $state = Result::INFO;
            $found[] = (string)__('opcache.memory_consumption is %1 MB.', $mem);
        }
        if ($files && $files < 60000) {
            $state = Result::INFO;
            $found[] = (string)__('opcache.max_accelerated_files is %1.', $files);
        }
        if (!empty($status['cache_full'])) {
            $state = Result::WARNING;
            $found[] = (string)__('The OPcache is full.');
        }
        if ($state === Result::OK) {
            return new Result('opcache', $title, Result::OK, (string)__('OPcache is on, with %1 MB and room for %2 files.', $mem, $files));
        }
        return new Result('opcache', $title, $state, implode(' ', $found),
            (string)__('Magento\'s guidance: opcache.memory_consumption=512 and opcache.max_accelerated_files=60000 or more.'));
    }
}
