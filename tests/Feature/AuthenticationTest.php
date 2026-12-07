<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use RefreshDatabase;

    private function account(array $overrides = []): User
    {
        return User::create(array_merge([
            'name' => 'Internal User',
            'username' => 'internal'.fake()->unique()->numerify('####'),
            'email' => fake()->unique()->safeEmail(),
            'password' => 'StrongPassword123',
            'role' => 'operational_staff',
            'status' => 'active',
        ], $overrides));
    }

    public function test_vendor_registration_creates_pending_vendor_with_hashed_password(): void
    {
        $this->post('/register/vendor', [
            'company_name' => 'PT Contoh Vendor',
            'username' => 'vendorcontoh',
            'email' => 'vendor@example.test',
            'password' => 'StrongPassword123',
            'password_confirmation' => 'StrongPassword123',
            'role' => 'operation_manager',
            'status' => 'active',
        ])->assertRedirect('/');

        $user = User::where('email', 'vendor@example.test')->firstOrFail();
        $this->assertSame('vendor', $user->role);
        $this->assertSame('pending', $user->status);
        $this->assertSame('PT Contoh Vendor', $user->company_name);
        $this->assertTrue(Hash::check('StrongPassword123', $user->password));
        $this->assertNotSame('StrongPassword123', $user->password);
    }

    public function test_registration_rejects_duplicate_email_and_username_and_invalid_email(): void
    {
        $this->account(['username' => 'alreadyused', 'email' => 'taken@example.test']);
        $data = ['company_name' => 'Vendor', 'username' => 'alreadyused', 'email' => 'taken@example.test', 'password' => 'StrongPassword123', 'password_confirmation' => 'StrongPassword123'];

        $this->from('/register/vendor')->post('/register/vendor', $data)->assertSessionHasErrors(['email', 'username']);
        $data['username'] = 'anotheruser';
        $data['email'] = 'not-an-email';
        $this->from('/register/vendor')->post('/register/vendor', $data)->assertSessionHasErrors('email');
    }

    public function test_login_rejects_wrong_password_unknown_email_and_inactive_statuses(): void
    {
        $this->account(['email' => 'active@example.test']);
        $this->from('/')->post('/login', ['email' => 'active@example.test', 'password' => 'wrong'])->assertSessionHasErrors('email');
        $this->from('/')->post('/login', ['email' => 'missing@example.test', 'password' => 'wrong'])->assertSessionHasErrors('email');

        foreach (['pending', 'inactive', 'suspended'] as $status) {
            $this->account(['username' => $status, 'email' => "$status@example.test", 'status' => $status]);
            $this->from('/')->post('/login', ['email' => "$status@example.test", 'password' => 'StrongPassword123'])->assertSessionHasErrors('email');
        }
    }

    public function test_login_redirects_by_assigned_role_and_wrong_role_dashboard_is_forbidden(): void
    {
        $user = $this->account(['role' => 'operation_manager', 'email' => 'manager@example.test']);
        $this->post('/login', ['email' => $user->email, 'password' => 'StrongPassword123'])->assertRedirect('/manager/dashboard');
        $this->get('/dashboard')->assertRedirect('/manager/dashboard');
        $this->get('/dashboard/vendor')->assertForbidden();
    }

    public function test_vendor_dashboard_requires_authentication_and_logout_ends_session(): void
    {
        $this->get('/dashboard/vendor')->assertRedirect('/');
        $user = $this->account(['role' => 'vendor']);
        $this->actingAs($user)->get('/vendor/dashboard')->assertOk();
        $this->post('/logout')->assertRedirect('/');
        $this->assertGuest();
    }
}
