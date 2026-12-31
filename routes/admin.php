<?php

use App\Http\Controllers\Admin\AcfController;
use App\Http\Controllers\Admin\BlogCategoryController;
use App\Http\Controllers\Admin\BlogTagController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\DocumentationController;
use App\Http\Controllers\Admin\FaqController;
use App\Http\Controllers\Admin\InquiryController;
use App\Http\Controllers\Admin\MediaController;
use App\Http\Controllers\Admin\MenuController;
use App\Http\Controllers\Admin\ModuleManagementController;
use App\Http\Controllers\Admin\OptionsController;
use App\Http\Controllers\Admin\PageController;
use App\Http\Controllers\Admin\ProfileController;
use App\Http\Controllers\Admin\RedirectController;
use App\Http\Controllers\Admin\SearchController;
use App\Http\Controllers\Admin\SectionPostController;
use App\Http\Controllers\Admin\ServiceController;
use App\Http\Controllers\Admin\SettingController;
use App\Http\Controllers\Admin\SmtpSettingsController;
use App\Http\Controllers\Admin\TermController;
use App\Http\Controllers\Admin\UserController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Admin Panel Routes (Protected)
|--------------------------------------------------------------------------
*/
Route::prefix('admin')->name('admin.')->middleware('admin')->group(function () {
    Route::get('/', [DashboardController::class, 'index'])->name('dashboard');
    Route::post('/cache-clear', function () {
        \Illuminate\Support\Facades\Artisan::call('optimize:clear');
        \Illuminate\Support\Facades\Artisan::call('cache:clear');
        \Illuminate\Support\Facades\Artisan::call('config:clear');
        \Illuminate\Support\Facades\Artisan::call('route:clear');
        \Illuminate\Support\Facades\Artisan::call('view:clear');
        \Illuminate\Support\Facades\Artisan::call('event:clear');
        \Illuminate\Support\Facades\Cache::flush();
        \App\Support\PageCache::clearAll();
        if (function_exists('opcache_reset')) {
            @opcache_reset();
        }

        return back()
            ->with('success', 'All Laravel caches cleared successfully.')
            ->header('Clear-Site-Data', '"cache"');
    })->name('cache.clear');
    Route::get('/search', SearchController::class)->middleware('throttle:60,1')->name('search');
    Route::get('/link-suggestions', function (\Illuminate\Http\Request $request) {
        $q = trim((string) $request->query('q', ''));
        $like = '%' . $q . '%';
        $items = collect();

        foreach (\App\Models\Page::published()->when($q !== '', fn ($qry) => $qry->where('title', 'like', $like))->orderBy('title')->limit(15)->get() as $p) {
            $items->push(['title' => $p->title, 'type' => 'Page', 'url' => \App\Support\ContentPermalink::url($p)]);
        }
        foreach (\App\Models\Service::published()->when($q !== '', fn ($qry) => $qry->where('title', 'like', $like))->orderBy('title')->limit(15)->get() as $s) {
            $items->push(['title' => $s->title, 'type' => 'Service', 'url' => \App\Support\ContentPermalink::url($s)]);
        }
        foreach (\App\Models\SectionPost::published('blog')->when($q !== '', fn ($qry) => $qry->where('title', 'like', $like))->limit(20)->get() as $b) {
            $items->push(['title' => $b->title, 'type' => 'Blog', 'url' => route('blog.show', $b->slug)]);
        }

        return response()->json($items->values());
    })->name('link-suggestions');
    Route::post('/screen-options', function (\Illuminate\Http\Request $request) {
        $userId = $request->user()?->id;
        $screenId = preg_replace('/[^a-z0-9_-]/i', '', (string) $request->input('screen_id', 'default'));
        if ($userId && $screenId !== '') {
            if ($request->has('columns') && is_array($request->input('columns'))) {
                \App\Models\Setting::set(
                    "screen_cols_{$userId}_{$screenId}",
                    json_encode($request->input('columns')),
                    'admin_screen_options',
                    'json'
                );
            }
            if ($request->filled('per_page')) {
                $val = max(1, min(200, (int) $request->input('per_page')));
                \App\Models\Setting::set("screen_per_page_{$userId}_{$screenId}", (string) $val, 'admin_screen_options');
            }
        }
        return response()->json(['success' => true]);
    })->name('screen-options.save');
    Route::get('/documentation', [DocumentationController::class, 'index'])->name('documentation');

    // Inquiries / Leads
    Route::get('/inquiries/export', [InquiryController::class, 'exportCsv'])->name('inquiries.export');
    Route::post('/inquiries/mark-all-read', [InquiryController::class, 'markAllRead'])->name('inquiries.mark-all-read');
    Route::post('/inquiries/bulk-action', [InquiryController::class, 'bulkAction'])->name('inquiries.bulk-action');
    Route::post('/inquiries/{id}/restore', [InquiryController::class, 'restore'])->name('inquiries.restore');
    Route::delete('/inquiries/{id}/force-delete', [InquiryController::class, 'forceDelete'])->name('inquiries.force-delete');
    Route::post('/inquiries/empty-trash', [InquiryController::class, 'emptyTrash'])->name('inquiries.empty-trash');
    Route::get('/inquiries', [InquiryController::class, 'index'])->name('inquiries.index');
    Route::get('/inquiries/{inquiry}', [InquiryController::class, 'show'])->name('inquiries.show');
    Route::patch('/inquiries/{inquiry}', [InquiryController::class, 'updateStatus'])->name('inquiries.update-status');
    Route::delete('/inquiries/{inquiry}', [InquiryController::class, 'destroy'])->name('inquiries.destroy');

    // CMS Content - Pages
    Route::post('/pages/{id}/restore', [PageController::class, 'restore'])->name('pages.restore');
    Route::delete('/pages/{id}/force-delete', [PageController::class, 'forceDelete'])->name('pages.force-delete');
    Route::post('/pages/empty-trash', [PageController::class, 'emptyTrash'])->name('pages.empty-trash');
    Route::get('/pages', [PageController::class, 'index'])->name('pages.index');
    Route::get('/pages/create', [PageController::class, 'create'])->name('pages.create');
    Route::get('/pages/acf-metaboxes', [PageController::class, 'acfMetaboxes'])->name('pages.acf-metaboxes');
    Route::post('/pages', [PageController::class, 'store'])->name('pages.store');
    Route::get('/pages/{page}/edit', [PageController::class, 'edit'])->name('pages.edit');
    Route::put('/pages/{page}', [PageController::class, 'update'])->name('pages.update');
    Route::delete('/pages/{page}', [PageController::class, 'destroy'])->name('pages.destroy');

    // Services
    Route::post('/services/{id}/restore', [ServiceController::class, 'restore'])->name('services.restore');
    Route::delete('/services/{id}/force-delete', [ServiceController::class, 'forceDelete'])->name('services.force-delete');
    Route::post('/services/empty-trash', [ServiceController::class, 'emptyTrash'])->name('services.empty-trash');
    Route::get('/services', [ServiceController::class, 'index'])->name('services.index');
    Route::post('/services/categories/{id}/make-default', [ServiceController::class, 'makeDefaultCategory'])->name('services.categories.make-default');
    Route::post('/services/categories/{term}/duplicate', [ServiceController::class, 'duplicateCategory'])->name('services.categories.duplicate');
    Route::post('/services/categories/{id}/restore', [ServiceController::class, 'restoreCategory'])->name('services.categories.restore');
    Route::delete('/services/categories/{id}/force-delete', [ServiceController::class, 'forceDeleteCategory'])->name('services.categories.force-delete');
    Route::get('/services/categories', [ServiceController::class, 'categories'])->name('services.categories');
    Route::post('/services/categories', [ServiceController::class, 'storeCategory'])->name('services.categories.store');
    Route::get('/services/categories/{term}/edit', [ServiceController::class, 'editCategory'])->name('services.categories.edit');
    Route::put('/services/categories/{term}', [ServiceController::class, 'updateCategory'])->name('services.categories.update');
    Route::delete('/services/categories/{term}', [ServiceController::class, 'destroyCategory'])->name('services.categories.destroy');
    Route::get('/services/create', [ServiceController::class, 'create'])->name('services.create');
    Route::post('/services', [ServiceController::class, 'store'])->name('services.store');
    Route::get('/services/{service}/edit', [ServiceController::class, 'edit'])->name('services.edit');
    Route::put('/services/{service}', [ServiceController::class, 'update'])->name('services.update');
    Route::delete('/services/{service}', [ServiceController::class, 'destroy'])->name('services.destroy');

    // ACF Post Types, Taxonomies & Tools (must be before resource('acf'))
    Route::post('/acf/post-types/{id}/restore', [\App\Http\Controllers\Admin\AcfPostTypeController::class, 'restore'])->name('acf.post-types.restore');
    Route::delete('/acf/post-types/{id}/force-delete', [\App\Http\Controllers\Admin\AcfPostTypeController::class, 'forceDelete'])->name('acf.post-types.force-delete');
    Route::patch('/acf/post-types/{postType}/toggle', [\App\Http\Controllers\Admin\AcfPostTypeController::class, 'toggle'])->name('acf.post-types.toggle');
    Route::resource('acf/post-types', \App\Http\Controllers\Admin\AcfPostTypeController::class, ['as' => 'acf', 'parameters' => ['post-types' => 'postType']])->except('show');

    Route::post('/acf/taxonomies/{id}/restore', [\App\Http\Controllers\Admin\AcfTaxonomyController::class, 'restore'])->name('acf.taxonomies.restore');
    Route::delete('/acf/taxonomies/{id}/force-delete', [\App\Http\Controllers\Admin\AcfTaxonomyController::class, 'forceDelete'])->name('acf.taxonomies.force-delete');
    Route::patch('/acf/taxonomies/{taxonomy}/toggle', [\App\Http\Controllers\Admin\AcfTaxonomyController::class, 'toggle'])->name('acf.taxonomies.toggle');
    Route::resource('acf/taxonomies', \App\Http\Controllers\Admin\AcfTaxonomyController::class, ['as' => 'acf', 'parameters' => ['taxonomies' => 'taxonomy']])->except('show');

    Route::get('/acf/tools', [\App\Http\Controllers\Admin\AcfToolsController::class, 'index'])->name('acf.tools.index');
    Route::post('/acf/tools/export', [\App\Http\Controllers\Admin\AcfToolsController::class, 'exportJson'])->name('acf.tools.export');
    Route::post('/acf/tools/import', [\App\Http\Controllers\Admin\AcfToolsController::class, 'importJson'])->name('acf.tools.import');

    // Dynamic Custom Post Type Content CRUD
    Route::prefix('/cpt/{postType}')->name('cpt.')->group(function () {
        Route::get('/', [\App\Http\Controllers\Admin\CustomPostController::class, 'index'])->name('index');
        Route::get('/create', [\App\Http\Controllers\Admin\CustomPostController::class, 'create'])->name('create');
        Route::post('/', [\App\Http\Controllers\Admin\CustomPostController::class, 'store'])->name('store');
        Route::get('/{id}/edit', [\App\Http\Controllers\Admin\CustomPostController::class, 'edit'])->whereNumber('id')->name('edit');
        Route::put('/{id}', [\App\Http\Controllers\Admin\CustomPostController::class, 'update'])->whereNumber('id')->name('update');
        Route::delete('/{id}', [\App\Http\Controllers\Admin\CustomPostController::class, 'destroy'])->whereNumber('id')->name('destroy');
        Route::post('/{id}/restore', [\App\Http\Controllers\Admin\CustomPostController::class, 'restore'])->whereNumber('id')->name('restore');
        Route::delete('/{id}/force-delete', [\App\Http\Controllers\Admin\CustomPostController::class, 'forceDelete'])->whereNumber('id')->name('force-delete');
        Route::patch('/{id}/quick-edit', [\App\Http\Controllers\Admin\CustomPostController::class, 'quickEdit'])->whereNumber('id')->name('quick-edit');
        Route::post('/bulk-action', [\App\Http\Controllers\Admin\CustomPostController::class, 'bulkAction'])->name('bulk-action');
        Route::post('/empty-trash', [\App\Http\Controllers\Admin\CustomPostController::class, 'emptyTrash'])->name('empty-trash');

        Route::get('/tax/{taxonomy}', [\App\Http\Controllers\Admin\CustomPostController::class, 'taxonomyIndex'])->name('taxonomy');
        Route::post('/tax/{taxonomy}', [\App\Http\Controllers\Admin\CustomPostController::class, 'taxonomyStore'])->name('taxonomy.store');
        Route::post('/tax/{taxonomy}/{id}/make-default', [\App\Http\Controllers\Admin\CustomPostController::class, 'taxonomyMakeDefault'])->name('taxonomy.make-default');
        Route::post('/tax/{taxonomy}/{id}/restore', [\App\Http\Controllers\Admin\CustomPostController::class, 'taxonomyRestore'])->name('taxonomy.restore');
        Route::delete('/tax/{taxonomy}/{id}/force-delete', [\App\Http\Controllers\Admin\CustomPostController::class, 'taxonomyForceDelete'])->name('taxonomy.force-delete');
        Route::put('/tax/{taxonomy}/{term}', [\App\Http\Controllers\Admin\CustomPostController::class, 'taxonomyUpdate'])->name('taxonomy.update');
        Route::delete('/tax/{taxonomy}/{term}', [\App\Http\Controllers\Admin\CustomPostController::class, 'taxonomyDestroy'])->name('taxonomy.destroy');
    });

    // ACF Custom Fields (Superadmin only)
    Route::get('/acf-link-search', [AcfController::class, 'linkSearch'])->name('acf.link-search');
    Route::post('/acf/bulk-action', [AcfController::class, 'bulkAction'])->name('acf.bulk-action');
    Route::post('/acf/{acf}/duplicate', [AcfController::class, 'duplicate'])->name('acf.duplicate');
    Route::post('/acf/{acf}/move-field', [AcfController::class, 'moveField'])->name('acf.move-field');
    Route::post('/acf/{id}/restore', [AcfController::class, 'restore'])->name('acf.restore');
    Route::delete('/acf/{id}/force-delete', [AcfController::class, 'forceDelete'])->name('acf.force-delete');
    Route::patch('/acf/{acf}/toggle', [AcfController::class, 'toggleStatus'])->name('acf.toggle');
    Route::resource('acf', AcfController::class);

    // ACF Global Options Pages
    Route::get('/options/pages/create', [OptionsController::class, 'createPage'])->name('options.pages.create');
    Route::post('/options/pages', [OptionsController::class, 'storePage'])->name('options.pages.store');
    Route::get('/options/pages/{optionsPage}/edit', [OptionsController::class, 'editPage'])->name('options.pages.edit');
    Route::put('/options/pages/{optionsPage}', [OptionsController::class, 'updatePage'])->name('options.pages.update');
    Route::delete('/options/pages/{optionsPage}', [OptionsController::class, 'destroyPage'])->name('options.pages.destroy');
    Route::get('/options/{slug?}', [OptionsController::class, 'index'])->name('options.index');
    Route::post('/options/{slug?}', [OptionsController::class, 'update'])->name('options.update');

    // FAQs
    Route::post('/faqs/categories/{id}/make-default', [FaqController::class, 'makeDefaultCategory'])->name('faqs.categories.make-default');
    Route::post('/faqs/categories/{id}/duplicate', [FaqController::class, 'duplicateCategory'])->name('faqs.categories.duplicate');
    Route::post('/faqs/categories/{id}/restore', [FaqController::class, 'restoreCategory'])->name('faqs.categories.restore');
    Route::delete('/faqs/categories/{id}/force-delete', [FaqController::class, 'forceDeleteCategory'])->name('faqs.categories.force-delete');
    Route::get('/faqs/categories', [FaqController::class, 'categories'])->name('faqs.categories');
    Route::post('/faqs/categories', [FaqController::class, 'storeCategory'])->name('faqs.categories.store');
    Route::delete('/faqs/categories/{id}', [FaqController::class, 'destroyCategory'])->name('faqs.categories.destroy');
    Route::post('/faqs/{id}/restore', [FaqController::class, 'restore'])->name('faqs.restore');
    Route::delete('/faqs/{id}/force-delete', [FaqController::class, 'forceDelete'])->name('faqs.force-delete');
    Route::post('/faqs/empty-trash', [FaqController::class, 'emptyTrash'])->name('faqs.empty-trash');
    Route::resource('faqs', FaqController::class)->except('show');

    // Unified Content Actions
    Route::patch('/content/{module}/{id}/quick-edit', [SectionPostController::class, 'quickEdit'])
        ->whereIn('module', ['pages', 'services', 'faqs', 'banners', 'testimonials', 'blog'])->whereNumber('id')->name('content.quick-edit');
    Route::post('/content/{module}/{id}/duplicate', [SectionPostController::class, 'duplicate'])
        ->whereIn('module', ['pages', 'services', 'faqs', 'banners', 'testimonials', 'blog'])->whereNumber('id')->name('content.duplicate');
    Route::post('/content/{module}/bulk-action', [SectionPostController::class, 'bulkAction'])
        ->whereIn('module', ['pages', 'services', 'faqs', 'banners', 'testimonials', 'blog'])->name('content.bulk-action');
    Route::post('/content/{module}/reorder', [SectionPostController::class, 'reorder'])
        ->where('module', 'pages|services|faqs|banners|testimonials|blog|blog_categories|blog_tags|service_categories|faq_categories|cpt_[a-z0-9_-]+')->name('content.reorder');
    Route::patch('/content/{module}/{id}/toggle-trending', [SectionPostController::class, 'toggleTrending'])
        ->whereIn('module', ['services', 'faqs', 'testimonials', 'blog'])->whereNumber('id')->name('content.toggle-trending');

    // Taxonomy Terms
    Route::get('/terms', [TermController::class, 'index'])->name('terms.index');
    Route::post('/terms', [TermController::class, 'store'])->name('terms.store');
    Route::get('/terms/{term}/edit', [TermController::class, 'edit'])->whereNumber('term')->name('terms.edit');
    Route::put('/terms/{term}', [TermController::class, 'update'])->whereNumber('term')->name('terms.update');
    Route::delete('/terms/{term}', [TermController::class, 'destroy'])->whereNumber('term')->name('terms.destroy');
    Route::get('/terms/{taxonomy}', [TermController::class, 'indexTaxonomy'])->name('terms.taxonomy');

    // Blog Categories & Tags
    Route::post('/blog/categories/{id}/make-default', [BlogCategoryController::class, 'makeDefault'])->name('blog.categories.make-default');
    Route::post('/blog/categories/{category}/duplicate', [BlogCategoryController::class, 'duplicate'])->name('blog.categories.duplicate');
    Route::post('/blog/categories/{id}/restore', [BlogCategoryController::class, 'restore'])->name('blog.categories.restore');
    Route::delete('/blog/categories/{id}/force-delete', [BlogCategoryController::class, 'forceDelete'])->name('blog.categories.force-delete');
    Route::get('/blog/categories', [BlogCategoryController::class, 'index'])->name('blog.categories');
    Route::post('/blog/categories', [BlogCategoryController::class, 'store'])->name('blog.categories.store');
    Route::get('/blog/categories/{category}/edit', [BlogCategoryController::class, 'edit'])->name('blog.categories.edit');
    Route::put('/blog/categories/{category}', [BlogCategoryController::class, 'update'])->name('blog.categories.update');
    Route::delete('/blog/categories/{category}', [BlogCategoryController::class, 'destroy'])->name('blog.categories.destroy');
    Route::post('/blog/categories/quick-create', [BlogCategoryController::class, 'quickCreate'])->name('blog.categories.quick-create');

    Route::post('/blog/tags/{id}/restore', [BlogTagController::class, 'restore'])->name('blog.tags.restore');
    Route::delete('/blog/tags/{id}/force-delete', [BlogTagController::class, 'forceDelete'])->name('blog.tags.force-delete');
    Route::get('/blog/tags', [BlogTagController::class, 'index'])->name('blog.tags');
    Route::post('/blog/tags', [BlogTagController::class, 'store'])->name('blog.tags.store');
    Route::get('/blog/tags/{tag}/edit', [BlogTagController::class, 'edit'])->name('blog.tags.edit');
    Route::put('/blog/tags/{tag}', [BlogTagController::class, 'update'])->name('blog.tags.update');
    Route::delete('/blog/tags/{tag}', [BlogTagController::class, 'destroy'])->name('blog.tags.destroy');
    Route::get('/blog/tags/popular', [BlogTagController::class, 'popular'])->name('blog.tags.popular');


    foreach (['banners', 'testimonials', 'blog'] as $module) {
        Route::patch("/{$module}/{id}/restore", [SectionPostController::class, 'restore'])->whereNumber('id')->name("{$module}.restore");
        Route::delete("/{$module}/{id}/force-delete", [SectionPostController::class, 'forceDelete'])->whereNumber('id')->name("{$module}.force-delete");
        Route::resource($module, SectionPostController::class)->parameters([$module => 'id'])->except('show');
    }

    Route::get('/settings', [SettingController::class, 'index'])->name('settings.index');
    Route::post('/settings', [SettingController::class, 'update'])->name('settings.update');
    Route::get('/settings/auth', [SettingController::class, 'authSettings'])->name('settings.auth');
    Route::post('/settings/auth', [SettingController::class, 'updateAuthSettings'])->name('settings.auth.update');
    Route::get('/settings/whatsapp', [SettingController::class, 'whatsappSettings'])->name('settings.whatsapp');
    Route::post('/settings/whatsapp', [SettingController::class, 'updateWhatsappSettings'])->name('settings.whatsapp.update');

    // 301 Redirects
    Route::get('/redirects', [RedirectController::class, 'index'])->name('redirects.index');
    Route::post('/redirects', [RedirectController::class, 'store'])->name('redirects.store');
    Route::put('/redirects/{redirect}', [RedirectController::class, 'update'])->name('redirects.update');
    Route::patch('/redirects/{redirect}/toggle', [RedirectController::class, 'toggleStatus'])->name('redirects.toggle');
    Route::post('/redirects/reorder', [RedirectController::class, 'reorder'])->name('redirects.reorder');
    Route::delete('/redirects/{redirect}', [RedirectController::class, 'destroy'])->name('redirects.destroy');

    // SMTP Configuration
    Route::get('/smtp-settings', [SmtpSettingsController::class, 'index'])->name('smtp.index');
    Route::post('/smtp-settings', [SmtpSettingsController::class, 'update'])->name('smtp.update');
    Route::post('/smtp-settings/turnstile', [SmtpSettingsController::class, 'updateTurnstile'])->name('smtp.turnstile.update');
    Route::post('/smtp-settings/test', [SmtpSettingsController::class, 'sendTest'])->name('smtp.test');

    // Module Management (Superadmin only)
    Route::get('/modules', [ModuleManagementController::class, 'index'])->name('modules.index');
    Route::get('/modules/website', [ModuleManagementController::class, 'websiteModules'])->name('modules.website');
    Route::post('/modules/website', [ModuleManagementController::class, 'updateWebsiteModules'])->name('modules.website.update');
    Route::get('/modules/{user}/edit', [ModuleManagementController::class, 'edit'])->name('modules.edit');
    Route::put('/modules/{user}', [ModuleManagementController::class, 'update'])->name('modules.update');
    Route::post('/modules/{user}/duplicate', [ModuleManagementController::class, 'duplicate'])->name('modules.duplicate');
    Route::delete('/modules/{user}', [ModuleManagementController::class, 'destroy'])->name('modules.destroy');

    // Media Library & File Manager
    Route::get('/media', [MediaController::class, 'index'])->name('media.index');
    Route::post('/media', [MediaController::class, 'store'])->name('media.store');
    Route::post('/media/import-image', \App\Http\Controllers\Admin\RemoteImageController::class)
        ->middleware('throttle:30,1')->name('media.import-image');
    Route::put('/media/{media}', [MediaController::class, 'update'])->name('media.update');
    Route::delete('/media/bulk', [MediaController::class, 'bulkDestroy'])->name('media.bulk-destroy');
    Route::patch('/media/bulk-restore', [MediaController::class, 'bulkRestore'])->name('media.bulk-restore');
    Route::delete('/media/bulk-force-delete', [MediaController::class, 'bulkForceDelete'])->name('media.bulk-force-delete');
    Route::delete('/media/{media}', [MediaController::class, 'destroy'])->name('media.destroy');
    Route::patch('/media/{id}/restore', [MediaController::class, 'restore'])->whereNumber('id')->name('media.restore');
    Route::get('/media/{media}/crop', [MediaController::class, 'crop'])->name('media.crop');
    Route::post('/media/{media}/crop', [MediaController::class, 'cropSave'])->name('media.crop-save');
    Route::post('/media/{media}/restore-original', [MediaController::class, 'restoreOriginal'])->name('media.restore-original');

    // Navigation Menus
    Route::get('/menus', [MenuController::class, 'index'])->name('menus.index');
    Route::post('/menus', [MenuController::class, 'store'])->name('menus.store');
    Route::put('/menus/{menu}', [MenuController::class, 'update'])->name('menus.update');
    Route::delete('/menus/{menu}', [MenuController::class, 'destroy'])->name('menus.destroy');
    Route::post('/menus/{menu}/items', [MenuController::class, 'addItem'])->name('menus.add-item');
    Route::delete('/menus/items/{item}', [MenuController::class, 'removeItem'])->name('menus.remove-item');

    // User Profile & Account Settings
    Route::get('/profile', [ProfileController::class, 'show'])->name('profile.show');
    Route::put('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::put('/profile/notifications', [ProfileController::class, 'updateNotifications'])->name('profile.notifications');
    Route::put('/profile/password', [ProfileController::class, 'updatePassword'])->name('profile.password');
    Route::post('/profile/appearance', [ProfileController::class, 'updateAppearance'])->name('profile.appearance');

    // Users
    Route::get('/users', [UserController::class, 'index'])->name('users.index');
    Route::post('/users/bulk-action', [UserController::class, 'bulkAction'])->name('users.bulk-action');
    Route::get('/users/create', [UserController::class, 'create'])->name('users.create');
    Route::post('/users', [UserController::class, 'store'])->name('users.store');
    Route::get('/users/{user}/edit', [UserController::class, 'edit'])->name('users.edit');
    Route::put('/users/{user}', [UserController::class, 'update'])->name('users.update');
});


