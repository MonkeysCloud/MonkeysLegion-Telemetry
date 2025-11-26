<?php

declare(strict_types=1);

namespace MonkeysLegion\Telemetry\Metrics;

/**
 * Decouples the codebase from any specific metrics backend.
 * 
 * Supports the four standard metric types:
 * - Counter: monotonically increasing values
 * - Gauge: point-in-time values that can go up or down
 * - Histogram: distribution of values (latencies, sizes)
 * - Summary: similar to histogram with pre-calculated quantiles
 */
interface MetricsInterface
{
    /**
     * Increment a counter metric.
     *
     * @param string $name   Metric name (will be namespaced)
     * @param float  $delta  Amount to increment (default: 1)
     * @param array<string, string> $labels  Dimensional labels
     */
    public function counter(string $name, float $delta = 1.0, array $labels = []): void;

    /**
     * Set a gauge metric to an absolute value.
     *
     * @param string $name   Metric name
     * @param float  $value  Current value
     * @param array<string, string> $labels  Dimensional labels
     */
    public function gauge(string $name, float $value, array $labels = []): void;

    /**
     * Observe a value for histogram distribution.
     *
     * @param string $name   Metric name
     * @param float  $value  Observed value
     * @param array<string, string> $labels  Dimensional labels
     * @param array<float> $buckets  Optional custom buckets
     */
    public function histogram(string $name, float $value, array $labels = [], array $buckets = []): void;

    /**
     * Observe a value for summary with quantiles.
     *
     * @param string $name   Metric name
     * @param float  $value  Observed value
     * @param array<string, string> $labels  Dimensional labels
     */
    public function summary(string $name, float $value, array $labels = []): void;

    /**
     * Start a timer and return a closure to stop it.
     *
     * Usage:
     *   $stop = $metrics->timer('request_duration');
     *   // ... do work ...
     *   $stop(['endpoint' => '/api/users']);
     *
     * @param string $name  Metric name for the histogram
     * @return callable(array<string, string>): float  Returns duration in seconds
     */
    public function timer(string $name): callable;

    /**
     * Get the namespace/prefix for all metrics.
     */
    public function getNamespace(): string;

    /**
     * Set default labels applied to all metrics.
     *
     * @param array<string, string> $labels
     */
    public function setDefaultLabels(array $labels): void;

    /**
     * Get all registered metrics (for exposition).
     *
     * @return array<string, mixed>
     */
    public function getMetrics(): array;
}
