<?php

namespace App\Http\Controllers\Client;

use App\Http\Controllers\Controller;
use App\Models\Client;
use App\Services\BillLedgerPoster;
use App\Services\ClientPortalDatabase;
use Illuminate\Database\Connection;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use stdClass;
use Throwable;

class BillController extends Controller
{
    // charge_heads name_en keys — fixed order matches legacy
    private const CHARGE_KEYS = [
        'commission' => 'Commission',
        'karaya' => 'Karaya',
        'kharch' => 'Kharch',
        'mazdoori' => 'Mazdoori',
        'market' => 'Market Fee',
        'munshiana' => 'Munshiana',
        'stor_karaya' => 'Store Rent',
        'naqdi' => 'Cash Payment',
    ];

    public function __construct(
        private ClientPortalDatabase $databases,
        private BillLedgerPoster $ledgerPoster,
    ) {}

    private function sharedBillSequence(Connection $db): stdClass
    {
        $sequence = $db->table('doc_sequences')
            ->where('doc_type', 'bill:global')
            ->first(['current_number', 'prefix']);

        if (! $sequence) {
            $legacySequences = $db->table('doc_sequences')
                ->where('doc_type', 'bill:sale_maal')
                ->orderBy('id')
                ->get(['current_number', 'prefix']);
            $prefix = (string) ($legacySequences->first()?->prefix ?? '');
            $currentNumber = max(1, (int) ($legacySequences->max('current_number') ?? 1));

            $db->table('doc_sequences')->insertOrIgnore([
                'doc_type' => 'bill:global',
                'prefix' => $prefix,
                'current_number' => $currentNumber,
                'reset_policy' => 'never',
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            $sequence = $db->table('doc_sequences')
                ->where('doc_type', 'bill:global')
                ->first(['current_number', 'prefix']);
        }

        $currentNumber = (int) $sequence->current_number;
        $prefix = (string) ($sequence->prefix ?? '');

        while ($db->table('bills')->where('inv_no', $prefix.$currentNumber)->exists()) {
            $currentNumber++;
        }

        if ($currentNumber !== (int) $sequence->current_number) {
            $db->table('doc_sequences')
                ->where('doc_type', 'bill:global')
                ->update(['current_number' => $currentNumber, 'updated_at' => now()]);
            $sequence->current_number = $currentNumber;
        }

        return $sequence;
    }

    private function attachBillCustomerDetails(Connection $db, Collection $bills): void
    {
        $saleBillIds = $bills->where('bill_type', 1)->pluck('id');

        $saleMaalCustomers = $db->table('bill_lines as lines')
            ->join('accounts as customers', 'customers.id', '=', 'lines.customer_account_id')
            ->whereIn('lines.bill_id', $saleBillIds)
            ->orderBy('lines.sort_order')
            ->get(['lines.bill_id', 'customers.name_ur'])
            ->groupBy('bill_id')
            ->map(fn ($lines) => $lines->pluck('name_ur')->unique()->implode('، '));
        $saleMaalSales = $db->table('customer_bill_sales as sales')
            ->join('accounts as customers', 'customers.id', '=', 'sales.customer_account_id')
            ->whereIn('sales.bill_id', $saleBillIds)
            ->orderBy('sales.id')
            ->get(['sales.bill_id', 'customers.name_ur'])
            ->groupBy('bill_id');

        $bills->each(function (object $bill) use ($saleMaalCustomers, $saleMaalSales): void {
            $bill->customer_names = collect(explode('، ', $saleMaalCustomers->get($bill->id, '')))
                ->merge($saleMaalSales->get($bill->id, collect())->pluck('name_ur'))
                ->filter()
                ->unique()
                ->implode('، ');
        });
    }

    public function create(Request $request): View
    {
        $client = $request->attributes->get('clientPortalClient');
        abort_unless($client instanceof Client, 404);

        $validated = $request->validate([
            'search' => ['nullable', 'string', 'max:50'],
        ]);
        $billSearch = trim($validated['search'] ?? '');

        $db = $this->databases->connection($client);
        $seq = $this->sharedBillSequence($db);
        $nextInv = $seq ? ($seq->prefix.$seq->current_number) : '1';

        // Party accounts (بیوپاری type)
        $parties = $db->table('accounts as a')
            ->join('account_types as t', 't.id', '=', 'a.account_type_id')
            ->where('t.name_en', 'Party')
            ->where('a.is_active', true)
            ->orderBy('a.name_ur')
            ->get(['a.id', 'a.code', 'a.name_ur', 'a.name_en',
                'a.commission_pct', 'a.city']);

        // Customer and Cash accounts can both be selected on a Sale Maal line.
        $customers = $db->table('accounts as a')
            ->join('account_types as t', 't.id', '=', 'a.account_type_id')
            ->whereIn('t.name_en', ['Customer', 'Cash'])
            ->where('a.is_active', true)
            ->orderBy('a.name_ur')
            ->get(['a.id', 'a.code', 'a.name_ur', 'a.name_en', 'a.city']);

        // Marfat — same as Customer accounts (used as reference)
        $marfatList = $customers;

        // Items (جنس)
        $items = $db->table('items')
            ->where('is_active', true)
            ->orderBy('name_ur')
            ->get(['id', 'code', 'name_ur', 'name_en',
                'default_commission_pct', 'default_mazdoori_rate',
                'default_market_fee_rate', 'default_munshiana_rate',
                'default_lagana']);

        // charge_heads (for rates lookup)
        $chargeHeads = $db->table('charge_heads')
            ->orderBy('sort_order')
            ->get(['id', 'name_en', 'calc_type']);

        // Show recent bills by default and every matching bill for a search.
        $recentBills = $db->table('bills as bills')
            ->leftJoin('accounts as parties', 'parties.id', '=', 'bills.party_account_id')
            ->where('bills.bill_type', 1)
            ->where('bills.status', '!=', 'reversed')
            ->when($billSearch !== '', fn ($query) => $query->where('bills.inv_no', 'like', '%'.$billSearch.'%'))
            ->orderByDesc('bills.id')
            ->when($billSearch === '', fn ($query) => $query->limit(50))
            ->get([
                'bills.id',
                'bills.inv_no',
                'bills.bill_type',
                'bills.bill_date',
                'bills.status',
                'bills.lot_nag',
                'parties.name_ur as party_name',
            ]);

        $billItemNames = $db->table('bill_lines as lines')
            ->join('items', 'items.id', '=', 'lines.item_id')
            ->whereIn('lines.bill_id', $recentBills->pluck('id'))
            ->orderBy('lines.sort_order')
            ->get(['lines.bill_id', 'items.name_ur'])
            ->groupBy('bill_id')
            ->map(fn ($items) => $items->pluck('name_ur')->unique()->implode('، '));
        $recentBills->each(function ($bill) use ($billItemNames): void {
            $bill->item_names = $billItemNames->get($bill->id, '');
        });
        $this->attachBillCustomerDetails($db, $recentBills);

        $editableBill = null;
        if ($request->filled('edit')) {
            $editableBill = $db->table('bills')
                ->where('bill_type', 1)
                ->where('status', '!=', 'reversed')
                ->where('id', $request->integer('edit'))
                ->first();

            abort_unless($editableBill, 404);
        } elseif ($billSearch !== '') {
            $editableBill = $db->table('bills')
                ->where('bill_type', 1)
                ->where('status', '!=', 'reversed')
                ->where(function ($query) use ($billSearch, $recentBills): void {
                    $query->where('inv_no', $billSearch);
                    if ($recentBills->count() === 1) {
                        $query->orWhere('id', $recentBills->first()->id);
                    }
                })
                ->first();
        }

        if ($editableBill) {
            $editableBill->lines = $db->table('bill_lines as lines')
                ->leftJoin('accounts as customers', 'customers.id', '=', 'lines.customer_account_id')
                ->leftJoin('items', 'items.id', '=', 'lines.item_id')
                ->where('lines.bill_id', $editableBill->id)
                ->orderBy('lines.sort_order')
                ->get([
                    'lines.line_date', 'lines.customer_account_id', 'customers.code as customer_code',
                    'customers.name_ur as customer_name', 'lines.item_id', 'items.code as item_code',
                    'items.name_ur as item_name', 'lines.nag', 'lines.wazan', 'lines.rate',
                    'lines.lagana', 'lines.lagana_amount', 'lines.trader_rate',
                ]);
            $editableBill->charges = $db->table('bill_charges')
                ->join('charge_heads', 'charge_heads.id', '=', 'bill_charges.charge_head_id')
                ->where('bill_charges.bill_id', $editableBill->id)
                ->get([
                    'charge_heads.name_en',
                    'bill_charges.rate',
                    'bill_charges.amount',
                    'bill_charges.allocation_type',
                    'bill_charges.customer_account_id',
                ])
                ->keyBy('name_en');
        }

        // Marka list (distinct from existing bills)
        $markaList = $db->table('bills')
            ->whereNotNull('marka')
            ->where('marka', '!=', '')
            ->distinct()
            ->orderBy('marka')
            ->pluck('marka');

        return view('portal.bills.sale', compact(
            'client', 'nextInv', 'parties', 'customers',
            'marfatList', 'items', 'chargeHeads', 'recentBills', 'markaList', 'billSearch', 'editableBill'
        ));
    }

    public function allBills(Request $request): View
    {
        return $this->billReport($request, false);
    }

    public function allSaleBills(Request $request): View
    {
        return $this->billReport($request, true);
    }

    public function printSelected(Request $request): View
    {
        $client = $request->attributes->get('clientPortalClient');
        abort_unless($client instanceof Client, 404);

        $validated = $request->validate([
            'ids' => ['required', 'array', 'min:1', 'max:50'],
            'ids.*' => ['required', 'integer', 'min:1', 'distinct'],
        ]);
        $billIds = array_map('intval', $validated['ids']);
        $db = $this->databases->connection($client);

        $bills = $db->table('bills as bills')
            ->leftJoin('accounts as parties', 'parties.id', '=', 'bills.party_account_id')
            ->leftJoin('accounts as marfat', 'marfat.id', '=', 'bills.marfat_account_id')
            ->whereIn('bills.id', $billIds)
            ->where('bills.bill_type', 1)
            ->where('bills.status', '!=', 'reversed')
            ->orderBy('bills.bill_date')
            ->orderBy('bills.id')
            ->get([
                'bills.id', 'bills.inv_no', 'bills.bill_type', 'bills.bill_date',
                'bills.marka', 'bills.vehicle_no', 'bills.container_no', 'bills.lot_nag', 'bills.status',
                'parties.code as party_code', 'parties.name_ur as party_name',
                'parties.name_en as party_name_en', 'marfat.name_ur as marfat_name',
            ]);

        abort_unless($bills->count() === count($billIds), 404);

        $lines = $db->table('bill_lines as lines')
            ->leftJoin('accounts as customers', 'customers.id', '=', 'lines.customer_account_id')
            ->leftJoin('items', 'items.id', '=', 'lines.item_id')
            ->whereIn('lines.bill_id', $billIds)
            ->orderBy('lines.sort_order')
            ->get([
                'lines.bill_id', 'customers.code as customer_code', 'customers.name_ur as customer_name',
                'items.code as item_code', 'items.name_ur as item_name', 'lines.nag', 'lines.wazan',
                'lines.rate', 'lines.lagana', 'lines.cust_amount', 'lines.party_amount',
            ])
            ->groupBy('bill_id');

        $charges = $db->table('bill_charges as charges')
            ->join('charge_heads as heads', 'heads.id', '=', 'charges.charge_head_id')
            ->whereIn('charges.bill_id', $billIds)
            ->orderBy('heads.sort_order')
            ->get([
                'charges.bill_id', 'heads.name_ur', 'heads.name_en', 'charges.rate', 'charges.amount',
            ])
            ->groupBy('bill_id');

        $bills->each(function ($bill) use ($lines, $charges): void {
            $bill->lines = $lines->get($bill->id, collect());
            $bill->charges = $charges->get($bill->id, collect());
            $bill->gross_amount = $bill->lines->sum('party_amount');
            $bill->expense_amount = $bill->charges->sum('amount');
            $bill->safi_amount = $bill->gross_amount - $bill->expense_amount;
        });

        $settings = $db->table('settings')->pluck('value', 'key');
        $firmName = $settings->get('firm_name') ?: $client->name;
        $firmAddress = $settings->get('address') ?: $client->address;
        $firmPhones = collect([
            $settings->get('phone') ?: $client->phone,
        ])->filter(fn ($phone) => filled($phone))->unique()->values();
        $firmContacts = $this->firmContacts($db, 'bills');

        return view('portal.bills.print', compact('bills', 'client', 'firmName', 'firmAddress', 'firmPhones', 'firmContacts'));
    }

    private function firmContacts(Connection $database, string $visibility): Collection
    {
        $settings = $database->table('settings')->pluck('value', 'key');
        $profile = json_decode((string) $settings->get('settings_profile'), true) ?: [];
        $contacts = $profile['contacts'] ?? null;

        if (! array_key_exists('contacts', $profile)) {
            $contacts = collect(['phone_2', 'phone_3'])
                ->map(fn (string $key): ?array => filled($settings->get($key)) ? [
                    'name' => '',
                    'phone' => $settings->get($key),
                    'show_on_bills' => true,
                    'show_on_reports' => false,
                ] : null)
                ->filter()
                ->values()
                ->all();
        }

        return collect($contacts)
            ->filter(fn ($contact): bool => is_array($contact)
                && in_array($contact['show_on_'.$visibility] ?? false, [true, 1, '1'], true)
                && filled($contact['phone'] ?? null))
            ->values();
    }

    private function billReport(Request $request, bool $saleOnly): View
    {
        $client = $request->attributes->get('clientPortalClient');
        abort_unless($client instanceof Client, 404);

        $filters = $this->validatedReportFilters($request);
        $db = $this->databases->connection($client);

        $bills = $db->table('bills as bills')
            ->leftJoin('accounts as parties', 'parties.id', '=', 'bills.party_account_id')
            ->leftJoin('accounts as marfat', 'marfat.id', '=', 'bills.marfat_account_id')
            ->where('bills.status', '!=', 'reversed')
            ->where('bills.bill_type', 1)
            ->when($filters['from'] !== '', fn ($query) => $query->whereDate('bills.bill_date', '>=', $filters['from']))
            ->when($filters['to'] !== '', fn ($query) => $query->whereDate('bills.bill_date', '<=', $filters['to']))
            ->when($filters['invoice'] !== '', fn ($query) => $query->where('bills.inv_no', 'like', '%'.$filters['invoice'].'%'))
            ->when($filters['status'] !== '', fn ($query) => $query->where('bills.status', $filters['status']))
            ->when($filters['customer_id'] !== '', function ($query) use ($filters): void {
                $query->where(function ($customerQuery) use ($filters): void {
                    $customerQuery->whereExists(function ($lineQuery) use ($filters): void {
                        $lineQuery->selectRaw('1')
                            ->from('bill_lines as filter_lines')
                            ->whereColumn('filter_lines.bill_id', 'bills.id')
                            ->where('filter_lines.customer_account_id', $filters['customer_id']);
                    })->orWhereExists(function ($salesQuery) use ($filters): void {
                        $salesQuery->selectRaw('1')
                            ->from('customer_bill_sales as filter_sales')
                            ->whereColumn('filter_sales.bill_id', 'bills.id')
                            ->where('filter_sales.customer_account_id', $filters['customer_id']);
                    });
                });
            })
            ->when($filters['item_id'] !== '', function ($query) use ($filters): void {
                $query->where(function ($itemQuery) use ($filters): void {
                    $itemQuery->where('bills.item_id', $filters['item_id'])
                        ->orWhereExists(function ($lineQuery) use ($filters): void {
                            $lineQuery->selectRaw('1')
                                ->from('bill_lines as filter_lines')
                                ->whereColumn('filter_lines.bill_id', 'bills.id')
                                ->where('filter_lines.item_id', $filters['item_id']);
                        });
                });
            })
            ->orderByDesc('bills.bill_date')
            ->orderByDesc('bills.id')
            ->select([
                'bills.id', 'bills.inv_no', 'bills.bill_type', 'bills.bill_date',
                'bills.party_account_id', 'bills.marfat_account_id', 'bills.item_id',
                'bills.marka', 'bills.vehicle_no', 'bills.container_no',
                'bills.lot_nag',
                'bills.status', 'parties.code as party_code',
                'parties.name_ur as party_name', 'parties.name_en as party_name_en',
                'marfat.name_ur as marfat_name',
            ])
            ->paginate($filters['per_page'])
            ->withQueryString();

        $billIds = $bills->getCollection()->pluck('id');
        $lineGroups = $db->table('bill_lines as lines')
            ->leftJoin('accounts as customers', 'customers.id', '=', 'lines.customer_account_id')
            ->leftJoin('items', 'items.id', '=', 'lines.item_id')
            ->whereIn('lines.bill_id', $billIds)
            ->orderBy('lines.sort_order')
            ->get([
                'lines.bill_id', 'customers.name_ur as customer_name', 'customers.code as customer_code',
                'items.name_ur as item_name', 'items.code as item_code',
                'lines.nag', 'lines.wazan', 'lines.rate', 'lines.lagana',
                'lines.lagana_amount', 'lines.trader_rate', 'lines.cust_amount',
                'lines.party_amount', 'lines.diff_amount',
            ])
            ->groupBy('bill_id');
        $customerSaleGroups = $db->table('customer_bill_sales as sales')
            ->join('accounts as customers', 'customers.id', '=', 'sales.customer_account_id')
            ->whereIn('sales.bill_id', $billIds)
            ->orderBy('sales.id')
            ->get(['sales.bill_id', 'customers.name_ur as customer_name', 'sales.nag'])
            ->groupBy('bill_id');
        $chargeGroups = $db->table('bill_charges')
            ->join('charge_heads', 'charge_heads.id', '=', 'bill_charges.charge_head_id')
            ->whereIn('bill_charges.bill_id', $billIds)
            ->orderBy('charge_heads.sort_order')
            ->get([
                'bill_charges.bill_id', 'charge_heads.name_en',
                'bill_charges.rate', 'bill_charges.amount',
            ])
            ->groupBy('bill_id');

        $bills->getCollection()->each(function ($bill) use ($lineGroups, $customerSaleGroups, $chargeGroups): void {
            $bill->lines = $lineGroups->get($bill->id, collect());
            $bill->charges = $chargeGroups->get($bill->id, collect());
            $bill->item_names = $bill->lines->pluck('item_name')->filter()->unique()->implode('، ');
            $bill->customer_names = $bill->lines->pluck('customer_name')
                ->merge($customerSaleGroups->get($bill->id, collect())->pluck('customer_name'))
                ->filter()
                ->unique()
                ->implode('، ');
            $bill->expenses = $bill->charges->sum('amount');
            $bill->amount = $bill->lines->sum('party_amount') - $bill->expenses;
            $bill->credit_amount = $bill->amount + $bill->expenses;
        });

        $customers = $db->table('accounts as accounts')
            ->join('account_types as types', 'types.id', '=', 'accounts.account_type_id')
            ->where('types.name_en', 'Customer')
            ->orderBy('accounts.name_ur')
            ->get(['accounts.id', 'accounts.name_ur', 'accounts.code']);
        $items = $db->table('items')->orderBy('name_ur')->get(['id', 'name_ur', 'code']);
        $reportType = $saleOnly ? 'sale' : 'bills';
        $firmReportContacts = $this->firmContacts($db, 'reports');

        return view('portal.bills.report', compact(
            'client', 'bills', 'customers', 'items', 'filters', 'reportType', 'firmReportContacts'
        ));
    }

    public function customerExplanation(Request $request): View
    {
        $client = $request->attributes->get('clientPortalClient');
        abort_unless($client instanceof Client, 404);

        $filters = $this->validatedReportFilters($request);
        $db = $this->databases->connection($client);

        $lines = $db->table('bill_lines as lines')
            ->join('bills', 'bills.id', '=', 'lines.bill_id')
            ->join('accounts as customers', 'customers.id', '=', 'lines.customer_account_id')
            ->leftJoin('accounts as parties', 'parties.id', '=', 'bills.party_account_id')
            ->leftJoin('items', 'items.id', '=', 'lines.item_id')
            ->where('bills.bill_type', 1)
            ->where('bills.status', '!=', 'reversed')
            ->when($filters['from'] !== '', fn ($query) => $query->whereDate('bills.bill_date', '>=', $filters['from']))
            ->when($filters['to'] !== '', fn ($query) => $query->whereDate('bills.bill_date', '<=', $filters['to']))
            ->when($filters['invoice'] !== '', fn ($query) => $query->where('bills.inv_no', 'like', '%'.$filters['invoice'].'%'))
            ->when($filters['status'] !== '', fn ($query) => $query->where('bills.status', $filters['status']))
            ->when($filters['customer_id'] !== '', fn ($query) => $query->where('lines.customer_account_id', $filters['customer_id']))
            ->when($filters['item_id'] !== '', fn ($query) => $query->where('lines.item_id', $filters['item_id']))
            ->orderByDesc('bills.bill_date')
            ->orderByDesc('bills.id')
            ->orderBy('lines.sort_order')
            ->select([
                'lines.id', 'bills.inv_no', 'bills.bill_date', 'bills.status',
                'customers.name_ur as customer_name', 'customers.code as customer_code',
                'parties.name_ur as party_name', 'items.name_ur as item_name',
                'lines.nag', 'lines.wazan', 'lines.rate', 'lines.lagana',
                'lines.lagana_amount', 'lines.cust_amount', 'lines.party_amount',
                'lines.diff_amount',
            ])
            ->paginate($filters['per_page'])
            ->withQueryString();

        $customers = $db->table('accounts as accounts')
            ->join('account_types as types', 'types.id', '=', 'accounts.account_type_id')
            ->where('types.name_en', 'Customer')
            ->orderBy('accounts.name_ur')
            ->get(['accounts.id', 'accounts.name_ur', 'accounts.code']);
        $items = $db->table('items')->orderBy('name_ur')->get(['id', 'name_ur', 'code']);
        $reportType = 'customers';
        $firmReportContacts = $this->firmContacts($db, 'reports');

        return view('portal.bills.report', compact(
            'client', 'lines', 'customers', 'items', 'filters', 'reportType', 'firmReportContacts'
        ));
    }

    // ── POST /{slug}/bills/sale ───────────────────────────
    public function store(Request $request): RedirectResponse
    {
        $client = $request->attributes->get('clientPortalClient');
        abort_unless($client instanceof Client, 404);

        $validated = $request->validate([
            'inv_no' => ['required', 'string', 'max:50'],
            'bill_id' => ['nullable', 'integer', 'min:1'],
            'bill_date' => ['required', 'date'],
            'party_account_id' => ['required', 'integer', 'min:1'],
            'marfat_account_id' => ['nullable', 'integer', 'min:1'],
            'item_id' => ['nullable', 'integer', 'min:1'],
            'marka' => ['nullable', 'string', 'max:100'],
            'vehicle_no' => ['nullable', 'string', 'max:50'],
            'container_no' => ['nullable', 'string', 'max:50'],
            'status' => ['required', 'in:pending,posted'],

            // Bill lines
            'lines' => ['required', 'array', 'min:1'],
            'lines.*.line_date' => ['nullable', 'date'],
            'lines.*.customer_account_id' => ['required', 'integer', 'min:1'],
            'lines.*.item_id' => ['nullable', 'integer', 'min:1'],
            'lines.*.nag' => ['required', 'numeric', 'min:0'],
            'lines.*.wazan' => ['nullable', 'numeric', 'min:0'],
            'lines.*.rate' => ['required', 'numeric', 'min:0'],
            'lines.*.lagana' => ['nullable', 'numeric', 'min:0'],
            'lines.*.trader_rate' => ['nullable', 'numeric', 'min:0'],

            // Charges
            'charges' => ['nullable', 'array'],
            'charges.commission_pct' => ['nullable', 'numeric', 'min:0'],
            'charges.karaya' => ['nullable', 'numeric', 'min:0'],
            'charges.kharch' => ['nullable', 'numeric', 'min:0'],
            'charges.mazdoori' => ['nullable', 'numeric', 'min:0'],
            'charges.market' => ['nullable', 'numeric', 'min:0'],
            'charges.munshiana' => ['nullable', 'numeric', 'min:0'],
            'charges.stor_karaya' => ['nullable', 'numeric', 'min:0'],
            'charges.naqdi' => ['nullable', 'numeric', 'min:0'],
            'charge_allocation' => ['nullable', 'array'],
            'charge_allocation.*' => ['nullable', 'in:party,customer_specific,customer_proportional'],
            'charge_customer_id' => ['nullable', 'array'],
            'charge_customer_id.*' => ['nullable', 'integer', 'exists:client_portal.accounts,id'],
        ]);

        $db = $this->databases->connection($client);
        $isActiveParty = $db->table('accounts as accounts')
            ->join('account_types as types', 'types.id', '=', 'accounts.account_type_id')
            ->where('accounts.id', $validated['party_account_id'])
            ->where('accounts.is_active', true)
            ->where('types.name_en', 'Party')
            ->exists();
        if (! $isActiveParty) {
            throw ValidationException::withMessages([
                'party_account_id' => 'سیل مال کے لیے فعال بیوپاری اکاؤنٹ منتخب کریں۔',
            ]);
        }

        $customerAccountIds = $db->table('accounts as accounts')
            ->join('account_types as types', 'types.id', '=', 'accounts.account_type_id')
            ->whereIn('accounts.id', collect($validated['lines'])->pluck('customer_account_id')->unique())
            ->where('accounts.is_active', true)
            ->whereIn('types.name_en', ['Customer', 'Cash'])
            ->pluck('accounts.id')
            ->map(fn ($id): int => (int) $id)
            ->all();
        $customerAccountIdLookup = array_fill_keys($customerAccountIds, true);
        $invalidCustomerFields = [];
        foreach ($validated['lines'] as $index => $line) {
            if (! isset($customerAccountIdLookup[(int) $line['customer_account_id']])) {
                $invalidCustomerFields['lines.'.$index.'.customer_account_id'] =
                    'سیل لائن کے لیے فعال کسٹمر اکاؤنٹ منتخب کریں۔';
            }
        }
        if ($invalidCustomerFields !== []) {
            throw ValidationException::withMessages($invalidCustomerFields);
        }

        $billToUpdate = null;
        if (! empty($validated['bill_id'])) {
            $billToUpdate = $db->table('bills')
                ->where('bill_type', 1)
                ->where('status', '!=', 'reversed')
                ->where('id', $validated['bill_id'])
                ->first();

            abort_unless($billToUpdate, 404);
        }

        // ── Compute bill totals from lines ───────────────
        $totalNag = 0;
        $totalGross = 0;  // sum of party_amount (cust_amount when no trader_rate)
        $totalDiff = 0;

        $processedLines = [];
        foreach ($validated['lines'] as $i => $line) {
            $nag = (float) ($line['nag'] ?? 0);
            $wazan = (float) ($line['wazan'] ?? 0);
            $rate = (float) ($line['rate'] ?? 0);
            $lagana = (float) ($line['lagana'] ?? 0);
            $traderRate = isset($line['trader_rate']) && $line['trader_rate'] !== ''
                          ? (float) $line['trader_rate'] : null;

            // cust_amount = nag*(rate+lagana)  OR wazan*rate + nag*lagana
            if ($wazan > 0) {
                $custAmount = $wazan * $rate + $nag * $lagana;
            } else {
                $custAmount = $nag * ($rate + $lagana);
            }

            // party_amount = nag*traderRate  OR  custAmount if no traderRate
            if ($traderRate !== null && $traderRate > 0) {
                $partyAmount = ($wazan > 0) ? $wazan * $traderRate : $nag * $traderRate;
                $diffAmount = ($wazan > 0 ? $wazan : $nag) * ($rate - $traderRate);
            } else {
                $partyAmount = ($wazan > 0) ? $wazan * $rate : $nag * $rate;
                $diffAmount = 0;
            }

            $laganaAmount = $nag * $lagana;

            $totalNag += $nag;
            $totalGross += $partyAmount;   // بیوپاری کو دینا ہے
            $totalDiff += $diffAmount;

            $processedLines[] = [
                'line_date' => isset($line['line_date']) && $line['line_date']
                                         ? Carbon::parse($line['line_date'])->toDateString()
                                         : Carbon::parse($validated['bill_date'])->toDateString(),
                'customer_account_id' => (int) $line['customer_account_id'],
                'item_id' => isset($line['item_id']) ? (int) $line['item_id'] : null,
                'nag' => $nag,
                'wazan' => $wazan > 0 ? $wazan : null,
                'rate' => $rate,
                'lagana' => $lagana,
                'trader_rate' => $traderRate,
                'cust_amount' => round($custAmount, 2),
                'party_amount' => round($partyAmount, 2),
                'lagana_amount' => round($laganaAmount, 2),
                'diff_amount' => round($diffAmount, 2),
                'sort_order' => $i,
                'created_at' => now(),
                'updated_at' => now(),
            ];
        }

        // ── Compute charge amounts ────────────────────────
        $chargesInput = $validated['charges'] ?? [];
        $commPct = (float) ($chargesInput['commission_pct'] ?? 0);
        $commAmount = round($totalGross * $commPct / 100, 2);

        // Per-nag charges
        $karayaRate = (float) ($chargesInput['karaya'] ?? 0);
        $kharchRate = (float) ($chargesInput['kharch'] ?? 0);
        $mazdooriRate = (float) ($chargesInput['mazdoori'] ?? 0);
        $marketRate = (float) ($chargesInput['market'] ?? 0);
        $munshiRate = (float) ($chargesInput['munshiana'] ?? 0);

        // Manual charges
        $storKaraya = (float) ($chargesInput['stor_karaya'] ?? 0);
        $naqdi = (float) ($chargesInput['naqdi'] ?? 0);

        $chargeMap = [
            'Commission' => ['rate' => $commPct, 'amount' => $commAmount],
            'Karaya' => ['rate' => $karayaRate, 'amount' => round($karayaRate * $totalNag, 2)],
            'Kharch' => ['rate' => $kharchRate, 'amount' => round($kharchRate * $totalNag, 2)],
            'Mazdoori' => ['rate' => $mazdooriRate, 'amount' => round($mazdooriRate * $totalNag, 2)],
            'Market Fee' => ['rate' => $marketRate, 'amount' => round($marketRate * $totalNag, 2)],
            'Munshiana' => ['rate' => $munshiRate, 'amount' => round($munshiRate * $totalNag, 2)],
            'Store Rent' => ['rate' => $storKaraya, 'amount' => round($storKaraya * $totalNag, 2)],
            'Cash Payment' => ['rate' => 0, 'amount' => $naqdi],
        ];
        $chargeHeads = $db->table('charge_heads')
            ->whereIn('name_en', array_keys($chargeMap))
            ->get(['id', 'name_en', 'account_id'])
            ->keyBy('name_en');
        $chargeRows = [];
        $chargeAllocationErrors = [];
        foreach ($chargeMap as $nameEn => $values) {
            $amount = round((float) $values['amount'], 2);
            if ($amount <= 0) {
                continue;
            }

            $chargeHead = $chargeHeads->get($nameEn);
            if ($chargeHead === null || ! $chargeHead->account_id) {
                $chargeAllocationErrors['charges'] = 'درج شدہ خرچے کا متعلقہ اکاؤنٹ مقرر نہیں ہے۔';

                continue;
            }

            $allocationType = $nameEn === 'Cash Payment'
                ? 'party'
                : ($validated['charge_allocation'][$nameEn] ?? null);
            if (! in_array($allocationType, ['party', 'customer_specific', 'customer_proportional'], true)) {
                $chargeAllocationErrors['charge_allocation.'.$nameEn] =
                    'درج شدہ خرچے کے لیے بیوپاری یا کسٹمر کی تخصیص منتخب کریں۔';

                continue;
            }

            $customerAccountId = null;
            if ($allocationType === 'customer_specific') {
                $customerAccountId = (int) ($validated['charge_customer_id'][$nameEn] ?? 0);
                if (! isset($customerAccountIdLookup[$customerAccountId])) {
                    $chargeAllocationErrors['charge_customer_id.'.$nameEn] =
                        'خرچے کے لیے اسی انوائس کا کسٹمر منتخب کریں۔';

                    continue;
                }
            }

            $chargeRows[] = [
                'charge_head_id' => $chargeHead->id,
                'rate' => $values['rate'],
                'amount' => $amount,
                'allocation_type' => $allocationType,
                'customer_account_id' => $customerAccountId,
                'created_at' => now(),
                'updated_at' => now(),
            ];
        }
        if ($chargeAllocationErrors !== []) {
            throw ValidationException::withMessages($chargeAllocationErrors);
        }

        // ── Insert bill (DB transaction) ──────────────────
        try {
            $db->beginTransaction();

            if ($billToUpdate) {
                $this->ledgerPoster->reverse($db, (int) $billToUpdate->id);
            }

            $billData = [
                'inv_no' => $validated['inv_no'],
                'bill_type' => 1,
                'bill_date' => Carbon::parse($validated['bill_date'])->toDateString(),
                'party_account_id' => (int) $validated['party_account_id'],
                'marfat_account_id' => isset($validated['marfat_account_id'])
                                       ? (int) $validated['marfat_account_id'] : null,
                'item_id' => isset($validated['item_id'])
                                       ? (int) $validated['item_id'] : null,
                'marka' => $validated['marka'] ?? null,
                'vehicle_no' => $validated['vehicle_no'] ?? null,
                'container_no' => $validated['container_no'] ?? null,
                'lot_nag' => $totalNag,
                'status' => $validated['status'],
                'updated_at' => now(),
            ];

            if ($billToUpdate) {
                $billId = $billToUpdate->id;
                $db->table('bills')->where('id', $billId)->update($billData);
                $db->table('bill_lines')->where('bill_id', $billId)->delete();
                $db->table('bill_charges')->where('bill_id', $billId)->delete();
            } else {
                $this->sharedBillSequence($db);
                $db->table('doc_sequences')
                    ->where('doc_type', 'bill:global')
                    ->increment('current_number');
                $billData['created_at'] = now();
                $billId = $db->table('bills')->insertGetId($billData);
            }

            // Insert bill lines
            foreach ($processedLines as &$ln) {
                $ln['bill_id'] = $billId;
            }
            $db->table('bill_lines')->insert($processedLines);

            // Insert bill_charges
            if (! empty($chargeRows)) {
                $db->table('bill_charges')->insert(array_map(
                    fn (array $chargeRow): array => ['bill_id' => $billId, ...$chargeRow],
                    $chargeRows,
                ));
            }

            $this->ledgerPoster->post($db, (int) $billId);

            $db->commit();

        } catch (QueryException $e) {
            $db->rollBack();

            if (($e->errorInfo[1] ?? 0) === 1062
                || ($e->errorInfo[0] ?? '') === '23000') {
                return back()
                    ->withInput()
                    ->withErrors(['inv_no' => 'یہ انوائس نمبر پہلے سے موجود ہے۔']);
            }

            throw $e;
        } catch (Throwable $e) {
            $db->rollBack();

            throw $e;
        }

        $msg = $validated['status'] === 'pending'
            ? 'بیجک نامکمل محفوظ ہوگیا، رقم کسٹمر کے کھاتے میں درج ہے۔'
            : ($billToUpdate
                ? 'سیل مال انوائس کامیابی سے اپ ڈیٹ ہوگئی۔'
                : 'سیل مال بل کامیابی سے محفوظ ہوگیا۔');

        $redirect = redirect()->route('client.portal.bills.sale', [
            'slug' => $client->slug,
            ...($billToUpdate ? ['search' => $validated['inv_no']] : []),
        ]);

        return $redirect
            ->with('success', $msg);
    }

    public function destroy(Request $request, string $slug, int $bill): RedirectResponse
    {
        $client = $request->attributes->get('clientPortalClient');
        abort_unless($client instanceof Client, 404);

        $db = $this->databases->connection($client);
        $billRecord = $db->table('bills')
            ->where('id', $bill)
            ->where('bill_type', 1)
            ->where('status', '!=', 'reversed')
            ->first();
        abort_unless($billRecord, 404);

        $db->transaction(function () use ($db, $billRecord): void {
            $lockedBill = $db->table('bills')
                ->where('id', $billRecord->id)
                ->where('status', '!=', 'reversed')
                ->lockForUpdate()
                ->first();
            abort_unless($lockedBill !== null, 404);

            $this->ledgerPoster->reverse($db, (int) $lockedBill->id);

            $db->table('bills')->where('id', $lockedBill->id)->update([
                'status' => 'reversed',
                'updated_at' => now(),
            ]);
        });

        return redirect()->route('client.portal.bills.sale', $client->slug)
            ->with('success', 'بل حذف کرنے کے بجائے الٹ اندراج کے ساتھ محفوظ کر دیا گیا۔');
    }

    private function validatedReportFilters(Request $request): array
    {
        $validated = $request->validate([
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date'],
            'customer_id' => ['nullable', 'integer', 'min:1'],
            'item_id' => ['nullable', 'integer', 'min:1'],
            'invoice' => ['nullable', 'string', 'max:50'],
            'status' => ['nullable', 'in:pending,posted'],
            'per_page' => ['nullable', 'in:10,25,50,100'],
        ]);

        return [
            'from' => $validated['from'] ?? '',
            'to' => $validated['to'] ?? '',
            'customer_id' => (string) ($validated['customer_id'] ?? ''),
            'item_id' => (string) ($validated['item_id'] ?? ''),
            'invoice' => trim($validated['invoice'] ?? ''),
            'status' => $validated['status'] ?? '',
            'per_page' => (int) ($validated['per_page'] ?? 10),
        ];
    }
}
