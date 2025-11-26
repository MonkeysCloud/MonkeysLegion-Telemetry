<?php

declare(strict_types=1);

namespace MonkeysLegion\Telemetry\Attribute;

use Attribute;

/**
 * Mark a method for automatic call counting.
 *
 * Usage:
 *   #[Counted('api_calls_total')]
 *   public function handleRequest(): Response
 *
 *   #[Counted(labels: ['type' => 'query'])]
 *   public function executeQuery(): Result
 */
#[Attribute(Attribute::TARGET_METHOD | Attribute::TARGET_FUNCTION)]
final class Counted
{
    /**
     * Constructor.
     *
     * @param array<string, string> $labels Additional labels for the metric
     */
    public function __construct(
        public readonly ?string $name = null,
        public readonly array $labels = [],
        public readonly bool $countExceptions = true,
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

        $className = preg_replace('/.*\\\\/', '', $class);
        $snakeClass = strtolower(preg_replace('/([a-z])([A-Z])/', '$1_$2', $className) ?? $className);
        $snakeMethod = strtolower(preg_replace('/([a-z])([A-Z])/', '$1_$2', $method) ?? $method);

        return "{$snakeClass}_{$snakeMethod}_total";
    }
}
