<?php

namespace App\Http\Controllers;

use App\Models\Client;
use App\Services\ActivityLogger;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class ClientCredentialController extends Controller
{
    public function index(Request $request): Response
    {
        $this->authorizeViewer($request);

        // Passwords are not sent with the page; reveal() returns one at a time.
        $clients = Client::query()
            ->where(fn ($query) => $query->whereNotNull('username')->orWhereNotNull('password'))
            ->orderBy('name')
            ->get()
            ->map(fn (Client $client) => [
                'id' => $client->id,
                'name' => $client->name,
                'short_name' => $client->short_name,
                'email' => $client->email,
                'phone' => $client->phone,
                'username' => $client->username,
                'has_password' => $client->hasPassword(),
            ]);

        return Inertia::render('Clients/SuperAdminPass', [
            'clients' => $clients,
        ]);
    }

    public function reveal(Request $request, Client $client, ActivityLogger $logger): JsonResponse
    {
        $this->authorizeViewer($request);

        $logger->log(
            action: 'viewed_password',
            actor: $request->user(),
            subject: $client,
        );

        return response()->json(['password' => $client->password]);
    }

    private function authorizeViewer(Request $request): void
    {
        if (! $request->user()->canViewClientCredentials()) {
            abort(403, 'Unauthorized to view client passwords.');
        }
    }
}
