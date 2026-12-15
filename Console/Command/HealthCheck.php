<?php
/**
 * @copyright ShopWhizzy (https://shopwhizzy.com)
 * @license   MIT
 */
declare(strict_types=1);

namespace ShopWhizzy\HealthCheck\Console\Command;

use Magento\Framework\App\Area;
use Magento\Framework\App\State;
use ShopWhizzy\HealthCheck\Model\Result;
use ShopWhizzy\HealthCheck\Model\Runner;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Helper\Table;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;

/**
 * bin/magento shopwhizzy:health-check [--json]
 * Exit code 2 when a critical problem is found, 1 for warnings, 0 otherwise (handy in CI or a cron alert).
 */
class HealthCheck extends Command
{
    public function __construct(
        private readonly Runner $runner,
        private readonly State $state
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this->setName('shopwhizzy:health-check')
            ->setDescription('Checks the store for missing security patches, insecure settings and stuck cron, cache or indexers.')
            ->addOption('json', null, InputOption::VALUE_NONE, 'Print the results as JSON.');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        try {
            $this->state->setAreaCode(Area::AREA_ADMINHTML);
        } catch (\Throwable $e) {
            // area already set
        }
        $results = $this->runner->run();
        usort($results, static fn(Result $a, Result $b) => $b->getRank() <=> $a->getRank());
        $sum = $this->runner->summary($results);

        if ($input->getOption('json')) {
            $output->writeln((string)json_encode([
                'summary' => $sum,
                'results' => array_map(static fn(Result $r) => [
                    'code' => $r->getCode(),
                    'status' => $r->getStatus(),
                    'title' => $r->getTitle(),
                    'message' => $r->getMessage(),
                    'advice' => $r->getAdvice(),
                ], $results),
            ], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));
        } else {
            $table = new Table($output);
            $table->setHeaders(['Status', 'Check', 'What we found', 'What to do']);
            foreach ($results as $r) {
                $table->addRow([
                    strtoupper($r->getStatus()),
                    $r->getTitle(),
                    wordwrap($r->getMessage(), 60),
                    wordwrap($r->getAdvice(), 50),
                ]);
            }
            $table->render();
            $output->writeln(sprintf(
                '%d critical, %d warnings, %d notes, %d OK. Need a hand? https://shopwhizzy.com/magento-upgrade-service',
                $sum['critical'],
                $sum['warning'],
                $sum['info'],
                $sum['ok']
            ));
        }
        return $sum['critical'] ? 2 : ($sum['warning'] ? 1 : 0);
    }
}
