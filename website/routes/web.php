<?php

use App\Http\Controllers\ArticleController;
use App\Http\Controllers\BookController;
use App\Http\Controllers\CartController;
use App\Http\Controllers\CheckoutController;
use App\Http\Controllers\EventController;
use App\Http\Controllers\NewsletterController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\PaymentSimulatorController;
use App\Http\Controllers\ReceiptController;
use App\Http\Controllers\RegistrationController;
use App\Http\Controllers\SecurePayController;
use Illuminate\Support\Facades\Route;

Route::get('/', [BookController::class, 'home'])->name('home');
Route::get('/kitab', [BookController::class, 'index'])->name('books.index');
Route::get('/kitab/{slug}', [BookController::class, 'show'])->name('books.show');

Route::get('/aktiviti', [EventController::class, 'index'])->name('events.index');
Route::get('/aktiviti/{slug}', [EventController::class, 'show'])->name('events.show');
Route::post('/aktiviti/{slug}/daftar', [RegistrationController::class, 'store'])->middleware('throttle:5,1')->name('events.register');

Route::get('/artikel', [ArticleController::class, 'index'])->name('articles.index');
Route::get('/artikel/feed.xml', [ArticleController::class, 'feed'])->name('articles.feed');
Route::get('/artikel/{slug}', [ArticleController::class, 'show'])->name('articles.show');
Route::get('/sitemap.xml', [ArticleController::class, 'sitemap'])->name('sitemap');

Route::get('/troli', [CartController::class, 'show'])->name('cart.show');
Route::post('/troli', [CartController::class, 'add'])->name('cart.add');
Route::patch('/troli', [CartController::class, 'update'])->name('cart.update');

Route::get('/checkout', [CheckoutController::class, 'show'])->name('checkout.show');
Route::post('/checkout', [CheckoutController::class, 'store'])->middleware('throttle:10,1')->name('checkout.store');

Route::middleware('signed')->group(function (): void {
    Route::get('/pesanan/{order}', [CheckoutController::class, 'order'])->name('orders.show');
    Route::get('/pesanan/{order}/bayar', [PaymentController::class, 'order'])->name('orders.pay');
    Route::get('/pesanan/{order}/resit', [ReceiptController::class, 'order'])->middleware('throttle:20,1')->name('orders.receipt');
    Route::get('/pendaftaran/{registration}/resit', [ReceiptController::class, 'registration'])->middleware('throttle:20,1')->name('registrations.receipt');
    Route::get('/pendaftaran/{registration}', [RegistrationController::class, 'show'])->name('registrations.show');
    Route::get('/pendaftaran/{registration}/bayar', [PaymentController::class, 'registration'])->name('registrations.pay');
    Route::post('/pendaftaran/{registration}/batal', [RegistrationController::class, 'cancel'])->name('registrations.cancel');
});

Route::post('/securepay/callback', [SecurePayController::class, 'callback'])->name('securepay.callback');
Route::post('/securepay/return', [SecurePayController::class, 'return'])->name('securepay.return');

Route::post('/buletin', [NewsletterController::class, 'store'])->middleware('throttle:5,1')->name('newsletter.store');
Route::match(['get', 'post'], '/buletin/sahkan', [NewsletterController::class, 'confirm'])->middleware('throttle:20,1')->name('newsletter.confirm');
Route::match(['get', 'post'], '/buletin/berhenti/{contact}', [NewsletterController::class, 'unsubscribe'])->middleware('signed')->name('newsletter.unsubscribe');
Route::get('/buletin/pratonton/{newsletter}', [NewsletterController::class, 'preview'])->name('newsletter.preview');

Route::view('/tentang', 'pages.about')->name('about');
Route::view('/hubungi', 'pages.contact')->name('contact');
Route::view('/terma', 'pages.policies.terms')->name('policies.terms');
Route::view('/privasi', 'pages.policies.privacy')->name('policies.privacy');
Route::view('/penghantaran', 'pages.policies.shipping')->name('policies.shipping');
Route::view('/pemulangan', 'pages.policies.returns')->name('policies.returns');

if (app()->isLocal()) {
    Route::post('/dev/payments', [PaymentSimulatorController::class, 'show']);
    Route::post('/dev/payments/finish', [PaymentSimulatorController::class, 'finish'])->name('dev.finish');
}
