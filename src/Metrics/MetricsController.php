<?php
declare(strict_types=1);

namespace MonkeysLegion\Telemetry\Metrics;

use MonkeysLegion\Http\Message\Response;
use MonkeysLegion\Http\Message\Stream;
use MonkeysLegion\Router\Attributes\Route;

/**
 * MonKeysLegion Framework — Telemetry Package
 *
 * Controller that serves Prometheus metrics at /metrics.
 *
 * @copyright 2026 MonkeysCloud Team
 * @license   MIT
 */
final class MetricsController
{
    public function __construct(
        private readonly MetricsInterface $metrics,
    ) {}

    #[Route('GET', '/metrics', name: 'telemetry.metrics')]
    public function index(): Response
    {
        // Try PrometheusMetrics render first (uses promphp library if available)
        if ($this->metrics instanceof PrometheusMetrics) {
            $body = $this->metrics->render();
        } else {
            // Fallback: use the standalone PrometheusExporter
            $exporter = new PrometheusExporter($this->metrics);
            $body = $exporter->render();
        }

        return new Response(
            Stream::createFromString($body),
            200,
            ['Content-Type' => 'text/plain; version=0.0.4; charset=utf-8'],
        );
    }
}
