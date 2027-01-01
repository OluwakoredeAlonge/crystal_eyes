<?php

namespace Tests\Feature;

use App\Models\ActivityLog;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OwnerTest extends TestCase
{
    use RefreshDatabase;

    private function owner(): User
    {
        return tap(User::factory()->create(['role' => 'doctor']), fn (User $u) => $u->forceFill(['is_owner' => true, 'owner_slot' => 1])->save());
    }

    private function register(array $over = [])
    {
        return $this->post('/register', $over + ['name' => 'Dr Owner', 'email' => 'owner@clinic.test', 'password' => 'a-long-passphrase', 'password_confirmation' => 'a-long-passphrase']);
    }

    // ---------------------------------------------------------------- registration

    public function test_first_visit_is_the_owner_setup_and_registers_a_single_owner(): void
    {
        $this->get('/login')->assertRedirect('/register');
        $this->get('/register')->assertOk()->assertSee('Create owner account');

        $this->register()->assertRedirect(route('doctor'));
        $owner = User::firstOrFail();
        $this->assertTrue($owner->isOwner());
        $this->assertSame('doctor', $owner->role);
        $this->assertAuthenticatedAs($owner);
        $this->assertTrue($owner->hasPermission('manage_items')); // everything, without ticking anything
    }

    public function test_once_an_owner_exists_register_only_leads_to_login(): void
    {
        $this->register();
        auth()->logout();

        $this->get('/register')->assertRedirect(route('login'));
        $this->register(['name' => 'Someone Else', 'email' => 'intruder@clinic.test'])->assertRedirect(route('login'));
        $this->assertSame(1, User::count());
        $this->get('/login')->assertOk();
    }

    public function test_setup_form_validates_and_the_database_refuses_a_second_owner(): void
    {
        $this->register(['password' => 'short', 'password_confirmation' => 'short'])->assertSessionHasErrors('password');
        $this->assertSame(0, User::count());

        $this->owner();
        $this->expectException(QueryException::class);
        User::factory()->create()->forceFill(['is_owner' => true, 'owner_slot' => 1])->save();
    }

    // ---------------------------------------------------------------- staff management

    public function test_only_the_owner_can_reach_staff_management(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'admin']))->get('/staff')->assertForbidden();
        $this->actingAs(User::factory()->create(['role' => 'doctor']))->getJson('/api/staff')->assertForbidden();
        $this->actingAs(User::factory()->create(['role' => 'nurse']))->postJson('/api/staff', [])->assertForbidden();

        $this->actingAs($this->owner())->get('/staff')->assertOk()->assertSee('Staff');
    }

    public function test_the_owner_adds_staff_who_must_replace_the_temporary_password(): void
    {
        $owner = $this->owner();
        $this->actingAs($owner)->postJson('/api/staff', ['name' => 'Nurse Ada', 'email' => 'ada@clinic.test', 'role' => 'nurse', 'permissions' => ['not_a_permission']])->assertUnprocessable();
        $res = $this->actingAs($owner)->postJson('/api/staff', [
            'name' => 'Nurse Ada', 'email' => 'ada@clinic.test', 'role' => 'nurse', 'title' => 'Triage', 'permissions' => ['view_inventory'],
        ]);
        $res->assertCreated();
        $temp = $res->json('temporaryPassword');
        $this->assertMatchesRegularExpression('/^[A-Za-z0-9]{4}-[A-Za-z0-9]{4}-[A-Za-z0-9]{4}$/', $temp);

        $ada = User::where('email', 'ada@clinic.test')->firstOrFail();
        $this->assertTrue($ada->must_change_password);
        $this->assertSame(['view_inventory'], $ada->permissions);
        $this->assertStringNotContainsString($temp, json_encode(ActivityLog::all()->toArray()));

        auth()->logout();
        $this->post('/login', ['email' => 'ada@clinic.test', 'password' => $temp])->assertRedirect();
        // nothing works until she chooses her own password
        $this->get('/nursing')->assertRedirect(route('password.change'));
        $this->getJson('/api/dashboard')->assertForbidden();
        $this->get('/password/change')->assertOk();

        $this->put('/password/change', ['password' => $temp, 'password_confirmation' => $temp])->assertSessionHasErrors('password'); // not the temporary one
        $this->put('/password/change', ['password' => 'short', 'password_confirmation' => 'short'])->assertSessionHasErrors('password');
        $this->put('/password/change', ['password' => 'my-own-passphrase', 'password_confirmation' => 'my-own-passphrase'])->assertRedirect(route('nursing'));

        $this->assertFalse($ada->fresh()->must_change_password);
        $this->get('/nursing')->assertOk();
        $this->post('/logout');
        $this->post('/login', ['email' => 'ada@clinic.test', 'password' => $temp])->assertSessionHasErrors('email'); // temp password is dead
    }

    public function test_staff_cannot_be_created_with_a_duplicate_email_or_a_bad_role(): void
    {
        $owner = $this->owner();
        $this->actingAs($owner)->postJson('/api/staff', ['name' => 'X', 'email' => $owner->email, 'role' => 'nurse'])->assertUnprocessable()->assertJsonValidationErrors('email');
        $this->actingAs($owner)->postJson('/api/staff', ['name' => 'X', 'email' => 'x@clinic.test', 'role' => 'wizard'])->assertUnprocessable()->assertJsonValidationErrors('role');
    }

    public function test_the_owner_resets_a_password_and_the_old_one_stops_working(): void
    {
        $owner = $this->owner();
        $nurse = User::factory()->create(['role' => 'nurse', 'email' => 'n@clinic.test', 'password' => 'old-password-123']);

        $res = $this->actingAs($owner)->postJson("/api/staff/{$nurse->id}/reset-password")->assertOk();
        $temp = $res->json('temporaryPassword');
        $this->assertTrue($nurse->fresh()->must_change_password);

        auth()->logout();
        $this->post('/login', ['email' => 'n@clinic.test', 'password' => 'old-password-123'])->assertSessionHasErrors('email');
        $this->post('/login', ['email' => 'n@clinic.test', 'password' => $temp])->assertRedirect();
        $this->get('/nursing')->assertRedirect(route('password.change'));
    }

    public function test_the_owner_cannot_reset_their_own_password_this_way(): void
    {
        $owner = $this->owner();
        $this->actingAs($owner)->postJson("/api/staff/{$owner->id}/reset-password")->assertUnprocessable();
    }

    public function test_a_switched_off_account_cannot_sign_in_and_is_signed_out_at_once(): void
    {
        $owner = $this->owner();
        $nurse = User::factory()->create(['role' => 'nurse', 'email' => 'n@clinic.test', 'password' => 'secret-password-1']);
        $this->actingAs($nurse)->get('/nursing')->assertOk();

        $this->actingAs($owner)->patchJson("/api/staff/{$nurse->id}", ['name' => $nurse->name, 'email' => $nurse->email, 'role' => 'nurse', 'is_active' => false])->assertOk();
        $this->assertFalse($nurse->fresh()->is_active);

        $this->actingAs($nurse->fresh())->getJson('/api/dashboard')->assertUnauthorized();
        auth()->logout();
        $this->post('/login', ['email' => 'n@clinic.test', 'password' => 'secret-password-1'])->assertSessionHasErrors('email');

        $this->actingAs($owner)->patchJson("/api/staff/{$nurse->id}", ['name' => $nurse->name, 'email' => $nurse->email, 'role' => 'nurse', 'is_active' => true])->assertOk();
        auth()->logout();
        $this->post('/login', ['email' => 'n@clinic.test', 'password' => 'secret-password-1'])->assertRedirect();
    }

    public function test_the_owner_account_cannot_be_demoted_or_switched_off(): void
    {
        $owner = $this->owner();
        $body = ['name' => $owner->name, 'email' => $owner->email];
        $this->actingAs($owner)->patchJson("/api/staff/{$owner->id}", $body + ['role' => 'nurse'])->assertUnprocessable();
        $this->actingAs($owner)->patchJson("/api/staff/{$owner->id}", $body + ['role' => 'doctor', 'is_active' => false])->assertUnprocessable();
        $this->actingAs($owner)->patchJson("/api/staff/{$owner->id}", $body + ['role' => 'doctor', 'title' => 'Medical Director'])->assertOk();
        $this->assertTrue($owner->fresh()->is_active);
    }

    public function test_the_owner_sets_permissions_when_editing_and_only_the_owner_can_use_the_permission_page(): void
    {
        $owner = $this->owner();
        $nurse = User::factory()->create(['role' => 'nurse']);

        $this->actingAs($owner)->patchJson("/api/staff/{$nurse->id}", ['name' => $nurse->name, 'email' => $nurse->email, 'role' => 'nurse', 'permissions' => ['make_sales']])->assertOk();
        $this->assertSame(['make_sales'], $nurse->fresh()->permissions);

        $this->actingAs($owner)->getJson('/api/inventory/permissions')->assertOk();
        $this->actingAs(User::factory()->create(['role' => 'admin']))->getJson('/api/inventory/permissions')->assertForbidden();
    }

    public function test_the_owner_can_add_products_without_any_ticked_permission(): void
    {
        $this->actingAs($this->owner())->postJson('/api/inventory/items', ['name' => 'Eye pads', 'category' => 'consumable', 'unit' => 'box', 'price' => 1500])->assertCreated();
        $this->assertDatabaseHas('items', ['name' => 'Eye pads']);
    }

    public function test_the_overview_page_is_for_the_owner_only_and_has_a_card_for_every_menu(): void
    {
        $owner = $this->owner();
        $page = $this->actingAs($owner)->get('/overview')->assertOk();
        foreach (['Dashboard', 'Nursing station', 'Consultation room', 'Register / check-in', 'Appointments', 'Patients', 'Visit history', 'Inventory overview', 'New sale', 'Dispensing',
            'Sales history', 'Items &amp; stock', 'Daily stock report', 'Profit &amp; stock value', 'Stock movements', 'Purchase orders', 'Vendors', 'Staff &amp; access', 'Permissions by person'] as $menu) {
            $page->assertSee($menu, false);
        }
        // the sidebar link sits on the owner's pages
        $this->actingAs($owner)->get('/dashboard')->assertSee(route('overview'), false);

        $cards = $this->actingAs($owner)->getJson('/api/overview')->assertOk()->json('cards');
        foreach (['dashboard', 'nursing', 'doctor', 'registration', 'schedule', 'patients', 'visits', 'inv-overview', 'new-sale', 'dispensing', 'sales', 'items', 'daily', 'movements', 'orders', 'vendors', 'staff', 'permissions'] as $k) {
            $this->assertArrayHasKey($k, $cards, $k);
        }

        $nurse = User::factory()->create(['role' => 'nurse']);
        $this->actingAs($nurse)->get('/overview')->assertForbidden();
        $this->actingAs($nurse)->getJson('/api/overview')->assertForbidden();
        $this->actingAs($nurse)->get('/nursing')->assertOk()->assertDontSee(route('overview'), false);
    }
}
