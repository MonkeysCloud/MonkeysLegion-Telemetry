<?php

declare(strict_types=1);

namespace MonkeysLegion\Telemetry\Middleware;

use MonkeysLegion\Telemetry\Metrics\MetricsInterface;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;

/**
 * PSR-15 middleware for automatic HTTP request metrics.
 *
 * Records:
 * - http_requests_total (counter)
 * - http_request_duration_seconds (histogram)
 * - http_requests_in_progress (gauge)
 */
final class RequestMetricsMiddleware implements MiddlewareInterface
{
    /** @var int */
    private int $inProgress = 0;

    /**
     * @param MetricsInterface $metrics The metrics collector.
     * @param bool $includeRoute Whether to include the route label.
     * @param bool $includeMethod Whether to include the method label.
     * @param bool $includeStatus Whether to include the status label.
     */
    public function __construct(
        private readonly MetricsInterface $metrics,
        private readonly bool $includeRoute = true,
        private readonly bool $includeMethod = true,
        private readonly bool $includeStatus = true,
    ) {}

    /**
     * Process an incoming server request and return a response.
     *
     * @param ServerRequestInterface $request The server request.
     * @param RequestHandlerInterface $handler The request handler.
     * @return ResponseInterface The response.
     * @throws \Throwable If an error occurs during request handling.
     */
    public function process(
        ServerRequestInterface $request,
        RequestHandlerInterface $handler,
    ): ResponseInterface {
        $stopTimer = $this->metrics->timer('http_request_duration_seconds');

        $this->inProgress++;
        $this->metrics->gauge('http_requests_in_progress', $this->inProgress);

        try {
            $response = $handler->handle($request);
            $labels = $this->buildLabels($request, $response);

            $stopTimer($labels);
            $this->metrics->counter('http_requests_total', 1, $labels);

            return $response;
        } catch (\Throwable $e) {
            $labels = $this->buildLabels($request, null, $e);

            $stopTimer($labels);
            $this->metrics->counter('http_requests_total', 1, $labels);

            throw $e;
        } finally {
            $this->inProgress--;
            $this->metrics->gauge('http_requests_in_progress', $this->inProgress);
        }
    }

    /**
     * Build metric labels from request/response.
     *
     * @return array<string, string>
     */
    private function buildLabels(
        ServerRequestInterface $request,
        ?ResponseInterface $response,
        ?\Throwable $exception = null,
    ): array {
        $labels = [];

        if ($this->includeMethod) {
            $labels['method'] = $request->getMethod();
        }

        if ($this->includeRoute) {
            $labels['route'] = $this->getRoute($request);
        }

        if ($this->includeStatus) {
            if ($response !== null) {
                $labels['status'] = (string) $response->getStatusCode();
            } elseif ($exception !== null) {
                $labels['status'] = '500';
            }
        }

        return $labels;
    }

    /**
     * Extract the route pattern from the request.
     */
    private function getRoute(ServerRequestInterface $request): string
    {
        // Try to get route pattern from request attributes
        $route = $request->getAttribute('route');

        if (is_object($route) && method_exists($route, 'getPattern')) {
            return $route->getPattern();
        }

        if (is_string($route)) {
            return $route;
        }

        // Fall back to path
        return $request->getUri()->getPath();
    }
}
