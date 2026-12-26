<?php

namespace Tests\Feature;

use App\Models\Bill;
use App\Models\Client;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class ManualInvoiceTest extends TestCase
{
    use RefreshDatabase;

    private User $manager;

    private Client $client;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
        $this->manager = User::factory()->create([
            'user_type' => 'account_manager',
            'designation' => 'Accounts Officer',
        ]);
        $this->client = Client::create([
            'name' => 'Invoice School',
            'email' => 'invoice@example.edu',
            'status' => 'active',
            'client_type' => 'private',
        ]);
    }

    public function test_client_button_opens_the_manual_invoice_form(): void
    {
        $this->actingAs($this->manager)
            ->get(route('bills.create', ['client_id' => $this->client->id, 'service_type' => 'manual_invoice']))
            ->assertInertia(fn (Assert $page) => $page
                ->component('Bills/ManualInvoice')
                ->where('clientId', (string) $this->client->id)
                ->where('invoiceTypes.0.label', 'Bulk SMS Invoice')
                ->where('invoiceTypes.1.label', 'Facebook Ads Invoice'));
    }

    public function test_manual_invoice_saves_without_a_service_or_renewal_period(): void
    {
        $this->createInvoice(['service_id' => 99, 'service_renewal_date' => '2030-01-01']);

        $bill = Bill::sole();
        $this->assertSame('manual_invoice', $bill->service_type);
        $this->assertSame('bulk_sms', $bill->invoice_type);
        $this->assertTrue($bill->is_manual);
        $this->assertNull($bill->service_id);
        $this->assertNull($bill->service_started_date);
        $this->assertNull($bill->service_renewal_date);

        $this->actingAs($this->manager)->get(route('bills.show', $bill))
            ->assertInertia(fn (Assert $page) => $page
                ->where('bill.invoice_type_label', 'Bulk SMS Invoice')
                ->where('bill.creator.designation', 'Accounts Officer'));
    }

    public function test_invoice_type_is_required_and_must_be_known(): void
    {
        foreach (['', 'unknown'] as $type) {
            $this->actingAs($this->manager)
                ->post(route('bills.store'), $this->payload(['invoice_type' => $type]))
                ->assertSessionHasErrors('invoice_type');
        }

        $this->assertDatabaseCount('bills', 0);
    }

    public function test_manual_invoice_can_be_edited_and_keeps_its_attachment(): void
    {
        $this->createInvoice(['manual_attachment' => UploadedFile::fake()->create('sms.pdf', 50, 'application/pdf')]);
        $bill = Bill::sole();

        $this->actingAs($this->manager)->get(route('bills.edit', $bill))
            ->assertInertia(fn (Assert $page) => $page->component('Bills/ManualInvoice')->where('bill.id', $bill->id));

        $this->actingAs($this->manager)->patch(route('bills.update', $bill), $this->payload([
            'invoice_type' => 'facebook_ads',
            'amount' => 4200,
        ]))->assertSessionHasNoErrors();

        $bill->refresh();
        $this->assertSame('facebook_ads', $bill->invoice_type);
        $this->assertSame('4200.00', $bill->amount);
        Storage::disk('local')->assertExists($bill->manual_attachment_path);
    }

    public function test_approver_can_approve_and_then_edit_a_manual_invoice(): void
    {
        $this->createInvoice();
        $bill = Bill::sole();
        $approver = User::factory()->create(['user_type' => 'approver']);

        $this->actingAs($approver)->patch(route('bills.approve', $bill))->assertSessionHasNoErrors();
        $this->assertSame('paid', $bill->fresh()->payment_status);
        $this->assertNull($bill->fresh()->service_renewed_at);

        $this->actingAs($approver)
            ->patch(route('bills.update', $bill), $this->payload(['description' => 'Corrected']))
            ->assertSessionHasNoErrors();
        $this->assertSame('Corrected', $bill->fresh()->description);
    }

    public function test_manual_invoices_can_be_filtered_on_the_client_and_bills_pages(): void
    {
        $this->createInvoice();

        $this->actingAs($this->manager)->get(route('bills.index', ['service_type' => 'manual_invoice']))
            ->assertInertia(fn (Assert $page) => $page->has('bills.data', 1));
        $this->actingAs($this->manager)->get(route('clients.show', [$this->client, 'billing_type' => 'manual_invoice']))
            ->assertInertia(fn (Assert $page) => $page
                ->where('billingFilters.billing_type', 'manual_invoice')
                ->has('billingHistory.data', 1));
    }

    public function test_approver_can_set_a_user_designation(): void
    {
        $approver = User::factory()->create(['user_type' => 'approver']);
        $data = ['name' => 'New User', 'email' => 'new@example.com', 'user_type' => 'account_manager', 'is_active' => true];

        $this->actingAs($approver)->post(route('user-management.store'), [
            ...$data,
            'designation' => 'Accountant',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ])->assertSessionHasNoErrors();
        $user = User::where('email', 'new@example.com')->sole();
        $this->assertSame('Accountant', $user->designation);

        $this->actingAs($approver)
            ->patch(route('user-management.update', $user), [...$data, 'designation' => 'Senior Accountant'])
            ->assertSessionHasNoErrors();
        $this->assertSame('Senior Accountant', $user->fresh()->designation);
    }

    private function createInvoice(array $overrides = []): void
    {
        $this->actingAs($this->manager)
            ->post(route('bills.store'), $this->payload($overrides))
            ->assertSessionHasNoErrors()
            ->assertRedirect();
    }

    private function payload(array $overrides = []): array
    {
        return [
            'client_id' => $this->client->id,
            'service_type' => 'manual_invoice',
            'invoice_type' => 'bulk_sms',
            'description' => '10,000 bulk SMS',
            'academic_year' => '2026',
            'amount' => 3500,
            'due_date' => now()->addMonth()->toDateString(),
            ...$overrides,
        ];
    }
}
