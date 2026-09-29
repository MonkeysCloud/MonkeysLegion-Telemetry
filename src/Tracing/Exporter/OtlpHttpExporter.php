<?php
declare(strict_types=1);

namespace MonkeysLegion\Telemetry\Tracing\Exporter;

use MonkeysLegion\Telemetry\Tracing\SpanInterface;
use MonkeysLegion\Telemetry\Tracing\SpanKind;
use MonkeysLegion\Telemetry\Tracing\SpanStatus;

/**
 * MonKeysLegion Framework — Telemetry Package
 *
 * Exports spans via the OpenTelemetry Protocol (OTLP) over HTTP/JSON.
 *
 * Sends spans to an OTLP-compatible collector (Jaeger, Tempo, OpenTelemetry Collector)
 * using the standard OTLP/HTTP JSON encoding format.
 *
 * Endpoint: typically http://localhost:4318/v1/traces
 *
 * @copyright 2026 MonkeysCloud Team
 * @license   MIT
 */
final class OtlpHttpExporter implements SpanExporterInterface
{
    /** @var array<string, string> */
    private array $headers;

    /** @var array<string, mixed> Resource attributes */
    private array $resourceAttributes;

    public function __construct(
        private readonly string $endpoint = 'http://localhost:4318/v1/traces',
        array $headers = [],
        private readonly int $timeout = 5,
        private readonly string $serviceName = 'monkeyslegion-app',
        private readonly string $serviceVersion = '2.0.0',
        array $resourceAttributes = [],
    ) {
        $this->headers = array_merge([
            'Content-Type' => 'application/json',
        ], $headers);

        $this->resourceAttributes = array_merge([
            'service.name'    => $this->serviceName,
            'service.version' => $this->serviceVersion,
            'telemetry.sdk.name'    => 'monkeyslegion',
            'telemetry.sdk.language' => 'php',
        ], $resourceAttributes);
    }

    /**
     * Export spans to the OTLP/HTTP endpoint.
     *
     * @param array<SpanInterface> $spans
     */
    public function export(array $spans): void
    {
        if (empty($spans)) {
            return;
        }

        $payload = $this->buildPayload($spans);

        $json = json_encode($payload, JSON_UNESCAPED_SLASHES);
        if ($json === false) {
            return;
        }

        $this->send($json);
    }

    public function shutdown(): void
    {
        // Nothing to clean up for HTTP exporter
    }

    /**
     * Build the OTLP/HTTP JSON payload.
     *
     * @param array<SpanInterface> $spans
     * @return array<string, mixed>
     */
    private function buildPayload(array $spans): array
    {
        $formattedSpans = [];
        foreach ($spans as $span) {
            $formattedSpans[] = $this->formatSpan($span);
        }

        return [
            'resourceSpans' => [
                [
                    'resource' => [
                        'attributes' => $this->formatAttributes($this->resourceAttributes),
                    ],
                    'scopeSpans' => [
                        [
                            'scope' => [
                                'name' => 'monkeyslegion-telemetry',
                                'version' => '2.0.0',
                            ],
                            'spans' => $formattedSpans,
                        ],
                    ],
                ],
            ],
        ];
    }

    /**
     * Format a single span in OTLP JSON format.
     *
     * @return array<string, mixed>
     */
    private function formatSpan(SpanInterface $span): array
    {
        $kind = $span->getKind();
        $status = $span->getStatus();
        $data = [
            'traceId'  => $span->getTraceId(),
            'spanId'   => $span->getSpanId(),
            'name'     => $span->getName(),
            'kind'     => $this->mapKind($kind->value),
            'startTimeUnixNano' => (string) $span->getStartTime(),
            'endTimeUnixNano'   => (string) ($span->getEndTime() ?? $span->getStartTime()),
            'attributes' => $this->formatAttributes($span->getAttributes()),
            'status' => [
                'code' => $this->mapStatus($status->value),
            ],
        ];

        if ($span->getParentSpanId() !== null) {
            $data['parentSpanId'] = $span->getParentSpanId();
        }

        $events = $span->getEvents();
        if (!empty($events)) {
            $data['events'] = array_map(fn($event) => [
                'name' => $event['name'],
                'timeUnixNano' => (string) ($event['timestamp'] ?? 0),
                'attributes' => $this->formatAttributes($event['attributes'] ?? []),
            ], $events);
        }

        $statusDesc = $span->getStatusDescription();
        if ($statusDesc !== null && $statusDesc !== '') {
            $data['status']['message'] = $statusDesc;
        }

        return $data;
    }

    /**
     * Map SpanKind enum to OTLP integer.
     */
    private function mapKind(string $kind): int
    {
        return match ($kind) {
            'INTERNAL' => 1,
            'SERVER'   => 2,
            'CLIENT'   => 3,
            'PRODUCER' => 4,
            'CONSUMER' => 5,
            default    => 1,
        };
    }

    /**
     * Map SpanStatus enum to OTLP integer.
     */
    private function mapStatus(string $status): int
    {
        return match ($status) {
            'OK'     => 1,
            'ERROR'  => 2,
            default  => 0, // UNSET
        };
    }

    /**
     * Format attributes as OTLP key-value pairs.
     *
     * @param array<string, mixed> $attributes
     * @return list<array{key: string, value: array<string, mixed>}>
     */
    private function formatAttributes(array $attributes): array
    {
        $formatted = [];
        foreach ($attributes as $key => $value) {
            $formatted[] = [
                'key'   => $key,
                'value' => $this->formatAttributeValue($value),
            ];
        }
        return $formatted;
    }

    /**
     * Format a value as OTLP AnyValue.
     *
     * @return array<string, mixed>
     */
    private function formatAttributeValue(mixed $value): array
    {
        return match (gettype($value)) {
            'integer'   => ['intValue' => (string) $value],
            'double'    => ['doubleValue' => (float) $value],
            'boolean'   => ['boolValue' => $value],
            'array'     => ['arrayValue' => ['values' => array_map($this->formatAttributeValue(...), $value)]],
            default     => ['stringValue' => (string) $value],
        };
    }

    /**
     * Send the JSON payload to the OTLP endpoint via cURL.
     */
    private function send(string $json): void
    {
        if (!function_exists('curl_init')) {
            // Fallback: file_get_contents with stream context
            $context = stream_context_create([
                'http' => [
                    'method'  => 'POST',
                    'header'  => implode("\r\n", array_map(
                        fn($k, $v) => "$k: $v",
                        array_keys($this->headers),
                        array_values($this->headers),
                    )),
                    'content' => $json,
                    'timeout' => $this->timeout,
                    'ignore_errors' => true,
                ],
            ]);

            @file_get_contents($this->endpoint, false, $context);
            return;
        }

        $ch = curl_init($this->endpoint);
        curl_setopt_array($ch, [
            CURLOPT_POST          => true,
            CURLOPT_POSTFIELDS    => $json,
            CURLOPT_HTTPHEADER    => array_map(
                fn($k, $v) => "$k: $v",
                array_keys($this->headers),
                array_values($this->headers),
            ),
            CURLOPT_TIMEOUT       => $this->timeout,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_FAILONERROR   => false,
        ]);

        curl_exec($ch);
        curl_close($ch);
    }
}
