<?php

namespace Tests\Feature;

use App\Models\ApiKey;
use App\Models\PasswordCheck;
use App\Models\PasswordPolicy;
use App\Models\User;
use App\Services\PasswordChecker;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class PasswordGuardTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Http::preventStrayRequests();
    }

    private function fakeBreachApi(string $breachedPassword = 'unused'): void
    {
        $suffix = substr(strtoupper(sha1($breachedPassword)), 5);
        Http::fake(['api.pwnedpasswords.com/*' => Http::response("0000000000000000000000000000000000A:0\r\n{$suffix}:42")]);
    }

    private function check(string $pw): array
    {
        return (new PasswordChecker)->check($pw, PasswordPolicy::current());
    }

    public function test_length_and_character_rules(): void
    {
        $r = $this->check('Ab1!');
        $this->assertFalse($r['compliant']);
        $this->assertContains('At least 8 characters', $r['violations']);

        $this->assertTrue($this->check('Zq7#mK2$vL9x')['compliant']);
        $this->assertFalse($this->check('alllowercase99!')['compliant']); // no uppercase
    }

    public function test_common_and_guessable_passwords_are_flagged(): void
    {
        foreach (['Password1!', 'P@ssw0rd', 'Qwerty123!', 'Welcome2024!', 'aaaaaaaa', 'Abcd1234!'] as $pw) {
            $this->assertTrue($this->check($pw)['common'], $pw);
            $this->assertFalse($this->check($pw)['compliant'], $pw);
        }
        $this->assertFalse($this->check('Zq7#mK2$vL9x')['common']);
    }

    public function test_registration_enforces_policy(): void
    {
        $this->fakeBreachApi();
        $bad = ['name' => 'A', 'email' => 'a@x.test', 'password' => 'weak', 'password_confirmation' => 'weak'];
        $this->post('/register', $bad)->assertSessionHasErrors('password');

        $good = ['name' => 'A', 'email' => 'a@x.test', 'password' => 'Zq7#mK2$vL9x', 'password_confirmation' => 'Zq7#mK2$vL9x'];
        $this->post('/register', $good)->assertRedirect('/dashboard');
        $this->assertDatabaseHas('activity_logs', ['action' => 'register']);
    }

    public function test_saved_checks_never_store_the_password(): void
    {
        $this->fakeBreachApi();
        $u = User::factory()->create();
        $this->actingAs($u)->postJson('/checker', ['password' => 'Zq7#mK2$vL9x'])->assertOk();
        $this->assertDatabaseCount('password_checks', 1);
        $this->assertStringNotContainsString('Zq7#mK2$vL9x', json_encode(PasswordCheck::first()->toArray()));
    }

    public function test_admin_pages_are_admin_only(): void
    {
        $user = User::factory()->create(['role' => 'user']);
        $admin = User::factory()->create(['role' => 'admin']);

        foreach (['/admin/policy', '/admin/users', '/admin/logs', '/admin/reports', '/admin/reports.csv'] as $url) {
            $this->actingAs($user)->get($url)->assertForbidden();
            $this->actingAs($admin)->get($url)->assertOk();
        }
    }

    public function test_dashboard_renders_with_accurate_numbers_for_both_roles(): void
    {
        $this->fakeBreachApi();
        $user = User::factory()->create(['role' => 'user']);
        $admin = User::factory()->create(['role' => 'admin']);
        $this->actingAs($user)->postJson('/checker', ['password' => 'Zq7#mK2$vL9x']); // pass
        $this->actingAs($user)->postJson('/checker', ['password' => 'abc']);           // fail

        $this->actingAs($user)->get('/dashboard')->assertOk()
            ->assertSee('Your personal overview')->assertSee('50%')->assertDontSee('Compliance reports');
        $this->actingAs($admin)->get('/dashboard')->assertOk()
            ->assertSee('Administrator overview')->assertSee('50%')->assertSee('Compliance reports');
    }

    public function test_admin_can_change_policy(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $this->actingAs($admin)->post('/admin/policy', ['min_length' => 12, 'require_upper' => 1])->assertRedirect();
        $this->assertSame(12, PasswordPolicy::current()->min_length);
        $this->assertFalse(PasswordPolicy::current()->require_special);
        $this->assertDatabaseHas('activity_logs', ['action' => 'policy_updated']);
    }

    public function test_breached_password_fails_and_only_a_hash_prefix_is_sent(): void
    {
        $password = 'Zq7#mK2$vL9x';
        $this->fakeBreachApi($password);

        $this->actingAs(User::factory()->create())->postJson('/checker', ['password' => $password])
            ->assertOk()
            ->assertJson(['breached' => true, 'compliant' => false, 'strength' => 'Weak']);

        Http::assertSent(fn ($request) => $request->url() === 'https://api.pwnedpasswords.com/range/'.substr(strtoupper(sha1($password)), 0, 5));
    }

    public function test_registration_rejects_a_breached_password(): void
    {
        $this->fakeBreachApi('Zq7#mK2$vL9x');

        $this->post('/register', ['name' => 'A', 'email' => 'a@x.test', 'password' => 'Zq7#mK2$vL9x', 'password_confirmation' => 'Zq7#mK2$vL9x'])
            ->assertSessionHasErrors('password');

        $this->assertDatabaseCount('users', 0);
    }

    public function test_check_still_works_when_breach_service_is_down(): void
    {
        Http::fake(['api.pwnedpasswords.com/*' => Http::failedConnection()]);

        $this->actingAs(User::factory()->create())->postJson('/checker', ['password' => 'Zq7#mK2$vL9x'])
            ->assertOk()
            ->assertJson(['breached' => null, 'compliant' => true]);
    }

    public function test_live_validation_does_not_call_the_breach_service(): void
    {
        $this->actingAs(User::factory()->create())->postJson('/checker/validate', ['password' => 'Zq7#mK2$vL9x'])
            ->assertOk()
            ->assertJson(['breached' => null]);

        Http::assertNothingSent();
    }

    public function test_user_registers_a_system_whose_key_works_until_revoked(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'user']))
            ->post('/systems', ['name' => 'Enrollment'])
            ->assertSessionHas('newKey');
        $key = session('newKey');

        $this->withToken($key)->getJson('/api/v1/policy')->assertOk();

        $this->delete('/systems/'.ApiKey::sole()->id)->assertRedirect();
        $this->withToken($key)->getJson('/api/v1/policy')->assertUnauthorized();
    }

    public function test_users_cannot_see_revoke_or_reuse_another_users_system(): void
    {
        [$apiKey] = ApiKey::issue('Enrollment', User::factory()->create()->id);
        $apiKey->update(['revoked_at' => now()]);
        [$active] = ApiKey::issue('Library', $apiKey->user_id);
        $this->actingAs(User::factory()->create(['role' => 'user']));

        $this->get('/systems')->assertOk()->assertDontSee('Library');
        $this->delete('/systems/'.$active->id)->assertForbidden();
        $this->post('/systems', ['name' => 'Enrollment'])->assertSessionHasErrors('name');

        $this->assertNull($active->fresh()->revoked_at);
        $this->assertDatabaseCount('api_keys', 2);
    }

    public function test_a_user_is_limited_to_five_active_systems(): void
    {
        $user = User::factory()->create(['role' => 'user']);
        foreach (range(1, 5) as $number) {
            ApiKey::issue("System {$number}", $user->id);
        }

        $this->actingAs($user)->post('/systems', ['name' => 'System 6'])->assertSessionHasErrors('name');

        $this->assertDatabaseCount('api_keys', 5);
    }

    public function test_removing_a_user_disables_their_keys(): void
    {
        $owner = User::factory()->create(['role' => 'user']);
        [, $key] = ApiKey::issue('Enrollment', $owner->id);

        $this->actingAs(User::factory()->create(['role' => 'admin']))->delete('/admin/users/'.$owner->id);

        $this->withToken($key)->getJson('/api/v1/policy')->assertUnauthorized();
    }

    public function test_a_users_policy_applies_only_to_their_own_systems(): void
    {
        $this->fakeBreachApi();
        $owner = User::factory()->create(['role' => 'user']);
        [, $ownerKey] = ApiKey::issue('Enrollment', $owner->id);
        [, $otherKey] = ApiKey::issue('Library', User::factory()->create()->id);

        $this->actingAs($owner)->post('/my-policy', ['min_length' => 20])->assertRedirect();

        $this->withToken($ownerKey)->getJson('/api/v1/policy')->assertJsonPath('data.min_length', 20);
        $this->withToken($ownerKey)->postJson('/api/v1/password/check', ['password' => 'Zq7#mK2$vL9x'])->assertJsonPath('data.compliant', false);
        $this->withToken($otherKey)->getJson('/api/v1/policy')->assertJsonPath('data.min_length', 8);
        $this->assertSame(8, PasswordPolicy::current()->min_length);

        $this->delete('/my-policy')->assertRedirect();
        $this->withToken($ownerKey)->getJson('/api/v1/policy')->assertJsonPath('data.min_length', 8);
    }

    public function test_owner_dashboard_shows_checks_from_their_systems_only(): void
    {
        $this->fakeBreachApi();
        $owner = User::factory()->create(['role' => 'user']);
        [, $ownerKey] = ApiKey::issue('Booking', $owner->id);
        [, $otherKey] = ApiKey::issue('Library', User::factory()->create()->id);
        $this->withToken($ownerKey)->postJson('/api/v1/password/check', ['password' => 'abc', 'user_ref' => 'guest@x.test'])->assertOk();
        $this->withToken($otherKey)->postJson('/api/v1/password/check', ['password' => 'abc', 'user_ref' => 'reader@x.test'])->assertOk();

        $this->actingAs($owner)->get('/dashboard')->assertOk()
            ->assertViewHas('total', 1)
            ->assertSee('Booking (guest@x.test)')
            ->assertDontSee('reader@x.test');
    }

    public function test_first_admin_is_created_only_when_none_exists(): void
    {
        config(['app.admin' => ['email' => 'boss@x.test', 'password' => 'a-long-test-password']]);
        $this->artisan('admin:ensure')->assertSuccessful();
        $this->assertDatabaseHas('users', ['email' => 'boss@x.test', 'role' => 'admin']);

        config(['app.admin.email' => 'second@x.test']);
        $this->artisan('admin:ensure')->assertSuccessful();
        $this->assertDatabaseMissing('users', ['email' => 'second@x.test']);
    }
}
