<?php

declare(strict_types=1);

namespace MonkeysLegion\Telemetry\Tracing;

use MonkeysLegion\Telemetry\Tracing\Exporter\SpanExporterInterface;

/**
 * Default tracer implementation.
 */
final class Tracer implements TracerInterface
{
    private ?SpanInterface $activeSpan = null;

    /** @var array<SpanInterface> */
    private array $spans = [];

    private readonly string $serviceName;
    private readonly float $sampleRate;

    /** @var array<SpanExporterInterface> */
    private array $exporters = [];

    public function __construct(
        string $serviceName = 'app',
        float $sampleRate = 1.0,
    ) {
        $this->serviceName = $serviceName;
        $this->sampleRate = max(0.0, min(1.0, $sampleRate));
    }

    /**
     * Add a span exporter.
     */
    public function addExporter(SpanExporterInterface $exporter): void
    {
        $this->exporters[] = $exporter;
    }

    public function startSpan(
        string $name,
        SpanKind $kind = SpanKind::INTERNAL,
        ?SpanInterface $parent = null,
        array $attributes = [],
    ): SpanInterface {
        $parent ??= $this->activeSpan;

        $span = new Span(
            spanId: Span::generateId(),
            traceId: $parent?->getTraceId() ?? Span::generateId(16),
            name: $name,
            parentSpanId: $parent?->getSpanId(),
            kind: $kind,
        );

        $span->setAttributes($attributes);
        $span->setAttribute('service.name', $this->serviceName);

        $this->activeSpan = $span;
        $this->spans[] = $span;

        return $span;
    }

    public function getActiveSpan(): ?SpanInterface
    {
        return $this->activeSpan;
    }

    public function setActiveSpan(?SpanInterface $span): void
    {
        $this->activeSpan = $span;
    }

    public function trace(
        string $name,
        callable $callback,
        SpanKind $kind = SpanKind::INTERNAL,
        array $attributes = [],
    ): mixed {
        if (!$this->shouldSample()) {
            return $callback();
        }

        $previousSpan = $this->activeSpan;
        $span = $this->startSpan($name, $kind, $previousSpan, $attributes);

        try {
            $result = $callback();
            $span->setStatus(SpanStatus::OK);
            return $result;
        } catch (\Throwable $e) {
            $span->recordException($e);
            throw $e;
        } finally {
            $span->end();
            $this->activeSpan = $previousSpan;
        }
    }

    public function endActiveSpan(): void
    {
        if ($this->activeSpan !== null) {
            $this->activeSpan->end();
            $this->activeSpan = null;
        }
    }

    public function getSpans(): array
    {
        return $this->spans;
    }

    public function flush(): void
    {
        if (empty($this->spans)) {
            return;
        }

        $completedSpans = array_filter(
            $this->spans,
            fn(SpanInterface $span) => $span->hasEnded(),
        );

        foreach ($this->exporters as $exporter) {
            $exporter->export($completedSpans);
        }

        // Remove exported spans
        $this->spans = array_filter(
            $this->spans,
            fn(SpanInterface $span) => !$span->hasEnded(),
        );
    }

    public function extract(array $carrier): array
    {
        // W3C Trace Context format
        $traceparent = $this->getHeader($carrier, 'traceparent');

        if ($traceparent === null) {
            return ['trace_id' => null, 'span_id' => null, 'sampled' => true];
        }

        // Format: {version}-{trace_id}-{span_id}-{flags}
        $parts = explode('-', $traceparent);

        if (count($parts) !== 4) {
            return ['trace_id' => null, 'span_id' => null, 'sampled' => true];
        }

        return [
            'trace_id' => $parts[1],
            'span_id' => $parts[2],
            'sampled' => ($parts[3] & 0x01) === 0x01,
            'tracestate' => $this->getHeader($carrier, 'tracestate'),
        ];
    }

    public function inject(array $carrier): array
    {
        if ($this->activeSpan === null) {
            return $carrier;
        }

        $flags = '01'; // sampled
        $traceparent = sprintf(
            '00-%s-%s-%s',
            $this->activeSpan->getTraceId(),
            $this->activeSpan->getSpanId(),
            $flags,
        );

        $carrier['traceparent'] = $traceparent;

        if (isset($this->activeSpan->getAttributes()['tracestate'])) {
            $carrier['tracestate'] = $this->activeSpan->getAttributes()['tracestate'];
        }

        return $carrier;
    }

    /**
     * Determine if the trace should be sampled.
     */
    private function shouldSample(): bool
    {
        // Deterministic head sampling based on Trace ID
        if ($this->activeSpan !== null) {
            $traceId = $this->activeSpan->getTraceId();
        } else {
            if ($this->activeSpan !== null) {
                // If we have an active span, we are already sampled (since we are here).
                // So we should continue to sample.
                return true; 
            }
            
            // For root spans, use random.
            return (mt_rand() / mt_getrandmax()) <= $this->sampleRate;
        }

        return (mt_rand() / mt_getrandmax()) <= $this->sampleRate;
    }

    /**
     * Get a header value from carrier.
     *
     * @param array<string, string|array<string>> $carrier
     */
    private function getHeader(array $carrier, string $name): ?string
    {
        // Check for exact match
        if (isset($carrier[$name])) {
            $value = $carrier[$name];
            return is_array($value) ? ($value[0] ?? null) : $value;
        }

        // Check case-insensitive
        foreach ($carrier as $key => $value) {
            if (strtolower($key) === strtolower($name)) {
                return is_array($value) ? ($value[0] ?? null) : $value;
            }
        }

        return null;
    }
}
