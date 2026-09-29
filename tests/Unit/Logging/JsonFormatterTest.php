<?php
declare(strict_types=1);

namespace MonkeysLegion\Telemetry\Tests\Unit\Logging;

use MonkeysLegion\Telemetry\Logging\JsonFormatter;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * Tests for the JsonFormatter.
 */
final class JsonFormatterTest extends TestCase
{
    private JsonFormatter $formatter;

    protected function setUp(): void
    {
        parent::setUp();
        $this->formatter = new JsonFormatter();
    }

    #[Test]
    public function formats_basic_log_record_as_json(): void
    {
        $record = [
            'level'     => 'info',
            'message'   => 'User created',
            'context'   => [],
            'timestamp' => '2026-09-28T12:00:00+00:00',
        ];

        $output = $this->formatter->format($record);
        $data = json_decode($output, true);

        self::assertIsArray($data);
        self::assertSame('2026-09-28T12:00:00+00:00', $data['timestamp']);
        self::assertSame('INFO', $data['level']);
        self::assertSame('User created', $data['message']);
    }

    #[Test]
    public function flattens_context_into_top_level(): void
    {
        $record = [
            'level'     => 'info',
            'message'   => 'Order placed',
            'context'   => ['order_id' => 42, 'total' => 99.99],
            'timestamp' => '2026-09-28T12:00:00+00:00',
        ];

        $output = $this->formatter->format($record);
        $data = json_decode($output, true);

        self::assertSame(42, $data['order_id']);
        self::assertSame(99.99, $data['total']);
    }

    #[Test]
    public function formats_exception_in_context(): void
    {
        $exception = new \RuntimeException('Something went wrong', 500);

        $record = [
            'level'     => 'error',
            'message'   => 'Request failed',
            'context'   => ['exception' => $exception],
            'timestamp' => '2026-09-28T12:00:00+00:00',
        ];

        $output = $this->formatter->format($record);
        $data = json_decode($output, true);

        self::assertArrayHasKey('exception', $data);
        self::assertSame('RuntimeException', $data['exception']['class']);
        self::assertSame('Something went wrong', $data['exception']['message']);
        self::assertSame(500, $data['exception']['code']);
        self::assertArrayHasKey('file', $data['exception']);
        self::assertArrayHasKey('line', $data['exception']);
        self::assertArrayHasKey('trace', $data['exception']);
    }

    #[Test]
    public function includes_stacktrace_for_exceptions(): void
    {
        $exception = new \LogicException('Test');

        $record = [
            'level'     => 'error',
            'message'   => 'Error',
            'context'   => ['exception' => $exception],
            'timestamp' => '2026-09-28T12:00:00+00:00',
        ];

        $output = $this->formatter->format($record);
        $data = json_decode($output, true);

        self::assertNotEmpty($data['exception']['trace']);
        // Each trace frame should have file, line, function keys
        self::assertArrayHasKey('file', $data['exception']['trace'][0]);
        self::assertArrayHasKey('line', $data['exception']['trace'][0]);
        self::assertArrayHasKey('function', $data['exception']['trace'][0]);
    }

    #[Test]
    public function formats_nested_exceptions(): void
    {
        $previous = new \RuntimeException('Root cause');
        $exception = new \LogicException('Wrapper', 0, $previous);

        $record = [
            'level'     => 'error',
            'message'   => 'Failed',
            'context'   => ['exception' => $exception],
            'timestamp' => '2026-09-28T12:00:00+00:00',
        ];

        $output = $this->formatter->format($record);
        $data = json_decode($output, true);

        self::assertArrayHasKey('previous', $data['exception']);
        self::assertSame('RuntimeException', $data['exception']['previous']['class']);
        self::assertSame('Root cause', $data['exception']['previous']['message']);
    }

    #[Test]
    public function pretty_print_adds_formatting(): void
    {
        $formatter = new JsonFormatter(prettyPrint: true);

        $record = [
            'level'     => 'info',
            'message'   => 'Test',
            'context'   => [],
            'timestamp' => '2026-09-28T12:00:00+00:00',
        ];

        $output = $formatter->format($record);

        // Pretty-printed JSON has newlines
        self::assertStringContainsString("\n", $output);
    }

    #[Test]
    public function output_ends_with_newline(): void
    {
        $record = [
            'level'     => 'info',
            'message'   => 'Test',
            'context'   => [],
            'timestamp' => '2026-09-28T12:00:00+00:00',
        ];

        $output = $this->formatter->format($record);

        self::assertStringEndsWith("\n", $output);
    }

    #[Test]
    public function handles_empty_context(): void
    {
        $record = [
            'level'     => 'debug',
            'message'   => 'Empty',
            'context'   => [],
            'timestamp' => '2026-09-28T12:00:00+00:00',
        ];

        $output = $this->formatter->format($record);
        $data = json_decode($output, true);

        self::assertSame('Empty', $data['message']);
        // Should not have any context fields at top level besides standard ones
        self::assertCount(3, $data);
    }

    #[Test]
    public function level_is_uppercased(): void
    {
        $levels = ['emergency', 'alert', 'critical', 'error', 'warning', 'notice', 'info', 'debug'];

        foreach ($levels as $level) {
            $record = [
                'level'     => $level,
                'message'   => 'Test',
                'context'   => [],
                'timestamp' => '2026-09-28T12:00:00+00:00',
            ];

            $output = $this->formatter->format($record);
            $data = json_decode($output, true);

            self::assertSame(strtoupper($level), $data['level']);
        }
    }

    #[Test]
    public function unicode_is_not_escaped(): void
    {
        $record = [
            'level'     => 'info',
            'message'   => 'Hello 世界',
            'context'   => [],
            'timestamp' => '2026-09-28T12:00:00+00:00',
        ];

        $output = $this->formatter->format($record);

        self::assertStringContainsString('世界', $output);
    }
}
