<?php

use App\Http\Controllers\Admin\Operations\ModerationController;
use App\Http\Controllers\Admin\Operations\OperationsController;
use Illuminate\Support\Facades\Route;

Route::get('/', [App\Http\Controllers\Admin\Dash\DashController::class, 'dashboard'])->middleware('can:admin.dashboard.view')->name('admin.dash.index');

Route::view('/lab', 'admin::lab.index')->name('admin.lab.index');

Route::post('/cache/reset', [App\Http\Controllers\Admin\Cache\CacheController::class, 'reset'])->middleware('can:admin.cache.manage')->name('admin.cache.reset');

Route::view('/coming', 'apps.mpa.admin.coming.index')->name('admin.coming.index');

Route::prefix('users')->group(base_path('routes/admin/users/web.php'));

Route::prefix('presence')->group(base_path('routes/admin/presence/web.php'));

Route::prefix('posts')->middleware('can:admin.posts.manage')->group(base_path('routes/admin/posts/web.php'));

Route::prefix('tags')->middleware('can:admin.tags.manage')->group(base_path('routes/admin/tags/web.php'));

Route::prefix('events')->middleware('can:admin.events.manage')->group(base_path('routes/admin/events.php'));

Route::prefix('collections')->middleware('can:admin.collections.manage')->group(base_path('routes/admin/collections/web.php'));

Route::prefix('ads')->group(base_path('routes/admin/ads/web.php'));

Route::prefix('stories')->group(base_path('routes/admin/stories/web.php'));

Route::prefix('market')->group(base_path('routes/admin/market/web.php'));

Route::prefix('jobs')->group(base_path('routes/admin/jobs/web.php'));

Route::prefix('config')->group(base_path('routes/admin/config/web.php'));

Route::prefix('payments')->middleware('can:admin.finance.view')->group(base_path('routes/admin/payments/web.php'));

Route::prefix('acquiring')->group(base_path('routes/admin/acquiring/web.php'));

Route::prefix('dmca')->group(base_path('routes/admin/dmca.php'));

Route::prefix('reports')->middleware('can:admin.moderation.view')->group(base_path('routes/admin/reports/web.php'));

Route::prefix('appeals')->name('admin.appeals.')->controller(App\Http\Controllers\Admin\Appeals\AppealTicketController::class)->group(function () {
    Route::middleware('can:admin.moderation.view')->group(function () {
        Route::get('/', 'index')->name('index');
        Route::get('/{uuid}', 'show')->whereUuid('uuid')->name('show');
    });
    Route::middleware('can:admin.moderation.decide')->group(function () {
        Route::post('/{uuid}/assign', 'assign')->whereUuid('uuid')->name('assign');
        Route::post('/{uuid}/messages', 'reply')->whereUuid('uuid')->name('reply');
        Route::post('/{uuid}/close', 'close')->whereUuid('uuid')->name('close');
    });
});

Route::prefix('lang')->group(base_path('routes/admin/lang/web.php'));

Route::prefix('currency')->group(base_path('routes/admin/currency/web.php'));

Route::prefix('banning')->group(base_path('routes/admin/banning/web.php'));

Route::prefix('storage')->group(base_path('routes/admin/storage/web.php'));

Route::prefix('authorship')->group(base_path('routes/admin/authorship/web.php'));

Route::prefix('categories')->group(base_path('routes/admin/categories/web.php'));

Route::prefix('pages')->group(base_path('routes/admin/pages/web.php'));

Route::prefix('chats')->group(base_path('routes/admin/chats/web.php'));

Route::prefix('cashouts')->middleware('can:admin.finance.view')->group(base_path('routes/admin/cashouts/web.php'));

Route::prefix('marketing')->group(base_path('routes/admin/marketing/web.php'));

Route::prefix('throttle')->group(base_path('routes/admin/throttle/web.php'));

Route::prefix('moderation')->name('admin.moderation.')->controller(ModerationController::class)->group(function () {
    Route::middleware('can:admin.moderation.view')->group(function () {
        Route::get('/', 'index')->name('index');
        Route::get('/export', 'export')->name('export');
        Route::get('/{kind}/{id}/reports', 'related')->whereIn('kind', ['report', 'post', 'collection'])->whereNumber('id')->name('reports');
    });
    Route::post('/decide', 'decide')->middleware('can:admin.moderation.decide')->name('decide');
    Route::post('/queue/{kind}/{id}', 'enqueue')->whereIn('kind', ['post', 'collection'])->whereNumber('id')
        ->middleware('can:admin.operations.access')->name('queue');
});

Route::controller(OperationsController::class)->name('admin.')->group(function () {
    Route::get('/operations', 'index')->middleware('can:admin.operations.access')->name('operations.index');
    Route::post('/preferences/theme', 'theme')->middleware('can:admin.operations.access')->name('theme');
    Route::get('/system', 'system')->middleware('can:admin.system.view')->name('system.index');
    Route::get('/permissions', 'permissions')->middleware('can:admin.permissions.manage')->name('permissions.index');
    Route::post('/permissions', 'savePermissions')->middleware('can:admin.permissions.manage')->name('permissions.save');
    Route::get('/audit', 'audit')->middleware('can:admin.audit.view')->name('audit.index');
    Route::get('/audit/export', 'exportAudit')->middleware('can:admin.audit.view')->name('audit.export');
    Route::get('/reviews', 'reviews')->middleware('can:admin.reviews.access')->name('reviews.index');
    Route::post('/reviews/{id}', 'resolveReview')->whereNumber('id')->middleware('can:admin.reviews.access')->name('reviews.resolve');
});

Route::prefix('creator-economy')->middleware('can:admin.finance.view')->group(base_path('routes/admin/creator_economy.php'));

Route::prefix('commissions')->middleware('can:admin.finance.view')->group(base_path('routes/admin/commissions.php'));
