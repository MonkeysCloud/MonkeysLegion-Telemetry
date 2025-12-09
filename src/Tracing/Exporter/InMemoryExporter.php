<?php

declare(strict_types=1);

namespace MonkeysLegion\Telemetry\Tracing\Exporter;

use MonkeysLegion\Telemetry\Tracing\SpanInterface;

/**
 * Stores spans in memory for testing.
 */
final class InMemoryExporter implements SpanExporterInterface
{
    /** @var array<SpanInterface> */
    private array $spans = [];

    public function export(array $spans): void
    {
        foreach ($spans as $span) {
            $this->spans[] = $span;
        }
    }

    /**
     * Get all exported spans.
     *
     * @return array<SpanInterface>
     */
    public function getSpans(): array
    {
        return $this->spans;
    }

    /**
     * Get spans as arrays.
     *
     * @return array<array<string, mixed>>
     */
    public function getSpansAsArrays(): array
    {
        return array_map(fn(SpanInterface $s) => $s->toArray(), $this->spans);
    }

    /**
     * Clear all spans.
     */
    public function reset(): void
    {
        $this->spans = [];
    }

    public function shutdown(): void
    {
        // no-op
    }
}
