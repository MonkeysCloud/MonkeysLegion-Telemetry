<?php

declare(strict_types=1);

namespace MonkeysLegion\Telemetry\Tracing;

/**
 * Default span implementation.
 */
final class Span implements SpanInterface
{
    private SpanStatus $status = SpanStatus::UNSET;
    private ?string $statusDescription = null;

    /** @var array<string, mixed> */
    private array $attributes = [];

    /** @var array<array{name: string, attributes: array<string, mixed>, timestamp: int}> */
    private array $events = [];

    /* @var int */
    private int $startTime;

    /* @var int|null */
    private ?int $endTime = null;

    /**
     * @param string $spanId
     * @param string $traceId
     * @param string $name
     * @param string|null $parentSpanId
     * @param SpanKind $kind
     * @param int|null $startTime
     */
    public function __construct(
        private readonly string $spanId,
        private readonly string $traceId,
        private readonly string $name,
        private readonly ?string $parentSpanId = null,
        private readonly SpanKind $kind = SpanKind::INTERNAL,
        ?int $startTime = null,
    ) {
        $this->startTime = $startTime ?? hrtime(true);
    }

    /**
     * Create a new span with auto-generated IDs.
     */
    public static function create(
        string $name,
        ?string $traceId = null,
        ?string $parentSpanId = null,
        SpanKind $kind = SpanKind::INTERNAL,
    ): self {
        return new self(
            spanId: self::generateId(),
            traceId: $traceId ?? self::generateId(16),
            name: $name,
            parentSpanId: $parentSpanId,
            kind: $kind,
        );
    }

    /**
     * Generate a random hex ID.
     */
    public static function generateId(int $bytes = 8): string
    {
        return bin2hex(random_bytes($bytes));
    }

    public function getSpanId(): string
    {
        return $this->spanId;
    }

    public function getTraceId(): string
    {
        return $this->traceId;
    }

    public function getParentSpanId(): ?string
    {
        return $this->parentSpanId;
    }

    public function getName(): string
    {
        return $this->name;
    }

    public function setAttribute(string $key, mixed $value): static
    {
        $this->attributes[$key] = $value;
        return $this;
    }

    public function setAttributes(array $attributes): static
    {
        foreach ($attributes as $key => $value) {
            $this->attributes[$key] = $value;
        }
        return $this;
    }

    public function getAttributes(): array
    {
        return $this->attributes;
    }

    public function addEvent(string $name, array $attributes = [], ?int $timestamp = null): static
    {
        $this->events[] = [
            'name' => $name,
            'attributes' => $attributes,
            'timestamp' => $timestamp ?? hrtime(true),
        ];
        return $this;
    }

    public function getEvents(): array
    {
        return $this->events;
    }

    public function setStatus(SpanStatus $status, ?string $description = null): static
    {
        $this->status = $status;
        $this->statusDescription = $description;
        return $this;
    }

    public function getStatus(): SpanStatus
    {
        return $this->status;
    }

    public function getStatusDescription(): ?string
    {
        return $this->statusDescription;
    }

    public function recordException(\Throwable $exception, bool $escaped = false): static
    {
        $this->addEvent('exception', [
            'exception.type' => $exception::class,
            'exception.message' => $exception->getMessage(),
            'exception.stacktrace' => $exception->getTraceAsString(),
            'exception.escaped' => $escaped,
        ]);

        if ($this->status === SpanStatus::UNSET) {
            $this->setStatus(SpanStatus::ERROR, $exception->getMessage());
        }

        return $this;
    }

    public function end(?int $timestamp = null): void
    {
        if ($this->endTime === null) {
            $this->endTime = $timestamp ?? hrtime(true);
        }
    }

    public function hasEnded(): bool
    {
        return $this->endTime !== null;
    }

    public function getStartTime(): int
    {
        return $this->startTime;
    }

    public function getEndTime(): ?int
    {
        return $this->endTime;
    }

    public function getDuration(): ?int
    {
        if ($this->endTime === null) {
            return null;
        }

        return $this->endTime - $this->startTime;
    }

    public function getKind(): SpanKind
    {
        return $this->kind;
    }

    public function toArray(): array
    {
        return [
            'trace_id' => $this->traceId,
            'span_id' => $this->spanId,
            'parent_span_id' => $this->parentSpanId,
            'name' => $this->name,
            'kind' => $this->kind->value,
            'start_time' => $this->startTime,
            'end_time' => $this->endTime,
            'duration_ns' => $this->getDuration(),
            'duration_ms' => $this->getDuration() !== null ? $this->getDuration() / 1e6 : null,
            'status' => $this->status->value,
            'status_description' => $this->statusDescription,
            'attributes' => $this->attributes,
            'events' => $this->events,
        ];
    }
}
