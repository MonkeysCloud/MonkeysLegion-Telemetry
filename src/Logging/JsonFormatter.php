<?php

declare(strict_types=1);

namespace MonkeysLegion\Telemetry\Logging;

/**
 * Formats log records as JSON for structured logging.
 */
final class JsonFormatter
{
    public function __construct(
        private readonly bool $prettyPrint = false,
        private readonly bool $includeStacktrace = true,
    ) {}

    /**
     * Format a log record as JSON.
     *
     * @param array{level: string, message: string, context: array<string, mixed>, timestamp: string} $record
     */
    public function format(array $record): string
    {
        $output = [
            'timestamp' => $record['timestamp'],
            'level' => strtoupper($record['level']),
            'message' => $record['message'],
        ];

        // Add context fields at the top level (flattened)
        foreach ($record['context'] as $key => $value) {
            if ($key === 'exception' && $value instanceof \Throwable) {
                $output['exception'] = $this->formatException($value);
            } else {
                $output[$key] = $value;
            }
        }

        $flags = JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE;

        if ($this->prettyPrint) {
            $flags |= JSON_PRETTY_PRINT;
        }

        return json_encode($output, $flags) . "\n";
    }

    /**
     * Format an exception for JSON output.
     *
     * @return array<string, mixed>
     */
    private function formatException(\Throwable $exception): array
    {
        $result = [
            'class' => $exception::class,
            'message' => $exception->getMessage(),
            'code' => $exception->getCode(),
            'file' => $exception->getFile(),
            'line' => $exception->getLine(),
        ];

        if ($this->includeStacktrace) {
            $result['trace'] = $this->formatStacktrace($exception);
        }

        if ($exception->getPrevious() !== null) {
            $result['previous'] = $this->formatException($exception->getPrevious());
        }

        return $result;
    }

    /**
     * Format exception stacktrace.
     *
     * @return array<int, array{file: string, line: int, function: string, class: string|null}>
     */
    private function formatStacktrace(\Throwable $exception): array
    {
        $trace = [];

        foreach ($exception->getTrace() as $frame) {
            $trace[] = [
                'file' => $frame['file'] ?? 'unknown',
                'line' => $frame['line'] ?? 0,
                'function' => $frame['function'] ?? 'unknown',
                'class' => $frame['class'] ?? null,
            ];
        }

        return $trace;
    }
}
