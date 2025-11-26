<?php

declare(strict_types=1);

namespace MonkeysLegion\Telemetry\Tests\Unit\Metrics;

use MonkeysLegion\Telemetry\Metrics\PrometheusMetrics;
use PHPUnit\Framework\TestCase;
use Prometheus\CollectorRegistry;
use Prometheus\Storage\InMemory;

class PrometheusMetricsTest extends TestCase
{
    private PrometheusMetrics $metrics;
    private InMemory $adapter;

    protected function setUp(): void
    {
        $this->adapter = new InMemory();
        $this->metrics = new PrometheusMetrics($this->adapter, 'test');
    }

    public function testSummary(): void
    {
        $this->metrics->summary('request_duration', 0.1, ['method' => 'GET']);
        $this->metrics->summary('request_duration', 0.2, ['method' => 'GET']);

        $metrics = $this->metrics->getMetrics();
        
        // Debug
        // foreach ($metrics as $metric) {
        //    echo "Metric: " . $metric->getName() . "\n";
        // }
        
        $targetMetric = null;
        foreach ($metrics as $metric) {
            if ($metric->getName() === 'test_request_duration') {
                $targetMetric = $metric;
                break;
            }
        }

        $this->assertNotNull($targetMetric, 'Metric test_request_duration not found');
        $this->assertEquals('summary', $targetMetric->getType());
        
        // Verify quantiles are present
        // Prometheus PHP client stores quantiles in samples
        $samples = $targetMetric->getSamples();
        $this->assertNotEmpty($samples);
    }

    public function testCacheKeyGeneration(): void
    {
        // This test indirectly verifies the cache key logic by ensuring no collisions or errors
        $this->metrics->counter('my_counter', 1, ['label' => 'value']);
        $this->metrics->counter('my_counter', 1, ['label' => 'value']);
        
        $metrics = $this->metrics->getMetrics();
        $this->assertEquals(2, $metrics[0]->getSamples()[0]->getValue());
    }
}
