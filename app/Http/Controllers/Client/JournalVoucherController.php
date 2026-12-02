<?php

namespace App\Http\Controllers\Client;

use App\Http\Controllers\Controller;
use App\Models\Client;
use App\Services\ClientPortalDatabase;
use App\Services\VoucherLedger;
use Illuminate\Database\Connection;
use Illuminate\Database\Query\JoinClause;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class JournalVoucherController extends Controller
{
    public function __construct(
        private ClientPortalDatabase $databases,
        private VoucherLedger $ledger,
    ) {}

    public function index(Request $request): View
    {
        $client = $this->client($request);
        $database = $this->databases->connection($client);
        $today = now()->toDateString();
        $todayVouchers = $database->table('vouchers as v')
            ->join('voucher_lines as debit_line', function (JoinClause $join): void {
                $join->on('debit_line.voucher_id', '=', 'v.id')
                    ->where('debit_line.debit', '>', 0);
            })
            ->join('voucher_lines as credit_line', function (JoinClause $join): void {
                $join->on('credit_line.voucher_id', '=', 'v.id')
                    ->where('credit_line.credit', '>', 0);
            })
            ->join('accounts as debit_account', 'debit_account.id', '=', 'debit_line.account_id')
            ->join('accounts as credit_account', 'credit_account.id', '=', 'credit_line.account_id')
            ->where('v.voucher_type', 'jv')
            ->where('v.status', 'posted')
            ->whereDate('v.voucher_date', $today)
            ->orderByDesc('v.id')
            ->get([
                'v.id',
                'v.inv_no',
                'v.voucher_date',
                'v.amount',
                'v.narration',
                'debit_account.code as debit_code',
                'debit_account.name_ur as debit_name',
                'credit_account.code as credit_code',
                'credit_account.name_ur as credit_name',
            ]);
        $accounts = $database->table('accounts')
            ->where('is_active', true)
            ->orderBy('code')
            ->get(['id', 'code', 'name_ur']);

        return view('portal.vouchers.jv', [
            'client' => $client,
            'accounts' => $accounts,
            'today' => $today,
            'todayVouchers' => $todayVouchers,
            'todayTotal' => round($todayVouchers->sum(fn (object $voucher): float => (float) $voucher->amount), 2),
            'nextInvoiceNumber' => $this->nextInvoiceNumber($database),
        ]);
    }

    public function lookup(Request $request): JsonResponse
    {
        $client = $this->client($request);
        $database = $this->databases->connection($client);
        $validated = $request->validate([
            'inv_no' => ['required', 'string', 'max:50'],
        ]);
        $voucherQuery = $database->table('vouchers')
            ->where('voucher_type', 'jv')
            ->where('inv_no', trim($validated['inv_no']));
        $voucher = (clone $voucherQuery)
            ->where('status', 'posted')
            ->first(['id', 'inv_no', 'voucher_date', 'amount', 'narration']);

        if ($voucher === null && $voucherQuery->where('status', 'reversed')->exists()) {
            return response()->json(['reusable' => true]);
        }

        abort_if($voucher === null, 404);

        $lines = $database->table('voucher_lines')
            ->where('voucher_id', $voucher->id)
            ->get(['account_id', 'debit', 'credit']);
        $debitLine = $lines->first(fn (object $line): bool => (float) $line->debit > 0);
        $creditLine = $lines->first(fn (object $line): bool => (float) $line->credit > 0);
        abort_if($debitLine === null || $creditLine === null, 404);

        $accounts = $database->table('accounts')
            ->whereIn('id', [$debitLine->account_id, $creditLine->account_id])
            ->get(['id', 'code', 'name_ur'])
            ->keyBy('id');

        return response()->json([
            'voucher' => $voucher,
            'debit' => $accounts->get($debitLine->account_id),
            'credit' => $accounts->get($creditLine->account_id),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $client = $this->client($request);
        $database = $this->databases->connection($client);
        $validated = $request->validate([
            'voucher_id' => ['nullable', 'integer'],
            'inv_no' => ['required', 'string', 'max:50'],
            'voucher_date' => ['required', 'date'],
            'debit_account_id' => ['required', 'integer', 'different:credit_account_id', 'exists:client_portal.accounts,id'],
            'credit_account_id' => ['required', 'integer', 'exists:client_portal.accounts,id'],
            'amount' => ['required', 'numeric', 'gt:0'],
            'narration' => ['nullable', 'string', 'max:255'],
        ]);

        $activeAccountCount = $database->table('accounts')
            ->whereIn('id', [$validated['debit_account_id'], $validated['credit_account_id']])
            ->where('is_active', true)
            ->count();
        if ($activeAccountCount !== 2) {
            throw ValidationException::withMessages([
                'debit_account_id' => 'صرف فعال کھاتے منتخب کریں۔',
            ]);
        }

        $isUpdate = isset($validated['voucher_id']);
        $database->transaction(function () use ($database, $validated, $isUpdate): void {
            if ($isUpdate) {
                $voucher = $database->table('vouchers')
                    ->where('id', $validated['voucher_id'])
                    ->where('voucher_type', 'jv')
                    ->where('status', 'posted')
                    ->lockForUpdate()
                    ->first();
                abort_if($voucher === null, 404);

                if ((string) $voucher->inv_no !== trim($validated['inv_no'])) {
                    throw ValidationException::withMessages([
                        'inv_no' => 'واؤچر نمبر تبدیل ہوگیا ہے، دوبارہ واؤچر تلاش کریں۔',
                    ]);
                }

                $this->ledger->reverse($database, (int) $voucher->id);
                $database->table('voucher_lines')->where('voucher_id', $voucher->id)->delete();
                $database->table('vouchers')->where('id', $voucher->id)->update([
                    'voucher_date' => $validated['voucher_date'],
                    'amount' => $validated['amount'],
                    'narration' => $validated['narration'] ?? null,
                    'updated_at' => now(),
                ]);
                $voucherId = (int) $voucher->id;
            } else {
                $reusableVoucher = $database->table('vouchers')
                    ->where('voucher_type', 'jv')
                    ->where('inv_no', trim($validated['inv_no']))
                    ->where('status', 'reversed')
                    ->lockForUpdate()
                    ->first(['id']);

                if ($reusableVoucher !== null) {
                    $voucherId = (int) $reusableVoucher->id;
                    $database->table('voucher_lines')->where('voucher_id', $voucherId)->delete();
                    $database->table('vouchers')->where('id', $voucherId)->update([
                        'voucher_date' => $validated['voucher_date'],
                        'amount' => $validated['amount'],
                        'narration' => $validated['narration'] ?? null,
                        'status' => 'posted',
                        'updated_at' => now(),
                    ]);
                } else {
                    $invoiceNumber = $this->reserveNextInvoiceNumber($database);
                    $voucherId = $database->table('vouchers')->insertGetId([
                        'inv_no' => $invoiceNumber,
                        'voucher_type' => 'jv',
                        'voucher_date' => $validated['voucher_date'],
                        'account_id' => null,
                        'amount' => $validated['amount'],
                        'narration' => $validated['narration'] ?? null,
                        'status' => 'posted',
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                }
            }

            $this->ledger->postJournal(
                $database,
                $voucherId,
                (int) $validated['debit_account_id'],
                (int) $validated['credit_account_id'],
            );
        });

        return redirect()
            ->route('client.portal.vouchers.jv', ['slug' => $client->slug])
            ->with('success', $isUpdate ? 'JV واؤچر اپ ڈیٹ ہوگیا۔' : 'JV واؤچر محفوظ ہوگیا۔');
    }

    public function destroy(Request $request, string $slug, string $voucher): RedirectResponse
    {
        $client = $this->client($request);
        $database = $this->databases->connection($client);
        $voucherId = (int) $voucher;

        $database->transaction(function () use ($database, $voucherId): void {
            $record = $database->table('vouchers')
                ->where('id', $voucherId)
                ->where('voucher_type', 'jv')
                ->where('status', 'posted')
                ->lockForUpdate()
                ->first();
            abort_if($record === null, 404);

            $this->ledger->reverse($database, (int) $record->id);
            $database->table('vouchers')->where('id', $record->id)->update([
                'status' => 'reversed',
                'updated_at' => now(),
            ]);
        });

        return redirect()
            ->route('client.portal.vouchers.jv', ['slug' => $slug])
            ->with('success', 'JV واؤچر حذف ہوگیا۔');
    }

    private function nextInvoiceNumber(Connection $database): string
    {
        $sequence = $database->table('doc_sequences')->where('doc_type', 'voucher:jv')->first();
        if ($sequence === null) {
            throw ValidationException::withMessages([
                'inv_no' => 'JV کی نمبرنگ ترتیب موجود نہیں۔',
            ]);
        }

        $number = (int) $sequence->current_number;
        do {
            $invoiceNumber = $sequence->prefix.$number;
            $number++;
        } while ($database->table('vouchers')
            ->where('voucher_type', 'jv')
            ->where('inv_no', $invoiceNumber)
            ->exists());

        return $invoiceNumber;
    }

    private function reserveNextInvoiceNumber(Connection $database): string
    {
        $sequence = $database->table('doc_sequences')
            ->where('doc_type', 'voucher:jv')
            ->lockForUpdate()
            ->first();
        if ($sequence === null) {
            throw ValidationException::withMessages([
                'inv_no' => 'JV کی نمبرنگ ترتیب موجود نہیں۔',
            ]);
        }

        $number = (int) $sequence->current_number;
        do {
            $invoiceNumber = $sequence->prefix.$number;
            $number++;
        } while ($database->table('vouchers')
            ->where('voucher_type', 'jv')
            ->where('inv_no', $invoiceNumber)
            ->exists());

        $database->table('doc_sequences')
            ->where('id', $sequence->id)
            ->update(['current_number' => $number, 'updated_at' => now()]);

        return $invoiceNumber;
    }

    private function client(Request $request): Client
    {
        $client = $request->attributes->get('clientPortalClient');
        abort_unless($client instanceof Client, 404);

        return $client;
    }
}
