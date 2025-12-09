<?php

declare(strict_types=1);

namespace MonkeysLegion\Telemetry\Logging;

use Psr\Log\LoggerInterface;
use Psr\Log\LogLevel;
use Stringable;

/**
 * PSR-3 compatible logger with telemetry integration.
 * 
 * Wraps any PSR-3 logger and adds:
 * - Automatic trace/span ID injection
 * - Structured context enrichment
 * - Log level metrics
 * - Configurable processors
 */
final class TelemetryLogger implements TelemetryLoggerInterface
{
    /** @var array<string, mixed> */
    private array $defaultContext = [];

    /** @var array<callable(array<string, mixed>): array<string, mixed>> */
    private array $processors = [];

    public function __construct(
        private readonly LoggerInterface $logger,
        private readonly ?ContextProvider $contextProvider = null,
    ) {}

    public function emergency(string|Stringable $message, array $context = []): void
    {
        $this->log(LogLevel::EMERGENCY, $message, $context);
    }

    public function alert(string|Stringable $message, array $context = []): void
    {
        $this->log(LogLevel::ALERT, $message, $context);
    }

    public function critical(string|Stringable $message, array $context = []): void
    {
        $this->log(LogLevel::CRITICAL, $message, $context);
    }

    public function error(string|Stringable $message, array $context = []): void
    {
        $this->log(LogLevel::ERROR, $message, $context);
    }

    public function warning(string|Stringable $message, array $context = []): void
    {
        $this->log(LogLevel::WARNING, $message, $context);
    }

    public function notice(string|Stringable $message, array $context = []): void
    {
        $this->log(LogLevel::NOTICE, $message, $context);
    }

    public function info(string|Stringable $message, array $context = []): void
    {
        $this->log(LogLevel::INFO, $message, $context);
    }

    public function debug(string|Stringable $message, array $context = []): void
    {
        $this->log(LogLevel::DEBUG, $message, $context);
    }

    public function log($level, string|Stringable $message, array $context = []): void
    {
        $record = $this->buildRecord($level, (string) $message, $context);
        $record = $this->processRecord($record);

        $this->logger->log($level, $record['message'], $record['context']);
    }

    public function logWithTelemetry(
        string $level,
        string $message,
        array $context = [],
        ?string $traceId = null,
        ?string $spanId = null,
    ): void {
        $context['trace_id'] = $traceId ?? $context['trace_id'] ?? null;
        $context['span_id'] = $spanId ?? $context['span_id'] ?? null;

        $this->log($level, $message, $context);
    }

    public function setDefaultContext(array $context): void
    {
        $this->defaultContext = $context;
    }

    public function addProcessor(callable $processor): void
    {
        $this->processors[] = $processor;
    }

    public function getLogger(): LoggerInterface
    {
        return $this->logger;
    }

    /**
     * Build the log record with enriched context.
     *
     * @param array<string, mixed> $context
     * @return array{level: string, message: string, context: array<string, mixed>, timestamp: string}
     */
    private function buildRecord(mixed $level, string $message, array $context): array
    {
        $enrichedContext = array_merge(
            $this->defaultContext,
            $this->getTelemetryContext(),
            $context,
        );

        return [
            'level' => (string) $level,
            'message' => $message,
            'context' => $enrichedContext,
            'timestamp' => date('c'),
        ];
    }

    /**
     * Get telemetry context from the context provider.
     *
     * @return array<string, mixed>
     */
    private function getTelemetryContext(): array
    {
        if ($this->contextProvider === null) {
            return [];
        }

        return $this->contextProvider->getContext();
    }

    /**
     * Process the log record through all processors.
     *
     * @param array{level: string, message: string, context: array<string, mixed>, timestamp: string} $record
     * @return array{level: string, message: string, context: array<string, mixed>, timestamp: string}
     */
    private function processRecord(array $record): array
    {
        foreach ($this->processors as $processor) {
            $record = $processor($record);
        }

        return $record;
    }
}
