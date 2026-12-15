<?php
/**
 * @copyright ShopWhizzy (https://shopwhizzy.com)
 * @license   MIT
 */
declare(strict_types=1);

namespace ShopWhizzy\HealthCheck\Model;

use Psr\Log\LoggerInterface;
use ShopWhizzy\HealthCheck\Model\Check\CheckInterface;

/**
 * Runs every check registered in etc/di.xml. A check that fails to run is reported, never thrown.
 * Add your own check by adding an item to the "checks" argument of this class in your module's di.xml.
 */
class Runner
{
    /**
     * @param LoggerInterface $logger
     * @param CheckInterface[] $checks
     */
    public function __construct(
        private readonly LoggerInterface $logger,
        private readonly array $checks = []
    ) {
    }

    /**
     * @return Result[]
     */
    public function run(): array
    {
        $results = [];
        foreach ($this->checks as $code => $check) {
            try {
                $results[] = $check->run();
            } catch (\Throwable $e) {
                $this->logger->warning('ShopWhizzy Health Check: check ' . $code . ' failed: ' . $e->getMessage());
                $results[] = new Result(
                    (string)$code,
                    (string)$code,
                    Result::INFO,
                    (string)__('This check could not run: %1', $e->getMessage())
                );
            }
        }
        return $results;
    }

    /**
     * @param Result[] $results
     * @return array<string,int> number of results per status
     */
    public function summary(array $results): array
    {
        $count = [Result::CRITICAL => 0, Result::WARNING => 0, Result::INFO => 0, Result::OK => 0];
        foreach ($results as $r) {
            $count[$r->getStatus()] = ($count[$r->getStatus()] ?? 0) + 1;
        }
        return $count;
    }
}
