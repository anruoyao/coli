<?php

use Illuminate\Support\Facades\Route;

Route::get('/config', [App\Http\Controllers\Admin\Config\ConfigController::class, 'index'])->name('admin.config.index');

Route::get('/branding', [App\Http\Controllers\Admin\Config\ConfigController::class, 'branding'])->name('admin.config.branding');

Route::get('/general', [App\Http\Controllers\Admin\Config\ConfigController::class, 'general'])->name('admin.config.general');

Route::get('/ffmpeg', [App\Http\Controllers\Admin\Config\ConfigController::class, 'ffmpeg'])->name('admin.config.ffmpeg');

Route::get('/email', [App\Http\Controllers\Admin\Config\ConfigController::class, 'email'])->name('admin.config.email');

Route::get('/mobile-apps/{tab?}', [App\Http\Controllers\Admin\Config\ConfigController::class, 'mobileApps'])->name('admin.config.mobile-apps');

Route::get('/versions', [App\Http\Controllers\Admin\Config\ConfigController::class, 'versions'])->name('admin.config.versions');

Route::get('/maintenance', [App\Http\Controllers\Admin\Config\ConfigController::class, 'maintenance'])->name('admin.config.maintenance');

Route::get('/social-login', [App\Http\Controllers\Admin\Config\ConfigController::class, 'socialLogin'])->name('admin.config.social-login');

Route::post('/email/testing', [App\Http\Controllers\Admin\Config\ConfigController::class, 'emailTesting'])->name('admin.config.email-testing');

Route::get('/notifications', [App\Http\Controllers\Admin\Config\ConfigController::class, 'notifications'])->name('admin.config.notifications');

Route::get('/report-notifications', [App\Http\Controllers\Admin\Config\ConfigController::class, 'reportNotifications'])->name('admin.config.report-notifications');

Route::get('/nsfw-detection', [App\Http\Controllers\Admin\Config\ConfigController::class, 'nsfwDetection'])->name('admin.config.nsfw-detection');

Route::get('/forbidden-words', [App\Http\Controllers\Admin\Config\ConfigController::class, 'forbiddenWords'])
    ->middleware('can:admin.moderation.rules.view')
    ->name('admin.config.forbidden-words');

Route::get('/translation', [App\Http\Controllers\Admin\Config\ConfigController::class, 'translation'])->name('admin.config.translation');

Route::get('/api', [App\Http\Controllers\Admin\Config\ConfigController::class, 'api'])->name('admin.config.api');

Route::get('/verification', [App\Http\Controllers\Admin\Config\ConfigController::class, 'verification'])->name('admin.config.verification');

Route::get('/wallet', [App\Http\Controllers\Admin\Config\ConfigController::class, 'wallet'])->name('admin.config.wallet');

Route::get('/auth', [App\Http\Controllers\Admin\Config\ConfigController::class, 'auth'])->name('admin.config.auth');

Route::get('/upload', [App\Http\Controllers\Admin\Config\ConfigController::class, 'upload'])->name('admin.config.upload');

Route::get('/code-injection', [App\Http\Controllers\Admin\Config\ConfigController::class, 'codeInjection'])->name('admin.config.code-injection');

Route::get('/backup', [App\Http\Controllers\Admin\Config\ConfigController::class, 'backup'])->name('admin.config.backup');

Route::get('/backup/{backupName}/download', [App\Http\Controllers\Admin\Config\ConfigController::class, 'downloadBackup'])->name('admin.config.backup.download');

Route::post('/backup/upload', [App\Http\Controllers\Admin\Config\BackupUploadController::class, 'upload'])->name('admin.config.backup.upload');

Route::get('/sitemap', [App\Http\Controllers\Admin\Config\ConfigController::class, 'sitemap'])->name('admin.config.sitemap');

Route::get('/media-migration', [App\Http\Controllers\Admin\Config\ConfigController::class, 'mediaMigration'])->name('admin.config.media-migration');

Route::post('/media-migration/upload', [App\Http\Controllers\Admin\Config\MediaMigrationUploadController::class, 'upload'])
	->name('admin.config.media-migration.upload');
