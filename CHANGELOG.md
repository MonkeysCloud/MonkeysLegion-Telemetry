# Changelog

All notable changes to this project will be documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [2.0.0] - 2025-11-25

### Added

- **Metrics System**
  - `MetricsInterface` with full metric types (counter, gauge, histogram, summary)
  - `AbstractMetrics` base class with common functionality
  - `NullMetrics` - No-op implementation
  - `InMemoryMetrics` - Testing and single-request metrics
  - `PrometheusMetrics` - Full Prometheus integration
  - `StatsDMetrics` - StatsD/DogStatsD/Telegraf support
  - Timer helper for automatic duration measurement
  - Configurable default labels
  - Prometheus text format export

- **Distributed Tracing**
  - `TracerInterface` and `Tracer` implementation
  - `SpanInterface` and `Span` implementation
  - `SpanKind` enum (INTERNAL, SERVER, CLIENT, PRODUCER, CONSUMER)
  - `SpanStatus` enum (UNSET, OK, ERROR)
  - W3C Trace Context propagation (extract/inject)
  - Span events and exceptions recording
  - `NullTracer` and `NullSpan` for disabled tracing
  - Span exporters:
    - `ConsoleExporter` - Debug output
    - `InMemoryExporter` - Testing
    - `JsonHttpExporter` - OTLP/HTTP compatible

- **Logging**
  - `TelemetryLoggerInterface` extending PSR-3
  - `TelemetryLogger` with trace correlation
  - `StreamLogger` - File/stdout/stderr logging
  - `JsonFormatter` - Structured JSON output
  - `ContextProvider` interface for context injection
  - `TracingContextProvider` - Automatic trace ID injection
  - Log processors support

- **PSR-15 Middleware**
  - `RequestMetricsMiddleware` - Automatic HTTP metrics
  - `RequestTracingMiddleware` - Automatic span creation

- **PHP 8 Attributes**
  - `#[Timed]` - Automatic timing
  - `#[Counted]` - Automatic counting
  - `#[Traced]` - Automatic span creation

- **Factory & Configuration**
  - `TelemetryFactory` for easy component creation
  - `Telemetry` facade for static API access

- **Exceptions**
  - `TelemetryException` base exception
  - `MetricsException` for metrics errors
  - `TracingException` for tracing errors

### Changed

- Minimum PHP version is now 8.4
- Complete namespace restructure under `MonkeysLegion\Telemetry`
- All classes are now `final` or `readonly` where appropriate
- Full type declarations with PHP 8.4 features

### Removed

- Legacy code from v1.x
- Direct Prometheus client coupling

## [1.0.0] - Previous

Initial release with basic metrics support.
