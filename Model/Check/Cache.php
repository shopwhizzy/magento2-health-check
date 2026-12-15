<?php
/**
 * @copyright ShopWhizzy (https://shopwhizzy.com)
 * @license   MIT
 */
declare(strict_types=1);

namespace ShopWhizzy\HealthCheck\Model\Check;

use Magento\Framework\App\Cache\TypeListInterface;
use ShopWhizzy\HealthCheck\Model\Result;

/**
 * Disabled cache types make every page slower.
 */
class Cache implements CheckInterface
{
    public function __construct(private readonly TypeListInterface $types)
    {
    }

    public function run(): Result
    {
        $title = (string)__('Cache');
        $off = [];
        foreach ($this->types->getTypes() as $id => $type) {
            if (!(int)$type->getStatus()) {
                $off[] = $id;
            }
        }
        $invalid = array_keys($this->types->getInvalidated());
        if ($off) {
            return new Result('cache', $title, Result::WARNING,
                (string)__('Disabled cache types: %1.', implode(', ', $off)),
                (string)__('Enable them with bin/magento cache:enable, unless a developer turned one off on purpose.'));
        }
        if ($invalid) {
            return new Result('cache', $title, Result::INFO,
                (string)__('Cache types waiting for a refresh: %1.', implode(', ', $invalid)),
                (string)__('Refresh them in System > Cache Management.'));
        }
        return new Result('cache', $title, Result::OK, (string)__('All cache types are enabled.'));
    }
}
