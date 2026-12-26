<?php

namespace App\Http\Controllers;

use App\Models\Client;
use App\Models\MarketingPartner;
use App\Support\AcademicYear;
use Illuminate\Http\Request;
use Inertia\Inertia;

class ClientController extends Controller
{
    private const CLIENT_TYPES = ['government', 'non_government', 'mpo_based', 'private', 'other'];

    public function index(Request $request)
    {
        $query = Client::with(['domains', 'hostingServices', 'sslCertificates', 'category']);

        if ($request->filled('search')) {
            $search = $request->input('search');
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
                    ->orWhere('phone', 'like', "%{$search}%")
                    ->orWhere('company', 'like', "%{$search}%")
                    ->orWhere('short_name', 'like', "%{$search}%");
            });
        }

        if ($request->filled('status')) {
            $query->where('status', $request->input('status'));
        }

        if ($request->filled('client_type')) {
            $query->where('client_type', $request->input('client_type'));
        }

        if ($request->filled('client_category_id')) {
            $query->where('client_category_id', $request->input('client_category_id'));
        }

        $clients = $query->latest()
            ->get()
            ->map(function ($client) {
                return [
                    'id' => $client->id,
                    'name' => $client->name,
                    'short_name' => $client->short_name,
                    'email' => $client->email,
                    'phone' => $client->phone,
                    'company' => $client->company,
                    'status' => $client->status,
                    'client_category_id' => $client->client_category_id,
                    'client_type' => $client->client_type,
                    'eims_monthly' => $client->eims_monthly,
                    'category' => $client->category,
                    'domains_count' => $client->domains->count(),
                    'hosting_count' => $client->hostingServices->count(),
                    'ssl_count' => $client->sslCertificates->count(),
                    'created_at' => $client->created_at,
                ];
            });

        return Inertia::render('Clients/Index', [
            'clients' => $clients,
            'filters' => $request->only(['search', 'status', 'client_type', 'client_category_id']),
            'categories' => \App\Models\ClientCategory::where('status', 'active')->get(),
        ]);
    }

    public function create()
    {
        $categories = \App\Models\ClientCategory::where('status', 'active')->get();
        $marketingPartners = MarketingPartner::all();

        return Inertia::render('Clients/Create', [
            'categories' => $categories,
            'marketingPartners' => $marketingPartners,
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'short_name' => 'nullable|string|max:255',
            'email' => 'required|email|max:255',
            'phone' => 'nullable|string|max:20',
            'company' => 'nullable|string|max:255',
            'address' => 'nullable|string|max:1000',
            'status' => 'required|in:active,inactive',
            'client_category_id' => 'nullable|exists:client_categories,id',
            'client_type' => 'required|in:'.implode(',', self::CLIENT_TYPES),
            'marketing_partner_id' => 'nullable|exists:marketing_partners,id',
            'eims_monthly' => 'nullable|numeric|min:0|max:99999999.99',
            'username' => 'nullable|string|max:255',
            'password' => 'nullable|string|max:255',
        ]);

        Client::create($validated);

        return redirect()->route('clients.index')
            ->with('message', 'Client created successfully.');
    }

    public function show(Request $request, Client $client)
    {
        $client->load(['domains', 'sslCertificates', 'hostingServices']);

        $academicYears = AcademicYear::options();
        $academicYear = $request->string('academic_year')->toString();
        $billingType = $request->string('billing_type')->toString();
        $serviceTypes = ['domain', 'hosting', 'ssl_certificate', 'eims_fee', 'manual_invoice'];

        $academicYear = in_array($academicYear, $academicYears, true) ? $academicYear : '';
        $billingType = in_array($billingType, $serviceTypes, true) ? $billingType : '';

        $billingHistory = $client->bills()
            ->when($academicYear, fn ($query) => $query->where('academic_year', $academicYear))
            ->when($billingType, fn ($query) => $query->where('service_type', $billingType))
            ->latest()
            ->paginate(10, ['*'], 'billing_page')
            ->withQueryString();

        return Inertia::render('Clients/Show', [
            'client' => $client,
            'stats' => [
                'total_spent' => $client->getTotalSpent(),
                'active_services' => [
                    'domains' => $client->domains->where('status', 'active')->count(),
                    'ssl_certificates' => $client->sslCertificates->where('status', 'active')->count(),
                    'hosting_services' => $client->hostingServices->where('status', 'active')->count(),
                ],
            ],
            'billingHistory' => $billingHistory,
            'billingFilters' => [
                'academic_year' => $academicYear,
                'billing_type' => $billingType,
            ],
            'academicYears' => $academicYears,
        ]);
    }

    public function edit(Client $client)
    {
        $categories = \App\Models\ClientCategory::where('status', 'active')->get();
        $marketingPartners = MarketingPartner::all();

        return Inertia::render('Clients/Edit', [
            'client' => $client,
            'hasPassword' => $client->hasPassword(),
            'categories' => $categories,
            'marketingPartners' => $marketingPartners,
        ]);
    }

    public function update(Request $request, Client $client)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'short_name' => 'nullable|string|max:255',
            'email' => 'required|email|max:255',
            'phone' => 'nullable|string|max:20',
            'company' => 'nullable|string|max:255',
            'address' => 'nullable|string|max:1000',
            'status' => 'required|in:active,inactive',
            'client_category_id' => 'nullable|exists:client_categories,id',
            'client_type' => 'required|in:'.implode(',', self::CLIENT_TYPES),
            'marketing_partner_id' => 'nullable|exists:marketing_partners,id',
            'eims_monthly' => 'nullable|numeric|min:0|max:99999999.99',
            'username' => 'nullable|string|max:255',
            'password' => 'nullable|string|max:255',
        ]);

        // A blank password keeps the saved one.
        if (blank($validated['password'] ?? null)) {
            unset($validated['password']);
        }

        $client->update($validated);

        return redirect()->route('clients.index')
            ->with('message', 'Client updated successfully.');
    }

    public function destroy(Request $request, Client $client)
    {
        if (! $request->user()->canApproveBills()) {
            abort(403, 'Only approvers can delete a client.');
        }

        $client->delete();

        return redirect()->route('clients.index')
            ->with('message', 'Client deleted successfully.');
    }
}
