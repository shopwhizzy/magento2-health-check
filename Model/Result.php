<?php
/**
 * @copyright ShopWhizzy (https://shopwhizzy.com)
 * @license   MIT
 */
declare(strict_types=1);

namespace ShopWhizzy\HealthCheck\Model;

/**
 * The outcome of one check: a status, what was found and what to do about it.
 */
class Result
{
    public const OK = 'ok';
    public const INFO = 'info';
    public const WARNING = 'warning';
    public const CRITICAL = 'critical';

    private const RANK = [self::OK => 0, self::INFO => 1, self::WARNING => 2, self::CRITICAL => 3];

    public function __construct(
        private readonly string $code,
        private readonly string $title,
        private readonly string $status,
        private readonly string $message,
        private readonly string $advice = ''
    ) {
    }

    public function getCode(): string
    {
        return $this->code;
    }

    public function getTitle(): string
    {
        return $this->title;
    }

    public function getStatus(): string
    {
        return $this->status;
    }

    public function getMessage(): string
    {
        return $this->message;
    }

    public function getAdvice(): string
    {
        return $this->advice;
    }

    public function getRank(): int
    {
        return self::RANK[$this->status] ?? 0;
    }

    /**
     * The worse of two statuses.
     */
    public static function worst(string $a, string $b): string
    {
        return (self::RANK[$a] ?? 0) >= (self::RANK[$b] ?? 0) ? $a : $b;
    }
}
