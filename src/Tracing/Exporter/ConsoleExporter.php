<?php

declare(strict_types=1);

namespace MonkeysLegion\Telemetry\Tracing\Exporter;

use MonkeysLegion\Telemetry\Tracing\SpanInterface;

/**
 * Exports spans to console/stderr for debugging.
 */
final class ConsoleExporter implements SpanExporterInterface
{
    /** @var resource */
    private $stream;

    /**
     * @param resource|null $stream
     */
    public function __construct(
        mixed $stream = null,
        private readonly bool $prettyPrint = true,
    ) {
        $this->stream = $stream ?? STDERR;
    }

    /**
     * Exports an array of spans to the console.
     *
     * @param SpanInterface[] $spans The spans to export.
     */
    public function export(array $spans): void
    {
        foreach ($spans as $span) {
            $data = $span->toArray();
            $flags = JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE;

            if ($this->prettyPrint) {
                $flags |= JSON_PRETTY_PRINT;
            }

            $json = json_encode($data, $flags);
            fwrite($this->stream, "[TRACE] {$json}\n");
        }
    }

    /**
     * Shutdown the exporter.
     */
    public function shutdown(): void
    {
        // no-op for console
    }
}
