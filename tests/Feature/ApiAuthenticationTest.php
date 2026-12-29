<?php

namespace Tests\Feature;

use App\Models\User;
use Filament\Auth\Pages\Login;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Livewire\Livewire;
use Tests\TestCase;

class ApiAuthenticationTest extends TestCase
{
    use RefreshDatabase;

    public function test_only_customers_can_register_and_only_the_current_token_is_revoked(): void
    {
        $password = Str::random(24);
        $login = ['email' => 'new@example.test', 'password' => $password];
        $input = [...$login, 'name' => 'Customer', 'password_confirmation' => $password];

        $this->postJson('/api/register', [...$input, 'role' => 'admin'])->assertUnprocessable()->assertJsonValidationErrors('role');
        $this->postJson('/api/register', [...$input, 'password_confirmation' => 'wrong'])->assertUnprocessable();
        $this->assertDatabaseCount('users', 0);
        $this->postJson('/api/register', $input)->assertCreated()->assertJsonPath('user.role', 'customer')
            ->assertJsonMissingPath('user.password')->assertJsonMissingPath('user.remember_token');
        $this->assertTrue(Hash::check($password, User::sole()->password));
        $this->postJson('/api/register', $input)->assertUnprocessable()->assertJsonValidationErrors('email');

        $this->postJson('/api/login', [...$login, 'password' => 'wrong'])->assertUnauthorized();
        $token = $this->postJson('/api/login', $login)->assertOk()->assertJsonMissingPath('user.password')->json('token');
        $other = $this->postJson('/api/login', $login)->assertOk()->json('token');
        $this->assertGuest('web');
        $this->withToken($token)->getJson('/api/user')->assertOk()->assertJsonPath('role', 'customer')->assertJsonMissingPath('password');
        $this->postJson('/api/logout')->assertOk();
        Auth::forgetGuards();
        $this->getJson('/api/user')->assertUnauthorized();
        $this->withToken($other)->getJson('/api/user')->assertOk();
        $this->travel(9)->hours();
        Auth::forgetGuards();
        $this->getJson('/api/user')->assertUnauthorized();
    }

    public function test_guest_without_accept_header_still_gets_json(): void
    {
        $this->get('/api/user')->assertUnauthorized()->assertJsonStructure(['message']);
        $this->post('/api/offices')->assertUnauthorized();
        $this->postJson('/api/logout')->assertUnauthorized();
    }

    public function test_only_selected_existing_account_can_log_into_filament(): void
    {
        $password = Str::random(25);
        $admin = User::factory()->create(['password' => $password]);
        $hash = $admin->password;
        $other = User::factory()->create();
        $admin->createToken('before');
        $this->artisan('firstoffice:admin')
            ->expectsQuestion('Email akun admin yang sudah ada', $admin->email)
            ->expectsConfirmation("Beri akses admin kepada {$admin->email} dan cabut token API lamanya?", 'yes')
            ->assertSuccessful();
        $this->assertSame('admin', $admin->refresh()->role);
        $this->assertSame($hash, $admin->password);
        $this->assertSame('customer', $other->refresh()->role);
        $this->assertDatabaseCount('personal_access_tokens', 0);

        Livewire::test(Login::class)->fillForm(['email' => $admin->email, 'password' => $password])
            ->call('authenticate')->assertHasNoFormErrors();
        $this->assertAuthenticatedAs($admin, 'web');
        $this->get('/admin')->assertOk();
    }

    public function test_customer_is_rejected_at_filament_login_and_on_panel_routes(): void
    {
        $password = Str::random(25);
        $customer = User::factory()->create(['password' => $password]);
        Livewire::test(Login::class)->fillForm(['email' => $customer->email, 'password' => $password])
            ->call('authenticate')->assertHasFormErrors(['email']);
        $this->assertGuest('web');
        $this->actingAs($customer, 'web')->get('/admin')->assertForbidden();
        $this->get('/admin/office-spaces')->assertForbidden();
    }

    public function test_admin_selection_can_be_cancelled_and_rejects_unknown_accounts(): void
    {
        $user = User::factory()->create();
        $this->artisan('firstoffice:admin')
            ->expectsQuestion('Email akun admin yang sudah ada', 'nobody@example.test')
            ->assertFailed();
        $this->artisan('firstoffice:admin')
            ->expectsQuestion('Email akun admin yang sudah ada', $user->email)
            ->expectsConfirmation("Beri akses admin kepada {$user->email} dan cabut token API lamanya?", 'no')
            ->assertSuccessful();
        $this->assertSame('customer', $user->refresh()->role);
    }
}
