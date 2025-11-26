<?php

declare(strict_types=1);

namespace MonkeysLegion\Telemetry\Logging;

/**
 * Provides context information for logging.
 */
interface ContextProvider
{
    /**
     * Get the current telemetry context.
     *
     * @return array<string, mixed>
     */
    public function getContext(): array;
}
