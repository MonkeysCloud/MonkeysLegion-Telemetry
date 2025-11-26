<?php

declare(strict_types=1);

namespace MonkeysLegion\Telemetry\Logging;

use Psr\Log\LoggerInterface;

/**
 * Extended logging interface with telemetry features.
 */
interface TelemetryLoggerInterface extends LoggerInterface
{
    /**
     * Log with structured context that includes telemetry data.
     *
     * @param array<string, mixed> $context
     */
    public function logWithTelemetry(
        string $level,
        string $message,
        array $context = [],
        ?string $traceId = null,
        ?string $spanId = null,
    ): void;

    /**
     * Set default context added to all log entries.
     *
     * @param array<string, mixed> $context
     */
    public function setDefaultContext(array $context): void;

    /**
     * Add a processor to transform log entries.
     *
     * @param callable(array<string, mixed>): array<string, mixed> $processor
     */
    public function addProcessor(callable $processor): void;

    /**
     * Get the underlying PSR-3 logger.
     */
    public function getLogger(): LoggerInterface;
}
