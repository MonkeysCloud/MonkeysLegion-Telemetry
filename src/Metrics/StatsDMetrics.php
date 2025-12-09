<?php

declare(strict_types=1);

namespace MonkeysLegion\Telemetry\Metrics;

use MonkeysLegion\Telemetry\Exception\MetricsException;

/**
 * StatsD/DogStatsD/Telegraf metrics adapter.
 * 
 * Sends metrics over UDP to a local StatsD-compatible agent.
 * Supports both standard StatsD and DogStatsD (with tags) formats.
 *
 * Usage:
 *   $metrics = new StatsDMetrics('127.0.0.1', 8125, 'myapp');
 *   $metrics->counter('requests', 1, ['endpoint' => '/api']);
 */
final class StatsDMetrics extends AbstractMetrics
{
    /** @var resource|false|null */
    private $socket = null;

    /** @var bool */
    private bool $connected = false;

    /**
     * @param string $host StatsD server hostname or IP.
     * @param int $port StatsD server port.
     * @param string $namespace Metric namespace/prefix.
     * @param bool $dogstatsd Whether to use DogStatsD format (with tags).
     * @param float $sampleRate Sampling rate between 0.0 and 1.0.
     *
     * @throws MetricsException If invalid parameters are provided.
     */
    public function __construct(
        private readonly string $host = '127.0.0.1',
        private readonly int $port = 8125,
        string $namespace = 'app',
        private readonly bool $dogstatsd = false,
        private readonly float $sampleRate = 1.0,
    ) {
        parent::__construct($namespace);
    }

    /**
     * Destructor to ensure socket is closed.
     */
    public function __destruct()
    {
        $this->close();
    }

    /**
     * Establish UDP connection lazily.
     */
    private function connect(): bool
    {
        if ($this->connected && is_resource($this->socket)) {
            return true;
        }

        $this->socket = @fsockopen("udp://{$this->host}", $this->port, $errno, $errstr);

        if ($this->socket === false) {
            trigger_error(
                "StatsDMetrics: Failed to connect to {$this->host}:{$this->port} - {$errstr} ({$errno})",
                E_USER_WARNING,
            );
            $this->connected = false;
            return false;
        }

        // Set non-blocking mode for fire-and-forget
        stream_set_blocking($this->socket, false);
        $this->connected = true;

        return true;
    }

    /**
     * Close the UDP socket.
     */
    public function close(): void
    {
        if (is_resource($this->socket)) {
            fclose($this->socket);
        }
        $this->socket = null;
        $this->connected = false;
    }

    /**
     * Increment a counter.
     *
     * @param array<string, string> $labels
     */
    public function counter(string $name, float $delta = 1.0, array $labels = []): void
    {
        $labels = $this->mergeLabels($labels);
        $this->send($this->buildName($name), $delta, 'c', $labels);
    }

    /**
     * Set a gauge value.
     *
     * @param array<string, string> $labels
     */
    public function gauge(string $name, float $value, array $labels = []): void
    {
        $labels = $this->mergeLabels($labels);
        $this->send($this->buildName($name), $value, 'g', $labels);
    }

    /**
     * Record a histogram value.
     *
     * @param array<string, string> $labels
     * @param array<float> $buckets Ignored in StatsD; included for interface compatibility.
     */
    public function histogram(string $name, float $value, array $labels = [], array $buckets = []): void
    {
        $labels = $this->mergeLabels($labels);
        // Convert to milliseconds for StatsD timing
        $ms = $value * 1000;
        $this->send($this->buildName($name), $ms, 'ms', $labels);
    }

    /**
     * Record a summary value.
     *
     * @param array<string, string> $labels
     */
    public function summary(string $name, float $value, array $labels = []): void
    {
        // StatsD doesn't have native summary support; use timing as fallback
        $this->histogram($name, $value, $labels);
    }

    /**
     * Send a set metric (count unique values).
     *
     * @param array<string, string> $labels
     */
    public function set(string $name, string $value, array $labels = []): void
    {
        $labels = $this->mergeLabels($labels);
        $this->send($this->buildName($name), $value, 's', $labels);
    }

    /**
     * Increment a gauge.
     *
     * @param array<string, string> $labels
     */
    public function gaugeIncrement(string $name, float $delta = 1.0, array $labels = []): void
    {
        $labels = $this->mergeLabels($labels);
        $prefix = $delta >= 0 ? '+' : '';
        $this->send($this->buildName($name), $prefix . $delta, 'g', $labels);
    }

    public function getMetrics(): array
    {
        // StatsD is fire-and-forget; metrics are stored server-side
        return [];
    }

    /**
     * Send a metric to the StatsD server.
     *
     * @param array<string, string> $labels
     */
    private function send(string $name, mixed $value, string $type, array $labels = []): void
    {
        if (!$this->shouldSample()) {
            return;
        }

        if (!$this->connect()) {
            return;
        }

        $message = $this->formatMessage($name, $value, $type, $labels);

        if (is_resource($this->socket)) {
            @fwrite($this->socket, $message);
        }
    }

    /**
     * Format the StatsD message.
     *
     * @param array<string, string> $labels
     */
    private function formatMessage(string $name, mixed $value, string $type, array $labels): string
    {
        // Basic format: metric.name:value|type
        $message = "{$name}:{$value}|{$type}";

        // Add sample rate if not 100%
        if ($this->sampleRate < 1.0) {
            $message .= "|@{$this->sampleRate}";
        }

        // Add tags for DogStatsD format
        if ($this->dogstatsd && !empty($labels)) {
            $tags = [];
            foreach ($labels as $key => $val) {
                $tags[] = "{$key}:{$val}";
            }
            $message .= '|#' . implode(',', $tags);
        }

        return $message;
    }

    /**
     * Determine if this metric should be sampled.
     */
    private function shouldSample(): bool
    {
        if ($this->sampleRate >= 1.0) {
            return true;
        }

        return (mt_rand() / mt_getrandmax()) <= $this->sampleRate;
    }
}
