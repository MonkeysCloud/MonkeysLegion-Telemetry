<?php

declare(strict_types=1);

namespace MonkeysLegion\Telemetry\Exception;

/**
 * Exception for tracing-related errors.
 */
class TracingException extends TelemetryException
{

    /**
     * Creates an exception for a not found span.
     *
     * @param string $spanId The ID of the span that was not found.
     *
     * @return static
     */
    public static function spanNotFound(string $spanId): static
    {
        return new static("Span with ID '{$spanId}' not found");
    }

    /**
     * Creates an exception for no active span in context.
     *
     * @return static
     */
    public static function noActiveSpan(): static
    {
        return new static('No active span in context');
    }

    /**
     * Creates an exception for failed span export.
     *
     * @param string     $exporter The name of the exporter that failed.
     * @param \Throwable $previous The previous exception.
     *
     * @return static
     */
    public static function exportFailed(string $exporter, \Throwable $previous): static
    {
        return new static(
            "Failed to export spans via '{$exporter}': {$previous->getMessage()}",
            previous: $previous,
        );
    }
}
