<?php
declare(strict_types=1);

namespace MonkeysLegion\Telemetry\Tracing;

/**
 * MonKeysLegion Framework — Telemetry Package
 *
 * W3C Trace Context propagation utilities.
 *
 * Implements the W3C Trace Context specification for distributing
 * trace information across service boundaries via the `traceparent`
 * and `tracestate` headers.
 *
 * Format: version-trace_id-parent_id-trace_flags
 * Example: 00-0af7651916cd43dd8448eb211c80319c-b7ad6b7169203331-01
 *
 * @copyright 2026 MonkeysCloud Team
 * @license   MIT
 */
final class TraceContext
{
    private const string W3C_VERSION = '00';

    /**
     * Create a W3C traceparent header from trace context.
     *
     * @param string $traceId  32-character hex string (16 bytes).
     * @param string $spanId   16-character hex string (8 bytes).
     * @param bool   $sampled  Whether the trace is sampled.
     */
    public static function createTraceparent(string $traceId, string $spanId, bool $sampled = true): string
    {
        $flags = $sampled ? '01' : '00';
        return sprintf('%s-%s-%s-%s', self::W3C_VERSION, $traceId, $spanId, $flags);
    }

    /**
     * Parse a W3C traceparent header.
     *
     * @param string $header The traceparent header value.
     * @return array{trace_id: string, span_id: string, sampled: bool}|null
     */
    public static function parseTraceparent(string $header): ?array
    {
        // Format: version-trace_id-parent_id-trace_flags
        if (!preg_match('/^([0-9a-f]{2})-([0-9a-f]{32})-([0-9a-f]{16})-([0-9a-f]{2})$/i', $header, $matches)) {
            return null;
        }

        $version = $matches[1];
        if ($version === 'ff') {
            return null; // Invalid version per spec
        }

        $traceId = strtolower($matches[2]);
        $spanId = strtolower($matches[3]);
        $flags = hexdec($matches[4]);

        if ($traceId === '00000000000000000000000000000000' || $spanId === '0000000000000000') {
            return null; // Invalid per spec
        }

        return [
            'trace_id' => $traceId,
            'span_id'  => $spanId,
            'sampled'  => ($flags & 0x01) === 1,
        ];
    }

    /**
     * Extract trace context from HTTP headers.
     *
     * @param array<string, string> $headers
     * @return array{trace_id: string, span_id: string, sampled: bool}|null
     */
    public static function extract(array $headers): ?array
    {
        // Look for traceparent header (case-insensitive)
        $traceparent = null;
        foreach ($headers as $name => $value) {
            if (strtolower($name) === 'traceparent') {
                $traceparent = $value;
                break;
            }
        }

        if ($traceparent === null) {
            return null;
        }

        return self::parseTraceparent($traceparent);
    }

    /**
     * Inject trace context into HTTP headers.
     *
     * @param array<string, string> $headers
     * @param string $traceId
     * @param string $spanId
     * @param bool $sampled
     * @return array<string, string>
     */
    public static function inject(array $headers, string $traceId, string $spanId, bool $sampled = true): array
    {
        $headers['traceparent'] = self::createTraceparent($traceId, $spanId, $sampled);
        return $headers;
    }

    /**
     * Generate a random 16-byte trace ID (32 hex chars).
     */
    public static function generateTraceId(): string
    {
        return bin2hex(random_bytes(16));
    }

    /**
     * Generate a random 8-byte span ID (16 hex chars).
     */
    public static function generateSpanId(): string
    {
        return bin2hex(random_bytes(8));
    }
}
