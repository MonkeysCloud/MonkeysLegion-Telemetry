<?php

declare(strict_types=1);

namespace MonkeysLegion\Telemetry\Attribute;

use Attribute;
use MonkeysLegion\Telemetry\Tracing\SpanKind;

/**
 * Mark a method for automatic span creation.
 *
 * Usage:
 *   #[Traced('fetch-user')]
 *   public function fetchUser(int $id): User
 *
 *   #[Traced(kind: SpanKind::CLIENT, attributes: ['db.system' => 'mysql'])]
 *   public function queryDatabase(): Result
 */
#[Attribute(Attribute::TARGET_METHOD | Attribute::TARGET_FUNCTION)]
final class Traced
{
    /**
     * Constructor.
     *
     * @param array<string, mixed> $attributes Additional span attributes
     */
    public function __construct(
        public readonly ?string $name = null,
        public readonly SpanKind $kind = SpanKind::INTERNAL,
        public readonly array $attributes = [],
        public readonly bool $recordException = true,
    ) {}

    /**
     * Get the span name, falling back to class::method format.
     *
     * @param string $class The class name
     * @param string $method The method name
     *
     * @return string The span name
     */
    public function getSpanName(string $class, string $method): string
    {
        if ($this->name !== null) {
            return $this->name;
        }

        $className = preg_replace('/.*\\\\/', '', $class);
        return "{$className}::{$method}";
    }
}
