<?php

declare(strict_types=1);

namespace MonkeysLegion\Telemetry\Tracing;

/**
 * No-op span implementation.
 */
final class NullSpan implements SpanInterface
{
    /* @var int */
    private static int $counter = 0;

    /* @var string */
    private readonly string $spanId;

    /* @var string */
    private readonly string $traceId;

    /* @param string $name */
    public function __construct(
        private readonly string $name = 'null-span',
    ) {
        $this->spanId = 'null-' . (++self::$counter);
        $this->traceId = 'null-trace';
    }

    /**
     * @return string
     */
    public function getSpanId(): string
    {
        return $this->spanId;
    }

    /**
     * @return string
     */
    public function getTraceId(): string
    {
        return $this->traceId;
    }

    /**
     * @return string|null
     */
    public function getParentSpanId(): ?string
    {
        return null;
    }

    /**
     * @return string
     */
    public function getName(): string
    {
        return $this->name;
    }

    /**
     * @param string $key
     * @param mixed $value
     * @return static
     */
    public function setAttribute(string $key, mixed $value): static
    {
        return $this;
    }

    /**
     * @param array $attributes
     * @return static
     */
    public function setAttributes(array $attributes): static
    {
        return $this;
    }

    /**
     * @return array
     */
    public function getAttributes(): array
    {
        return [];
    }

    /**
     * @param string $name
     * @param array $attributes
     * @param int|null $timestamp
     * @return static
     */
    public function addEvent(string $name, array $attributes = [], ?int $timestamp = null): static
    {
        return $this;
    }

    /**
     * @return array
     */
    public function getEvents(): array
    {
        return [];
    }

    /**
     * @param SpanStatus $status
     * @param string|null $description
     * @return static
     */
    public function setStatus(SpanStatus $status, ?string $description = null): static
    {
        return $this;
    }

    /**
     * @return SpanStatus
     */
    public function getStatus(): SpanStatus
    {
        return SpanStatus::UNSET;
    }

    /**
     * @return string|null
     */
    public function getStatusDescription(): ?string
    {
        return null;
    }

    /**
     * @param \Throwable $exception
     * @param bool $escaped
     * @return static
     */
    public function recordException(\Throwable $exception, bool $escaped = false): static
    {
        return $this;
    }

    /**
     * @param int|null $timestamp
     * @return void
     */
    public function end(?int $timestamp = null): void
    {
        // no-op
    }

    /**
     * @return bool
     */
    public function hasEnded(): bool
    {
        return true;
    }

    /**
     * @return int
     */
    public function getStartTime(): int
    {
        return 0;
    }

    /**
     * @return int|null
     */
    public function getEndTime(): ?int
    {
        return 0;
    }

    /**
     * @return int|null
     */
    public function getDuration(): ?int
    {
        return 0;
    }

    /**
     * @return SpanKind
     */
    public function getKind(): SpanKind
    {
        return SpanKind::INTERNAL;
    }

    /**
     * @return array
     */
    public function toArray(): array
    {
        return [
            'span_id' => $this->spanId,
            'trace_id' => $this->traceId,
            'name' => $this->name,
        ];
    }
}
