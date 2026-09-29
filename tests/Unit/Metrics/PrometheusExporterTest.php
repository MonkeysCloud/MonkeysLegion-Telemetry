<?php
declare(strict_types=1);

namespace MonkeysLegion\Telemetry\Tests\Unit\Metrics;

use MonkeysLegion\Telemetry\Metrics\InMemoryMetrics;
use MonkeysLegion\Telemetry\Metrics\PrometheusExporter;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * Tests for the Prometheus text format exporter.
 */
final class PrometheusExporterTest extends TestCase
{
    private PrometheusExporter $exporter;
    private InMemoryMetrics $metrics;

    protected function setUp(): void
    {
        parent::setUp();
        $this->metrics = new InMemoryMetrics('ml');
        $this->exporter = new PrometheusExporter($this->metrics, 'ml');
    }

    #[Test]
    public function renders_counter_metric(): void
    {
        $this->metrics->counter('http_requests_total', 5, ['method' => 'GET', 'status' => '200']);
        $this->metrics->counter('http_requests_total', 3, ['method' => 'GET', 'status' => '200']);

        $output = $this->exporter->render();

        self::assertStringContainsString('ml_http_requests_total', $output);
        self::assertStringContainsString('method="GET"', $output);
        self::assertStringContainsString('status="200"', $output);
        self::assertStringContainsString('8', $output);
    }

    #[Test]
    public function renders_gauge_metric(): void
    {
        $this->metrics->gauge('memory_usage_bytes', 1048576, []);

        $output = $this->exporter->render();

        self::assertStringContainsString('ml_memory_usage_bytes', $output);
        self::assertStringContainsString('1048576', $output);
    }

    #[Test]
    public function includes_type_headers(): void
    {
        $this->metrics->counter('test_counter', 1, []);
        $this->metrics->gauge('test_gauge', 1, []);

        $output = $this->exporter->render();

        self::assertStringContainsString('# TYPE ml_test_counter counter', $output);
        self::assertStringContainsString('# TYPE ml_test_gauge gauge', $output);
    }

    #[Test]
    public function escapes_label_values(): void
    {
        $this->metrics->counter('requests', 1, ['path' => '/users/\"test\"']);

        $output = $this->exporter->render();

        self::assertStringContainsString('\\\\"', $output);
    }

    #[Test]
    public function content_type_is_prometheus_standard(): void
    {
        self::assertSame('text/plain; version=0.0.4; charset=utf-8', $this->exporter->getContentType());
    }

    #[Test]
    public function namespacing_applied(): void
    {
        $this->metrics->counter('requests', 1, []);

        $output = $this->exporter->render();

        self::assertStringContainsString('ml_requests', $output);
        self::assertStringNotContainsString('ml_ml_requests', $output);
    }
}
