<?php

declare(strict_types=1);

namespace MonkeysLegion\Telemetry\Middleware;

use MonkeysLegion\Telemetry\Tracing\SpanKind;
use MonkeysLegion\Telemetry\Tracing\SpanStatus;
use MonkeysLegion\Telemetry\Tracing\TracerInterface;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;

/**
 * PSR-15 middleware for automatic distributed tracing.
 *
 * - Extracts trace context from incoming requests
 * - Creates a root span for each request
 * - Injects trace context into responses
 */
final class RequestTracingMiddleware implements MiddlewareInterface
{
    /**
     * @param TracerInterface $tracer The tracer instance.
     * @param bool $propagateContext Whether to propagate trace context in responses.
     */
    public function __construct(
        private readonly TracerInterface $tracer,
        private readonly bool $propagateContext = true,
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
        // Extract parent context from request headers
        $context = $this->tracer->extract($this->getHeaders($request));

        // Create root span
        $spanName = sprintf('%s %s', $request->getMethod(), $request->getUri()->getPath());
        $span = $this->tracer->startSpan($spanName, SpanKind::SERVER);

        // Set HTTP attributes
        $span->setAttributes([
            'http.method' => $request->getMethod(),
            'http.url' => (string) $request->getUri(),
            'http.target' => $request->getUri()->getPath(),
            'http.host' => $request->getUri()->getHost(),
            'http.scheme' => $request->getUri()->getScheme(),
            'http.user_agent' => $request->getHeaderLine('User-Agent') ?: null,
            'http.request_content_length' => $request->getHeaderLine('Content-Length') ?: null,
            'net.peer.ip' => $this->getClientIp($request),
        ]);

        // Add parent context if extracted
        if ($context['trace_id'] !== null) {
            $span->setAttribute('parent.trace_id', $context['trace_id']);
            $span->setAttribute('parent.span_id', $context['span_id']);
        }

        try {
            // Add span to request attributes for downstream access
            $request = $request->withAttribute('telemetry.span', $span);
            $request = $request->withAttribute('telemetry.trace_id', $span->getTraceId());

            $response = $handler->handle($request);

            // Record response attributes
            $span->setAttribute('http.status_code', $response->getStatusCode());
            $span->setAttribute('http.response_content_length', $response->getHeaderLine('Content-Length') ?: null);
            $span->setStatus(SpanStatus::fromHttpStatus($response->getStatusCode()));

            // Inject trace context into response
            if ($this->propagateContext) {
                $response = $this->injectContext($response);
            }

            return $response;
        } catch (\Throwable $e) {
            $span->recordException($e);
            $span->setAttribute('http.status_code', 500);
            throw $e;
        } finally {
            $span->end();
            $this->tracer->setActiveSpan(null);
        }
    }

    /**
     * Get all headers from request.
     *
     * @return array<string, string>
     */
    private function getHeaders(ServerRequestInterface $request): array
    {
        $headers = [];

        foreach ($request->getHeaders() as $name => $values) {
            $headers[$name] = $values[0] ?? '';
        }

        return $headers;
    }

    /**
     * Get the client IP address.
     */
    private function getClientIp(ServerRequestInterface $request): ?string
    {
        // Check common proxy headers
        $headers = [
            'X-Forwarded-For',
            'X-Real-IP',
            'CF-Connecting-IP',
            'True-Client-IP',
        ];

        foreach ($headers as $header) {
            $value = $request->getHeaderLine($header);

            if ($value !== '') {
                // X-Forwarded-For can contain multiple IPs
                $ips = array_map('trim', explode(',', $value));
                return $ips[0];
            }
        }

        // Fall back to server params
        $serverParams = $request->getServerParams();

        return $serverParams['REMOTE_ADDR'] ?? null;
    }

    /**
     * Inject trace context into response headers.
     */
    private function injectContext(ResponseInterface $response): ResponseInterface
    {
        $headers = $this->tracer->inject([]);

        foreach ($headers as $name => $value) {
            $response = $response->withHeader($name, $value);
        }

        return $response;
    }
}
