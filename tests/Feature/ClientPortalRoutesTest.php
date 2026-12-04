<?php

namespace Tests\Feature;

use App\Models\Client;
use App\Services\ClientPortalDatabase;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request as ClientRequest;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ClientPortalRoutesTest extends TestCase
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

        if ($this->tenantDatabasePath && file_exists($this->tenantDatabasePath)) {
            unlink($this->tenantDatabasePath);
        }

        parent::tearDown();
    }

    public function test_dashboard_renders_with_registered_portal_links(): void
    {
        $this->tenantDatabasePath = tempnam(sys_get_temp_dir(), 'mandi-tenant-');
        $client = $this->createActiveClient(['database_name' => $this->tenantDatabasePath]);
        app(ClientPortalDatabase::class)->connection($client);
        Schema::connection('client_portal')->create('settings', function ($table): void {
            $table->id();
            $table->string('key')->unique();
            $table->text('value')->nullable();
            $table->timestamps();
        });

        $response = $this->withSession([
            'client_portal_auth' => [
                'client_id' => $client->id,
                'slug' => $client->slug,
            ],
        ])->get(route('client.portal.dashboard', ['slug' => $client->slug]));

        $response->assertOk()
            ->assertSee(route('client.portal.accounts.create', ['slug' => $client->slug]))
            ->assertSee(route('client.portal.items.create', ['slug' => $client->slug]))
            ->assertSee(route('client.portal.bills.sale', ['slug' => $client->slug]))
            ->assertDontSee('خرید بل')
            ->assertDontSee('کسٹمر خرید')
            ->assertSee(route('client.portal.reports.dailybook', ['slug' => $client->slug]))
            ->assertSee(route('client.portal.settings', ['slug' => $client->slug]))
            ->assertSee(route('client.portal.analysis', ['slug' => $client->slug]))
            ->assertSee('My Profile')
            ->assertSee('id="dashboard-date"', false)
            ->assertSee('id="dashboard-time"', false)
            ->assertDontSee('PAKISTAN TIME (PKT)')
            ->assertDontSee('AI Settings');
    }

    public function test_settings_page_includes_ai_settings_and_analysis_page_is_a_placeholder(): void
    {
        $this->tenantDatabasePath = tempnam(sys_get_temp_dir(), 'mandi-tenant-');
        $client = $this->createActiveClient(['database_name' => $this->tenantDatabasePath]);
        $this->createTenantAccountTables($client);
        $session = [
            'client_portal_auth' => [
                'client_id' => $client->id,
                'slug' => $client->slug,
            ],
        ];

        $this->withSession($session)
            ->get(route('client.portal.settings', ['slug' => $client->slug, 'section' => 'ai']))
            ->assertOk()
            ->assertSee('AI Provider')
            ->assertSee('API Key')
            ->assertSee('Privacy Mode')
            ->assertSee('Enable AI Agent')
            ->assertSee('settings-layout', false)
            ->assertSee('settings-sidebar', false)
            ->assertSee('settings-content', false)
            ->assertSee('settings-section-icon', false)
            ->assertSee('Company Profile')
            ->assertSee('Accounting Roles')
            ->assertSee('Backup & Restore')
            ->assertSee('Health Check')
            ->assertDontSee('Master Lists')
            ->assertDontSee('Rounding')
            ->assertDontSee('Numbering')
            ->assertDontSee('ڈیش بورڈ');

        $this->withSession($session)
            ->get(route('client.portal.settings', ['slug' => $client->slug, 'section' => 'profile']))
            ->assertOk()
            ->assertSee('Contact Persons')
            ->assertSee('Contact Name')
            ->assertSee('Phone Number')
            ->assertSee('Show on bills')
            ->assertSee('Show on reports')
            ->assertDontSee('Secondary Phone')
            ->assertDontSee('Additional Phone')
            ->assertDontSee('Bill Header Text')
            ->assertDontSee('Bill Footer Text');

        $this->withSession($session)
            ->get(route('client.portal.analysis', ['slug' => $client->slug]))
            ->assertOk()
            ->assertSee('تجزیاتی صفحہ')
            ->assertSee('فروخت شدہ مال، اگراہی، منافع و نقصان اور انوینٹری')
            ->assertDontSee('AI Provider');

        $this->withSession($session)
            ->get(route('client.portal.ai-settings', ['slug' => $client->slug]))
            ->assertRedirect(route('client.portal.settings', ['slug' => $client->slug]));
    }

    public function test_users_security_shows_user_counts_and_opens_creation_form_inline(): void
    {
        $this->tenantDatabasePath = tempnam(sys_get_temp_dir(), 'mandi-tenant-');
        $client = $this->createActiveClient(['database_name' => $this->tenantDatabasePath]);
        $this->createTenantAccountTables($client);
        $database = DB::connection('client_portal');
        $database->table('client_users')->insert([
            [
                'name' => 'Workspace Admin',
                'email' => 'admin@example.com',
                'username' => 'workspaceadmin',
                'password' => Hash::make('SecurePass123'),
                'role' => 'admin',
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'name' => 'Inactive Manager',
                'email' => 'inactive@example.com',
                'username' => 'inactivemanager',
                'password' => Hash::make('SecurePass123'),
                'role' => 'manager',
                'is_active' => false,
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ]);
        $ownerSession = [
            'client_portal_auth' => [
                'client_id' => $client->id,
                'slug' => $client->slug,
            ],
        ];

        $this->withSession($ownerSession)
            ->get(route('client.portal.settings', ['slug' => $client->slug, 'section' => 'users_security']))
            ->assertOk()
            ->assertSee('Active Users: 2')
            ->assertSee('Deactivated Users: 1')
            ->assertSee('Admin Users: 1')
            ->assertSee('Workspace Users')
            ->assertSee('Create User')
            ->assertDontSee('User Directory')
            ->assertSee('data-user-form-open="create"', false)
            ->assertSee('settings-user-form-panel', false)
            ->assertSee('aria-hidden="true"', false)
            ->assertSee('name="password"', false)
            ->assertSee('data-password-toggle', false)
            ->assertSee('.settings-password-toggle[data-password-visible="true"] [data-password-eye-open]{display:none!important}', false)
            ->assertSee('::-ms-reveal', false)
            ->assertSee('data-edit-user', false)
            ->assertSee('Edit My Profile')
            ->assertSee('data-user-mode="self"', false);

        $this->withSession($ownerSession)
            ->get(route('client.portal.settings', [
                'slug' => $client->slug,
                'section' => 'users_security',
                'create_user' => 1,
            ]))
            ->assertOk()
            ->assertSee('Workspace Users')
            ->assertSee('settings-user-form-panel', false)
            ->assertSee('width:min(50vw,760px)', false)
            ->assertSee('data-user-form-open="create"', false)
            ->assertSee('settings-user-table', false)
            ->assertSee('name="password"', false)
            ->assertSee('name="password_confirmation"', false);
    }

    public function test_user_creation_validation_errors_render_inside_the_reopened_drawer(): void
    {
        $this->tenantDatabasePath = tempnam(sys_get_temp_dir(), 'mandi-tenant-');
        $client = $this->createActiveClient(['database_name' => $this->tenantDatabasePath]);
        $this->createTenantAccountTables($client);
        $session = [
            'client_portal_auth' => [
                'client_id' => $client->id,
                'slug' => $client->slug,
            ],
        ];
        $settingsUrl = route('client.portal.settings', ['slug' => $client->slug, 'section' => 'users_security']);

        $this->followingRedirects()
            ->withSession($session)
            ->from($settingsUrl)
            ->post(route('client.portal.users.store', ['slug' => $client->slug]), [
                'name' => 'New User',
                'email' => 'new-user@example.com',
                'username' => 'newuser',
                'role' => 'data_entry_operator',
                'password' => 'short',
                'password_confirmation' => 'short',
                'user_form_mode' => 'create',
                'user_form_target_id' => '',
            ])
            ->assertOk()
            ->assertSee('data-initial-mode="create"', false)
            ->assertSee('class="settings-form-errors" role="alert"', false)
            ->assertSee('The password field must be at least 12 characters.', false)
            ->assertDontSee('<div class="errors">', false);
    }

    public function test_health_check_tabs_keep_all_settings_activity_in_the_audit_log(): void
    {
        $this->tenantDatabasePath = tempnam(sys_get_temp_dir(), 'mandi-tenant-');
        $client = $this->createActiveClient(['database_name' => $this->tenantDatabasePath]);
        $this->createTenantAccountTables($client);
        $database = DB::connection('client_portal');
        $auditEntries = [];

        for ($entryNumber = 1; $entryNumber <= 6; $entryNumber++) {
            $auditEntries[] = [
                'key' => 'settings_audit_test_'.$entryNumber,
                'value' => json_encode([
                    'section' => 'regional',
                    'actor' => 'Owner Audit '.$entryNumber,
                    'changed_at' => '2026-12-03T12:00:0'.$entryNumber.'+00:00',
                    'ip_address' => '127.0.0.1',
                    'old_values' => ['language' => 'en'],
                    'new_values' => ['language' => 'ur', 'activity_number' => $entryNumber],
                ], JSON_THROW_ON_ERROR),
                'created_at' => now(),
                'updated_at' => now(),
            ];
        }

        $database->table('settings')->insert($auditEntries);
        $session = [
            'client_portal_auth' => [
                'client_id' => $client->id,
                'slug' => $client->slug,
            ],
        ];

        $this->withSession($session)
            ->get(route('client.portal.settings', ['slug' => $client->slug, 'section' => 'health']))
            ->assertOk()
            ->assertSee('System Health')
            ->assertSee('Audit Log')
            ->assertDontSee('Owner Audit 1')
            ->assertDontSee('Recent Settings Changes');

        $this->withSession($session)
            ->get(route('client.portal.settings', [
                'slug' => $client->slug,
                'section' => 'health',
                'health_tab' => 'audit',
            ]))
            ->assertOk()
            ->assertSee('Audit Log')
            ->assertSee('Owner Audit 1')
            ->assertSee('Owner Audit 6')
            ->assertSee('Activity Number')
            ->assertSee('Language')
            ->assertSee('settings-audit-arrow', false)
            ->assertDontSee('<code', false)
            ->assertDontSee('System Health</h3>')
            ->assertDontSee('Recent Settings Changes');

        $this->withSession($session)
            ->get(route('client.portal.settings', ['slug' => $client->slug, 'section' => 'profile']))
            ->assertOk()
            ->assertDontSee('Recent Settings Changes')
            ->assertDontSee('Owner Audit 1');
    }

    public function test_settings_removes_charge_heads_and_replaces_bill_defaults_with_bill_design(): void
    {
        $this->tenantDatabasePath = tempnam(sys_get_temp_dir(), 'mandi-tenant-');
        $client = $this->createActiveClient(['database_name' => $this->tenantDatabasePath]);
        $this->createTenantAccountTables($client);
        $session = [
            'client_portal_auth' => [
                'client_id' => $client->id,
                'slug' => $client->slug,
            ],
        ];

        $this->withSession($session)
            ->get(route('client.portal.settings', ['slug' => $client->slug, 'section' => 'bill_design']))
            ->assertOk()
            ->assertSee('Bill Design')
            ->assertSee('Coming soon')
            ->assertDontSee('Bill Defaults')
            ->assertDontSee('Charge Heads')
            ->assertDontSee('Manage your business preferences, accounting rules, security, and integrations.')
            ->assertDontSee('Client Admin');

        $this->withSession($session)
            ->get(route('client.portal.settings', ['slug' => $client->slug, 'section' => 'charge_heads']))
            ->assertNotFound();
    }

    public function test_owner_can_create_edit_and_login_as_a_tenant_user(): void
    {
        Storage::fake('public');
        $this->tenantDatabasePath = tempnam(sys_get_temp_dir(), 'mandi-tenant-');
        $client = $this->createActiveClient(['database_name' => $this->tenantDatabasePath]);
        $this->createTenantAccountTables($client);
        $ownerSession = [
            'client_portal_auth' => [
                'client_id' => $client->id,
                'slug' => $client->slug,
            ],
        ];

        $this->withSession($ownerSession)
            ->post(route('client.portal.users.store', ['slug' => $client->slug]), [
                'name' => 'Ali Khan',
                'email' => 'ali@example.com',
                'username' => 'alikhan',
                'role' => 'data_entry_operator',
                'password' => 'SecurePass123',
                'password_confirmation' => 'SecurePass123',
                'avatar' => UploadedFile::fake()->createWithContent(
                    'avatar.png',
                    base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+/bXcAAAAASUVORK5CYII='),
                ),
            ])
            ->assertRedirect(route('client.portal.settings', ['slug' => $client->slug, 'section' => 'users_security']));

        $user = DB::connection('client_portal')->table('client_users')->where('username', 'alikhan')->first();
        $this->assertNotNull($user);
        $this->assertTrue(Hash::check('SecurePass123', $user->password));
        $this->assertSame('data_entry_operator', $user->role);
        $this->assertNotNull($user->avatar_path);
        Storage::disk('public')->assertExists($user->avatar_path);

        $this->post('/'.$client->slug.'/login', [
            'login' => 'ALIKHAN',
            'password' => 'SecurePass123',
        ])->assertRedirect(route('client.portal.dashboard', ['slug' => $client->slug]));

        $this->get(route('client.portal.settings', ['slug' => $client->slug, 'section' => 'users_security']))
            ->assertRedirect(route('client.portal.settings', [
                'slug' => $client->slug,
                'section' => 'users_security',
                'profile' => 1,
            ]));

        $this->get(route('client.portal.settings', [
            'slug' => $client->slug,
            'section' => 'users_security',
            'create_user' => 1,
        ]))
            ->assertRedirect(route('client.portal.settings', [
                'slug' => $client->slug,
                'section' => 'users_security',
                'profile' => 1,
            ]));

        $this->get(route('client.portal.settings', [
            'slug' => $client->slug,
            'section' => 'users_security',
            'profile' => 1,
        ]))
            ->assertOk()
            ->assertSee('My Profile')
            ->assertSee('Profile Picture')
            ->assertSee('own-profile-avatar-preview', false)
            ->assertSee('name="name"', false)
            ->assertDontSee('<input name="email"', false)
            ->assertDontSee('<input name="role"', false)
            ->assertDontSee('Owner User', false)
            ->assertDontSee('Workspace Users')
            ->assertDontSee('<aside class="settings-sidebar"', false);

        $this->put(route('client.portal.profile.update', ['slug' => $client->slug]), [
            'name' => 'Ali Profile',
            'email' => 'attacker@example.com',
            'role' => 'admin',
        ])->assertRedirect(route('client.portal.settings', [
            'slug' => $client->slug,
            'section' => 'users_security',
            'profile' => 1,
        ]));

        $this->assertDatabaseHas('client_users', [
            'id' => $user->id,
            'name' => 'Ali Profile',
            'email' => 'ali@example.com',
            'role' => 'data_entry_operator',
        ], 'client_portal');

        $staffSession = [
            'client_portal_auth' => [
                'client_id' => $client->id,
                'slug' => $client->slug,
                'client_user_id' => $user->id,
            ],
        ];
        $this->withSession($staffSession)
            ->put(route('client.portal.profile.update', ['slug' => $client->slug]), [
                'name' => 'Ali Profile',
                'password' => 'UnauthorizedReset123',
                'password_confirmation' => 'UnauthorizedReset123',
            ])
            ->assertSessionHasErrors('password');
        $this->assertTrue(Hash::check('SecurePass123', DB::connection('client_portal')->table('client_users')->where('id', $user->id)->value('password')));

        $this->withSession($ownerSession)
            ->put(route('client.portal.users.update', ['slug' => $client->slug, 'user' => $user->id]), [
                'name' => 'Ali Raza',
                'email' => 'ali.raza@example.com',
                'username' => 'aliraza',
                'role' => 'manager',
                'password' => 'UpdatedPass123',
                'password_confirmation' => 'UpdatedPass123',
            ])
            ->assertRedirect(route('client.portal.settings', ['slug' => $client->slug, 'section' => 'users_security']));

        $this->assertTrue(Hash::check('UpdatedPass123', DB::connection('client_portal')->table('client_users')->where('id', $user->id)->value('password')));
        $this->assertDatabaseHas('client_users', [
            'id' => $user->id,
            'name' => 'Ali Raza',
            'email' => 'ali.raza@example.com',
            'username' => 'aliraza',
            'role' => 'manager',
        ], 'client_portal');

        $this->withSession($ownerSession)
            ->patch(route('client.portal.users.status', ['slug' => $client->slug, 'user' => $user->id]), [
                'is_active' => false,
            ])
            ->assertRedirect(route('client.portal.settings', ['slug' => $client->slug, 'section' => 'users_security']));

        $this->withSession([
            'client_portal_auth' => [
                'client_id' => $client->id,
                'slug' => $client->slug,
                'client_user_id' => $user->id,
            ],
        ])->get(route('client.portal.dashboard', ['slug' => $client->slug]))
            ->assertRedirect(route('client.portal.login', ['slug' => $client->slug]));

        $this->withSession($ownerSession)
            ->delete(route('client.portal.users.destroy', ['slug' => $client->slug, 'user' => $user->id]))
            ->assertRedirect(route('client.portal.settings', ['slug' => $client->slug, 'section' => 'users_security']));
        Storage::disk('public')->assertMissing($user->avatar_path);
    }

    public function test_non_admin_users_only_see_and_update_their_own_profile_in_settings(): void
    {
        $this->tenantDatabasePath = tempnam(sys_get_temp_dir(), 'mandi-tenant-');
        $client = $this->createActiveClient(['database_name' => $this->tenantDatabasePath]);
        $this->createTenantAccountTables($client);
        $database = DB::connection('client_portal');
        $database->table('client_users')->insert([
            'name' => 'Separate Tenant Owner',
            'email' => 'separate-owner@example.com',
            'username' => 'separateowner',
            'password' => Hash::make('SecurePass123'),
            'role' => 'owner',
            'is_active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $operatorId = $database->table('client_users')->insertGetId([
            'name' => 'Workspace Operator',
            'email' => 'operator@example.com',
            'username' => 'workspaceoperator',
            'password' => Hash::make('SecurePass123'),
            'role' => 'data_entry_operator',
            'is_active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $operatorSession = [
            'client_portal_auth' => [
                'client_id' => $client->id,
                'slug' => $client->slug,
                'client_user_id' => $operatorId,
            ],
        ];
        $profileUrl = route('client.portal.settings', [
            'slug' => $client->slug,
            'section' => 'users_security',
            'profile' => 1,
        ]);

        $this->followingRedirects()
            ->withSession($operatorSession)
            ->get(route('client.portal.settings', ['slug' => $client->slug]))
            ->assertOk()
            ->assertSee('My Profile')
            ->assertSee('Workspace Operator')
            ->assertSee('name="name"', false)
            ->assertSee('name="avatar"', false)
            ->assertDontSee('Separate Tenant Owner')
            ->assertDontSee('Workspace Users')
            ->assertDontSee('<aside class="settings-sidebar"', false)
            ->assertDontSee('<input name="password"', false)
            ->assertDontSee('<input name="email"', false)
            ->assertDontSee('<input name="role"', false);

        $this->withSession($operatorSession)
            ->post(route('client.portal.settings.update', ['slug' => $client->slug]), [
                'section' => 'profile',
                'settings' => [
                    'firm_name_ur' => 'Unauthorized Change',
                    'contacts' => [],
                ],
            ])
            ->assertForbidden();

        $this->assertDatabaseMissing('settings', [
            'key' => 'settings_profile',
        ], 'client_portal');

        $this->withSession($operatorSession)
            ->post(route('client.portal.settings.ai-test', ['slug' => $client->slug]), [])
            ->assertForbidden();

        $this->withSession($operatorSession)
            ->put(route('client.portal.profile.update', ['slug' => $client->slug]), [
                'name' => 'Updated Operator Name',
                'avatar' => null,
            ])
            ->assertRedirect($profileUrl);

        $this->assertDatabaseHas('client_users', [
            'id' => $operatorId,
            'name' => 'Updated Operator Name',
            'email' => 'operator@example.com',
            'role' => 'data_entry_operator',
        ], 'client_portal');
    }

    public function test_workspace_roles_preserve_the_legacy_owner_and_label_deo_in_the_user_list(): void
    {
        $this->tenantDatabasePath = tempnam(sys_get_temp_dir(), 'mandi-tenant-');
        $client = $this->createActiveClient([
            'database_name' => $this->tenantDatabasePath,
            'admin_email' => 'workspace-admin@example.com',
            'proprietor_name' => 'Legacy Owner Person',
        ]);
        $this->createTenantAccountTables($client);
        $database = DB::connection('client_portal');
        $adminId = $database->table('client_users')->insertGetId([
            'name' => 'Workspace Administrator',
            'email' => 'workspace-admin@example.com',
            'username' => 'workspaceadmin',
            'password' => Hash::make('SecurePass123'),
            'role' => 'admin',
            'is_active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $database->table('client_users')->insert([
            'name' => 'Entry Operator',
            'email' => 'entry-operator@example.com',
            'username' => 'entryoperator',
            'password' => Hash::make('SecurePass123'),
            'role' => 'data_entry_operator',
            'is_active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $adminSession = [
            'client_portal_auth' => [
                'client_id' => $client->id,
                'slug' => $client->slug,
                'client_user_id' => $adminId,
            ],
        ];

        $this->withSession($adminSession)
            ->get(route('client.portal.settings', ['slug' => $client->slug, 'section' => 'users_security']))
            ->assertOk()
            ->assertSee('Workspace Administrator')
            ->assertSee('role-admin">Admin</span>', false)
            ->assertSee('Legacy Owner Person')
            ->assertSee('workspace-admin@example.com')
            ->assertSee('role-data-entry-operator">DEO</span>', false)
            ->assertDontSee('role-data-entry-operator">Data Entry Operator</span>', false)
            ->assertSee("userRoleInput.value = 'data_entry_operator';", false);

        $this->withSession($adminSession)
            ->post(route('client.portal.users.store', ['slug' => $client->slug]), [
                'name' => 'New Administrator',
                'email' => 'new-admin@example.com',
                'username' => 'newadministrator',
                'role' => 'admin',
                'password' => 'SecurePass123',
                'password_confirmation' => 'SecurePass123',
            ])
            ->assertRedirect(route('client.portal.settings', ['slug' => $client->slug, 'section' => 'users_security']));

        $this->assertDatabaseHas('client_users', [
            'email' => 'new-admin@example.com',
            'role' => 'admin',
        ], 'client_portal');
    }

    public function test_staff_is_read_only_while_manager_and_deo_can_submit_data_entry_forms(): void
    {
        $this->tenantDatabasePath = tempnam(sys_get_temp_dir(), 'mandi-tenant-');
        $client = $this->createActiveClient(['database_name' => $this->tenantDatabasePath]);
        $this->createTenantAccountTables($client);
        $database = DB::connection('client_portal');
        $userSessions = [];

        foreach ([
            'staff' => ['Staff Viewer', 'staff-viewer@example.com', 'staffviewer'],
            'manager' => ['Workspace Manager', 'manager@example.com', 'workspacemanager'],
            'data_entry_operator' => ['Entry Operator', 'entry@example.com', 'entryoperator'],
        ] as $role => [$name, $email, $username]) {
            $userId = $database->table('client_users')->insertGetId([
                'name' => $name,
                'email' => $email,
                'username' => $username,
                'password' => Hash::make('SecurePass123'),
                'role' => $role,
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
            $userSessions[$role] = [
                'client_portal_auth' => [
                    'client_id' => $client->id,
                    'slug' => $client->slug,
                    'client_user_id' => $userId,
                ],
            ];
        }

        $staffAccountsResponse = $this->withSession($userSessions['staff'])
            ->get(route('client.portal.accounts.create', ['slug' => $client->slug]))
            ->assertOk();
        $staffAccountsResponse
            ->assertDontSee('id="accountForm"', false)
            ->assertSee('id="accountTable"', false);

        $this->withSession($userSessions['staff'])
            ->get(route('client.portal.items.create', ['slug' => $client->slug]))
            ->assertOk()
            ->assertDontSee('id="itemForm"', false)
            ->assertSee('id="itemTable"', false);

        $this->withSession($userSessions['staff'])
            ->post(route('client.portal.items.store', ['slug' => $client->slug]), [])
            ->assertForbidden();

        foreach (['manager', 'data_entry_operator'] as $role) {
            $this->withSession($userSessions[$role])
                ->post(route('client.portal.items.store', ['slug' => $client->slug]), [])
                ->assertSessionHasErrors(['code', 'name_ur']);
        }
    }

    public function test_legacy_client_admin_credentials_are_the_default_owner_profile_and_can_update_it(): void
    {
        Storage::fake('public');
        $this->tenantDatabasePath = tempnam(sys_get_temp_dir(), 'mandi-tenant-');
        $client = $this->createActiveClient([
            'database_name' => $this->tenantDatabasePath,
            'proprietor_name' => 'Naveed Sultan',
        ]);
        $this->createTenantAccountTables($client);
        $ownerSession = [
            'client_portal_auth' => [
                'client_id' => $client->id,
                'slug' => $client->slug,
            ],
        ];

        $this->withSession($ownerSession)
            ->get(route('client.portal.settings', [
                'slug' => $client->slug,
                'section' => 'users_security',
                'profile' => 1,
            ]))
            ->assertOk()
            ->assertSee('Naveed Sultan')
            ->assertSee('Owner')
            ->assertSee($client->admin_email)
            ->assertSee('New Password (optional)')
            ->assertSee('name="password"', false)
            ->assertSee('name="password_confirmation"', false);

        $this->withSession($ownerSession)
            ->put(route('client.portal.profile.update', ['slug' => $client->slug]), [
                'name' => 'Naveed Sultan',
                'password' => 'OwnerUpdated123',
                'password_confirmation' => 'OwnerUpdated123',
                'avatar' => UploadedFile::fake()->createWithContent(
                    'owner.png',
                    base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+/bXcAAAAASUVORK5CYII='),
                ),
            ])
            ->assertRedirect(route('client.portal.settings', [
                'slug' => $client->slug,
                'section' => 'users_security',
                'profile' => 1,
            ]));

        $profile = json_decode(
            DB::connection('client_portal')->table('settings')->where('key', 'client_portal_owner_profile')->value('value'),
            true,
        );
        $this->assertSame('Naveed Sultan', $profile['name']);
        $this->assertTrue(Hash::check('OwnerUpdated123', Client::findOrFail($client->id)->admin_password));
        Storage::disk('public')->assertExists($profile['avatar_path']);

        $this->withSession($ownerSession)
            ->get(route('client.portal.dashboard', ['slug' => $client->slug]))
            ->assertOk()
            ->assertSee(Storage::disk('public')->url($profile['avatar_path']), false);
    }

    public function test_only_owner_and_admin_can_manage_users_and_admin_cannot_grant_owner_role(): void
    {
        $this->tenantDatabasePath = tempnam(sys_get_temp_dir(), 'mandi-tenant-');
        $client = $this->createActiveClient(['database_name' => $this->tenantDatabasePath]);
        $this->createTenantAccountTables($client);
        $database = DB::connection('client_portal');
        $adminId = $database->table('client_users')->insertGetId([
            'name' => 'Tenant Admin',
            'email' => 'admin@example.com',
            'username' => 'tenantadmin',
            'password' => Hash::make('SecurePass123'),
            'role' => 'admin',
            'is_active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $ownerId = $database->table('client_users')->insertGetId([
            'name' => 'Tenant Owner',
            'email' => 'owner@example.com',
            'username' => 'tenantowner',
            'password' => Hash::make('SecurePass123'),
            'role' => 'owner',
            'is_active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $adminSession = [
            'client_portal_auth' => [
                'client_id' => $client->id,
                'slug' => $client->slug,
                'client_user_id' => $adminId,
            ],
        ];

        $this->withSession($adminSession)
            ->post(route('client.portal.users.store', ['slug' => $client->slug]), [
                'name' => 'Escalated User',
                'email' => 'escalated@example.com',
                'username' => 'escalated',
                'role' => 'owner',
                'password' => 'SecurePass123',
                'password_confirmation' => 'SecurePass123',
            ])
            ->assertForbidden();

        $staffId = $database->table('client_users')->insertGetId([
            'name' => 'Managed Staff',
            'email' => 'managed-staff@example.com',
            'username' => 'managedstaff',
            'password' => Hash::make('SecurePass123'),
            'role' => 'staff',
            'is_active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $this->withSession($adminSession)
            ->put(route('client.portal.users.update', ['slug' => $client->slug, 'user' => $staffId]), [
                'name' => 'Managed Staff',
                'email' => 'managed-staff@example.com',
                'username' => 'managedstaff',
                'role' => 'staff',
                'password' => 'AdminReset123',
                'password_confirmation' => 'AdminReset123',
            ])
            ->assertRedirect(route('client.portal.settings', ['slug' => $client->slug, 'section' => 'users_security']));
        $this->assertTrue(Hash::check('AdminReset123', $database->table('client_users')->where('id', $staffId)->value('password')));

        $this->withSession($adminSession)
            ->put(route('client.portal.profile.update', ['slug' => $client->slug]), [
                'name' => 'Tenant Admin',
                'password' => 'AdminSelfReset123',
                'password_confirmation' => 'AdminSelfReset123',
            ])
            ->assertRedirect(route('client.portal.settings', [
                'slug' => $client->slug,
                'section' => 'users_security',
                'profile' => 1,
            ]));
        $this->assertTrue(Hash::check('AdminSelfReset123', $database->table('client_users')->where('id', $adminId)->value('password')));

        $this->withSession($adminSession)
            ->put(route('client.portal.users.update', ['slug' => $client->slug, 'user' => $ownerId]), [
                'name' => 'Tenant Owner',
                'email' => 'owner@example.com',
                'username' => 'tenantowner',
                'role' => 'owner',
                'password' => 'ForbiddenReset123',
                'password_confirmation' => 'ForbiddenReset123',
            ])
            ->assertForbidden();

        $this->withSession($adminSession)
            ->patch(route('client.portal.users.status', ['slug' => $client->slug, 'user' => $ownerId]), [
                'is_active' => false,
            ])
            ->assertForbidden();

        $this->withSession($adminSession)
            ->patch(route('client.portal.users.status', ['slug' => $client->slug, 'user' => $adminId]), [
                'is_active' => false,
            ])
            ->assertUnprocessable();

        $this->withSession([
            'client_portal_auth' => [
                'client_id' => $client->id,
                'slug' => $client->slug,
                'client_user_id' => $database->table('client_users')->insertGetId([
                    'name' => 'Tenant Staff',
                    'email' => 'staff@example.com',
                    'username' => 'tenantstaff',
                    'password' => Hash::make('SecurePass123'),
                    'role' => 'staff',
                    'is_active' => true,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]),
            ],
        ])->post(route('client.portal.users.store', ['slug' => $client->slug]), [
            'name' => 'Unauthorized User',
            'email' => 'unauthorized@example.com',
            'username' => 'unauthorized',
            'role' => 'staff',
            'password' => 'SecurePass123',
            'password_confirmation' => 'SecurePass123',
        ])->assertForbidden();
    }

    public function test_owner_can_manage_another_owner_while_the_workspace_keeps_one_active_owner(): void
    {
        $this->tenantDatabasePath = tempnam(sys_get_temp_dir(), 'mandi-tenant-');
        $client = $this->createActiveClient([
            'database_name' => $this->tenantDatabasePath,
            'admin_email' => 'first-owner@example.com',
            'proprietor_name' => 'Legacy Owner',
        ]);
        $this->createTenantAccountTables($client);
        $database = DB::connection('client_portal');
        $firstOwnerId = $database->table('client_users')->insertGetId([
            'name' => 'First Owner',
            'email' => 'first-owner@example.com',
            'username' => 'firstowner',
            'password' => Hash::make('SecurePass123'),
            'role' => 'owner',
            'is_active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $secondOwnerId = $database->table('client_users')->insertGetId([
            'name' => 'Second Owner',
            'email' => 'second-owner@example.com',
            'username' => 'secondowner',
            'password' => Hash::make('SecurePass123'),
            'role' => 'owner',
            'is_active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $firstOwnerSession = [
            'client_portal_auth' => [
                'client_id' => $client->id,
                'slug' => $client->slug,
                'client_user_id' => $firstOwnerId,
            ],
        ];

        $this->withSession($firstOwnerSession)
            ->put(route('client.portal.users.update', ['slug' => $client->slug, 'user' => $secondOwnerId]), [
                'name' => 'Second Owner Updated',
                'email' => 'second-owner@example.com',
                'username' => 'secondowner',
                'role' => 'owner',
            ])
            ->assertRedirect(route('client.portal.settings', ['slug' => $client->slug, 'section' => 'users_security']));
        $this->assertDatabaseHas('client_users', [
            'id' => $secondOwnerId,
            'name' => 'Second Owner Updated',
            'role' => 'owner',
            'is_active' => true,
        ], 'client_portal');

        $this->withSession($firstOwnerSession)
            ->patch(route('client.portal.users.status', ['slug' => $client->slug, 'user' => $secondOwnerId]), [
                'is_active' => false,
            ])
            ->assertRedirect(route('client.portal.settings', ['slug' => $client->slug, 'section' => 'users_security']));
        $this->assertDatabaseHas('client_users', [
            'id' => $secondOwnerId,
            'role' => 'owner',
            'is_active' => false,
        ], 'client_portal');

        $this->withSession($firstOwnerSession)
            ->patch(route('client.portal.users.status', ['slug' => $client->slug, 'user' => $secondOwnerId]), [
                'is_active' => true,
            ])
            ->assertRedirect(route('client.portal.settings', ['slug' => $client->slug, 'section' => 'users_security']));

        $this->withSession($firstOwnerSession)
            ->delete(route('client.portal.users.destroy', ['slug' => $client->slug, 'user' => $secondOwnerId]))
            ->assertRedirect(route('client.portal.settings', ['slug' => $client->slug, 'section' => 'users_security']));
        $this->assertDatabaseMissing('client_users', ['id' => $secondOwnerId], 'client_portal');

        $legacyOwnerSession = [
            'client_portal_auth' => [
                'client_id' => $client->id,
                'slug' => $client->slug,
            ],
        ];
        $this->withSession($firstOwnerSession)
            ->delete(route('client.portal.users.destroy', ['slug' => $client->slug, 'user' => $firstOwnerId]))
            ->assertUnprocessable();
        $this->assertDatabaseHas('client_users', ['id' => $firstOwnerId], 'client_portal');

        $this->withSession($legacyOwnerSession)
            ->patch(route('client.portal.users.status', ['slug' => $client->slug, 'user' => $firstOwnerId]), [
                'is_active' => false,
            ])
            ->assertRedirect(route('client.portal.settings', ['slug' => $client->slug, 'section' => 'users_security']));
        $this->withSession($legacyOwnerSession)
            ->delete(route('client.portal.users.destroy', ['slug' => $client->slug, 'user' => $firstOwnerId]))
            ->assertRedirect(route('client.portal.settings', ['slug' => $client->slug, 'section' => 'users_security']));
        $this->assertDatabaseMissing('client_users', ['id' => $firstOwnerId], 'client_portal');

        $this->withSession($legacyOwnerSession)
            ->get(route('client.portal.settings', ['slug' => $client->slug, 'section' => 'users_security']))
            ->assertOk()
            ->assertSee('Legacy Owner')
            ->assertSee('first-owner@example.com')
            ->assertSee('role-owner">Owner</span>', false);
    }

    public function test_inactive_tenant_users_cannot_login_or_continue_using_an_existing_session(): void
    {
        $this->tenantDatabasePath = tempnam(sys_get_temp_dir(), 'mandi-tenant-');
        $client = $this->createActiveClient(['database_name' => $this->tenantDatabasePath]);
        $this->createTenantAccountTables($client);
        $userId = DB::connection('client_portal')->table('client_users')->insertGetId([
            'name' => 'Inactive User',
            'email' => 'inactive@example.com',
            'username' => 'inactive',
            'password' => Hash::make('SecurePass123'),
            'role' => 'staff',
            'is_active' => false,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->post('/'.$client->slug.'/login', [
            'login' => 'inactive',
            'password' => 'SecurePass123',
        ])->assertSessionHasErrors('login');

        $this->withSession([
            'client_portal_auth' => [
                'client_id' => $client->id,
                'slug' => $client->slug,
                'client_user_id' => $userId,
            ],
        ])->get(route('client.portal.settings', ['slug' => $client->slug]))
            ->assertRedirect(route('client.portal.login', ['slug' => $client->slug]));
    }

    public function test_settings_and_email_login_remain_available_before_existing_tenant_user_migration(): void
    {
        $this->tenantDatabasePath = tempnam(sys_get_temp_dir(), 'mandi-tenant-');
        $client = $this->createActiveClient(['database_name' => $this->tenantDatabasePath]);
        $this->createTenantAccountTables($client);
        Schema::connection('client_portal')->drop('client_users');
        Schema::connection('client_portal')->create('client_users', function ($table): void {
            $table->id();
            $table->string('name');
            $table->string('email')->unique();
            $table->string('password');
            $table->enum('role', ['admin', 'deo', 'viewer'])->default('deo');
            $table->boolean('is_active')->default(true);
            $table->timestamp('last_login_at')->nullable();
            $table->timestamps();
        });
        DB::connection('client_portal')->table('client_users')->insert([
            'name' => 'Legacy User',
            'email' => 'legacy@example.com',
            'password' => Hash::make('SecurePass123'),
            'role' => 'deo',
            'is_active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->post('/'.$client->slug.'/login', [
            'login' => 'legacy@example.com',
            'password' => 'SecurePass123',
        ])->assertRedirect(route('client.portal.dashboard', ['slug' => $client->slug]));

        $profileUrl = route('client.portal.settings', [
            'slug' => $client->slug,
            'section' => 'users_security',
            'profile' => 1,
        ]);
        $this->get(route('client.portal.settings', ['slug' => $client->slug, 'section' => 'users_security']))
            ->assertRedirect($profileUrl);

        $this->get($profileUrl)
            ->assertOk()
            ->assertSee('My Profile')
            ->assertSee('Legacy User')
            ->assertSee('Upgrade required')
            ->assertDontSee('Workspace Users')
            ->assertDontSee('Data Entry Operator')
            ->assertDontSee('<aside class="settings-sidebar"', false);

        $this->withSession([
            'client_portal_auth' => [
                'client_id' => $client->id,
                'slug' => $client->slug,
            ],
        ])->post(route('client.portal.users.store', ['slug' => $client->slug]), [])
            ->assertServerError();
    }

    public function test_settings_form_saves_and_removes_the_encrypted_ai_key(): void
    {
        $this->tenantDatabasePath = tempnam(sys_get_temp_dir(), 'mandi-tenant-');
        $client = $this->createActiveClient(['database_name' => $this->tenantDatabasePath]);
        $this->createTenantAccountTables($client);
        $session = [
            'client_portal_auth' => [
                'client_id' => $client->id,
                'slug' => $client->slug,
            ],
        ];

        $this->withSession($session)
            ->post(route('client.portal.settings.update', ['slug' => $client->slug]), [
                'firm_name' => $client->name,
                'ai_api_key' => 'settings-provider-secret',
            ])
            ->assertRedirect();

        $storedKey = DB::table('clients')->where('id', $client->id)->value('ai_api_key');
        $this->assertNotSame('settings-provider-secret', $storedKey);
        $this->assertSame('settings-provider-secret', $client->fresh()->ai_api_key);

        $this->withSession($session)
            ->get(route('client.portal.settings', ['slug' => $client->slug, 'section' => 'ai']))
            ->assertOk()
            ->assertSee('ending in cret')
            ->assertSee('Remove saved API key');

        $this->withSession($session)
            ->post(route('client.portal.settings.update', ['slug' => $client->slug]), [
                'remove_ai_api_key' => '1',
            ])
            ->assertRedirect();

        $this->assertNull($client->fresh()->ai_api_key);
    }

    public function test_settings_sections_save_preferences_and_audit_the_change(): void
    {
        $this->tenantDatabasePath = tempnam(sys_get_temp_dir(), 'mandi-tenant-');
        $client = $this->createActiveClient(['database_name' => $this->tenantDatabasePath]);
        $this->createTenantAccountTables($client);
        $session = [
            'client_portal_auth' => [
                'client_id' => $client->id,
                'slug' => $client->slug,
            ],
        ];

        $this->withSession($session)
            ->post(route('client.portal.settings.update', ['slug' => $client->slug]), [
                'section' => 'regional',
                'settings' => [
                    'timezone' => 'Asia/Karachi',
                    'date_format' => 'Y-m-d',
                    'number_format' => 'western',
                    'language' => 'en',
                ],
            ])
            ->assertRedirect();

        $savedSettings = json_decode(
            DB::connection('client_portal')->table('settings')->where('key', 'settings_regional')->value('value'),
            true,
        );
        $this->assertSame('Y-m-d', $savedSettings['date_format']);
        $this->assertSame('en', $savedSettings['language']);
        $this->assertSame(1, DB::connection('client_portal')->table('settings')->where('key', 'like', 'settings_audit_%')->count());
    }

    public function test_company_profile_saves_named_contacts_and_optional_print_visibility(): void
    {
        $this->tenantDatabasePath = tempnam(sys_get_temp_dir(), 'mandi-tenant-');
        $client = $this->createActiveClient(['database_name' => $this->tenantDatabasePath]);
        $this->createTenantAccountTables($client);
        $session = [
            'client_portal_auth' => [
                'client_id' => $client->id,
                'slug' => $client->slug,
            ],
        ];

        $this->withSession($session)
            ->post(route('client.portal.settings.update', ['slug' => $client->slug]), [
                'section' => 'profile',
                'settings' => [
                    'firm_name_ur' => 'Chand & Company',
                    'firm_name_en' => 'Chand & Company',
                    'proprietor_name' => 'Naveed Sultan',
                    'address' => 'Sadhar Mandi, Faisalabad',
                    'phone' => '03000000001',
                    'contacts' => [
                        ['name' => 'Contact One', 'phone' => '03000000002', 'show_on_bills' => '1', 'show_on_reports' => '0'],
                        ['name' => 'Contact Two', 'phone' => '03000000003', 'show_on_bills' => '0', 'show_on_reports' => '1'],
                        ['name' => '', 'phone' => '', 'show_on_bills' => '0', 'show_on_reports' => '0'],
                    ],
                ],
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('settings', ['key' => 'firm_name', 'value' => 'Chand & Company'], 'client_portal');
        $this->assertDatabaseHas('settings', ['key' => 'phone_2', 'value' => '03000000002'], 'client_portal');
        $this->assertDatabaseHas('settings', ['key' => 'phone_3', 'value' => '03000000003'], 'client_portal');
        $savedProfile = json_decode(
            DB::connection('client_portal')->table('settings')->where('key', 'settings_profile')->value('value'),
            true,
        );
        $this->assertSame('Naveed Sultan', $savedProfile['proprietor_name']);
        $this->assertSame('Contact One', $savedProfile['contacts'][0]['name']);
        $this->assertTrue($savedProfile['contacts'][0]['show_on_bills']);
        $this->assertFalse($savedProfile['contacts'][0]['show_on_reports']);
        $this->assertTrue($savedProfile['contacts'][1]['show_on_reports']);
        $this->assertArrayNotHasKey('bill_header_text', $savedProfile);
        $this->assertArrayNotHasKey('bill_footer_text', $savedProfile);
    }

    public function test_company_profile_rejects_more_than_three_contact_people(): void
    {
        $this->tenantDatabasePath = tempnam(sys_get_temp_dir(), 'mandi-tenant-');
        $client = $this->createActiveClient(['database_name' => $this->tenantDatabasePath]);
        $this->createTenantAccountTables($client);
        $contacts = collect(range(1, 4))
            ->map(fn (int $number): array => [
                'name' => 'Contact '.$number,
                'phone' => '0300000000'.$number,
                'show_on_bills' => '0',
                'show_on_reports' => '0',
            ])
            ->all();

        $this->withSession([
            'client_portal_auth' => [
                'client_id' => $client->id,
                'slug' => $client->slug,
            ],
        ])->post(route('client.portal.settings.update', ['slug' => $client->slug]), [
            'section' => 'profile',
            'settings' => [
                'firm_name_ur' => 'Mandi Firm',
                'firm_name_en' => '',
                'proprietor_name' => '',
                'address' => '',
                'phone' => '',
                'contacts' => $contacts,
            ],
        ])->assertSessionHasErrors('settings.contacts');

        $this->assertDatabaseMissing('settings', ['key' => 'settings_profile'], 'client_portal');
    }

    public function test_removed_settings_sections_are_not_accessible(): void
    {
        $this->tenantDatabasePath = tempnam(sys_get_temp_dir(), 'mandi-tenant-');
        $client = $this->createActiveClient(['database_name' => $this->tenantDatabasePath]);
        $this->createTenantAccountTables($client);
        $session = [
            'client_portal_auth' => [
                'client_id' => $client->id,
                'slug' => $client->slug,
            ],
        ];
        foreach (['rounding', 'numbering', 'master_lists'] as $section) {
            $this->withSession($session)
                ->get(route('client.portal.settings', ['slug' => $client->slug, 'section' => $section]))
                ->assertNotFound();

            $this->withSession($session)
                ->post(route('client.portal.settings.update', ['slug' => $client->slug]), [
                    'section' => $section,
                    'settings' => [],
                ])
                ->assertNotFound();
        }
    }

    public function test_ai_provider_connection_is_tested_before_saving_and_the_key_is_never_rendered(): void
    {
        $this->tenantDatabasePath = tempnam(sys_get_temp_dir(), 'mandi-tenant-');
        $client = $this->createActiveClient(['database_name' => $this->tenantDatabasePath]);
        $this->createTenantAccountTables($client);
        Http::fake([
            'https://api.openai.com/v1/models' => Http::response(['data' => []], 200),
        ]);
        $session = [
            'client_portal_auth' => [
                'client_id' => $client->id,
                'slug' => $client->slug,
            ],
        ];

        $this->withSession($session)
            ->post(route('client.portal.settings.ai-test', ['slug' => $client->slug]), [
                'section' => 'ai',
                'settings' => [
                    'provider' => 'openai',
                    'model' => 'gpt-4o-mini',
                    'enabled' => '1',
                    'privacy_mode' => 'mask',
                    'allowed_roles' => ['admin'],
                    'daily_limit' => 30,
                    'monthly_token_cap' => 100000,
                    'consent_accepted' => '1',
                ],
                'ai_api_key' => 'test-provider-secret',
            ])
            ->assertRedirect();

        Http::assertSentCount(1);
        $storedKey = DB::table('clients')->where('id', $client->id)->value('ai_api_key');
        $this->assertNotSame('test-provider-secret', $storedKey);
        $this->assertSame('test-provider-secret', $client->fresh()->ai_api_key);
        $this->assertNotEmpty(json_decode(
            DB::connection('client_portal')->table('settings')->where('key', 'settings_ai')->value('value'),
            true,
        )['connection_verified_at']);

        $this->withSession($session)
            ->get(route('client.portal.settings', ['slug' => $client->slug, 'section' => 'ai']))
            ->assertOk()
            ->assertSee('ending in cret')
            ->assertDontSee('test-provider-secret');
    }

    public function test_locked_regional_timezone_cannot_be_changed_after_posting(): void
    {
        $this->tenantDatabasePath = tempnam(sys_get_temp_dir(), 'mandi-tenant-');
        $client = $this->createActiveClient(['database_name' => $this->tenantDatabasePath]);
        $this->createTenantAccountTables($client);
        Schema::connection('client_portal')->create('ledger_txns', function ($table): void {
            $table->id();
            $table->string('idempotency_key')->unique();
        });
        DB::connection('client_portal')->table('ledger_txns')->insert([
            'idempotency_key' => 'posted-before-settings',
        ]);
        $session = [
            'client_portal_auth' => [
                'client_id' => $client->id,
                'slug' => $client->slug,
            ],
        ];

        $this->withSession($session)
            ->from(route('client.portal.settings', ['slug' => $client->slug, 'section' => 'regional']))
            ->post(route('client.portal.settings.update', ['slug' => $client->slug]), [
                'section' => 'regional',
                'settings' => [
                    'timezone' => 'UTC',
                    'date_format' => 'd-m-Y',
                    'number_format' => 'western',
                    'language' => 'en',
                ],
            ])
            ->assertRedirect(route('client.portal.settings', ['slug' => $client->slug, 'section' => 'regional']))
            ->assertSessionHasErrors('settings.timezone');

        $this->assertDatabaseMissing('settings', ['key' => 'settings_regional'], 'client_portal');
    }

    public function test_client_list_and_report_pages_render_without_records(): void
    {
        $this->tenantDatabasePath = tempnam(sys_get_temp_dir(), 'mandi-tenant-');
        $client = $this->createActiveClient(['database_name' => $this->tenantDatabasePath]);
        $this->createTenantSaleBillSearchTables($client);
        $session = [
            'client_portal_auth' => [
                'client_id' => $client->id,
                'slug' => $client->slug,
            ],
        ];

        $this->withSession($session)
            ->get(route('client.portal.reports.dailybook', ['slug' => $client->slug]))
            ->assertOk()
            ->assertSee('اس وقت دکھانے کے لیے کوئی ریکارڈ موجود نہیں۔');
    }

    public function test_fresh_tenant_migrations_provision_one_company_account_and_a_separate_store_account(): void
    {
        $this->tenantDatabasePath = tempnam(sys_get_temp_dir(), 'mandi-tenant-');
        $client = $this->createActiveClient(['database_name' => $this->tenantDatabasePath]);
        app(ClientPortalDatabase::class)->connection($client);
        config(['database.connections.client_provisioning' => config('database.connections.client_portal')]);
        DB::purge('client_provisioning');

        Schema::connection('client_portal')->create('account_types', function ($table): void {
            $table->id();
            $table->string('name_en')->unique();
            $table->string('name_ur')->unique();
            $table->string('normal_balance');
            $table->boolean('is_system')->default(false);
            $table->timestamps();
        });
        Schema::connection('client_portal')->create('accounts', function ($table): void {
            $table->id();
            $table->string('code')->unique();
            $table->unsignedBigInteger('account_type_id');
            $table->string('name_ur');
            $table->string('name_en')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
        Schema::connection('client_portal')->create('account_roles', function ($table): void {
            $table->id();
            $table->string('role_key')->unique();
            $table->unsignedBigInteger('account_id');
            $table->timestamps();
        });
        Schema::connection('client_portal')->create('charge_heads', function ($table): void {
            $table->id();
            $table->string('name_en')->unique();
            $table->unsignedBigInteger('account_id');
            $table->timestamps();
        });
        Schema::connection('client_portal')->create('settings', function ($table): void {
            $table->id();
            $table->string('key')->unique();
            $table->text('value')->nullable();
            $table->timestamps();
        });
        Schema::connection('client_portal')->create('doc_sequences', function ($table): void {
            $table->id();
            $table->string('doc_type')->unique();
            $table->string('prefix')->nullable();
            $table->unsignedBigInteger('current_number');
            $table->string('reset_policy')->default('never');
            $table->timestamps();
        });
        DB::connection('client_portal')->table('account_types')->insert([
            ['name_en' => 'Party', 'name_ur' => 'بیوپاری', 'normal_balance' => 'jama'],
            ['name_en' => 'Customer', 'name_ur' => 'گاہک', 'normal_balance' => 'banam'],
            ['name_en' => 'Cash', 'name_ur' => 'نقدی', 'normal_balance' => 'banam'],
            ['name_en' => 'Income', 'name_ur' => 'آمدنی', 'normal_balance' => 'jama'],
            ['name_en' => 'Expense', 'name_ur' => 'خرچہ', 'normal_balance' => 'banam'],
            ['name_en' => 'Store Khata', 'name_ur' => 'سٹور کھاتہ', 'normal_balance' => 'banam'],
        ]);
        DB::connection('client_portal')->table('charge_heads')->insert(
            collect(['Commission', 'Karaya', 'Kharch', 'Mazdoori', 'Market Fee', 'Munshiana', 'Store Rent', 'Cash Payment'])
                ->map(fn (string $name): array => ['name_en' => $name, 'account_id' => 1])
                ->all()
        );
        DB::connection('client_portal')->table('settings')->insert([
            ['key' => 'firm_name', 'value' => 'Test Firm'],
            ['key' => 'shop_name', 'value' => 'Test Shop'],
        ]);

        (require database_path('migrations/client/0016_seed_system_accounts_and_roles.php'))->up();
        (require database_path('migrations/client/0017_seed_default_accounts_and_roles.php'))->up();
        (require database_path('migrations/client/0018_backfill_store_account_name.php'))->up();
        (require database_path('migrations/client/0018_firm_and_store_accounts.php'))->up();
        $database = DB::connection('client_portal');
        $this->assertSame('Test Shop', $database->table('accounts')->where('code', '13')->value('name_ur'));
        $database->table('settings')->where('key', 'shop_name')->update(['value' => 'Test Firm']);
        $database->table('accounts')->where('code', '12')->update([
            'account_type_id' => $database->table('account_types')->where('name_en', 'Expense')->value('id'),
            'name_ur' => 'Test Shop',
            'name_en' => 'Store Account',
        ]);
        $database->table('accounts')->where('code', '13')->update([
            'account_type_id' => $database->table('account_types')->where('name_en', 'Expense')->value('id'),
            'name_ur' => 'Test Firm',
            'name_en' => 'Company Account',
        ]);
        $database->table('account_roles')->where('role_key', 'commission')->update([
            'account_id' => $database->table('accounts')->where('code', '2')->value('id'),
        ]);
        $database->table('account_roles')->where('role_key', 'store_rent')->update([
            'account_id' => $database->table('accounts')->where('code', '12')->value('id'),
        ]);
        Schema::connection('client_portal')->create('vouchers', function ($table): void {
            $table->id();
            $table->string('inv_no');
            $table->string('voucher_type');
            $table->date('voucher_date');
            $table->unsignedBigInteger('account_id')->nullable();
            $table->decimal('amount', 15, 2)->default(0);
            $table->string('status')->default('posted');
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
        Schema::connection('client_portal')->create('voucher_lines', function ($table): void {
            $table->id();
            $table->unsignedBigInteger('voucher_id');
            $table->unsignedBigInteger('account_id');
            $table->decimal('debit', 15, 2)->default(0);
            $table->decimal('credit', 15, 2)->default(0);
            $table->string('narration')->nullable();
            $table->timestamps();
        });
        $customerAccountId = DB::connection('client_portal')->table('accounts')->insertGetId([
            'code' => '100',
            'account_type_id' => DB::connection('client_portal')->table('account_types')->where('name_en', 'Customer')->value('id'),
            'name_ur' => 'کسٹمر',
            'name_en' => 'Customer',
            'is_active' => true,
        ]);
        $agraiVoucherId = DB::connection('client_portal')->table('vouchers')->insertGetId([
            'inv_no' => '1',
            'voucher_type' => 'agrai',
            'voucher_date' => '2026-12-01',
            'account_id' => $customerAccountId,
            'amount' => 10,
            'status' => 'reversed',
        ]);
        $legacyVoucherId = DB::connection('client_portal')->table('vouchers')->insertGetId([
            'inv_no' => '2',
            'voucher_type' => 'credit',
            'voucher_date' => '2026-12-01',
            'account_id' => DB::connection('client_portal')->table('accounts')->where('code', '2')->value('id'),
            'amount' => 5,
            'status' => 'posted',
        ]);
        DB::connection('client_portal')->table('voucher_lines')->insert([
            'voucher_id' => $legacyVoucherId,
            'account_id' => DB::connection('client_portal')->table('accounts')->where('code', '3')->value('id'),
            'debit' => 0,
            'credit' => 5,
        ]);
        foreach ([
            ['legacy-commission', 'bill', 1],
            ['legacy-lagana', 'bill', 2],
            ['agrai-original', 'voucher_reversed', $agraiVoucherId],
            ['agrai-reversal', 'voucher_reversal', $agraiVoucherId],
        ] as [$key, $sourceType, $sourceId]) {
            DB::connection('client_portal')->table('ledger_txns')->insert([
                'idempotency_key' => $key,
                'source_type' => $sourceType,
                'source_id' => $sourceId,
                'entry_date' => '2026-12-01',
                'narration' => $key,
            ]);
        }
        $transactionIds = DB::connection('client_portal')->table('ledger_txns')->pluck('id', 'idempotency_key');
        DB::connection('client_portal')->table('ledger_entries')->insert([
            [
                'ledger_txn_id' => $transactionIds['legacy-commission'],
                'account_id' => DB::connection('client_portal')->table('accounts')->where('code', '2')->value('id'),
                'debit' => 0,
                'credit' => 5,
            ],
            [
                'ledger_txn_id' => $transactionIds['legacy-lagana'],
                'account_id' => DB::connection('client_portal')->table('accounts')->where('code', '3')->value('id'),
                'debit' => 0,
                'credit' => 7,
            ],
            [
                'ledger_txn_id' => $transactionIds['agrai-original'],
                'account_id' => DB::connection('client_portal')->table('accounts')->where('code', '1')->value('id'),
                'debit' => 10,
                'credit' => 0,
            ],
            [
                'ledger_txn_id' => $transactionIds['agrai-original'],
                'account_id' => $customerAccountId,
                'debit' => 0,
                'credit' => 10,
            ],
            [
                'ledger_txn_id' => $transactionIds['agrai-reversal'],
                'account_id' => DB::connection('client_portal')->table('accounts')->where('code', '1')->value('id'),
                'debit' => 0,
                'credit' => 10,
            ],
            [
                'ledger_txn_id' => $transactionIds['agrai-reversal'],
                'account_id' => $customerAccountId,
                'debit' => 10,
                'credit' => 0,
            ],
        ]);
        (require database_path('migrations/client/0020_unify_company_income_and_store_accounts.php'))->up();
        (require database_path('migrations/client/0020_unify_company_income_and_store_accounts.php'))->up();
        (require database_path('migrations/client/0021_post_agrai_receipts_to_customer_accounts.php'))->up();
        (require database_path('migrations/client/0021_post_agrai_receipts_to_customer_accounts.php'))->up();
        (require database_path('migrations/client/0022_post_agrai_income_to_company_account.php'))->up();
        (require database_path('migrations/client/0022_post_agrai_income_to_company_account.php'))->up();

        $differenceAccount = DB::connection('client_portal')
            ->table('accounts')
            ->where('code', '4')
            ->first();
        $expenseTypeId = DB::connection('client_portal')
            ->table('account_types')
            ->where('name_en', 'Expense')
            ->value('id');
        $companyAccount = DB::connection('client_portal')->table('accounts')->where('code', '12')->first();
        $storeAccount = DB::connection('client_portal')->table('accounts')->where('code', '13')->first();
        $incomeTypeId = DB::connection('client_portal')
            ->table('account_types')
            ->where('name_en', 'Income')
            ->value('id');
        $storeTypeId = DB::connection('client_portal')
            ->table('account_types')
            ->where('name_en', 'Store Khata')
            ->value('id');

        $this->assertSame((int) $expenseTypeId, (int) $differenceAccount->account_type_id);
        $this->assertSame($differenceAccount->id, DB::connection('client_portal')
            ->table('account_roles')
            ->where('role_key', 'difference')
            ->value('account_id'));
        $this->assertSame((int) $incomeTypeId, (int) $companyAccount->account_type_id);
        $this->assertSame('Test Firm', $companyAccount->name_ur);
        $this->assertSame('Company Account', $companyAccount->name_en);
        $this->assertSame(1, DB::connection('client_portal')
            ->table('accounts')
            ->where('name_en', 'Company Account')
            ->where('is_active', true)
            ->count());
        $this->assertSame($companyAccount->id, DB::connection('client_portal')
            ->table('account_roles')
            ->where('role_key', 'commission')
            ->value('account_id'));
        $this->assertSame($companyAccount->id, DB::connection('client_portal')
            ->table('account_roles')
            ->where('role_key', 'lagana')
            ->value('account_id'));
        $this->assertSame($companyAccount->id, DB::connection('client_portal')
            ->table('charge_heads')
            ->where('name_en', 'Commission')
            ->value('account_id'));
        $this->assertSame((int) $storeTypeId, (int) $storeAccount->account_type_id);
        $this->assertSame('سٹور کھاتہ', $storeAccount->name_ur);
        $this->assertSame('Store Account', $storeAccount->name_en);
        $this->assertSame($storeAccount->id, DB::connection('client_portal')
            ->table('account_roles')
            ->where('role_key', 'store_rent')
            ->value('account_id'));
        $this->assertSame($storeAccount->id, DB::connection('client_portal')
            ->table('charge_heads')
            ->where('name_en', 'Store Rent')
            ->value('account_id'));
        $legacyIncomeAccountIds = DB::connection('client_portal')
            ->table('accounts')
            ->whereIn('code', ['2', '3'])
            ->pluck('id');
        $this->assertSame(0, DB::connection('client_portal')
            ->table('ledger_entries')
            ->whereIn('account_id', $legacyIncomeAccountIds)
            ->count());
        $this->assertSame($companyAccount->id, DB::connection('client_portal')
            ->table('vouchers')
            ->where('id', $legacyVoucherId)
            ->value('account_id'));
        $this->assertSame($companyAccount->id, DB::connection('client_portal')
            ->table('voucher_lines')
            ->where('voucher_id', $legacyVoucherId)
            ->value('account_id'));
        $this->assertSame(false, (bool) DB::connection('client_portal')
            ->table('accounts')
            ->whereIn('code', ['2', '3'])
            ->where('is_active', true)
            ->exists());
        $this->assertSame(0.0, (float) DB::connection('client_portal')
            ->table('ledger_entries')
            ->where('account_id', $customerAccountId)
            ->whereIn('ledger_txn_id', $transactionIds->only(['agrai-original', 'agrai-reversal'])->values())
            ->sum('debit'));
        $this->assertSame(0.0, (float) DB::connection('client_portal')
            ->table('ledger_entries')
            ->where('account_id', $customerAccountId)
            ->whereIn('ledger_txn_id', $transactionIds->only(['agrai-original', 'agrai-reversal'])->values())
            ->sum('credit'));
        $this->assertSame(10.0, (float) DB::connection('client_portal')
            ->table('ledger_entries')
            ->where('account_id', $companyAccount->id)
            ->whereIn('ledger_txn_id', $transactionIds->only(['agrai-original', 'agrai-reversal'])->values())
            ->sum('debit'));
        $this->assertSame(12.0, (float) DB::connection('client_portal')
            ->table('ledger_entries')
            ->where('account_id', $companyAccount->id)
            ->sum('credit') - DB::connection('client_portal')
            ->table('ledger_entries')
            ->where('account_id', $companyAccount->id)
            ->sum('debit'));
    }

    public function test_khareed_routes_are_not_available(): void
    {
        $client = $this->createActiveClient();
        $session = [
            'client_portal_auth' => [
                'client_id' => $client->id,
                'slug' => $client->slug,
            ],
        ];

        foreach (['khareed', 'customer', 'customer-khareed', 'customer-sales'] as $path) {
            $this->withSession($session)
                ->get('/'.$client->slug.'/bills/'.$path)
                ->assertNotFound();
        }
    }

    public function test_khareed_data_is_removed_without_deleting_sale_maal_records(): void
    {
        $this->tenantDatabasePath = tempnam(sys_get_temp_dir(), 'mandi-tenant-');
        $client = $this->createActiveClient(['database_name' => $this->tenantDatabasePath]);
        $this->createTenantSaleBillSearchTables($client);

        $database = DB::connection('client_portal');
        $saleBillId = $database->table('bills')->insertGetId([
            'inv_no' => 'SALE-PRESERVED',
            'bill_type' => 1,
            'bill_date' => '2026-01-03',
            'status' => 'posted',
            'lot_nag' => 1,
        ]);
        $khareedBillId = $database->table('bills')->insertGetId([
            'inv_no' => 'KHAREED-DELETED',
            'bill_type' => 2,
            'bill_date' => '2026-01-03',
            'status' => 'posted',
            'lot_nag' => 1,
        ]);
        $customerBillId = $database->table('bills')->insertGetId([
            'inv_no' => 'CUSTOMER-KHAREED-DELETED',
            'bill_type' => 3,
            'bill_date' => '2026-01-03',
            'linked_bill_id' => $khareedBillId,
            'status' => 'posted',
            'lot_nag' => 1,
        ]);
        $database->table('bill_lines')->insert([
            ['bill_id' => $saleBillId],
            ['bill_id' => $khareedBillId],
            ['bill_id' => $customerBillId],
        ]);
        $database->table('customer_bill_sales')->insert([
            [
                'bill_id' => $saleBillId,
                'customer_account_id' => 1,
                'sale_date' => '2026-01-03',
                'nag' => 1,
            ],
            [
                'bill_id' => $khareedBillId,
                'customer_account_id' => 1,
                'sale_date' => '2026-01-03',
                'nag' => 1,
            ],
        ]);
        $ledgerTransactionIds = [];
        foreach ([
            ['bill', $saleBillId],
            ['bill', $khareedBillId],
            ['bill_reversal', $khareedBillId],
            ['bill', $customerBillId],
        ] as $index => [$sourceType, $sourceId]) {
            $ledgerTransactionIds[] = $database->table('ledger_txns')->insertGetId([
                'idempotency_key' => 'purge-test-'.$index,
                'source_type' => $sourceType,
                'source_id' => $sourceId,
                'entry_date' => '2026-01-03',
            ]);
        }
        foreach ($ledgerTransactionIds as $ledgerTransactionId) {
            $database->table('ledger_entries')->insert([
                'ledger_txn_id' => $ledgerTransactionId,
                'account_id' => 1,
                'debit' => 1,
                'credit' => 0,
            ]);
        }
        config(['database.connections.client_provisioning' => config('database.connections.client_portal')]);
        DB::purge('client_provisioning');
        $migration = require database_path('migrations/client/0019_remove_khareed_bills.php');

        $migration->up();

        $this->assertDatabaseHas('bills', ['id' => $saleBillId, 'bill_type' => 1], 'client_portal');
        $this->assertDatabaseMissing('bills', ['id' => $khareedBillId], 'client_portal');
        $this->assertDatabaseMissing('bills', ['id' => $customerBillId], 'client_portal');
        $this->assertDatabaseHas('customer_bill_sales', ['bill_id' => $saleBillId], 'client_portal');
        $this->assertDatabaseMissing('customer_bill_sales', ['bill_id' => $khareedBillId], 'client_portal');
        $this->assertDatabaseHas('bill_lines', ['bill_id' => $saleBillId], 'client_portal');
        $this->assertDatabaseMissing('bill_lines', ['bill_id' => $khareedBillId], 'client_portal');
        $this->assertDatabaseHas('ledger_txns', ['source_id' => $saleBillId, 'source_type' => 'bill'], 'client_portal');
        $this->assertDatabaseMissing('ledger_txns', ['source_id' => $khareedBillId], 'client_portal');
        $this->assertDatabaseMissing('ledger_txns', ['source_id' => $customerBillId], 'client_portal');
        $this->assertSame(1, $database->table('ledger_entries')->where('ledger_txn_id', $ledgerTransactionIds[0])->count());
        $this->assertSame(0, $database->table('ledger_entries')->whereIn('ledger_txn_id', array_slice($ledgerTransactionIds, 1))->count());

        $migration->up();

        $this->assertSame(1, $database->table('bills')->where('bill_type', 1)->count());
    }

    public function test_sale_bill_search_finds_invoices_older_than_the_recent_list(): void
    {
        $this->tenantDatabasePath = tempnam(sys_get_temp_dir(), 'mandi-tenant-');
        $client = $this->createActiveClient(['database_name' => $this->tenantDatabasePath]);
        $this->createTenantSaleBillSearchTables($client);

        DB::connection('client_portal')->table('bills')->insert([
            'bill_type' => 1,
            'inv_no' => 'OLD-SEARCH-123',
            'bill_date' => '2026-01-01',
            'status' => 'posted',
            'lot_nag' => 1,
        ]);
        foreach (range(1, 50) as $number) {
            DB::connection('client_portal')->table('bills')->insert([
                'bill_type' => 1,
                'inv_no' => 'RECENT-'.$number,
                'bill_date' => '2026-01-02',
                'status' => 'posted',
                'lot_nag' => 1,
            ]);
        }

        $response = $this->withSession([
            'client_portal_auth' => [
                'client_id' => $client->id,
                'slug' => $client->slug,
            ],
        ])->get(route('client.portal.bills.sale', [
            'slug' => $client->slug,
            'search' => 'OLD-SEARCH-123',
        ]));

        $response->assertOk()
            ->assertSee('value="OLD-SEARCH-123"', false)
            ->assertSee('OLD-SEARCH-123')
            ->assertDontSee('RECENT-50');

        $this->withSession([
            'client_portal_auth' => [
                'client_id' => $client->id,
                'slug' => $client->slug,
            ],
        ])->get(route('client.portal.bills.sale', [
            'slug' => $client->slug,
            'search' => 'RECENT-',
        ]))
            ->assertOk()
            ->assertSee('RECENT-1')
            ->assertSee('RECENT-50')
            ->assertDontSee('OLD-SEARCH-123');
    }

    public function test_new_sale_bill_redirects_to_the_next_invoice_number(): void
    {
        $this->tenantDatabasePath = tempnam(sys_get_temp_dir(), 'mandi-tenant-');
        $client = $this->createActiveClient(['database_name' => $this->tenantDatabasePath]);
        $this->createTenantSaleBillSearchTables($client);
        DB::connection('client_portal')->table('account_types')->insert([
            ['id' => 1, 'name_en' => 'Customer'],
            ['id' => 2, 'name_en' => 'Party'],
            ['id' => 3, 'name_en' => 'Cash'],
        ]);
        DB::connection('client_portal')->table('accounts')->insert([
            ['id' => 1, 'code' => 'C-1', 'account_type_id' => 1, 'is_active' => true, 'name_ur' => 'کسٹمر'],
            ['id' => 2, 'code' => 'P-1', 'account_type_id' => 2, 'is_active' => true, 'name_ur' => 'بیوپاری'],
            ['id' => 3, 'code' => '4008', 'account_type_id' => 2, 'is_active' => true, 'name_ur' => 'ڈیفرنس'],
            ['id' => 4, 'code' => '4009', 'account_type_id' => 2, 'is_active' => true, 'name_ur' => 'لگانا'],
            ['id' => 5, 'code' => '4011', 'account_type_id' => 2, 'is_active' => true, 'name_ur' => 'خرید و فروخت'],
            ['id' => 6, 'code' => '4010', 'account_type_id' => 2, 'is_active' => true, 'name_ur' => 'کمیشن'],
            ['id' => 7, 'code' => 'CASH-1', 'account_type_id' => 3, 'is_active' => true, 'name_ur' => 'نقدی کھاتہ'],
        ]);
        DB::connection('client_portal')->table('account_roles')->insert([
            ['role_key' => 'difference', 'account_id' => 3],
            ['role_key' => 'lagana', 'account_id' => 4],
            ['role_key' => 'sale_purchase', 'account_id' => 5],
        ]);
        DB::connection('client_portal')->table('items')->insert([
            ['id' => 1, 'code' => 'I-1', 'name_ur' => 'جنس'],
        ]);
        DB::connection('client_portal')->table('charge_heads')->insert([
            'name_ur' => 'کمیشن',
            'name_en' => 'Commission',
            'calc_type' => 'percent',
            'account_id' => 6,
        ]);
        DB::connection('client_portal')->table('doc_sequences')->insert([
            'doc_type' => 'bill:global',
            'prefix' => '',
            'current_number' => 1,
        ]);
        $session = [
            'client_portal_auth' => [
                'client_id' => $client->id,
                'slug' => $client->slug,
            ],
        ];

        $response = $this->withSession($session)
            ->post(route('client.portal.bills.sale.store', ['slug' => $client->slug]), [
                'inv_no' => '1',
                'bill_date' => '2026-01-03',
                'party_account_id' => 2,
                'item_id' => 1,
                'status' => 'pending',
                'lines' => [[
                    'line_date' => '2026-01-03',
                    'customer_account_id' => 7,
                    'item_id' => 1,
                    'nag' => 8,
                    'wazan' => '',
                    'rate' => 4700,
                    'lagana' => 10,
                    'trader_rate' => '',
                ]],
                'charges' => ['commission_pct' => 12.5],
                'charge_allocation' => ['Commission' => 'party'],
            ]);

        $response->assertRedirect(route('client.portal.bills.sale', ['slug' => $client->slug]));
        $this->assertDatabaseHas('bills', [
            'inv_no' => '1',
            'status' => 'pending',
        ], 'client_portal');
        $this->assertDatabaseHas('bill_lines', [
            'customer_account_id' => 7,
            'nag' => 8,
            'lagana_amount' => 80,
            'cust_amount' => 37680,
        ], 'client_portal');
        $billId = DB::connection('client_portal')->table('bills')->where('inv_no', '1')->value('id');
        $ledgerTransactionId = DB::connection('client_portal')->table('ledger_txns')
            ->where('source_type', 'bill')
            ->where('source_id', $billId)
            ->value('id');
        $this->assertSame(42380.0, (float) DB::connection('client_portal')->table('ledger_entries')
            ->where('ledger_txn_id', $ledgerTransactionId)->sum('debit'));
        $this->assertSame(42380.0, (float) DB::connection('client_portal')->table('ledger_entries')
            ->where('ledger_txn_id', $ledgerTransactionId)->sum('credit'));
        $this->assertDatabaseHas('ledger_entries', [
            'ledger_txn_id' => $ledgerTransactionId,
            'account_id' => 7,
            'debit' => 37680,
            'credit' => 0,
        ], 'client_portal');
        $this->assertDatabaseHas('ledger_entries', [
            'ledger_txn_id' => $ledgerTransactionId,
            'account_id' => 2,
            'debit' => 0,
            'credit' => 37600,
        ], 'client_portal');
        $this->assertDatabaseHas('ledger_entries', [
            'ledger_txn_id' => $ledgerTransactionId,
            'account_id' => 2,
            'debit' => 4700,
            'credit' => 0,
        ], 'client_portal');
        $this->assertDatabaseHas('ledger_entries', [
            'ledger_txn_id' => $ledgerTransactionId,
            'account_id' => 4,
            'debit' => 0,
            'credit' => 80,
        ], 'client_portal');
        $this->assertSame(37680.0, (float) DB::connection('client_portal')->table('ledger_entries')
            ->where('account_id', 7)->where('debit', '>', 0)->sum('debit'));
        $this->assertDatabaseHas('ledger_entries', [
            'ledger_txn_id' => $ledgerTransactionId,
            'account_id' => 6,
            'debit' => 0,
            'credit' => 4700,
        ], 'client_portal');
        $this->assertSame(2, DB::connection('client_portal')->table('doc_sequences')
            ->where('doc_type', 'bill:global')->value('current_number'));

        $this->withSession($session)
            ->get(route('client.portal.bills.sale', [
                'slug' => $client->slug,
                'search' => '1',
            ]))
            ->assertOk()
            ->assertSee('<option value="نقدی کھاتہ">CASH-1</option>', false)
            ->assertDontSee('<option value="CASH-1">', false)
            ->assertSee('value="customer_specific"', false);

        $this->withSession($session)
            ->post(route('client.portal.bills.destroy', ['slug' => $client->slug, 'bill' => $billId]))
            ->assertRedirect(route('client.portal.bills.sale', ['slug' => $client->slug]));

        $this->assertDatabaseHas('bills', ['id' => $billId, 'status' => 'reversed'], 'client_portal');
        $this->assertDatabaseHas('ledger_txns', [
            'source_type' => 'bill_reversal',
            'source_id' => $billId,
        ], 'client_portal');
        $this->assertSame(37680.0, (float) DB::connection('client_portal')->table('ledger_entries')
            ->where('account_id', 7)->sum('debit'));
        $this->assertSame(37680.0, (float) DB::connection('client_portal')->table('ledger_entries')
            ->where('account_id', 7)->sum('credit'));
        $this->assertSame(42300.0, (float) DB::connection('client_portal')->table('ledger_entries')
            ->where('account_id', 2)->sum('debit'));
        $this->assertSame(42300.0, (float) DB::connection('client_portal')->table('ledger_entries')
            ->where('account_id', 2)->sum('credit'));

        DB::connection('client_portal')->table('doc_sequences')
            ->where('doc_type', 'bill:global')
            ->update(['current_number' => 1]);

        $this->withSession($session)
            ->get(route('client.portal.bills.sale', ['slug' => $client->slug]))
            ->assertOk()
            ->assertSee('name="inv_no" id="inv_no" value="2"', false)
            ->assertSee('منتخب بل پرنٹ')
            ->assertSee('حذف')
            ->assertDontSee('data-bill-filter="posted"', false)
            ->assertDontSee('data-bill-filter="pending"', false);

        DB::connection('client_portal')->table('doc_sequences')
            ->where('doc_type', 'bill:global')
            ->delete();
        DB::connection('client_portal')->table('doc_sequences')->insert([
            ['doc_type' => 'bill:sale_maal', 'prefix' => '', 'current_number' => 1],
            ['doc_type' => 'bill:khareed', 'prefix' => '', 'current_number' => 1],
        ]);

        $this->withSession($session)
            ->get(route('client.portal.bills.sale', ['slug' => $client->slug]))
            ->assertOk()
            ->assertSee('name="inv_no" id="inv_no" value="2"', false);

        $this->assertSame(2, DB::connection('client_portal')->table('doc_sequences')
            ->where('doc_type', 'bill:global')->value('current_number'));
    }

    public function test_sale_bill_posts_multiple_weighted_customer_sales_and_assigned_charges_to_the_correct_accounts(): void
    {
        $this->tenantDatabasePath = tempnam(sys_get_temp_dir(), 'mandi-tenant-');
        $client = $this->createActiveClient(['database_name' => $this->tenantDatabasePath]);
        $this->createTenantSaleBillSearchTables($client);
        $database = DB::connection('client_portal');
        $database->table('account_types')->insert([
            ['id' => 1, 'name_en' => 'Customer'],
            ['id' => 2, 'name_en' => 'Party'],
            ['id' => 3, 'name_en' => 'Expense'],
            ['id' => 4, 'name_en' => 'Income'],
            ['id' => 5, 'name_en' => 'Cash'],
        ]);
        $database->table('accounts')->insert([
            ['id' => 1, 'code' => 'C-1', 'account_type_id' => 1, 'is_active' => true, 'name_ur' => 'کسٹمر'],
            ['id' => 2, 'code' => 'P-1', 'account_type_id' => 2, 'is_active' => true, 'name_ur' => 'بیوپاری'],
            ['id' => 3, 'code' => 'E-1', 'account_type_id' => 3, 'is_active' => true, 'name_ur' => 'خرچہ'],
            ['id' => 4, 'code' => 'D-1', 'account_type_id' => 4, 'is_active' => true, 'name_ur' => 'ڈیفرنس'],
            ['id' => 5, 'code' => 'C-2', 'account_type_id' => 1, 'is_active' => true, 'name_ur' => 'دوسرا کسٹمر'],
        ]);
        $database->table('account_roles')->insert([
            'role_key' => 'difference',
            'account_id' => 4,
        ]);
        $database->table('items')->insert([
            'id' => 1,
            'code' => 'I-1',
            'name_ur' => 'جنس',
        ]);
        $commissionHeadId = $database->table('charge_heads')->insertGetId([
            'name_ur' => 'کمیشن',
            'name_en' => 'Commission',
            'calc_type' => 'percent',
            'account_id' => 3,
        ]);
        $karayaHeadId = $database->table('charge_heads')->insertGetId([
            'name_ur' => 'کرایہ',
            'name_en' => 'Karaya',
            'calc_type' => 'per_nag',
            'account_id' => 3,
        ]);
        $database->table('doc_sequences')->insert([
            'doc_type' => 'bill:global',
            'prefix' => '',
            'current_number' => 1,
        ]);
        $session = [
            'client_portal_auth' => [
                'client_id' => $client->id,
                'slug' => $client->slug,
            ],
        ];

        $this->withSession($session)
            ->post(route('client.portal.bills.sale.store', ['slug' => $client->slug]), [
                'inv_no' => 'WEIGHTED-1',
                'bill_date' => '2026-01-03',
                'party_account_id' => 2,
                'item_id' => 1,
                'status' => 'posted',
                'lines' => [
                    [
                        'customer_account_id' => 1,
                        'item_id' => 1,
                        'nag' => 1,
                        'wazan' => 2,
                        'rate' => 100,
                        'trader_rate' => 90,
                        'lagana' => 0,
                    ],
                    [
                        'customer_account_id' => 1,
                        'item_id' => 1,
                        'nag' => 1,
                        'wazan' => 3,
                        'rate' => 100,
                        'trader_rate' => 90,
                        'lagana' => 0,
                    ],
                    [
                        'customer_account_id' => 5,
                        'item_id' => 1,
                        'nag' => 1,
                        'wazan' => 4,
                        'rate' => 100,
                        'trader_rate' => 90,
                        'lagana' => 0,
                    ],
                ],
                'charges' => [
                    'commission_pct' => 10,
                    'karaya' => 2,
                ],
                'charge_allocation' => [
                    'Commission' => 'customer_specific',
                    'Karaya' => 'customer_proportional',
                ],
                'charge_customer_id' => [
                    'Commission' => 1,
                ],
            ])
            ->assertRedirect(route('client.portal.bills.sale', ['slug' => $client->slug]));

        $database = DB::connection('client_portal');
        $billId = (int) $database->table('bills')->where('inv_no', 'WEIGHTED-1')->value('id');
        $transactionId = (int) $database->table('ledger_txns')
            ->where('source_type', 'bill')
            ->where('source_id', $billId)
            ->value('id');
        $entries = $database->table('ledger_entries')
            ->where('ledger_txn_id', $transactionId)
            ->selectRaw('account_id, SUM(debit) as debit, SUM(credit) as credit')
            ->groupBy('account_id')
            ->get()
            ->keyBy('account_id');

        $this->assertSame(584.33, (float) $entries[1]->debit);
        $this->assertSame(0.0, (float) $entries[1]->credit);
        $this->assertSame(0.0, (float) $entries[2]->debit);
        $this->assertSame(810.0, (float) $entries[2]->credit);
        $this->assertSame(0.0, (float) $entries[3]->debit);
        $this->assertSame(87.0, (float) $entries[3]->credit);
        $this->assertSame(0.0, (float) $entries[4]->debit);
        $this->assertSame(90.0, (float) $entries[4]->credit);
        $this->assertSame(402.67, (float) $entries[5]->debit);
        $this->assertSame(0.0, (float) $entries[5]->credit);
        $this->assertSame(
            (float) $database->table('ledger_entries')->where('ledger_txn_id', $transactionId)->sum('debit'),
            (float) $database->table('ledger_entries')->where('ledger_txn_id', $transactionId)->sum('credit'),
        );
        $this->assertDatabaseHas('bill_charges', [
            'bill_id' => $billId,
            'charge_head_id' => $commissionHeadId,
            'amount' => 81,
            'allocation_type' => 'customer_specific',
            'customer_account_id' => 1,
        ], 'client_portal');
        $this->assertDatabaseHas('bill_charges', [
            'bill_id' => $billId,
            'charge_head_id' => $karayaHeadId,
            'amount' => 6,
            'allocation_type' => 'customer_proportional',
            'customer_account_id' => null,
        ], 'client_portal');
    }

    public function test_bill_reports_filter_and_paginate_tenant_sale_data(): void
    {
        $this->tenantDatabasePath = tempnam(sys_get_temp_dir(), 'mandi-tenant-');
        $client = $this->createActiveClient(['database_name' => $this->tenantDatabasePath]);
        $this->createTenantSaleBillSearchTables($client);
        DB::connection('client_portal')->table('account_types')->insert([
            ['id' => 1, 'name_en' => 'Customer'],
            ['id' => 2, 'name_en' => 'Party'],
        ]);
        DB::connection('client_portal')->table('accounts')->insert([
            ['id' => 1, 'code' => 'C-1', 'account_type_id' => 1, 'is_active' => true, 'name_ur' => 'کسٹمر', 'name_en' => null],
            ['id' => 2, 'code' => 'P-1', 'account_type_id' => 2, 'is_active' => true, 'name_ur' => 'بیوپاری', 'name_en' => 'Party Company'],
        ]);
        DB::connection('client_portal')->table('items')->insert([
            ['id' => 1, 'code' => 'I-1', 'name_ur' => 'سیب'],
        ]);
        foreach (range(1, 11) as $number) {
            $billId = DB::connection('client_portal')->table('bills')->insertGetId([
                'inv_no' => 'SALE-'.$number,
                'bill_type' => 1,
                'bill_date' => '2026-01-01',
                'party_account_id' => 2,
                'item_id' => 1,
                'status' => 'posted',
                'lot_nag' => 2,
            ]);
            DB::connection('client_portal')->table('bill_lines')->insert([
                'bill_id' => $billId,
                'customer_account_id' => 1,
                'item_id' => 1,
                'line_date' => '2026-01-01',
                'nag' => 2,
                'rate' => 100,
                'lagana' => 3,
                'lagana_amount' => 6,
                'cust_amount' => 206,
                'party_amount' => 200,
                'diff_amount' => 0,
                'sort_order' => 0,
            ]);
        }
        $chargeHeadId = DB::connection('client_portal')->table('charge_heads')->insertGetId([
            'name_ur' => 'خرچہ',
            'name_en' => 'Kharch',
            'calc_type' => 'per_nag',
        ]);
        DB::connection('client_portal')->table('bill_charges')->insert([
            'bill_id' => $billId,
            'charge_head_id' => $chargeHeadId,
            'rate' => 25,
            'amount' => 25,
        ]);
        $purchaseBillId = DB::connection('client_portal')->table('bills')->insertGetId([
            'inv_no' => 'PUR-1',
            'bill_type' => 2,
            'bill_date' => '2026-01-01',
            'party_account_id' => 2,
            'item_id' => 1,
            'status' => 'posted',
            'lot_nag' => 1,
        ]);
        DB::connection('client_portal')->table('bill_lines')->insert([
            'bill_id' => $purchaseBillId,
            'customer_account_id' => 2,
            'item_id' => 1,
            'line_date' => '2026-01-01',
            'nag' => 1,
            'rate' => 500,
            'cust_amount' => 500,
            'party_amount' => 500,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $session = [
            'client_portal_auth' => [
                'client_id' => $client->id,
                'slug' => $client->slug,
            ],
        ];

        $saleBillsResponse = $this->withSession($session)
            ->get(route('client.portal.bills.sale.all', ['slug' => $client->slug]))
            ->assertOk();
        $saleBillsResponse->assertSee('<h1>تمام سیل بل</h1>', false)
            ->assertSee('Option / INV')
            ->assertSee('Date / Name')
            ->assertSee('Credit Amount')
            ->assertSee('منتخب بل پرنٹ')
            ->assertSee('name="ids[]"', false)
            ->assertSee('حذف')
            ->assertSee('SALE-11/2026-01-01')
            ->assertSee('Party Company')
            ->assertSee('175.00')
            ->assertSee('25.00')
            ->assertSee('200.00')
            ->assertDontSee('لاگ آؤٹ')
            ->assertViewHas('bills', fn ($bills) => $bills->total() === 11 && $bills->count() === 10);

        $saleBillId = DB::connection('client_portal')->table('bills')->where('inv_no', 'SALE-11')->value('id');
        $this->withSession($session)
            ->post(route('client.portal.settings.update', ['slug' => $client->slug]), [
                'section' => 'profile',
                'settings' => [
                    'firm_name_ur' => 'Mandi Print House',
                    'firm_name_en' => '',
                    'proprietor_name' => '',
                    'address' => 'Main Market Faisalabad',
                    'phone' => '03000000001',
                    'contacts' => [
                        ['name' => 'Report Contact', 'phone' => '03000000002', 'show_on_bills' => '0', 'show_on_reports' => '1'],
                        ['name' => 'Bill Contact', 'phone' => '03000000003', 'show_on_bills' => '1', 'show_on_reports' => '0'],
                        ['name' => '', 'phone' => '', 'show_on_bills' => '0', 'show_on_reports' => '0'],
                    ],
                ],
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('settings', ['key' => 'phone_3', 'value' => '03000000003'], 'client_portal');
        $this->withSession($session)
            ->get(route('client.portal.bills.print', ['slug' => $client->slug, 'ids' => [$saleBillId]]))
            ->assertOk()
            ->assertSee('Mandi Print House')
            ->assertSee('Main Market Faisalabad')
            ->assertSee('03000000001')
            ->assertSee('Bill Contact: 03000000003')
            ->assertDontSee('Report Contact')
            ->assertSee('Software by Elemeentra')
            ->assertSee('WhatsApp:03260161325')
            ->assertSee('بیوپاری')
            ->assertDontSee('Party Company')
            ->assertDontSee('P-1')
            ->assertDontSee('حالت')
            ->assertSee('بل نمبر')
            ->assertSee('ٹوٹل نگ')
            ->assertSee('کنٹینر نمبر')
            ->assertSee('جنس')
            ->assertSee('کسٹم')
            ->assertSee('کل جمع رقم')
            ->assertSee('SALE-11')
            ->assertSee('175.00')
            ->assertSee('25.00');

        $this->withSession($session)
            ->get(route('client.portal.bills.sale.all', ['slug' => $client->slug]))
            ->assertOk()
            ->assertSee('Report Contact: 03000000002')
            ->assertDontSee('Bill Contact');

        $this->withSession($session)
            ->get(route('client.portal.bills.all', ['slug' => $client->slug]))
            ->assertOk()
            ->assertDontSee('PUR-1')
            ->assertSee('بیوپاری: بیوپاری')
            ->assertSee('سیب')
            ->assertSee('پرنٹ')
            ->assertSee('حذف')
            ->assertDontSee('لاگ آؤٹ')
            ->assertViewHas('bills', fn ($bills) => $bills->total() === 11 && $bills->count() === 10);

        $this->withSession($session)
            ->get(route('client.portal.bills.sale.customers', ['slug' => $client->slug]))
            ->assertOk()
            ->assertSee('<h1>تمام کسٹمر وضاحت</h1>', false)
            ->assertSee('کسٹمر (C-1)')
            ->assertDontSee('لاگ آؤٹ')
            ->assertViewHas('lines', fn ($lines) => $lines->total() === 11 && $lines->count() === 10);

        $filters = [
            'from' => '2026-01-01',
            'to' => '2026-01-01',
            'customer_id' => 1,
            'item_id' => 1,
            'invoice' => 'SALE-11',
            'per_page' => 25,
        ];
        $this->withSession($session)
            ->get(route('client.portal.bills.sale.all', ['slug' => $client->slug, ...$filters]))
            ->assertOk()
            ->assertSee('SALE-11')
            ->assertDontSee('SALE-10')
            ->assertViewHas('bills', fn ($bills) => $bills->total() === 1 && $bills->count() === 1);

        $this->withSession($session)
            ->get(route('client.portal.bills.sale.customers', ['slug' => $client->slug, ...$filters]))
            ->assertOk()
            ->assertSee('SALE-11')
            ->assertSee('کسٹمر')
            ->assertViewHas('lines', fn ($lines) => $lines->total() === 1 && $lines->count() === 1);
    }

    public function test_sale_invoice_can_be_loaded_and_updated_from_the_bill_list(): void
    {
        $this->tenantDatabasePath = tempnam(sys_get_temp_dir(), 'mandi-tenant-');
        $client = $this->createActiveClient(['database_name' => $this->tenantDatabasePath]);
        $this->createTenantSaleBillSearchTables($client);

        DB::connection('client_portal')->table('account_types')->insert([
            ['id' => 1, 'name_en' => 'Customer'],
            ['id' => 2, 'name_en' => 'Party'],
        ]);
        DB::connection('client_portal')->table('accounts')->insert([
            ['id' => 1, 'code' => 'C-1', 'account_type_id' => 1, 'name_ur' => 'پرانا گاہک'],
            ['id' => 2, 'code' => 'P-1', 'account_type_id' => 2, 'name_ur' => 'پرانا بیوپاری'],
            ['id' => 3, 'code' => '4009', 'account_type_id' => 2, 'name_ur' => 'لگانا'],
        ]);
        DB::connection('client_portal')->table('account_roles')->insert([
            ['role_key' => 'lagana', 'account_id' => 3],
        ]);
        DB::connection('client_portal')->table('items')->insert([
            ['id' => 1, 'code' => 'I-1', 'name_ur' => 'پرانا جنس'],
        ]);
        DB::connection('client_portal')->table('doc_sequences')->insert([
            'doc_type' => 'bill:sale_maal',
            'prefix' => '',
            'current_number' => 4,
        ]);
        $commissionHeadId = DB::connection('client_portal')->table('charge_heads')->insertGetId([
            'name_en' => 'Commission',
            'calc_type' => 'percent',
        ]);
        $karayaHeadId = DB::connection('client_portal')->table('charge_heads')->insertGetId([
            'name_en' => 'Karaya',
            'calc_type' => 'manual',
        ]);
        $storeRentHeadId = DB::connection('client_portal')->table('charge_heads')->insertGetId([
            'name_en' => 'Store Rent',
            'calc_type' => 'per_nag',
        ]);
        $billId = DB::connection('client_portal')->table('bills')->insertGetId([
            'inv_no' => 'EDIT-100',
            'bill_type' => 1,
            'bill_date' => '2026-01-01',
            'party_account_id' => 2,
            'item_id' => 1,
            'lot_nag' => 2,
            'status' => 'posted',
        ]);
        DB::connection('client_portal')->table('bill_lines')->insert([
            'bill_id' => $billId,
            'customer_account_id' => 1,
            'item_id' => 1,
            'line_date' => '2026-01-01',
            'nag' => 2,
            'wazan' => null,
            'rate' => 100,
            'lagana' => 0,
            'trader_rate' => null,
            'cust_amount' => 200,
            'party_amount' => 200,
            'lagana_amount' => 0,
            'diff_amount' => 0,
            'sort_order' => 0,
        ]);
        DB::connection('client_portal')->table('bill_charges')->insert([
            'bill_id' => $billId,
            'charge_head_id' => $commissionHeadId,
            'rate' => 1,
            'amount' => 2,
        ]);

        $session = [
            'client_portal_auth' => [
                'client_id' => $client->id,
                'slug' => $client->slug,
            ],
        ];
        $this->withSession($session)
            ->get(route('client.portal.bills.sale', [
                'slug' => $client->slug,
                'search' => 'EDIT-100',
            ]))
            ->assertOk()
            ->assertSee('name="bill_id" id="bill_id" value="'.$billId.'"', false)
            ->assertSee('id="t_lagana" value="0" readonly', false)
            ->assertSee('پرانا جنس')
            ->assertSee('EDIT-100');

        $response = $this->withSession($session)
            ->post(route('client.portal.bills.sale.store', ['slug' => $client->slug]), [
                'bill_id' => $billId,
                'inv_no' => 'EDIT-100',
                'bill_date' => '2026-01-03',
                'party_account_id' => 2,
                'item_id' => 1,
                'marka' => 'Updated',
                'vehicle_no' => 'V-2',
                'container_no' => 'CN-2',
                'status' => 'pending',
                'lines' => [[
                    'line_date' => '2026-01-03',
                    'customer_account_id' => 1,
                    'item_id' => 1,
                    'nag' => 3,
                    'wazan' => '',
                    'rate' => 150,
                    'lagana' => 5,
                    'trader_rate' => '',
                ]],
                'charges' => [
                    'commission_pct' => 2,
                    'karaya' => 10,
                    'kharch' => 0,
                    'mazdoori' => 0,
                    'market' => 0,
                    'munshiana' => 0,
                    'stor_karaya' => 10,
                    'naqdi' => 0,
                ],
                'charge_allocation' => [
                    'Commission' => 'party',
                    'Karaya' => 'party',
                    'Store Rent' => 'party',
                ],
            ]);

        $response->assertRedirect(route('client.portal.bills.sale', [
            'slug' => $client->slug,
            'search' => 'EDIT-100',
        ]));
        $this->assertDatabaseHas('bills', [
            'id' => $billId,
            'inv_no' => 'EDIT-100',
            'bill_date' => '2026-01-03',
            'lot_nag' => 3,
            'status' => 'pending',
            'marka' => 'Updated',
        ], 'client_portal');
        $this->assertDatabaseHas('bill_lines', [
            'bill_id' => $billId,
            'nag' => 3,
            'rate' => 150,
            'lagana' => 5,
            'lagana_amount' => 15,
            'cust_amount' => 465,
        ], 'client_portal');
        $this->assertDatabaseHas('bill_charges', [
            'bill_id' => $billId,
            'charge_head_id' => $commissionHeadId,
            'rate' => 2,
        ], 'client_portal');
        $this->assertDatabaseHas('bill_charges', [
            'bill_id' => $billId,
            'charge_head_id' => $karayaHeadId,
            'rate' => 10,
            'amount' => 30,
        ], 'client_portal');
        $this->assertDatabaseHas('bill_charges', [
            'bill_id' => $billId,
            'charge_head_id' => $storeRentHeadId,
            'rate' => 10,
            'amount' => 30,
        ], 'client_portal');
        $pendingLedgerTransactionId = DB::connection('client_portal')->table('ledger_txns')
            ->where('source_type', 'bill')
            ->where('source_id', $billId)
            ->value('id');
        $this->assertNotNull($pendingLedgerTransactionId);
        $this->assertSame(465.0, (float) DB::connection('client_portal')->table('ledger_entries')
            ->where('ledger_txn_id', $pendingLedgerTransactionId)
            ->where('account_id', 1)
            ->sum('debit'));
        $this->assertSame(4, DB::connection('client_portal')->table('doc_sequences')
            ->where('doc_type', 'bill:sale_maal')->value('current_number'));

        $response = $this->withSession($session)
            ->post(route('client.portal.bills.sale.store', ['slug' => $client->slug]), [
                'bill_id' => $billId,
                'inv_no' => 'EDIT-100',
                'bill_date' => '2026-01-03',
                'party_account_id' => 2,
                'item_id' => 1,
                'status' => 'posted',
                'lines' => [[
                    'line_date' => '2026-01-03',
                    'customer_account_id' => 1,
                    'item_id' => 1,
                    'nag' => 3,
                    'wazan' => '',
                    'rate' => 150,
                    'lagana' => 5,
                    'trader_rate' => '',
                ]],
                'charges' => ['commission_pct' => 2],
                'charge_allocation' => ['Commission' => 'party'],
            ]);

        $response->assertRedirect(route('client.portal.bills.sale', [
            'slug' => $client->slug,
            'search' => 'EDIT-100',
        ]));
        $this->assertDatabaseHas('bills', [
            'id' => $billId,
            'status' => 'posted',
        ], 'client_portal');
        $postedLedgerTransactionId = DB::connection('client_portal')->table('ledger_txns')
            ->where('source_type', 'bill')
            ->where('source_id', $billId)
            ->value('id');
        $this->assertSame(474.0, (float) DB::connection('client_portal')->table('ledger_entries')
            ->where('ledger_txn_id', $postedLedgerTransactionId)->sum('debit'));
        $this->assertSame(474.0, (float) DB::connection('client_portal')->table('ledger_entries')
            ->where('ledger_txn_id', $postedLedgerTransactionId)->sum('credit'));
        $this->assertSame(4, DB::connection('client_portal')->table('doc_sequences')
            ->where('doc_type', 'bill:sale_maal')->value('current_number'));

        $this->withSession($session)
            ->post(route('client.portal.bills.sale.store', ['slug' => $client->slug]), [
                'bill_id' => $billId,
                'inv_no' => 'EDIT-100',
                'bill_date' => '2026-01-03',
                'party_account_id' => 2,
                'item_id' => 1,
                'status' => 'pending',
                'lines' => [[
                    'line_date' => '2026-01-03',
                    'customer_account_id' => 1,
                    'item_id' => 1,
                    'nag' => 3,
                    'wazan' => '',
                    'rate' => 150,
                    'lagana' => 5,
                    'trader_rate' => '',
                ]],
                'charges' => ['commission_pct' => 2],
                'charge_allocation' => ['Commission' => 'party'],
            ])
            ->assertRedirect(route('client.portal.bills.sale', [
                'slug' => $client->slug,
                'search' => 'EDIT-100',
            ]));

        $this->withSession($session)
            ->post(route('client.portal.bills.destroy', ['slug' => $client->slug, 'bill' => $billId]))
            ->assertRedirect(route('client.portal.bills.sale', ['slug' => $client->slug]));
        $this->assertSame(
            (float) DB::connection('client_portal')->table('ledger_entries')->where('account_id', 1)->sum('debit'),
            (float) DB::connection('client_portal')->table('ledger_entries')->where('account_id', 1)->sum('credit'),
        );
    }

    public function test_client_ai_api_key_is_encrypted_in_storage(): void
    {
        $client = $this->createActiveClient(['ai_api_key' => 'test-provider-secret']);

        $storedKey = DB::table('clients')->where('id', $client->id)->value('ai_api_key');

        $this->assertNotSame('test-provider-secret', $storedKey);
        $this->assertSame('test-provider-secret', $client->fresh()->ai_api_key);
        $this->assertArrayNotHasKey('ai_api_key', $client->fresh()->toArray());
    }

    public function test_client_can_use_its_ai_key_to_send_a_chat_message(): void
    {
        $this->tenantDatabasePath = tempnam(sys_get_temp_dir(), 'mandi-tenant-');
        $client = $this->createActiveClient([
            'database_name' => $this->tenantDatabasePath,
            'ai_api_key' => 'test-provider-secret',
        ]);
        $this->createTenantAccountTables($client);
        DB::connection('client_portal')->table('settings')->insert([
            'key' => 'settings_ai',
            'value' => json_encode([
                'provider' => 'openai',
                'model' => 'gpt-4o-mini',
                'enabled' => true,
                'allowed_roles' => ['admin'],
                'connection_verified_at' => now()->toIso8601String(),
            ]),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        Http::preventStrayRequests();
        Http::fake([
            'https://api.openai.com/v1/chat/completions' => Http::response([
                'choices' => [
                    ['message' => ['content' => 'Test reply']],
                ],
            ]),
        ]);

        $response = $this->withSession([
            'client_portal_auth' => [
                'client_id' => $client->id,
                'slug' => $client->slug,
            ],
        ])->postJson(route('client.portal.ai-chat', ['slug' => $client->slug]), [
            'message' => 'Hello',
        ]);

        $response->assertOk()->assertJsonPath('reply', 'Test reply');
        Http::assertSent(fn (ClientRequest $request): bool => $request->hasHeader(
            'Authorization',
            'Bearer test-provider-secret',
        ));
    }

    public function test_portal_page_rejects_a_session_for_another_client(): void
    {
        $client = $this->createActiveClient();

        $response = $this->withSession([
            'client_portal_auth' => [
                'client_id' => $client->id,
                'slug' => 'different-client',
            ],
        ])->get(route('client.portal.accounts.create', ['slug' => $client->slug]));

        $response->assertRedirect(route('client.portal.login', ['slug' => $client->slug]));
    }

    public function test_client_can_create_an_account_in_its_own_database(): void
    {
        $this->tenantDatabasePath = tempnam(sys_get_temp_dir(), 'mandi-tenant-');
        $client = $this->createActiveClient(['database_name' => $this->tenantDatabasePath]);
        $this->createTenantAccountTables($client);
        $this->applyOpeningBalanceMigration($client);
        DB::connection('client_portal')->table('account_types')->insert([
            'id' => 2,
            'name_en' => 'Party',
            'name_ur' => 'بیوپاری',
            'normal_balance' => 'jama',
            'is_system' => true,
        ]);

        $this->withSession([
            'client_portal_auth' => [
                'client_id' => $client->id,
                'slug' => $client->slug,
            ],
        ])->get(route('client.portal.accounts.create', ['slug' => $client->slug]))
            ->assertOk()
            ->assertSee('ایڈ نیو کھاتہ')
            ->assertSee('id="code"', false)
            ->assertSee('autofocus', false)
            ->assertSee('hidden></div>', false)
            ->assertSee('name="opening_balance"', false)
            ->assertSee('name="opening_balance_side"', false)
            ->assertSee('value="banam" selected', false)
            ->assertSee('data-normal-balance="jama"', false)
            ->assertDontSee('name="opening_credit"', false)
            ->assertDontSee('name="opening_debit"', false);

        $response = $this->withSession([
            'client_portal_auth' => [
                'client_id' => $client->id,
                'slug' => $client->slug,
            ],
        ])->post(route('client.portal.accounts.store', ['slug' => $client->slug]), [
            'code' => 'C-100',
            'account_type_id' => 1,
            'name_ur' => 'نیا کسٹمر',
            'name_en' => 'New customer',
            'opening_balance' => 1250,
            'opening_balance_side' => 'banam',
        ]);

        $response->assertRedirect(route('client.portal.accounts.create', ['slug' => $client->slug]));
        $this->assertDatabaseHas('accounts', [
            'code' => 'C-100',
            'name_ur' => 'نیا کسٹمر',
            'name_en' => 'New customer',
            'opening_debit' => 1250,
            'opening_credit' => 0,
        ], 'client_portal');

        $this->withSession([
            'client_portal_auth' => [
                'client_id' => $client->id,
                'slug' => $client->slug,
            ],
        ])->post(route('client.portal.accounts.store', ['slug' => $client->slug]), [
            'code' => 'P-100',
            'account_type_id' => 2,
            'name_ur' => 'نیا بیوپاری',
            'opening_balance' => 2500,
            'opening_balance_side' => 'jama',
        ])->assertRedirect(route('client.portal.accounts.create', ['slug' => $client->slug]));

        $this->assertDatabaseHas('accounts', [
            'code' => 'P-100',
            'opening_debit' => 0,
            'opening_credit' => 2500,
        ], 'client_portal');
    }

    public function test_account_can_be_assigned_an_optional_marfat_account(): void
    {
        $this->tenantDatabasePath = tempnam(sys_get_temp_dir(), 'mandi-tenant-');
        $client = $this->createActiveClient(['database_name' => $this->tenantDatabasePath]);
        $this->createTenantAccountTables($client);
        $this->applyOpeningBalanceMigration($client);
        $database = DB::connection('client_portal');
        $marfatAccountId = $database->table('accounts')->insertGetId([
            'code' => '4001',
            'account_type_id' => 1,
            'name_ur' => 'معرفت پارٹی',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $session = [
            'client_portal_auth' => [
                'client_id' => $client->id,
                'slug' => $client->slug,
            ],
        ];

        $this->withSession($session)
            ->get(route('client.portal.accounts.create', ['slug' => $client->slug]))
            ->assertOk()
            ->assertSee('name="marfat_account_id"', false)
            ->assertSee('معرفت');

        $this->withSession($session)
            ->post(route('client.portal.accounts.store', ['slug' => $client->slug]), [
                'code' => 'C-100',
                'account_type_id' => 1,
                'name_ur' => 'نیا کسٹمر',
                'opening_balance' => 0,
                'opening_balance_side' => 'jama',
                'marfat_account_id' => $marfatAccountId,
            ])
            ->assertRedirect(route('client.portal.accounts.create', ['slug' => $client->slug]));

        $this->assertDatabaseHas('accounts', [
            'code' => 'C-100',
            'marfat_account_id' => $marfatAccountId,
        ], 'client_portal');

        $this->withSession($session)
            ->getJson(route('client.portal.accounts.lookup', [
                'slug' => $client->slug,
                'code' => 'C-100',
            ]))
            ->assertOk()
            ->assertJsonPath('account.marfat_account_id', $marfatAccountId);
    }

    public function test_account_form_suggests_the_next_numeric_code(): void
    {
        $this->tenantDatabasePath = tempnam(sys_get_temp_dir(), 'mandi-tenant-');
        $client = $this->createActiveClient(['database_name' => $this->tenantDatabasePath]);
        $this->createTenantAccountTables($client);
        $this->applyOpeningBalanceMigration($client);
        DB::connection('client_portal')->table('accounts')->insert([
            'code' => '4001',
            'account_type_id' => 1,
            'name_ur' => 'Existing account',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $response = $this->withSession([
            'client_portal_auth' => [
                'client_id' => $client->id,
                'slug' => $client->slug,
            ],
        ])->get(route('client.portal.accounts.create', ['slug' => $client->slug]));

        $response->assertOk()->assertSee('value="100"', false);
    }

    public function test_numeric_account_codes_start_at_100_and_advance_sequentially(): void
    {
        $this->tenantDatabasePath = tempnam(sys_get_temp_dir(), 'mandi-tenant-');
        $client = $this->createActiveClient(['database_name' => $this->tenantDatabasePath]);
        $this->createTenantAccountTables($client);
        $this->applyOpeningBalanceMigration($client);
        Schema::connection('client_portal')->create('doc_sequences', function ($table): void {
            $table->id();
            $table->string('doc_type')->unique();
            $table->string('prefix')->default('');
            $table->unsignedBigInteger('current_number');
            $table->string('reset_policy')->default('never');
            $table->timestamps();
        });
        DB::connection('client_portal')->table('doc_sequences')->insert([
            'doc_type' => 'account:user',
            'prefix' => '',
            'current_number' => 100,
            'reset_policy' => 'never',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $session = [
            'client_portal_auth' => [
                'client_id' => $client->id,
                'slug' => $client->slug,
            ],
        ];

        $this->withSession($session)
            ->post(route('client.portal.accounts.store', ['slug' => $client->slug]), [
                'code' => '100',
                'account_type_id' => 1,
                'name_ur' => 'نیا اکاؤنٹ',
                'opening_balance' => 0,
                'opening_balance_side' => 'jama',
            ])
            ->assertRedirect(route('client.portal.accounts.create', ['slug' => $client->slug]));

        $this->assertDatabaseHas('accounts', ['code' => '100'], 'client_portal');
        $this->assertDatabaseHas('doc_sequences', [
            'doc_type' => 'account:user',
            'current_number' => 101,
        ], 'client_portal');

        $this->withSession($session)
            ->get(route('client.portal.accounts.create', ['slug' => $client->slug]))
            ->assertOk()
            ->assertSee('value="101"', false);

        $this->withSession($session)
            ->post(route('client.portal.accounts.store', ['slug' => $client->slug]), [
                'code' => '102',
                'account_type_id' => 1,
                'name_ur' => 'غلط نمبر',
                'opening_balance' => 0,
                'opening_balance_side' => 'jama',
            ])
            ->assertSessionHasErrors('code');

        $this->assertDatabaseMissing('accounts', ['code' => '102'], 'client_portal');
    }

    public function test_entering_an_existing_account_code_updates_its_details(): void
    {
        $this->tenantDatabasePath = tempnam(sys_get_temp_dir(), 'mandi-tenant-');
        $client = $this->createActiveClient(['database_name' => $this->tenantDatabasePath]);
        $this->createTenantAccountTables($client);
        $this->applyOpeningBalanceMigration($client);
        $accountId = DB::connection('client_portal')->table('accounts')->insertGetId([
            'code' => '4001',
            'account_type_id' => 1,
            'name_ur' => 'Existing account',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $response = $this->withSession([
            'client_portal_auth' => [
                'client_id' => $client->id,
                'slug' => $client->slug,
            ],
        ])->post(route('client.portal.accounts.store', ['slug' => $client->slug]), [
            'code' => ' 4001 ',
            'created_date' => '2026-11-12',
            'account_type_id' => 1,
            'name_ur' => 'Updated account',
            'name_en' => 'Updated name',
            'city' => 'Faisalabad',
            'phone' => '03001234567',
            'opening_balance' => 250,
            'opening_balance_side' => 'jama',
        ]);

        $response->assertRedirect(route('client.portal.accounts.create', ['slug' => $client->slug]))
            ->assertSessionHas('success', 'کھاتے کی تفصیلات کامیابی سے اپ ڈیٹ ہوگئیں۔');
        $this->assertDatabaseHas('accounts', [
            'id' => $accountId,
            'code' => '4001',
            'name_ur' => 'Updated account',
            'name_en' => 'Updated name',
            'city' => 'Faisalabad',
            'phone' => '03001234567',
            'opening_credit' => 250,
            'opening_debit' => 0,
            'created_at' => '2026-11-12 00:00:00',
        ], 'client_portal');
        $this->assertDatabaseCount('accounts', 1, 'client_portal');
    }

    public function test_account_lookup_returns_the_existing_account_fields(): void
    {
        $this->tenantDatabasePath = tempnam(sys_get_temp_dir(), 'mandi-tenant-');
        $client = $this->createActiveClient(['database_name' => $this->tenantDatabasePath]);
        $this->createTenantAccountTables($client);
        $this->applyOpeningBalanceMigration($client);
        DB::connection('client_portal')->table('accounts')->insert([
            'code' => '4001',
            'account_type_id' => 1,
            'name_ur' => 'Existing account',
            'name_en' => 'Existing name',
            'city' => 'Faisalabad',
            'opening_debit' => 75,
            'created_at' => '2026-11-12 00:00:00',
            'updated_at' => now(),
        ]);

        $response = $this->withSession([
            'client_portal_auth' => [
                'client_id' => $client->id,
                'slug' => $client->slug,
            ],
        ])->getJson(route('client.portal.accounts.lookup', [
            'slug' => $client->slug,
            'code' => '4001',
        ]));

        $response->assertOk()
            ->assertJsonPath('account.code', '4001')
            ->assertJsonPath('account.name_ur', 'Existing account')
            ->assertJsonPath('account.name_en', 'Existing name')
            ->assertJsonPath('account.city', 'Faisalabad')
            ->assertJsonPath('account.created_date', '2026-11-12')
            ->assertJsonPath('account.opening_balance', 75)
            ->assertJsonPath('account.opening_balance_side', 'banam');
    }

    public function test_account_form_orders_customer_first_and_only_shows_supported_recovery_groups(): void
    {
        $this->tenantDatabasePath = tempnam(sys_get_temp_dir(), 'mandi-tenant-');
        $client = $this->createActiveClient(['database_name' => $this->tenantDatabasePath]);
        $this->createTenantAccountTables($client);
        $this->applyOpeningBalanceMigration($client);
        DB::connection('client_portal')->table('account_types')->insert([
            [
                'name_en' => 'Bank',
                'name_ur' => 'بینک',
                'normal_balance' => 'banam',
                'is_system' => true,
            ],
            [
                'name_en' => 'Income',
                'name_ur' => 'آمدنی',
                'normal_balance' => 'jama',
                'is_system' => true,
            ],
            [
                'name_en' => 'Ras',
                'name_ur' => 'راس',
                'normal_balance' => 'jama',
                'is_system' => false,
            ],
            [
                'name_en' => 'Store Khata',
                'name_ur' => 'سٹور کھاتہ',
                'normal_balance' => 'banam',
                'is_system' => false,
            ],
        ]);
        DB::connection('client_portal')->table('recovery_groups')->insert([
            ['name_ur' => 'NEW', 'name_en' => 'New'],
            ['name_ur' => 'DEAD', 'name_en' => 'Dead'],
            ['name_ur' => 'انگور', 'name_en' => 'Angoor'],
            ['name_ur' => 'خوبانی', 'name_en' => 'Khubani'],
        ]);
        $this->applyAccountTypeAndRecoveryGroupMigration($client);

        $response = $this->withSession([
            'client_portal_auth' => [
                'client_id' => $client->id,
                'slug' => $client->slug,
            ],
        ])->get(route('client.portal.accounts.create', ['slug' => $client->slug]));

        $response->assertOk()
            ->assertSeeInOrder([
                'گاہک (Customer)',
                'بینک (Bank)',
                'آمدنی (Income)',
                'راس (Ras)',
                'اسٹاف (STAFF)',
                'سٹور کھاتہ (Store Khata)',
                'New',
                'Dead/Old',
            ])
            ->assertDontSee('منتخب کریں')
            ->assertDontSee('کوئی نہیں')
            ->assertDontSee('Angoor')
            ->assertDontSee('Khubani');
        $response->assertSee('value="1" selected', false)
            ->assertSee('value="1" selected', false)
            ->assertSee('id="opening_balance_side"', false)
            ->assertSee('value="banam" selected', false);
        $this->assertDatabaseHas('account_types', [
            'name_en' => 'Ras',
            'name_ur' => 'راس',
            'normal_balance' => 'jama',
        ], 'client_portal');
        $this->assertDatabaseHas('account_types', [
            'name_en' => 'Store Khata',
            'name_ur' => 'سٹور کھاتہ',
            'normal_balance' => 'banam',
        ], 'client_portal');
        $this->assertDatabaseHas('account_types', [
            'name_en' => 'STAFF',
            'name_ur' => 'اسٹاف',
            'normal_balance' => 'banam',
        ], 'client_portal');
        $this->assertDatabaseHas('recovery_groups', [
            'name_en' => 'Angoor',
            'is_active' => false,
        ], 'client_portal');
    }

    public function test_account_list_filters_and_shows_opening_balance_side_without_recovery_group_column(): void
    {
        $this->tenantDatabasePath = tempnam(sys_get_temp_dir(), 'mandi-tenant-');
        $client = $this->createActiveClient(['database_name' => $this->tenantDatabasePath]);
        $this->createTenantAccountTables($client);
        $this->applyOpeningBalanceMigration($client);
        DB::connection('client_portal')->table('recovery_groups')->insert([
            'name_ur' => 'NEW',
            'name_en' => 'New',
            'is_active' => true,
        ]);
        $createdAt = now();
        $accountId = DB::connection('client_portal')->table('accounts')->insertGetId([
            'code' => 'STAFF-10',
            'account_type_id' => 1,
            'recovery_group_id' => 1,
            'name_ur' => 'Test account',
            'name_en' => 'Filterable name',
            'city' => 'Faisalabad',
            'phone' => '03001234567',
            'opening_credit' => 500,
            'created_at' => $createdAt,
            'updated_at' => $createdAt,
        ]);

        $response = $this->withSession([
            'client_portal_auth' => [
                'client_id' => $client->id,
                'slug' => $client->slug,
            ],
        ])->get(route('client.portal.accounts.create', ['slug' => $client->slug]));

        $response->assertOk()
            ->assertSee('id="searchInput"', false)
            ->assertSee('id="filterAccountType"', false)
            ->assertSee('id="filterBalanceSide"', false)
            ->assertDontSee('id="filterRecoveryGroup"', false)
            ->assertDontSee('id="filterCity"', false)
            ->assertSee('data-account-type="1"', false)
            ->assertSee('data-balance-side="jama"', false)
            ->assertSee('جمع (Credit)')
            ->assertSee('بنام (Debit)')
            ->assertDontSee('(Jama)')
            ->assertDontSee('(Banam)')
            ->assertSee('Filterable name')
            ->assertDontSee('گاہک قسم')
            ->assertDontSee('500 (جمع)')
            ->assertSee('.fcard{background:#fff;border:10px groove #1565c0;border-radius:10px;margin:12px;padding:14px;flex:0 0 auto;max-height:calc(100vh - 230px);overflow-y:auto}', false)
            ->assertSee('.tbl-wrap{margin:12px;overflow:auto;flex:1 1 auto;min-height:0;max-height:none}', false)
            ->assertSee('#main{margin-right:var(--sw);margin-left:var(--sw);flex:1;display:flex;flex-direction:column;height:100vh;min-height:0;overflow:hidden}', false);

        $tableDocument = new \DOMDocument;
        $tableDocument->loadHTML($response->getContent(), LIBXML_NOERROR | LIBXML_NOWARNING);
        $xpath = new \DOMXPath($tableDocument);
        $headers = array_map(
            static fn (\DOMNode $header): string => trim($header->textContent),
            iterator_to_array($xpath->query('//table[@id="accountTable"]/thead/tr/th'))
        );
        $firstRow = array_map(
            static fn (\DOMNode $cell): string => trim($cell->textContent),
            iterator_to_array($xpath->query('//table[@id="accountTable"]/tbody/tr[1]/td'))
        );

        $this->assertSame(
            ['پارٹی نمبر', 'تاریخ', 'نام انگلش', 'نام اردو', 'کھاتہ قسم', 'اوپننگ بیلنس', 'جمع / بنام', 'فون نمبر#', 'پتہ', 'کمیشن', ''],
            $headers
        );
        $this->assertSame(
            ['STAFF-10', $createdAt->format('Y-m-d'), 'Filterable name', 'Test account', 'گاہک', '500', 'جمع (Credit)', '03001234567', 'Faisalabad', '0', ''],
            $firstRow
        );

        $this->assertDatabaseHas('accounts', ['id' => $accountId], 'client_portal');
    }

    public function test_banam_opening_balance_is_stored_in_the_debit_column(): void
    {
        $this->tenantDatabasePath = tempnam(sys_get_temp_dir(), 'mandi-tenant-');
        $client = $this->createActiveClient(['database_name' => $this->tenantDatabasePath]);
        $this->createTenantAccountTables($client);
        $this->applyOpeningBalanceMigration($client);

        $response = $this->withSession([
            'client_portal_auth' => [
                'client_id' => $client->id,
                'slug' => $client->slug,
            ],
        ])->post(route('client.portal.accounts.store', ['slug' => $client->slug]), [
            'code' => 'STAFF-1',
            'account_type_id' => 1,
            'name_ur' => 'Staff account',
            'opening_balance' => 1250,
            'opening_balance_side' => 'banam',
        ]);

        $response->assertRedirect(route('client.portal.accounts.create', ['slug' => $client->slug]));
        $this->assertDatabaseHas('accounts', [
            'code' => 'STAFF-1',
            'opening_credit' => 0,
            'opening_debit' => 1250,
        ], 'client_portal');
    }

    public function test_client_can_delete_an_account_without_references(): void
    {
        $this->tenantDatabasePath = tempnam(sys_get_temp_dir(), 'mandi-tenant-');
        $client = $this->createActiveClient(['database_name' => $this->tenantDatabasePath]);
        $this->createTenantAccountTables($client);
        $this->applyOpeningBalanceMigration($client);
        $accountId = DB::connection('client_portal')->table('accounts')->insertGetId([
            'code' => '4001',
            'account_type_id' => 1,
            'name_ur' => 'Account to delete',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $session = [
            'client_portal_auth' => [
                'client_id' => $client->id,
                'slug' => $client->slug,
            ],
        ];

        $this->withSession($session)
            ->get(route('client.portal.accounts.create', ['slug' => $client->slug]))
            ->assertOk()
            ->assertSee(route('client.portal.accounts.destroy', [
                'slug' => $client->slug,
                'account' => $accountId,
            ]));

        $response = $this->withSession($session)->delete(route('client.portal.accounts.destroy', [
            'slug' => $client->slug,
            'account' => $accountId,
        ]));

        $response->assertRedirect(route('client.portal.accounts.create', ['slug' => $client->slug]));
        $this->assertDatabaseMissing('accounts', ['id' => $accountId], 'client_portal');
    }

    public function test_client_cannot_delete_an_account_with_references(): void
    {
        $this->tenantDatabasePath = tempnam(sys_get_temp_dir(), 'mandi-tenant-');
        $client = $this->createActiveClient(['database_name' => $this->tenantDatabasePath]);
        $this->createTenantAccountTables($client);
        $this->applyOpeningBalanceMigration($client);
        $accountId = DB::connection('client_portal')->table('accounts')->insertGetId([
            'code' => '4001',
            'account_type_id' => 1,
            'name_ur' => 'Account with references',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        Schema::connection('client_portal')->create('account_references', function ($table): void {
            $table->id();
            $table->foreignId('account_id')->constrained('accounts')->restrictOnDelete();
        });
        DB::connection('client_portal')->table('account_references')->insert([
            'account_id' => $accountId,
        ]);

        $response = $this->followingRedirects()->withSession([
            'client_portal_auth' => [
                'client_id' => $client->id,
                'slug' => $client->slug,
            ],
        ])->delete(route('client.portal.accounts.destroy', [
            'slug' => $client->slug,
            'account' => $accountId,
        ]));

        $response->assertOk()
            ->assertSee('یہ کھاتہ پہلے سے لین دین یا سسٹم کی ترتیبات میں استعمال ہو رہا ہے، اس لیے حذف نہیں کیا جا سکتا۔');
        $this->assertDatabaseHas('accounts', ['id' => $accountId], 'client_portal');
        $this->assertDatabaseHas('account_references', ['account_id' => $accountId], 'client_portal');
    }

    private function createActiveClient(array $attributes = []): Client
    {
        return Client::query()->create([
            'name' => 'Test Mandi',
            'slug' => 'test-mandi',
            'database_name' => 'test_mandi_database',
            'admin_email' => 'test-mandi@example.com',
            'admin_password' => 'password',
            'status' => 'active',
            ...$attributes,
        ]);
    }

    private function createTenantAccountTables(Client $client): void
    {
        app(ClientPortalDatabase::class)->connection($client);

        Schema::connection('client_portal')->create('account_types', function ($table): void {
            $table->id();
            $table->string('name_en')->unique();
            $table->string('name_ur')->unique();
            $table->string('normal_balance');
            $table->boolean('is_system')->default(false);
            $table->timestamps();
        });
        Schema::connection('client_portal')->create('recovery_groups', function ($table): void {
            $table->id();
            $table->string('name_ur');
            $table->string('name_en')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
        Schema::connection('client_portal')->create('items', function ($table): void {
            $table->id();
            $table->string('code')->nullable();
            $table->string('name_en')->nullable();
            $table->string('name_ur');
            $table->decimal('default_commission_pct', 5, 2)->default(0);
            $table->decimal('default_mazdoori_rate', 10, 2)->default(0);
            $table->decimal('default_market_fee_rate', 10, 2)->default(0);
            $table->decimal('default_munshiana_rate', 10, 2)->default(0);
            $table->decimal('default_lagana', 10, 2)->default(0);
            $table->boolean('is_active')->default(true);
        });
        Schema::connection('client_portal')->create('settings', function ($table): void {
            $table->id();
            $table->string('key')->unique();
            $table->text('value')->nullable();
            $table->timestamps();
        });
        Schema::connection('client_portal')->create('client_users', function ($table): void {
            $table->id();
            $table->string('name');
            $table->string('email')->unique();
            $table->string('username', 100)->nullable()->unique();
            $table->string('password');
            $table->string('role');
            $table->string('avatar_path')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamp('last_login_at')->nullable();
            $table->timestamps();
        });
        Schema::connection('client_portal')->create('accounts', function ($table): void {
            $table->id();
            $table->string('code')->unique();
            $table->unsignedBigInteger('account_type_id');
            $table->unsignedBigInteger('recovery_group_id')->nullable();
            $table->string('name_ur');
            $table->string('name_en')->nullable();
            $table->unsignedBigInteger('marfat_account_id')->nullable();
            $table->string('city')->nullable();
            $table->string('address')->nullable();
            $table->string('phone')->nullable();
            $table->decimal('commission_pct', 5, 2)->default(0);
            $table->decimal('default_lagana', 10, 2)->default(0);
            $table->text('bank_details')->nullable();
            $table->decimal('opening_debit', 15, 2)->default(0);
            $table->decimal('opening_credit', 15, 2)->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        DB::connection('client_portal')->table('account_types')->insert([
            'id' => 1,
            'name_en' => 'Customer',
            'name_ur' => 'گاہک',
            'normal_balance' => 'banam',
            'is_system' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    private function createTenantSaleBillSearchTables(Client $client): void
    {
        app(ClientPortalDatabase::class)->connection($client);

        Schema::connection('client_portal')->create('doc_sequences', function ($table): void {
            $table->id();
            $table->string('doc_type')->unique();
            $table->string('prefix')->nullable();
            $table->unsignedBigInteger('current_number');
            $table->string('reset_policy')->default('never');
            $table->timestamps();
        });
        Schema::connection('client_portal')->create('account_types', function ($table): void {
            $table->id();
            $table->string('name_en')->unique();
        });
        Schema::connection('client_portal')->create('recovery_groups', function ($table): void {
            $table->id();
            $table->string('name_ur');
            $table->string('name_en')->nullable();
            $table->boolean('is_active')->default(true);
        });
        Schema::connection('client_portal')->create('accounts', function ($table): void {
            $table->id();
            $table->string('code');
            $table->unsignedBigInteger('account_type_id');
            $table->boolean('is_active')->default(true);
            $table->string('name_ur');
            $table->string('name_en')->nullable();
            $table->string('city')->nullable();
            $table->decimal('commission_pct', 5, 2)->default(0);
            $table->decimal('default_lagana', 10, 2)->default(0);
        });
        Schema::connection('client_portal')->create('items', function ($table): void {
            $table->id();
            $table->string('code');
            $table->string('name_ur');
            $table->string('name_en')->nullable();
            $table->boolean('is_active')->default(true);
            $table->decimal('default_commission_pct', 5, 2)->default(0);
            $table->decimal('default_mazdoori_rate', 10, 2)->default(0);
            $table->decimal('default_market_fee_rate', 10, 2)->default(0);
            $table->decimal('default_munshiana_rate', 10, 2)->default(0);
            $table->decimal('default_lagana', 10, 2)->default(0);
        });
        Schema::connection('client_portal')->create('charge_heads', function ($table): void {
            $table->id();
            $table->unsignedInteger('sort_order')->default(0);
            $table->string('name_ur')->nullable();
            $table->string('name_en');
            $table->string('calc_type');
            $table->unsignedBigInteger('account_id')->default(1);
        });
        Schema::connection('client_portal')->create('settings', function ($table): void {
            $table->id();
            $table->string('key')->unique();
            $table->text('value')->nullable();
            $table->timestamps();
        });
        Schema::connection('client_portal')->create('account_roles', function ($table): void {
            $table->id();
            $table->string('role_key')->unique();
            $table->unsignedBigInteger('account_id');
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
        Schema::connection('client_portal')->create('bills', function ($table): void {
            $table->id();
            $table->string('inv_no')->unique();
            $table->unsignedInteger('bill_type');
            $table->date('bill_date');
            $table->unsignedBigInteger('party_account_id')->nullable();
            $table->unsignedBigInteger('marfat_account_id')->nullable();
            $table->unsignedBigInteger('item_id')->nullable();
            $table->unsignedBigInteger('linked_bill_id')->nullable();
            $table->string('marka')->nullable();
            $table->string('vehicle_no')->nullable();
            $table->string('container_no')->nullable();
            $table->string('status');
            $table->decimal('lot_nag', 10, 2)->default(0);
            $table->decimal('nag_sold', 10, 2)->default(0);
            $table->string('completion_status')->default('incomplete');
            $table->timestamps();
        });
        Schema::connection('client_portal')->create('bill_lines', function ($table): void {
            $table->id();
            $table->unsignedBigInteger('bill_id');
            $table->unsignedBigInteger('customer_account_id')->nullable();
            $table->unsignedBigInteger('item_id')->nullable();
            $table->date('line_date')->nullable();
            $table->decimal('nag', 10, 2)->default(0);
            $table->decimal('wazan', 10, 2)->nullable();
            $table->decimal('rate', 10, 2)->default(0);
            $table->decimal('lagana', 10, 2)->default(0);
            $table->decimal('trader_rate', 10, 2)->nullable();
            $table->decimal('cust_amount', 15, 2)->default(0);
            $table->decimal('party_amount', 15, 2)->default(0);
            $table->decimal('lagana_amount', 15, 2)->default(0);
            $table->decimal('diff_amount', 15, 2)->default(0);
            $table->integer('sort_order')->default(0);
            $table->timestamps();
        });
        Schema::connection('client_portal')->create('bill_charges', function ($table): void {
            $table->id();
            $table->unsignedBigInteger('bill_id');
            $table->unsignedBigInteger('charge_head_id');
            $table->decimal('rate', 10, 2)->default(0);
            $table->decimal('amount', 15, 2)->default(0);
            $table->string('allocation_type')->default('party');
            $table->unsignedBigInteger('customer_account_id')->nullable();
            $table->timestamps();
        });
        Schema::connection('client_portal')->create('customer_bill_sales', function ($table): void {
            $table->id();
            $table->unsignedBigInteger('bill_id');
            $table->unsignedBigInteger('customer_account_id');
            $table->unsignedBigInteger('item_id')->nullable();
            $table->date('sale_date');
            $table->decimal('nag', 10, 2);
            $table->decimal('wazan', 10, 2)->nullable();
            $table->decimal('rate', 10, 2)->default(0);
            $table->decimal('lagana', 10, 2)->default(0);
            $table->decimal('trader_rate', 10, 2)->nullable();
            $table->timestamps();
        });
    }

    private function applyOpeningBalanceMigration(Client $client): void
    {
        app(ClientPortalDatabase::class)->connection($client);
        config(['database.connections.client_provisioning' => config('database.connections.client_portal')]);
        DB::purge('client_provisioning');

        $migration = require database_path('migrations/client/0010_add_opening_balances_to_accounts.php');
        $migration->up();
        $migration->up();

        $this->assertTrue(Schema::connection('client_provisioning')->hasColumn('accounts', 'opening_credit'));
        $this->assertTrue(Schema::connection('client_provisioning')->hasColumn('accounts', 'opening_debit'));
    }

    private function applyAccountTypeAndRecoveryGroupMigration(Client $client): void
    {
        app(ClientPortalDatabase::class)->connection($client);
        config(['database.connections.client_provisioning' => config('database.connections.client_portal')]);
        DB::purge('client_provisioning');

        $migration = require database_path('migrations/client/0011_update_account_types_and_recovery_groups.php');
        $migration->up();
        $migration->up();

        $staffMigration = require database_path('migrations/client/0012_add_staff_account_type.php');
        $staffMigration->up();
        $staffMigration->up();

        $this->assertSame(
            1,
            DB::connection('client_provisioning')->table('account_types')->where('name_en', 'Ras')->count()
        );
        $this->assertSame(
            1,
            DB::connection('client_provisioning')->table('account_types')->where('name_en', 'STAFF')->count()
        );
        $this->assertFalse(
            (bool) DB::connection('client_provisioning')->table('recovery_groups')
                ->where('name_en', 'Angoor')
                ->value('is_active')
        );
    }
}
