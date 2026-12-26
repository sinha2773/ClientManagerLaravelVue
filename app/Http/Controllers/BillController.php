<?php

namespace App\Http\Controllers;

use App\Models\Bill;
use App\Models\Client;
use App\Models\Domain;
use App\Models\HostingService;
use App\Models\SslCertificate;
use App\Support\AcademicYear;
use App\Support\InvoiceType;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Inertia\Inertia;

class BillController extends Controller
{
    /**
     * Display a listing of the bills
     */
    public function index(Request $request)
    {
        $user = Auth::user();

        if (! $user->canManageBills()) {
            abort(403, 'Unauthorized to access bills.');
        }

        $query = Bill::with(['client', 'creator', 'approver']);

        // Filter by payment status
        if ($request->filled('payment_status')) {
            $query->where('payment_status', $request->payment_status);
        }

        // Filter by status
        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        // Filter by service type
        if ($request->filled('service_type')) {
            $query->where('service_type', $request->service_type);
        }

        if ($request->filled('academic_year')) {
            $query->where('academic_year', $request->academic_year);
        }

        // Filter by salary adjustment
        if ($request->filled('adjust_with_salary')) {
            $query->where('adjust_with_salary', $request->boolean('adjust_with_salary'));
        }

        // Search by bill number or client name
        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('bill_number', 'like', "%{$search}%")
                    ->orWhere('description', 'like', "%{$search}%")
                    ->orWhereHas('client', function ($clientQuery) use ($search) {
                        $clientQuery->where('name', 'like', "%{$search}%");
                    });
            });
        }

        $bills = $query->orderBy('created_at', 'desc')->paginate(15)->withQueryString();

        return Inertia::render('Bills/Index', [
            'bills' => $bills,
            'filters' => $request->only(['payment_status', 'status', 'service_type', 'academic_year', 'adjust_with_salary', 'search']),
            'academicYears' => AcademicYear::options(),
            'canApprove' => $user->canApproveBills(),
        ]);
    }

    /**
     * Show the form for creating a new bill
     */
    public function create(Request $request)
    {
        $user = Auth::user();

        if (! $user->canManageBills()) {
            abort(403, 'Unauthorized to create bills.');
        }

        if ($request->query('service_type') === 'manual_invoice') {
            return $this->manualInvoiceForm(clientId: $request->query('client_id'));
        }

        $clients = Client::select('id', 'name', 'email', 'client_type', 'eims_monthly')->get();
        $domains = Domain::with('client:id,name,eims_monthly')->select('id', 'name', 'client_id', 'price', 'registration_date', 'expiry_date', 'last_billing_date')->get();
        $hostingServices = HostingService::with(['client', 'domain'])->select('id', 'package_name', 'client_id', 'domain_id', 'price', 'start_date', 'renewal_date', 'last_billing_date')->get();
        $sslCertificates = SslCertificate::with(['client', 'domain'])->select('id', 'type', 'provider', 'client_id', 'domain_id', 'price', 'issue_date', 'expiry_date', 'last_billing_date')->get();

        return Inertia::render('Bills/Create', [
            'clients' => $clients,
            'domains' => $domains,
            'hostingServices' => $hostingServices,
            'sslCertificates' => $sslCertificates,
            'academicYears' => AcademicYear::options(),
            'canEditRenewal' => $user->canApproveBills(),
            'billingPeriods' => $this->billingPeriods(),
            'prefill' => [
                'client_id' => $request->query('client_id'),
                'service_type' => $request->query('service_type'),
                'service_id' => $request->query('service_id'),
            ],
        ]);
    }

    /**
     * Store a newly created bill in storage
     */
    public function store(Request $request)
    {
        $user = Auth::user();

        if (! $user->canManageBills()) {
            abort(403, 'Unauthorized to create bills.');
        }

        $validated = $this->validateBillData($request);

        // Validate that the service exists and belongs to the client (only for renewable services)
        if (! in_array($validated['service_type'], Bill::TYPES_WITHOUT_RENEWAL, true)) {
            $service = $this->validateService($validated['service_type'], $validated['service_id'], $validated['client_id']);
            $validated = $this->normalizeServicePeriod(
                $validated,
                $service,
                $request->user()->canApproveBills(),
            );
        } else {
            $validated['service_started_date'] = null;
            $validated['service_renewal_date'] = null;
        }

        $attachment = $validated['manual_attachment'] ?? null;
        unset($validated['manual_attachment']);

        $bill = Bill::create([
            ...$validated,
            'created_by' => $user->id,
        ]);
        $this->syncManualAttachment($bill, $attachment);

        return redirect()->route('bills.show', $bill)->with('success', 'Bill created successfully.');
    }

    /**
     * Display the specified bill
     */
    public function show(Bill $bill)
    {
        $user = Auth::user();

        if (! $user->canManageBills()) {
            abort(403, 'Unauthorized to view bills.');
        }

        $bill->load(['client', 'creator', 'approver']);

        // Get the related service details
        $service = null;
        if ($bill->service_type === 'eims_fee' && $bill->service_id) {
            $service = Domain::find($bill->service_id);
        } elseif ($bill->service_type !== 'eims_fee') {
            switch ($bill->service_type) {
                case 'domain':
                    $service = Domain::find($bill->service_id);
                    break;
                case 'hosting':
                    $service = HostingService::with('domain')->find($bill->service_id);
                    break;
                case 'ssl_certificate':
                    $service = SslCertificate::with('domain')->find($bill->service_id);
                    break;
            }
        }

        return Inertia::render('Bills/Show', [
            'bill' => $bill,
            'service' => $service,
            'canApprove' => $user->canApproveBills(),
            'canEdit' => $bill->status === 'draft' || $user->canApproveBills(),
        ]);
    }

    /**
     * Show the form for editing the specified bill
     */
    public function edit(Bill $bill)
    {
        $user = Auth::user();

        if (! $user->canManageBills() || ($bill->status !== 'draft' && ! $user->canApproveBills())) {
            abort(403, 'Unauthorized to edit this bill.');
        }

        if ($bill->service_type === 'manual_invoice') {
            return $this->manualInvoiceForm($bill);
        }

        $clients = Client::select('id', 'name', 'email', 'eims_monthly')->get();
        $domains = Domain::with('client:id,name,eims_monthly')->select('id', 'name', 'client_id', 'price', 'registration_date', 'expiry_date', 'last_billing_date')->get();
        $hostingServices = HostingService::with(['client', 'domain'])->select('id', 'package_name', 'client_id', 'domain_id', 'price', 'start_date', 'renewal_date', 'last_billing_date')->get();
        $sslCertificates = SslCertificate::with(['client', 'domain'])->select('id', 'type', 'provider', 'client_id', 'domain_id', 'price', 'issue_date', 'expiry_date', 'last_billing_date')->get();

        return Inertia::render('Bills/Edit', [
            'bill' => $bill,
            'clients' => $clients,
            'domains' => $domains,
            'hostingServices' => $hostingServices,
            'sslCertificates' => $sslCertificates,
            'academicYears' => AcademicYear::options(),
            'canEditRenewal' => $user->canApproveBills(),
            'billingPeriods' => $this->billingPeriods($bill->id),
            'isApproved' => $bill->status !== 'draft',
        ]);
    }

    /**
     * Update the specified bill in storage
     */
    public function update(Request $request, Bill $bill)
    {
        $user = Auth::user();

        if (! $user->canManageBills() || ($bill->status !== 'draft' && ! $user->canApproveBills())) {
            abort(403, 'Unauthorized to edit this bill.');
        }

        $validated = $this->validateBillData($request, $bill);

        // Validate that the service exists and belongs to the client (only for renewable services)
        if (! in_array($validated['service_type'], Bill::TYPES_WITHOUT_RENEWAL, true)) {
            $service = $this->validateService($validated['service_type'], $validated['service_id'], $validated['client_id']);
            $sameService = $bill->service_type === $validated['service_type']
                && $bill->service_id === (int) $validated['service_id'];
            $keepExistingStart = $sameService && $bill->service_started_date;
            $validated = $this->normalizeServicePeriod(
                $validated,
                $service,
                $request->user()->canApproveBills(),
                $keepExistingStart ? $bill->service_started_date : null,
                $sameService ? $bill->service_renewal_date : null,
                $bill->id,
            );
        } else {
            $validated['service_started_date'] = null;
            $validated['service_renewal_date'] = null;
        }

        $attachment = $validated['manual_attachment'] ?? null;
        unset($validated['manual_attachment']);

        DB::transaction(function () use ($bill, $validated): void {
            $oldRenewal = $bill->service_renewal_date?->toDateString();
            $wasFullyPaid = $bill->payment_status === 'paid';
            $bill->update($validated);
            if ($wasFullyPaid) {
                $bill->update(['paid_amount' => $bill->amount]);
            }
            if ($bill->service_renewed_at && $oldRenewal !== $bill->service_renewal_date?->toDateString()) {
                $this->syncRenewedService($bill, $oldRenewal);
            }
        });
        $this->syncManualAttachment($bill, $attachment);

        return redirect()->route('bills.show', $bill)->with('success', 'Bill updated successfully.');
    }

    /**
     * Remove the specified bill from storage
     */
    public function destroy(Bill $bill)
    {
        $user = Auth::user();

        if (! $user->canApproveBills()) {
            abort(403, 'Unauthorized to delete this bill.');
        }

        DB::transaction(function () use ($bill): void {
            $oldRenewal = $bill->service_renewal_date?->toDateString();
            $wasRenewed = (bool) $bill->service_renewed_at;
            $bill->delete();
            if ($wasRenewed) {
                $this->syncRenewedService($bill, $oldRenewal);
            }
        });
        if ($bill->manual_attachment_path) {
            Storage::disk('local')->delete($bill->manual_attachment_path);
        }

        return redirect()->route('bills.index')->with('success', 'Bill deleted successfully.');
    }

    /**
     * Approve a bill
     */
    public function approve(Request $request, Bill $bill)
    {
        $user = Auth::user();

        if (! $user->canApproveBills()) {
            abort(403, 'Unauthorized to approve bills.');
        }

        if ($bill->status !== 'draft') {
            return back()->with('error', 'Only draft bills can be approved.');
        }

        DB::transaction(function () use ($bill, $user): void {
            $bill->update([
                'status' => 'sent',
                'approved_by' => $user->id,
                'approved_at' => now(),
                'paid_amount' => $bill->amount,
                'payment_status' => 'paid',
                'paid_date' => now(),
            ]);

            $bill->renewService();
        });

        return back()->with('success', 'Bill approved and marked as paid successfully.');
    }

    /**
     * Update payment status
     */
    public function updatePayment(Request $request, Bill $bill)
    {
        $user = Auth::user();

        if (! $user->canManageBills()) {
            abort(403, 'Unauthorized to update payment status.');
        }

        $validated = $request->validate([
            'paid_amount' => 'required|numeric|min:0|max:'.$bill->amount,
            'notes' => 'nullable|string|max:1000',
        ]);

        $bill->update([
            'paid_amount' => $validated['paid_amount'],
            'notes' => $validated['notes'] ?? $bill->notes,
        ]);

        $bill->updatePaymentStatus();

        return back()->with('success', 'Payment status updated successfully.');
    }

    /**
     * Download a manual bill's attached invoice
     */
    public function downloadAttachment(Bill $bill)
    {
        if (! Auth::user()->canManageBills()) {
            abort(403, 'Unauthorized to view bill attachments.');
        }

        if (! $bill->manual_attachment_path || ! Storage::disk('local')->exists($bill->manual_attachment_path)) {
            abort(404);
        }

        return Storage::disk('local')->response($bill->manual_attachment_path, $bill->manual_attachment_name);
    }

    public function fetchStudentSummary(Request $request)
    {
        $user = Auth::user();

        if (! $user->canManageBills()) {
            abort(403, 'Unauthorized to fetch student summaries.');
        }

        $validated = $request->validate([
            'client_id' => 'required|exists:clients,id',
            'domain_id' => 'required|exists:domains,id',
            'year' => 'required|digits:4',
        ]);

        $domain = Domain::where('id', $validated['domain_id'])
            ->where('client_id', $validated['client_id'])
            ->firstOrFail();

        $baseUrl = $this->buildStudentManagementBaseUrl($domain->name);
        $apiToken = config('services.client_management.api_token');

        if (blank($apiToken)) {
            Log::warning('Student summary fetch blocked: missing client management API token.', [
                'domain_id' => $domain->id,
                'domain' => $domain->name,
                'year' => $validated['year'],
            ]);

            return response()->json([
                'message' => 'Client management API token is not configured on this server.',
            ], 422);
        }

        try {
            $response = Http::timeout(20)
                ->acceptJson()
                ->withHeader('X-Requested-With', 'XMLHttpRequest')
                ->withUserAgent('ClientManager/1.0 (+https://clientmanager.codegaon.com)')
                ->withOptions([
                    'curl' => [
                        CURLOPT_IPRESOLVE => CURL_IPRESOLVE_V4,
                    ],
                ])
                ->get($baseUrl.'/api/ClntManApi.php', [
                    'action' => 'getTotalStudent',
                    'api_token' => $apiToken,
                    'year' => $validated['year'],
                ]);
        } catch (\Throwable $exception) {
            Log::warning('Student summary fetch failed: EIMS request exception.', [
                'domain_id' => $domain->id,
                'domain' => $domain->name,
                'url' => $baseUrl.'/api/ClntManApi.php',
                'year' => $validated['year'],
                'error' => $exception->getMessage(),
            ]);

            return response()->json([
                'message' => 'Unable to connect to the selected EIMS domain.',
            ], 422);
        }

        if (! $response->successful()) {
            Log::warning('Student summary fetch failed: EIMS returned an HTTP error.', [
                'domain_id' => $domain->id,
                'domain' => $domain->name,
                'url' => $baseUrl.'/api/ClntManApi.php',
                'year' => $validated['year'],
                'status' => $response->status(),
                'body' => str($response->body())->limit(500)->toString(),
            ]);

            return response()->json([
                'message' => 'Unable to fetch student summary from the selected domain.',
            ], 422);
        }

        $payload = $response->json();

        if (($payload['code'] ?? null) !== 200 || (int) ($payload['status'] ?? 0) !== 1) {
            Log::warning('Student summary fetch failed: EIMS returned an application error.', [
                'domain_id' => $domain->id,
                'domain' => $domain->name,
                'url' => $baseUrl.'/api/ClntManApi.php',
                'year' => $validated['year'],
                'code' => $payload['code'] ?? null,
                'status' => $payload['status'] ?? null,
                'message' => $payload['message'] ?? null,
            ]);

            return response()->json([
                'message' => $payload['message'] ?? 'Student summary request failed.',
            ], 422);
        }

        return response()->json([
            'year' => data_get($payload, 'data.year', $validated['year']),
            'grand_totals' => data_get($payload, 'data.grand_totals', []),
            'summary' => data_get($payload, 'data.summary', []),
            'message' => $payload['message'] ?? 'Student summary fetched successfully.',
        ]);
    }

    /**
     * Validate that the service exists and belongs to the client
     */
    private function validateService(string $serviceType, int $serviceId, int $clientId): Model
    {
        switch ($serviceType) {
            case 'domain':
                $service = Domain::where('id', $serviceId)->where('client_id', $clientId)->first();
                break;
            case 'hosting':
                $service = HostingService::where('id', $serviceId)->where('client_id', $clientId)->first();
                break;
            case 'ssl_certificate':
                $service = SslCertificate::whereHas('domain', function ($query) use ($clientId) {
                    $query->where('client_id', $clientId);
                })->where('id', $serviceId)->first();
                break;
            default:
                throw new \InvalidArgumentException('Invalid service type.');
        }

        if (! $service) {
            abort(422, 'The selected service does not exist or does not belong to the specified client.');
        }

        return $service;
    }

    /**
     * Common validation rules for bill data
     */
    private function validateBillData(Request $request, ?Bill $bill = null): array
    {
        $rules = [
            'client_id' => 'required|exists:clients,id',
            'service_type' => 'required|in:domain,hosting,ssl_certificate,eims_fee,manual_invoice',
            'description' => 'required|string|max:255',
            'academic_year' => ['required', Rule::in(AcademicYear::options())],
            'amount' => 'required|numeric|min:0',
            'due_date' => $bill ? 'required|date' : 'required|date|after_or_equal:today',
            'notes' => 'nullable|string|max:1000',
            'manual_invoice' => 'nullable|string|max:255',
            'adjust_with_salary' => 'boolean',
        ];

        if ($request->service_type === 'manual_invoice') {
            // One-off invoice such as bulk SMS or ads: no service and no renewal period.
            $rules['service_id'] = 'nullable';
            $rules['invoice_type'] = ['required', Rule::in(array_keys(InvoiceType::LABELS))];
            $rules['manual_attachment'] = 'nullable|file|mimes:pdf,jpg,jpeg,png|max:5120';
        } elseif ($request->service_type !== 'eims_fee') {
            $rules['service_id'] = 'required|integer';
            $rules['service_started_date'] = 'nullable|date';
            $rules['service_renewal_date'] = $request->user()->canApproveBills()
                ? 'required|date'
                : 'nullable|date';
        } elseif ($request->boolean('is_manual')) {
            // Manual EIMS bill: the amount is typed in and backed by an attached invoice.
            $rules['service_id'] = 'required|integer|exists:domains,id';
            $rules['is_manual'] = 'boolean';
            $rules['manual_attachment'] = [
                Rule::requiredIf(! $bill?->manual_attachment_path),
                'nullable',
                'file',
                'mimes:pdf,jpg,jpeg,png',
                'max:5120',
            ];
            $rules['billing_months'] = 'nullable|array';
            $rules['billing_months.*'] = 'required|string|date_format:Y-m';
        } else {
            $rules['service_id'] = 'required|integer|exists:domains,id';
            $rules['total_students'] = 'required|integer|min:1';
            $rules['eims_monthly'] = 'required|numeric|min:0|max:99999999.99';
            $rules['discount'] = 'nullable|numeric|min:0|max:99999999.99';
            $rules['billing_months'] = 'required|array|min:1';
            $rules['billing_months.*'] = 'required|string|date_format:Y-m';
            $rules['student_summary_year'] = 'nullable|digits:4';
            $rules['student_grand_totals'] = 'nullable|array';
            $rules['student_summary'] = 'nullable|array';
        }

        if ($bill && $bill->status !== 'draft') {
            foreach (['client_id', 'service_type', 'service_id'] as $field) {
                $rules[$field] = array_merge(explode('|', $rules[$field]), [Rule::in([$bill->{$field}])]);
            }
        }

        $validated = $request->validate($rules);

        $isManualInvoice = $validated['service_type'] === 'manual_invoice';
        $validated['is_manual'] = $isManualInvoice
            || ($validated['service_type'] === 'eims_fee' && $request->boolean('is_manual'));
        $validated['invoice_type'] = $isManualInvoice ? $validated['invoice_type'] : null;
        if ($isManualInvoice) {
            $validated['service_id'] = null;
        }

        if (($validated['service_type'] ?? null) === 'eims_fee') {
            $this->validateService('domain', (int) $validated['service_id'], (int) $validated['client_id']);
            $validated['discount'] = $validated['discount'] ?? 0;
        }

        if ($validated['is_manual']) {
            // Clear calculation inputs so a manual bill never shows stale numbers.
            $validated = [
                ...$validated,
                'total_students' => null,
                'eims_monthly' => null,
                'discount' => 0,
                'billing_months' => $validated['billing_months'] ?? [],
                'student_summary_year' => null,
                'student_grand_totals' => null,
                'student_summary' => null,
            ];
        }

        return $validated;
    }

    /**
     * Create or edit form for one-off invoices that have no service behind them
     */
    private function manualInvoiceForm(?Bill $bill = null, ?string $clientId = null)
    {
        return Inertia::render('Bills/ManualInvoice', [
            'bill' => $bill,
            'clients' => Client::select('id', 'name', 'short_name')->orderBy('name')->get(),
            'invoiceTypes' => InvoiceType::options(),
            'academicYears' => AcademicYear::options(),
            'clientId' => $clientId,
            'isApproved' => $bill !== null && $bill->status !== 'draft',
        ]);
    }

    private function billingPeriods(?int $excludeBillId = null): array
    {
        return Bill::query()
            ->where('status', '!=', 'cancelled')
            ->when($excludeBillId, fn ($query) => $query->where('id', '!=', $excludeBillId))
            ->whereNotNull('service_renewal_date')
            ->selectRaw('client_id, service_type, service_id, MAX(service_renewal_date) as renewal_date')
            ->groupBy('client_id', 'service_type', 'service_id')
            ->get()
            ->mapWithKeys(fn ($bill) => [
                "{$bill->client_id}:{$bill->service_type}:{$bill->service_id}" => substr($bill->renewal_date, 0, 10),
            ])->all();
    }

    private function normalizeServicePeriod(
        array $validated,
        Model $service,
        bool $canEditRenewal,
        ?Carbon $existingStart = null,
        ?Carbon $existingRenewal = null,
        ?int $excludeBillId = null,
    ): array {
        $previousRenewal = Bill::query()
            ->where('status', '!=', 'cancelled')
            ->where('client_id', $validated['client_id'])
            ->where('service_type', $validated['service_type'])
            ->where('service_id', $service->id)
            ->when($excludeBillId, fn ($query) => $query->where('id', '!=', $excludeBillId))
            ->max('service_renewal_date');
        $approverStart = $canEditRenewal && ! empty($validated['service_started_date'])
            ? Carbon::parse($validated['service_started_date'])
            : null;
        $startedDate = $approverStart
            ?? $existingStart
            ?? ($previousRenewal ? Carbon::parse($previousRenewal) : null)
            ?? (! empty($validated['service_started_date']) ? Carbon::parse($validated['service_started_date']) : null);

        if (! $startedDate) {
            throw \Illuminate\Validation\ValidationException::withMessages([
                'service_started_date' => 'Enter the start date for the first bill for this service.',
            ]);
        }
        $renewalDate = $canEditRenewal
            ? Carbon::parse($validated['service_renewal_date'])
            : ($existingRenewal?->copy() ?? $startedDate?->copy()->addYearNoOverflow());

        if (! $startedDate || $renewalDate->lte($startedDate)) {
            throw \Illuminate\Validation\ValidationException::withMessages([
                'service_renewal_date' => 'The renewal date must be after the service started date.',
            ]);
        }

        $validated['service_started_date'] = $startedDate->toDateString();
        $validated['service_renewal_date'] = $renewalDate->toDateString();

        return $validated;
    }

    private function syncRenewedService(Bill $bill, ?string $oldRenewal): void
    {
        $service = match ($bill->service_type) {
            'domain' => Domain::query()->lockForUpdate()->find($bill->service_id),
            'hosting' => HostingService::query()->lockForUpdate()->find($bill->service_id),
            'ssl_certificate' => SslCertificate::query()->lockForUpdate()->find($bill->service_id),
            default => null,
        };
        if (! $service) {
            return;
        }

        $field = $bill->service_type === 'hosting' ? 'renewal_date' : 'expiry_date';
        // Preserve a later renewal or a manual service override.
        if ($service->{$field}?->toDateString() !== $oldRenewal) {
            return;
        }

        $latest = Bill::query()
            ->where('service_type', $bill->service_type)
            ->where('service_id', $bill->service_id)
            ->whereNotNull('service_renewed_at')
            ->max('service_renewal_date');
        $newDate = $latest ? Carbon::parse($latest) : $bill->service_started_date;
        if ($newDate) {
            $service->update([$field => $newDate, 'last_billing_date' => $latest ? $newDate : null]);
        }
    }

    /**
     * Store a new manual invoice, or remove the old one once the bill is no longer manual.
     */
    private function syncManualAttachment(Bill $bill, ?UploadedFile $file): void
    {
        $oldPath = $bill->manual_attachment_path;

        if ($bill->is_manual && $file) {
            $bill->update([
                'manual_attachment_path' => $file->store('bill-attachments', 'local'),
                'manual_attachment_name' => $file->getClientOriginalName(),
            ]);
        } elseif (! $bill->is_manual && $oldPath) {
            $bill->update(['manual_attachment_path' => null, 'manual_attachment_name' => null]);
        } else {
            return;
        }

        if ($oldPath) {
            Storage::disk('local')->delete($oldPath);
        }
    }

    private function buildStudentManagementBaseUrl(string $domainName): string
    {
        $domainName = trim($domainName);
        $hasScheme = preg_match('/^https?:\/\//i', $domainName);
        $localHosts = ['localhost', '127.0.0.1', '0.0.0.0'];
        $rawHost = strtolower(parse_url($hasScheme ? $domainName : 'http://'.$domainName, PHP_URL_HOST) ?? '');
        $scheme = in_array($rawHost, $localHosts, true) ? 'http://' : 'https://';
        $baseUrl = $hasScheme ? $domainName : $scheme.$domainName;
        $parts = parse_url($baseUrl);

        if (! $parts || empty($parts['host'])) {
            abort(422, 'The selected domain is not a valid URL host.');
        }

        $host = strtolower($parts['host']);
        if (in_array($host, $localHosts, true) && ! app()->environment(['local', 'development', 'testing'])) {
            abort(422, 'Local domains cannot be used for student summary fetching.');
        }

        return rtrim(($parts['scheme'] ?? 'https').'://'.$parts['host'].(isset($parts['port']) ? ':'.$parts['port'] : ''), '/');
    }
}
