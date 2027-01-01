<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Session\TokenMismatchException;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class ErrorAndSessionTest extends TestCase
{
    use RefreshDatabase;

    public function test_error_pages_are_eye_clinic_themed(): void
    {
        $this->get('/no-such-page')->assertNotFound()->assertSee('We looked everywhere')->assertSee('Crystal Eye Clinic')->assertSee('Error 404');

        $nurse = User::factory()->create(['role' => 'nurse']);
        $this->actingAs($nurse)->get('/staff')->assertForbidden()->assertSee('referral')->assertSee('Only the clinic owner can do this.');
    }

    public function test_server_errors_and_expiry_have_their_own_pages(): void
    {
        Route::get('/_boom', fn () => abort(500));
        Route::get('/_gone', fn () => abort(410)); // no dedicated page: falls back to the generic 4xx one
        Route::get('/_busy', fn () => abort(429));

        $this->get('/_boom')->assertStatus(500)->assertSee('seeing double');
        $this->get('/_busy')->assertStatus(429)->assertSee('blink first');
        $this->get('/_gone')->assertStatus(410)->assertSee('That did not work')->assertSee('Error 410');
    }

    public function test_an_expired_form_on_the_login_page_returns_to_a_fresh_login_page_with_a_notice(): void
    {
        User::factory()->create();
        Route::middleware('web')->post('/login-expired-probe', fn () => throw new TokenMismatchException);

        // a form from a protected page whose session has ended goes to sign-in, not to a "Page Expired" screen
        $this->post('/login-expired-probe')->assertRedirect(route('login'))->assertSessionHas('notice');
        $this->followingRedirects()->post('/login-expired-probe')->assertOk()->assertSee('session timed out')->assertDontSee('Page Expired');
    }

    public function test_api_callers_get_a_clear_session_expired_code(): void
    {
        Route::middleware('web')->post('/api/_expired-probe', fn () => throw new TokenMismatchException);
        $this->postJson('/api/_expired-probe')->assertStatus(419)->assertJson(['code' => 'session_expired']);
    }

    public function test_login_page_has_forgot_password_and_no_keep_me_signed_in(): void
    {
        User::factory()->create();
        $this->get('/login')->assertOk()->assertSee('Forgot password?')->assertDontSee('Keep me signed in')
            ->assertSee('session-lifetime', false);
        $this->get('/login?expired=1')->assertSee('session timed out');
    }
}
