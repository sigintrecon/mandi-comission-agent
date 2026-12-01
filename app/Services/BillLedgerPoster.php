<?php

namespace App\Services;

use Illuminate\Database\Connection;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class BillLedgerPoster
{
    public function post(Connection $database, int $billId): void
    {
        $bill = $database->table('bills')->where('id', $billId)->first();
        if (! $bill || (int) $bill->bill_type !== 1) {
            return;
        }

        $lines = $database->table('bill_lines')->where('bill_id', $billId)->get();
        $charges = $database->table('bill_charges as charges')
            ->join('charge_heads as heads', 'heads.id', '=', 'charges.charge_head_id')
            ->where('charges.bill_id', $billId)
            ->get([
                'heads.account_id',
                'heads.name_en',
                'charges.amount',
                'charges.allocation_type',
                'charges.customer_account_id',
            ]);

        $entries = [];
        $partyAmount = 0.0;
        $laganaAmount = 0.0;
        $diffAmount = 0.0;
        $narration = 'Bill '.$bill->inv_no;

        foreach ($lines as $line) {
            $partyAmount += (float) $line->party_amount;
            $laganaAmount += (float) $line->lagana_amount;
            $diffAmount += (float) $line->diff_amount;

            if ($line->customer_account_id) {
                $this->appendEntry($entries, (int) $line->customer_account_id, (float) $line->cust_amount, 'debit', $narration);
            }
        }

        foreach ($charges as $charge) {
            $amount = (float) $charge->amount;
            if ($amount <= 0) {
                continue;
            }

            if ($charge->name_en === 'Cash Payment') {
                $this->appendEntry(
                    $entries,
                    (int) $bill->party_account_id,
                    $amount,
                    'debit',
                    $narration.' - Beopari Cash Payment',
                );
                $this->appendEntry(
                    $entries,
                    (int) $charge->account_id,
                    $amount,
                    'credit',
                    $narration.' - Cash Payment',
                );

                continue;
            }

            $allocationType = $charge->allocation_type ?? 'party';
            if ($allocationType === 'customer_specific') {
                $hasCustomerSale = $database->table('bill_lines')
                    ->where('bill_id', $billId)
                    ->where('customer_account_id', $charge->customer_account_id)
                    ->exists();
                if (! $hasCustomerSale) {
                    throw ValidationException::withMessages([
                        'charges' => 'کسٹمر خرچہ اسی انوائس کی کسٹمر لائن سے منسلک ہونا چاہیے۔',
                    ]);
                }

                $this->appendEntry(
                    $entries,
                    (int) $charge->customer_account_id,
                    $amount,
                    'debit',
                    $narration.' - '.$charge->name_en,
                );
            } elseif ($allocationType === 'customer_proportional') {
                foreach ($this->proportionalCustomerAllocations($database, $billId, $amount) as $accountId => $allocatedAmount) {
                    $this->appendEntry(
                        $entries,
                        $accountId,
                        $allocatedAmount,
                        'debit',
                        $narration.' - '.$charge->name_en,
                    );
                }
            } elseif ($allocationType === 'party') {
                $this->appendEntry(
                    $entries,
                    (int) $bill->party_account_id,
                    $amount,
                    'debit',
                    $narration.' - '.$charge->name_en,
                );
            } else {
                throw ValidationException::withMessages([
                    'charges' => 'انوائس خرچے کی تخصیص درست نہیں ہے۔',
                ]);
            }

            $this->appendEntry(
                $entries,
                (int) $charge->account_id,
                $amount,
                'credit',
                $narration.' - '.$charge->name_en,
            );
        }

        $this->appendEntry($entries, (int) $bill->party_account_id, $partyAmount, 'credit', $narration.' - Beopari');

        if ($laganaAmount > 0) {
            $laganaId = $this->roleAccountId($database, 'lagana', '3');
            $this->appendEntry($entries, $laganaId, $laganaAmount, 'credit', $narration.' - Lagana');
        }

        if ($diffAmount !== 0.0) {
            $diffId = $this->roleAccountId($database, 'difference', '4');
            $this->appendEntry(
                $entries,
                $diffId,
                abs($diffAmount),
                $diffAmount > 0 ? 'credit' : 'debit',
                $narration.' - Difference',
            );
        }

        // Balance check
        $debitTotal = round(array_sum(array_column($entries, 'debit')), 2);
        $creditTotal = round(array_sum(array_column($entries, 'credit')), 2);

        if (abs($debitTotal - $creditTotal) > 0.01) {
            throw ValidationException::withMessages([
                'ledger' => 'اس بل کی رقم متوازن نہیں، محفوظ نہیں کیا گیا۔ اکاؤنٹس اور ریٹس چیک کریں۔ (DR:'.$debitTotal.' CR:'.$creditTotal.')',
            ]);
        }

        if ($entries === []) {
            return;
        }

        $transactionId = $database->table('ledger_txns')->insertGetId([
            'idempotency_key' => (string) Str::uuid(),
            'source_type' => 'bill',
            'source_id' => $billId,
            'entry_date' => $bill->bill_date,
            'narration' => $narration,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        foreach ($entries as $entry) {
            $database->table('ledger_entries')->insert([
                'ledger_txn_id' => $transactionId,
                ...$entry,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    public function reverse(Connection $database, int $billId): void
    {
        $transactions = $database->table('ledger_txns')
            ->where('source_type', 'bill')
            ->where('source_id', $billId)
            ->get(['id', 'narration']);

        foreach ($transactions as $transaction) {
            $entries = $database->table('ledger_entries')
                ->where('ledger_txn_id', $transaction->id)
                ->get(['account_id', 'debit', 'credit', 'narration']);

            if ($entries->isEmpty()) {
                $database->table('ledger_txns')->where('id', $transaction->id)
                    ->update(['source_type' => 'bill_reversed', 'updated_at' => now()]);

                continue;
            }

            $reversalId = $database->table('ledger_txns')->insertGetId([
                'idempotency_key' => (string) Str::uuid(),
                'source_type' => 'bill_reversal',
                'source_id' => $billId,
                'entry_date' => now()->toDateString(),
                'narration' => 'Reversal: '.$transaction->narration,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            foreach ($entries as $entry) {
                $database->table('ledger_entries')->insert([
                    'ledger_txn_id' => $reversalId,
                    'account_id' => $entry->account_id,
                    'debit' => $entry->credit,
                    'credit' => $entry->debit,
                    'narration' => 'Reversal: '.$entry->narration,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }

            $database->table('ledger_txns')->where('id', $transaction->id)
                ->update(['source_type' => 'bill_reversed', 'updated_at' => now()]);
        }
    }

    // ── Nag tracking for completion status ───────────────────────
    public function recalculateNagSold(Connection $database, int $billId): void
    {
        $customerSaleNag = $database->table('customer_bill_sales')
            ->where('bill_id', $billId)
            ->sum('nag');
        $nagSold = (float) $customerSaleNag;

        $sourceBill = $database->table('bills')
            ->where('id', $billId)
            ->first(['bill_type', 'lot_nag']);
        abort_unless($sourceBill !== null, 404);
        $nagSold += (float) $database->table('bill_lines')
            ->where('bill_id', $billId)
            ->sum('nag');

        $attributes = [
            'nag_sold' => $nagSold,
            'updated_at' => now(),
        ];

        $database->table('bills')->where('id', $billId)->update($attributes);
    }

    /**
     * @return array<int, float>
     */
    private function proportionalCustomerAllocations(Connection $database, int $billId, float $amount): array
    {
        $customers = $database->table('bill_lines')
            ->where('bill_id', $billId)
            ->whereNotNull('customer_account_id')
            ->select('customer_account_id')
            ->selectRaw('SUM(cust_amount) as customer_total')
            ->groupBy('customer_account_id')
            ->orderBy('customer_account_id')
            ->get();

        $weights = [];
        foreach ($customers as $customer) {
            $weightCents = (int) round((float) $customer->customer_total * 100);
            if ($weightCents > 0) {
                $weights[(int) $customer->customer_account_id] = $weightCents;
            }
        }

        $totalWeightCents = array_sum($weights);
        if ($totalWeightCents <= 0) {
            throw ValidationException::withMessages([
                'charges' => 'کسٹمر خرچہ تقسیم کرنے کے لیے انوائس میں مثبت کسٹمر سیل رقم موجود نہیں۔',
            ]);
        }

        $amountCents = (int) round($amount * 100);
        $allocations = [];
        $remainders = [];
        foreach ($weights as $accountId => $weightCents) {
            $exactCents = $amountCents * $weightCents / $totalWeightCents;
            $allocatedCents = (int) floor($exactCents);
            $allocations[$accountId] = $allocatedCents;
            $remainders[$accountId] = $exactCents - $allocatedCents;
        }

        $remainingCents = $amountCents - array_sum($allocations);
        uksort($remainders, function (int $leftAccountId, int $rightAccountId) use ($remainders): int {
            $remainderOrder = $remainders[$rightAccountId] <=> $remainders[$leftAccountId];

            return $remainderOrder !== 0 ? $remainderOrder : $leftAccountId <=> $rightAccountId;
        });
        foreach (array_keys($remainders) as $accountId) {
            if ($remainingCents <= 0) {
                break;
            }

            $allocations[$accountId]++;
            $remainingCents--;
        }

        return array_map(
            static fn (int $allocatedCents): float => $allocatedCents / 100,
            $allocations,
        );
    }

    // ── Helpers ───────────────────────────────────────────────────
    private function roleAccountId(Connection $database, string $roleKey, string $fallbackCode): int
    {
        $accountId = $database->table('account_roles')->where('role_key', $roleKey)->value('account_id');
        if (! $accountId) {
            $accountId = $database->table('accounts')->where('code', $fallbackCode)->value('id');
        }
        if (! $accountId) {
            throw ValidationException::withMessages([
                'ledger' => 'اکاؤنٹ رول '.$roleKey.' سیٹ نہیں ہے۔ پہلے متعلقہ سسٹم اکاؤنٹ بنائیں۔',
            ]);
        }

        return (int) $accountId;
    }

    private function appendEntry(array &$entries, int $accountId, float $amount, string $side, string $narration): void
    {
        $amount = round($amount, 2);
        if ($amount <= 0) {
            return;
        }
        $entries[] = [
            'account_id' => $accountId,
            'debit' => $side === 'debit' ? $amount : 0,
            'credit' => $side === 'credit' ? $amount : 0,
            'narration' => $narration,
        ];
    }
}
