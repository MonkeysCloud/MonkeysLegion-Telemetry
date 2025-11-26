<?php

declare(strict_types=1);

namespace MonkeysLegion\Telemetry\Metrics;

/**
 * In-memory metrics storage.
 * 
 * Useful for:
 * - Unit testing
 * - Development environments
 * - Single-request metrics collection
 * - Exporting to other formats
 */
final class InMemoryMetrics extends AbstractMetrics
{
    /** @var array<string, array{type: string, value: float, labels: array<string, string>, updated_at: int}> */
    private array $counters = [];

    /** @var array<string, array{type: string, value: float, labels: array<string, string>, updated_at: int}> */
    private array $gauges = [];

    /** @var array<string, array{type: string, count: int, sum: float, observations: array<float>, labels: array<string, string>, buckets: array<float>, updated_at: int}> */
    private array $histograms = [];

    /** @var array<string, array{type: string, count: int, sum: float, observations: array<float>, labels: array<string, string>, updated_at: int}> */
    private array $summaries = [];

    /**
     * Increment a counter metric.
     *
     * @param array<string, string> $labels
     */
    public function counter(string $name, float $delta = 1.0, array $labels = []): void
    {
        $labels = $this->mergeLabels($labels);
        $key = $this->buildKey($name, $labels);

        if (!isset($this->counters[$key])) {
            $this->counters[$key] = [
                'type' => 'counter',
                'name' => $this->buildName($name),
                'value' => 0.0,
                'labels' => $labels,
                'updated_at' => time(),
            ];
        }

        $this->counters[$key]['value'] += $delta;
        $this->counters[$key]['updated_at'] = time();
    }

    /**
     * Set a gauge metric.
     *
     * @param array<string, string> $labels
     */
    public function gauge(string $name, float $value, array $labels = []): void
    {
        $labels = $this->mergeLabels($labels);
        $key = $this->buildKey($name, $labels);

        $this->gauges[$key] = [
            'type' => 'gauge',
            'name' => $this->buildName($name),
            'value' => $value,
            'labels' => $labels,
            'updated_at' => time(),
        ];
    }

    /**
     * Observe a value for a histogram metric.
     *
     * @param array<string, string> $labels
     * @param array<float> $buckets
     */
    public function histogram(string $name, float $value, array $labels = [], array $buckets = []): void
    {
        $labels = $this->mergeLabels($labels);
        $key = $this->buildKey($name, $labels);

        if (!isset($this->histograms[$key])) {
            $this->histograms[$key] = [
                'type' => 'histogram',
                'name' => $this->buildName($name),
                'count' => 0,
                'sum' => 0.0,
                'observations' => [],
                'labels' => $labels,
                'buckets' => $buckets ?: [0.005, 0.01, 0.025, 0.05, 0.1, 0.25, 0.5, 1.0, 2.5, 5.0, 10.0],
                'updated_at' => time(),
            ];
        }

        $this->histograms[$key]['count']++;
        $this->histograms[$key]['sum'] += $value;
        $this->histograms[$key]['observations'][] = $value;
        $this->histograms[$key]['updated_at'] = time();
    }

    /**
     * Observe a value for a summary metric.
     *
     * @param array<string, string> $labels
     */
    public function summary(string $name, float $value, array $labels = []): void
    {
        $labels = $this->mergeLabels($labels);
        $key = $this->buildKey($name, $labels);

        if (!isset($this->summaries[$key])) {
            $this->summaries[$key] = [
                'type' => 'summary',
                'name' => $this->buildName($name),
                'count' => 0,
                'sum' => 0.0,
                'observations' => [],
                'labels' => $labels,
                'updated_at' => time(),
            ];
        }

        $this->summaries[$key]['count']++;
        $this->summaries[$key]['sum'] += $value;
        $this->summaries[$key]['observations'][] = $value;
        $this->summaries[$key]['updated_at'] = time();
    }

    /**
     * Get all metrics.
     *
     * @return array{
     *     counters: array<string, array{type: string, value: float, labels: array<string, string>, updated_at: int}>,
     *     gauges: array<string, array{type: string, value: float, labels: array<string, string>, updated_at: int}>,
     *     histograms: array<string, array{type: string, count: int, sum: float, observations: array<float>, labels: array<string, string>, buckets: array<float>, updated_at: int}>,
     *     summaries: array<string, array{type: string, count: int, sum: float, observations: array<float>, labels: array<string, string>, updated_at: int}>
     * }
     */
    public function getMetrics(): array
    {
        return [
            'counters' => $this->counters,
            'gauges' => $this->gauges,
            'histograms' => $this->histograms,
            'summaries' => $this->summaries,
        ];
    }

    /**
     * Get all counters.
     *
     * @return array<string, array{type: string, value: float, labels: array<string, string>, updated_at: int}>
     */
    public function getCounters(): array
    {
        return $this->counters;
    }

    /**
     * Get all gauges.
     *
     * @return array<string, array{type: string, value: float, labels: array<string, string>, updated_at: int}>
     */
    public function getGauges(): array
    {
        return $this->gauges;
    }

    /**
     * Get all histograms.
     *
     * @return array<string, array{type: string, count: int, sum: float, observations: array<float>, labels: array<string, string>, buckets: array<float>, updated_at: int}>
     */
    public function getHistograms(): array
    {
        return $this->histograms;
    }

    /**
     * Get all summaries.
     *
     * @return array<string, array{type: string, count: int, sum: float, observations: array<float>, labels: array<string, string>, updated_at: int}>
     */
    public function getSummaries(): array
    {
        return $this->summaries;
    }

    /**
     * Get a specific counter value.
     *
     * @param array<string, string> $labels
     */
    public function getCounter(string $name, array $labels = []): ?float
    {
        $key = $this->buildKey($name, $labels);
        return $this->counters[$key]['value'] ?? null;
    }

    /**
     * Get a specific gauge value.
     *
     * @param array<string, string> $labels
     */
    public function getGauge(string $name, array $labels = []): ?float
    {
        $key = $this->buildKey($name, $labels);
        return $this->gauges[$key]['value'] ?? null;
    }

    /**
     * Get histogram statistics.
     *
     * @param array<string, string> $labels
     * @return array{count: int, sum: float, mean: float, min: float, max: float, percentiles: array<int, float>}|null
     */
    public function getHistogramStats(string $name, array $labels = []): ?array
    {
        $key = $this->buildKey($name, $labels);

        if (!isset($this->histograms[$key])) {
            return null;
        }

        $h = $this->histograms[$key];
        $observations = $h['observations'];

        if (empty($observations)) {
            return null;
        }

        sort($observations);
        $count = count($observations);

        return [
            'count' => $h['count'],
            'sum' => $h['sum'],
            'mean' => $h['sum'] / $count,
            'min' => min($observations),
            'max' => max($observations),
            'percentiles' => [
                50 => $this->percentile($observations, 50),
                90 => $this->percentile($observations, 90),
                95 => $this->percentile($observations, 95),
                99 => $this->percentile($observations, 99),
            ],
        ];
    }

    /**
     * Reset all metrics.
     */
    public function reset(): void
    {
        $this->counters = [];
        $this->gauges = [];
        $this->histograms = [];
        $this->summaries = [];
    }

    /**
     * Export metrics in Prometheus text format.
     */
    public function exportPrometheus(): string
    {
        $output = [];

        foreach ($this->counters as $metric) {
            $labels = $this->formatLabels($metric['labels']);
            $output[] = "# TYPE {$metric['name']} counter";
            $output[] = "{$metric['name']}{$labels} {$metric['value']}";
        }

        foreach ($this->gauges as $metric) {
            $labels = $this->formatLabels($metric['labels']);
            $output[] = "# TYPE {$metric['name']} gauge";
            $output[] = "{$metric['name']}{$labels} {$metric['value']}";
        }

        foreach ($this->histograms as $metric) {
            $labels = $this->formatLabels($metric['labels']);
            $output[] = "# TYPE {$metric['name']} histogram";
            $output[] = "{$metric['name']}_count{$labels} {$metric['count']}";
            $output[] = "{$metric['name']}_sum{$labels} {$metric['sum']}";

            $observations = $metric['observations'];
            sort($observations);

            foreach ($metric['buckets'] as $bucket) {
                $count = count(array_filter($observations, fn($v) => $v <= $bucket));
                $output[] = "{$metric['name']}_bucket{" . $this->formatLabels($metric['labels'], ['le' => (string)$bucket]) . "} {$count}";
            }
            $output[] = "{$metric['name']}_bucket{" . $this->formatLabels($metric['labels'], ['le' => '+Inf']) . "} {$metric['count']}";
        }

        return implode("\n", $output) . "\n";
    }

    /**
     * Build a unique key for a metric.
     *
     * @param array<string, string> $labels
     */
    private function buildKey(string $name, array $labels): string
    {
        ksort($labels);
        return $this->buildName($name) . json_encode($labels);
    }

    /**
     * Calculate percentile from sorted observations.
     *
     * @param array<float> $sorted
     */
    private function percentile(array $sorted, int $percentile): float
    {
        $count = count($sorted);
        $index = ($percentile / 100) * ($count - 1);
        $floor = (int) floor($index);
        $fraction = $index - $floor;

        if ($floor + 1 < $count) {
            return $sorted[$floor] + $fraction * ($sorted[$floor + 1] - $sorted[$floor]);
        }

        return $sorted[$floor];
    }

    /**
     * Format labels for Prometheus export.
     *
     * @param array<string, string> $labels
     * @param array<string, string> $extra
     */
    private function formatLabels(array $labels, array $extra = []): string
    {
        $all = array_merge($labels, $extra);

        if (empty($all)) {
            return '';
        }

        $parts = [];
        foreach ($all as $key => $value) {
            $parts[] = "{$key}=\"{$value}\"";
        }

        return '{' . implode(',', $parts) . '}';
    }
}
