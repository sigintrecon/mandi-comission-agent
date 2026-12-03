<?php

namespace App\Http\Controllers;

use App\Models\Client;
use App\Services\ClientPortalDatabase;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\View\View;

class ClientPortalController extends Controller
{
    public function showLogin(string $slug): View
    {
        $client = Client::where('slug', $slug)->firstOrFail();

        return view('portal.login', compact('client'));
    }

    public function authenticate(Request $request, string $slug, ClientPortalDatabase $databases): RedirectResponse
    {
        $client = Client::where('slug', $slug)->firstOrFail();

        if ($client->status !== 'active') {
            return back()->withErrors(['login' => 'This account is suspended or pending.'])->withInput();
        }

        $validated = $request->validate([
            'login' => ['required', 'string', 'max:255'],
            'password' => ['required', 'string', 'max:255'],
        ]);
        $loginInput = mb_strtolower(trim($validated['login']));
        $password = $validated['password'];
        $isClientAdminLogin = mb_strtolower((string) $client->admin_email) === $loginInput
            || ($client->username !== null && mb_strtolower($client->username) === $loginInput);
        $authenticatedUser = null;
        $role = null;

        if ($isClientAdminLogin && Hash::check($password, $client->admin_password)) {
            $role = 'owner';
        } else {
            $database = $databases->connection($client);
            if ($database->getSchemaBuilder()->hasTable('client_users')) {
                $hasUsernameColumn = $database->getSchemaBuilder()->hasColumn('client_users', 'username');
                $authenticatedUser = $database->table('client_users')
                    ->where('is_active', true)
                    ->where(function ($query) use ($loginInput, $hasUsernameColumn): void {
                        $query->whereRaw('LOWER(email) = ?', [$loginInput]);
                        if ($hasUsernameColumn) {
                            $query->orWhereRaw('LOWER(username) = ?', [$loginInput]);
                        }
                    })
                    ->first(['id', 'password', 'role']);

                if ($authenticatedUser !== null && Hash::check($password, $authenticatedUser->password)) {
                    $role = match ($authenticatedUser->role) {
                        'deo' => 'data_entry_operator',
                        'viewer' => 'staff',
                        default => $authenticatedUser->role,
                    };
                    $database->table('client_users')
                        ->where('id', $authenticatedUser->id)
                        ->update(['last_login_at' => now(), 'updated_at' => now()]);
                } else {
                    $authenticatedUser = null;
                }
            }
        }

        if ($role === null) {
            Log::notice('Client portal login failed.', ['client_id' => $client->id]);

            return back()->withErrors(['login' => 'Invalid credentials.'])->withInput();
        }

        $request->session()->regenerate();
        $request->session()->put('client_portal_auth', [
            'client_id' => $client->id,
            'slug' => $client->slug,
            'client_user_id' => $authenticatedUser?->id,
            'logged_in_at' => now()->toIso8601String(),
        ]);

        if ($authenticatedUser === null) {
            $client->last_login_at = now();
            $client->save();
        }

        Log::info('Client portal login successful.', [
            'client_id' => $client->id,
            'client_user_id' => $authenticatedUser?->id,
            'role' => $role,
        ]);

        return redirect()->route('client.portal.dashboard', ['slug' => $slug]);
    }

    public function dashboard(
        Request $request,
        string $slug,
        ClientPortalWorkspaceController $workspace,
    ): View|RedirectResponse {
        $auth = session('client_portal_auth');
        if (! $auth || $auth['slug'] !== $slug) {
            return redirect()->route('client.portal.login', ['slug' => $slug]);
        }
        $client = Client::find($auth['client_id']);
        if (! $client || $client->status !== 'active') {
            session()->forget('client_portal_auth');

            return redirect()->route('client.portal.login', ['slug' => $slug]);
        }

        return view('portal.dashboard', [
            'client' => $client,
            'portalProfile' => $workspace->portalProfile($request, $client),
        ]);
    }

    public function logout(Request $request, string $slug): RedirectResponse
    {
        $request->session()->forget('client_portal_auth');
        $request->session()->regenerateToken();

        return redirect()->route('client.portal.login', ['slug' => $slug]);
    }

    public function page(Request $request, ClientPortalWorkspaceController $workspace): View|RedirectResponse
    {
        return $workspace->page($request);
    }

    public function storeAccount(Request $request, ClientPortalWorkspaceController $workspace): RedirectResponse
    {
        return $workspace->storeAccount($request);
    }

    public function storeItem(Request $request, ClientPortalWorkspaceController $workspace): RedirectResponse
    {
        return $workspace->storeItem($request);
    }

    public function storeBill(Request $request, ClientPortalWorkspaceController $workspace): RedirectResponse
    {
        return $workspace->storeBill($request);
    }

    public function storeVoucher(Request $request, ClientPortalWorkspaceController $workspace): RedirectResponse
    {
        return $workspace->storeVoucher($request);
    }

    public function updateSettings(Request $request, ClientPortalWorkspaceController $workspace): RedirectResponse
    {
        return $workspace->updateSettings($request);
    }

    public function updateOwnProfile(Request $request, ClientPortalWorkspaceController $workspace): RedirectResponse
    {
        return $workspace->updateOwnProfile($request);
    }

    public function storeClientUser(Request $request, ClientPortalWorkspaceController $workspace): RedirectResponse
    {
        return $workspace->storeClientUser($request);
    }

    public function updateClientUser(Request $request, string $slug, int $user, ClientPortalWorkspaceController $workspace): RedirectResponse
    {
        return $workspace->updateClientUser($request, $user);
    }

    public function updateClientUserStatus(Request $request, string $slug, int $user, ClientPortalWorkspaceController $workspace): RedirectResponse
    {
        return $workspace->updateClientUserStatus($request, $user);
    }

    public function destroyClientUser(Request $request, string $slug, int $user, ClientPortalWorkspaceController $workspace): RedirectResponse
    {
        return $workspace->destroyClientUser($request, $user);
    }

    public function testAiConnection(Request $request, ClientPortalWorkspaceController $workspace): RedirectResponse
    {
        return $workspace->testAiConnection($request);
    }

    public function chat(Request $request, ClientPortalWorkspaceController $workspace): JsonResponse
    {
        return $workspace->chat($request);
    }
}
