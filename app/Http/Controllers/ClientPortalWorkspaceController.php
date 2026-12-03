<?php

namespace App\Http\Controllers;

use App\Models\Client;
use App\Services\ClientPortalDatabase;
use Illuminate\Database\Connection;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Response;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class ClientPortalWorkspaceController extends Controller
{
    private const SETTINGS_SECTIONS = [
        'profile',
        'regional',
        'accounting',
        'bill_design',
        'users_security',
        'printing',
        'backup',
        'notifications',
        'ai',
        'updates',
        'health',
    ];

    private const ACCOUNTING_ROLE_KEYS = [
        'cash',
        'difference',
        'lagana',
        'sale_purchase',
        'profit_loss',
        'cash_bill_payment',
        'commission',
        'store_rent',
        'mazdoori',
        'market',
        'munshiana',
        'kharch',
        'karaya',
        'local_karaya',
        'zakat',
    ];

    private const CLIENT_USER_ROLES = [
        'owner' => 'Owner',
        'admin' => 'Admin',
        'manager' => 'Manager',
        'staff' => 'Staff',
        'data_entry_operator' => 'Data Entry Operator',
    ];

    public function __construct(
        private ClientPortalDatabase $databases,
    ) {}

    public function page(Request $request): View|RedirectResponse
    {
        $client = $this->client($request);
        $page = (string) $request->route('page');
        $clientPortalRole = (string) $request->attributes->get('clientPortalRole', 'owner');
        $canManageSettings = in_array($clientPortalRole, ['owner', 'admin'], true);

        if (
            $page === 'settings'
            && ! $canManageSettings
            && (
                $request->query('section') !== 'users_security'
                || ! $request->boolean('profile')
            )
        ) {
            return redirect()->route('client.portal.settings', [
                'slug' => $client->slug,
                'section' => 'users_security',
                'profile' => 1,
            ]);
        }

        $database = $this->databases->connection($client);
        $rows = collect();
        $accountTypes = $database->table('account_types')->orderBy('name_en')->get();
        $accounts = $database->table('accounts')->where('is_active', true)->orderBy('name_ur')->get();
        $settingsAccounts = $page === 'settings'
            ? $database->table('accounts')->orderBy('name_en')->orderBy('code')->get()
            : collect();
        $recoveryGroups = $database->table('recovery_groups')->where('is_active', true)->orderBy('name_ur')->get();
        $settings = $database->table('settings')->pluck('value', 'key');
        $profileSettings = json_decode((string) $settings->get('settings_profile'), true) ?: [];
        $profileContacts = $profileSettings['contacts'] ?? null;

        if (! array_key_exists('contacts', $profileSettings)) {
            $profileContacts = collect(['phone_2', 'phone_3'])
                ->map(fn (string $key): ?array => filled($settings->get($key)) ? [
                    'name' => '',
                    'phone' => $settings->get($key),
                    'show_on_reports' => false,
                ] : null)
                ->filter()
                ->values()
                ->all();
        }

        $firmReportContacts = collect($profileContacts)
            ->filter(fn ($contact): bool => is_array($contact)
                && in_array($contact['show_on_reports'] ?? false, [true, 1, '1'], true)
                && filled($contact['name'] ?? null)
                && filled($contact['phone'] ?? null))
            ->values();
        $settingsGroups = [];

        if ($page === 'settings') {
            foreach (self::SETTINGS_SECTIONS as $section) {
                $storedGroup = $settings->get('settings_'.$section);
                $settingsGroups[$section] = is_string($storedGroup)
                    ? (json_decode($storedGroup, true) ?: [])
                    : [];
            }
        }

        $settingsSection = $page === 'settings' ? (string) $request->query('section', 'profile') : 'profile';
        if ($page === 'settings') {
            abort_unless(in_array($settingsSection, self::SETTINGS_SECTIONS, true), 404);
        }
        $healthTab = $page === 'settings' && $settingsSection === 'health'
            ? (string) $request->query('health_tab', 'system')
            : 'system';
        if ($page === 'settings' && $settingsSection === 'health') {
            abort_unless(in_array($healthTab, ['system', 'audit'], true), 404);
        }
        $isOwnProfilePage = $page === 'settings'
            && $settingsSection === 'users_security'
            && ($request->boolean('profile') || ! $canManageSettings);

        $schema = $database->getSchemaBuilder();
        $clientUsers = collect();
        $clientUserCounts = [
            'active' => 0,
            'deactivated' => 0,
            'admins' => 0,
        ];
        $clientUserManagementReady = $schema->hasTable('client_users')
            && $schema->hasColumn('client_users', 'username')
            && $schema->hasColumn('client_users', 'avatar_path');
        $portalProfile = $this->resolvePortalProfile($database, $client, $request);
        if ($page === 'settings' && $settingsSection === 'users_security' && $canManageSettings && $schema->hasTable('client_users')) {
            $userColumns = ['id', 'name', 'email', 'role', 'is_active', 'last_login_at'];
            if ($schema->hasColumn('client_users', 'username')) {
                $userColumns[] = 'username';
            }
            if ($schema->hasColumn('client_users', 'avatar_path')) {
                $userColumns[] = 'avatar_path';
            }
            $clientUsers = $database->table('client_users')
                ->orderBy('name')
                ->get($userColumns);
            foreach ($clientUsers as $clientUser) {
                $clientUser->username ??= null;
                $clientUser->avatar_path ??= null;
                $clientUser->avatar_url = filled($clientUser->avatar_path)
                    ? Storage::disk('public')->url($clientUser->avatar_path)
                    : null;
            }
            $legacyOwnerEmail = mb_strtolower((string) $client->admin_email);
            $legacyOwnerExists = $clientUsers->contains(
                fn ($clientUser): bool => $clientUser->role === 'owner'
                    && (bool) $clientUser->is_active
                    && mb_strtolower((string) $clientUser->email) === $legacyOwnerEmail,
            );
            if (! $legacyOwnerExists) {
                $legacyOwnerProfile = $this->readPortalOwnerProfile($database, $client);
                $clientUsers->prepend((object) [
                    'id' => null,
                    'name' => $legacyOwnerProfile['name'],
                    'email' => $client->admin_email,
                    'username' => $client->username,
                    'role' => 'owner',
                    'avatar_path' => $legacyOwnerProfile['avatar_path'],
                    'avatar_url' => filled($legacyOwnerProfile['avatar_path'])
                        ? Storage::disk('public')->url($legacyOwnerProfile['avatar_path'])
                        : null,
                    'is_active' => true,
                    'last_login_at' => $client->last_login_at,
                    'is_legacy_owner' => true,
                ]);
            }
            $clientUserCounts = [
                'active' => $clientUsers->filter(fn ($clientUser): bool => (bool) $clientUser->is_active)->count(),
                'deactivated' => $clientUsers->filter(fn ($clientUser): bool => ! (bool) $clientUser->is_active)->count(),
                'admins' => $clientUsers->where('role', 'admin')->count(),
            ];
        }
        $showClientUserForm = $page === 'settings'
            && $settingsSection === 'users_security'
            && $clientUserManagementReady
            && in_array($request->attributes->get('clientPortalRole', 'owner'), ['owner', 'admin'], true)
            && filled($request->session()->getOldInput('user_form_mode'));

        $accountRoles = $page === 'settings' && $schema->hasTable('account_roles')
            ? $database->table('account_roles')->pluck('account_id', 'role_key')->all()
            : [];
        $chargeHeads = $page === 'settings' && $schema->hasTable('charge_heads')
            ? $database->table('charge_heads')->orderBy('sort_order')->get()
            : collect();
        $settingsLocked = $page === 'settings' && $this->hasPostedEntries($database);
        $logoPath = $settingsGroups['profile']['logo_path'] ?? null;
        $settingsAudit = $page === 'settings' && $settingsSection === 'health' && $healthTab === 'audit'
            ? $this->settingsAuditEntries($database)
            : [];
        $healthChecks = $page === 'settings'
            ? $this->settingsHealthChecks($database, $settingsGroups, $accountRoles, $chargeHeads)
            : [];

        $titles = [
            'accounts.index' => 'تمام کھاتے',
            'accounts.create' => 'نیا کھاتہ',
            'items.create' => 'نئی جنس',
            'bills.index' => 'تمام بل',
            'bills.sale' => 'سیل مال بل',
            'vouchers.debit' => 'بنام رقم',
            'vouchers.credit' => 'جمع رقم',
            'vouchers.agrai' => 'وصولی رقم',
            'vouchers.jv' => 'جرنل واؤچر',
            'ledger.party' => 'کھاتہ پارٹی',
            'ledger.banam' => 'بنام کھاتہ',
            'stock.ledger' => 'اسٹاک لیجر',
            'reports.dailybook' => 'روزنامچہ',
            'reports.cash' => 'کیش بک',
            'reports.balance' => 'بیلنس شیٹ',
            'reports.agrai' => 'اگراہی شیٹ',
            'settings' => 'Settings',
            'analysis' => 'Analysis',
        ];

        if ($page === 'accounts.index') {
            $rows = $database->table('accounts as a')
                ->join('account_types as t', 't.id', '=', 'a.account_type_id')
                ->orderBy('a.code')
                ->get([
                    'a.code',
                    'a.name_ur',
                    'a.name_en',
                    't.name_ur as type_name',
                    'a.phone',
                    'a.is_active',
                ]);
        } elseif ($page === 'bills.index') {
            $rows = $database->table('bills as b')
                ->leftJoin('accounts as a', 'a.id', '=', 'b.party_account_id')
                ->leftJoin('items as i', 'i.id', '=', 'b.item_id')
                ->where('b.bill_type', 1)
                ->where('b.status', '!=', 'reversed')
                ->orderByDesc('b.bill_date')
                ->orderByDesc('b.id')
                ->limit(100)
                ->get([
                    'b.inv_no',
                    'b.bill_date',
                    'b.bill_type',
                    'a.name_ur as party_name',
                    'i.name_ur as item_name',
                    'b.status',
                ]);
        } elseif (str_starts_with($page, 'vouchers.')) {
            $voucherType = substr($page, strlen('vouchers.'));
            $rows = $database->table('vouchers as v')
                ->leftJoin('accounts as a', 'a.id', '=', 'v.account_id')
                ->where('v.voucher_type', $voucherType)
                ->orderByDesc('v.voucher_date')
                ->orderByDesc('v.id')
                ->limit(100)
                ->get([
                    'v.inv_no',
                    'v.voucher_date',
                    'v.voucher_type',
                    'a.name_ur as account_name',
                    'v.amount',
                    'v.narration',
                ]);
        } elseif (in_array($page, ['reports.dailybook', 'reports.cash', 'ledger.party'], true)) {
            $entryQuery = $database->table('ledger_entries as e')
                ->join('ledger_txns as t', 't.id', '=', 'e.ledger_txn_id')
                ->join('accounts as a', 'a.id', '=', 'e.account_id')
                ->orderByDesc('t.entry_date')
                ->orderByDesc('e.id');

            if ($request->filled('from')) {
                $entryQuery->whereDate('t.entry_date', '>=', $request->date('from'));
            }

            if ($request->filled('to')) {
                $entryQuery->whereDate('t.entry_date', '<=', $request->date('to'));
            }

            if ($page === 'ledger.party') {
                $accountId = $request->integer('account_id');
                if ($accountId > 0) {
                    $entryQuery->where('e.account_id', $accountId);
                }
            }

            if ($page === 'reports.cash') {
                $entryQuery->join('account_roles as r', function ($join): void {
                    $join->on('r.account_id', '=', 'e.account_id')->where('r.role_key', '=', 'cash');
                });
            }

            $rows = $entryQuery->limit(200)->get([
                't.entry_date',
                'a.name_ur as account_name',
                't.narration',
                'e.debit',
                'e.credit',
            ]);
        } elseif (in_array($page, ['reports.balance', 'ledger.banam'], true)) {
            $balanceQuery = $database->table('accounts as a')
                ->join('account_types as t', 't.id', '=', 'a.account_type_id')
                ->leftJoin('ledger_entries as e', 'e.account_id', '=', 'a.id')
                ->select('a.code', 'a.name_ur', 't.name_ur as type_name')
                ->selectRaw('COALESCE(SUM(e.debit), 0) as total_debit')
                ->selectRaw('COALESCE(SUM(e.credit), 0) as total_credit')
                ->groupBy('a.id', 'a.code', 'a.name_ur', 't.name_ur')
                ->orderBy('a.code');

            if ($page === 'ledger.banam') {
                $balanceQuery->where('t.name_en', 'Customer');
            }

            $rows = $balanceQuery->get();
        } elseif ($page === 'reports.agrai') {
            $rows = $database->table('vouchers as v')
                ->leftJoin('accounts as a', 'a.id', '=', 'v.account_id')
                ->leftJoin('recovery_groups as g', 'g.id', '=', 'v.recovery_group_id')
                ->where('v.voucher_type', 'agrai')
                ->orderByDesc('v.voucher_date')
                ->orderByDesc('v.id')
                ->limit(200)
                ->get([
                    'v.inv_no',
                    'v.voucher_date',
                    'a.name_ur as account_name',
                    'g.name_ur as recovery_group',
                    'v.amount',
                    'v.narration',
                ]);
        } elseif ($page === 'stock.ledger') {
            $rows = $database->table('bill_lines as l')
                ->join('bills as b', 'b.id', '=', 'l.bill_id')
                ->leftJoin('items as i', 'i.id', '=', 'l.item_id')
                ->where('b.status', 'posted')
                ->orderByDesc('b.bill_date')
                ->orderByDesc('l.id')
                ->limit(200)
                ->get([
                    'b.inv_no',
                    'b.bill_date',
                    'i.name_ur as item_name',
                    'l.nag',
                    'l.wazan',
                    'l.rate',
                ]);
        }

        return view('portal.page', [
            'client' => $client,
            'page' => $page,
            'title' => $titles[$page] ?? 'پورٹل',
            'rows' => $rows,
            'accountTypes' => $accountTypes,
            'accounts' => $accounts,
            'settingsAccounts' => $settingsAccounts,
            'recoveryGroups' => $recoveryGroups,
            'settings' => $settings,
            'firmReportContacts' => $firmReportContacts,
            'settingsGroups' => $settingsGroups,
            'settingsSection' => $settingsSection,
            'canManageSettings' => $canManageSettings,
            'healthTab' => $healthTab,
            'settingsSections' => self::SETTINGS_SECTIONS,
            'clientUsers' => $clientUsers,
            'clientUserCounts' => $clientUserCounts,
            'clientUserManagementReady' => $clientUserManagementReady,
            'showClientUserForm' => $showClientUserForm,
            'portalProfile' => $portalProfile,
            'isOwnProfilePage' => $isOwnProfilePage,
            'clientUserRoles' => self::CLIENT_USER_ROLES,
            'clientPortalRole' => $clientPortalRole,
            'clientPortalUserId' => $request->attributes->get('clientPortalUserId'),
            'accountingRoleKeys' => self::ACCOUNTING_ROLE_KEYS,
            'accountRoles' => $accountRoles,
            'chargeHeads' => $chargeHeads,
            'settingsLocked' => $settingsLocked,
            'settingsAudit' => $settingsAudit,
            'healthChecks' => $healthChecks,
            'logoUrl' => filled($logoPath) ? Storage::disk('public')->url($logoPath) : null,
            'aiConfigured' => filled($client->ai_api_key),
            'aiKeyLastFour' => filled($client->ai_api_key) ? substr($client->ai_api_key, -4) : null,
            'aiConnectionVerifiedAt' => $settingsGroups['ai']['connection_verified_at'] ?? null,
            'postRoute' => $this->postRoute($page),
        ]);
    }

    public function storeAccount(Request $request): RedirectResponse
    {
        $client = $this->client($request);
        $database = $this->databases->connection($client);
        $validated = $request->validate([
            'code' => ['required', 'string', 'max:20', 'unique:client_portal.accounts,code'],
            'account_type_id' => ['required', 'integer', 'exists:client_portal.account_types,id'],
            'recovery_group_id' => ['nullable', 'integer', 'exists:client_portal.recovery_groups,id'],
            'name_ur' => ['required', 'string', 'max:255'],
            'name_en' => ['nullable', 'string', 'max:255'],
            'city' => ['nullable', 'string', 'max:255'],
            'address' => ['nullable', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:20'],
            'commission_pct' => ['nullable', 'numeric', 'between:0,100'],
            'default_lagana' => ['nullable', 'numeric', 'min:0'],
        ]);

        $database->table('accounts')->insert([
            ...$validated,
            'commission_pct' => $validated['commission_pct'] ?? 0,
            'default_lagana' => $validated['default_lagana'] ?? 0,
            'is_active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return redirect()->route('client.portal.accounts.index', ['slug' => $client->slug])
            ->with('success', 'کھاتہ کامیابی سے محفوظ ہوگیا۔');
    }

    public function storeItem(Request $request): RedirectResponse
    {
        $client = $this->client($request);
        $database = $this->databases->connection($client);
        $validated = $request->validate([
            'name_ur' => ['required', 'string', 'max:255', 'unique:client_portal.items,name_ur'],
            'name_en' => ['nullable', 'string', 'max:255'],
            'default_commission_pct' => ['nullable', 'numeric', 'between:0,100'],
            'default_mazdoori_rate' => ['nullable', 'numeric', 'min:0'],
            'default_market_fee_rate' => ['nullable', 'numeric', 'min:0'],
            'default_munshiana_rate' => ['nullable', 'numeric', 'min:0'],
            'default_lagana' => ['nullable', 'numeric', 'min:0'],
        ]);

        $database->table('items')->insert([
            ...$validated,
            'default_commission_pct' => $validated['default_commission_pct'] ?? 0,
            'default_mazdoori_rate' => $validated['default_mazdoori_rate'] ?? 0,
            'default_market_fee_rate' => $validated['default_market_fee_rate'] ?? 0,
            'default_munshiana_rate' => $validated['default_munshiana_rate'] ?? 0,
            'default_lagana' => $validated['default_lagana'] ?? 10,
            'is_active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return redirect()->route('client.portal.items.create', ['slug' => $client->slug])
            ->with('success', 'جنس کامیابی سے محفوظ ہوگئی۔');
    }

    public function storeVoucher(Request $request): RedirectResponse
    {
        $client = $this->client($request);
        $database = $this->databases->connection($client);
        $voucherType = (string) $request->route('voucherType');
        if (! in_array($voucherType, ['debit', 'credit', 'agrai', 'jv'], true)) {
            abort(404);
        }

        $validated = $request->validate([
            'voucher_date' => ['required', 'date'],
            'account_id' => [$voucherType === 'jv' ? 'nullable' : 'required', 'integer', 'exists:client_portal.accounts,id'],
            'recovery_group_id' => [$voucherType === 'agrai' ? 'required' : 'nullable', 'integer', 'exists:client_portal.recovery_groups,id'],
            'debit_account_id' => [$voucherType === 'jv' ? 'required' : 'nullable', 'integer', 'exists:client_portal.accounts,id'],
            'credit_account_id' => [$voucherType === 'jv' ? 'required' : 'nullable', 'integer', 'different:debit_account_id', 'exists:client_portal.accounts,id'],
            'amount' => ['required', 'numeric', 'gt:0'],
            'narration' => ['nullable', 'string', 'max:255'],
        ]);

        $cashAccountId = $database->table('account_roles')
            ->where('role_key', 'cash')
            ->value('account_id');

        if (! $cashAccountId) {
            $cashAccountId = $database->table('accounts as a')
                ->join('account_types as t', 't.id', '=', 'a.account_type_id')
                ->where('t.name_en', 'Cash')
                ->where('a.is_active', true)
                ->value('a.id');
        }

        if ($voucherType !== 'jv' && ! $cashAccountId) {
            throw ValidationException::withMessages([
                'account_id' => 'واؤچر سے پہلے ایک فعال Cash اکاؤنٹ بنائیں۔',
            ]);
        }

        $database->transaction(function () use ($database, $validated, $voucherType, $cashAccountId): void {
            $invoiceNumber = $this->nextDocumentNumber($database, 'voucher:'.$voucherType);
            $voucherId = $database->table('vouchers')->insertGetId([
                'inv_no' => $invoiceNumber,
                'voucher_type' => $voucherType,
                'voucher_date' => $validated['voucher_date'],
                'account_id' => $voucherType === 'jv' ? null : $validated['account_id'],
                'amount' => $validated['amount'],
                'recovery_group_id' => $validated['recovery_group_id'] ?? null,
                'narration' => $validated['narration'] ?? null,
                'status' => 'posted',
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            $transactionId = $database->table('ledger_txns')->insertGetId([
                'idempotency_key' => (string) Str::uuid(),
                'source_type' => 'voucher',
                'source_id' => $voucherId,
                'entry_date' => $validated['voucher_date'],
                'narration' => $validated['narration'] ?? null,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            if ($voucherType === 'jv') {
                $entries = [
                    ['account_id' => $validated['debit_account_id'], 'debit' => $validated['amount'], 'credit' => 0],
                    ['account_id' => $validated['credit_account_id'], 'debit' => 0, 'credit' => $validated['amount']],
                ];

                foreach ($entries as $entry) {
                    $database->table('voucher_lines')->insert([
                        'voucher_id' => $voucherId,
                        ...$entry,
                        'narration' => $validated['narration'] ?? null,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                }
            } elseif ($voucherType === 'debit') {
                $entries = [
                    ['account_id' => $validated['account_id'], 'debit' => $validated['amount'], 'credit' => 0],
                    ['account_id' => $cashAccountId, 'debit' => 0, 'credit' => $validated['amount']],
                ];
            } else {
                $entries = [
                    ['account_id' => $cashAccountId, 'debit' => $validated['amount'], 'credit' => 0],
                    ['account_id' => $validated['account_id'], 'debit' => 0, 'credit' => $validated['amount']],
                ];
            }

            foreach ($entries as $entry) {
                $database->table('ledger_entries')->insert([
                    'ledger_txn_id' => $transactionId,
                    ...$entry,
                    'narration' => $validated['narration'] ?? null,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        });

        return back()->with('success', 'واؤچر محفوظ اور پوسٹ ہوگیا۔');
    }

    public function storeClientUser(Request $request): RedirectResponse
    {
        $client = $this->client($request);
        $database = $this->databases->connection($client);
        $actorRole = $this->authorizeClientUserManagement($request);
        $this->ensureClientUsersTable($database);
        $minimumPasswordLength = $this->clientUserPasswordMinimum($database);
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('client_portal.client_users', 'email')],
            'username' => ['required', 'string', 'max:100', Rule::unique('client_portal.client_users', 'username')],
            'role' => ['required', Rule::in(array_keys(self::CLIENT_USER_ROLES))],
            'password' => ['required', 'string', 'min:'.$minimumPasswordLength, 'confirmed'],
            'avatar' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ]);
        $email = mb_strtolower(trim($validated['email']));
        $username = mb_strtolower(trim($validated['username']));
        $this->ensureUniqueClientUserIdentifiers($database, $email, $username);
        abort_if($validated['role'] === 'owner' && $actorRole !== 'owner', 403);

        $avatarPath = $request->file('avatar')?->store('client-users/avatars', 'public');

        try {
            $userId = $database->table('client_users')->insertGetId([
                'name' => $validated['name'],
                'email' => $email,
                'username' => $username,
                'password' => Hash::make($validated['password']),
                'role' => $validated['role'],
                'avatar_path' => $avatarPath,
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        } catch (\Throwable $exception) {
            if ($avatarPath !== null) {
                Storage::disk('public')->delete($avatarPath);
            }

            throw $exception;
        }

        Log::info('Client portal user created.', [
            'client_id' => $client->id,
            'actor_user_id' => $request->attributes->get('clientPortalUserId'),
            'user_id' => $userId,
            'role' => $validated['role'],
        ]);

        return $this->redirectToClientUsers($client)->with('success', 'User created successfully.');
    }

    public function updateClientUser(Request $request, int $user): RedirectResponse
    {
        $client = $this->client($request);
        $database = $this->databases->connection($client);
        $actorRole = $this->authorizeClientUserManagement($request);
        $this->ensureClientUsersTable($database);
        $targetUser = $database->table('client_users')->where('id', $user)->first();
        abort_if($targetUser === null, 404);
        abort_if($targetUser->role === 'owner' && $actorRole !== 'owner', 403);

        $minimumPasswordLength = $this->clientUserPasswordMinimum($database);
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('client_portal.client_users', 'email')->ignore($user)],
            'username' => ['required', 'string', 'max:100', Rule::unique('client_portal.client_users', 'username')->ignore($user)],
            'role' => ['required', Rule::in(array_keys(self::CLIENT_USER_ROLES))],
            'password' => ['nullable', 'string', 'min:'.$minimumPasswordLength, 'confirmed'],
            'avatar' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ]);
        $email = mb_strtolower(trim($validated['email']));
        $username = mb_strtolower(trim($validated['username']));
        $this->ensureUniqueClientUserIdentifiers($database, $email, $username, $user);
        abort_if($validated['role'] === 'owner' && $actorRole !== 'owner', 403);

        $avatarPath = $request->file('avatar')?->store('client-users/avatars', 'public');
        $updatedValues = [
            'name' => $validated['name'],
            'email' => $email,
            'username' => $username,
            'role' => $validated['role'],
            'updated_at' => now(),
        ];
        if (filled($validated['password'] ?? null)) {
            $updatedValues['password'] = Hash::make($validated['password']);
        }
        if ($avatarPath !== null) {
            $updatedValues['avatar_path'] = $avatarPath;
        }

        try {
            $database->transaction(function () use ($database, $user, $updatedValues, $validated, $actorRole): void {
                $lockedTarget = $database->table('client_users')
                    ->where('id', $user)
                    ->lockForUpdate()
                    ->first(['id', 'role', 'is_active']);
                abort_if($lockedTarget === null, 404);
                abort_if($lockedTarget->role === 'owner' && $actorRole !== 'owner', 403);

                if (
                    (bool) $lockedTarget->is_active
                    && $lockedTarget->role === 'owner'
                    && $validated['role'] !== 'owner'
                ) {
                    $this->ensureAnotherActiveOwner($database, $user, $client);
                }

                $database->table('client_users')->where('id', $user)->update($updatedValues);
            });
        } catch (\Throwable $exception) {
            if ($avatarPath !== null) {
                Storage::disk('public')->delete($avatarPath);
            }

            throw $exception;
        }

        if ($avatarPath !== null && filled($targetUser->avatar_path)) {
            Storage::disk('public')->delete($targetUser->avatar_path);
        }

        Log::info('Client portal user updated.', [
            'client_id' => $client->id,
            'actor_user_id' => $request->attributes->get('clientPortalUserId'),
            'user_id' => $user,
            'role' => $validated['role'],
        ]);

        return $this->redirectToClientUsers($client)->with('success', 'User updated successfully.');
    }

    public function updateClientUserStatus(Request $request, int $user): RedirectResponse
    {
        $client = $this->client($request);
        $database = $this->databases->connection($client);
        $actorRole = $this->authorizeClientUserManagement($request);
        $this->ensureClientUsersTable($database);
        $targetUser = $database->table('client_users')->where('id', $user)->first(['id', 'role', 'is_active']);
        abort_if($targetUser === null, 404);
        abort_if($targetUser->role === 'owner' && $actorRole !== 'owner', 403);

        $validated = $request->validate([
            'is_active' => ['required', 'boolean'],
        ]);
        $isActive = (bool) $validated['is_active'];
        abort_if(
            ! $isActive && (int) $request->attributes->get('clientPortalUserId') === $user,
            422,
            'You cannot deactivate your own account.',
        );

        $database->transaction(function () use ($database, $user, $isActive, $actorRole, $client): void {
            $lockedTarget = $database->table('client_users')
                ->where('id', $user)
                ->lockForUpdate()
                ->first(['id', 'role', 'is_active']);
            abort_if($lockedTarget === null, 404);
            abort_if($lockedTarget->role === 'owner' && $actorRole !== 'owner', 403);

            if (
                ! $isActive
                && (bool) $lockedTarget->is_active
                && $lockedTarget->role === 'owner'
            ) {
                $this->ensureAnotherActiveOwner($database, $user, $client);
            }

            $database->table('client_users')->where('id', $user)->update([
                'is_active' => $isActive,
                'updated_at' => now(),
            ]);
        });

        Log::info('Client portal user status changed.', [
            'client_id' => $client->id,
            'actor_user_id' => $request->attributes->get('clientPortalUserId'),
            'user_id' => $user,
            'is_active' => $isActive,
        ]);

        return $this->redirectToClientUsers($client)->with('success', 'User status updated.');
    }

    public function updateOwnProfile(Request $request): RedirectResponse
    {
        $client = $this->client($request);
        $database = $this->databases->connection($client);
        $clientPortalRole = (string) $request->attributes->get('clientPortalRole');
        $canChangeOwnPassword = in_array($clientPortalRole, ['owner', 'admin'], true);
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'avatar' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'password' => $canChangeOwnPassword
                ? ['nullable', 'string', 'min:'.$this->clientUserPasswordMinimum($database), 'confirmed']
                : ['prohibited'],
        ]);
        $clientUserId = $request->attributes->get('clientPortalUserId');
        $schema = $database->getSchemaBuilder();

        if ($clientUserId !== null) {
            abort_unless($schema->hasTable('client_users'), 503, 'User management is not available in this tenant database.');
            $user = $database->table('client_users')
                ->where('id', $clientUserId)
                ->where('is_active', true)
                ->first();
            abort_if($user === null, 404);
            abort_if(
                $request->hasFile('avatar') && ! $schema->hasColumn('client_users', 'avatar_path'),
                503,
                'Profile picture uploads require the tenant user migration.',
            );
            $avatarPath = $request->file('avatar')?->store('client-users/avatars', 'public');

            $updates = ['name' => $validated['name'], 'updated_at' => now()];
            if ($avatarPath !== null) {
                $updates['avatar_path'] = $avatarPath;
            }
            if (filled($validated['password'] ?? null)) {
                $updates['password'] = Hash::make($validated['password']);
            }

            try {
                $database->table('client_users')->where('id', $clientUserId)->update($updates);
            } catch (\Throwable $exception) {
                if ($avatarPath !== null) {
                    Storage::disk('public')->delete($avatarPath);
                }

                throw $exception;
            }

            if ($avatarPath !== null && filled($user->avatar_path ?? null)) {
                Storage::disk('public')->delete($user->avatar_path);
            }
        } else {
            $oldProfile = $this->readPortalOwnerProfile($database, $client);
            $avatarPath = $request->file('avatar')?->store('client-users/avatars', 'public');
            $newProfile = [
                'name' => $validated['name'],
                'avatar_path' => $avatarPath ?? $oldProfile['avatar_path'],
            ];
            try {
                $this->storeSetting(
                    $database,
                    'client_portal_owner_profile',
                    json_encode($newProfile, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
                );
            } catch (\Throwable $exception) {
                if ($avatarPath !== null) {
                    Storage::disk('public')->delete($avatarPath);
                }

                throw $exception;
            }

            if ($avatarPath !== null && filled($oldProfile['avatar_path'])) {
                Storage::disk('public')->delete($oldProfile['avatar_path']);
            }
            if (filled($validated['password'] ?? null)) {
                $client->admin_password = $validated['password'];
                $client->save();
            }
        }

        Log::info('Client portal profile updated.', [
            'client_id' => $client->id,
            'client_user_id' => $clientUserId,
            'password_changed' => filled($validated['password'] ?? null),
        ]);

        return redirect()->route('client.portal.settings', [
            'slug' => $client->slug,
            'section' => 'users_security',
            'profile' => 1,
        ])->with('success', 'Profile updated successfully.');
    }

    public function destroyClientUser(Request $request, int $user): RedirectResponse
    {
        $client = $this->client($request);
        $database = $this->databases->connection($client);
        $actorRole = $this->authorizeClientUserManagement($request);
        $this->ensureClientUsersTable($database);
        $targetUser = $database->table('client_users')->where('id', $user)->first(['id', 'role', 'avatar_path']);
        abort_if($targetUser === null, 404);
        abort_if($targetUser->role === 'owner' && $actorRole !== 'owner', 403);
        abort_if(
            (int) $request->attributes->get('clientPortalUserId') === $user,
            422,
            'You cannot delete your own account.',
        );

        $database->transaction(function () use ($database, $user, $actorRole, $client): void {
            $lockedTarget = $database->table('client_users')
                ->where('id', $user)
                ->lockForUpdate()
                ->first(['id', 'role', 'is_active']);
            abort_if($lockedTarget === null, 404);
            abort_if($lockedTarget->role === 'owner' && $actorRole !== 'owner', 403);

            if (
                (bool) $lockedTarget->is_active
                && $lockedTarget->role === 'owner'
            ) {
                $this->ensureAnotherActiveOwner($database, $user, $client);
            }

            $database->table('client_users')->where('id', $user)->delete();
        });
        if (filled($targetUser->avatar_path)) {
            Storage::disk('public')->delete($targetUser->avatar_path);
        }

        Log::info('Client portal user deleted.', [
            'client_id' => $client->id,
            'actor_user_id' => $request->attributes->get('clientPortalUserId'),
            'user_id' => $user,
        ]);

        return $this->redirectToClientUsers($client)->with('success', 'User deleted successfully.');
    }

    public function updateSettings(Request $request): RedirectResponse
    {
        $this->authorizeSettingsManagement($request);
        $client = $this->client($request);
        $database = $this->databases->connection($client);
        if (! $request->has('section')) {
            return $this->updateLegacySettings($request, $client, $database);
        }

        $section = (string) $request->input('section');
        abort_unless(in_array($section, self::SETTINGS_SECTIONS, true) && $section !== 'health', 404);

        $postedEntriesExist = $this->hasPostedEntries($database);
        $apiKey = $section === 'ai' ? $this->pullValidatedAiApiKey($request) : null;
        $rules = $this->settingsValidationRules($section, $database);
        $validated = $request->validate($rules);
        if ($section === 'ai') {
            $validated['ai_api_key'] = $apiKey;
        }
        $values = $validated['settings'];
        $oldValues = $this->settingsSnapshot($database, $section, $client);

        if ($postedEntriesExist && $section === 'accounting') {
            throw ValidationException::withMessages([
                'settings' => 'Accounting role mappings are locked after the first posting.',
            ]);
        }

        if ($postedEntriesExist && $section === 'regional') {
            $storedTimezone = $this->readSettingGroup($database, 'regional')['timezone'] ?? 'Asia/Karachi';

            if (($values['timezone'] ?? 'Asia/Karachi') !== $storedTimezone) {
                throw ValidationException::withMessages([
                    'settings.timezone' => 'The time zone is locked after the first posting.',
                ]);
            }
        }

        if ($section === 'accounting') {
            $this->saveAccountingRoles($database, $values['roles']);
        } elseif ($section === 'profile') {
            $values['contacts'] = collect($values['contacts'])
                ->filter(fn (array $contact): bool => filled($contact['name']) && filled($contact['phone']))
                ->map(fn (array $contact): array => [
                    'name' => $contact['name'],
                    'phone' => $contact['phone'],
                    'show_on_bills' => (bool) $contact['show_on_bills'],
                    'show_on_reports' => (bool) $contact['show_on_reports'],
                ])
                ->values()
                ->all();
            $this->saveProfileSettings($request, $client, $database, $values);
        } elseif ($section === 'ai') {
            $this->saveAiSettings($request, $client, $database, $validated);
        } else {
            $this->storeSettingGroup($database, $section, $values);
        }

        $this->recordSettingsAudit($request, $database, $client, $section, $oldValues, $this->settingsSnapshot($database, $section, $client));

        return back()->with('success', 'Settings saved successfully.');
    }

    public function testAiConnection(Request $request): RedirectResponse
    {
        $this->authorizeSettingsManagement($request);
        $client = $this->client($request);
        $database = $this->databases->connection($client);
        $apiKeyInput = $this->pullValidatedAiApiKey($request);
        $validated = $request->validate([
            'settings' => ['required', 'array:provider,model,enabled,privacy_mode,allowed_roles,daily_limit,monthly_token_cap,consent_accepted'],
            'settings.provider' => ['required', 'in:openai,anthropic,xai,gemini'],
            'settings.model' => ['required', 'string', 'max:120'],
            'settings.enabled' => ['required', 'boolean'],
            'settings.privacy_mode' => ['required', 'in:mask,aggregate_only,full'],
            'settings.allowed_roles' => ['required', 'array', 'min:1'],
            'settings.allowed_roles.*' => ['required', 'in:admin,deo,viewer'],
            'settings.daily_limit' => ['required', 'integer', 'between:1,1000'],
            'settings.monthly_token_cap' => ['required', 'integer', 'between:1000,10000000'],
            'settings.consent_accepted' => ['required', 'boolean'],
            'remove_ai_api_key' => ['nullable', 'boolean'],
        ]);
        $validated['ai_api_key'] = $apiKeyInput;
        $values = $validated['settings'];
        $apiKey = filled($validated['ai_api_key'] ?? null) ? $validated['ai_api_key'] : $client->ai_api_key;

        if (blank($apiKey) || $request->boolean('remove_ai_api_key')) {
            throw ValidationException::withMessages([
                'ai_api_key' => 'Enter an API key before testing the provider connection.',
            ]);
        }

        if ($values['enabled'] && ! $values['consent_accepted']) {
            throw ValidationException::withMessages([
                'settings.consent_accepted' => 'Accept the AI data-processing notice before enabling the AI Agent.',
            ]);
        }

        try {
            $response = $this->aiModelsRequest($values['provider'], $apiKey);
        } catch (ConnectionException) {
            return back()->withErrors([
                'ai_api_key' => 'The provider could not be reached. Check the connection and try again.',
            ])->withInput();
        }

        if (! $response->successful()) {
            Log::warning('Client AI provider connection test failed.', [
                'client_id' => $client->id,
                'provider' => $values['provider'],
                'status' => $response->status(),
            ]);

            return back()->withErrors([
                'ai_api_key' => 'The provider rejected the connection. Verify the API key and provider.',
            ])->withInput();
        }

        $oldValues = $this->settingsSnapshot($database, 'ai', $client);
        $values['connection_verified_at'] = now()->toIso8601String();
        $this->storeSettingGroup($database, 'ai', $values);

        if ($apiKey !== $client->ai_api_key) {
            $client->ai_api_key = $apiKey;
            $client->save();
        }

        $this->recordSettingsAudit($request, $database, $client, 'ai', $oldValues, $this->settingsSnapshot($database, 'ai', $client));

        return back()->with('success', 'Provider connection verified. AI settings have been saved.');
    }

    private function pullValidatedAiApiKey(Request $request): ?string
    {
        $apiKey = $request->input('ai_api_key');
        $request->request->remove('ai_api_key');

        if ($apiKey === null || $apiKey === '') {
            return null;
        }

        return Validator::make(
            ['ai_api_key' => $apiKey],
            ['ai_api_key' => ['required', 'string', 'max:500']],
        )->validate()['ai_api_key'];
    }

    private function settingsValidationRules(string $section, Connection $database): array
    {
        $roleKeys = implode(',', self::ACCOUNTING_ROLE_KEYS);

        return match ($section) {
            'profile' => [
                'section' => ['required', 'in:profile'],
                'settings' => ['required', 'array:firm_name_ur,firm_name_en,proprietor_name,address,phone,contacts'],
                'settings.firm_name_ur' => ['nullable', 'required_without:settings.firm_name_en', 'string', 'max:255'],
                'settings.firm_name_en' => ['nullable', 'required_without:settings.firm_name_ur', 'string', 'max:255'],
                'settings.proprietor_name' => ['nullable', 'string', 'max:255'],
                'settings.address' => ['nullable', 'string', 'max:500'],
                'settings.phone' => ['nullable', 'string', 'max:30'],
                'settings.contacts' => ['required', 'array', 'max:3'],
                'settings.contacts.*' => ['required', 'array:name,phone,show_on_bills,show_on_reports'],
                'settings.contacts.*.name' => ['nullable', 'required_with:settings.contacts.*.phone', 'string', 'max:100'],
                'settings.contacts.*.phone' => ['nullable', 'required_with:settings.contacts.*.name', 'string', 'max:30'],
                'settings.contacts.*.show_on_bills' => ['required', 'boolean'],
                'settings.contacts.*.show_on_reports' => ['required', 'boolean'],
                'logo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            ],
            'regional' => [
                'section' => ['required', 'in:regional'],
                'settings' => ['required', 'array:timezone,date_format,number_format,language'],
                'settings.timezone' => ['required', 'timezone'],
                'settings.date_format' => ['required', 'in:d-m-Y,Y-m-d,m/d/Y'],
                'settings.number_format' => ['required', 'in:western,indian'],
                'settings.language' => ['required', 'in:en,ur'],
            ],
            'accounting' => [
                'section' => ['required', 'in:accounting'],
                'settings' => ['required', 'array:roles'],
                'settings.roles' => ['required', 'array:'.$roleKeys],
                ...collect(self::ACCOUNTING_ROLE_KEYS)
                    ->mapWithKeys(fn (string $key): array => [
                        'settings.roles.'.$key => ['nullable', 'integer', 'exists:client_portal.accounts,id'],
                    ])->all(),
            ],
            'users_security' => [
                'section' => ['required', 'in:users_security'],
                'settings' => ['required', 'array:password_min_length,password_expiry_days,session_timeout_minutes,require_2fa_admin,lockout_threshold'],
                'settings.password_min_length' => ['required', 'integer', 'between:8,128'],
                'settings.password_expiry_days' => ['required', 'integer', 'between:0,365'],
                'settings.session_timeout_minutes' => ['required', 'integer', 'between:5,1440'],
                'settings.require_2fa_admin' => ['required', 'boolean'],
                'settings.lockout_threshold' => ['required', 'integer', 'between:3,20'],
            ],
            'printing' => [
                'section' => ['required', 'in:printing'],
                'settings' => ['required', 'array:a4_template,thermal_template,logo_enabled,language,average_bill,custom_footer'],
                'settings.a4_template' => ['required', 'in:standard,compact,detailed'],
                'settings.thermal_template' => ['required', 'in:58mm,80mm'],
                'settings.logo_enabled' => ['required', 'boolean'],
                'settings.language' => ['required', 'in:en,ur,bilingual'],
                'settings.average_bill' => ['required', 'boolean'],
                'settings.custom_footer' => ['nullable', 'string', 'max:500'],
            ],
            'backup' => [
                'section' => ['required', 'in:backup'],
                'settings' => ['required', 'array:schedule,retention,offsite_path,encryption_enabled'],
                'settings.schedule' => ['required', 'in:daily,weekly,off'],
                'settings.retention' => ['required', 'integer', 'between:1,365'],
                'settings.offsite_path' => ['nullable', 'string', 'max:255'],
                'settings.encryption_enabled' => ['required', 'boolean'],
            ],
            'notifications' => [
                'section' => ['required', 'in:notifications'],
                'settings' => ['required', 'array:failed_backup,ledger_verification,credit_limit,period_closing,email_enabled,whatsapp_enabled'],
                'settings.failed_backup' => ['required', 'boolean'],
                'settings.ledger_verification' => ['required', 'boolean'],
                'settings.credit_limit' => ['required', 'boolean'],
                'settings.period_closing' => ['required', 'boolean'],
                'settings.email_enabled' => ['required', 'boolean'],
                'settings.whatsapp_enabled' => ['required', 'boolean'],
            ],
            'ai' => [
                'section' => ['required', 'in:ai'],
                'settings' => ['required', 'array:provider,model,enabled,privacy_mode,allowed_roles,daily_limit,monthly_token_cap,consent_accepted'],
                'settings.provider' => ['required', 'in:openai,anthropic,xai,gemini'],
                'settings.model' => ['required', 'string', 'max:120'],
                'settings.enabled' => ['required', 'boolean'],
                'settings.privacy_mode' => ['required', 'in:mask,aggregate_only,full'],
                'settings.allowed_roles' => ['required', 'array', 'min:1'],
                'settings.allowed_roles.*' => ['required', 'in:admin,deo,viewer'],
                'settings.daily_limit' => ['required', 'integer', 'between:1,1000'],
                'settings.monthly_token_cap' => ['required', 'integer', 'between:1000,10000000'],
                'settings.consent_accepted' => ['required', 'boolean'],
                'remove_ai_api_key' => ['nullable', 'boolean'],
            ],
            'updates' => [
                'section' => ['required', 'in:updates'],
                'settings' => ['required', 'array:channel,approval_mode'],
                'settings.channel' => ['required', 'in:stable,beta'],
                'settings.approval_mode' => ['required', 'in:automatic,admin_approval'],
            ],
            default => throw ValidationException::withMessages([
                'section' => 'This Settings section cannot be updated.',
            ]),
        };
    }

    private function aiChatRequest(string $provider, string $apiKey, string $model, string $message): Response
    {
        $request = Http::acceptJson()->timeout(30);

        return match ($provider) {
            'openai' => $request->withToken($apiKey)->post(config('services.openai.endpoint'), [
                'model' => $model,
                'messages' => [['role' => 'user', 'content' => $message]],
            ]),
            'xai' => $request->withToken($apiKey)->post('https://api.x.ai/v1/chat/completions', [
                'model' => $model,
                'messages' => [['role' => 'user', 'content' => $message]],
            ]),
            'anthropic' => $request->withHeaders([
                'x-api-key' => $apiKey,
                'anthropic-version' => '2023-06-01',
            ])->post('https://api.anthropic.com/v1/messages', [
                'model' => $model,
                'max_tokens' => 1024,
                'messages' => [['role' => 'user', 'content' => $message]],
            ]),
            'gemini' => $request->withHeaders(['x-goog-api-key' => $apiKey])
                ->post('https://generativelanguage.googleapis.com/v1beta/models/'.rawurlencode($model).':generateContent', [
                    'contents' => [['parts' => [['text' => $message]]]],
                ]),
        };
    }

    private function aiReplyText(Response $response, string $provider): ?string
    {
        if (in_array($provider, ['openai', 'xai'], true)) {
            return $response->json('choices.0.message.content');
        }

        if ($provider === 'anthropic') {
            $text = collect($response->json('content', []))
                ->where('type', 'text')
                ->pluck('text')
                ->filter(fn ($value): bool => is_string($value))
                ->implode("\n");

            return $text === '' ? null : $text;
        }

        return $response->json('candidates.0.content.parts.0.text');
    }

    private function updateLegacySettings(Request $request, Client $client, Connection $database): RedirectResponse
    {
        $apiKey = $this->pullValidatedAiApiKey($request);
        $validated = $request->validate([
            'firm_name' => ['nullable', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:30'],
            'phone_2' => ['nullable', 'string', 'max:30'],
            'phone_3' => ['nullable', 'string', 'max:30'],
            'address' => ['nullable', 'string', 'max:500'],
            'remove_ai_api_key' => ['nullable', 'boolean'],
        ]);
        $validated['ai_api_key'] = $apiKey;
        $oldValues = $this->settingsSnapshot($database, 'profile', $client);
        $oldAiValues = $this->settingsSnapshot($database, 'ai', $client);

        foreach (['firm_name', 'phone', 'phone_2', 'phone_3', 'address'] as $key) {
            if (array_key_exists($key, $validated)) {
                $this->storeSetting($database, $key, $validated[$key]);
            }
        }

        if ($request->boolean('remove_ai_api_key')) {
            $client->ai_api_key = null;
            $client->save();
        } elseif (filled($validated['ai_api_key'] ?? null)) {
            $client->ai_api_key = $validated['ai_api_key'];
            $client->save();
        }

        $this->recordSettingsAudit($request, $database, $client, 'profile', $oldValues, $this->settingsSnapshot($database, 'profile', $client));
        if ($request->boolean('remove_ai_api_key') || filled($validated['ai_api_key'] ?? null)) {
            $this->recordSettingsAudit($request, $database, $client, 'ai', $oldAiValues, $this->settingsSnapshot($database, 'ai', $client));
        }

        return back()->with('success', 'Settings saved successfully.');
    }

    private function saveProfileSettings(Request $request, Client $client, Connection $database, array $values): void
    {
        $profile = $values;
        $profile['logo_path'] = $this->readSettingGroup($database, 'profile')['logo_path'] ?? null;

        if ($request->hasFile('logo')) {
            $profile['logo_path'] = $request->file('logo')->storePublicly(
                'client-settings/'.$client->slug,
                'public',
            );
        }

        $this->storeSettingGroup($database, 'profile', $profile);
        $legacyValues = [
            'firm_name' => $values['firm_name_ur'] ?: $values['firm_name_en'],
            'firm_name_en' => $values['firm_name_en'],
            'proprietor_name' => $values['proprietor_name'],
            'address' => $values['address'],
            'phone' => $values['phone'],
            'phone_2' => $values['contacts'][0]['phone'] ?? null,
            'phone_3' => $values['contacts'][1]['phone'] ?? null,
        ];

        foreach ($legacyValues as $key => $value) {
            $this->storeSetting($database, $key, $value);
        }
    }

    private function saveAccountingRoles(Connection $database, array $roles): void
    {
        if (! $database->getSchemaBuilder()->hasTable('account_roles')) {
            throw ValidationException::withMessages([
                'settings' => 'Accounting role mappings are not available in this tenant database.',
            ]);
        }

        $database->transaction(function () use ($database, $roles): void {
            foreach (self::ACCOUNTING_ROLE_KEYS as $roleKey) {
                $accountId = $roles[$roleKey] ?? null;

                if ($accountId === null) {
                    $database->table('account_roles')->where('role_key', $roleKey)->delete();

                    continue;
                }

                $database->table('account_roles')->updateOrInsert(
                    ['role_key' => $roleKey],
                    ['account_id' => $accountId, 'created_at' => now(), 'updated_at' => now()],
                );
            }
        });

        $this->storeSettingGroup($database, 'accounting', ['roles' => $roles]);
    }

    private function saveAiSettings(Request $request, Client $client, Connection $database, array $validated): void
    {
        $values = $validated['settings'];
        $currentSettings = $this->readSettingGroup($database, 'ai');
        $newApiKey = $validated['ai_api_key'] ?? null;
        $removeApiKey = $request->boolean('remove_ai_api_key');
        $apiKeyChanged = filled($newApiKey) && $newApiKey !== $client->ai_api_key;
        $providerChanged = ($currentSettings['provider'] ?? null) !== $values['provider'];

        if ($values['enabled'] && ! $values['consent_accepted']) {
            throw ValidationException::withMessages([
                'settings.consent_accepted' => 'Accept the AI data-processing notice before enabling the AI Agent.',
            ]);
        }

        if ($removeApiKey && $values['enabled']) {
            throw ValidationException::withMessages([
                'settings.enabled' => 'The AI Agent cannot be enabled while its API key is being removed.',
            ]);
        }

        if ($apiKeyChanged || $providerChanged) {
            $values['connection_verified_at'] = null;
        } else {
            $values['connection_verified_at'] = $currentSettings['connection_verified_at'] ?? null;
        }

        if ($values['enabled'] && (blank($newApiKey) && blank($client->ai_api_key) || blank($values['connection_verified_at']))) {
            throw ValidationException::withMessages([
                'settings.enabled' => 'Save and verify a provider connection before enabling the AI Agent.',
            ]);
        }

        if ($removeApiKey) {
            $client->ai_api_key = null;
            $client->save();
            $values['connection_verified_at'] = null;
        } elseif ($apiKeyChanged) {
            $client->ai_api_key = $newApiKey;
            $client->save();
        }

        $this->storeSettingGroup($database, 'ai', $values);
    }

    private function readSettingGroup(Connection $database, string $section): array
    {
        $value = $database->table('settings')->where('key', 'settings_'.$section)->value('value');
        $decoded = is_string($value) ? json_decode($value, true) : null;

        return is_array($decoded) ? $decoded : [];
    }

    private function storeSettingGroup(Connection $database, string $section, array $values): void
    {
        $this->storeSetting(
            $database,
            'settings_'.$section,
            json_encode($values, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
        );
    }

    private function storeSetting(Connection $database, string $key, ?string $value): void
    {
        $setting = $database->table('settings')->where('key', $key)->first();

        if ($setting) {
            $database->table('settings')->where('id', $setting->id)->update([
                'value' => $value,
                'updated_at' => now(),
            ]);

            return;
        }

        $database->table('settings')->insert([
            'key' => $key,
            'value' => $value,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    private function settingsSnapshot(Connection $database, string $section, ?Client $client = null): array
    {
        $values = $this->readSettingGroup($database, $section);

        if ($section === 'profile') {
            foreach (['firm_name', 'firm_name_en', 'proprietor_name', 'address', 'phone', 'phone_2', 'phone_3'] as $key) {
                $values[$key] = $database->table('settings')->where('key', $key)->value('value');
            }
        } elseif ($section === 'accounting' && $database->getSchemaBuilder()->hasTable('account_roles')) {
            $values['roles'] = $database->table('account_roles')->pluck('account_id', 'role_key')->all();
        } elseif ($section === 'ai') {
            $values['api_key_configured'] = filled($client?->ai_api_key);
            $values['api_key_last_four'] = filled($client?->ai_api_key)
                ? substr($client->ai_api_key, -4)
                : null;
        }

        return $values;
    }

    private function recordSettingsAudit(
        Request $request,
        Connection $database,
        Client $client,
        string $section,
        array $oldValues,
        array $newValues,
    ): void {
        $clientPortalUserId = $request->attributes->get('clientPortalUserId');
        $actor = 'Owner (client ID '.$client->id.')';
        if ($clientPortalUserId !== null && $database->getSchemaBuilder()->hasTable('client_users')) {
            $user = $database->table('client_users')
                ->where('id', $clientPortalUserId)
                ->first(['name', 'role']);
            if ($user !== null) {
                $actor = (self::CLIENT_USER_ROLES[$user->role] ?? 'User').' '.$user->name;
            }
        }

        $audit = [
            'section' => $section,
            'actor' => $actor,
            'changed_at' => now()->toIso8601String(),
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
            'old_values' => $oldValues,
            'new_values' => $newValues,
        ];
        $key = 'settings_audit_'.now()->format('YmdHisv').'_'.Str::uuid();

        $this->storeSetting(
            $database,
            $key,
            json_encode($audit, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
        );
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function settingsAuditEntries(Connection $database): array
    {
        return $database->table('settings')
            ->where('key', 'like', 'settings_audit_%')
            ->orderByDesc('id')
            ->get(['value'])
            ->map(function (object $row): array {
                $audit = json_decode((string) $row->value, true) ?: [];
                $oldValues = is_array($audit['old_values'] ?? null) ? $audit['old_values'] : [];
                $newValues = is_array($audit['new_values'] ?? null) ? $audit['new_values'] : [];
                $fields = array_unique([...array_keys($oldValues), ...array_keys($newValues)]);
                $changes = [];

                foreach ($fields as $field) {
                    $before = $oldValues[$field] ?? null;
                    $after = $newValues[$field] ?? null;
                    if ($before === $after) {
                        continue;
                    }

                    $changes[] = [
                        'field' => Str::headline((string) $field),
                        'before' => $this->formatAuditValue($before),
                        'after' => $this->formatAuditValue($after),
                    ];
                }

                return [...$audit, 'changes' => $changes];
            })
            ->all();
    }

    private function formatAuditValue(mixed $value): string
    {
        if (is_array($value)) {
            return collect($value)
                ->map(fn (mixed $item, string|int $key): string => (is_string($key) ? Str::headline($key).': ' : '')
                    .$this->formatAuditValue($item))
                ->implode(', ');
        }

        if (is_bool($value)) {
            return $value ? 'Enabled' : 'Disabled';
        }

        return filled($value) ? (string) $value : 'Not set';
    }

    private function hasPostedEntries(Connection $database): bool
    {
        $schema = $database->getSchemaBuilder();

        if ($schema->hasTable('ledger_txns') && $database->table('ledger_txns')->exists()) {
            return true;
        }

        foreach (['bills', 'vouchers'] as $table) {
            if ($schema->hasTable($table) && $database->table($table)->where('status', 'posted')->exists()) {
                return true;
            }
        }

        return false;
    }

    private function settingsHealthChecks(Connection $database, array $settingsGroups, array $accountRoles, iterable $chargeHeads): array
    {
        $missingRoles = array_values(array_filter(
            self::ACCOUNTING_ROLE_KEYS,
            fn (string $roleKey): bool => empty($accountRoles[$roleKey]),
        ));
        $chargeHeadAccountsReady = true;
        $hasChargeHeads = false;

        foreach ($chargeHeads as $chargeHead) {
            $hasChargeHeads = true;

            if (empty($chargeHead->account_id)) {
                $chargeHeadAccountsReady = false;

                break;
            }
        }
        $chargeHeadAccountsReady = $hasChargeHeads && $chargeHeadAccountsReady;

        $schema = $database->getSchemaBuilder();
        $ledgerBalanced = null;

        if ($schema->hasTable('ledger_entries')) {
            $ledgerBalanced = ! $database->table('ledger_entries')
                ->select('ledger_txn_id')
                ->groupBy('ledger_txn_id')
                ->havingRaw('SUM(debit) <> SUM(credit)')
                ->exists();
        }

        $lastBackup = $settingsGroups['backup']['last_result_at'] ?? null;
        $backupRecent = filled($lastBackup)
            && Carbon::parse($lastBackup)->greaterThanOrEqualTo(now()->subHours(48));

        return [
            [
                'label' => 'Accounting roles',
                'detail' => $missingRoles === [] ? 'All required roles are mapped.' : 'Missing mappings: '.implode(', ', $missingRoles),
                'healthy' => $missingRoles === [],
            ],
            [
                'label' => 'Charge head accounts',
                'detail' => ! $hasChargeHeads
                    ? 'No charge heads are configured.'
                    : ($chargeHeadAccountsReady ? 'Every charge head has a ledger account.' : 'One or more charge heads need a ledger account.'),
                'healthy' => $chargeHeadAccountsReady,
            ],
            [
                'label' => 'Recent backup',
                'detail' => $backupRecent ? 'A backup completed within the last 48 hours.' : 'No successful backup is recorded within the last 48 hours.',
                'healthy' => $backupRecent,
            ],
            [
                'label' => 'Timezone',
                'detail' => $settingsGroups['regional']['timezone'] ?? 'Asia/Karachi',
                'healthy' => filled($settingsGroups['regional']['timezone'] ?? 'Asia/Karachi'),
            ],
            [
                'label' => 'Ledger balance',
                'detail' => $ledgerBalanced === null
                    ? 'Ledger verification is not available in this database.'
                    : ($ledgerBalanced ? 'All posted transactions are balanced.' : 'One or more transactions are out of balance.'),
                'healthy' => $ledgerBalanced === true,
            ],
        ];
    }

    private function aiModelsRequest(string $provider, string $apiKey): Response
    {
        $request = Http::acceptJson()->timeout(12);

        return match ($provider) {
            'openai' => $request->withToken($apiKey)->get('https://api.openai.com/v1/models'),
            'xai' => $request->withToken($apiKey)->get('https://api.x.ai/v1/models'),
            'anthropic' => $request->withHeaders([
                'x-api-key' => $apiKey,
                'anthropic-version' => '2023-06-01',
            ])->get('https://api.anthropic.com/v1/models?limit=1'),
            'gemini' => $request->withHeaders(['x-goog-api-key' => $apiKey])
                ->get('https://generativelanguage.googleapis.com/v1beta/models'),
        };
    }

    public function chat(Request $request): JsonResponse
    {
        $client = $this->client($request);
        $database = $this->databases->connection($client);
        $aiSettings = $this->readSettingGroup($database, 'ai');
        $validated = $request->validate([
            'message' => ['required', 'string', 'max:2000'],
        ]);

        if (blank($client->ai_api_key) || ! (bool) ($aiSettings['enabled'] ?? false) || blank($aiSettings['connection_verified_at'] ?? null)) {
            return response()->json(['reply' => 'The AI Agent is not enabled or its provider connection has not been verified.'], 422);
        }

        if (! in_array('admin', $aiSettings['allowed_roles'] ?? [], true)) {
            return response()->json(['reply' => 'Your role is not allowed to use the AI Agent.'], 403);
        }

        try {
            $response = $this->aiChatRequest(
                $aiSettings['provider'] ?? 'openai',
                $client->ai_api_key,
                $aiSettings['model'] ?? config('services.openai.model'),
                $validated['message'],
            );
        } catch (ConnectionException $exception) {
            Log::warning('Client AI provider connection failed.', [
                'client_id' => $client->id,
                'provider' => $aiSettings['provider'] ?? 'openai',
            ]);

            return response()->json(['reply' => 'The AI provider could not be reached.'], 502);
        }

        if (! $response->successful()) {
            Log::warning('Client AI provider rejected a request.', [
                'client_id' => $client->id,
                'provider' => $aiSettings['provider'] ?? 'openai',
                'status' => $response->status(),
            ]);

            return response()->json(['reply' => 'The AI provider rejected the request.'], 502);
        }

        $reply = $this->aiReplyText($response, $aiSettings['provider'] ?? 'openai');
        if (! is_string($reply) || trim($reply) === '') {
            Log::warning('Client AI provider returned an empty response.', ['client_id' => $client->id]);

            return response()->json(['reply' => 'The AI provider returned an empty response.'], 502);
        }

        return response()->json(['reply' => $reply]);
    }

    public function portalProfile(Request $request, Client $client): array
    {
        return $this->resolvePortalProfile($this->databases->connection($client), $client, $request);
    }

    private function resolvePortalProfile(Connection $database, Client $client, Request $request): array
    {
        $clientUserId = $request->attributes->get('clientPortalUserId');
        if ($clientUserId !== null && $database->getSchemaBuilder()->hasTable('client_users')) {
            $columns = ['id', 'name', 'email', 'role'];
            if ($database->getSchemaBuilder()->hasColumn('client_users', 'avatar_path')) {
                $columns[] = 'avatar_path';
            }
            $user = $database->table('client_users')
                ->where('id', $clientUserId)
                ->where('is_active', true)
                ->first($columns);
            abort_if($user === null, 404);
            $avatarPath = $user->avatar_path ?? null;

            return [
                'name' => $user->name,
                'email' => $user->email,
                'role' => self::CLIENT_USER_ROLES[$user->role] ?? ($user->role === 'deo' ? 'Data Entry Operator' : 'Staff'),
                'avatar_path' => $avatarPath,
                'avatar_url' => filled($avatarPath) ? Storage::disk('public')->url($avatarPath) : null,
            ];
        }

        $ownerProfile = $this->readPortalOwnerProfile($database, $client);
        $avatarPath = $ownerProfile['avatar_path'];

        return [
            'name' => $ownerProfile['name'],
            'email' => $client->admin_email,
            'role' => 'Owner',
            'avatar_path' => $avatarPath,
            'avatar_url' => filled($avatarPath) ? Storage::disk('public')->url($avatarPath) : null,
        ];
    }

    /**
     * @return array{name: string, avatar_path: ?string}
     */
    private function readPortalOwnerProfile(Connection $database, Client $client): array
    {
        $storedProfile = $database->getSchemaBuilder()->hasTable('settings')
            ? $database->table('settings')->where('key', 'client_portal_owner_profile')->value('value')
            : null;
        $profile = is_string($storedProfile) ? json_decode($storedProfile, true) : null;

        return [
            'name' => is_array($profile) && filled($profile['name'] ?? null)
                ? (string) $profile['name']
                : (string) ($client->proprietor_name ?: ($client->username ?: $client->name)),
            'avatar_path' => is_array($profile) && filled($profile['avatar_path'] ?? null)
                ? (string) $profile['avatar_path']
                : null,
        ];
    }

    private function authorizeClientUserManagement(Request $request): string
    {
        return $this->authorizeSettingsManagement($request);
    }

    private function authorizeSettingsManagement(Request $request): string
    {
        $role = (string) $request->attributes->get('clientPortalRole');
        abort_unless(in_array($role, ['owner', 'admin'], true), 403);

        return $role;
    }

    private function ensureClientUsersTable(Connection $database): void
    {
        $schema = $database->getSchemaBuilder();
        $isReady = $schema->hasTable('client_users')
            && $schema->hasColumn('client_users', 'username')
            && $schema->hasColumn('client_users', 'avatar_path');
        abort_unless($isReady, 503, 'User management is not upgraded for this tenant database.');
    }

    private function ensureUniqueClientUserIdentifiers(
        Connection $database,
        string $email,
        string $username,
        ?int $exceptUserId = null,
    ): void {
        $emailQuery = $database->table('client_users')->whereRaw('LOWER(email) = ?', [$email]);
        $usernameQuery = $database->table('client_users')->whereRaw('LOWER(username) = ?', [$username]);

        if ($exceptUserId !== null) {
            $emailQuery->where('id', '!=', $exceptUserId);
            $usernameQuery->where('id', '!=', $exceptUserId);
        }

        $errors = [];
        if ($emailQuery->exists()) {
            $errors['email'] = 'This email is already in use.';
        }
        if ($usernameQuery->exists()) {
            $errors['username'] = 'This username is already in use.';
        }

        if ($errors !== []) {
            throw ValidationException::withMessages($errors);
        }
    }

    private function ensureAnotherActiveOwner(Connection $database, int $exceptUserId, Client $client): void
    {
        $anotherOwnerExists = $database->table('client_users')
            ->where('is_active', true)
            ->where('role', 'owner')
            ->where('id', '!=', $exceptUserId)
            ->lockForUpdate()
            ->limit(1)
            ->get(['id'])
            ->isNotEmpty();

        if (! $anotherOwnerExists && filled($client->admin_email)) {
            $anotherOwnerExists = true;
        }

        if (! $anotherOwnerExists) {
            throw ValidationException::withMessages([
                'user' => 'At least one active Owner must remain in the workspace.',
            ]);
        }
    }

    private function clientUserPasswordMinimum(Connection $database): int
    {
        $value = $database->table('settings')->where('key', 'settings_users_security')->value('value');
        $settings = is_string($value) ? json_decode($value, true) : null;

        return max(8, min(128, (int) (is_array($settings) ? ($settings['password_min_length'] ?? 12) : 12)));
    }

    private function redirectToClientUsers(Client $client): RedirectResponse
    {
        return redirect()->route('client.portal.settings', [
            'slug' => $client->slug,
            'section' => 'users_security',
        ]);
    }

    private function client(Request $request): Client
    {
        $client = $request->attributes->get('clientPortalClient');

        abort_unless($client instanceof Client, 404);

        return $client;
    }

    private function nextDocumentNumber(Connection $database, string $documentType): string
    {
        $sequence = $database->table('doc_sequences')
            ->where('doc_type', $documentType)
            ->lockForUpdate()
            ->first();

        if (! $sequence) {
            throw ValidationException::withMessages([
                'document' => 'اس دستاویز کی نمبرنگ ترتیب موجود نہیں۔',
            ]);
        }

        $database->table('doc_sequences')
            ->where('id', $sequence->id)
            ->update([
                'current_number' => $sequence->current_number + 1,
                'updated_at' => now(),
            ]);

        return $sequence->prefix.$sequence->current_number;
    }

    private function postRoute(string $page): ?string
    {
        return match ($page) {
            'accounts.create' => 'client.portal.accounts.store',
            'items.create' => 'client.portal.items.store',
            'bills.sale' => 'client.portal.bills.sale.store',
            'vouchers.debit' => 'client.portal.vouchers.debit.store',
            'vouchers.credit' => 'client.portal.vouchers.credit.store',
            'vouchers.agrai' => 'client.portal.vouchers.agrai.store',
            'vouchers.jv' => 'client.portal.vouchers.jv.store',
            'settings' => 'client.portal.settings.update',
            default => null,
        };
    }
}
