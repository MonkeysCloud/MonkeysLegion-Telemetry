<?php

declare(strict_types=1);

namespace MonkeysLegion\Telemetry;

use MonkeysLegion\Telemetry\Factory\TelemetryFactory;
use MonkeysLegion\Telemetry\Logging\TelemetryLogger;
use MonkeysLegion\Telemetry\Metrics\MetricsInterface;
use MonkeysLegion\Telemetry\Metrics\NullMetrics;
use MonkeysLegion\Telemetry\Tracing\NullTracer;
use MonkeysLegion\Telemetry\Tracing\SpanInterface;
use MonkeysLegion\Telemetry\Tracing\SpanKind;
use MonkeysLegion\Telemetry\Tracing\TracerInterface;

/**
 * Main facade for telemetry operations.
 *
 * Provides a simple, static API for common telemetry tasks.
 *
 * Usage:
 *   // Initialize
 *   Telemetry::init(['metrics' => ['driver' => 'statsd']]);
 *
 *   // Metrics
 *   Telemetry::counter('requests_total');
 *   Telemetry::histogram('response_time', 0.123);
 *
 *   // Tracing
 *   Telemetry::trace('fetch-user', fn() => $this->fetchUser($id));
 *
 *   // Logging
 *   Telemetry::log()->info('User fetched', ['id' => $id]);
 */
final class Telemetry
{
    private static ?MetricsInterface $metrics = null;
    private static ?TracerInterface $tracer = null;
    private static ?TelemetryLogger $logger = null;
    private static bool $initialized = false;

    /**
     * Initialize telemetry with configuration.
     *
     * @param array{
     *   metrics?: array<string, mixed>,
     *   tracing?: array<string, mixed>,
     *   logging?: array<string, mixed>
     * } $config
     */
    public static function init(array $config = []): void
    {
        $components = TelemetryFactory::create($config);

        self::$metrics = $components['metrics'];
        self::$tracer = $components['tracer'];
        self::$logger = $components['logger'];
        self::$initialized = true;
    }

    /**
     * Get the metrics instance.
     */
    public static function metrics(): MetricsInterface
    {
        return self::$metrics ?? new NullMetrics();
    }

    /**
     * Get the tracer instance.
     */
    public static function tracer(): TracerInterface
    {
        return self::$tracer ?? new NullTracer();
    }

    /**
     * Get the logger instance.
     */
    public static function log(): ?TelemetryLogger
    {
        return self::$logger;
    }

    /**
     * Set custom metrics implementation.
     */
    public static function setMetrics(MetricsInterface $metrics): void
    {
        self::$metrics = $metrics;
    }

    /**
     * Set custom tracer implementation.
     */
    public static function setTracer(TracerInterface $tracer): void
    {
        self::$tracer = $tracer;
    }

    /**
     * Set custom logger implementation.
     */
    public static function setLogger(TelemetryLogger $logger): void
    {
        self::$logger = $logger;
    }

    /**
     * Increment a counter.
     *
     * @param array<string, string> $labels
     */
    public static function counter(string $name, float $delta = 1.0, array $labels = []): void
    {
        self::metrics()->counter($name, $delta, $labels);
    }

    /**
     * Set a gauge value.
     *
     * @param array<string, string> $labels
     */
    public static function gauge(string $name, float $value, array $labels = []): void
    {
        self::metrics()->gauge($name, $value, $labels);
    }

    /**
     * Record a histogram observation.
     *
     * @param array<string, string> $labels
     * @param array<float> $buckets
     */
    public static function histogram(
        string $name,
        float $value,
        array $labels = [],
        array $buckets = [],
    ): void {
        self::metrics()->histogram($name, $value, $labels, $buckets);
    }

    /**
     * Start a timer.
     *
     * @return callable(array<string, string>): float
     */
    public static function timer(string $name): callable
    {
        return self::metrics()->timer($name);
    }

    /**
     * Execute a callable within a traced span.
     *
     * @template T
     * @param callable(): T $callback
     * @param array<string, mixed> $attributes
     * @return T
     */
    public static function trace(
        string $name,
        callable $callback,
        SpanKind $kind = SpanKind::INTERNAL,
        array $attributes = [],
    ): mixed {
        return self::tracer()->trace($name, $callback, $kind, $attributes);
    }

    /**
     * Start a new span.
     *
     * @param array<string, mixed> $attributes
     */
    public static function startSpan(
        string $name,
        SpanKind $kind = SpanKind::INTERNAL,
        array $attributes = [],
    ): SpanInterface {
        return self::tracer()->startSpan($name, $kind, null, $attributes);
    }

    /**
     * Get the active span.
     */
    public static function activeSpan(): ?SpanInterface
    {
        return self::tracer()->getActiveSpan();
    }

    /**
     * Get the current trace ID.
     */
    public static function traceId(): ?string
    {
        return self::tracer()->getActiveSpan()?->getTraceId();
    }

    /**
     * Flush all pending telemetry data.
     */
    public static function flush(): void
    {
        self::tracer()->flush();
    }

    /**
     * Reset telemetry (useful for testing).
     */
    public static function reset(): void
    {
        self::$metrics = null;
        self::$tracer = null;
        self::$logger = null;
        self::$initialized = false;
    }

    /**
     * Check if telemetry is initialized.
     */
    public static function isInitialized(): bool
    {
        return self::$initialized;
    }
}
