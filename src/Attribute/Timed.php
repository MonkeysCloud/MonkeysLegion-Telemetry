<?php

declare(strict_types=1);

namespace MonkeysLegion\Telemetry\Attribute;

use Attribute;

/**
 * Mark a method for automatic timing measurement.
 *
 * When used with an AOP framework or the provided aspect,
 * this attribute will automatically record execution time
 * as a histogram metric.
 *
 * Usage:
 *   #[Timed('user_service_fetch_duration')]
 *   public function fetchUser(int $id): User
 *
 *   #[Timed(labels: ['operation' => 'fetch'])]
 *   public function fetchData(): array
 */
#[Attribute(Attribute::TARGET_METHOD | Attribute::TARGET_FUNCTION)]
final class Timed
{
    /**
     * Constructor.
     *
     * @param array<string, string> $labels Additional labels for the metric
     * @param array<float> $buckets Custom histogram buckets
     */
    public function __construct(
        public readonly ?string $name = null,
        public readonly array $labels = [],
        public readonly array $buckets = [],
    ) {}

    /**
     * Get the metric name, falling back to class::method format.
     *
     * @param string $class The class name
     * @param string $method The method name
     *
     * @return string The metric name
     */
    public function getMetricName(string $class, string $method): string
    {
        if ($this->name !== null) {
            return $this->name;
        }

        // Convert FooBar::doSomething to foo_bar_do_something_duration
        $className = preg_replace('/.*\\\\/', '', $class);
        $snakeClass = strtolower(preg_replace('/([a-z])([A-Z])/', '$1_$2', $className) ?? $className);
        $snakeMethod = strtolower(preg_replace('/([a-z])([A-Z])/', '$1_$2', $method) ?? $method);

        return "{$snakeClass}_{$snakeMethod}_duration";
    }
}
