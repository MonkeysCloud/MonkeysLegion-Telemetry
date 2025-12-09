<?php

declare(strict_types=1);

namespace MonkeysLegion\Telemetry\Tracing;

/**
 * No-op tracer implementation.
 */
final class NullTracer implements TracerInterface
{
    /**
     * @param string $name
     * @param SpanKind $kind
     * @param SpanInterface|null $parent
     * @param array $attributes
     * @return SpanInterface
     */
    public function startSpan(
        string $name,
        SpanKind $kind = SpanKind::INTERNAL,
        ?SpanInterface $parent = null,
        array $attributes = [],
    ): SpanInterface {
        return new NullSpan($name);
    }

    /**
     * @return SpanInterface|null
     */
    public function getActiveSpan(): ?SpanInterface
    {
        return null;
    }

    /**
     * @param SpanInterface|null $span
     * @return void
     */
    public function setActiveSpan(?SpanInterface $span): void
    {
        // no-op
    }

    /**
     * @param string $name
     * @param callable $callback
     * @param SpanKind $kind
     * @param array $attributes
     * @return mixed
     */
    public function trace(
        string $name,
        callable $callback,
        SpanKind $kind = SpanKind::INTERNAL,
        array $attributes = [],
    ): mixed {
        return $callback();
    }

    /**
     * @return void
     */
    public function endActiveSpan(): void
    {
        // no-op
    }

    /**
     * @return array
     */
    public function getSpans(): array
    {
        return [];
    }

    /**
     * @return void
     */
    public function flush(): void
    {
        // no-op
    }

    /**
     * @param array $carrier
     * @return array
     */
    public function extract(array $carrier): array
    {
        return ['trace_id' => null, 'span_id' => null, 'sampled' => false];
    }

    /**
     * @param array $carrier
     * @return array
     */
    public function inject(array $carrier): array
    {
        return $carrier;
    }
}
