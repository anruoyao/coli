<?php

namespace Tests\Unit\Admin;

use App\Services\Admin\FailedQueueDiagnostics;
use Illuminate\Config\Repository;
use Illuminate\Database\Capsule\Manager;
use Illuminate\Database\Connection;
use Illuminate\Database\Schema\Blueprint;
use PHPUnit\Framework\Attributes\PreserveGlobalState;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;
use PHPUnit\Framework\TestCase;

// Do not inherit Laravel's static pagination resolvers from feature tests.
#[RunTestsInSeparateProcesses]
#[PreserveGlobalState(false)]
class FailedQueueDiagnosticsTest extends TestCase
{
    private Connection $connection;

    private Repository $config;

    private FailedQueueDiagnostics $diagnostics;

    protected function setUp(): void
    {
        parent::setUp();

        if (! in_array('sqlite', \PDO::getAvailableDrivers(), true)) {
            $this->markTestSkipped('Requires PDO SQLite.');
        }

        // Explicitly isolated: no Laravel application bootstrap, phpunit.xml database,
        // real credentials, queue worker, or environment variables are read.
        $database = new Manager;
        $database->addConnection(['driver' => 'sqlite', 'database' => ':memory:', 'prefix' => ''], 'diagnostics');
        $this->connection = $database->getConnection('diagnostics');
        $this->config = new Repository(['queue' => ['failed' => [
            'driver' => 'database-uuids', 'database' => 'diagnostics', 'table' => 'failed_jobs',
        ]]]);
        $this->diagnostics = new FailedQueueDiagnostics($database->getDatabaseManager(), $this->config);

        $this->connection->getSchemaBuilder()->create('failed_jobs', function (Blueprint $table) {
            $table->id();
            $table->string('uuid')->unique();
            $table->text('connection');
            $table->text('queue');
            $table->longText('payload');
            $table->longText('exception');
            $table->timestamp('failed_at');
        });
    }

    public function test_connection_queue_and_inclusive_dates_filter_the_list_and_details(): void
    {
        $older = $this->insert(1, ['failed_at' => '2026-12-01 00:00:00']);
        $newer = $this->insert(2, ['failed_at' => '2026-12-02 23:59:59']);
        $this->insert(3, ['failed_at' => '2026-12-03 00:00:00']);
        $otherQueue = $this->insert(4, ['queue' => 'low']);
        $this->insert(5, ['connection' => 'database']);

        $filters = ['queue' => 'translation', 'connection' => 'redis', 'from' => '2026-12-01', 'to' => '2026-12-02'];
        $result = $this->diagnostics->inspect($filters, 1, $newer);

        $this->assertSame([$newer, $older], array_column($result['jobs']->items(), 'id'));
        $this->assertSame($newer, $result['detail']['id']);
        $this->assertSame('available', $result['state']);
        $this->assertSame('missing', $this->diagnostics->inspect($filters, 1, $otherQueue)['detail_state']);
        $this->assertTrue($this->diagnostics->inspect(['queue' => '0'], 1, null)['jobs']->isEmpty());
    }

    public function test_paginated_list_and_detail_never_expose_raw_fields(): void
    {
        for ($id = 1; $id <= 21; $id++) {
            $this->insert($id);
        }
        $this->connection->enableQueryLog();
        $result = $this->diagnostics->inspect(['queue' => 'translation'], 1, 21);

        $this->assertSame(20, $result['jobs']->count());
        $this->assertTrue($result['jobs']->hasMorePages());
        $this->assertSame(21, $result['jobs']->items()[0]['id']);
        $this->assertSame('App\\Jobs\\User\\Translation\\TranslatePost', $result['detail']['job_class']);
        $this->assertSame('Illuminate\\Queue\\MaxAttemptsExceededException', $result['detail']['exception_class']);
        $this->assertSame([
            'id', 'uuid', 'connection', 'queue', 'failed_at', 'job_class', 'exception_class',
        ], array_keys($result['detail']));
        $this->assertStringNotContainsString('private-fixture', json_encode($result, JSON_THROW_ON_ERROR));
        $sql = $this->connection->getQueryLog();
        $this->assertCount(2, $sql);
        $this->assertStringNotContainsString('payload', $sql[0]['query']);
        $this->assertStringNotContainsString('exception', $sql[0]['query']);
        $this->assertStringContainsString('SUBSTR(payload', $sql[1]['query']);
        $this->assertSame([1], array_column($this->diagnostics->inspect([], 2, null)['jobs']->items(), 'id'));
    }

    public function test_unknown_and_oversized_metadata_is_omitted_without_breaking_the_list(): void
    {
        $this->insert(1, [
            'uuid' => 'private-fixture-id',
            'payload' => '{"data":{"commandName":"FabricatedPrivateFixtureJob"}}',
            'exception' => "FabricatedPrivateFixtureException: sensitive\nRuntimeException: second line",
        ]);
        $this->insert(2, [
            'payload' => json_encode(['data' => ['commandName' => 'App\\Jobs\\User\\Translation\\TranslatePost', 'command' => str_repeat('x', 70000)]]),
            'exception' => 'RuntimeException in /private-fixture-path.php:12',
        ]);

        $invalid = $this->diagnostics->inspect([], 1, 1)['detail'];
        $this->assertNull($invalid['uuid']);
        $this->assertNull($invalid['job_class']);
        $this->assertNull($invalid['exception_class']);
        $oversized = $this->diagnostics->inspect([], 1, 2)['detail'];
        $this->assertNull($oversized['job_class']);
        $this->assertSame('RuntimeException', $oversized['exception_class']);
    }

    public function test_empty_unavailable_and_unsupported_are_distinct(): void
    {
        $empty = $this->diagnostics->inspect([], 1, null);
        $this->assertSame('available', $empty['state']);
        $this->assertTrue($empty['jobs']->isEmpty());

        $this->config->set('queue.failed.table', 'missing_table');
        $this->assertSame('unavailable', $this->diagnostics->inspect([], 1, null)['state']);

        $this->config->set('queue.failed.driver', 'null');
        $this->assertSame('unsupported', $this->diagnostics->inspect([], 1, null)['state']);
    }

    public function test_detail_read_failure_does_not_hide_the_safe_list(): void
    {
        $this->insert(1);
        $this->connection->getSchemaBuilder()->table('failed_jobs', function (Blueprint $table) {
            $table->dropColumn('exception');
        });

        $result = $this->diagnostics->inspect([], 1, 1);

        $this->assertSame('available', $result['state']);
        $this->assertSame([1], array_column($result['jobs']->items(), 'id'));
        $this->assertSame('unavailable', $result['detail_state']);
        $this->assertNull($result['detail']);
    }

    public function test_database_driver_can_read_a_legacy_table_without_uuid(): void
    {
        $this->connection->getSchemaBuilder()->table('failed_jobs', function (Blueprint $table) {
            $table->dropUnique(['uuid']);
            $table->dropColumn('uuid');
        });
        $this->config->set('queue.failed.driver', 'database');
        $this->connection->table('failed_jobs')->insert([
            'id' => 1, 'connection' => 'redis', 'queue' => 'low', 'failed_at' => '2026-12-02 12:00:00',
            'payload' => 'invalid json', 'exception' => 'TypeError: private-fixture-exception',
        ]);

        $result = $this->diagnostics->inspect([], 1, 1);

        $this->assertSame(1, $result['detail']['id']);
        $this->assertNull($result['detail']['uuid']);
        $this->assertSame('TypeError', $result['detail']['exception_class']);
    }

    private function insert(int $id, array $values = []): int
    {
        $this->connection->table('failed_jobs')->insert($values + [
            'id' => $id,
            'uuid' => sprintf('c7c5bb22-bb75-4786-ac82-%012d', $id),
            'connection' => 'redis',
            'queue' => 'translation',
            'failed_at' => '2026-12-02 12:00:00',
            'payload' => json_encode([
                'displayName' => 'private-fixture-display',
                'data' => ['commandName' => 'App\\Jobs\\User\\Translation\\TranslatePost', 'command' => 'private-fixture-payload'],
            ], JSON_THROW_ON_ERROR),
            'exception' => "Illuminate\\Queue\\MaxAttemptsExceededException: private-fixture-message in /fixture/path.php:22\nStack trace:\n#0 private-fixture-trace",
        ]);

        return $id;
    }
}
