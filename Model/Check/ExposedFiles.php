<?php
/**
 * @copyright ShopWhizzy (https://shopwhizzy.com)
 * @license   MIT
 */
declare(strict_types=1);

namespace ShopWhizzy\HealthCheck\Model\Check;

use Magento\Framework\App\Filesystem\DirectoryList;
use ShopWhizzy\HealthCheck\Model\Result;

/**
 * Files that should never sit in a public folder: database dumps, archives, phpinfo pages, database tools.
 * Only looks at file names in the web roots (Magento root and pub/), never reads their contents.
 */
class ExposedFiles implements CheckInterface
{
    private const NAMES = ['phpinfo.php', 'info.php', 'test.php', 'adminer.php', 'phpmyadmin', 'pma', '.env', 'dump.sql', 'backup.sql', 'db.sql', 'database.sql'];
    private const EXT = '/\.(sql|sql\.gz|tar|tar\.gz|tgz|zip|rar|7z|bak|old)$/i';

    public function __construct(private readonly DirectoryList $dirs)
    {
    }

    public function run(): Result
    {
        $title = (string)__('Files left in public folders');
        $found = [];
        $inPub = false;
        $pub = $this->dirs->getPath(DirectoryList::PUB);
        foreach ([$this->dirs->getRoot(), $pub] as $dir) {
            $entries = @scandir($dir) ?: [];
            foreach ($entries as $name) {
                if ($name === '.' || $name === '..') {
                    continue;
                }
                if (in_array(strtolower($name), self::NAMES, true) || preg_match(self::EXT, $name)) {
                    $found[] = rtrim(str_replace($this->dirs->getRoot(), '', $dir), '/') . '/' . $name;
                    $inPub = $inPub || $dir === $pub;
                }
            }
        }
        $pubGit = $this->dirs->getPath(DirectoryList::PUB) . '/.git';
        if (is_dir($pubGit)) {
            $found[] = '/pub/.git';
            $inPub = true;
        }
        if (!$found) {
            return new Result('exposed_files', $title, Result::OK, (string)__('No dumps, archives, phpinfo pages or database tools in the web roots.'));
        }
        return new Result('exposed_files', $title, $inPub ? Result::CRITICAL : Result::WARNING,
            (string)__('Found: %1. If the web server serves that folder, anyone who guesses the name can download or open them.', implode(', ', array_slice($found, 0, 15))),
            (string)__('Move these files out of the web root or delete them. A phpinfo page or database tool should never be public.'));
    }
}
