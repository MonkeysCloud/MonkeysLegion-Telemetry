<?php

declare(strict_types=1);

namespace MonkeysLegion\Telemetry\Tests\Unit\Metrics;

use MonkeysLegion\Telemetry\Metrics\InMemoryMetrics;
use PHPUnit\Framework\TestCase;

final class InMemoryMetricsTest extends TestCase
{
    private InMemoryMetrics $metrics;

    protected function setUp(): void
    {
        $this->metrics = new InMemoryMetrics('test');
    }

    public function testCounterIncrement(): void
    {
        $this->metrics->counter('requests', 1);
        $this->metrics->counter('requests', 2);

        $this->assertSame(3.0, $this->metrics->getCounter('requests'));
    }

    public function testCounterWithLabels(): void
    {
        $this->metrics->counter('requests', 1, ['method' => 'GET']);
        $this->metrics->counter('requests', 1, ['method' => 'POST']);
        $this->metrics->counter('requests', 1, ['method' => 'GET']);

        $this->assertSame(2.0, $this->metrics->getCounter('requests', ['method' => 'GET']));
        $this->assertSame(1.0, $this->metrics->getCounter('requests', ['method' => 'POST']));
    }

    public function testGauge(): void
    {
        $this->metrics->gauge('connections', 10);
        $this->assertSame(10.0, $this->metrics->getGauge('connections'));

        $this->metrics->gauge('connections', 5);
        $this->assertSame(5.0, $this->metrics->getGauge('connections'));
    }

    public function testHistogram(): void
    {
        $this->metrics->histogram('duration', 0.1);
        $this->metrics->histogram('duration', 0.2);
        $this->metrics->histogram('duration', 0.3);

        $stats = $this->metrics->getHistogramStats('duration');

        $this->assertNotNull($stats);
        $this->assertSame(3, $stats['count']);
        $this->assertEqualsWithDelta(0.6, $stats['sum'], 0.001);
        $this->assertEqualsWithDelta(0.2, $stats['mean'], 0.001);
        $this->assertSame(0.1, $stats['min']);
        $this->assertSame(0.3, $stats['max']);
    }

    public function testTimer(): void
    {
        $stop = $this->metrics->timer('operation');
        usleep(10000); // 10ms
        $duration = $stop();

        $this->assertGreaterThan(0.01, $duration);

        $stats = $this->metrics->getHistogramStats('operation');
        $this->assertNotNull($stats);
        $this->assertSame(1, $stats['count']);
    }

    public function testDefaultLabels(): void
    {
        $this->metrics->setDefaultLabels(['env' => 'test']);
        $this->metrics->counter('requests', 1, ['method' => 'GET']);

        $counters = $this->metrics->getCounters();
        $counter = array_values($counters)[0];

        $this->assertSame('test', $counter['labels']['env']);
        $this->assertSame('GET', $counter['labels']['method']);
    }

    public function testReset(): void
    {
        $this->metrics->counter('requests', 1);
        $this->metrics->gauge('connections', 10);

        $this->metrics->reset();

        $this->assertNull($this->metrics->getCounter('requests'));
        $this->assertNull($this->metrics->getGauge('connections'));
    }

    public function testExportPrometheus(): void
    {
        $this->metrics->counter('http_requests_total', 5, ['method' => 'GET']);
        $this->metrics->gauge('connections_active', 42);

        $output = $this->metrics->exportPrometheus();

        $this->assertStringContainsString('# TYPE test_http_requests_total counter', $output);
        $this->assertStringContainsString('test_http_requests_total{method="GET"} 5', $output);
        $this->assertStringContainsString('# TYPE test_connections_active gauge', $output);
        $this->assertStringContainsString('test_connections_active 42', $output);
    }

    public function testNamespace(): void
    {
        $this->assertSame('test', $this->metrics->getNamespace());
    }

    public function testGetMetricsReturnsAllTypes(): void
    {
        $this->metrics->counter('counter', 1);
        $this->metrics->gauge('gauge', 1);
        $this->metrics->histogram('histogram', 1);
        $this->metrics->summary('summary', 1);

        $all = $this->metrics->getMetrics();

        $this->assertArrayHasKey('counters', $all);
        $this->assertArrayHasKey('gauges', $all);
        $this->assertArrayHasKey('histograms', $all);
        $this->assertArrayHasKey('summaries', $all);
    }
}
