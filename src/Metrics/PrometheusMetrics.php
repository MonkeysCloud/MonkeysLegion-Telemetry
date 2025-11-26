<?php

declare(strict_types=1);

namespace MonkeysLegion\Telemetry\Metrics;

use Prometheus\CollectorRegistry;
use Prometheus\Counter;
use Prometheus\Gauge;
use Prometheus\Histogram;
use Prometheus\RenderTextFormat;
use Prometheus\Storage\Adapter;
use Prometheus\Storage\InMemory;
use MonkeysLegion\Telemetry\Exception\MetricsException;

/**
 * Prometheus metrics adapter using promphp/prometheus_client_php.
 *
 * Supports Redis, APC, or In-Memory storage backends.
 *
 * Usage:
 *   $metrics = new PrometheusMetrics(new Redis(['host' => '127.0.0.1']));
 *   $metrics->counter('http_requests_total', 1, ['method' => 'GET', 'status' => '200']);
 */
final class PrometheusMetrics extends AbstractMetrics
{
    private CollectorRegistry $registry;

    /** @var array<float> Default histogram buckets */
    private const DEFAULT_BUCKETS = [
        0.005, 0.01, 0.025, 0.05, 0.075, 0.1, 0.25, 0.5, 0.75, 1.0, 2.5, 5.0, 7.5, 10.0,
    ];

    /** @var array<string, Counter> */
    private array $counters = [];

    /** @var array<string, Gauge> */
    private array $gauges = [];

    /** @var array<string, Histogram> */
    private array $histograms = [];

    /** @var array<string, \Prometheus\Summary> */
    private array $summaries = [];

    /**
     * @param Adapter|null $adapter Storage adapter (e.g., Redis, APC, InMemory). Defaults to InMemory.
     * @param string $namespace Metric namespace (default: 'app').
     * @param string $help Default help text for metrics.
     */
    public function __construct(
        ?Adapter $adapter = null,
        string $namespace = 'app',
        private readonly string $help = '',
    ) {
        parent::__construct($namespace);
        $this->registry = new CollectorRegistry($adapter ?? new InMemory());
    }

    /**
     * Get the underlying registry for advanced operations.
     */
    public function getRegistry(): CollectorRegistry
    {
        return $this->registry;
    }

    /**
     * Increment a counter metric.
     *
     * @param string $name Metric name.
     * @param float $delta Amount to increment by (default: 1.0).
     * @param array<string, string> $labels Optional labels.
     *
     * @throws MetricsException on registration failure.
     */
    public function counter(string $name, float $delta = 1.0, array $labels = []): void
    {
        $labels = $this->mergeLabels($labels);
        $name = $this->sanitizeName($name);
        $labelKeys = array_keys($labels);

        try {
            $key = $this->getCacheKey($name, $labelKeys);

            if (!isset($this->counters[$key])) {
                $this->counters[$key] = $this->registry->getOrRegisterCounter(
                    $this->namespace,
                    $name,
                    $this->help ?: "Counter for {$name}",
                    $labelKeys,
                );
            }

            $this->counters[$key]->incBy($delta, array_values($labels));
        } catch (\Throwable $e) {
            throw MetricsException::registrationFailed($name, 'counter', $e);
        }
    }

    /**
     * Set a gauge metric.
     *
     * @param string $name Metric name.
     * @param float $value Value to set.
     * @param array<string, string> $labels Optional labels.
     *
     * @throws MetricsException on registration failure.
     */
    public function gauge(string $name, float $value, array $labels = []): void
    {
        $labels = $this->mergeLabels($labels);
        $name = $this->sanitizeName($name);
        $labelKeys = array_keys($labels);

        try {
            $key = $this->getCacheKey($name, $labelKeys);

            if (!isset($this->gauges[$key])) {
                $this->gauges[$key] = $this->registry->getOrRegisterGauge(
                    $this->namespace,
                    $name,
                    $this->help ?: "Gauge for {$name}",
                    $labelKeys,
                );
            }

            $this->gauges[$key]->set($value, array_values($labels));
        } catch (\Throwable $e) {
            throw MetricsException::registrationFailed($name, 'gauge', $e);
        }
    }

    /**
     * Observe a value in a histogram metric.
     *
     * @param string $name Metric name.
     * @param float $value Value to observe.
     * @param array<string, string> $labels Optional labels.
     * @param array<float> $buckets Optional custom buckets.
     *
     * @throws MetricsException on registration failure.
     */
    public function histogram(string $name, float $value, array $labels = [], array $buckets = []): void
    {
        $labels = $this->mergeLabels($labels);
        $name = $this->sanitizeName($name);
        $labelKeys = array_keys($labels);
        $buckets = $buckets ?: self::DEFAULT_BUCKETS;

        try {
            $key = $this->getCacheKey($name, $labelKeys);

            if (!isset($this->histograms[$key])) {
                $this->histograms[$key] = $this->registry->getOrRegisterHistogram(
                    $this->namespace,
                    $name,
                    $this->help ?: "Histogram for {$name}",
                    $labelKeys,
                    $buckets,
                );
            }

            $this->histograms[$key]->observe($value, array_values($labels));
        } catch (\Throwable $e) {
            throw MetricsException::registrationFailed($name, 'histogram', $e);
        }
    }

    /**
     * Observe a value in a summary metric.
     *
     * @param string $name Metric name.
     * @param float $value Value to observe.
     * @param array<string, string> $labels Optional labels.
     *
     * @throws MetricsException on registration failure.
     */
    public function summary(string $name, float $value, array $labels = []): void
    {
        $labels = $this->mergeLabels($labels);
        $name = $this->sanitizeName($name);
        $labelKeys = array_keys($labels);

        try {
            $key = $this->getCacheKey($name, $labelKeys);

            if (!isset($this->summaries[$key])) {
                $this->summaries[$key] = $this->registry->getOrRegisterSummary(
                    $this->namespace,
                    $name,
                    $this->help ?: "Summary for {$name}",
                    $labelKeys,
                    600, // maxAgeSeconds
                    [0.01, 0.05, 0.5, 0.95, 0.99], // quantiles
                );
            }

            $this->summaries[$key]->observe($value, array_values($labels));
        } catch (\Throwable $e) {
            throw MetricsException::registrationFailed($name, 'summary', $e);
        }
    }

    /**
     * Get all collected metrics.
     *
     * @return array<\Prometheus\MetricFamilySamples>
     */
    public function getMetrics(): array
    {
        return $this->registry->getMetricFamilySamples();
    }

    /**
     * Render metrics in Prometheus text format.
     */
    public function render(): string
    {
        $renderer = new RenderTextFormat();
        return $renderer->render($this->registry->getMetricFamilySamples());
    }

    /**
     * Wipe all metrics from storage.
     */
    public function wipe(): void
    {
        $this->registry->wipeStorage();
        $this->counters = [];
        $this->gauges = [];
        $this->histograms = [];
        $this->summaries = [];
    }

    /**
     * @param array<string> $labelKeys
     */
    private function getCacheKey(string $name, array $labelKeys): string
    {
        return $name . '||' . implode('||', $labelKeys);
    }
}
