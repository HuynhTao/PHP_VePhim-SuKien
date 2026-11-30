<?php

use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\DiaDiemController;
use App\Http\Controllers\Admin\DonHangController;
use App\Http\Controllers\Admin\GheNgoiController;
use App\Http\Controllers\Admin\PhimSuKienController;
use App\Http\Controllers\Admin\PhongChieuController;
use App\Http\Controllers\Admin\SuatController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\DatVeController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\LichSuDatVeController;
use App\Http\Controllers\NoiDungController;
use Illuminate\Support\Facades\Route;

Route::get('/', HomeController::class)->name('home');

// ===== M2 – Trang chi tiết phim/sự kiện & tìm kiếm nhanh AJAX =====
Route::get('/noi-dung/{noiDung}', [NoiDungController::class, 'show'])->name('noi-dung.show');
Route::get('/tim-kiem-nhanh', [NoiDungController::class, 'quickSearch'])->name('noi-dung.search');

Route::middleware('guest')->group(function () {
    Route::get('/dang-ky', [AuthController::class, 'register'])->name('register');
    Route::post('/dang-ky', [AuthController::class, 'store'])->middleware('throttle:6,1')->name('register.store');
    Route::get('/dang-nhap', [AuthController::class, 'login'])->name('login');
    Route::post('/dang-nhap', [AuthController::class, 'authenticate'])->middleware('throttle:6,1')->name('login.store');
});

Route::post('/dang-xuat', [AuthController::class, 'logout'])->middleware('auth')->name('logout');

// ===== M4 – Đặt vé =====
Route::get('/dat-ve', [DatVeController::class, 'index'])->name('datve.index');
Route::prefix('dat-ve')->name('datve.')->group(function () {
    Route::get('suat/{suat}', [DatVeController::class, 'chonGhe'])->name('chon-ghe');
    Route::get('suat/{suat}/trang-thai', [DatVeController::class, 'trangThai'])->name('trang-thai');

    Route::middleware(['auth', 'role:admin,user'])->group(function () {
        Route::post('suat/{suat}/giu-ghe', [DatVeController::class, 'giuGhe'])->middleware('throttle:20,1')->name('giu-ghe');
        Route::get('don-hang/{donHang}/thanh-toan', [DatVeController::class, 'thanhToan'])->name('thanh-toan');
        Route::post('don-hang/{donHang}/thanh-toan', [DatVeController::class, 'xacNhan'])->name('thanh-toan.xac-nhan');
        Route::get('don-hang/{donHang}/kiem-tra-thanh-toan', [DatVeController::class, 'kiemTraThanhToan'])->name('kiem-tra-thanh-toan');
        Route::post('don-hang/{donHang}/huy', [DatVeController::class, 'huy'])->name('huy');
        Route::get('don-hang/{donHang}/thanh-cong', [DatVeController::class, 'thanhCong'])->name('thanh-cong');
    });
});

// Webhook nhận thông báo thanh toán tự động (SePay / Casso / MoMo Notification Forwarder)
Route::post('/webhook/thanh-toan', [DatVeController::class, 'webhookThanhToan'])->name('webhook.thanh-toan');

// ===== M1 – Hồ sơ cá nhân & Đổi mật khẩu =====
Route::middleware(['auth', 'role:admin,user'])->group(function () {
    Route::get('/tai-khoan', [AuthController::class, 'account'])->name('account');
    Route::put('/tai-khoan', [AuthController::class, 'updateProfile'])->name('account.update');
    Route::put('/tai-khoan/mat-khau', [AuthController::class, 'updatePassword'])->name('account.password');

    // ===== M5 – Lịch sử đặt vé & Hủy vé của User =====
    Route::get('/lich-su-dat-ve', [LichSuDatVeController::class, 'index'])->name('orders.index');
    Route::get('/lich-su-dat-ve/{donHang}', [LichSuDatVeController::class, 'show'])->name('orders.show');
    Route::post('/lich-su-dat-ve/{donHang}/huy', [LichSuDatVeController::class, 'cancel'])->name('orders.cancel');
});

// ===== Khu vực Quản trị (Admin: M1 + M2 + M3 + M5) =====
Route::prefix('quan-tri')->name('admin.')->middleware(['auth', 'role:admin'])->group(function () {
    Route::redirect('/', '/quan-tri/dashboard');

    // M1: Quản lý tài khoản
    Route::resource('nguoi-dung', UserController::class)->parameters(['nguoi-dung' => 'user'])->names('users');

    // M2: Quản lý phim / sự kiện
    Route::resource('phim-su-kien', PhimSuKienController::class)
        ->parameters(['phim-su-kien' => 'noiDung'])
        ->names('noidung')
        ->except(['show']);

    // M3: Quản lý rạp, bản đồ, phòng chiếu, ghế, suất chiếu
    Route::resource('dia-diem', DiaDiemController::class)
        ->parameters(['dia-diem' => 'diaDiem'])
        ->except(['show']);
    Route::get('dia-diem/{diaDiem}/ban-do', [DiaDiemController::class, 'map'])->name('dia-diem.map');
    Route::resource('phong-chieu', PhongChieuController::class)->parameters(['phong-chieu' => 'phongChieu']);
    Route::post('phong-chieu/{phongChieu}/sinh-ghe', [GheNgoiController::class, 'generate'])->name('ghe.generate');
    Route::post('phong-chieu/{phongChieu}/ghe', [GheNgoiController::class, 'store'])->name('ghe.store');
    Route::put('phong-chieu/{phongChieu}/ghe/{gheNgoi}', [GheNgoiController::class, 'update'])->name('ghe.update');
    Route::delete('phong-chieu/{phongChieu}/ghe/{gheNgoi}', [GheNgoiController::class, 'destroy'])->name('ghe.destroy');
    Route::resource('suat', SuatController::class);

    // M5 & M4: Quản lý đơn đặt vé, Dashboard & Thống kê đặt vé
    Route::get('don-hang', [DonHangController::class, 'index'])->name('orders.index');
    Route::get('don-hang/{donHang}', [DonHangController::class, 'show'])->name('orders.show');
    Route::patch('don-hang/{donHang}/trang-thai', [DonHangController::class, 'updateStatus'])->name('orders.status');
    Route::get('dashboard', DashboardController::class)->name('dashboard');
    Route::get('thong-ke', \App\Http\Controllers\Admin\ThongKeController::class)->name('thong-ke');
});
