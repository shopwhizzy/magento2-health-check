<?php
/**
 * @copyright ShopWhizzy (https://shopwhizzy.com)
 * @license   MIT
 */
declare(strict_types=1);

namespace ShopWhizzy\HealthCheck\Model\Check;

use Magento\Framework\Indexer\StateInterface;
use Magento\Indexer\Model\Indexer\CollectionFactory;
use ShopWhizzy\HealthCheck\Model\Result;

/**
 * Indexers that need a reindex mean wrong prices, stock or search results on the storefront.
 */
class Indexers implements CheckInterface
{
    public function __construct(private readonly CollectionFactory $collectionFactory)
    {
    }

    public function run(): Result
    {
        $title = (string)__('Indexers');
        $invalid = [];
        $onSave = 0;
        foreach ($this->collectionFactory->create()->getItems() as $indexer) {
            if ($indexer->getStatus() === StateInterface::STATUS_INVALID) {
                $invalid[] = $indexer->getId();
            }
            if (!$indexer->isScheduled()) {
                $onSave++;
            }
        }
        if ($invalid) {
            return new Result('indexers', $title, Result::WARNING,
                (string)__('Indexers that need a reindex: %1.', implode(', ', $invalid)),
                (string)__('Run bin/magento indexer:reindex, and check that cron is running.'));
        }
        if ($onSave) {
            return new Result('indexers', $title, Result::INFO,
                (string)__('%1 indexers run "Update on Save", which slows down saving products in the admin.', $onSave),
                (string)__('Most stores are better with "Update by Schedule": bin/magento indexer:set-mode schedule.'));
        }
        return new Result('indexers', $title, Result::OK, (string)__('All indexers are valid and run by schedule.'));
    }
}
