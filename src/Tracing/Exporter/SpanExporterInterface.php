<?php

declare(strict_types=1);

namespace MonkeysLegion\Telemetry\Tracing\Exporter;

use MonkeysLegion\Telemetry\Tracing\SpanInterface;

/**
 * Interface for exporting spans to external systems.
 */
interface SpanExporterInterface
{
    /**
     * Export a batch of spans.
     *
     * @param array<SpanInterface> $spans
     */
    public function export(array $spans): void;

    /**
     * Shutdown the exporter.
     */
    public function shutdown(): void;
}
