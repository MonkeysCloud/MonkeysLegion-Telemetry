<?php

declare(strict_types=1);

namespace MonkeysLegion\Telemetry\Metrics;

/**
 * Abstract base class providing common metrics functionality.
 */
abstract class AbstractMetrics implements MetricsInterface
{
    /** @var array<string, string> */
    protected array $defaultLabels = [];

    public function __construct(
        protected readonly string $namespace = 'app',
    ) {}

    /**
     * Create a timer callable to measure duration of operations.
     *
     * @param string $name The name of the metric.
     *
     * @return callable A callable that, when invoked, records the duration.
     */
    public function timer(string $name): callable
    {
        $start = hrtime(true);

        return function (array $labels = []) use ($name, $start): float {
            $duration = (hrtime(true) - $start) / 1e9; // Convert to seconds
            $this->histogram($name, $duration, $labels);
            return $duration;
        };
    }

    /**
     * Get the namespace for metrics.
     */
    public function getNamespace(): string
    {
        return $this->namespace;
    }

    /**
     * Set default labels to be included with every metric.
     *
     * @param array<string, string> $labels
     */
    public function setDefaultLabels(array $labels): void
    {
        $this->defaultLabels = $labels;
    }

    /**
     * Merge default labels with provided labels.
     *
     * @param array<string, string> $labels
     * @return array<string, string>
     */
    protected function mergeLabels(array $labels): array
    {
        return array_merge($this->defaultLabels, $labels);
    }

    /**
     * Build a fully qualified metric name.
     */
    protected function buildName(string $name): string
    {
        return $this->namespace ? "{$this->namespace}_{$name}" : $name;
    }

    /**
     * Sanitize a metric name to be valid.
     */
    protected function sanitizeName(string $name): string
    {
        // Replace invalid characters with underscores
        $name = preg_replace('/[^a-zA-Z0-9_:]/', '_', $name) ?? $name;
        // Ensure it starts with a letter or underscore
        if (preg_match('/^[0-9]/', $name)) {
            $name = '_' . $name;
        }
        return $name;
    }
}
