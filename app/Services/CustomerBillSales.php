<?php

namespace App\Services;

use Illuminate\Database\Connection;
use Illuminate\Validation\ValidationException;

class CustomerBillSales
{
    /**
     * @param  array{customer_account_id:int,item_id:?int,sale_date:string,nag:string,wazan:?string,rate:string,lagana:string,trader_rate?:?string}  $attributes
     */
    public function store(Connection $database, int $billId, array $attributes, ?int $saleId = null): int
    {
        $savedSaleIds = $this->storeMany($database, $billId, [
            [...$attributes, 'sale_id' => $saleId],
        ]);

        return $savedSaleIds[0];
    }

    /**
     * @param  array<int, array{customer_account_id:int,item_id:?int,sale_date:string,nag:string,wazan:?string,rate:string,lagana:string,trader_rate?:?string,sale_id?:?int}>  $sales
     * @param  array<int, int>  $saleIdsToDelete
     * @return array<int, int>
     */
    public function storeMany(Connection $database, int $billId, array $sales, array $saleIdsToDelete = []): array
    {
        return $database->transaction(function () use ($database, $billId, $sales, $saleIdsToDelete): array {
            $bill = $database->table('bills')
                ->where('id', $billId)
                ->where('bill_type', 1)
                ->where('status', '!=', 'reversed')
                ->lockForUpdate()
                ->first();

            if ($bill === null) {
                abort(404);
            }

            $saleIdsToUpdate = array_values(array_filter(array_map(
                fn (array $sale): ?int => isset($sale['sale_id']) ? (int) $sale['sale_id'] : null,
                $sales,
            )));
            $saleIdsToDelete = array_map('intval', $saleIdsToDelete);
            $managedSaleIds = [...$saleIdsToUpdate, ...$saleIdsToDelete];

            if (count($managedSaleIds) !== count(array_unique($managedSaleIds))) {
                throw ValidationException::withMessages([
                    'sales' => 'A customer sale cannot be updated or deleted more than once in the same submission.',
                ]);
            }

            if ($managedSaleIds !== []) {
                $foundSaleIds = $database->table('customer_bill_sales')
                    ->where('bill_id', $billId)
                    ->whereIn('id', $managedSaleIds)
                    ->pluck('id')
                    ->map(fn ($id): int => (int) $id)
                    ->all();

                abort_unless(count($foundSaleIds) === count($managedSaleIds), 404);
            }

            $otherSales = $database->table('customer_bill_sales')->where('bill_id', $billId);
            if ($managedSaleIds !== []) {
                $otherSales->whereNotIn('id', $managedSaleIds);
            }

            $otherNag = $this->toHundredths((string) $otherSales->sum('nag'));
            $sourceLineNag = $this->toHundredths((string) $database->table('bill_lines')->where('bill_id', $billId)->sum('nag'));
            $requestedNag = array_reduce(
                $sales,
                fn (int $total, array $sale): int => $total + $this->toHundredths($sale['nag']),
                0,
            );
            $incomingNag = $this->toHundredths((string) $bill->lot_nag);

            if ($otherNag + $sourceLineNag + $requestedNag > $incomingNag) {
                throw ValidationException::withMessages([
                    'nag' => 'Customer sale Nag cannot exceed the remaining Nag on the selected invoice.',
                ]);
            }

            if ($saleIdsToDelete !== []) {
                $database->table('customer_bill_sales')->whereIn('id', $saleIdsToDelete)->delete();
            }

            $savedSaleIds = [];
            foreach ($sales as $sale) {
                $saleAttributes = [
                    'customer_account_id' => $sale['customer_account_id'],
                    'item_id' => $sale['item_id'],
                    'sale_date' => $sale['sale_date'],
                    'nag' => $sale['nag'],
                    'wazan' => $sale['wazan'],
                    'rate' => $sale['rate'],
                    'lagana' => $sale['lagana'],
                    'trader_rate' => $sale['trader_rate'] ?? null,
                    'updated_at' => now(),
                ];

                if (isset($sale['sale_id'])) {
                    $savedSaleId = (int) $sale['sale_id'];
                    $database->table('customer_bill_sales')
                        ->where('id', $savedSaleId)
                        ->update($saleAttributes);
                } else {
                    $saleAttributes['bill_id'] = $billId;
                    $saleAttributes['created_at'] = now();
                    $savedSaleId = (int) $database->table('customer_bill_sales')->insertGetId($saleAttributes);
                }

                $savedSaleIds[] = $savedSaleId;
            }

            $this->recalculateCompletion($database, $billId);

            return $savedSaleIds;
        });
    }

    public function delete(Connection $database, int $saleId): int
    {
        return $database->transaction(function () use ($database, $saleId): int {
            $sale = $database->table('customer_bill_sales')->where('id', $saleId)->first();
            abort_unless($sale !== null, 404);

            $bill = $database->table('bills')
                ->where('id', $sale->bill_id)
                ->where('bill_type', 1)
                ->where('status', '!=', 'reversed')
                ->lockForUpdate()
                ->first();
            abort_unless($bill !== null, 404);

            $database->table('customer_bill_sales')->where('id', $saleId)->delete();
            $this->recalculateCompletion($database, (int) $bill->id);

            return (int) $bill->id;
        });
    }

    public function assertIncomingCapacity(Connection $database, int $billId, string $incomingNag): void
    {
        $directNag = (string) $database->table('customer_bill_sales')
            ->where('bill_id', $billId)
            ->sum('nag');
        $sourceLineNag = (string) $database->table('bill_lines')->where('bill_id', $billId)->sum('nag');

        if ($this->toHundredths($directNag)
            + $this->toHundredths($sourceLineNag) > $this->toHundredths($incomingNag)) {
            throw ValidationException::withMessages([
                'lines' => 'Incoming Nag cannot be reduced below the quantity already recorded as sold.',
            ]);
        }
    }

    public function recalculateCompletion(Connection $database, int $billId): void
    {
        $bill = $database->table('bills')
            ->where('id', $billId)
            ->lockForUpdate()
            ->first(['id', 'bill_type', 'lot_nag']);
        abort_unless($bill !== null && (int) $bill->bill_type === 1, 404);

        $directNag = (string) $database->table('customer_bill_sales')
            ->where('bill_id', $billId)
            ->sum('nag');
        $sourceLineNag = (string) $database->table('bill_lines')->where('bill_id', $billId)->sum('nag');
        $nagSoldHundredths = $this->toHundredths($directNag)
            + $this->toHundredths($sourceLineNag);
        $nagSold = number_format($nagSoldHundredths / 100, 2, '.', '');
        $incomingNagHundredths = $this->toHundredths((string) $bill->lot_nag);
        $isComplete = $nagSoldHundredths >= $incomingNagHundredths
            && $incomingNagHundredths > 0;

        $database->table('bills')->where('id', $billId)->update([
            'nag_sold' => $nagSold,
            'completion_status' => $isComplete ? 'complete' : 'incomplete',
            'updated_at' => now(),
        ]);
    }

    private function toHundredths(string $amount): int
    {
        if (! preg_match('/^\d+(?:\.\d{1,2})?$/', $amount)) {
            throw ValidationException::withMessages([
                'nag' => 'Nag must be a non-negative number with no more than two decimal places.',
            ]);
        }

        [$whole, $fraction] = array_pad(explode('.', $amount, 2), 2, '0');

        return ((int) $whole * 100) + (int) str_pad($fraction, 2, '0');
    }
}
