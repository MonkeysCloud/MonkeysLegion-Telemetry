<?php

declare(strict_types=1);

namespace MonkeysLegion\Telemetry\Factory;

use MonkeysLegion\Telemetry\Exception\MetricsException;
use MonkeysLegion\Telemetry\Logging\ContextProvider;
use MonkeysLegion\Telemetry\Logging\JsonFormatter;
use MonkeysLegion\Telemetry\Logging\StreamLogger;
use MonkeysLegion\Telemetry\Logging\TelemetryLogger;
use MonkeysLegion\Telemetry\Logging\TracingContextProvider;
use MonkeysLegion\Telemetry\Metrics\InMemoryMetrics;
use MonkeysLegion\Telemetry\Metrics\MetricsInterface;
use MonkeysLegion\Telemetry\Metrics\NullMetrics;
use MonkeysLegion\Telemetry\Metrics\PrometheusMetrics;
use MonkeysLegion\Telemetry\Metrics\StatsDMetrics;
use MonkeysLegion\Telemetry\Tracing\Exporter\ConsoleExporter;
use MonkeysLegion\Telemetry\Tracing\Exporter\JsonHttpExporter;
use MonkeysLegion\Telemetry\Tracing\NullTracer;
use MonkeysLegion\Telemetry\Tracing\Tracer;
use MonkeysLegion\Telemetry\Tracing\TracerInterface;
use Prometheus\Storage\Adapter;
use Prometheus\Storage\InMemory;
use Psr\Log\LoggerInterface;
use Psr\Log\LogLevel;

/**
 * Factory for creating telemetry components.
 */
final class TelemetryFactory
{
    /**
     * Create metrics from configuration.
     *
     * @param array{
     *   driver?: string,
     *   namespace?: string,
     *   host?: string,
     *   port?: int,
     *   dogstatsd?: bool,
     *   sample_rate?: float,
     *   prometheus_adapter?: Adapter
     * } $config
     */
    public static function createMetrics(array $config = []): MetricsInterface
    {
        $driver = $config['driver'] ?? 'null';
        $namespace = $config['namespace'] ?? 'app';

        return match ($driver) {
            'null', 'none' => new NullMetrics($namespace),
            'memory', 'inmemory' => new InMemoryMetrics($namespace),
            'statsd' => new StatsDMetrics(
                host: $config['host'] ?? '127.0.0.1',
                port: $config['port'] ?? 8125,
                namespace: $namespace,
                dogstatsd: $config['dogstatsd'] ?? false,
                sampleRate: $config['sample_rate'] ?? 1.0,
            ),
            'prometheus' => new PrometheusMetrics(
                adapter: $config['prometheus_adapter'] ?? new InMemory(),
                namespace: $namespace,
            ),
            default => throw MetricsException::invalidConfiguration(
                "Unknown metrics driver: {$driver}",
            ),
        };
    }

    /**
     * Create tracer from configuration.
     *
     * @param array{
     *   enabled?: bool,
     *   service_name?: string,
     *   sample_rate?: float,
     *   exporter?: string,
     *   endpoint?: string,
     *   headers?: array<string, string>
     * } $config
     */
    public static function createTracer(array $config = []): TracerInterface
    {
        $enabled = $config['enabled'] ?? true;

        if (!$enabled) {
            return new NullTracer();
        }

        $tracer = new Tracer(
            serviceName: $config['service_name'] ?? 'app',
            sampleRate: $config['sample_rate'] ?? 1.0,
        );

        $exporter = $config['exporter'] ?? 'console';

        match ($exporter) {
            'console' => $tracer->addExporter(new ConsoleExporter()),
            'http', 'otlp' => $tracer->addExporter(new JsonHttpExporter(
                endpoint: $config['endpoint'] ?? 'http://localhost:4318/v1/traces',
                headers: $config['headers'] ?? [],
            )),
            'none', 'null' => null,
            default => null,
        };

        return $tracer;
    }

    /**
     * Create logger from configuration.
     *
     * @param array{
     *   stream?: resource|string,
     *   level?: string,
     *   json?: bool,
     *   pretty?: bool
     * } $config
     */
    public static function createLogger(
        array $config = [],
        ?ContextProvider $contextProvider = null,
    ): TelemetryLogger {
        $formatter = null;

        if ($config['json'] ?? false) {
            $formatter = new JsonFormatter(
                prettyPrint: $config['pretty'] ?? false,
            );
        }

        $streamLogger = new StreamLogger(
            stream: $config['stream'] ?? 'php://stderr',
            minLevel: $config['level'] ?? LogLevel::DEBUG,
            formatter: $formatter,
        );

        return new TelemetryLogger($streamLogger, $contextProvider);
    }

    /**
     * Create a complete telemetry stack.
     *
     * @param array{
     *   metrics?: array<string, mixed>,
     *   tracing?: array<string, mixed>,
     *   logging?: array<string, mixed>
     * } $config
     * @return array{metrics: MetricsInterface, tracer: TracerInterface, logger: TelemetryLogger}
     */
    public static function create(array $config = []): array
    {
        $tracer = self::createTracer($config['tracing'] ?? []);
        $contextProvider = new TracingContextProvider($tracer);

        return [
            'metrics' => self::createMetrics($config['metrics'] ?? []),
            'tracer' => $tracer,
            'logger' => self::createLogger($config['logging'] ?? [], $contextProvider),
        ];
    }
}
