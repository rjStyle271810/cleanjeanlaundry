<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\FrontendController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Public Frontend Routes
|--------------------------------------------------------------------------
*/
Route::get('/', [\App\Http\Controllers\CleanJeanController::class, 'show'])->name('home');
Route::get('/about', [\App\Http\Controllers\CleanJeanController::class, 'show'])->defaults('slug', 'about-us')->name('about');
Route::get('/services/accommodation-support', [FrontendController::class, 'accommodation'])->name('services.accommodation');
Route::get('/services/cleaning', [FrontendController::class, 'cleaning'])->name('services.cleaning');
Route::get('/our-approach', [FrontendController::class, 'approach'])->name('approach');
Route::get('/faqs', [\App\Http\Controllers\CleanJeanController::class, 'show'])->defaults('slug', 'faq')->name('faqs');
Route::get('/contact', [\App\Http\Controllers\CleanJeanController::class, 'show'])->defaults('slug', 'contact-us')->name('contact');
Route::get('/privacy', [\App\Http\Controllers\CleanJeanController::class, 'show'])->defaults('slug', 'privacy-policy')->name('privacy');
Route::get('/thank-you', [\App\Http\Controllers\CleanJeanController::class, 'thankYou'])->name('thank-you');

Route::post('/contact', [FrontendController::class, 'submitEnquiry'])->middleware('throttle:8,1')->name('enquiries.submit');
Route::post('/api/enquiries', [FrontendController::class, 'submitEnquiry'])->middleware('throttle:8,1')->name('api.enquiries.submit');

/*
|--------------------------------------------------------------------------
| Authentication Routes
|--------------------------------------------------------------------------
*/
$adminLoginPath = 'manage';
try {
    $configuredLoginPath = trim((string) \App\Models\Setting::get('admin_login_path', 'manage'), '/');
    if ($configuredLoginPath !== '' && preg_match('/^[a-z0-9-]+(?:\/[a-z0-9-]+)*$/', $configuredLoginPath)) {
        $adminLoginPath = $configuredLoginPath;
    }
} catch (\Throwable $e) {
    // Fallback to default during fresh installs/migrations
}

$adminAuthBase = $adminLoginPath === 'admin/login' ? 'admin' : $adminLoginPath;
Route::get('/admin/forgott-password', fn () => redirect()->route('password.request'));
Route::get('/login', fn () => redirect()->route('login'));
Route::get('/register', fn () => redirect()->route('register'));
Route::get('/forgot-password', fn () => redirect()->route('password.request'));
if ($adminLoginPath !== 'admin/login') {
    Route::get('/admin/login', fn () => redirect()->route('login'));
    Route::post('/admin/login', [AuthController::class, 'login'])->middleware('throttle:8,1');
    if ($adminAuthBase !== 'admin') Route::get('/admin/register', fn () => redirect()->route('register'));
    if ($adminAuthBase !== 'admin') Route::get('/admin/forgot-password', fn () => redirect()->route('password.request'));
}

Route::get("/{$adminLoginPath}", [AuthController::class, 'showLogin'])->name('login');
Route::post("/{$adminLoginPath}", [AuthController::class, 'login'])->middleware('throttle:8,1')->name('login.submit');

Route::get("/{$adminAuthBase}/register", [AuthController::class, 'showRegister'])->name('register');
Route::post("/{$adminAuthBase}/register", [AuthController::class, 'register'])->middleware('throttle:5,1')->name('register.submit');

Route::get("/{$adminAuthBase}/forgot-password", [AuthController::class, 'showForgotPassword'])->name('password.request');
Route::post("/{$adminAuthBase}/forgot-password", [AuthController::class, 'forgotPassword'])->middleware('throttle:6,1')->name('password.email');

Route::get("/{$adminLoginPath}/verify-code", [AuthController::class, 'showVerifyCode'])->name('password.verify');
Route::post("/{$adminLoginPath}/verify-code", [AuthController::class, 'verifyCode'])->middleware('throttle:10,1')->name('password.verify.submit');
Route::post("/{$adminLoginPath}/verify-code/resend", [AuthController::class, 'resendCode'])->middleware('throttle:5,1')->name('password.verify.resend');

Route::get("/{$adminLoginPath}/reset-password", [AuthController::class, 'showResetPassword'])->name('password.reset');
Route::post("/{$adminLoginPath}/reset-password", [AuthController::class, 'resetPassword'])->middleware('throttle:6,1')->name('password.reset.submit');

Route::post("/{$adminLoginPath}/logout", [AuthController::class, 'logout'])->name('logout');

/*
|--------------------------------------------------------------------------
| Admin Panel Routes (Loaded from routes/admin.php)
|--------------------------------------------------------------------------
*/
require __DIR__.'/admin.php';

$blogBase = \App\Support\ContentPermalink::baseSlug('blog');
$servicesBase = \App\Support\ContentPermalink::baseSlug('services');

Route::get("/{$blogBase}", [\App\Http\Controllers\CleanJeanController::class, 'show'])->defaults('slug', 'blog')->name('blog.index');
Route::get('/blog/page/{page}', fn (int $page) => redirect()->route('blog.index', ['page' => $page], 301))->whereNumber('page');
Route::get("/{$blogBase}/{path}", [\App\Http\Controllers\CleanJeanController::class, 'blogEntry'])->where('path', '[a-z0-9-]+(?:/[a-z0-9-]+)*')->name('blog.show');
Route::get("/{$servicesBase}", [\App\Http\Controllers\CleanJeanController::class, 'show'])->defaults('slug', 'services')->name('services.index');
Route::get("/{$servicesBase}/{path}", [\App\Http\Controllers\CleanJeanController::class, 'serviceEntry'])->where('path', '[a-z0-9-]+(?:/[a-z0-9-]+)*')->name('services.show');

Route::post('/forms/{form}', [\App\Http\Controllers\CleanJeanController::class, 'submit'])->middleware('throttle:8,1')->name('clean-jean.form');
Route::get('/service/{slug}', [\App\Http\Controllers\CleanJeanController::class, 'service'])->name('clean-jean.service');
Route::get('/category/{kind}/{slug}', [\App\Http\Controllers\CleanJeanController::class, 'category'])->whereIn('kind', ['services', 'blog'])->name('clean-jean.category');
Route::get('/custom-category/{type}/{taxonomy}/{slug}', [\App\Http\Controllers\CleanJeanController::class, 'customCategory'])->name('clean-jean.custom-category');
Route::get('/content/{type}/{slug}', [\App\Http\Controllers\CleanJeanController::class, 'customEntry'])->name('clean-jean.custom-entry');
Route::get('/{slug}', [\App\Http\Controllers\CleanJeanController::class, 'show'])->where('slug', '[a-z0-9][a-z0-9-]*')->name('pages.show');
Route::get('/{base}/{p1}/{p2?}/{p3?}', [FrontendController::class, 'customPostShow'])
    ->where(['base' => '[a-z0-9][a-z0-9-]*', 'p1' => '[a-z0-9][a-z0-9-]*', 'p2' => '[a-z0-9][a-z0-9-]*', 'p3' => '[a-z0-9][a-z0-9-]*'])
    ->name('cpt.show');






