<?php

namespace App\Services;

use Illuminate\Database\Connection;
use Illuminate\Support\Str;

class VoucherLedger
{
    public function post(Connection $database, int $voucherId, int $partyAccountId, int $cashAccountId): void
    {
        $this->postEntries($database, $voucherId, [
            ['account_id' => $partyAccountId, 'debit' => null, 'credit' => 0],
            ['account_id' => $cashAccountId, 'debit' => 0, 'credit' => null],
        ]);
    }

    public function postCredit(Connection $database, int $voucherId, int $partyAccountId, int $cashAccountId): void
    {
        $this->postEntries($database, $voucherId, [
            ['account_id' => $cashAccountId, 'debit' => null, 'credit' => 0],
            ['account_id' => $partyAccountId, 'debit' => 0, 'credit' => null],
        ]);
    }

    public function postJournal(
        Connection $database,
        int $voucherId,
        int $debitAccountId,
        int $creditAccountId,
    ): void {
        $voucher = $database->table('vouchers')->where('id', $voucherId)->first();

        if ($voucher === null) {
            throw new \RuntimeException('The voucher could not be found while posting its ledger entries.');
        }

        $entries = [
            ['account_id' => $debitAccountId, 'debit' => $voucher->amount, 'credit' => 0],
            ['account_id' => $creditAccountId, 'debit' => 0, 'credit' => $voucher->amount],
        ];

        foreach ($entries as $entry) {
            $database->table('voucher_lines')->insert([
                'voucher_id' => $voucherId,
                ...$entry,
                'narration' => $voucher->narration,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        $this->postEntries($database, $voucherId, $entries);
    }

    /**
     * @param  array<int, array{account_id: int, debit: int|float|string|null, credit: int|float|string|null}>  $entries
     */
    private function postEntries(Connection $database, int $voucherId, array $entries): void
    {
        $voucher = $database->table('vouchers')->where('id', $voucherId)->first();
        if ($voucher === null) {
            throw new \RuntimeException('The voucher could not be found while posting its ledger entries.');
        }

        foreach ($entries as &$entry) {
            $entry['debit'] ??= $voucher->amount;
            $entry['credit'] ??= $voucher->amount;
        }
        unset($entry);

        $transactionId = $database->table('ledger_txns')->insertGetId([
            'idempotency_key' => (string) Str::uuid(),
            'source_type' => 'voucher',
            'source_id' => $voucherId,
            'entry_date' => $voucher->voucher_date,
            'narration' => $voucher->narration,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        foreach ($entries as $entry) {
            $database->table('ledger_entries')->insert([
                'ledger_txn_id' => $transactionId,
                ...$entry,
                'narration' => $voucher->narration,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    public function reverse(Connection $database, int $voucherId): void
    {
        $transactions = $database->table('ledger_txns')
            ->where('source_type', 'voucher')
            ->where('source_id', $voucherId)
            ->lockForUpdate()
            ->get(['id', 'narration']);

        foreach ($transactions as $transaction) {
            $entries = $database->table('ledger_entries')
                ->where('ledger_txn_id', $transaction->id)
                ->get(['account_id', 'debit', 'credit', 'narration']);

            if ($entries->isNotEmpty()) {
                $reversalId = $database->table('ledger_txns')->insertGetId([
                    'idempotency_key' => (string) Str::uuid(),
                    'source_type' => 'voucher_reversal',
                    'source_id' => $voucherId,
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
            }

            $database->table('ledger_txns')
                ->where('id', $transaction->id)
                ->update([
                    'source_type' => 'voucher_reversed',
                    'updated_at' => now(),
                ]);
        }
    }
}
