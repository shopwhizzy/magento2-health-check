<?php
/**
 * @copyright ShopWhizzy (https://shopwhizzy.com)
 * @license   MIT
 */
declare(strict_types=1);

namespace ShopWhizzy\HealthCheck\Model\Check;

use Magento\Framework\App\ProductMetadataInterface;
use Magento\Framework\Stdlib\DateTime\DateTime;
use ShopWhizzy\HealthCheck\Model\ReleaseData;
use ShopWhizzy\HealthCheck\Model\Result;

/**
 * Is this Magento version missing security patches, and is its release line still supported by Adobe?
 */
class Version implements CheckInterface
{
    public function __construct(
        private readonly ProductMetadataInterface $metadata,
        private readonly ReleaseData $releases,
        private readonly DateTime $date
    ) {
    }

    public function run(): Result
    {
        $title = (string)__('Magento version and security patches');
        $version = $this->metadata->getVersion();
        $edition = $this->metadata->getEdition();
        if (!preg_match('/^(2\.4\.\d+)(-p\d+)?/', $version, $m)) {
            if (preg_match('/^2\.[0-3]\./', $version)) {
                return new Result('version', $title, Result::CRITICAL,
                    (string)__('Magento %1 %2 stopped getting security fixes years ago.', $edition, $version),
                    (string)__('Upgrade to a supported 2.4 release. Until then the store is exposed to every Magento vulnerability published since.'));
            }
            return new Result('version', $title, Result::INFO,
                (string)__('Magento %1 %2: this version is not one the check recognises.', $edition, $version),
                (string)__('Compare it by hand with Adobe\'s released versions page.'));
        }
        $line = $m[1];
        $data = $this->releases->get();
        $row = $data['lines'][$line] ?? null;
        $today = $this->date->gmtDate('Y-m-d');
        $newest = $data['newest_line'] ?? null;

        if (!$row) {
            $lineMinor = (int)explode('.', $line)[2];
            if ($lineMinor <= 3) {
                return new Result('version', $title, Result::CRITICAL,
                    (string)__('Magento %1 %2: the %3 line stopped getting security fixes in November 2022.', $edition, $version, $line),
                    (string)__('Upgrade to a supported 2.4 release.'));
            }
            return new Result('version', $title, Result::INFO,
                (string)__('Magento %1 %2: no release data for the %3 line yet.', $edition, $version, $line));
        }

        $status = Result::OK;
        $found = [];
        $advice = [];
        if (ReleaseData::patch($version) < ReleaseData::patch($row['latest'])) {
            $status = Result::CRITICAL;
            $found[] = (string)__('You run %1, but %2 is out for this release line: security patches are missing.', $version, $row['latest']);
            $advice[] = (string)__('Update to %1 with Composer, test it on a staging copy first, then deploy.', $row['latest']);
        } else {
            $found[] = (string)__('%1 is the newest release of the %2 line.', $version, $line);
        }
        $ends = $row['support_ends'] ?? null;
        if ($ends && $ends < $today) {
            $status = Result::worst($status, Result::WARNING);
            $found[] = (string)__('Adobe\'s standard support for %1 ended on %2.', $line, $ends);
            $advice[] = (string)__('Plan the upgrade to %1: a line out of support stops getting regular security patches.', $newest ?: (string)__('a supported line'));
        } elseif ($ends) {
            $found[] = (string)__('Adobe\'s standard support for %1 ends on %2.', $line, $ends);
        }
        if ($newest && $newest !== $line && $status === Result::OK) {
            $status = Result::INFO;
            $found[] = (string)__('A newer release line, %1, is available.', $newest);
        }
        return new Result('version', $title, $status, implode(' ', $found), implode(' ', $advice));
    }
}
