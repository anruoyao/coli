<?php

namespace Tests\Unit\Admin;

use App\Http\Controllers\Admin\Operations\ModerationController;
use App\Services\Admin\ModerationQueue;
use Illuminate\Container\Container;
use Illuminate\Database\MySqlConnection;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Facade;
use Illuminate\Translation\ArrayLoader;
use Illuminate\Translation\Translator;
use Illuminate\Validation\Factory;
use LogicException;
use PHPUnit\Framework\TestCase;
use ReflectionMethod;

class ModerationWorkbenchTest extends TestCase
{
    private ?Container $facadeApplication;

    protected function setUp(): void
    {
        parent::setUp();
        // This test only compiles SQL. Do not bootstrap Laravel or resolve a real connection.
        $this->facadeApplication = Facade::getFacadeApplication();
        $container = new Container;
        $container->instance('db', new MySqlConnection(static function (): never {
            throw new LogicException('Moderation workbench unit tests must not contact a database.');
        }));
        $container->instance('validator', new Factory(new Translator(new ArrayLoader, 'zh'), $container));
        Facade::setFacadeApplication($container);
        $this->clearFacades();
    }

    protected function tearDown(): void
    {
        $this->clearFacades();
        Facade::setFacadeApplication($this->facadeApplication);
        parent::tearDown();
    }

    public function test_overdue_is_an_additional_constraint_for_pending_report_queries(): void
    {
        $when = Carbon::parse('2026-12-18 12:00:00', 'UTC');
        Carbon::withTestNow($when, function () use ($when) {
            $queue = new ModerationQueue;
            $filters = ['type' => 'report', 'from' => '2026-12-01', 'to' => '2026-12-18', 'reporter_id' => 42, 'severity' => 2];
            $normal = $queue->query($filters);
            $overdue = $queue->query($filters + ['sla' => 'overdue']);

            $this->assertStringContainsString('CASE WHEN due_at < ? THEN 1 ELSE 0 END AS sla_breached', $overdue->toSql());
            $this->assertSame($normal->toSql().' and `sla_breached` = ?', $overdue->toSql());
            $bindings = $overdue->getBindings();
            $this->assertEquals($when, $bindings[1]);
            unset($bindings[1]);
            $this->assertSame(['report', 'pending', '2026-12-01', '2026-12-19', 42, 2, 1], array_values($bindings));

            $content = $queue->query(['type' => 'content', 'sla' => 'overdue'])->toSql();
            $this->assertStringNotContainsString('from `reports`', $content);
            $this->assertStringContainsString('0 AS sla_breached', $content);
            $this->assertStringContainsString('where `sla_breached` = ?', $content);
        });
    }

    public function test_queue_return_context_is_allowlisted_and_cannot_save_filters(): void
    {
        $method = new ReflectionMethod(ModerationController::class, 'queueContext');
        $controller = new ModerationController(new ModerationQueue);
        $context = ['type' => 'report', 'severity' => '2', 'sla' => 'overdue', 'from' => '2026-12-01', 'reporter_id' => '42', 'page' => '3'];
        $untrusted = ['filters' => 'reset', 'return' => '/not-the-moderation-list'];
        $request = Request::create('/moderation/decide?'.http_build_query(['queue' => $context + $untrusted]), 'POST');

        $this->assertSame($context + ['filters' => 'apply'], $method->invoke($controller, $request));
        $this->assertSame(['filters' => 'apply'], $method->invoke($controller, Request::create('/moderation/decide?queue[page]=-1')));
        $this->assertSame(['filters' => 'apply'], $method->invoke($controller, Request::create('/moderation/decide?queue=wrong')));
        $this->assertNull($method->invoke($controller, Request::create('/moderation/decide', 'POST', ['queue' => $context])));
    }

    public function test_both_dictionaries_cover_the_same_values_as_the_queue(): void
    {
        $dir = dirname(__DIR__, 3).'/lang';
        $zh = require $dir.'/zh/admin/moderation.php';
        $en = require $dir.'/en/admin/moderation.php';

        $this->assertSame(array_keys(Arr::dot($en)), array_keys(Arr::dot($zh)));
        $this->assertSame(array_keys(ModerationQueue::TYPES), array_keys($zh['types']));
        $this->assertSame(array_keys(ModerationQueue::SEVERITIES), array_keys($zh['severities']));
        $this->assertSame(array_keys(ModerationQueue::REASONS), array_keys($zh['reasons']));
        foreach ($zh['client']['effects'] as $effects) {
            $this->assertSame(array_keys($zh['types']), array_keys($effects));
        }
    }

    private function clearFacades(): void
    {
        foreach (['db', 'validator', 'date'] as $name) {
            Facade::clearResolvedInstance($name);
        }
    }
}
