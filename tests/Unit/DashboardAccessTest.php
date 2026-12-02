<?php

namespace Tests\Unit;

use Illuminate\Contracts\Routing\ResponseFactory;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Facade;
use Mockery;
use Modules\Acl\Models\Admin;
use Modules\Acl\Models\Role;
use Modules\Admin\Http\Controllers\DashboardController;
use Modules\Admin\Services\AdminDashboardService;
use Modules\Admin\Support\DashboardFilters;
use Modules\GeneralSetting\Services\SettingService;
use Modules\Restaurant\Services\RestaurantApprovalAccess;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpKernel\Exception\HttpException;

class DashboardAccessTest extends TestCase
{
    private $app;

    protected function setUp(): void
    {
        parent::setUp();
        $this->app = require dirname(__DIR__, 2).'/bootstrap/app.php';
        $this->app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();
    }

    protected function tearDown(): void
    {
        Mockery::close();
        \Illuminate\Foundation\Bootstrap\HandleExceptions::flushState($this);
        Facade::clearResolvedInstances();
        $this->app->flush();
        parent::tearDown();
    }

    private function actor(bool $active = true, bool $permission = true): Admin
    {
        $admin = new Admin(['name' => 'Test Admin', 'status' => $active]);
        $admin->setRelation('role', new Role(['permission_type' => $permission ? 'all' : 'custom', 'permissions' => []]));
        return $admin;
    }

    public function test_owner_does_not_query_or_receive_platform_metrics(): void
    {
        $actor = $this->actor();
        $request = Request::create('/dashboard');
        $request->setUserResolver(fn () => $actor);
        $access = Mockery::mock(RestaurantApprovalAccess::class);
        $access->shouldReceive('isOwner')->once()->with($actor)->andReturnTrue();
        $this->app->instance(RestaurantApprovalAccess::class, $access);
        $service = Mockery::mock(AdminDashboardService::class);
        $service->shouldNotReceive('summarize');
        $responses = Mockery::mock(ResponseFactory::class);
        $responses->shouldReceive('view')->once()->with('admin::pages.dashboard.index', Mockery::on(fn ($data) => $data['dashboard'] === null && !isset($data['filters'])))->andReturn(new Response('owner-dashboard'));
        $this->app->instance(ResponseFactory::class, $responses);
        $response = (new DashboardController())->index($request, $service);
        self::assertSame('owner-dashboard', $response->getContent());
        self::assertStringContainsString('no-store', $response->headers->get('Cache-Control'));
    }

    public function test_platform_admin_receives_filtered_dashboard_data(): void
    {
        $actor = $this->actor();
        $request = Request::create('/dashboard?period=7d&fulfillment=takeaway');
        $request->setUserResolver(fn () => $actor);
        $access = Mockery::mock(RestaurantApprovalAccess::class);
        $access->shouldReceive('isOwner')->once()->with($actor)->andReturnFalse();
        $this->app->instance(RestaurantApprovalAccess::class, $access);
        $settings = Mockery::mock(SettingService::class);
        $settings->shouldReceive('getValidatedTimezone')->once()->andReturn('UTC');
        $settings->shouldReceive('get')->once()->with('general.currency', 'USD')->andReturn('USD');
        $this->app->instance(SettingService::class, $settings);
        $service = Mockery::mock(AdminDashboardService::class);
        $service->shouldReceive('summarize')->once()->with(Mockery::on(fn ($filters) => $filters instanceof DashboardFilters && $filters->period === '7d' && $filters->fulfillment === 'takeaway'))->andReturn(['totalOrders' => 8]);
        $finance = Mockery::mock(\Modules\Admin\Services\AdminDashboardFinanceService::class);
        $finance->shouldReceive('summarize')->once()->with(Mockery::type(DashboardFilters::class))->andReturn(['records' => 0]);
        $this->app->instance(\Modules\Admin\Services\AdminDashboardFinanceService::class, $finance);
        $responses = Mockery::mock(ResponseFactory::class);
        $responses->shouldReceive('view')->once()->with('admin::pages.dashboard.index', Mockery::on(fn ($data) => $data['dashboard']['totalOrders'] === 8 && isset($data['filters'])))->andReturn(new Response('admin-dashboard'));
        $this->app->instance(ResponseFactory::class, $responses);
        self::assertSame('admin-dashboard', (new DashboardController())->index($request, $service)->getContent());
    }

    public function test_dashboard_permission_alone_does_not_expose_commission_data(): void
    {
        $actor = $this->actor();
        $actor->setRelation('role', new Role(['permission_type' => 'custom', 'permissions' => ['dashboard.index']]));
        $request = Request::create('/dashboard');
        $request->setUserResolver(fn () => $actor);
        $access = Mockery::mock(RestaurantApprovalAccess::class);
        $access->shouldReceive('isOwner')->once()->with($actor)->andReturnFalse();
        $this->app->instance(RestaurantApprovalAccess::class, $access);
        $settings = Mockery::mock(SettingService::class);
        $settings->shouldReceive('getValidatedTimezone')->once()->andReturn('UTC');
        $settings->shouldReceive('get')->once()->with('general.currency', 'USD')->andReturn('USD');
        $this->app->instance(SettingService::class, $settings);
        $service = Mockery::mock(AdminDashboardService::class);
        $service->shouldReceive('summarize')->once()->andReturn(['totalOrders' => 8]);
        $finance = Mockery::mock(\Modules\Admin\Services\AdminDashboardFinanceService::class);
        $finance->shouldNotReceive('summarize');
        $this->app->instance(\Modules\Admin\Services\AdminDashboardFinanceService::class, $finance);
        $responses = Mockery::mock(ResponseFactory::class);
        $responses->shouldReceive('view')->once()->with('admin::pages.dashboard.index', Mockery::on(fn ($data) => $data['finance'] === null))->andReturn(new Response('limited-dashboard'));
        $this->app->instance(ResponseFactory::class, $responses);
        self::assertSame('limited-dashboard', (new DashboardController())->index($request, $service)->getContent());
    }

    public function test_missing_actor_is_forbidden_before_querying_metrics(): void
    {
        $request = Request::create('/dashboard');
        $request->setUserResolver(fn () => null);
        $service = Mockery::mock(AdminDashboardService::class);
        $service->shouldNotReceive('summarize');
        $this->expectException(HttpException::class);
        $this->expectExceptionCode(0);
        (new DashboardController())->index($request, $service);
    }

    public function test_actor_without_dashboard_permission_is_forbidden(): void
    {
        $request = Request::create('/dashboard');
        $request->setUserResolver(fn () => $this->actor(true, false));
        $service = Mockery::mock(AdminDashboardService::class);
        $service->shouldNotReceive('summarize');
        try {
            (new DashboardController())->index($request, $service);
            self::fail('Expected access to be denied.');
        } catch (HttpException $exception) {
            self::assertSame(403, $exception->getStatusCode());
        }
    }
}
