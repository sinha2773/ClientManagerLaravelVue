<?php

namespace Tests\Feature;

use App\Models\Client;
use App\Models\Domain;
use App\Models\HostingService;
use App\Models\Provider;
use App\Models\SslCertificate;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ServiceProviderTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    private Domain $domain;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->create(['user_type' => 'account_manager']);
        $client = Client::create([
            'name' => 'Provider School',
            'email' => 'provider@example.edu',
            'status' => 'active',
            'client_type' => 'private',
        ]);
        $this->domain = Domain::create([
            'client_id' => $client->id,
            'name' => 'provider.example.edu',
            'registrar' => 'Registrar',
            'registration_date' => '2025-01-01',
            'expiry_date' => '2026-01-01',
            'auto_renew' => false,
            'status' => 'active',
            'price' => 1000,
            'payment_status' => 'unpaid',
        ]);
    }

    public function test_hosting_and_ssl_without_a_provider_show_an_error_instead_of_crashing(): void
    {
        $this->actingAs($this->user)
            ->post(route('hosting-services.store'), $this->hostingPayload())
            ->assertSessionHasErrors(['provider_id' => 'Please select a provider.']);

        $this->actingAs($this->user)
            ->post(route('ssl-certificates.store'), $this->sslPayload())
            ->assertSessionHasErrors(['provider_id' => 'Please select a provider.']);

        $this->assertDatabaseCount('hosting_services', 0);
        $this->assertDatabaseCount('ssl_certificates', 0);
    }

    public function test_changing_the_provider_updates_the_stored_name(): void
    {
        $first = Provider::create(['name' => 'First Host']);
        $second = Provider::create(['name' => 'Second Host']);

        $this->actingAs($this->user)->post(route('hosting-services.store'), $this->hostingPayload(['provider_id' => $first->id]));
        $this->actingAs($this->user)->post(route('ssl-certificates.store'), $this->sslPayload(['provider_id' => $first->id]));
        $hosting = HostingService::sole();
        $ssl = SslCertificate::sole();
        $this->assertSame('First Host', $hosting->provider);
        $this->assertSame('First Host', $ssl->provider);

        // The edit forms send the old name back alongside the newly chosen provider.
        $this->actingAs($this->user)->put(route('hosting-services.update', $hosting), $this->hostingPayload([
            'provider' => 'First Host',
            'provider_id' => $second->id,
        ]))->assertSessionHasNoErrors();
        $this->actingAs($this->user)->put(route('ssl-certificates.update', $ssl), $this->sslPayload([
            'provider' => 'First Host',
            'provider_id' => $second->id,
        ]))->assertSessionHasNoErrors();

        $this->assertSame('Second Host', $hosting->fresh()->provider);
        $this->assertSame('Second Host', $ssl->fresh()->provider);
    }

    public function test_older_records_with_only_a_provider_name_can_still_be_saved(): void
    {
        $ssl = SslCertificate::create([
            'client_id' => $this->domain->client_id,
            'domain_id' => $this->domain->id,
            'provider' => 'Legacy CA',
            'type' => 'DV',
            'issue_date' => '2025-03-01',
            'expiry_date' => '2026-03-01',
            'price' => 500,
            'payment_status' => 'unpaid',
            'status' => 'active',
            'auto_renew' => false,
        ]);

        $this->actingAs($this->user)->put(route('ssl-certificates.update', $ssl), $this->sslPayload([
            'provider' => 'Legacy CA',
            'price' => 600,
        ]))->assertSessionHasNoErrors();

        $this->assertSame('Legacy CA', $ssl->fresh()->provider);
        $this->assertEquals(600, $ssl->fresh()->price);
    }

    private function hostingPayload(array $overrides = []): array
    {
        return [
            'domain_id' => $this->domain->id,
            'provider' => '',
            'provider_id' => null,
            'package_name' => 'Annual',
            'start_date' => '2025-02-01',
            'price' => 2000,
            'payment_status' => 'unpaid',
            'status' => 'active',
            'username' => 'hosting-user',
            'password' => 'secret',
            ...$overrides,
        ];
    }

    private function sslPayload(array $overrides = []): array
    {
        return [
            'domain_id' => $this->domain->id,
            'provider' => '',
            'provider_id' => null,
            'type' => 'DV',
            'issue_date' => '2025-03-01',
            'price' => 500,
            'payment_status' => 'unpaid',
            'status' => 'active',
            'auto_renew' => false,
            ...$overrides,
        ];
    }
}
