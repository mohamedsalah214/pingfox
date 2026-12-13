<?php

namespace App\Monitoring;

final readonly class CheckResult
{
    public function __construct(
        public bool $isUp,
        public ?int $responseTimeMs = null,
        public ?int $statusCode = null,
        public ?string $message = null,
    ) {}

    public static function up(?int $responseTimeMs = null, ?int $statusCode = null, ?string $message = null): self
    {
        return new self(true, $responseTimeMs, $statusCode, $message);
    }

    public static function down(string $message, ?int $responseTimeMs = null, ?int $statusCode = null): self
    {
        return new self(false, $responseTimeMs, $statusCode, $message);
    }
}
