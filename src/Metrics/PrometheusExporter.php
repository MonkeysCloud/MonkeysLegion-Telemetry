<?php
declare(strict_types=1);

namespace MonkeysLegion\Telemetry\Metrics;

/**
 * MonKeysLegion Framework — Telemetry Package
 *
 * Renders metrics in Prometheus text exposition format without
 * requiring the promphp/prometheus_client_php library.
 *
 * Works with any MetricsInterface implementation by reading
 * the getMetrics() array and formatting it as Prometheus text.
 *
 * Output format:
 *   # HELP ml_http_requests_total Total HTTP requests
 *   # TYPE ml_http_requests_total counter
 *   ml_http_requests_total{method="GET",status="200"} 42
 *
 * @copyright 2026 MonkeysCloud Team
 * @license   MIT
 */
final class PrometheusExporter
{
    /**
     * @param MetricsInterface $metrics The metrics source to render.
     * @param string $namespace Metric namespace prefix (default: 'ml').
     */
    public function __construct(
        private readonly MetricsInterface $metrics,
        private readonly string $namespace = 'ml',
    ) {}

    /**
     * Render all metrics in Prometheus text exposition format.
     *
     * Handles the nested structure returned by InMemoryMetrics::getMetrics():
     * ['counters' => [...], 'gauges' => [...], 'histograms' => [...], 'summaries' => [...]]
     */
    public function render(): string
    {
        $rawMetrics = $this->metrics->getMetrics();
        $lines = [];

        // Handle nested structure (InMemoryMetrics: ['counters' => [...], 'gauges' => [...], ...])
        if (isset($rawMetrics['counters']) || isset($rawMetrics['gauges'])
            || isset($rawMetrics['histograms']) || isset($rawMetrics['summaries'])) {
            foreach (['counters', 'gauges', 'histograms', 'summaries'] as $group) {
                if (!isset($rawMetrics[$group]) || !is_array($rawMetrics[$group])) {
                    continue;
                }
                foreach ($rawMetrics[$group] as $key => $data) {
                    $this->renderMetric($lines, $data);
                }
            }
        } else {
            // Flat structure: metric name => data
            foreach ($rawMetrics as $name => $data) {
                $this->renderMetric($lines, $data);
            }
        }

        return implode("\n", $lines) . "\n";
    }

    /**
     * Render a single metric into the lines array.
     *
     * @param list<string> $lines
     * @param array<string, mixed> $data
     */
    private function renderMetric(array &$lines, array $data): void
    {
        $rawName = $data['name'] ?? '';
        $metricName = $this->buildMetricName($rawName);
        $type = $data['type'] ?? 'gauge';
        $help = $data['help'] ?? '';
        $value = $data['value'] ?? null;
        $labels = $data['labels'] ?? [];

        // Help line
        if ($help !== '') {
            $lines[] = "# HELP {$metricName} {$help}";
        }

        // Type line
        $promType = match ($type) {
            'counter'   => 'counter',
            'gauge'     => 'gauge',
            'histogram' => 'histogram',
            'summary'   => 'summary',
            default     => 'untyped',
        };
        $lines[] = "# TYPE {$metricName} {$promType}";

        // Value line(s)
        if ($value !== null) {
            $labelStr = $this->formatLabels($labels);
            $lines[] = "{$metricName}{$labelStr} {$this->formatValue($value)}";
        }

        // Handle histogram buckets
        if ($type === 'histogram' && isset($data['buckets'])) {
            $count = $data['count'] ?? 0;
            $sum = $data['sum'] ?? 0.0;
            $observations = $data['observations'] ?? [];

            foreach ($data['buckets'] as $bucket) {
                $bucketCount = count(array_filter($observations, fn($v) => $v <= $bucket));
                $bucketLabels = array_merge($labels, ['le' => (string) $bucket]);
                $labelStr = $this->formatLabels($bucketLabels);
                $lines[] = "{$metricName}_bucket{$labelStr} {$bucketCount}";
            }

            // +Inf bucket
            $infLabels = array_merge($labels, ['le' => '+Inf']);
            $labelStr = $this->formatLabels($infLabels);
            $lines[] = "{$metricName}_bucket{$labelStr} {$count}";

            // Sum and count
            $labelStr = $this->formatLabels($labels);
            $lines[] = "{$metricName}_sum{$labelStr} {$sum}";
            $lines[] = "{$metricName}_count{$labelStr} {$count}";
        }
    }

    /**
     * Get the Prometheus content type for HTTP responses.
     */
    public function getContentType(): string
    {
        return 'text/plain; version=0.0.4; charset=utf-8';
    }

    /**
     * Build a fully-qualified metric name with namespace prefix.
     */
    private function buildMetricName(string $name): string
    {
        $name = preg_replace('/[^a-zA-Z0-9_]/', '_', $name);
        if ($this->namespace !== '' && !str_starts_with($name, $this->namespace . '_')) {
            return $this->namespace . '_' . $name;
        }
        return $name;
    }

    /**
     * Format labels as Prometheus label string.
     *
     * @param array<string, mixed> $labels
     */
    private function formatLabels(array $labels): string
    {
        if (empty($labels)) {
            return '';
        }

        $parts = [];
        foreach ($labels as $key => $value) {
            $key = preg_replace('/[^a-zA-Z0-9_]/', '_', $key);
            $value = $this->escapeLabelValue((string) $value);
            $parts[] = "{$key}=\"{$value}\"";
        }

        return '{' . implode(',', $parts) . '}';
    }

    /**
     * Escape a label value per Prometheus rules.
     */
    private function escapeLabelValue(string $value): string
    {
        $search = [chr(92), chr(34), chr(10)];
        $replace = [chr(92) . chr(92), chr(92) . chr(34), chr(92) . 'n'];
        return str_replace($search, $replace, $value);
    }

    /**
     * Format a metric value.
     */
    private function formatValue(mixed $value): string
    {
        if (is_int($value)) {
            return (string) $value;
        }
        if (is_float($value)) {
            return number_format($value, 6, '.', '');
        }
        return (string) $value;
    }
}
