<?php
declare(strict_types=1);

namespace MonkeysLegion\Telemetry\Tests\Unit\Tracing;

use MonkeysLegion\Telemetry\Tracing\Exporter\InMemoryExporter;
use MonkeysLegion\Telemetry\Tracing\Exporter\OtlpHttpExporter;
use MonkeysLegion\Telemetry\Tracing\Span;
use MonkeysLegion\Telemetry\Tracing\SpanKind;
use MonkeysLegion\Telemetry\Tracing\SpanStatus;
use MonkeysLegion\Telemetry\Tracing\TraceContext;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * Tests for the OTLP HTTP exporter and trace context.
 */
final class OtlpHttpExporterTest extends TestCase
{
    #[Test]
    public function trace_context_creates_valid_traceparent(): void
    {
        $traceId = str_repeat('a', 32);
        $spanId = str_repeat('b', 16);

        $traceparent = TraceContext::createTraceparent($traceId, $spanId, true);

        self::assertSame("00-{$traceId}-{$spanId}-01", $traceparent);
    }

    #[Test]
    public function trace_context_parses_valid_traceparent(): void
    {
        $traceId = str_repeat('a', 32);
        $spanId = str_repeat('b', 16);
        $traceparent = "00-{$traceId}-{$spanId}-01";

        $parsed = TraceContext::parseTraceparent($traceparent);

        self::assertNotNull($parsed);
        self::assertSame($traceId, $parsed['trace_id']);
        self::assertSame($spanId, $parsed['span_id']);
        self::assertTrue($parsed['sampled']);
    }

    #[Test]
    public function trace_context_rejects_invalid_traceparent(): void
    {
        self::assertNull(TraceContext::parseTraceparent('invalid'));
        self::assertNull(TraceContext::parseTraceparent('00-00000000000000000000000000000000-b7ad6b7169203331-01'));
        self::assertNull(TraceContext::parseTraceparent('00-0af7651916cd43dd8448eb211c80319c-0000000000000000-01'));
    }

    #[Test]
    public function trace_context_extracts_from_headers(): void
    {
        $traceId = str_repeat('a', 32);
        $spanId = str_repeat('b', 16);

        $headers = [
            'traceparent' => "00-{$traceId}-{$spanId}-01",
            'Content-Type' => 'application/json',
        ];

        $extracted = TraceContext::extract($headers);

        self::assertNotNull($extracted);
        self::assertSame($traceId, $extracted['trace_id']);
    }

    #[Test]
    public function trace_context_injects_into_headers(): void
    {
        $traceId = str_repeat('a', 32);
        $spanId = str_repeat('b', 16);

        $headers = TraceContext::inject([], $traceId, $spanId, true);

        self::assertArrayHasKey('traceparent', $headers);
        self::assertSame("00-{$traceId}-{$spanId}-01", $headers['traceparent']);
    }

    #[Test]
    public function trace_context_generates_valid_ids(): void
    {
        $traceId = TraceContext::generateTraceId();
        $spanId = TraceContext::generateSpanId();

        self::assertSame(32, strlen($traceId));
        self::assertSame(16, strlen($spanId));
        self::assertTrue(ctype_xdigit($traceId));
        self::assertTrue(ctype_xdigit($spanId));
    }

    #[Test]
    public function otlp_exporter_constructs_with_defaults(): void
    {
        $exporter = new OtlpHttpExporter();

        // Just verify it doesn't throw — we can't test actual HTTP in unit tests
        $exporter->export([]);
        $exporter->shutdown();

        self::assertTrue(true);
    }

    #[Test]
    public function otlp_exporter_handles_empty_spans(): void
    {
        $exporter = new OtlpHttpExporter();
        $exporter->export([]); // Should be a no-op

        self::assertTrue(true);
    }
}
