<?php

declare(strict_types=1);

namespace MonkeysLegion\Telemetry\Exception;

/**
 * Exception for metrics-related errors.
 */
class MetricsException extends TelemetryException
{
    /**
     * Create an exception for failed metric registration.
     *
     * @param string $name The metric name
     * @param string $type The metric type (e.g., counter, gauge)
     * @param \Throwable $previous The previous exception
     *
     * @return static
     */
    public static function registrationFailed(string $name, string $type, \Throwable $previous): static
    {
        return new static(
            "Failed to register {$type} metric '{$name}': {$previous->getMessage()}",
            previous: $previous,
        );
    }

    /**
     * Create an exception for failed connection to metrics backend.
     *
     * @param string $backend The backend name
     * @param string $reason The reason for failure
     *
     * @return static
     */
    public static function connectionFailed(string $backend, string $reason): static
    {
        return new static("Failed to connect to metrics backend '{$backend}': {$reason}");
    }

    /**
     * Create an exception for invalid metrics configuration.
     *
     * @param string $message The configuration error message
     *
     * @return static
     */
    public static function invalidConfiguration(string $message): static
    {
        return new static("Invalid metrics configuration: {$message}");
    }
}
