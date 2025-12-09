<?php

declare(strict_types=1);

namespace MonkeysLegion\Telemetry\Tracing;

/**
 * Represents a single unit of work in a distributed trace.
 */
interface SpanInterface
{
    /**
     * Get the unique span identifier.
     */
    public function getSpanId(): string;

    /**
     * Get the trace identifier (shared across all spans in a trace).
     */
    public function getTraceId(): string;

    /**
     * Get the parent span ID (null if root span).
     */
    public function getParentSpanId(): ?string;

    /**
     * Get the span name/operation.
     */
    public function getName(): string;

    /**
     * Set an attribute on the span.
     */
    public function setAttribute(string $key, mixed $value): static;

    /**
     * Set multiple attributes.
     *
     * @param array<string, mixed> $attributes
     */
    public function setAttributes(array $attributes): static;

    /**
     * Get all attributes.
     *
     * @return array<string, mixed>
     */
    public function getAttributes(): array;

    /**
     * Add an event to the span timeline.
     *
     * @param array<string, mixed> $attributes
     */
    public function addEvent(string $name, array $attributes = [], ?int $timestamp = null): static;

    /**
     * Get all events.
     *
     * @return array<array{name: string, attributes: array<string, mixed>, timestamp: int}>
     */
    public function getEvents(): array;

    /**
     * Set the span status.
     */
    public function setStatus(SpanStatus $status, ?string $description = null): static;

    /**
     * Get the span status.
     */
    public function getStatus(): SpanStatus;

    /**
     * Get the status description.
     */
    public function getStatusDescription(): ?string;

    /**
     * Record an exception on the span.
     */
    public function recordException(\Throwable $exception, bool $escaped = false): static;

    /**
     * End the span (records the end timestamp).
     */
    public function end(?int $timestamp = null): void;

    /**
     * Check if the span has ended.
     */
    public function hasEnded(): bool;

    /**
     * Get the start timestamp (nanoseconds).
     */
    public function getStartTime(): int;

    /**
     * Get the end timestamp (nanoseconds), or null if not ended.
     */
    public function getEndTime(): ?int;

    /**
     * Get the duration in nanoseconds (or null if not ended).
     */
    public function getDuration(): ?int;

    /**
     * Get the span kind.
     */
    public function getKind(): SpanKind;

    /**
     * Export the span as an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(): array;
}
