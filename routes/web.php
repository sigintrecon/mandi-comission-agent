<?php

use App\Http\Controllers\AuditLogController;
use App\Http\Controllers\Client\AccountController;
use App\Http\Controllers\Client\BillController;
use App\Http\Controllers\Client\ItemController;
use App\Http\Controllers\Client\JournalVoucherController;
use App\Http\Controllers\Client\VoucherController;
use App\Http\Controllers\ClientController;
use App\Http\Controllers\ClientPortalController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\UserController;
use App\Http\Middleware\AuthenticateClientPortal;
use App\Http\Middleware\CheckRole;
use App\Http\Middleware\EnsureClientPortalWriteAccess;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

// Super Admin Auth
Route::get('/login', function () {
    return view('auth.login');
})->name('login');
Route::get('/', fn () => redirect()->route('login'));
Route::post('/login', function (Request $request) {
    $credentials = $request->validate(['email' => ['required', 'email'], 'password' => ['required']]);
    if (Auth::attempt([...$credentials, 'is_active' => true], $request->boolean('remember'))) {
        $request->session()->regenerate();

        return redirect()->intended('/dashboard');
    }

    return back()->withErrors(['email' => 'Invalid credentials.'])->onlyInput('email');
});
Route::middleware('auth')->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::get('/audit-logs', [AuditLogController::class, 'index'])->name('audit.index');

    // User Management
    Route::middleware(CheckRole::class.':admin')->group(function () {
        Route::get('/users', [UserController::class, 'index'])->name('users.index');
        Route::get('/users/create', [UserController::class, 'create'])->name('users.create');
        Route::post('/users', [UserController::class, 'store'])->name('users.store');

        // EXPLICIT bulk-action routes BEFORE {user} parameterized routes
        Route::post('/users/bulk-action', [UserController::class, 'bulkAction'])->name('users.bulk-action');
        Route::get('/users/bulk-action', function () {
            return redirect()->route('users.index')->with('error', 'Use the form on the Users page.');
        });

        Route::get('/users/{user}/edit', [UserController::class, 'edit'])->name('users.edit');
        Route::put('/users/{user}', [UserController::class, 'update'])->name('users.update');
        Route::delete('/users/{user}', [UserController::class, 'destroy'])->name('users.destroy');
        Route::post('/users/{user}/change-password', [UserController::class, 'changePassword'])->name('users.change-password');
    });

    // Client Management
    Route::middleware(CheckRole::class.':client_manager')->group(function () {
        Route::get('/clients', [ClientController::class, 'index'])->name('clients.index');
        Route::get('/clients/create', [ClientController::class, 'create'])->name('clients.create');
        Route::post('/clients', [ClientController::class, 'store'])->name('clients.store');

        // EXPLICIT bulk-action routes BEFORE {client} parameterized routes
        Route::post('/clients/bulk-action', [ClientController::class, 'bulkAction'])->name('clients.bulk-action');
        Route::get('/clients/bulk-action', function () {
            return redirect()->route('clients.index')->with('error', 'Use the form on the Clients page.');
        });
        Route::post('/clients/{id}/restore', [ClientController::class, 'restore'])->name('clients.restore');

        Route::get('/clients/{client}/edit', [ClientController::class, 'edit'])->name('clients.edit');
        Route::put('/clients/{client}', [ClientController::class, 'update'])->name('clients.update');
        Route::delete('/clients/{client}', [ClientController::class, 'destroy'])->name('clients.destroy');
        Route::post('/clients/{client}/reprovision', [ClientController::class, 'reprovision'])->name('clients.reprovision');
        Route::get('/clients/{client}', [ClientController::class, 'show'])->name('clients.show');
        Route::post('/clients/{client}/change-password', [ClientController::class, 'changePassword'])->name('clients.change-password');
    });

    Route::post('/logout', function (Request $request) {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/');
    })->name('logout');
});

// Client Portal Routes (MUST BE AT THE VERY END)
Route::get('/{slug}', [ClientPortalController::class, 'showLogin'])->name('client.portal.login');
Route::post('/{slug}/login', [ClientPortalController::class, 'authenticate'])->middleware('throttle:10,1');
Route::prefix('{slug}')
    ->middleware([
        AuthenticateClientPortal::class,
        EnsureClientPortalWriteAccess::class,
    ])
    ->name('client.portal.')
    ->group(function () {
        Route::get('/dashboard', [ClientPortalController::class, 'dashboard'])->name('dashboard');
        Route::post('/logout', [ClientPortalController::class, 'logout'])->name('logout');

        Route::get('/accounts', [AccountController::class, 'index'])->name('accounts.index');
        Route::get('/accounts/create', [AccountController::class, 'create'])->name('accounts.create');
        Route::get('/accounts/lookup', [AccountController::class, 'lookup'])->name('accounts.lookup');
        Route::post('/accounts', [AccountController::class, 'store'])->name('accounts.store');
        Route::delete('/accounts/{account}', [AccountController::class, 'destroy'])
            ->whereNumber('account')->name('accounts.destroy');

        Route::get('/items/create', [ItemController::class, 'create'])->name('items.create');
        Route::get('/items/lookup', [ItemController::class, 'lookup'])->name('items.lookup');
        Route::post('/items', [ItemController::class, 'store'])->name('items.store');
        Route::delete('/items/{item}', [ItemController::class, 'destroy'])->whereNumber('item')->name('items.destroy');

        Route::get('/bills', [ClientPortalController::class, 'page'])
            ->defaults('page', 'bills.index')->name('bills.index');
        Route::get('/bills/sale', [BillController::class, 'create'])->name('bills.sale');
        Route::get('/bills/sale/all', [BillController::class, 'allSaleBills'])->name('bills.sale.all');
        Route::get('/bills/sale/customers', [BillController::class, 'customerExplanation'])
            ->name('bills.sale.customers');
        Route::get('/bills/print', [BillController::class, 'printSelected'])->name('bills.print');
        Route::post('/bills/{bill}/delete', [BillController::class, 'destroy'])
            ->whereNumber('bill')->name('bills.destroy');
        Route::get('/bills/all', [BillController::class, 'allBills'])->name('bills.all');
        Route::post('/bills/sale', [BillController::class, 'store'])->name('bills.sale.store');
        Route::get('/vouchers/debit', [VoucherController::class, 'index'])
            ->defaults('page', 'vouchers.debit')->name('vouchers.debit');
        Route::get('/vouchers/debit/party-ledger', [VoucherController::class, 'partyLedger'])
            ->defaults('voucherType', 'debit')
            ->name('vouchers.debit.ledger');
        Route::get('/vouchers/debit/lookup', [VoucherController::class, 'lookup'])
            ->name('vouchers.debit.lookup');
        Route::post('/vouchers/debit', [VoucherController::class, 'store'])
            ->defaults('voucherType', 'debit')->name('vouchers.debit.store');
        Route::delete('/vouchers/debit/{voucher}', [VoucherController::class, 'destroy'])
            ->whereNumber('voucher')->defaults('voucherType', 'debit')->name('vouchers.debit.destroy');
        Route::get('/vouchers/credit', [VoucherController::class, 'creditIndex'])
            ->defaults('page', 'vouchers.credit')->name('vouchers.credit');
        Route::get('/vouchers/credit/party-ledger', [VoucherController::class, 'partyLedger'])
            ->defaults('voucherType', 'credit')
            ->name('vouchers.credit.ledger');
        Route::get('/vouchers/credit/lookup', [VoucherController::class, 'lookup'])
            ->defaults('voucherType', 'credit')->name('vouchers.credit.lookup');
        Route::post('/vouchers/credit', [VoucherController::class, 'store'])
            ->defaults('voucherType', 'credit')->name('vouchers.credit.store');
        Route::delete('/vouchers/credit/{voucher}', [VoucherController::class, 'destroy'])
            ->whereNumber('voucher')->defaults('voucherType', 'credit')->name('vouchers.credit.destroy');
        Route::get('/vouchers/agrai', [VoucherController::class, 'agraiIndex'])
            ->defaults('page', 'vouchers.agrai')->name('vouchers.agrai');
        Route::get('/vouchers/agrai/party-ledger', [VoucherController::class, 'partyLedger'])
            ->defaults('voucherType', 'agrai')->name('vouchers.agrai.ledger');
        Route::get('/vouchers/agrai/lookup', [VoucherController::class, 'lookup'])
            ->defaults('voucherType', 'agrai')->name('vouchers.agrai.lookup');
        Route::post('/vouchers/agrai', [VoucherController::class, 'store'])
            ->defaults('voucherType', 'agrai')->name('vouchers.agrai.store');
        Route::delete('/vouchers/agrai/{voucher}', [VoucherController::class, 'destroy'])
            ->whereNumber('voucher')->defaults('voucherType', 'agrai')->name('vouchers.agrai.destroy');
        Route::get('/vouchers/jv', [JournalVoucherController::class, 'index'])->name('vouchers.jv');
        Route::get('/vouchers/jv/party-ledger', [VoucherController::class, 'partyLedger'])
            ->defaults('voucherType', 'jv')->name('vouchers.jv.ledger');
        Route::get('/vouchers/jv/lookup', [JournalVoucherController::class, 'lookup'])
            ->name('vouchers.jv.lookup');
        Route::post('/vouchers/jv', [JournalVoucherController::class, 'store'])->name('vouchers.jv.store');
        Route::delete('/vouchers/jv/{voucher}', [JournalVoucherController::class, 'destroy'])
            ->whereNumber('voucher')->name('vouchers.jv.destroy');

        Route::get('/ledger/party', [ClientPortalController::class, 'page'])
            ->defaults('page', 'ledger.party')->name('ledger.party');
        Route::get('/ledger/banam', [ClientPortalController::class, 'page'])
            ->defaults('page', 'ledger.banam')->name('ledger.banam');
        Route::get('/stock/ledger', [ClientPortalController::class, 'page'])
            ->defaults('page', 'stock.ledger')->name('stock.ledger');

        Route::get('/reports/dailybook', [ClientPortalController::class, 'page'])
            ->defaults('page', 'reports.dailybook')->name('reports.dailybook');
        Route::get('/reports/cash', [ClientPortalController::class, 'page'])
            ->defaults('page', 'reports.cash')->name('reports.cash');
        Route::get('/reports/balance', [ClientPortalController::class, 'page'])
            ->defaults('page', 'reports.balance')->name('reports.balance');
        Route::get('/reports/agrai', [ClientPortalController::class, 'page'])
            ->defaults('page', 'reports.agrai')->name('reports.agrai');

        Route::get('/settings', [ClientPortalController::class, 'page'])
            ->defaults('page', 'settings')->name('settings');
        Route::post('/settings', [ClientPortalController::class, 'updateSettings'])->name('settings.update');
        Route::put('/profile', [ClientPortalController::class, 'updateOwnProfile'])->name('profile.update');
        Route::post('/settings/users', [ClientPortalController::class, 'storeClientUser'])->name('users.store');
        Route::put('/settings/users/{user}', [ClientPortalController::class, 'updateClientUser'])
            ->whereNumber('user')->name('users.update');
        Route::patch('/settings/users/{user}/status', [ClientPortalController::class, 'updateClientUserStatus'])
            ->whereNumber('user')->name('users.status');
        Route::delete('/settings/users/{user}', [ClientPortalController::class, 'destroyClientUser'])
            ->whereNumber('user')->name('users.destroy');
        Route::post('/settings/ai/test', [ClientPortalController::class, 'testAiConnection'])->name('settings.ai-test');
        Route::get('/analysis', [ClientPortalController::class, 'page'])
            ->defaults('page', 'analysis')->name('analysis');
        Route::get('/ai-settings', fn (string $slug) => redirect()->route('client.portal.settings', ['slug' => $slug]))
            ->name('ai-settings');
        Route::post('/ai-settings', [ClientPortalController::class, 'updateSettings'])->name('ai-settings.update');
        Route::post('/ai-chat', [ClientPortalController::class, 'chat'])->name('ai-chat');
    });
