<?php

use App\Http\Controllers\Admin\ActivityLogController as AdminActivityLogController;
use App\Http\Controllers\Admin\AmperaController as AdminAmperaController;
use App\Http\Controllers\Admin\CategoryController as AdminCategoryController;
use App\Http\Controllers\Admin\CateringPackageController as AdminPackageController;
use App\Http\Controllers\Admin\CustomerController as AdminCustomerController;
use App\Http\Controllers\Admin\DailyMenuController as AdminDailyMenuController;
use App\Http\Controllers\Admin\DashboardController as AdminDashboardController;
use App\Http\Controllers\Admin\MenuController as AdminMenuController;
use App\Http\Controllers\Admin\OrderController as AdminOrderController;
use App\Http\Controllers\Admin\PaymentController as AdminPaymentController;
use App\Http\Controllers\Admin\PromotionController as AdminPromotionController;
use App\Http\Controllers\Admin\ReportController as AdminReportController;
use App\Http\Controllers\Admin\StaffController as AdminStaffController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\Cook\DashboardController as CookDashboardController;
use App\Http\Controllers\Customer\DashboardController as CustomerDashboardController;
use App\Http\Controllers\Delivery\DashboardController as DeliveryDashboardController;
use App\Http\Controllers\Employee\DashboardController as EmployeeDashboardController;
use App\Http\Controllers\Instansi\DashboardController as InstansiDashboardController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\Public\HomeController;
use App\Http\Controllers\Public\MenuController as PublicMenuController;
use App\Http\Controllers\Public\OrderController as PublicOrderController;
use App\Http\Controllers\Public\OrderTrackingController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Public Routes (Pelanggan & Tamu)
|--------------------------------------------------------------------------
*/
Route::get('/', [HomeController::class, 'index'])->name('home');
Route::get('/tentang-kami', [HomeController::class, 'about'])->name('about');
Route::get('/menu', [PublicMenuController::class, 'index'])->name('menu');
Route::get('/katering', [HomeController::class, 'catering'])->name('catering');
Route::get('/promo', [HomeController::class, 'promo'])->name('promo');
Route::get('/kontak', [HomeController::class, 'contact'])->name('contact');

// Pemesanan & Pembayaran (Otomatis diarahkan login jika belum punya akun)
Route::get('/pesan-katering', [PublicOrderController::class, 'showForm'])->name('order.form');
Route::post('/pesan-katering', [PublicOrderController::class, 'submitOrder'])->name('order.submit');
Route::get('/pesanan/{order_number}/pembayaran', [PublicOrderController::class, 'showPayment'])->name('order.payment');
Route::post('/pesanan/{order_number}/pembayaran', [PublicOrderController::class, 'submitPaymentProof'])->name('order.payment.submit');
Route::get('/pesanan/{order_number}', [PublicOrderController::class, 'summary'])->name('order.summary');

// Media Pembayaran & QRIS (Hanya pengguna login; bukti pembayaran dibatasi pemilik pesanan/staf manager)
Route::middleware('auth')->group(function () {
    Route::get('/qris-image/{qrisSetting}', [PublicOrderController::class, 'serveQrisImage'])->name('qris.image');
    Route::get('/pembayaran/{payment}/bukti', [PublicOrderController::class, 'servePaymentProof'])->name('payment.proof');
    Route::get('/pembayaran/{payment}/qris', [PublicOrderController::class, 'servePaymentQrisSnapshot'])->name('payment.qris-snapshot');
});

// Lacak Pesanan (Khusus pengguna login)
Route::get('/lacak-pesanan/{order_number?}', [OrderTrackingController::class, 'index'])->name('order.tracking');
Route::post('/lacak-pesanan/{order_number}/upload-pembayaran', [OrderTrackingController::class, 'uploadPayment'])->name('order.payment.upload');

/*
|--------------------------------------------------------------------------
| Authentication Routes
|--------------------------------------------------------------------------
*/
Route::get('/login', [LoginController::class, 'showLoginForm'])->name('login');
Route::post('/login', [LoginController::class, 'login']);
Route::post('/logout', [LoginController::class, 'logout'])->name('logout');

Route::get('/register', [RegisterController::class, 'showRegistrationForm'])->name('register');
Route::post('/register', [RegisterController::class, 'register']);

/*
|--------------------------------------------------------------------------
| Customer Protected Routes (Dashboard Pelanggan & Testimoni)
|--------------------------------------------------------------------------
*/
Route::prefix('customer')->as('customer.')->middleware(['auth', 'customer'])->group(function () {
    Route::get('/dashboard', [CustomerDashboardController::class, 'index'])->name('dashboard');
    Route::post('/profile', [CustomerDashboardController::class, 'updateProfile'])->name('profile.update');
    Route::post('/testimonial', [CustomerDashboardController::class, 'storeTestimonial'])->name('testimonial.store');
    Route::delete('/testimonial/{testimonial}', [CustomerDashboardController::class, 'destroyTestimonial'])->name('testimonial.destroy');
    Route::post('/orders/{order}/pay', [CustomerDashboardController::class, 'payOrder'])->name('order.pay');
    Route::post('/orders/{order}/request-cancellation', [CustomerDashboardController::class, 'requestCancellation'])->name('order.request-cancellation');
});

/*
|--------------------------------------------------------------------------
| Manager / Admin Protected Routes (Pemilik & Kasir)
|--------------------------------------------------------------------------
*/
Route::prefix('admin')->as('admin.')->middleware(['auth', 'admin'])->group(function () {
    // Dashboard Pemilik (Khusus Owner)
    Route::get('/dashboard', [AdminDashboardController::class, 'index'])
        ->middleware('owner')
        ->name('dashboard');

    // Modul Karyawan (Dashboard Operasional Karyawan — menggantikan POS Ampera)
    Route::get('/karyawan', [AdminAmperaController::class, 'index'])->name('karyawan.index');
    // Route::post('/ampera', [AdminAmperaController::class, 'store'])->name('ampera.store');
    // Route::get('/ampera/{order}/receipt', [AdminAmperaController::class, 'receipt'])->name('ampera.receipt');

    // Modul Pesanan (Bisa mengubah pesanan jika ada kesalahan)
    Route::get('/orders', [AdminOrderController::class, 'index'])->name('orders.index');
    Route::get('/orders/{order}', [AdminOrderController::class, 'show'])->name('orders.show');
    Route::get('/orders/{order}/edit', [AdminOrderController::class, 'edit'])->name('orders.edit');
    Route::put('/orders/{order}', [AdminOrderController::class, 'update'])->name('orders.update');
    Route::patch('/orders/{order}/status', [AdminOrderController::class, 'updateStatus'])->name('orders.status');
    Route::post('/orders/{order}/cancellation-review', [AdminOrderController::class, 'reviewCancellation'])->name('orders.cancellation.review');
    Route::get('/orders/{order}/invoice', [AdminOrderController::class, 'invoice'])->name('orders.invoice');

    // Modul Pembayaran & Pelunasan (Pemilik & Karyawan)
    Route::get('/payments', [AdminPaymentController::class, 'index'])->name('payments.index');
    Route::post('/payments/qris', [AdminPaymentController::class, 'updateQris'])->name('payments.qris.update');
    Route::patch('/payments/qris/toggle', [AdminPaymentController::class, 'toggleQris'])->name('payments.qris.toggle');
    Route::post('/payments/banks', [AdminPaymentController::class, 'storeBank'])->name('payments.banks.store');
    Route::put('/payments/banks/{bankAccount}', [AdminPaymentController::class, 'updateBank'])->name('payments.banks.update');
    Route::patch('/payments/banks/{bankAccount}/toggle', [AdminPaymentController::class, 'toggleBank'])->name('payments.banks.toggle');
    Route::delete('/payments/banks/{bankAccount}', [AdminPaymentController::class, 'destroyBank'])->name('payments.banks.destroy');
    Route::patch('/payments/cash/toggle', [AdminPaymentController::class, 'toggleCash'])->name('payments.cash.toggle');
    Route::get('/payments/{payment}', [AdminPaymentController::class, 'show'])->name('payments.show');
    Route::post('/payments/{payment}/verify', [AdminPaymentController::class, 'verify'])->name('payments.verify');

    // Modul Pelanggan
    Route::resource('customers', AdminCustomerController::class);

    // Modul Pengelolaan Master & Laporan (Khusus Owner & Admin; Cashier diblokir)
    Route::middleware('owner')->group(function () {
        Route::resource('categories', AdminCategoryController::class)->except(['show']);
        Route::resource('menus', AdminMenuController::class)->except(['show']);
        Route::resource('daily-menus', AdminDailyMenuController::class)->only(['index', 'store', 'destroy']);
        Route::resource('packages', AdminPackageController::class)->except(['show']);
        Route::resource('promotions', AdminPromotionController::class)->except(['show']);
        Route::get('/reports', [AdminReportController::class, 'index'])->name('reports.index');
    });
});

// Production Schedule Route (Owner, Admin, Cook) - di luar middleware 'admin' agar Cook tidak ditolak
Route::prefix('admin/production')->as('admin.production.')->middleware(['auth'])->group(function () {
    Route::get('/schedule', [\App\Http\Controllers\Production\DailyScheduleController::class, 'index'])->name('schedule');
});

// Staff Account Management Routes (Khusus Owner secara ketat; Admin, Cashier, Cook, Delivery, Instansi, Customer ditolak 403)
Route::prefix('admin/staff')->as('admin.staff.')->middleware(['auth', 'strict_owner'])->group(function () {
    Route::get('/', [AdminStaffController::class, 'index'])->name('index');
    Route::get('/create', [AdminStaffController::class, 'create'])->name('create');
    Route::post('/', [AdminStaffController::class, 'store'])->name('store');
    Route::get('/{staff}', [AdminStaffController::class, 'show'])->name('show');
    Route::get('/{staff}/edit', [AdminStaffController::class, 'edit'])->name('edit');
    Route::put('/{staff}', [AdminStaffController::class, 'update'])->name('update');
    Route::patch('/{staff}/toggle-status', [AdminStaffController::class, 'toggleStatus'])->name('toggle-status');
    Route::patch('/{staff}/reset-password', [AdminStaffController::class, 'resetPassword'])->name('reset-password');
});

// Activity Monitoring Routes (Khusus Owner secara ketat & bersifat append-only / read-only)
Route::prefix('admin/activity-logs')->as('admin.activity-logs.')->middleware(['auth', 'strict_owner'])->group(function () {
    Route::get('/', [AdminActivityLogController::class, 'index'])->name('index');
    Route::get('/{activityLog}', [AdminActivityLogController::class, 'show'])->name('show');
});

/*
|--------------------------------------------------------------------------
| Employee / Karyawan Protected Routes (Gabungan Kasir, Cook, Delivery)
|--------------------------------------------------------------------------
*/
Route::prefix('employee')->as('employee.')->middleware(['auth', 'employee'])->group(function () {
    Route::get('/dashboard', [EmployeeDashboardController::class, 'index'])->name('dashboard');
    Route::patch('/orders/{order}/status', [EmployeeDashboardController::class, 'updateStatus'])->name('orders.status');
});

/*
|--------------------------------------------------------------------------
| Legacy Cook & Delivery Routes (Redirect ke Panel Karyawan Terpadu)
|--------------------------------------------------------------------------
*/
Route::prefix('cook')->as('cook.')->middleware(['auth', 'employee'])->group(function () {
    Route::get('/dashboard', fn () => redirect()->route('employee.dashboard', [], 302)->withFragment('bagian-produksi'))->name('dashboard');
    Route::patch('/orders/{order}/status', [CookDashboardController::class, 'updateStatus'])->name('orders.status');
});

Route::prefix('delivery')->as('delivery.')->middleware(['auth', 'employee'])->group(function () {
    Route::get('/dashboard', fn () => redirect()->route('employee.dashboard', [], 302)->withFragment('bagian-pengantaran'))->name('dashboard');
    Route::patch('/orders/{order}/status', [DeliveryDashboardController::class, 'updateStatus'])->name('orders.status');
});

/*
|--------------------------------------------------------------------------
| Legacy Instansi Route (Redirect ke Dashboard Pelanggan)
|--------------------------------------------------------------------------
*/
Route::prefix('instansi')->as('instansi.')->middleware(['auth', 'customer'])->group(function () {
    Route::get('/dashboard', fn () => redirect()->route('customer.dashboard'))->name('dashboard');
    Route::post('/orders/{order}/request-change', [InstansiDashboardController::class, 'requestChange'])->name('orders.request-change');
});

/*
|--------------------------------------------------------------------------
| Notification Routes (Authenticated Users Only - Scoped to Auth::user())
|--------------------------------------------------------------------------
*/
Route::middleware(['auth'])->prefix('notifications')->as('notifications.')->group(function () {
    Route::get('/', [NotificationController::class, 'index'])->name('index');
    Route::post('/read-all', [NotificationController::class, 'markAllAsRead'])->name('read-all');
    Route::post('/{id}/read', [NotificationController::class, 'markAsRead'])->name('read');
    Route::get('/{id}/open', [NotificationController::class, 'open'])->name('open');
});
