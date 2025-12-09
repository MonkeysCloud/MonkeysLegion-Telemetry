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
