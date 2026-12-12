<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\BookController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\CirculationController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\InventoryController;
use App\Http\Controllers\MemberController;
use App\Http\Controllers\ReviewController;
use Illuminate\Support\Facades\Route;

Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
Route::post('/register', [AuthController::class, 'register'])->name('register.store');
Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
Route::post('/login', [AuthController::class, 'login'])->name('login.store');
Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

Route::get('/', fn () => redirect()->route('books.index'));
Route::get('/books', [BookController::class, 'index'])->name('books.index');
Route::get('/books/{book}/read', [BookController::class, 'show'])->name('books.read');
Route::get('/library-files/{book}', [CirculationController::class, 'downloadDigital'])->name('books.digital');

Route::middleware('auth')->group(function (): void {
    Route::post('/books/{book}/reservations', [CirculationController::class, 'reserve'])->name('reservations.store');
    Route::post('/books/{book}/borrow', [CirculationController::class, 'borrow'])->name('loans.borrow');
    Route::post('/books/{book}/reviews', [ReviewController::class, 'store'])->name('reviews.store');
    Route::get('/my/loans', [CirculationController::class, 'myLoans'])->name('my.loans');
    Route::post('/loans/{loan}/renew', [CirculationController::class, 'renew'])->name('loans.renew');
    Route::get('/my/reservations', [CirculationController::class, 'myReservations'])->name('my.reservations');
    Route::get('/reservations', [CirculationController::class, 'myReservations'])->name('reservations');
    Route::post('/reservations/{reservation}/cancel', [CirculationController::class, 'cancelReservation'])->name('reservations.cancel');
    Route::get('/notifications', [CirculationController::class, 'notifications'])->name('notifications.index');
    Route::post('/notifications/{notification}/read', [CirculationController::class, 'markNotificationRead'])->name('notifications.read');
    Route::post('/notifications/read-all', [CirculationController::class, 'markAllNotificationsRead'])->name('notifications.read-all');

    Route::middleware('admin')->group(function (): void {
        Route::get('/admin', [DashboardController::class, 'index'])->name('admin');
        Route::get('/admin/dashboard', [DashboardController::class, 'index'])->name('dashboard');
        Route::get('/admin/books/create', [BookController::class, 'create'])->name('books.create');
        Route::post('/admin/books', [BookController::class, 'store'])->name('books.store');
        Route::get('/admin/books/{book}/edit', [BookController::class, 'edit'])->name('books.edit');
        Route::put('/admin/books/{book}', [BookController::class, 'update'])->name('books.update');
        Route::delete('/admin/books/{book}', [BookController::class, 'destroy'])->name('books.destroy');

        Route::get('/admin/categories', [CategoryController::class, 'index'])->name('categories.index');
        Route::post('/admin/categories', [CategoryController::class, 'store'])->name('categories.store');
        Route::put('/admin/categories/{category}', [CategoryController::class, 'update'])->name('categories.update');
        Route::delete('/admin/categories/{category}', [CategoryController::class, 'destroy'])->name('categories.destroy');

        Route::get('/loans', [CirculationController::class, 'allLoans'])->name('loans.index');
        Route::get('/loans/checkout', [CirculationController::class, 'checkoutForm'])->name('loans.checkout');
        Route::post('/loans', [CirculationController::class, 'checkout'])->name('loans.store');
        Route::post('/loans/{loan}/return', [CirculationController::class, 'return'])->name('loans.return');
        Route::get('/book-copies/{copy}/qr', [CirculationController::class, 'qr'])->name('copies.qr');
        Route::get('/book-copies', [InventoryController::class, 'index'])->name('copies.index');
        Route::get('/admin/books/{book}/copies', [InventoryController::class, 'book'])->name('copies.book');
        Route::get('/admin/books/{book}/copies/print', [InventoryController::class, 'printAll'])->name('copies.print-all');
        Route::get('/admin/copies/{copy}/print', [InventoryController::class, 'printCopy'])->name('copies.print');
        Route::post('/book-copies', [InventoryController::class, 'store'])->name('copies.store');
        Route::patch('/book-copies/{copy}', [InventoryController::class, 'update'])->name('copies.update');
        Route::patch('/admin/books/{book}/copies/location', [InventoryController::class, 'setLocationForBook'])->name('copies.location-all');
        Route::patch('/admin/books/{book}/copies/location-selected', [InventoryController::class, 'setLocationForSelected'])->name('copies.location-selected');
        Route::delete('/admin/copies/{copy}', [InventoryController::class, 'destroy'])->name('copies.destroy');
        Route::get('/admin/members', [MemberController::class, 'index'])->name('members.index');
        Route::post('/admin/members', [MemberController::class, 'store'])->name('members.store');
        Route::put('/admin/members/{user}', [MemberController::class, 'update'])->name('members.update');
        Route::delete('/admin/members/{user}', [MemberController::class, 'destroy'])->name('members.destroy');
        Route::get('/admin/audit', [DashboardController::class, 'audit'])->name('audit.index');
        Route::post('/loans/{loan}/pay-fine', [CirculationController::class, 'payFine'])->name('loans.pay-fine');
        Route::post('/reservations/{reservation}/mark-ready', [CirculationController::class, 'markReservationReady'])->name('reservations.mark-ready');
        Route::post('/reservations/{reservation}/fulfill', [CirculationController::class, 'fulfillReservation'])->name('reservations.fulfill');
        Route::post('/reservations/{reservation}/expire', [CirculationController::class, 'expireReservation'])->name('reservations.expire');
    });
});

Route::get('/books/{book}', [BookController::class, 'show'])->name('books.show');
