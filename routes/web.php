<?php

use App\Http\Controllers\Admin\AdminDashboardController;
use App\Http\Controllers\Admin\AdminHistoryController;
use App\Http\Controllers\Admin\AdminLoginController;
use App\Http\Controllers\Admin\AdminProductApprovalController;
use App\Http\Controllers\Admin\AdminSellerVerificationController;
use App\Http\Controllers\Admin\AdminUserController;
use App\Http\Controllers\Admin\AdminWithdrawalController;
use App\Http\Controllers\Admin\VoucherController;
use App\Http\Controllers\AssistantController;
use App\Http\Controllers\ChatController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\MidtransWebhookController;
use App\Http\Controllers\Pembeli\BecomeSellerController;
use App\Http\Controllers\Pembeli\CheckoutController;
use App\Http\Controllers\Pembeli\PriceOfferController as BuyerPriceOfferController;
use App\Http\Controllers\Pembeli\SellerRatingController;
use App\Http\Controllers\Pembeli\UserAddressController;
use App\Http\Controllers\Penjual\PriceOfferController as SellerPriceOfferController;
use App\Http\Controllers\Penjual\ProductController;
use App\Http\Controllers\Penjual\SellerDashboardController;
use App\Http\Controllers\Penjual\SellerOrderController;
use App\Http\Controllers\Penjual\SellerProfileController;
use App\Http\Controllers\Penjual\SellerVerificationController;
use App\Http\Controllers\Penjual\SellerWalletController;
use App\Http\Controllers\ProfileController;
use App\Models\User;
use Illuminate\Foundation\Auth\EmailVerificationRequest;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Route;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;

// ===================== PUBLIK (tanpa login) =====================
Route::get('/', [HomeController::class, 'landing'])->name('landing');
Route::get('/landing', [HomeController::class, 'landing']);
Route::get('/assistant', [AssistantController::class, 'index'])->name('assistant.index');
Route::post('/assistant/respond', [AssistantController::class, 'respond'])
    ->middleware('throttle:assistant')
    ->name('assistant.respond');
Route::view('/pilih-lokasi', 'lokasi.pilih');
Route::view('/notifikasi', 'notifications.index')->name('notifications.index');
Route::post('/webhooks/midtrans', MidtransWebhookController::class)
    ->withoutMiddleware(PreventRequestForgery::class)
    ->name('midtrans.webhook');

Route::middleware('auth')->group(function () {
    Route::get('/marketplace', [HomeController::class, 'index'])->name('home');
    Route::get('/produk/{product}', [HomeController::class, 'show'])->name('produk.show');
});

Route::view('/keranjang', 'cart.index')
    ->middleware(['auth', 'role:pembeli,penjual'])
    ->name('cart.index');

Route::middleware(['auth', 'role:pembeli,penjual'])->prefix('pesan')->name('chats.')->group(function () {
    Route::get('/', [ChatController::class, 'index'])->name('index');
    Route::get('/{conversation}', [ChatController::class, 'show'])->name('show');
    Route::post('/{conversation}', [ChatController::class, 'store'])->name('store');
    Route::post('/{conversation}/hide', [ChatController::class, 'hide'])->name('hide');
    Route::post('/{conversation}/unhide', [ChatController::class, 'unhide'])->name('unhide');
    Route::post('/{conversation}/block', [ChatController::class, 'block'])->name('block');
    Route::post('/{conversation}/unblock', [ChatController::class, 'unblock'])->name('unblock');
});

Route::middleware('auth')->group(function () {
    Route::get('/profil', [ProfileController::class, 'show'])->name('profile');
    Route::put('/profil/foto', [ProfileController::class, 'updatePhoto'])->name('profile.photo.update');
    Route::put('/profil/pengaturan', [ProfileController::class, 'updateSettings'])->name('profile.settings.update');
});

Route::middleware(['auth', 'role:pembeli,penjual'])->post('/pesan/produk/{product}', [ChatController::class, 'start'])
    ->name('chats.start');

// Setelah login, arahkan tiap role ke dashboard masing-masing
Route::get('/dashboard', function (Request $request) {
    $user = $request->user();

    abort_unless($user instanceof User, 401);

    return match ($user->role) {
        'admin' => redirect()->route('admin.dashboard'),
        'penjual' => redirect()->route('penjual.dashboard'),
        default => redirect()->route('home'),
    };
})->middleware(['auth', 'verified'])->name('dashboard');

// ===================== PEMBELI =====================
Route::middleware(['auth', 'role:pembeli,penjual'])
    ->prefix('pembeli')->name('pembeli.')->group(function () {
        Route::get('/checkout/{product}', [CheckoutController::class, 'create'])->name('checkout');
    });

Route::middleware(['auth', 'verified', 'role:pembeli,penjual'])
    ->prefix('pembeli')->name('pembeli.')->group(function () {

        Route::post('/checkout/{product}', [CheckoutController::class, 'store'])->name('checkout.store');
        Route::post('/checkout/{product}/alamat', [UserAddressController::class, 'store'])->name('alamat.store');
        Route::put('/checkout/{product}/alamat/{address}', [UserAddressController::class, 'update'])->name('alamat.update');
        Route::delete('/checkout/{product}/alamat/{address}', [UserAddressController::class, 'destroy'])->name('alamat.destroy');
        Route::patch('/checkout/{product}/alamat/{address}/default', [UserAddressController::class, 'setDefault'])->name('alamat.default');
        Route::get('/pesanan', [CheckoutController::class, 'index'])->name('pesanan');
        Route::post('/pesanan/{order}/rating-toko', [SellerRatingController::class, 'store'])->name('seller-ratings.store');
        Route::get('/penawaran', [BuyerPriceOfferController::class, 'index'])->name('penawaran');
        Route::post('/produk/{product}/penawaran', [BuyerPriceOfferController::class, 'store'])->name('penawaran.store');
        Route::post('/penawaran/{offer}/batal', [BuyerPriceOfferController::class, 'cancel'])->name('penawaran.cancel');
        Route::get('/pesanan/{order}/bayar', [CheckoutController::class, 'pay'])->name('bayar');
        Route::post('/pesanan/{order}/batal', [CheckoutController::class, 'cancel'])->name('batal');
        Route::post('/pesanan/{order}/diterima', [CheckoutController::class, 'confirm'])->name('diterima');
    });

Route::middleware(['auth', 'role:pembeli'])
    ->prefix('pembeli')->name('pembeli.')->group(function () {
        Route::get('/jadi-penjual', [BecomeSellerController::class, 'create'])->name('jadipenjual');
        Route::post('/jadi-penjual', [BecomeSellerController::class, 'store'])->name('jadipenjual.store');
    });

// ===================== PENJUAL =====================
Route::middleware(['auth', 'verified', 'role:penjual'])
    ->prefix('penjual')->name('penjual.')->group(function () {

        Route::get('/dashboard', [SellerDashboardController::class, 'index'])->name('dashboard');
        Route::get('/profil-toko', [SellerProfileController::class, 'edit'])->name('profile.edit');
        Route::put('/profil-toko', [SellerProfileController::class, 'update'])->name('profile.update');
        Route::post('/verifikasi-identitas', [SellerVerificationController::class, 'store'])->name('verification.store');
        Route::resource('products', ProductController::class)->except(['show']);
        Route::post('/products/{product}/stok', [ProductController::class, 'addStock'])->name('products.stok');
        Route::get('/pesanan', [SellerOrderController::class, 'index'])->name('pesanan');
        Route::get('/penawaran', [SellerPriceOfferController::class, 'index'])->name('penawaran');
        Route::post('/penawaran/{offer}/respon', [SellerPriceOfferController::class, 'respond'])->name('penawaran.respon');
        Route::post('/pesanan/{order}/resi', [SellerOrderController::class, 'inputResi'])->name('pesanan.resi');
        Route::get('/dompet', [SellerWalletController::class, 'index'])->name('dompet');
        Route::post('/dompet/withdraw', [SellerWalletController::class, 'withdraw'])->name('dompet.withdraw');
    });

// ===================== ADMIN =====================
Route::middleware('guest')->prefix('admin')->name('admin.')->group(function () {
    Route::get('/login', [AdminLoginController::class, 'create'])->name('login');
    Route::post('/login', [AdminLoginController::class, 'store'])
        ->middleware('throttle:login')
        ->name('login.store');
    Route::get('/setup', [AdminLoginController::class, 'setup'])->name('setup');
    Route::post('/setup', [AdminLoginController::class, 'bootstrap'])->name('setup.store');
});

Route::middleware(['auth', 'role:admin'])
    ->prefix('admin')->name('admin.')->group(function () {

        Route::get('/dashboard', [AdminDashboardController::class, 'index'])->name('dashboard');
        Route::get('/verifikasi-penjual', [AdminSellerVerificationController::class, 'index'])->name('seller-verifications.index');
        Route::get('/verifikasi-penjual/{profile}/{document}', [AdminSellerVerificationController::class, 'document'])->name('seller-verifications.document');
        Route::post('/verifikasi-penjual/{profile}', [AdminSellerVerificationController::class, 'review'])->name('seller-verifications.review');
        Route::get('/persetujuan-produk', [AdminProductApprovalController::class, 'index'])->name('product-approvals.index');
        Route::post('/produk/{product}/persetujuan', [AdminProductApprovalController::class, 'review'])->name('product-approvals.review');
        Route::get('/stok', [AdminDashboardController::class, 'stok'])->name('stok');
        Route::get('/users', [AdminUserController::class, 'index'])->name('users');
        Route::post('/users/{user}/status', [AdminUserController::class, 'toggleStatus'])->name('users.status');
        Route::post('/users/{user}/note', [AdminUserController::class, 'saveNote'])->name('users.note');
        Route::get('/riwayat', [AdminHistoryController::class, 'index'])->name('history');
        Route::get('/withdrawals', [AdminWithdrawalController::class, 'index'])->name('withdrawals');
        Route::post('/withdrawals/{withdrawal}/approve', [AdminWithdrawalController::class, 'approve'])->name('withdrawals.approve');
        Route::post('/withdrawals/{withdrawal}/reject', [AdminWithdrawalController::class, 'reject'])->name('withdrawals.reject');
        Route::get('/vouchers', [VoucherController::class, 'index'])->name('vouchers.index');
        Route::post('/vouchers', [VoucherController::class, 'store'])->name('vouchers.store');
        Route::put('/vouchers/{voucher}', [VoucherController::class, 'update'])->name('vouchers.update');
        Route::delete('/vouchers/{voucher}', [VoucherController::class, 'destroy'])->name('vouchers.destroy');
    });

// Verifikasi email wajib sebelum fitur transaksi/dashboard dapat digunakan.
Route::middleware('auth')->group(function () {
    Route::get('/email/verify', function () {
        return view('auth.verify-email');
    })->name('verification.notice');

    Route::get('/email/verify/{id}/{hash}', function (EmailVerificationRequest $request) {
        $request->fulfill();

        return redirect()->route('profile')->with('success', 'Email berhasil diverifikasi.');
    })->middleware(['signed', 'throttle:6,1'])->name('verification.verify');

    Route::post('/email/verification-notification', function (Request $request) {
        if ($request->user()->hasVerifiedEmail()) {
            return redirect()->route('profile');
        }

        if (in_array(config('mail.default'), ['log', 'array'], true)) {
            return back()->with('error', 'Email belum dikonfigurasi untuk dikirim. Atur SMTP Gmail di file .env terlebih dahulu.');
        }

        try {
            $request->user()->sendEmailVerificationNotification();
        } catch (TransportExceptionInterface $exception) {
            Log::error('Email verification notification could not be delivered.', [
                'user_id' => $request->user()->id,
                'exception' => $exception::class,
            ]);

            return back()->with('error', 'Email verifikasi gagal dikirim. Periksa alamat Gmail dan App Password SMTP di file .env.');
        }

        return back()->with('status', 'Tautan verifikasi baru sudah dikirim.');
    })->middleware('throttle:6,1')->name('verification.send');
});

require __DIR__.'/auth.php';
