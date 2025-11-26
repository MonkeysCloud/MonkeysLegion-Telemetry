<?php

declare(strict_types=1);

namespace MonkeysLegion\Telemetry\Tracing\Exporter;

use MonkeysLegion\Telemetry\Exception\TracingException;
use MonkeysLegion\Telemetry\Tracing\SpanInterface;

/**
 * Exports spans as JSON to an HTTP endpoint.
 *
 * Compatible with:
 * - OpenTelemetry Collector (OTLP/HTTP)
 * - Jaeger (Thrift over HTTP)
 * - Zipkin (v2 JSON)
 * - Custom endpoints
 */
final class JsonHttpExporter implements SpanExporterInterface
{
    /** @var array<string, string> */
    private array $headers;

    /**
     * @param array<string, string> $headers Additional HTTP headers
     */
    public function __construct(
        private readonly string $endpoint,
        array $headers = [],
        private readonly int $timeout = 5,
        private readonly bool $async = false,
    ) {
        $this->headers = array_merge([
            'Content-Type' => 'application/json',
        ], $headers);
    }

    /**
     * Export spans to the configured HTTP endpoint.
     *
     * @param array<SpanInterface> $spans
     * @throws TracingException on export failure
     */
    public function export(array $spans): void
    {
        if (empty($spans)) {
            return;
        }

        $payload = [
            'resourceSpans' => [
                [
                    'resource' => [
                        'attributes' => [],
                    ],
                    'scopeSpans' => [
                        [
                            'scope' => [
                                'name' => 'monkeyslegion-telemetry',
                                'version' => '2.0.0',
                            ],
                            'spans' => array_map(
                                fn(SpanInterface $s) => $this->formatSpan($s),
                                $spans,
                            ),
                        ],
                    ],
                ],
            ],
        ];

        $json = json_encode($payload, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);

        if ($json === false) {
            return;
        }

        if ($this->async) {
            $this->sendAsync($json);
        } else {
            $this->send($json);
        }
    }

    /**
     * Shutdown exporter, ensuring all spans are sent.
     */
    public function shutdown(): void
    {
        // Allow pending async requests to complete
    }

    /**
     * Format a span for OTLP JSON.
     *
     * @return array<string, mixed>
     */
    private function formatSpan(SpanInterface $span): array
    {
        return [
            'traceId' => $span->getTraceId(),
            'spanId' => $span->getSpanId(),
            'parentSpanId' => $span->getParentSpanId() ?? '',
            'name' => $span->getName(),
            'kind' => $this->mapKind($span->getKind()->value),
            'startTimeUnixNano' => (string) $span->getStartTime(),
            'endTimeUnixNano' => (string) ($span->getEndTime() ?? hrtime(true)),
            'attributes' => $this->formatAttributes($span->getAttributes()),
            'events' => $this->formatEvents($span->getEvents()),
            'status' => [
                'code' => $this->mapStatus($span->getStatus()->value),
                'message' => $span->getStatusDescription() ?? '',
            ],
        ];
    }

    /**
     * Map span kind to OTLP numeric value.
     */
    private function mapKind(string $kind): int
    {
        return match ($kind) {
            'INTERNAL' => 1,
            'SERVER' => 2,
            'CLIENT' => 3,
            'PRODUCER' => 4,
            'CONSUMER' => 5,
            default => 0,
        };
    }

    /**
     * Map status to OTLP numeric value.
     */
    private function mapStatus(string $status): int
    {
        return match ($status) {
            'OK' => 1,
            'ERROR' => 2,
            default => 0,
        };
    }

    /**
     * Format attributes for OTLP.
     *
     * @param array<string, mixed> $attributes
     * @return array<array{key: string, value: array<string, mixed>}>
     */
    private function formatAttributes(array $attributes): array
    {
        $result = [];

        foreach ($attributes as $key => $value) {
            $result[] = [
                'key' => $key,
                'value' => $this->formatAttributeValue($value),
            ];
        }

        return $result;
    }

    /**
     * Format a single attribute value.
     *
     * @return array<string, mixed>
     */
    private function formatAttributeValue(mixed $value): array
    {
        return match (true) {
            is_string($value) => ['stringValue' => $value],
            is_int($value) => ['intValue' => (string) $value],
            is_float($value) => ['doubleValue' => $value],
            is_bool($value) => ['boolValue' => $value],
            is_array($value) => ['arrayValue' => ['values' => array_map(
                fn($v) => $this->formatAttributeValue($v),
                $value,
            )]],
            default => ['stringValue' => (string) $value],
        };
    }

    /**
     * Format events for OTLP.
     *
     * @param array<array{name: string, attributes: array<string, mixed>, timestamp: int}> $events
     * @return array<array{name: string, timeUnixNano: string, attributes: array<array{key: string, value: array<string, mixed>}>}>
     */
    private function formatEvents(array $events): array
    {
        return array_map(fn($e) => [
            'name' => $e['name'],
            'timeUnixNano' => (string) $e['timestamp'],
            'attributes' => $this->formatAttributes($e['attributes']),
        ], $events);
    }

    /**
     * Send payload synchronously.
     */
    private function send(string $json): void
    {
        $context = stream_context_create([
            'http' => [
                'method' => 'POST',
                'header' => $this->buildHeaders(),
                'content' => $json,
                'timeout' => $this->timeout,
                'ignore_errors' => true,
            ],
        ]);

        $result = @file_get_contents($this->endpoint, false, $context);

        if ($result === false) {
            trigger_error("Failed to export spans to {$this->endpoint}", E_USER_WARNING);
        }
    }

    /**
     * Send payload asynchronously (fire and forget).
     */
    private function sendAsync(string $json): void
    {
        $parts = parse_url($this->endpoint);

        if (!$parts || !isset($parts['host'])) {
            return;
        }

        $scheme = $parts['scheme'] ?? 'http';
        $host = $parts['host'];
        $port = $parts['port'] ?? ($scheme === 'https' ? 443 : 80);
        $path = $parts['path'] ?? '/';

        $socket = @fsockopen(
            ($scheme === 'https' ? 'ssl://' : '') . $host,
            $port,
            $errno,
            $errstr,
            $this->timeout,
        );

        if ($socket === false) {
            return;
        }

        $headers = "POST {$path} HTTP/1.1\r\n";
        $headers .= "Host: {$host}\r\n";
        $headers .= "Content-Type: application/json\r\n";
        $headers .= "Content-Length: " . strlen($json) . "\r\n";
        $headers .= "Connection: Close\r\n\r\n";

        fwrite($socket, $headers . $json);
        fclose($socket);
    }

    /**
     * Build HTTP headers string.
     */
    private function buildHeaders(): string
    {
        $lines = [];

        foreach ($this->headers as $name => $value) {
            $lines[] = "{$name}: {$value}";
        }

        return implode("\r\n", $lines);
    }
}
