<?php

namespace App\Http\Controllers\Client;

use App\Http\Controllers\Controller;
use App\Models\Client;
use App\Services\ClientPortalDatabase;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class AccountController extends Controller
{
    public function __construct(private ClientPortalDatabase $databases) {}

    public function index(Request $request): View
    {
        return $this->create($request);
    }

    public function create(Request $request): View
    {
        $client = $request->attributes->get('clientPortalClient');
        abort_unless($client instanceof Client, 404);

        $db = $this->databases->connection($client);
        $hasMarfatAccountColumn = Schema::connection('client_portal')->hasColumn('accounts', 'marfat_account_id');

        $accountTypes = $db->table('account_types')
            ->orderByRaw("CASE WHEN name_en = 'Customer' THEN 0 ELSE 1 END")
            ->orderBy('name_en')
            ->get();
        $recoveryGroups = $db->table('recovery_groups')
            ->whereIn('name_en', ['New', 'Dead'])
            ->orderByRaw("CASE WHEN name_en = 'New' THEN 0 ELSE 1 END")
            ->get();

        $nextCode = 100;
        if (Schema::connection('client_portal')->hasTable('doc_sequences')) {
            $nextCode = (int) ($db->table('doc_sequences')
                ->where('doc_type', 'account:user')
                ->value('current_number') ?? 100);
        }
        while ($db->table('accounts')->where('code', (string) $nextCode)->exists()) {
            $nextCode++;
        }

        // Cities list from existing accounts
        $cities = $db->table('accounts')
            ->whereNotNull('city')
            ->where('city', '!=', '')
            ->distinct()
            ->orderBy('city')
            ->pluck('city');

        // Existing accounts list (latest first, limit 200)
        $accountsQuery = $db->table('accounts as a')
            ->join('account_types as t', 't.id', '=', 'a.account_type_id')
            ->leftJoin('recovery_groups as r', 'r.id', '=', 'a.recovery_group_id')
            ->where('a.is_active', true)
            ->orderByDesc('a.id')
            ->limit(200)
            ->select([
                'a.id',
                'a.code',
                'a.name_ur',
                'a.name_en',
                'a.city',
                'a.phone',
                'a.commission_pct',
                'a.account_type_id',
                'a.recovery_group_id',
                't.name_en as type_en',
                't.name_ur as type_ur',
                'r.name_en as recovery_group',
                'a.opening_debit',
                'a.opening_credit',
                'a.created_at',
            ]);
        if ($hasMarfatAccountColumn) {
            $accountsQuery->addSelect('a.marfat_account_id');
        }
        $accounts = $accountsQuery->get();
        $marfatAccounts = $db->table('accounts')
            ->where('is_active', true)
            ->orderBy('code')
            ->get(['id', 'code', 'name_ur']);

        return view('portal.accounts.create', compact(
            'client', 'accountTypes', 'recoveryGroups', 'marfatAccounts', 'hasMarfatAccountColumn',
            'nextCode', 'cities', 'accounts'
        ));
    }

    public function lookup(Request $request)
    {
        $client = $request->attributes->get('clientPortalClient');
        abort_unless($client instanceof Client, 404);

        $validated = $request->validate([
            'code' => ['required', 'string', 'max:20'],
        ]);
        $code = trim($validated['code']);

        $accountQuery = $this->databases->connection($client)
            ->table('accounts')
            ->where('code', $code);
        $accountColumns = [
            'id',
            'code',
            'account_type_id',
            'recovery_group_id',
            'name_ur',
            'name_en',
            'city',
            'phone',
            'commission_pct',
            'bank_details',
            'opening_credit',
            'opening_debit',
            'created_at',
        ];
        if (Schema::connection('client_portal')->hasColumn('accounts', 'marfat_account_id')) {
            $accountColumns[] = 'marfat_account_id';
        }
        $account = $accountQuery->first($accountColumns);

        if ($account !== null) {
            $account->created_date = substr((string) $account->created_at, 0, 10);
            $account->opening_balance_side = (float) $account->opening_credit > 0
                ? 'jama'
                : ((float) $account->opening_debit > 0 ? 'banam' : 'jama');
            $account->opening_balance = (float) $account->opening_credit > 0
                ? $account->opening_credit
                : $account->opening_debit;
            unset($account->opening_credit, $account->opening_debit);
        }

        return response()->json(['account' => $account]);
    }

    public function store(Request $request): RedirectResponse
    {
        $client = $request->attributes->get('clientPortalClient');
        abort_unless($client instanceof Client, 404);

        $db = $this->databases->connection($client);

        $validated = $request->validate([
            'code' => ['required', 'string', 'max:20'],
            'created_date' => ['nullable', 'date'],
            'account_type_id' => ['required', 'integer'],
            'recovery_group_id' => ['nullable', 'integer'],
            'name_en' => ['nullable', 'string', 'max:255'],
            'name_ur' => ['required', 'string', 'max:255'],
            'city' => ['nullable', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:20'],
            'commission_pct' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'bank_details' => ['nullable', 'string', 'max:500'],
            'opening_balance' => ['nullable', 'numeric', 'min:0'],
            'opening_balance_side' => ['required', 'in:jama,banam'],
            'marfat_account_id' => ['nullable', 'integer', 'exists:client_portal.accounts,id'],
        ]);
        if (! Schema::connection('client_portal')->hasColumn('accounts', 'marfat_account_id')) {
            unset($validated['marfat_account_id']);
        }
        $validated['code'] = trim($validated['code']);
        $openingBalance = $validated['opening_balance'] ?? 0;

        $accountData = [
            'code' => $validated['code'],
            'account_type_id' => (int) $validated['account_type_id'],
            'recovery_group_id' => ! empty($validated['recovery_group_id']) ? (int) $validated['recovery_group_id'] : null,
            'name_en' => $validated['name_en'] ?? null,
            'name_ur' => $validated['name_ur'],
            'city' => $validated['city'] ?? null,
            'phone' => $validated['phone'] ?? null,
            'commission_pct' => $validated['commission_pct'] ?? 0,
            'bank_details' => $validated['bank_details'] ?? null,
            'opening_credit' => $validated['opening_balance_side'] === 'jama' ? $openingBalance : 0,
            'opening_debit' => $validated['opening_balance_side'] === 'banam' ? $openingBalance : 0,
            'created_at' => isset($validated['created_date'])
                ? Carbon::parse($validated['created_date'])->startOfDay()
                : now(),
            'updated_at' => now(),
        ];
        if (array_key_exists('marfat_account_id', $validated)) {
            $accountData['marfat_account_id'] = $validated['marfat_account_id'] ?: null;
        }

        $existingAccount = $db->table('accounts')
            ->where('code', $validated['code'])
            ->first(['id']);

        if ($existingAccount !== null) {
            if (($accountData['marfat_account_id'] ?? null) !== null
                && (int) $accountData['marfat_account_id'] === (int) $existingAccount->id) {
                throw ValidationException::withMessages([
                    'marfat_account_id' => 'ایک کھاتہ اپنی معرفت خود نہیں ہو سکتا۔',
                ]);
            }

            $db->table('accounts')
                ->where('id', $existingAccount->id)
                ->update($accountData);

            return redirect()
                ->route('client.portal.accounts.create', ['slug' => $client->slug])
                ->with('success', 'کھاتے کی تفصیلات کامیابی سے اپ ڈیٹ ہوگئیں۔');
        }

        try {
            $db->transaction(function () use ($db, $accountData, $validated): void {
                if (ctype_digit($validated['code'])) {
                    if (! Schema::connection('client_portal')->hasTable('doc_sequences')) {
                        throw ValidationException::withMessages([
                            'code' => 'The account-number sequence is not configured for this tenant.',
                        ]);
                    }

                    $sequence = $db->table('doc_sequences')
                        ->where('doc_type', 'account:user')
                        ->lockForUpdate()
                        ->first();
                    if ($sequence === null) {
                        throw ValidationException::withMessages([
                            'code' => 'The account-number sequence is not configured for this tenant.',
                        ]);
                    }

                    $nextCode = (int) $sequence->current_number;
                    while ($db->table('accounts')->where('code', (string) $nextCode)->exists()) {
                        $nextCode++;
                    }
                    if ((string) $nextCode !== $validated['code']) {
                        throw ValidationException::withMessages([
                            'code' => 'Use the next available system account number: '.$nextCode.'.',
                        ]);
                    }

                    $db->table('doc_sequences')->where('id', $sequence->id)->update([
                        'current_number' => $nextCode + 1,
                        'updated_at' => now(),
                    ]);
                }

                $db->table('accounts')->insert([
                    ...$accountData,
                    'is_active' => true,
                ]);
            });
        } catch (QueryException $exception) {
            if (! $db->table('accounts')->where('code', $validated['code'])->exists()) {
                throw $exception;
            }

            return back()
                ->withErrors(['code' => 'یہ پارٹی نمبر پہلے سے موجود ہے۔'])
                ->withInput();
        }

        return redirect()
            ->route('client.portal.accounts.create', ['slug' => $client->slug])
            ->with('success', 'کھاتہ کامیابی سے محفوظ ہوگیا۔');
    }

    public function destroy(Request $request, string $slug, string $account): RedirectResponse
    {
        $client = $request->attributes->get('clientPortalClient');
        abort_unless($client instanceof Client, 404);

        $db = $this->databases->connection($client);
        $accounts = $db->table('accounts');

        abort_unless($accounts->where('id', $account)->exists(), 404);

        try {
            $deleted = $accounts->where('id', $account)->delete();
        } catch (QueryException $exception) {
            if (! $this->isForeignKeyConstraintViolation($exception)) {
                throw $exception;
            }

            return redirect()
                ->route('client.portal.accounts.create', ['slug' => $client->slug])
                ->withErrors([
                    'account' => 'یہ کھاتہ پہلے سے لین دین یا سسٹم کی ترتیبات میں استعمال ہو رہا ہے، اس لیے حذف نہیں کیا جا سکتا۔',
                ]);
        }

        abort_unless($deleted > 0, 404);

        return redirect()
            ->route('client.portal.accounts.create', ['slug' => $client->slug])
            ->with('success', 'کھاتہ کامیابی سے حذف ہوگیا۔');
    }

    private function isForeignKeyConstraintViolation(QueryException $exception): bool
    {
        $sqlState = $exception->errorInfo[0] ?? (string) $exception->getCode();
        $driverCode = $exception->errorInfo[1] ?? null;

        return $sqlState === '23503'
            || $driverCode === 1451
            || ($driverCode === 19 && str_contains($exception->getMessage(), 'FOREIGN KEY constraint failed'));
    }
}
