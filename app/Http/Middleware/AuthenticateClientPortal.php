<?php

namespace App\Http\Middleware;

use App\Models\Client;
use App\Services\ClientPortalDatabase;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class AuthenticateClientPortal
{
    public function __construct(
        private ClientPortalDatabase $databases,
    ) {}

    public function handle(Request $request, Closure $next): Response
    {
        $slug = (string) $request->route('slug');
        $auth = $request->session()->get('client_portal_auth');

        if (! is_array($auth) || ($auth['slug'] ?? null) !== $slug || ! isset($auth['client_id'])) {
            return redirect()->route('client.portal.login', ['slug' => $slug]);
        }

        $client = Client::query()
            ->whereKey($auth['client_id'])
            ->where('slug', $slug)
            ->where('status', 'active')
            ->first();

        if (! $client) {
            $request->session()->forget('client_portal_auth');

            return redirect()->route('client.portal.login', ['slug' => $slug]);
        }

        $request->attributes->set('clientPortalClient', $client);
        $clientUserId = $auth['client_user_id'] ?? null;
        $clientPortalRole = 'owner';

        if ($clientUserId !== null) {
            $database = $this->databases->connection($client);
            if (! $database->getSchemaBuilder()->hasTable('client_users')) {
                $request->session()->forget('client_portal_auth');

                return redirect()->route('client.portal.login', ['slug' => $slug]);
            }

            $clientUser = $database->table('client_users')
                ->where('id', $clientUserId)
                ->where('is_active', true)
                ->first(['id', 'role']);

            if ($clientUser === null) {
                $request->session()->forget('client_portal_auth');

                return redirect()->route('client.portal.login', ['slug' => $slug]);
            }

            $clientPortalRole = match ($clientUser->role) {
                'deo' => 'data_entry_operator',
                'viewer' => 'staff',
                default => $clientUser->role,
            };
            $clientUserId = (int) $clientUser->id;
        }

        $request->attributes->set('clientPortalRole', $clientPortalRole);
        $request->attributes->set('clientPortalUserId', $clientUserId);

        return $next($request);
    }
}
