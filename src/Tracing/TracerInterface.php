<?php

declare(strict_types=1);

namespace MonkeysLegion\Telemetry\Tracing;

/**
 * Interface for creating and managing spans.
 */
interface TracerInterface
{
    /**
     * Create and start a new span.
     *
     * @param array<string, mixed> $attributes Initial attributes
     */
    public function startSpan(
        string $name,
        SpanKind $kind = SpanKind::INTERNAL,
        ?SpanInterface $parent = null,
        array $attributes = [],
    ): SpanInterface;

    /**
     * Get the currently active span.
     */
    public function getActiveSpan(): ?SpanInterface;

    /**
     * Set the active span.
     */
    public function setActiveSpan(?SpanInterface $span): void;

    /**
     * Execute a callable within a span context.
     *
     * @template T
     * @param callable(): T $callback
     * @param array<string, mixed> $attributes
     * @return T
     */
    public function trace(
        string $name,
        callable $callback,
        SpanKind $kind = SpanKind::INTERNAL,
        array $attributes = [],
    ): mixed;

    /**
     * End the active span.
     */
    public function endActiveSpan(): void;

    /**
     * Get all completed spans.
     *
     * @return array<SpanInterface>
     */
    public function getSpans(): array;

    /**
     * Flush spans to the exporter.
     */
    public function flush(): void;

    /**
     * Extract trace context from carrier (e.g., HTTP headers).
     *
     * @param array<string, string|array<string>> $carrier
     * @return array{trace_id: string|null, span_id: string|null, sampled: bool}
     */
    public function extract(array $carrier): array;

    /**
     * Inject trace context into carrier (e.g., HTTP headers).
     *
     * @param array<string, string> $carrier
     * @return array<string, string>
     */
    public function inject(array $carrier): array;
}
