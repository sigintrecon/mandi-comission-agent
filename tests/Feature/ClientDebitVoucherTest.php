<?php

namespace Tests\Feature;

use App\Models\Client;
use App\Services\ClientPortalDatabase;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class ClientDebitVoucherTest extends TestCase
{
    use RefreshDatabase;

    private ?string $tenantDatabasePath = null;

    protected function tearDown(): void
    {
        DB::disconnect('client_portal');
        DB::disconnect('client_provisioning');
        DB::purge('client_portal');
        DB::purge('client_provisioning');
        gc_collect_cycles();

        if ($this->tenantDatabasePath !== null && file_exists($this->tenantDatabasePath)) {
            unlink($this->tenantDatabasePath);
        }

        parent::tearDown();
    }

    public function test_debit_voucher_page_shows_the_next_number_and_today_entries(): void
    {
        $this->travelTo(now()->setDate(2026, 11, 29)->startOfDay());
        $client = $this->createTenant();
        $database = DB::connection('client_portal');
        $database->table('accounts')->where('id', 1)->update(['marfat_account_id' => 3]);
        $database->table('vouchers')->insert([
            'inv_no' => '454',
            'voucher_type' => 'debit',
            'voucher_date' => '2026-11-29',
            'account_id' => 1,
            'marfat_account_id' => 3,
            'amount' => -250,
            'narration' => 'آج کی تفصیل',
            'status' => 'posted',
        ]);

        $response = $this->withSession($this->portalSession($client))
            ->get(route('client.portal.vouchers.debit', ['slug' => $client->slug]));

        $response->assertOk()
            ->assertSee('value="455"', false)
            ->assertSee('name="party_account_id"', false)
            ->assertSee('name="marfat_account_id"', false)
            ->assertSee('آج کی تفصیل')
            ->assertSee('معرفت')
            ->assertSee('کھاتہ پارٹی لیجر')
            ->assertSee('id="ls"', false)
            ->assertSee('id="rs"', false)
            ->assertSee('data-marfat-account-id="3"', false)
            ->assertSee('id="marfat-code"', false)
            ->assertSee('<select id="marfat-code"', false)
            ->assertSee('data-marfat-account-code="4001"', false)
            ->assertSee('data-marfat-account-name="مارکیٹ فیس"', false)
            ->assertDontSee('id="account-options"', false)
            ->assertSee('250.00')
            ->assertDontSee('-250.00')
            ->assertDontSee('آج کی انٹریاں')
            ->assertDontSee('رقم جمع کرنے کے بعد')
            ->assertDontSee('id="projected-balance"', false)
            ->assertDontSee('id="new-button"', false)
            ->assertDontSee('اس نمبر کا بنام واؤچر نہیں ملا')
            ->assertSee('id="invoice-number"', false)
            ->assertSee('autofocus', false)
            ->assertSee('await lookupVoucher();', false)
            ->assertSee('moveFocusToNextField(invoiceInput);', false)
            ->assertSee('form.addEventListener(\'keydown\', async (event) => {', false)
            ->assertSee("document.getElementById('narration'),", false)
            ->assertSee("...(form.dataset.voucherType === 'agrai' ? [] : [marfatCodeInput]),", false);
    }

    public function test_credit_voucher_has_its_own_number_and_reduces_the_party_balance(): void
    {
        $this->travelTo(now()->setDate(2026, 11, 29)->startOfDay());
        $client = $this->createTenant();
        $database = DB::connection('client_portal');
        $database->table('accounts')->where('id', 1)->update(['opening_debit' => 500]);
        $database->table('doc_sequences')->where('doc_type', 'voucher:debit')->update([
            'current_number' => 4,
        ]);
        $database->table('doc_sequences')->where('doc_type', 'voucher:credit')->update([
            'current_number' => 1,
        ]);
        $database->table('vouchers')->insert([
            'inv_no' => '1',
            'voucher_type' => 'debit',
            'voucher_date' => '2026-11-28',
            'account_id' => 1,
            'amount' => 10,
            'status' => 'posted',
        ]);
        $session = $this->portalSession($client);

        $this->withSession($session)
            ->get(route('client.portal.vouchers.credit', ['slug' => $client->slug]))
            ->assertOk()
            ->assertSee('جمع رقم')
            ->assertSee('value="1"', false)
            ->assertSee('name="voucher_id"', false)
            ->assertSee(route('client.portal.vouchers.credit.lookup', ['slug' => $client->slug]), false)
            ->assertSee('کھاتہ پارٹی لیجر');

        $this->withSession($session)
            ->post(route('client.portal.vouchers.credit.store', ['slug' => $client->slug]), [
                'inv_no' => '1',
                'voucher_date' => '2026-11-29',
                'party_account_id' => 1,
                'party_code' => '4000',
                'amount' => 125,
                'narration' => 'جمع رقم اندراج',
            ])
            ->assertRedirect(route('client.portal.vouchers.credit', ['slug' => $client->slug]));

        $voucherId = (int) $database->table('vouchers')
            ->where('voucher_type', 'credit')
            ->value('id');
        $this->assertDatabaseHas('vouchers', [
            'id' => $voucherId,
            'inv_no' => '1',
            'voucher_type' => 'credit',
            'amount' => 125,
            'status' => 'posted',
        ], 'client_portal');
        $this->assertSame(2, (int) $database->table('doc_sequences')
            ->where('doc_type', 'voucher:credit')->value('current_number'));
        $this->assertSame(4, (int) $database->table('doc_sequences')
            ->where('doc_type', 'voucher:debit')->value('current_number'));
        $this->assertSame(125.0, (float) $database->table('ledger_entries')
            ->where('account_id', 1)->sum('credit'));
        $this->assertSame(125.0, (float) $database->table('ledger_entries')
            ->where('account_id', 2)->sum('debit'));

        $this->withSession($session)
            ->get(route('client.portal.vouchers.credit', ['slug' => $client->slug]))
            ->assertOk()
            ->assertSee('جمع رقم اندراج')
            ->assertSee('value="2"', false)
            ->assertSee("amountInput.addEventListener('input', updateBalancePreview);", false)
            ->assertSee("['credit', 'agrai'].includes(form.dataset.voucherType)", false)
            ->assertSee("currentBalanceNormalBalance === 'jama'", false)
            ->assertSee("currentBalanceNormalBalance === 'banam'", false)
            ->assertSee('currentBalance + (increasesNaturalBalance ? amount : -amount)', false);

        $this->withSession($session)
            ->get(route('client.portal.vouchers.debit', ['slug' => $client->slug]))
            ->assertOk()
            ->assertSee('value="4"', false);

        $this->withSession($session)
            ->getJson(route('client.portal.vouchers.credit.lookup', [
                'slug' => $client->slug,
                'inv_no' => '1',
            ]))
            ->assertOk()
            ->assertJsonPath('voucher.inv_no', '1');

        $this->withSession($session)
            ->getJson(route('client.portal.vouchers.credit.ledger', [
                'slug' => $client->slug,
                'account_id' => 1,
            ]))
            ->assertOk()
            ->assertJsonPath('total_debit', 500)
            ->assertJsonPath('total_credit', 125)
            ->assertJsonPath('balance', 375);

        $this->withSession($session)
            ->post(route('client.portal.vouchers.credit.store', ['slug' => $client->slug]), [
                'voucher_id' => $voucherId,
                'inv_no' => '1',
                'voucher_date' => '2026-11-29',
                'party_account_id' => 1,
                'party_code' => '4000',
                'amount' => 200,
                'narration' => 'اپ ڈیٹ شدہ جمع رقم',
            ])
            ->assertRedirect(route('client.portal.vouchers.credit', ['slug' => $client->slug]));

        $this->withSession($session)
            ->getJson(route('client.portal.vouchers.credit.ledger', [
                'slug' => $client->slug,
                'account_id' => 1,
            ]))
            ->assertOk()
            ->assertJsonPath('total_debit', 500)
            ->assertJsonPath('total_credit', 200)
            ->assertJsonPath('balance', 300);

        $this->withSession($session)
            ->delete(route('client.portal.vouchers.credit.destroy', [
                'slug' => $client->slug,
                'voucher' => $voucherId,
            ]))
            ->assertRedirect(route('client.portal.vouchers.credit', ['slug' => $client->slug]));

        $this->assertDatabaseHas('vouchers', [
            'id' => $voucherId,
            'status' => 'reversed',
        ], 'client_portal');
        $this->withSession($session)
            ->getJson(route('client.portal.vouchers.credit.ledger', [
                'slug' => $client->slug,
                'account_id' => 1,
            ]))
            ->assertOk()
            ->assertJsonPath('balance', 500);
    }

    public function test_agrai_keeps_customer_posting_and_transfers_cash_account_collection_to_company(): void
    {
        $this->travelTo(now()->setDate(2026, 11, 30)->startOfDay());
        $client = $this->createTenant();
        $database = DB::connection('client_portal');
        $database->table('accounts')->where('id', 1)->update(['opening_debit' => 125000]);
        $session = $this->portalSession($client);

        $this->withSession($session)
            ->get(route('client.portal.vouchers.agrai', ['slug' => $client->slug]))
            ->assertOk()
            ->assertSee('<title>وصولی — Voucher Test Mandi</title>', false)
            ->assertSee('value="1"', false)
            ->assertSee('data-account-id="1"', false)
            ->assertSee('data-account-id="2"', false)
            ->assertSee('value="4002"', false)
            ->assertSee('اگراہی- رقم')
            ->assertSee('وصولی Rs')
            ->assertSee('name="party_account_id"', false)
            ->assertSee('کسٹمر بقایا لیجر')
            ->assertSee('بقایا رقم')
            ->assertSee("currentAccountType === 'Cash'", false)
            ->assertDontSee('data-company-account-id', false)
            ->assertSee('id="marfat-code"', false)
            ->assertSee('hidden', false);

        $this->withSession($session)
            ->post(route('client.portal.vouchers.agrai.store', ['slug' => $client->slug]), [
                'inv_no' => '1',
                'voucher_date' => '2026-11-30',
                'party_account_id' => 1,
                'party_code' => '4000',
                'amount' => 40000,
                'narration' => 'وصولی اندراج',
            ])
            ->assertRedirect(route('client.portal.vouchers.agrai', ['slug' => $client->slug]));

        $voucherId = (int) $database->table('vouchers')
            ->where('voucher_type', 'agrai')
            ->value('id');
        $this->assertDatabaseHas('vouchers', [
            'id' => $voucherId,
            'inv_no' => '1',
            'voucher_type' => 'agrai',
            'account_id' => 1,
            'amount' => 40000,
            'status' => 'posted',
        ], 'client_portal');
        $this->assertSame(2, (int) $database->table('doc_sequences')
            ->where('doc_type', 'voucher:agrai')->value('current_number'));
        $this->assertSame(40000.0, (float) $database->table('ledger_entries')
            ->where('account_id', 2)->sum('debit'));
        $this->assertSame(40000.0, (float) $database->table('ledger_entries')
            ->where('account_id', 4)->sum('credit'));
        $this->assertSame(0.0, (float) $database->table('ledger_entries')
            ->where('account_id', 1)->sum('credit'));

        $this->withSession($session)
            ->getJson(route('client.portal.vouchers.agrai.ledger', [
                'slug' => $client->slug,
                'account_id' => 1,
                'voucher_type' => 'agrai',
            ]))
            ->assertOk()
            ->assertJsonPath('account.id', 1)
            ->assertJsonPath('total_debit', 125000)
            ->assertJsonPath('total_credit', 40000)
            ->assertJsonPath('balance', 85000)
            ->assertJsonPath('entries.0.credit', 40000)
            ->assertJsonPath('entries.0.balance', 85000);

        $this->withSession($session)
            ->getJson(route('client.portal.vouchers.agrai.lookup', [
                'slug' => $client->slug,
                'inv_no' => '1',
            ]))
            ->assertOk()
            ->assertJsonPath('voucher.inv_no', '1')
            ->assertJsonPath('party.id', 1);

        $this->withSession($session)
            ->post(route('client.portal.vouchers.agrai.store', ['slug' => $client->slug]), [
                'voucher_id' => $voucherId,
                'inv_no' => '1',
                'voucher_date' => '2026-11-30',
                'party_account_id' => 1,
                'party_code' => '4000',
                'amount' => 100000,
                'narration' => 'وصولی اپ ڈیٹ',
            ])
            ->assertRedirect(route('client.portal.vouchers.agrai', ['slug' => $client->slug]));
        $this->withSession($session)
            ->getJson(route('client.portal.vouchers.agrai.ledger', [
                'slug' => $client->slug,
                'account_id' => 1,
            ]))
            ->assertOk()
            ->assertJsonPath('balance', 25000);

        $this->withSession($session)
            ->delete(route('client.portal.vouchers.agrai.destroy', [
                'slug' => $client->slug,
                'voucher' => $voucherId,
            ]))
            ->assertRedirect(route('client.portal.vouchers.agrai', ['slug' => $client->slug]));
        $this->withSession($session)
            ->getJson(route('client.portal.vouchers.agrai.ledger', [
                'slug' => $client->slug,
                'account_id' => 1,
            ]))
            ->assertOk()
            ->assertJsonPath('balance', 125000)
            ->assertJsonCount(0, 'entries');
        $this->assertDatabaseHas('vouchers', [
            'id' => $voucherId,
            'status' => 'reversed',
        ], 'client_portal');

        $this->withSession($session)
            ->post(route('client.portal.vouchers.agrai.store', ['slug' => $client->slug]), [
                'inv_no' => '2',
                'voucher_date' => '2026-11-30',
                'party_account_id' => 2,
                'party_code' => '4002',
                'amount' => 1000,
            ])
            ->assertRedirect(route('client.portal.vouchers.agrai', ['slug' => $client->slug]));

        $this->assertDatabaseHas('vouchers', [
            'inv_no' => '2',
            'voucher_type' => 'agrai',
            'account_id' => 2,
            'amount' => 1000,
            'status' => 'posted',
        ], 'client_portal');
        $cashVoucherId = $database->table('vouchers')
            ->where('voucher_type', 'agrai')
            ->where('inv_no', '2')
            ->value('id');
        $cashTransactionId = $database->table('ledger_txns')
            ->where('source_type', 'voucher')
            ->where('source_id', $cashVoucherId)
            ->value('id');

        $this->assertDatabaseHas('ledger_entries', [
            'ledger_txn_id' => $cashTransactionId,
            'account_id' => 2,
            'debit' => 0,
            'credit' => 1000,
        ], 'client_portal');
        $this->assertDatabaseHas('ledger_entries', [
            'ledger_txn_id' => $cashTransactionId,
            'account_id' => 4,
            'debit' => 1000,
            'credit' => 0,
        ], 'client_portal');

        foreach (['debit', 'credit', 'agrai', 'jv'] as $voucherType) {
            $ledger = $this->withSession($session)
                ->getJson(route('client.portal.vouchers.'.$voucherType.'.ledger', [
                    'slug' => $client->slug,
                    'account_id' => 2,
                ]))
                ->assertOk()
                ->assertJsonPath('account.account_type', 'Cash')
                ->assertJsonPath('balance', -1000)
                ->assertJsonPath('total_debit', 0)
                ->assertJsonPath('total_credit', 1000);

            if ($voucherType === 'agrai') {
                $ledger->assertJsonCount(1, 'entries')
                    ->assertJsonPath('entries.0.inv_no', '2')
                    ->assertJsonPath('entries.0.credit', 1000)
                    ->assertJsonPath('total_credit', 1000);
            } else {
                $ledger->assertJsonCount(0, 'entries');
            }
        }
    }

    public function test_credit_voucher_to_cash_account_posts_cash_debit_against_company_income(): void
    {
        $client = $this->createTenant();
        $database = DB::connection('client_portal');
        $session = $this->portalSession($client);

        $this->withSession($session)
            ->post(route('client.portal.vouchers.credit.store', ['slug' => $client->slug]), [
                'inv_no' => '1',
                'voucher_date' => '2026-12-03',
                'party_account_id' => 2,
                'party_code' => '4002',
                'amount' => 1000,
            ])
            ->assertRedirect(route('client.portal.vouchers.credit', ['slug' => $client->slug]));

        $voucherId = (int) $database->table('vouchers')
            ->where('voucher_type', 'credit')
            ->where('inv_no', '1')
            ->value('id');
        $transactionId = (int) $database->table('ledger_txns')
            ->where('source_type', 'voucher')
            ->where('source_id', $voucherId)
            ->value('id');
        $this->assertDatabaseHas('ledger_entries', [
            'ledger_txn_id' => $transactionId,
            'account_id' => 2,
            'debit' => 1000,
            'credit' => 0,
        ], 'client_portal');
        $this->assertDatabaseHas('ledger_entries', [
            'ledger_txn_id' => $transactionId,
            'account_id' => 4,
            'debit' => 0,
            'credit' => 1000,
        ], 'client_portal');
        $this->assertSame(1000.0, (float) $database->table('ledger_entries')
            ->where('ledger_txn_id', $transactionId)->sum('debit'));
        $this->assertSame(1000.0, (float) $database->table('ledger_entries')
            ->where('ledger_txn_id', $transactionId)->sum('credit'));

        foreach (['debit', 'credit', 'agrai', 'jv'] as $voucherType) {
            $ledger = $this->withSession($session)
                ->getJson(route('client.portal.vouchers.'.$voucherType.'.ledger', [
                    'slug' => $client->slug,
                    'account_id' => 2,
                ]))
                ->assertOk()
                ->assertJsonPath('balance', 1000)
                ->assertJsonPath('total_debit', 1000)
                ->assertJsonPath('total_credit', 0);

            if ($voucherType === 'credit') {
                $ledger->assertJsonCount(1, 'entries')
                    ->assertJsonPath('entries.0.inv_no', '1')
                    ->assertJsonPath('entries.0.debit', 1000)
                    ->assertJsonPath('entries.0.balance', 1000);
            } else {
                $ledger->assertJsonCount(0, 'entries');
            }
        }
    }

    public function test_updating_an_existing_self_posted_cash_credit_voucher_corrects_its_balance(): void
    {
        $client = $this->createTenant();
        $database = DB::connection('client_portal');
        $session = $this->portalSession($client);
        $voucherId = $database->table('vouchers')->insertGetId([
            'inv_no' => '1',
            'voucher_type' => 'credit',
            'voucher_date' => '2026-12-03',
            'account_id' => 2,
            'amount' => 1000,
            'status' => 'posted',
        ]);
        $transactionId = $database->table('ledger_txns')->insertGetId([
            'idempotency_key' => 'legacy-cash-self-post',
            'source_type' => 'voucher',
            'source_id' => $voucherId,
            'entry_date' => '2026-12-03',
        ]);
        $database->table('ledger_entries')->insert([
            [
                'ledger_txn_id' => $transactionId,
                'account_id' => 2,
                'debit' => 1000,
                'credit' => 0,
            ],
            [
                'ledger_txn_id' => $transactionId,
                'account_id' => 2,
                'debit' => 0,
                'credit' => 1000,
            ],
        ]);

        $this->withSession($session)
            ->post(route('client.portal.vouchers.credit.store', ['slug' => $client->slug]), [
                'voucher_id' => $voucherId,
                'inv_no' => '1',
                'voucher_date' => '2026-12-03',
                'party_account_id' => 2,
                'party_code' => '4002',
                'amount' => 1000,
            ])
            ->assertRedirect(route('client.portal.vouchers.credit', ['slug' => $client->slug]));

        $this->assertDatabaseHas('ledger_txns', [
            'id' => $transactionId,
            'source_type' => 'voucher_reversed',
        ], 'client_portal');
        $this->assertDatabaseHas('ledger_entries', [
            'account_id' => 2,
            'debit' => 1000,
            'credit' => 0,
        ], 'client_portal');
        $this->assertDatabaseHas('ledger_entries', [
            'account_id' => 4,
            'debit' => 0,
            'credit' => 1000,
        ], 'client_portal');
        $this->withSession($session)
            ->getJson(route('client.portal.vouchers.credit.ledger', [
                'slug' => $client->slug,
                'account_id' => 2,
            ]))
            ->assertOk()
            ->assertJsonPath('balance', 1000)
            ->assertJsonPath('total_debit', 1000)
            ->assertJsonPath('total_credit', 0)
            ->assertJsonCount(1, 'entries')
            ->assertJsonPath('entries.0.inv_no', '1');
    }

    public function test_tenant_repair_moves_legacy_cash_credit_voucher_credit_to_company_income_idempotently(): void
    {
        $client = $this->createTenant();
        $database = DB::connection('client_portal');
        $session = $this->portalSession($client);
        $voucherId = $database->table('vouchers')->insertGetId([
            'inv_no' => '1',
            'voucher_type' => 'credit',
            'voucher_date' => '2026-12-03',
            'account_id' => 2,
            'amount' => 1000,
            'status' => 'posted',
        ]);
        $transactionId = $database->table('ledger_txns')->insertGetId([
            'idempotency_key' => 'legacy-cash-self-post',
            'source_type' => 'voucher',
            'source_id' => $voucherId,
            'entry_date' => '2026-12-03',
        ]);
        $database->table('ledger_entries')->insert([
            [
                'ledger_txn_id' => $transactionId,
                'account_id' => 2,
                'debit' => 1000,
                'credit' => 0,
            ],
            [
                'ledger_txn_id' => $transactionId,
                'account_id' => 2,
                'debit' => 0,
                'credit' => 1000,
            ],
        ]);
        config([
            'database.connections.client_provisioning' => config('database.connections.client_portal'),
        ]);
        DB::purge('client_provisioning');
        $migration = require database_path('migrations/client/0023_repair_cash_account_credit_vouchers.php');

        $migration->up();
        $migration->up();

        $this->assertSame(1, $database->table('ledger_entries')
            ->where('ledger_txn_id', $transactionId)
            ->where('account_id', 2)
            ->where('debit', 1000)
            ->where('credit', 0)
            ->count());
        $this->assertSame(1, $database->table('ledger_entries')
            ->where('ledger_txn_id', $transactionId)
            ->where('account_id', 4)
            ->where('debit', 0)
            ->where('credit', 1000)
            ->count());

        $this->withSession($session)
            ->getJson(route('client.portal.vouchers.credit.ledger', [
                'slug' => $client->slug,
                'account_id' => 2,
            ]))
            ->assertOk()
            ->assertJsonPath('balance', 1000)
            ->assertJsonPath('total_debit', 1000)
            ->assertJsonPath('total_credit', 0)
            ->assertJsonCount(1, 'entries');
    }

    public function test_account_ledger_shows_only_its_backdated_voucher_type_and_today_table_stays_current_day(): void
    {
        $this->travelTo(now()->setDate(2026, 11, 30)->startOfDay());
        $client = $this->createTenant();
        $database = DB::connection('client_portal');
        $session = $this->portalSession($client);

        foreach ([
            [
                'inv_no' => 'OLD-DEBIT',
                'voucher_type' => 'debit',
                'voucher_date' => '2026-11-27',
                'account_id' => 1,
                'amount' => 50,
                'entries' => [
                    ['account_id' => 1, 'debit' => 50, 'credit' => 0],
                    ['account_id' => 2, 'debit' => 0, 'credit' => 50],
                ],
            ],
            [
                'inv_no' => 'OLD-CREDIT',
                'voucher_type' => 'credit',
                'voucher_date' => '2026-11-28',
                'account_id' => 1,
                'amount' => 20,
                'entries' => [
                    ['account_id' => 2, 'debit' => 20, 'credit' => 0],
                    ['account_id' => 1, 'debit' => 0, 'credit' => 20],
                ],
            ],
            [
                'inv_no' => 'OLD-AGRAI',
                'voucher_type' => 'agrai',
                'voucher_date' => '2026-11-29',
                'account_id' => 1,
                'amount' => 10,
                'entries' => [
                    ['account_id' => 2, 'debit' => 10, 'credit' => 0],
                    ['account_id' => 4, 'debit' => 0, 'credit' => 10],
                ],
            ],
            [
                'inv_no' => 'OLD-JV',
                'voucher_type' => 'jv',
                'voucher_date' => '2026-11-29',
                'account_id' => null,
                'amount' => 30,
                'entries' => [
                    ['account_id' => 1, 'debit' => 30, 'credit' => 0],
                    ['account_id' => 3, 'debit' => 0, 'credit' => 30],
                ],
            ],
        ] as $voucherData) {
            $entries = $voucherData['entries'];
            unset($voucherData['entries']);
            $voucherId = $database->table('vouchers')->insertGetId([
                ...$voucherData,
                'status' => 'posted',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
            $transactionId = $database->table('ledger_txns')->insertGetId([
                'idempotency_key' => 'history-'.$voucherData['inv_no'],
                'source_type' => 'voucher',
                'source_id' => $voucherId,
                'entry_date' => $voucherData['voucher_date'],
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

        $deletedVoucherId = $database->table('vouchers')->insertGetId([
            'inv_no' => 'OLD-DELETED',
            'voucher_type' => 'debit',
            'voucher_date' => '2026-11-26',
            'account_id' => 1,
            'amount' => 500,
            'status' => 'reversed',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $deletedTransactionId = $database->table('ledger_txns')->insertGetId([
            'idempotency_key' => 'history-deleted-original',
            'source_type' => 'voucher_reversed',
            'source_id' => $deletedVoucherId,
            'entry_date' => '2026-11-26',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $database->table('ledger_entries')->insert([
            'ledger_txn_id' => $deletedTransactionId,
            'account_id' => 1,
            'debit' => 500,
            'credit' => 0,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $reversalTransactionId = $database->table('ledger_txns')->insertGetId([
            'idempotency_key' => 'history-deleted-reversal',
            'source_type' => 'voucher_reversal',
            'source_id' => $deletedVoucherId,
            'entry_date' => '2026-11-30',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $database->table('ledger_entries')->insert([
            'ledger_txn_id' => $reversalTransactionId,
            'account_id' => 1,
            'debit' => 0,
            'credit' => 500,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->withSession($session)
            ->get(route('client.portal.vouchers.debit', ['slug' => $client->slug]))
            ->assertOk()
            ->assertDontSee('OLD-DEBIT')
            ->assertDontSee('OLD-CREDIT')
            ->assertDontSee('OLD-AGRAI')
            ->assertDontSee('OLD-JV');

        foreach ([
            ['type' => 'debit', 'inv_no' => 'OLD-DEBIT'],
            ['type' => 'credit', 'inv_no' => 'OLD-CREDIT'],
            ['type' => 'agrai', 'inv_no' => 'OLD-AGRAI'],
            ['type' => 'jv', 'inv_no' => 'OLD-JV'],
        ] as $voucherType) {
            $this->withSession($session)
                ->getJson(route('client.portal.vouchers.'.$voucherType['type'].'.ledger', [
                    'slug' => $client->slug,
                    'account_id' => 1,
                ]))
                ->assertOk()
                ->assertJsonCount(1, 'entries')
                ->assertJsonPath('entries.0.inv_no', $voucherType['inv_no'])
                ->assertJsonPath('entries.0.voucher_type', $voucherType['type']);
        }

        $this->withSession($session)
            ->getJson(route('client.portal.vouchers.debit.ledger', [
                'slug' => $client->slug,
                'account_id' => 1,
            ]))
            ->assertOk()
            ->assertJsonPath('total_debit', 80)
            ->assertJsonPath('total_credit', 30)
            ->assertJsonPath('balance', 50)
            ->assertJsonPath('entries.0.inv_no', 'OLD-DEBIT')
            ->assertJsonPath('entries.0.date', '2026-11-27')
            ->assertJsonPath('entries.0.voucher_type', 'debit')
            ->assertJsonCount(1, 'entries');
    }

    public function test_tenant_migration_adds_the_marfat_account_column_idempotently(): void
    {
        $client = $this->createTenant(false);
        config([
            'database.connections.client_provisioning' => config('database.connections.client_portal'),
        ]);
        DB::purge('client_provisioning');
        $migration = require database_path('migrations/client/2026_11_29_143340_add_marfat_account_id_to_vouchers_table.php');

        $migration->up();
        $migration->up();

        $this->assertTrue(Schema::connection('client_provisioning')->hasColumn('vouchers', 'marfat_account_id'));
    }

    public function test_tenant_migration_makes_voucher_numbers_unique_per_type_idempotently(): void
    {
        $client = $this->createTenant();
        $schema = Schema::connection('client_portal');
        $schema->table('vouchers', function ($table): void {
            $table->dropUnique('vouchers_voucher_type_inv_no_unique');
            $table->unique('inv_no');
        });

        config([
            'database.connections.client_provisioning' => config('database.connections.client_portal'),
        ]);
        DB::purge('client_provisioning');
        $migration = require database_path('migrations/client/2026_11_30_161000_make_voucher_numbers_type_specific.php');

        $migration->up();
        $migration->up();

        $schema = Schema::connection('client_provisioning');
        $this->assertTrue($schema->hasIndex('vouchers', ['voucher_type', 'inv_no'], 'unique'));
        $this->assertFalse($schema->hasIndex('vouchers', ['inv_no'], 'unique'));
    }

    public function test_tenant_migration_adds_the_account_marfat_relationship_idempotently(): void
    {
        $client = $this->createTenant(true, false);
        config([
            'database.connections.client_provisioning' => config('database.connections.client_portal'),
        ]);
        DB::purge('client_provisioning');
        $migration = require database_path('migrations/client/2026_11_30_154100_add_marfat_account_id_to_accounts_table.php');

        $migration->up();
        $migration->up();

        $this->assertTrue(Schema::connection('client_provisioning')->hasColumn('accounts', 'marfat_account_id'));
    }

    public function test_party_ledger_excludes_bills_and_only_lists_its_voucher_type(): void
    {
        $client = $this->createTenant();
        $database = DB::connection('client_portal');
        $database->table('accounts')->where('id', 1)->update([
            'opening_debit' => 1000,
            'opening_credit' => 100,
        ]);
        $billTransactionId = $database->table('ledger_txns')->insertGetId([
            'idempotency_key' => 'sale-maar-ledger-history',
            'source_type' => 'bill',
            'source_id' => 12,
            'entry_date' => '2026-11-20',
            'narration' => 'سیل مال',
        ]);
        $database->table('ledger_entries')->insert([
            'ledger_txn_id' => $billTransactionId,
            'account_id' => 1,
            'debit' => 5000,
            'credit' => 0,
            'narration' => 'سیل مال کسٹمر رقم',
        ]);

        foreach ([
            ['type' => 'debit', 'amount' => 200, 'side' => 'debit'],
            ['type' => 'credit', 'amount' => 300, 'side' => 'credit'],
            ['type' => 'agrai', 'amount' => 400, 'side' => 'credit'],
        ] as $voucherData) {
            $voucherId = $database->table('vouchers')->insertGetId([
                'inv_no' => '1',
                'voucher_type' => $voucherData['type'],
                'voucher_date' => '2026-11-21',
                'account_id' => 1,
                'amount' => $voucherData['amount'],
                'narration' => $voucherData['type'].' entry',
                'status' => 'posted',
            ]);
            $transactionId = $database->table('ledger_txns')->insertGetId([
                'idempotency_key' => 'voucher-ledger-'.$voucherData['type'],
                'source_type' => 'voucher',
                'source_id' => $voucherId,
                'entry_date' => '2026-11-21',
                'narration' => $voucherData['type'].' entry',
            ]);
            $database->table('ledger_entries')->insert([
                'ledger_txn_id' => $transactionId,
                'account_id' => 1,
                'debit' => $voucherData['side'] === 'debit' ? $voucherData['amount'] : 0,
                'credit' => $voucherData['side'] === 'credit' ? $voucherData['amount'] : 0,
                'narration' => $voucherData['type'].' entry',
            ]);
        }

        $session = $this->portalSession($client);
        $this->withSession($session)
            ->getJson(route('client.portal.vouchers.debit.ledger', [
                'slug' => $client->slug,
                'account_id' => 1,
            ]))
            ->assertOk()
            ->assertJsonPath('total_debit', 1200)
            ->assertJsonPath('total_credit', 800)
            ->assertJsonPath('balance', 5400)
            ->assertJsonCount(1, 'entries')
            ->assertJsonPath('entries.0.inv_no', '1')
            ->assertJsonPath('entries.0.voucher_type', 'debit')
            ->assertJsonPath('entries.0.debit', 200)
            ->assertJsonPath('entries.0.credit', 0)
            ->assertJsonPath('entries.0.balance', 6100);

        $this->withSession($session)
            ->getJson(route('client.portal.vouchers.credit.ledger', [
                'slug' => $client->slug,
                'account_id' => 1,
            ]))
            ->assertOk()
            ->assertJsonPath('total_debit', 1200)
            ->assertJsonPath('total_credit', 800)
            ->assertJsonPath('balance', 5400)
            ->assertJsonCount(1, 'entries')
            ->assertJsonPath('entries.0.voucher_type', 'credit')
            ->assertJsonPath('entries.0.credit', 300)
            ->assertJsonPath('entries.0.balance', 5800);

        $this->withSession($session)
            ->getJson(route('client.portal.vouchers.agrai.ledger', [
                'slug' => $client->slug,
                'account_id' => 1,
            ]))
            ->assertOk()
            ->assertJsonPath('total_debit', 1200)
            ->assertJsonPath('total_credit', 800)
            ->assertJsonPath('balance', 5400)
            ->assertJsonCount(1, 'entries')
            ->assertJsonPath('entries.0.voucher_type', 'agrai')
            ->assertJsonPath('entries.0.credit', 400)
            ->assertJsonPath('entries.0.balance', 5400);
    }

    public function test_saving_new_debit_adds_the_amount_once_to_the_opening_balance(): void
    {
        $client = $this->createTenant();
        $database = DB::connection('client_portal');
        $database->table('accounts')->where('id', 1)->update(['opening_debit' => 1000196]);
        $session = $this->portalSession($client);

        $this->withSession($session)
            ->getJson(route('client.portal.vouchers.debit.ledger', [
                'slug' => $client->slug,
                'account_id' => 1,
            ]))
            ->assertOk()
            ->assertJsonPath('balance', 1000196);

        $response = $this->withSession($session)
            ->post(route('client.portal.vouchers.debit.store', ['slug' => $client->slug]), [
                'inv_no' => '455',
                'voucher_date' => '2026-11-29',
                'party_account_id' => 1,
                'party_code' => '4000',
                'amount' => 1000196,
                'narration' => 'ڈیبٹ اندراج',
            ]);

        $response->assertRedirect(route('client.portal.vouchers.debit', ['slug' => $client->slug]));
        $this->assertDatabaseHas('vouchers', [
            'inv_no' => '455',
            'voucher_type' => 'debit',
            'account_id' => 1,
            'amount' => 1000196,
            'status' => 'posted',
        ], 'client_portal');
        $this->assertSame(2, $database->table('ledger_entries')->count());
        $this->assertSame(1000196.0, (float) $database->table('ledger_entries')
            ->where('account_id', 1)->sum('debit'));
        $this->assertSame(1000196.0, (float) $database->table('ledger_entries')
            ->where('account_id', 2)->sum('credit'));
        $this->assertSame(456, (int) $database->table('doc_sequences')
            ->where('doc_type', 'voucher:debit')->value('current_number'));

        $this->withSession($session)
            ->getJson(route('client.portal.vouchers.debit.ledger', [
                'slug' => $client->slug,
                'account_id' => 1,
            ]))
            ->assertOk()
            ->assertJsonPath('total_debit', 2000392)
            ->assertJsonPath('balance', 2000392);
    }

    public function test_lookup_loads_a_posted_debit_voucher_for_editing(): void
    {
        $client = $this->createTenant();
        $database = DB::connection('client_portal');
        $database->table('vouchers')->insert([
            'inv_no' => 'OLD-455',
            'voucher_type' => 'debit',
            'voucher_date' => '2026-11-20',
            'account_id' => 1,
            'marfat_account_id' => 3,
            'amount' => 750,
            'narration' => 'پرانا واؤچر',
            'status' => 'posted',
        ]);

        $this->withSession($this->portalSession($client))
            ->getJson(route('client.portal.vouchers.debit.lookup', [
                'slug' => $client->slug,
                'inv_no' => 'OLD-455',
            ]))
            ->assertOk()
            ->assertJsonPath('voucher.inv_no', 'OLD-455')
            ->assertJsonPath('voucher.amount', 750)
            ->assertJsonPath('party.code', '4000')
            ->assertJsonPath('marfat.code', '4001');

        $this->withSession($this->portalSession($client))
            ->getJson(route('client.portal.vouchers.debit.lookup', [
                'slug' => $client->slug,
                'inv_no' => 'NOT-FOUND',
            ]))
            ->assertNotFound();
    }

    public function test_debit_voucher_only_accepts_party_related_marfat_account(): void
    {
        $client = $this->createTenant();
        $database = DB::connection('client_portal');
        $database->table('accounts')->where('id', 1)->update(['marfat_account_id' => 3]);
        $session = $this->portalSession($client);
        $payload = [
            'inv_no' => '455',
            'voucher_date' => '2026-11-29',
            'party_account_id' => 1,
            'party_code' => '4000',
            'marfat_account_id' => 3,
            'marfat_code' => '4001',
            'amount' => 100,
        ];

        $this->withSession($session)
            ->post(route('client.portal.vouchers.debit.store', ['slug' => $client->slug]), $payload)
            ->assertRedirect(route('client.portal.vouchers.debit', ['slug' => $client->slug]));

        $this->assertDatabaseHas('vouchers', [
            'inv_no' => '455',
            'account_id' => 1,
            'marfat_account_id' => 3,
        ], 'client_portal');

        $payload['inv_no'] = '456';
        $payload['marfat_account_id'] = 2;
        $payload['marfat_code'] = '4002';

        $this->withSession($session)
            ->post(route('client.portal.vouchers.debit.store', ['slug' => $client->slug]), $payload)
            ->assertSessionHasErrors('marfat_account_id');

        $this->assertDatabaseMissing('vouchers', ['inv_no' => '456'], 'client_portal');
    }

    public function test_updating_a_debit_voucher_reverses_the_old_posting_and_keeps_its_number(): void
    {
        $client = $this->createTenant();
        $database = DB::connection('client_portal');
        $database->table('accounts')->where('id', 1)->update([
            'opening_debit' => 100,
            'marfat_account_id' => 3,
        ]);
        $voucherId = $database->table('vouchers')->insertGetId([
            'inv_no' => '455',
            'voucher_type' => 'debit',
            'voucher_date' => '2026-11-20',
            'account_id' => 1,
            'marfat_account_id' => 3,
            'amount' => 50,
            'narration' => 'پرانا',
            'status' => 'posted',
        ]);
        $oldTransactionId = $database->table('ledger_txns')->insertGetId([
            'idempotency_key' => 'voucher-original',
            'source_type' => 'voucher',
            'source_id' => $voucherId,
            'entry_date' => '2026-11-20',
            'narration' => 'پرانا',
        ]);
        $database->table('ledger_entries')->insert([
            [
                'ledger_txn_id' => $oldTransactionId,
                'account_id' => 1,
                'debit' => 50,
                'credit' => 0,
                'narration' => 'پرانا',
            ],
            [
                'ledger_txn_id' => $oldTransactionId,
                'account_id' => 2,
                'debit' => 0,
                'credit' => 50,
                'narration' => 'پرانا',
            ],
        ]);

        $response = $this->withSession($this->portalSession($client))
            ->post(route('client.portal.vouchers.debit.store', ['slug' => $client->slug]), [
                'voucher_id' => $voucherId,
                'inv_no' => '455',
                'voucher_date' => '2026-11-29',
                'party_account_id' => 1,
                'party_code' => '4000',
                'marfat_account_id' => 3,
                'marfat_code' => '4001',
                'amount' => 70,
                'narration' => 'اپ ڈیٹ شدہ',
            ]);

        $response->assertRedirect(route('client.portal.vouchers.debit', ['slug' => $client->slug]));
        $this->assertDatabaseHas('vouchers', [
            'id' => $voucherId,
            'inv_no' => '455',
            'amount' => 70,
            'narration' => 'اپ ڈیٹ شدہ',
            'status' => 'posted',
        ], 'client_portal');
        $this->assertDatabaseHas('ledger_txns', [
            'id' => $oldTransactionId,
            'source_type' => 'voucher_reversed',
        ], 'client_portal');
        $this->assertDatabaseHas('ledger_txns', [
            'source_type' => 'voucher_reversal',
            'source_id' => $voucherId,
        ], 'client_portal');
        $this->assertSame(120.0, (float) $database->table('ledger_entries')
            ->where('account_id', 1)->sum('debit'));
        $this->assertSame(50.0, (float) $database->table('ledger_entries')
            ->where('account_id', 1)->sum('credit'));
        $this->assertSame(455, (int) $database->table('doc_sequences')
            ->where('doc_type', 'voucher:debit')->value('current_number'));

        $this->withSession($this->portalSession($client))
            ->getJson(route('client.portal.vouchers.debit.ledger', [
                'slug' => $client->slug,
                'account_id' => 1,
                'exclude_voucher_id' => $voucherId,
            ]))
            ->assertOk()
            ->assertJsonPath('balance', 100);
    }

    public function test_deleting_a_debit_voucher_reverses_it_and_hides_it_from_today_entries(): void
    {
        $client = $this->createTenant();
        $database = DB::connection('client_portal');
        $voucherId = $database->table('vouchers')->insertGetId([
            'inv_no' => 'TO-DELETE',
            'voucher_type' => 'debit',
            'voucher_date' => now()->toDateString(),
            'account_id' => 1,
            'amount' => 25,
            'status' => 'posted',
        ]);
        $transactionId = $database->table('ledger_txns')->insertGetId([
            'idempotency_key' => 'voucher-to-delete',
            'source_type' => 'voucher',
            'source_id' => $voucherId,
            'entry_date' => now()->toDateString(),
        ]);
        $database->table('ledger_entries')->insert([
            [
                'ledger_txn_id' => $transactionId,
                'account_id' => 1,
                'debit' => 25,
                'credit' => 0,
            ],
            [
                'ledger_txn_id' => $transactionId,
                'account_id' => 2,
                'debit' => 0,
                'credit' => 25,
            ],
        ]);

        $response = $this->withSession($this->portalSession($client))
            ->delete(route('client.portal.vouchers.debit.destroy', [
                'slug' => $client->slug,
                'voucher' => $voucherId,
            ]));

        $response->assertRedirect(route('client.portal.vouchers.debit', ['slug' => $client->slug]));
        $this->assertDatabaseHas('vouchers', ['id' => $voucherId, 'status' => 'reversed'], 'client_portal');
        $this->assertDatabaseHas('ledger_txns', [
            'source_type' => 'voucher_reversal',
            'source_id' => $voucherId,
        ], 'client_portal');
        $this->assertSame(25.0, (float) $database->table('ledger_entries')
            ->where('account_id', 1)->sum('debit'));
        $this->assertSame(25.0, (float) $database->table('ledger_entries')
            ->where('account_id', 1)->sum('credit'));

        $this->withSession($this->portalSession($client))
            ->get(route('client.portal.vouchers.debit', ['slug' => $client->slug]))
            ->assertOk()
            ->assertDontSee('TO-DELETE');

        $this->withSession($this->portalSession($client))
            ->getJson(route('client.portal.vouchers.debit.ledger', [
                'slug' => $client->slug,
                'account_id' => 1,
            ]))
            ->assertOk()
            ->assertJsonPath('total_debit', 0)
            ->assertJsonPath('total_credit', 0)
            ->assertJsonPath('balance', 0)
            ->assertJsonPath('entries', []);
    }

    public function test_deleted_voucher_numbers_can_be_reused(): void
    {
        $client = $this->createTenant();
        $database = DB::connection('client_portal');
        $database->table('doc_sequences')
            ->where('doc_type', 'voucher:debit')
            ->update(['current_number' => 6]);
        $session = $this->portalSession($client);
        $reusableVoucherId = null;

        foreach (range(1, 5) as $number) {
            $voucherId = $database->table('vouchers')->insertGetId([
                'inv_no' => (string) $number,
                'voucher_type' => 'debit',
                'voucher_date' => now()->toDateString(),
                'account_id' => 1,
                'amount' => 2000,
                'status' => 'posted',
            ]);
            if ($number === 3) {
                $reusableVoucherId = $voucherId;
            }

            $transactionId = $database->table('ledger_txns')->insertGetId([
                'idempotency_key' => 'voucher-'.$number,
                'source_type' => 'voucher',
                'source_id' => $voucherId,
                'entry_date' => now()->toDateString(),
            ]);
            $database->table('ledger_entries')->insert([
                [
                    'ledger_txn_id' => $transactionId,
                    'account_id' => 1,
                    'debit' => 2000,
                    'credit' => 0,
                ],
                [
                    'ledger_txn_id' => $transactionId,
                    'account_id' => 2,
                    'debit' => 0,
                    'credit' => 2000,
                ],
            ]);

            $this->withSession($session)
                ->delete(route('client.portal.vouchers.debit.destroy', [
                    'slug' => $client->slug,
                    'voucher' => $voucherId,
                ]))
                ->assertRedirect(route('client.portal.vouchers.debit', ['slug' => $client->slug]));
        }

        $this->withSession($session)
            ->getJson(route('client.portal.vouchers.debit.ledger', [
                'slug' => $client->slug,
                'account_id' => 1,
            ]))
            ->assertOk()
            ->assertJsonPath('total_debit', 0)
            ->assertJsonPath('total_credit', 0)
            ->assertJsonPath('balance', 0)
            ->assertJsonPath('entries', []);

        $this->withSession($session)
            ->get(route('client.portal.vouchers.debit', ['slug' => $client->slug]))
            ->assertOk()
            ->assertSee('value="6"', false);

        $this->withSession($session)
            ->getJson(route('client.portal.vouchers.debit.lookup', [
                'slug' => $client->slug,
                'inv_no' => '3',
            ]))
            ->assertOk()
            ->assertJsonPath('reusable', true);

        $this->withSession($session)
            ->post(route('client.portal.vouchers.debit.store', ['slug' => $client->slug]), [
                'inv_no' => '3',
                'voucher_date' => now()->toDateString(),
                'party_account_id' => 1,
                'party_code' => '4000',
                'amount' => 75,
                'narration' => 'دوبارہ استعمال شدہ واؤچر',
            ])
            ->assertRedirect(route('client.portal.vouchers.debit', ['slug' => $client->slug]));

        $this->assertDatabaseHas('vouchers', [
            'id' => $reusableVoucherId,
            'inv_no' => '3',
            'status' => 'posted',
            'amount' => 75,
            'narration' => 'دوبارہ استعمال شدہ واؤچر',
        ], 'client_portal');
        $this->assertSame(1, $database->table('ledger_txns')
            ->where('source_type', 'voucher')
            ->where('source_id', $reusableVoucherId)
            ->count());
        $this->assertSame(1, $database->table('ledger_txns')
            ->where('source_type', 'voucher_reversed')
            ->where('source_id', $reusableVoucherId)
            ->count());

        $this->withSession($session)
            ->getJson(route('client.portal.vouchers.debit.ledger', [
                'slug' => $client->slug,
                'account_id' => 1,
            ]))
            ->assertOk()
            ->assertJsonPath('total_debit', 75)
            ->assertJsonPath('total_credit', 0)
            ->assertJsonPath('balance', 75)
            ->assertJsonCount(1, 'entries')
            ->assertJsonPath('entries.0.inv_no', '3');
    }

    public function test_deleted_credit_voucher_number_can_be_reused(): void
    {
        $client = $this->createTenant();
        $session = $this->portalSession($client);
        $database = DB::connection('client_portal');

        $this->withSession($session)
            ->post(route('client.portal.vouchers.credit.store', ['slug' => $client->slug]), [
                'inv_no' => '1',
                'voucher_date' => now()->toDateString(),
                'party_account_id' => 1,
                'party_code' => '4000',
                'amount' => 45,
                'narration' => 'پہلی جمع انٹری',
            ])
            ->assertRedirect(route('client.portal.vouchers.credit', ['slug' => $client->slug]));

        $voucherId = (int) $database->table('vouchers')
            ->where('voucher_type', 'credit')
            ->where('inv_no', '1')
            ->value('id');

        $this->withSession($session)
            ->delete(route('client.portal.vouchers.credit.destroy', [
                'slug' => $client->slug,
                'voucher' => $voucherId,
            ]))
            ->assertRedirect(route('client.portal.vouchers.credit', ['slug' => $client->slug]));

        $this->withSession($session)
            ->getJson(route('client.portal.vouchers.credit.lookup', [
                'slug' => $client->slug,
                'inv_no' => '1',
            ]))
            ->assertOk()
            ->assertJsonPath('reusable', true);

        $this->withSession($session)
            ->post(route('client.portal.vouchers.credit.store', ['slug' => $client->slug]), [
                'inv_no' => '1',
                'voucher_date' => now()->toDateString(),
                'party_account_id' => 1,
                'party_code' => '4000',
                'amount' => 70,
                'narration' => 'دوبارہ جمع انٹری',
            ])
            ->assertRedirect(route('client.portal.vouchers.credit', ['slug' => $client->slug]));

        $this->assertDatabaseHas('vouchers', [
            'id' => $voucherId,
            'inv_no' => '1',
            'status' => 'posted',
            'amount' => 70,
            'narration' => 'دوبارہ جمع انٹری',
        ], 'client_portal');
        $this->assertSame(1, $database->table('ledger_txns')
            ->where('source_type', 'voucher')
            ->where('source_id', $voucherId)
            ->count());
        $this->assertSame(1, $database->table('ledger_txns')
            ->where('source_type', 'voucher_reversed')
            ->where('source_id', $voucherId)
            ->count());
        $newTransactionId = (int) $database->table('ledger_txns')
            ->where('source_type', 'voucher')
            ->where('source_id', $voucherId)
            ->value('id');
        $this->assertSame(70.0, (float) $database->table('ledger_entries')
            ->where('ledger_txn_id', $newTransactionId)
            ->where('account_id', 1)
            ->value('credit'));
        $this->assertSame(70.0, (float) $database->table('ledger_entries')
            ->where('ledger_txn_id', $newTransactionId)
            ->where('account_id', 2)
            ->value('debit'));
    }

    public function test_journal_voucher_posts_edits_looks_up_and_reverses_balanced_account_entries(): void
    {
        $client = $this->createTenant();
        $session = $this->portalSession($client);
        $database = DB::connection('client_portal');
        $database->table('accounts')->whereIn('id', [1, 3])->update(['account_type_id' => 4]);

        $this->withSession($session)
            ->get(route('client.portal.vouchers.jv', ['slug' => $client->slug]))
            ->assertOk()
            ->assertSee('name="debit_account_id"', false)
            ->assertSee('name="credit_account_id"', false)
            ->assertSee('JV بنام Rs')
            ->assertSee('نام کھاتہ بنام')
            ->assertSee('نام جمع کھاتہ')
            ->assertSee('value="1"', false)
            ->assertSee('بنام رقم')
            ->assertSee('کھاتہ پارٹی لیجر');

        $this->withSession($session)
            ->post(route('client.portal.vouchers.jv.store', ['slug' => $client->slug]), [
                'inv_no' => '1',
                'voucher_date' => '2026-11-29',
                'debit_account_id' => 1,
                'credit_account_id' => 3,
                'amount' => 22780,
                'narration' => 'اکاؤنٹس کے درمیان منتقلی',
            ])
            ->assertRedirect(route('client.portal.vouchers.jv', ['slug' => $client->slug]));

        $voucher = $database->table('vouchers')->where('voucher_type', 'jv')->first();
        $originalTransactionId = (int) $database->table('ledger_txns')
            ->where('source_type', 'voucher')
            ->where('source_id', $voucher->id)
            ->value('id');
        $this->assertSame('1', $voucher->inv_no);
        $this->assertSame(2, (int) $database->table('doc_sequences')->where('doc_type', 'voucher:jv')->value('current_number'));
        $this->assertSame([
            ['account_id' => 1, 'debit' => 22780.0, 'credit' => 0.0],
            ['account_id' => 3, 'debit' => 0.0, 'credit' => 22780.0],
        ], $database->table('voucher_lines')
            ->where('voucher_id', $voucher->id)
            ->orderBy('id')
            ->get(['account_id', 'debit', 'credit'])
            ->map(fn (object $line): array => [
                'account_id' => (int) $line->account_id,
                'debit' => (float) $line->debit,
                'credit' => (float) $line->credit,
            ])
            ->all());
        $this->assertSame(2, $database->table('ledger_entries')
            ->whereIn('ledger_txn_id', $database->table('ledger_txns')
                ->where('source_type', 'voucher')
                ->where('source_id', $voucher->id)
                ->select('id'))
            ->count());
        $this->assertSame(1, $database->table('ledger_entries')
            ->whereIn('ledger_txn_id', $database->table('ledger_txns')
                ->where('source_type', 'voucher')
                ->where('source_id', $voucher->id)
                ->select('id'))
            ->distinct('ledger_txn_id')
            ->count('ledger_txn_id'));
        $this->assertSame(22780.0, (float) $database->table('ledger_entries')
            ->where('account_id', 1)->sum('debit'));
        $this->assertSame(22780.0, (float) $database->table('ledger_entries')
            ->where('account_id', 3)->sum('credit'));

        $this->withSession($session)
            ->getJson(route('client.portal.vouchers.jv.ledger', [
                'slug' => $client->slug,
                'account_id' => 1,
            ]))
            ->assertOk()
            ->assertJsonPath('balance', -22780);
        $this->withSession($session)
            ->getJson(route('client.portal.vouchers.jv.ledger', [
                'slug' => $client->slug,
                'account_id' => 3,
            ]))
            ->assertOk()
            ->assertJsonPath('balance', 22780);

        $this->withSession($session)
            ->getJson(route('client.portal.vouchers.jv.lookup', [
                'slug' => $client->slug,
                'inv_no' => '1',
            ]))
            ->assertOk()
            ->assertJsonPath('debit.id', 1)
            ->assertJsonPath('credit.id', 3)
            ->assertJsonPath('voucher.amount', 22780);

        $this->withSession($session)
            ->post(route('client.portal.vouchers.jv.store', ['slug' => $client->slug]), [
                'voucher_id' => $voucher->id,
                'inv_no' => '1',
                'voucher_date' => '2026-11-30',
                'debit_account_id' => 3,
                'credit_account_id' => 1,
                'amount' => 300,
                'narration' => 'منتقلی اپ ڈیٹ',
            ])
            ->assertRedirect(route('client.portal.vouchers.jv', ['slug' => $client->slug]));

        $this->assertDatabaseHas('ledger_txns', [
            'id' => $originalTransactionId,
            'source_type' => 'voucher_reversed',
        ], 'client_portal');
        $reversalTransactionId = (int) $database->table('ledger_txns')
            ->where('source_type', 'voucher_reversal')
            ->where('source_id', $voucher->id)
            ->value('id');
        $this->assertSame([
            ['account_id' => 1, 'debit' => 0.0, 'credit' => 22780.0],
            ['account_id' => 3, 'debit' => 22780.0, 'credit' => 0.0],
        ], $database->table('ledger_entries')
            ->where('ledger_txn_id', $reversalTransactionId)
            ->orderBy('id')
            ->get(['account_id', 'debit', 'credit'])
            ->map(fn (object $entry): array => [
                'account_id' => (int) $entry->account_id,
                'debit' => (float) $entry->debit,
                'credit' => (float) $entry->credit,
            ])
            ->all());
        $editedTransactionId = (int) $database->table('ledger_txns')
            ->where('source_type', 'voucher')
            ->where('source_id', $voucher->id)
            ->value('id');
        $this->assertSame([
            ['account_id' => 3, 'debit' => 300.0, 'credit' => 0.0],
            ['account_id' => 1, 'debit' => 0.0, 'credit' => 300.0],
        ], $database->table('ledger_entries')
            ->where('ledger_txn_id', $editedTransactionId)
            ->orderBy('id')
            ->get(['account_id', 'debit', 'credit'])
            ->map(fn (object $entry): array => [
                'account_id' => (int) $entry->account_id,
                'debit' => (float) $entry->debit,
                'credit' => (float) $entry->credit,
            ])
            ->all());

        $this->withSession($session)
            ->getJson(route('client.portal.vouchers.jv.ledger', [
                'slug' => $client->slug,
                'account_id' => 3,
            ]))
            ->assertOk()
            ->assertJsonPath('total_debit', 300)
            ->assertJsonPath('total_credit', 0)
            ->assertJsonPath('balance', -300)
            ->assertJsonCount(1, 'entries')
            ->assertJsonPath('entries.0.debit', 300)
            ->assertJsonPath('entries.0.credit', 0);
        $this->withSession($session)
            ->getJson(route('client.portal.vouchers.jv.ledger', [
                'slug' => $client->slug,
                'account_id' => 1,
            ]))
            ->assertOk()
            ->assertJsonPath('total_debit', 0)
            ->assertJsonPath('total_credit', 300)
            ->assertJsonPath('balance', 300);

        $this->withSession($session)
            ->delete(route('client.portal.vouchers.jv.destroy', [
                'slug' => $client->slug,
                'voucher' => $voucher->id,
            ]))
            ->assertRedirect(route('client.portal.vouchers.jv', ['slug' => $client->slug]));

        $this->assertDatabaseHas('ledger_txns', [
            'id' => $editedTransactionId,
            'source_type' => 'voucher_reversed',
        ], 'client_portal');
        $this->assertSame(2, $database->table('ledger_txns')
            ->where('source_type', 'voucher_reversal')
            ->where('source_id', $voucher->id)
            ->count());

        $this->withSession($session)
            ->getJson(route('client.portal.vouchers.jv.ledger', [
                'slug' => $client->slug,
                'account_id' => 3,
            ]))
            ->assertOk()
            ->assertJsonPath('total_debit', 0)
            ->assertJsonPath('total_credit', 0)
            ->assertJsonPath('balance', 0)
            ->assertJsonPath('entries', []);
        $this->withSession($session)
            ->getJson(route('client.portal.vouchers.jv.ledger', [
                'slug' => $client->slug,
                'account_id' => 1,
            ]))
            ->assertOk()
            ->assertJsonPath('balance', 0)
            ->assertJsonPath('entries', []);

        $this->withSession($session)
            ->getJson(route('client.portal.vouchers.jv.lookup', [
                'slug' => $client->slug,
                'inv_no' => '1',
            ]))
            ->assertOk()
            ->assertJsonPath('reusable', true);

        $this->withSession($session)
            ->post(route('client.portal.vouchers.jv.store', ['slug' => $client->slug]), [
                'inv_no' => '1',
                'voucher_date' => '2026-12-01',
                'debit_account_id' => 1,
                'credit_account_id' => 3,
                'amount' => 125,
                'narration' => 'دوبارہ استعمال شدہ JV',
            ])
            ->assertRedirect(route('client.portal.vouchers.jv', ['slug' => $client->slug]));

        $this->assertDatabaseHas('vouchers', [
            'id' => $voucher->id,
            'inv_no' => '1',
            'status' => 'posted',
            'amount' => 125,
            'narration' => 'دوبارہ استعمال شدہ JV',
        ], 'client_portal');
        $this->assertSame(2, $database->table('voucher_lines')
            ->where('voucher_id', $voucher->id)
            ->count());
        $this->assertSame(1, $database->table('ledger_txns')
            ->where('source_type', 'voucher')
            ->where('source_id', $voucher->id)
            ->count());

        $this->withSession($session)
            ->getJson(route('client.portal.vouchers.jv.ledger', [
                'slug' => $client->slug,
                'account_id' => 1,
            ]))
            ->assertOk()
            ->assertJsonPath('total_debit', 125)
            ->assertJsonPath('balance', -125)
            ->assertJsonCount(1, 'entries');
    }

    private function createTenant(bool $includeVoucherMarfatAccount = true, bool $includeAccountMarfat = true): Client
    {
        $this->tenantDatabasePath = tempnam(sys_get_temp_dir(), 'mandi-voucher-');
        $client = Client::query()->create([
            'name' => 'Voucher Test Mandi',
            'slug' => 'voucher-test-mandi',
            'database_name' => $this->tenantDatabasePath,
            'admin_email' => 'voucher-test@example.com',
            'admin_password' => 'password',
            'status' => 'active',
        ]);

        app(ClientPortalDatabase::class)->connection($client);

        Schema::connection('client_portal')->create('accounts', function ($table) use ($includeAccountMarfat): void {
            $table->id();
            $table->string('code')->unique();
            $table->unsignedBigInteger('account_type_id')->nullable();
            $table->string('name_ur');
            $table->string('name_en')->nullable();
            if ($includeAccountMarfat) {
                $table->unsignedBigInteger('marfat_account_id')->nullable();
            }
            $table->decimal('opening_debit', 15, 2)->default(0);
            $table->decimal('opening_credit', 15, 2)->default(0);
            $table->boolean('is_active')->default(true);
        });
        Schema::connection('client_portal')->create('account_types', function ($table): void {
            $table->id();
            $table->string('name_en');
            $table->string('normal_balance');
        });
        Schema::connection('client_portal')->create('account_roles', function ($table): void {
            $table->id();
            $table->string('role_key');
            $table->unsignedBigInteger('account_id');
        });
        Schema::connection('client_portal')->create('doc_sequences', function ($table): void {
            $table->id();
            $table->string('doc_type')->unique();
            $table->string('prefix')->default('');
            $table->unsignedBigInteger('current_number');
            $table->timestamps();
        });
        Schema::connection('client_portal')->create('vouchers', function ($table) use ($includeVoucherMarfatAccount): void {
            $table->id();
            $table->string('inv_no');
            $table->string('voucher_type');
            $table->date('voucher_date');
            $table->unsignedBigInteger('account_id')->nullable();
            if ($includeVoucherMarfatAccount) {
                $table->unsignedBigInteger('marfat_account_id')->nullable();
            }
            $table->decimal('amount', 15, 2)->default(0);
            $table->string('narration')->nullable();
            $table->string('status')->default('posted');
            $table->timestamps();
            $table->unique(['voucher_type', 'inv_no']);
        });
        Schema::connection('client_portal')->create('voucher_lines', function ($table): void {
            $table->id();
            $table->unsignedBigInteger('voucher_id');
            $table->unsignedBigInteger('account_id');
            $table->decimal('debit', 15, 2)->default(0);
            $table->decimal('credit', 15, 2)->default(0);
            $table->string('narration')->nullable();
            $table->timestamps();
        });
        Schema::connection('client_portal')->create('ledger_txns', function ($table): void {
            $table->id();
            $table->string('idempotency_key')->unique();
            $table->string('source_type');
            $table->unsignedBigInteger('source_id')->nullable();
            $table->date('entry_date');
            $table->string('narration')->nullable();
            $table->timestamps();
        });
        Schema::connection('client_portal')->create('ledger_entries', function ($table): void {
            $table->id();
            $table->unsignedBigInteger('ledger_txn_id');
            $table->unsignedBigInteger('account_id');
            $table->decimal('debit', 15, 2)->default(0);
            $table->decimal('credit', 15, 2)->default(0);
            $table->string('narration')->nullable();
            $table->timestamps();
        });

        DB::connection('client_portal')->table('accounts')->insert([
            ['id' => 1, 'code' => '4000', 'account_type_id' => 2, 'name_ur' => 'کسٹمر کھاتہ', 'name_en' => 'Customer'],
            ['id' => 2, 'code' => '4002', 'account_type_id' => 1, 'name_ur' => 'نقدی کھاتہ', 'name_en' => 'Cash'],
            ['id' => 3, 'code' => '4001', 'account_type_id' => 3, 'name_ur' => 'مارکیٹ فیس', 'name_en' => 'Market fees'],
            ['id' => 4, 'code' => '12', 'account_type_id' => 5, 'name_ur' => 'کمپنی کھاتہ', 'name_en' => 'Company Account'],
        ]);
        DB::connection('client_portal')->table('account_types')->insert([
            ['id' => 1, 'name_en' => 'Cash', 'normal_balance' => 'banam'],
            ['id' => 2, 'name_en' => 'Customer', 'normal_balance' => 'banam'],
            ['id' => 3, 'name_en' => 'Expense', 'normal_balance' => 'banam'],
            ['id' => 4, 'name_en' => 'Party', 'normal_balance' => 'jama'],
            ['id' => 5, 'name_en' => 'Income', 'normal_balance' => 'jama'],
        ]);
        DB::connection('client_portal')->table('account_roles')->insert([
            ['role_key' => 'cash', 'account_id' => 2],
            ['role_key' => 'commission', 'account_id' => 4],
        ]);
        DB::connection('client_portal')->table('doc_sequences')->insert([
            [
                'doc_type' => 'voucher:debit',
                'prefix' => '',
                'current_number' => 455,
            ],
            [
                'doc_type' => 'voucher:credit',
                'prefix' => '',
                'current_number' => 1,
            ],
            [
                'doc_type' => 'voucher:agrai',
                'prefix' => '',
                'current_number' => 1,
            ],
            [
                'doc_type' => 'voucher:jv',
                'prefix' => '',
                'current_number' => 1,
            ],
        ]);

        return $client;
    }

    private function portalSession(Client $client): array
    {
        return [
            'client_portal_auth' => [
                'client_id' => $client->id,
                'slug' => $client->slug,
            ],
        ];
    }
}
