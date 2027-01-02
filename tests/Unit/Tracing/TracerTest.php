<?php

declare(strict_types=1);

namespace MonkeysLegion\Telemetry\Tests\Unit\Tracing;

use MonkeysLegion\Telemetry\Tracing\SpanKind;
use MonkeysLegion\Telemetry\Tracing\Tracer;
use PHPUnit\Framework\TestCase;

class TracerTest extends TestCase
{
    public function testSamplingRespectsActiveSpan(): void
    {
        $tracer = new Tracer('test', 0.0); // 0% sampling rate

        // Manually start a span (simulating a sampled parent)
        $span = $tracer->startSpan('root');
        $tracer->setActiveSpan($span);

        // Child trace should be sampled because parent is active
        $executed = false;
        $tracer->trace('child', function () use (&$executed) {
            $executed = true;
        });

        $this->assertTrue($executed, 'Child span should be executed/sampled when parent is active');
    }

    public function testExtractValidatesTraceContextAndParsesHexFlags(): void
    {
        $tracer = new Tracer('test');
        $trace = str_repeat('a', 32);
        $span = str_repeat('b', 16);
        $context = $tracer->extract(['Traceparent' => "00-$trace-$span-0b"]);
        self::assertSame($trace, $context['trace_id']);
        self::assertSame($span, $context['span_id']);
        self::assertTrue($context['sampled']);
        self::assertFalse($tracer->extract(['traceparent' => "00-$trace-$span-0a"])['sampled']);
        self::assertNull($tracer->extract(['traceparent' => "00-$trace-$span-zz"])['trace_id']);
        self::assertNull($tracer->extract(['traceparent' => '00-' . str_repeat('0', 32) . "-$span-01"])['trace_id']);
    }

    public function testContextPropagationWithTracestate(): void
    {
        $tracer = new Tracer('test');
        $span = $tracer->startSpan('root');
        $span->setAttribute('tracestate', 'rojo=00f067aa0ba902b7');
        $tracer->setActiveSpan($span);

        $carrier = [];
        $carrier = $tracer->inject($carrier);

        $this->assertArrayHasKey('traceparent', $carrier);
        $this->assertArrayHasKey('tracestate', $carrier);
        $this->assertEquals('rojo=00f067aa0ba902b7', $carrier['tracestate']);

        // Extract
        $extracted = $tracer->extract($carrier);
        $this->assertEquals($span->getTraceId(), $extracted['trace_id']);
        $this->assertEquals('rojo=00f067aa0ba902b7', $extracted['tracestate']);
    }
}
