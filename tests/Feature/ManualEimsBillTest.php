<?php

namespace Tests\Feature;

use App\Models\Bill;
use App\Models\Client;
use App\Models\Domain;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ManualEimsBillTest extends TestCase
{
    use RefreshDatabase;

    private User $manager;

    private Client $client;

    private Domain $domain;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
        $this->manager = User::factory()->create(['user_type' => 'account_manager']);
        $this->client = Client::create([
            'name' => 'Manual School',
            'email' => 'manual@example.edu',
            'status' => 'active',
            'client_type' => 'private',
            'eims_monthly' => 10,
        ]);
        $this->domain = Domain::create([
            'client_id' => $this->client->id,
            'name' => 'manual.example.edu',
            'registrar' => 'Registrar',
            'registration_date' => '2025-01-01',
            'expiry_date' => '2027-01-01',
            'auto_renew' => false,
            'status' => 'active',
            'price' => 1000,
            'payment_status' => 'unpaid',
        ]);
    }

    public function test_manual_eims_bill_requires_an_attachment(): void
    {
        $this->actingAs($this->manager)
            ->post(route('bills.store'), $this->payload())
            ->assertSessionHasErrors('manual_attachment')
            ->assertSessionDoesntHaveErrors(['total_students', 'eims_monthly', 'billing_months']);

        $this->assertDatabaseCount('bills', 0);
    }

    public function test_manual_eims_bill_saves_typed_amount_and_attachment(): void
    {
        $this->actingAs($this->manager)->post(route('bills.store'), $this->payload([
            'total_students' => 50,
            'eims_monthly' => 10,
            'manual_attachment' => UploadedFile::fake()->create('invoice.pdf', 120, 'application/pdf'),
        ]))->assertRedirect();

        $bill = Bill::sole();
        $this->assertTrue($bill->is_manual);
        $this->assertSame('7350.00', $bill->amount);
        $this->assertNull($bill->total_students);
        $this->assertNull($bill->eims_monthly);
        $this->assertSame('invoice.pdf', $bill->manual_attachment_name);
        Storage::disk('local')->assertExists($bill->manual_attachment_path);

        $this->actingAs($this->manager)->get(route('bills.attachment', $bill))->assertOk();
    }

    public function test_editing_keeps_attachment_and_turning_manual_off_removes_it(): void
    {
        $this->actingAs($this->manager)->post(route('bills.store'), $this->payload([
            'manual_attachment' => UploadedFile::fake()->create('invoice.pdf', 120, 'application/pdf'),
        ]));
        $bill = Bill::sole();
        $path = $bill->manual_attachment_path;

        $this->actingAs($this->manager)->patch(route('bills.update', $bill), $this->payload([
            'amount' => 8000,
        ]))->assertSessionHasNoErrors();
        $this->assertSame('8000.00', $bill->fresh()->amount);
        Storage::disk('local')->assertExists($path);

        $this->actingAs($this->manager)->patch(route('bills.update', $bill), $this->payload([
            'is_manual' => false,
            'total_students' => 10,
            'eims_monthly' => 10,
            'billing_months' => ['2026-01'],
        ]))->assertSessionHasNoErrors();

        $this->assertFalse($bill->fresh()->is_manual);
        $this->assertNull($bill->fresh()->manual_attachment_path);
        Storage::disk('local')->assertMissing($path);
    }

    public function test_calculated_eims_bill_still_requires_students_and_months(): void
    {
        $this->actingAs($this->manager)
            ->post(route('bills.store'), $this->payload(['is_manual' => false]))
            ->assertSessionHasErrors(['total_students', 'eims_monthly', 'billing_months']);
    }

    public function test_attachment_must_be_pdf_or_image(): void
    {
        $this->actingAs($this->manager)->post(route('bills.store'), $this->payload([
            'manual_attachment' => UploadedFile::fake()->create('invoice.exe', 10, 'application/octet-stream'),
        ]))->assertSessionHasErrors('manual_attachment');
    }

    private function payload(array $overrides = []): array
    {
        return [
            'client_id' => $this->client->id,
            'service_type' => 'eims_fee',
            'service_id' => $this->domain->id,
            'is_manual' => true,
            'description' => 'EIMS fee (manual)',
            'academic_year' => '2026',
            'amount' => 7350,
            'due_date' => now()->addMonth()->toDateString(),
            ...$overrides,
        ];
    }
}
