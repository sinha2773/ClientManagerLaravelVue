<?php

namespace Tests\Feature;

use App\Models\Client;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class ClientCredentialTest extends TestCase
{
    use RefreshDatabase;

    public function test_client_password_is_encrypted_and_never_serialized(): void
    {
        $manager = $this->createUser('account_manager');

        $this->actingAs($manager)->post(route('clients.store'), $this->payload([
            'username' => 'superadmin',
            'password' => 'S3cret!pass',
        ]))->assertRedirect(route('clients.index'));

        $client = Client::sole();
        $raw = DB::table('clients')->value('password');

        $this->assertSame('superadmin', $client->username);
        $this->assertSame('S3cret!pass', $client->password);
        $this->assertNotSame('S3cret!pass', $raw);
        $this->assertArrayNotHasKey('password', $client->toArray());

        $this->actingAs($manager)->get(route('clients.edit', $client))
            ->assertInertia(fn (Assert $page) => $page
                ->where('client.username', 'superadmin')
                ->missing('client.password')
                ->where('hasPassword', true));
    }

    public function test_blank_password_on_update_keeps_the_saved_one(): void
    {
        $manager = $this->createUser('account_manager');
        $client = Client::create($this->payload(['username' => 'admin', 'password' => 'first-pass']));

        $this->actingAs($manager)->put(route('clients.update', $client), $this->payload([
            'username' => 'admin2',
            'password' => '',
        ]))->assertRedirect(route('clients.index'));
        $this->assertSame('admin2', $client->fresh()->username);
        $this->assertSame('first-pass', $client->fresh()->password);

        $this->actingAs($manager)->put(route('clients.update', $client), $this->payload([
            'username' => 'admin2',
            'password' => 'second-pass',
        ]));
        $this->assertSame('second-pass', $client->fresh()->password);
    }

    public function test_managers_and_approvers_can_list_and_reveal_passwords(): void
    {
        $withCredentials = Client::create($this->payload(['username' => 'admin', 'password' => 'top-secret']));
        Client::create($this->payload(['name' => 'No Credentials', 'email' => 'none@example.edu']));

        foreach (['account_manager', 'approver'] as $type) {
            $user = $this->createUser($type);

            $this->actingAs($user)->get(route('client-credentials.index'))
                ->assertInertia(fn (Assert $page) => $page
                    ->component('Clients/SuperAdminPass')
                    ->has('clients', 1)
                    ->where('clients.0.username', 'admin')
                    ->where('clients.0.has_password', true)
                    ->missing('clients.0.password'));

            $this->actingAs($user)->postJson(route('client-credentials.reveal', $withCredentials))
                ->assertOk()
                ->assertJson(['password' => 'top-secret']);
        }

        $this->assertDatabaseHas('activity_logs', [
            'action' => 'viewed_password',
            'subject_id' => $withCredentials->id,
        ]);
    }

    public function test_other_roles_cannot_view_client_credentials(): void
    {
        $this->assertFalse((new User(['is_active' => true]))->forceFill(['user_type' => 'normal_user'])->canViewClientCredentials());

        $inactive = $this->createUser('approver', ['is_active' => false]);
        $this->assertFalse($inactive->canViewClientCredentials());
    }

    private function createUser(string $type, array $attributes = []): User
    {
        return User::factory()->create(['user_type' => $type, ...$attributes]);
    }

    private function payload(array $overrides = []): array
    {
        return [
            'name' => 'Credential School',
            'short_name' => 'CS',
            'email' => 'credentials@example.edu',
            'phone' => '01700000000',
            'status' => 'active',
            'client_type' => 'private',
            ...$overrides,
        ];
    }
}
