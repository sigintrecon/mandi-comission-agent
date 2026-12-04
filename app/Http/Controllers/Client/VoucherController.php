<?php

namespace App\Http\Controllers\Client;

use App\Http\Controllers\Controller;
use App\Models\Client;
use App\Services\ClientPortalDatabase;
use App\Services\VoucherLedger;
use Illuminate\Database\Connection;
use Illuminate\Database\Query\Builder;
use Illuminate\Database\Query\JoinClause;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class VoucherController extends Controller
{
    public function __construct(
        private ClientPortalDatabase $databases,
        private VoucherLedger $ledger,
    ) {}

    public function index(Request $request): View
    {
        return $this->voucherPage($request, 'debit');
    }

    public function creditIndex(Request $request): View
    {
        return $this->voucherPage($request, 'credit');
    }

    public function agraiIndex(Request $request): View
    {
        return $this->voucherPage($request, 'agrai');
    }

    private function voucherPage(Request $request, string $voucherType): View
    {
        $client = $this->client($request);
        $database = $this->databases->connection($client);
        $accountsQuery = $database->table('accounts as a')
            ->where('a.is_active', true)
            ->orderBy('a.code')
            ->when($voucherType === 'agrai', function (Builder $query): void {
                $query->join('account_types as at', 'at.id', '=', 'a.account_type_id')
                    ->whereIn('at.name_en', ['Customer', 'Cash']);
            })
            ->select([
                'a.id',
                'a.code',
                'a.name_ur',
                'a.name_en',
            ]);
        if (Schema::connection('client_portal')->hasColumn('accounts', 'marfat_account_id')) {
            $accountsQuery
                ->leftJoin('accounts as m', 'm.id', '=', 'a.marfat_account_id')
                ->addSelect([
                    'a.marfat_account_id',
                    'm.code as marfat_account_code',
                    'm.name_ur as marfat_account_name',
                ]);
        }
        $accounts = $accountsQuery->get();
        $today = now()->toDateString();
        $todayVouchers = $database->table('vouchers as v')
            ->leftJoin('accounts as a', 'a.id', '=', 'v.account_id')
            ->leftJoin('accounts as m', 'm.id', '=', 'v.marfat_account_id')
            ->when($voucherType === 'agrai', function (Builder $query): void {
                $query->join('account_types as at', 'at.id', '=', 'a.account_type_id')
                    ->whereIn('at.name_en', ['Customer', 'Cash'])
                    ->where('a.is_active', true);
            })
            ->where('v.voucher_type', $voucherType)
            ->where('v.status', 'posted')
            ->whereDate('v.voucher_date', $today)
            ->orderByDesc('v.id')
            ->get([
                'v.id',
                'v.inv_no',
                'v.voucher_date',
                'v.amount',
                'v.narration',
                'a.code as party_code',
                'a.name_ur as party_name',
                'm.code as marfat_code',
            ]);

        return view('portal.vouchers.debit', [
            'client' => $client,
            'accounts' => $accounts,
            'today' => $today,
            'voucherType' => $voucherType,
            'voucherTitle' => match ($voucherType) {
                'credit' => 'جمع رقم',
                'agrai' => 'وصولی',
                default => 'بنام رقم',
            },
            'todayTableTitle' => $voucherType === 'agrai' ? 'اگراہی- رقم' : null,
            'todayVouchers' => $todayVouchers,
            'todayTotal' => round($todayVouchers->sum(fn (object $voucher): float => abs((float) $voucher->amount)), 2),
            'nextInvoiceNumber' => $this->nextInvoiceNumber($database, $voucherType),
        ]);
    }

    public function partyLedger(Request $request): JsonResponse
    {
        $client = $this->client($request);
        $database = $this->databases->connection($client);
        $validated = $request->validate([
            'account_id' => ['required', 'integer', 'exists:client_portal.accounts,id'],
            'exclude_voucher_id' => ['nullable', 'integer'],
        ]);
        $voucherType = $this->voucherType($request);
        $this->ensureAgraiAccount($database, (int) $validated['account_id'], $voucherType);

        $account = $database->table('accounts as a')
            ->join('account_types as at', 'at.id', '=', 'a.account_type_id')
            ->where('a.id', $validated['account_id'])
            ->first([
                'a.id',
                'a.code',
                'a.name_ur',
                'a.opening_debit',
                'a.opening_credit',
                'at.name_en as account_type',
                'at.normal_balance',
            ]);
        abort_if($account === null, 404);

        $excludeVoucherId = isset($validated['exclude_voucher_id'])
            ? (int) $validated['exclude_voucher_id']
            : null;

        if ($excludeVoucherId !== null) {
            $editableVoucherExists = $database->table('vouchers')
                ->where('id', $excludeVoucherId)
                ->where('voucher_type', $voucherType)
                ->where('status', 'posted')
                ->exists();
            abort_unless($editableVoucherExists, 404);
        }

        $companyIncomeAccountId = $this->companyIncomeAccountId($database);
        $entryQuery = $database->table('ledger_entries as e')
            ->join('ledger_txns as t', 't.id', '=', 'e.ledger_txn_id')
            ->leftJoin('vouchers as v', function (JoinClause $join): void {
                $join->on('v.id', '=', 't.source_id')
                    ->whereIn('t.source_type', ['voucher', 'voucher_reversed', 'voucher_reversal']);
            })
            ->where(function (Builder $query) use ($account, $companyIncomeAccountId): void {
                $query->where('e.account_id', $account->id);

                if ($companyIncomeAccountId !== null && $account->account_type !== 'Cash') {
                    $query->orWhere(function (Builder $agraiQuery) use ($account, $companyIncomeAccountId): void {
                        $agraiQuery->where('e.account_id', $companyIncomeAccountId)
                            ->where('v.voucher_type', 'agrai')
                            ->where('v.account_id', $account->id);
                    });
                }
            });

        if ($excludeVoucherId !== null) {
            $entryQuery->where(function (Builder $query) use ($excludeVoucherId): void {
                $query->where('t.source_type', '!=', 'voucher')
                    ->orWhere('t.source_id', '!=', $excludeVoucherId);
            });
        }

        $entries = $entryQuery
            ->select([
                't.entry_date',
                't.source_type',
                't.source_id',
                't.narration as transaction_narration',
                'v.inv_no',
                'v.voucher_type',
                'v.status as voucher_status',
                'e.account_id as ledger_account_id',
                'e.debit',
                'e.credit',
                'e.narration',
            ])
            ->orderBy('t.entry_date')
            ->orderBy('e.id')
            ->cursor();

        $openingDebit = (float) ($account->opening_debit ?? 0);
        $openingCredit = (float) ($account->opening_credit ?? 0);
        $totalDebit = $openingDebit;
        $totalCredit = $openingCredit;
        $balanceMultiplier = match ($account->normal_balance) {
            'jama' => -1,
            'banam' => 1,
            default => throw new \UnexpectedValueException(
                'The account has an unsupported normal balance side.'
            ),
        };
        $balance = ($openingDebit - $openingCredit) * $balanceMultiplier;
        $ledgerEntries = [];

        foreach ($entries as $entry) {
            $debit = (float) $entry->debit;
            $credit = (float) $entry->credit;
            $balance = round($balance + ($debit - $credit) * $balanceMultiplier, 2);

            if ($entry->source_type !== 'voucher' || $entry->voucher_status !== 'posted') {
                continue;
            }

            $totalDebit = round($totalDebit + $debit, 2);
            $totalCredit = round($totalCredit + $credit, 2);

            if ($entry->voucher_type !== $voucherType) {
                continue;
            }

            $ledgerEntries[] = [
                'inv_no' => $entry->inv_no ?? $entry->source_id,
                'date' => $entry->entry_date,
                'voucher_type' => $entry->voucher_type,
                'narration' => $entry->narration ?? $entry->transaction_narration,
                'debit' => $debit,
                'credit' => $credit,
                'balance' => $balance,
            ];
        }

        return response()->json([
            'account' => [
                'id' => (int) $account->id,
                'code' => $account->code,
                'name' => $account->name_ur,
                'account_type' => $account->account_type,
                'normal_balance' => $account->normal_balance,
            ],
            'total_debit' => $totalDebit,
            'total_credit' => $totalCredit,
            'balance' => $balance,
            'entries' => $ledgerEntries,
        ]);
    }

    public function lookup(Request $request): JsonResponse
    {
        $client = $this->client($request);
        $database = $this->databases->connection($client);
        $validated = $request->validate([
            'inv_no' => ['required', 'string', 'max:50'],
        ]);
        $voucherType = $this->voucherType($request);

        $voucherQuery = $database->table('vouchers')
            ->where('inv_no', trim($validated['inv_no']))
            ->where('voucher_type', $voucherType);

        $voucher = (clone $voucherQuery)
            ->where('status', 'posted')
            ->first([
                'id',
                'inv_no',
                'voucher_date',
                'account_id',
                'marfat_account_id',
                'amount',
                'narration',
            ]);

        if ($voucher === null
            && in_array($voucherType, ['debit', 'credit', 'jv'], true)
            && $voucherQuery->where('status', 'reversed')->exists()) {
            return response()->json(['reusable' => true]);
        }

        abort_if($voucher === null, 404);
        $this->ensureAgraiAccount($database, (int) $voucher->account_id, $voucherType);

        $party = $database->table('accounts')
            ->where('id', $voucher->account_id)
            ->first(['id', 'code', 'name_ur']);
        $marfat = $voucher->marfat_account_id
            ? $database->table('accounts')
                ->where('id', $voucher->marfat_account_id)
                ->first(['id', 'code', 'name_ur'])
            : null;

        return response()->json([
            'voucher' => $voucher,
            'party' => $party,
            'marfat' => $marfat,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $client = $this->client($request);
        $database = $this->databases->connection($client);
        $voucherType = $this->voucherType($request);
        $validated = $request->validate([
            'voucher_id' => ['nullable', 'integer'],
            'inv_no' => ['required', 'string', 'max:50'],
            'voucher_date' => ['required', 'date'],
            'party_account_id' => ['required', 'integer', 'exists:client_portal.accounts,id'],
            'party_code' => ['nullable', 'string', 'max:20'],
            'marfat_account_id' => ['nullable', 'required_with:marfat_code', 'integer', 'exists:client_portal.accounts,id'],
            'marfat_code' => ['nullable', 'string', 'max:20'],
            'amount' => ['required', 'numeric', 'gt:0'],
            'narration' => ['nullable', 'string', 'max:255'],
        ]);
        $partyAccountType = $this->ensureAgraiAccount(
            $database,
            (int) $validated['party_account_id'],
            $voucherType,
        );

        if ($voucherType !== 'agrai' && isset($validated['marfat_account_id'])) {
            if (! Schema::connection('client_portal')->hasColumn('accounts', 'marfat_account_id')) {
                throw ValidationException::withMessages([
                    'marfat_account_id' => 'پہلے اکاؤنٹ کی معرفت ترتیب کے لیے tenant migration چلائیں۔',
                ]);
            }

            $partyMarfatAccountId = $database->table('accounts')
                ->where('id', $validated['party_account_id'])
                ->value('marfat_account_id');
            $selectedMarfatAccount = $database->table('accounts')
                ->where('id', $validated['marfat_account_id'])
                ->first(['id', 'code']);

            if ((int) $partyMarfatAccountId !== (int) $validated['marfat_account_id']
                || ($validated['marfat_code'] ?? '') !== $selectedMarfatAccount->code) {
                throw ValidationException::withMessages([
                    'marfat_account_id' => 'صرف اس پارٹی کے اکاؤنٹ میں درج معرفت منتخب کریں۔',
                ]);
            }
        }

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

        if (! $cashAccountId) {
            throw ValidationException::withMessages([
                'party_account_id' => 'واؤچر سے پہلے ایک فعال Cash اکاؤنٹ بنائیں۔',
            ]);
        }
        $postingAccountId = (int) $validated['party_account_id'];
        if ($voucherType === 'agrai') {
            $postingAccountId = $this->companyIncomeAccountId($database) ?? 0;
            if ($postingAccountId === 0) {
                throw ValidationException::withMessages([
                    'party_account_id' => 'اگراہی واؤچر سے پہلے Company Income اکاؤنٹ ترتیب دیں۔',
                ]);
            }
        } elseif ($voucherType === 'credit' && $postingAccountId === (int) $cashAccountId) {
            $postingAccountId = $this->companyIncomeAccountId($database) ?? 0;
            if ($postingAccountId === 0) {
                throw ValidationException::withMessages([
                    'party_account_id' => 'نقدی کھاتے میں جمع رقم کے لیے Company Income اکاؤنٹ ترتیب دیں۔',
                ]);
            }
        }

        $isUpdate = isset($validated['voucher_id']);

        $database->transaction(function () use ($database, $validated, $cashAccountId, $postingAccountId, $isUpdate, $voucherType, $partyAccountType): void {
            if ($isUpdate) {
                $voucher = $database->table('vouchers')
                    ->where('id', $validated['voucher_id'])
                    ->where('voucher_type', $voucherType)
                    ->where('status', 'posted')
                    ->lockForUpdate()
                    ->first();
                abort_if($voucher === null, 404);

                if ((string) $voucher->inv_no !== trim((string) $validated['inv_no'])) {
                    throw ValidationException::withMessages([
                        'inv_no' => 'واؤچر نمبر تلاش کے بعد تبدیل ہوگیا ہے، دوبارہ واؤچر تلاش کریں۔',
                    ]);
                }

                $this->ledger->reverse($database, (int) $voucher->id);
                $database->table('vouchers')
                    ->where('id', $voucher->id)
                    ->update($this->voucherAttributes($validated));
                $voucherId = (int) $voucher->id;
            } else {
                $reusableVoucher = null;
                if (in_array($voucherType, ['debit', 'credit', 'jv'], true)) {
                    $reusableVoucher = $database->table('vouchers')
                        ->where('voucher_type', $voucherType)
                        ->where('inv_no', trim($validated['inv_no']))
                        ->where('status', 'reversed')
                        ->lockForUpdate()
                        ->first(['id']);
                }

                if ($reusableVoucher !== null) {
                    $voucherId = (int) $reusableVoucher->id;
                    $database->table('voucher_lines')->where('voucher_id', $voucherId)->delete();
                    $database->table('vouchers')
                        ->where('id', $voucherId)
                        ->update([
                            ...$this->voucherAttributes($validated),
                            'status' => 'posted',
                        ]);
                } else {
                    $invoiceNumber = $this->reserveNextInvoiceNumber($database, $voucherType);
                    $voucherId = $database->table('vouchers')->insertGetId([
                        'inv_no' => $invoiceNumber,
                        'voucher_type' => $voucherType,
                        'status' => 'posted',
                        'created_at' => now(),
                        ...$this->voucherAttributes($validated),
                    ]);
                }
            }

            if ($voucherType === 'agrai' && $partyAccountType === 'Cash') {
                $this->ledger->post(
                    $database,
                    $voucherId,
                    $postingAccountId,
                    (int) $validated['party_account_id'],
                );
            } elseif (in_array($voucherType, ['credit', 'agrai'], true)) {
                $this->ledger->postCredit(
                    $database,
                    $voucherId,
                    $postingAccountId,
                    (int) $cashAccountId,
                );
            } else {
                $this->ledger->post(
                    $database,
                    $voucherId,
                    $postingAccountId,
                    (int) $cashAccountId,
                );
            }
        });

        return redirect()
            ->route('client.portal.vouchers.'.$voucherType, ['slug' => $client->slug])
            ->with('success', $voucherType === 'credit'
                ? ($isUpdate ? 'جمع واؤچر اپ ڈیٹ ہوگیا۔' : 'جمع واؤچر محفوظ ہوگیا۔')
                : ($isUpdate ? 'بنام واؤچر اپ ڈیٹ ہوگیا۔' : 'بنام واؤچر محفوظ ہوگیا۔'));
    }

    public function destroy(Request $request, string $slug, string $voucher): RedirectResponse
    {
        $client = $this->client($request);
        $database = $this->databases->connection($client);
        $voucherType = $this->voucherType($request);
        $voucherId = (int) $voucher;

        $database->transaction(function () use ($database, $voucherId, $voucherType): void {
            $record = $database->table('vouchers')
                ->where('id', $voucherId)
                ->where('voucher_type', $voucherType)
                ->where('status', 'posted')
                ->lockForUpdate()
                ->first();
            abort_if($record === null, 404);

            $this->ledger->reverse($database, (int) $record->id);
            $database->table('vouchers')
                ->where('id', $record->id)
                ->update(['status' => 'reversed', 'updated_at' => now()]);
        });

        return redirect()
            ->route('client.portal.vouchers.'.$voucherType, ['slug' => $slug])
            ->with('success', $voucherType === 'credit' ? 'جمع واؤچر حذف ہوگیا۔' : 'بنام واؤچر حذف ہوگیا۔');
    }

    private function voucherType(Request $request): string
    {
        $voucherType = (string) $request->route('voucherType', 'debit');
        abort_unless(in_array($voucherType, ['debit', 'credit', 'agrai', 'jv'], true), 404);

        return $voucherType;
    }

    private function ensureAgraiAccount(Connection $database, int $accountId, string $voucherType): ?string
    {
        if ($voucherType !== 'agrai') {
            return null;
        }

        $accountType = $database->table('accounts as a')
            ->join('account_types as at', 'at.id', '=', 'a.account_type_id')
            ->where('a.id', $accountId)
            ->where('a.is_active', true)
            ->value('at.name_en');

        if (! in_array($accountType, ['Customer', 'Cash'], true)) {
            throw ValidationException::withMessages([
                'party_account_id' => 'وصولی صرف فعال کسٹمر یا نقدی اکاؤنٹ میں درج کی جا سکتی ہے۔',
            ]);
        }

        return $accountType;
    }

    private function companyIncomeAccountId(Connection $database): ?int
    {
        $accountId = $database->table('account_roles')
            ->where('role_key', 'commission')
            ->value('account_id');

        return $accountId === null ? null : (int) $accountId;
    }

    private function client(Request $request): Client
    {
        $client = $request->attributes->get('clientPortalClient');
        abort_unless($client instanceof Client, 404);

        return $client;
    }

    private function nextInvoiceNumber(Connection $database, string $voucherType): string
    {
        $sequence = $database->table('doc_sequences')
            ->where('doc_type', 'voucher:'.$voucherType)
            ->first(['prefix', 'current_number']);

        if ($sequence === null) {
            throw ValidationException::withMessages([
                'inv_no' => ($voucherType === 'credit' ? 'جمع' : 'بنام').' واؤچر کی نمبرنگ ترتیب موجود نہیں۔',
            ]);
        }

        $number = (int) $sequence->current_number;
        $prefix = (string) $sequence->prefix;

        while ($database->table('vouchers')
            ->where('voucher_type', $voucherType)
            ->where('inv_no', $prefix.$number)
            ->exists()) {
            $number++;
        }

        return $prefix.$number;
    }

    private function reserveNextInvoiceNumber(Connection $database, string $voucherType): string
    {
        $sequence = $database->table('doc_sequences')
            ->where('doc_type', 'voucher:'.$voucherType)
            ->lockForUpdate()
            ->first();

        if ($sequence === null) {
            throw ValidationException::withMessages([
                'inv_no' => ($voucherType === 'credit' ? 'جمع' : 'بنام').' واؤچر کی نمبرنگ ترتیب موجود نہیں۔',
            ]);
        }

        $number = (int) $sequence->current_number;
        $prefix = (string) $sequence->prefix;
        $invoiceNumber = $prefix.$number;

        while ($database->table('vouchers')
            ->where('voucher_type', $voucherType)
            ->where('inv_no', $invoiceNumber)
            ->exists()) {
            $number++;
            $invoiceNumber = $prefix.$number;
        }

        $database->table('doc_sequences')
            ->where('id', $sequence->id)
            ->update([
                'current_number' => $number + 1,
                'updated_at' => now(),
            ]);

        return $invoiceNumber;
    }

    private function voucherAttributes(array $validated): array
    {
        return [
            'voucher_date' => $validated['voucher_date'],
            'account_id' => (int) $validated['party_account_id'],
            'marfat_account_id' => isset($validated['marfat_account_id'])
                ? (int) $validated['marfat_account_id']
                : null,
            'amount' => $validated['amount'],
            'narration' => $validated['narration'] ?? null,
            'updated_at' => now(),
        ];
    }
}
