<?php
/**
 * @copyright ShopWhizzy (https://shopwhizzy.com)
 * @license   MIT
 */
declare(strict_types=1);

namespace ShopWhizzy\HealthCheck\Model\Check;

use Magento\Framework\App\DeploymentConfig;
use Magento\Framework\ObjectManagerInterface;
use ShopWhizzy\HealthCheck\Model\Result;

/**
 * Where sessions and cache live, and whether the search engine answers.
 */
class Services implements CheckInterface
{
    public function __construct(
        private readonly DeploymentConfig $deploymentConfig,
        private readonly ObjectManagerInterface $objectManager
    ) {
    }

    public function run(): Result
    {
        $title = (string)__('Search, cache and session storage');
        $status = Result::OK;
        $found = [];
        $advice = [];

        try {
            $resolver = $this->objectManager->get(\Magento\AdvancedSearch\Model\Client\ClientResolver::class);
            if ($resolver->create()->testConnection()) {
                $found[] = (string)__('The search engine answers.');
            } else {
                $status = Result::CRITICAL;
                $found[] = (string)__('The search engine does not answer: search and category pages break.');
                $advice[] = (string)__('Check that OpenSearch or Elasticsearch is running and reachable.');
            }
        } catch (\Throwable $e) {
            $status = Result::CRITICAL;
            $found[] = (string)__('The search engine could not be reached (%1).', mb_substr($e->getMessage(), 0, 120));
            $advice[] = (string)__('Check that OpenSearch or Elasticsearch is running and reachable.');
        }

        $session = (string)$this->deploymentConfig->get('session/save', 'files');
        $cache = (string)$this->deploymentConfig->get('cache/frontend/default/backend', 'file');
        if ($session === 'files' || $session === 'db') {
            $status = Result::worst($status, Result::INFO);
            $found[] = (string)__('Sessions are stored in %1.', $session === 'db' ? (string)__('the database') : (string)__('files'));
            $advice[] = (string)__('Redis or Valkey is faster for sessions and needed when the store runs on more than one server.');
        }
        if ($cache === '' || stripos($cache, 'file') !== false) {
            $status = Result::worst($status, Result::INFO);
            $found[] = (string)__('The cache is stored in files.');
            $advice[] = (string)__('Redis or Valkey keeps the cache faster and lighter on the disk.');
        }
        return new Result('services', $title, $status, implode(' ', $found), implode(' ', array_unique($advice)));
    }
}
