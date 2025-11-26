<?php

declare(strict_types=1);

namespace MonkeysLegion\Telemetry\Metrics;

/**
 * No-op metrics implementation.
 * 
 * Useful for:
 * - Development environments
 * - Testing
 * - When metrics collection is disabled
 */
final class NullMetrics extends AbstractMetrics
{
    /** @var array<string, array{type: string, value: float, labels: array<string, string>}> */
    private array $metrics = [];

    private bool $trackMetrics;

    /**
     * @param string $namespace The namespace for the metrics.
     * @param bool $trackMetrics Whether to track metrics or not.
     */
    public function __construct(
        string $namespace = 'app',
        bool $trackMetrics = false,
    ) {
        parent::__construct($namespace);
        $this->trackMetrics = $trackMetrics;
    }

    /**
     * Increment a counter metric.
     *
     * @param string $name The name of the counter.
     * @param float $delta The amount to increment the counter by.
     * @param array<string, string> $labels Optional labels for the metric.
     */
    public function counter(string $name, float $delta = 1.0, array $labels = []): void
    {
        if ($this->trackMetrics) {
            $key = $this->buildKey($name, $labels);
            $this->metrics[$key] ??= ['type' => 'counter', 'value' => 0.0, 'labels' => $labels];
            $this->metrics[$key]['value'] += $delta;
        }
    }

    /**
     * Set a gauge metric.
     *
     * @param string $name The name of the gauge.
     * @param float $value The value to set the gauge to.
     * @param array<string, string> $labels Optional labels for the metric.
     */
    public function gauge(string $name, float $value, array $labels = []): void
    {
        if ($this->trackMetrics) {
            $key = $this->buildKey($name, $labels);
            $this->metrics[$key] = ['type' => 'gauge', 'value' => $value, 'labels' => $labels];
        }
    }

    /**
     * Observe a value for a histogram metric.
     *
     * @param string $name The name of the histogram.
     * @param float $value The value to observe.
     * @param array<string, string> $labels Optional labels for the metric.
     * @param array<float> $buckets Optional buckets for the histogram.
     */
    public function histogram(string $name, float $value, array $labels = [], array $buckets = []): void
    {
        if ($this->trackMetrics) {
            $key = $this->buildKey($name, $labels);
            $this->metrics[$key] ??= ['type' => 'histogram', 'value' => 0.0, 'labels' => $labels, 'observations' => []];
            $this->metrics[$key]['observations'][] = $value;
            $this->metrics[$key]['value'] = count($this->metrics[$key]['observations']);
        }
    }

    /**
     * Observe a value for a summary metric.
     *
     * @param string $name The name of the summary.
     * @param float $value The value to observe.
     * @param array<string, string> $labels Optional labels for the metric.
     */
    public function summary(string $name, float $value, array $labels = []): void
    {
        if ($this->trackMetrics) {
            $key = $this->buildKey($name, $labels);
            $this->metrics[$key] ??= ['type' => 'summary', 'value' => 0.0, 'labels' => $labels, 'observations' => []];
            $this->metrics[$key]['observations'][] = $value;
            $this->metrics[$key]['value'] = count($this->metrics[$key]['observations']);
        }
    }

    /**
     * Get all tracked metrics.
     *
     * @return array<string, array{type: string, value: float, labels: array<string, string>}>
     */
    public function getMetrics(): array
    {
        return $this->metrics;
    }

    /**
     * Reset all tracked metrics.
     */
    public function reset(): void
    {
        $this->metrics = [];
    }

    /**
     * Build a unique key for a metric with labels.
     *
     * @param array<string, string> $labels
     */
    private function buildKey(string $name, array $labels): string
    {
        $labelStr = empty($labels) ? '' : '_' . md5(serialize($labels));
        return $this->buildName($name) . $labelStr;
    }
}
