<?php
/**
 * @copyright ShopWhizzy (https://shopwhizzy.com)
 * @license   MIT
 */
declare(strict_types=1);

namespace ShopWhizzy\HealthCheck\ViewModel;

use Magento\Framework\App\ProductMetadataInterface;
use Magento\Framework\View\Element\Block\ArgumentInterface;
use ShopWhizzy\HealthCheck\Model\ReleaseData;
use ShopWhizzy\HealthCheck\Model\Result;
use ShopWhizzy\HealthCheck\Model\Runner;

class Report implements ArgumentInterface
{
    /** UTM tags so ShopWhizzy can tell visits from the module apart (no store data is sent). */
    private const UTM = 'utm_source=magento-admin&utm_medium=module&utm_campaign=health-check';

    /** @var Result[]|null */
    private ?array $results = null;

    public function __construct(
        private readonly Runner $runner,
        private readonly ReleaseData $releases,
        private readonly ProductMetadataInterface $metadata
    ) {
    }

    /**
     * @return Result[] worst first
     */
    public function getResults(): array
    {
        if ($this->results === null) {
            $results = $this->runner->run();
            usort($results, static fn(Result $a, Result $b) => $b->getRank() <=> $a->getRank());
            $this->results = $results;
        }
        return $this->results;
    }

    /**
     * @return array<string,int>
     */
    public function getSummary(): array
    {
        return $this->runner->summary($this->getResults());
    }

    public function getVersionLabel(): string
    {
        return 'Magento ' . $this->metadata->getEdition() . ' ' . $this->metadata->getVersion() . ', PHP ' . PHP_VERSION;
    }

    public function getReleaseSource(): string
    {
        $data = $this->releases->get();
        return $data['source'] === 'online'
            ? (string)__('Release list from shopwhizzy.com, updated %1.', $data['updated'])
            : (string)__('Release list bundled with the module (%1).', $data['updated']);
    }

    public function link(string $path): string
    {
        return 'https://shopwhizzy.com/' . ltrim($path, '/') . (str_contains($path, '?') ? '&' : '?') . self::UTM;
    }

    public function severityClass(string $status): string
    {
        return match ($status) {
            Result::CRITICAL => 'grid-severity-critical',
            Result::WARNING => 'grid-severity-major',
            Result::INFO => 'grid-severity-minor',
            default => 'grid-severity-notice',
        };
    }

    public function statusLabel(string $status): string
    {
        return match ($status) {
            Result::CRITICAL => (string)__('Critical'),
            Result::WARNING => (string)__('Warning'),
            Result::INFO => (string)__('Note'),
            default => (string)__('OK'),
        };
    }
}
