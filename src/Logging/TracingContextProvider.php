<?php

declare(strict_types=1);

namespace MonkeysLegion\Telemetry\Logging;

use MonkeysLegion\Telemetry\Tracing\TracerInterface;

/**
 * Provides tracing context (trace_id, span_id) for log entries.
 */
final class TracingContextProvider implements ContextProvider
{
    public function __construct(
        private readonly TracerInterface $tracer,
    ) {}

    public function getContext(): array
    {
        $span = $this->tracer->getActiveSpan();

        if ($span === null) {
            return [];
        }

        return [
            'trace_id' => $span->getTraceId(),
            'span_id' => $span->getSpanId(),
            'parent_span_id' => $span->getParentSpanId(),
        ];
    }
}
