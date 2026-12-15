<?php
/**
 * @copyright ShopWhizzy (https://shopwhizzy.com)
 * @license   MIT
 */
declare(strict_types=1);

namespace ShopWhizzy\HealthCheck\Model;

use Magento\Framework\App\CacheInterface;
use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Framework\HTTP\Client\CurlFactory;
use Magento\Framework\Serialize\Serializer\Json;

/**
 * The newest Magento Open Source release of each 2.4 line and the end of Adobe's standard support for it.
 *
 * Fetched from a small public list (no data about the store is sent) and cached for 12 hours. When the download is
 * turned off or fails, the list bundled below is used; update it with each module release.
 */
class ReleaseData
{
    public const URL = 'https://raw.githubusercontent.com/shopwhizzy/magento2-health-check/main/releases.json';
    private const CACHE_KEY = 'shopwhizzy_healthcheck_releases';
    private const CACHE_TTL = 43200;
    private const CONFIG_ONLINE = 'shopwhizzy_healthcheck/general/online_release_check';

    /** Bundled list, December 2026. */
    private const BUNDLED = [
        'updated' => '2026-12-15',
        'newest_line' => '2.4.9',
        'lines' => [
            '2.4.3' => ['latest' => '2.4.3-p3', 'support_ends' => '2022-11-28'],
            '2.4.4' => ['latest' => '2.4.4-p13', 'support_ends' => '2025-04-12'],
            '2.4.5' => ['latest' => '2.4.5-p14', 'support_ends' => '2025-08-12'],
            '2.4.6' => ['latest' => '2.4.6-p15', 'support_ends' => '2026-08-11'],
            '2.4.7' => ['latest' => '2.4.7-p10', 'support_ends' => '2027-05-31'],
            '2.4.8' => ['latest' => '2.4.8-p5', 'support_ends' => '2028-05-31'],
            '2.4.9' => ['latest' => '2.4.9', 'support_ends' => '2029-05-31'],
        ],
    ];

    public function __construct(
        private readonly CacheInterface $cache,
        private readonly CurlFactory $curlFactory,
        private readonly ScopeConfigInterface $scopeConfig,
        private readonly Json $json
    ) {
    }

    /**
     * @return array{updated:string,newest_line:?string,lines:array<string,array{latest:string,support_ends:?string}>,source:string}
     */
    public function get(): array
    {
        if (!$this->scopeConfig->isSetFlag(self::CONFIG_ONLINE)) {
            return self::BUNDLED + ['source' => 'bundled'];
        }
        $cached = $this->cache->load(self::CACHE_KEY);
        if ($cached) {
            $data = $this->decode($cached);
            if ($data) {
                return $data + ['source' => 'online'];
            }
        }
        try {
            $curl = $this->curlFactory->create();
            $curl->setTimeout(4);
            $curl->addHeader('Accept', 'application/json');
            $curl->get(self::URL);
            if ($curl->getStatus() === 200) {
                $data = $this->decode($curl->getBody());
                if ($data) {
                    $this->cache->save($this->json->serialize($data), self::CACHE_KEY, [], self::CACHE_TTL);
                    return $data + ['source' => 'online'];
                }
            }
        } catch (\Throwable $e) {
            // offline or blocked: fall back to the bundled list
        }
        return self::BUNDLED + ['source' => 'bundled'];
    }

    private function decode(string $raw): ?array
    {
        try {
            $data = $this->json->unserialize($raw);
        } catch (\Throwable $e) {
            return null;
        }
        if (!is_array($data) || empty($data['lines']) || !is_array($data['lines'])) {
            return null;
        }
        // Never trust the download to be older than what ships with the module.
        foreach (self::BUNDLED['lines'] as $line => $row) {
            $got = $data['lines'][$line]['latest'] ?? null;
            if (!$got || self::patch($got) < self::patch($row['latest'])) {
                $data['lines'][$line] = $row;
            }
        }
        return [
            'updated' => (string)($data['updated'] ?? ''),
            'newest_line' => isset($data['newest_line']) ? (string)$data['newest_line'] : null,
            'lines' => $data['lines'],
        ];
    }

    public static function patch(string $version): int
    {
        return preg_match('/-p(\d+)/', $version, $m) ? (int)$m[1] : 0;
    }
}
