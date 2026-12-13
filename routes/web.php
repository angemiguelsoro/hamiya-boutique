<?php

use App\Http\Controllers\ActivityLogController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\CreditController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ExpenseController;
use App\Http\Controllers\FixedExpenseController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\PurchaseController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\SavingController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:10,1');
});

Route::middleware(['auth', 'active'])->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    Route::get('/', DashboardController::class)->name('dashboard');
    Route::get('/comptabilite', [ReportController::class, 'index'])->name('reports.index');

    Route::get('/profil', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::put('/profil', [ProfileController::class, 'update'])->name('profile.update');

    // Écriture : super admin + admin (déclarées avant les routes {id})
    Route::middleware('can:manage')->group(function () {
        Route::resource('categories', CategoryController::class)->except(['index', 'show']);
        Route::resource('produits', ProductController::class)->except(['index', 'show'])->parameters(['produits' => 'product'])->names('products');
        Route::resource('achats', PurchaseController::class)->except(['index', 'show'])->parameters(['achats' => 'purchase'])->names('purchases');
        Route::resource('depenses', ExpenseController::class)->except(['index', 'show'])->parameters(['depenses' => 'expense'])->names('expenses');
        Route::resource('depenses-fixes', FixedExpenseController::class)->except(['index', 'show'])->parameters(['depenses-fixes' => 'fixedExpense'])->names('fixed-expenses');
        Route::resource('credits', CreditController::class)->except(['index', 'show']);
        Route::resource('epargne', SavingController::class)->except(['index', 'show'])->parameters(['epargne' => 'saving'])->names('savings');
        Route::post('/credits/{credit}/paiements', [CreditController::class, 'addPayment'])->name('credits.payments.store');
        Route::delete('/credits/{credit}/paiements/{payment}', [CreditController::class, 'deletePayment'])->name('credits.payments.destroy');
    });

    // Lecture : tous les profils (y compris voyeur)
    Route::get('/categories', [CategoryController::class, 'index'])->name('categories.index');
    Route::get('/produits', [ProductController::class, 'index'])->name('products.index');
    Route::get('/produits/{product}', [ProductController::class, 'show'])->name('products.show');
    Route::get('/achats', [PurchaseController::class, 'index'])->name('purchases.index');
    Route::get('/depenses', [ExpenseController::class, 'index'])->name('expenses.index');
    Route::get('/depenses-fixes', [FixedExpenseController::class, 'index'])->name('fixed-expenses.index');
    Route::get('/credits', [CreditController::class, 'index'])->name('credits.index');
    Route::get('/epargne', [SavingController::class, 'index'])->name('savings.index');
    Route::get('/credits/{credit}', [CreditController::class, 'show'])->name('credits.show');

    // Utilisateurs : super admin uniquement
    Route::middleware('can:manage-users')->group(function () {
        Route::get('/journal', [ActivityLogController::class, 'index'])->name('activity.index');
        Route::resource('utilisateurs', UserController::class)->except(['show'])->parameters(['utilisateurs' => 'user'])->names('users');
    });
});
