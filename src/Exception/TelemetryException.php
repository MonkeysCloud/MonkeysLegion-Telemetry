<?php

declare(strict_types=1);

namespace MonkeysLegion\Telemetry\Exception;

/**
 * Base exception for all telemetry-related errors.
 */
class TelemetryException extends \RuntimeException
{
    /**
     * Wraps a previous exception into a TelemetryException.
     *
     * @param \Throwable $previous The original exception to wrap.
     * @param string $message Optional custom message for the new exception.
     *
     * @return static A new instance of TelemetryException wrapping the previous exception.
     */
    public static function wrap(\Throwable $previous, string $message = ''): static
    {
        return new static(
            $message ?: $previous->getMessage(),
            (int) $previous->getCode(),
            $previous,
        );
    }
}
