<?php

namespace Tests\Feature;

use App\Models\Item;
use App\Models\PurchaseOrder;
use App\Models\Sale;
use App\Models\User;
use App\Models\Vendor;
use App\Models\Visit;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Smoke sweep: every page and every read endpoint, as every kind of user, on the seeded demo clinic. Nothing may answer 500. */
class EveryPageTest extends TestCase
{
    use RefreshDatabase;

    private function urls(): array
    {
        $visit = Visit::first();
        $sale = Sale::first();
        $item = Item::first();
        $vendor = Vendor::first();
        $po = PurchaseOrder::first();

        $urls = ['/dashboard', '/overview', '/nursing', '/doctor', '/registration', '/schedule', '/patients', '/visits', '/profile', '/staff',
            "/patients/{$visit->patient_id}", "/triage/{$visit->id}", "/consult/{$visit->id}",
            '/inventory', '/inventory/items', '/inventory/daily-stock', '/inventory/profit', '/inventory/movements', '/inventory/sales', '/inventory/sales/new',
            '/inventory/orders', '/inventory/vendors', '/inventory/dispensing', '/inventory/permissions',
            '/api/dashboard', '/api/overview', '/api/doctors', '/api/staff', '/api/patients', '/api/patients?q=a', "/api/patients/{$visit->patient_id}", "/api/patients/{$visit->patient_id}/chart",
            '/api/visits', '/api/visits?date='.today()->toDateString(), "/api/visits/{$visit->id}",
            '/api/inventory/overview', '/api/inventory/items', '/api/inventory/items/lookup?q=a', '/api/inventory/movements', '/api/inventory/daily-stock', '/api/inventory/profit', '/api/inventory/stock-valuation',
            '/api/inventory/vendors', '/api/inventory/purchase-orders', '/api/inventory/receipts', '/api/inventory/sales', '/api/inventory/dispensing', '/api/inventory/permissions',
            '/no-such-page'];
        if ($item) { $urls[] = "/api/inventory/items/{$item->id}"; $urls[] = "/api/inventory/items/{$item->id}/batches"; }
        if ($vendor) { $urls[] = "/api/inventory/vendors/{$vendor->id}"; }
        if ($po) { $urls[] = "/api/inventory/purchase-orders/{$po->id}"; }
        if ($sale) { $urls[] = "/api/inventory/sales/{$sale->id}"; $urls[] = "/inventory/sales/{$sale->id}/receipt"; }
        $urls[] = "/api/inventory/dispensing/{$visit->id}";

        return $urls;
    }

    public function test_no_page_or_read_endpoint_errors_for_any_user(): void
    {
        $this->seed();
        $bad = [];
        foreach (User::where('is_active', true)->get() as $user) {
            foreach ($this->urls() as $url) {
                $r = $this->actingAs($user)->get($url, ['Accept' => str_starts_with($url, '/api') ? 'application/json' : 'text/html']);
                if ($r->getStatusCode() >= 500 || ! in_array($r->getStatusCode(), [200, 302, 403, 404, 422], true)) {
                    $bad[] = "{$user->email} ({$user->role}) GET {$url} -> {$r->getStatusCode()}";
                }
            }
        }
        $this->assertSame([], $bad, implode("\n", $bad));
    }

    public function test_guests_are_sent_to_sign_in_everywhere(): void
    {
        $this->seed();
        foreach (['/dashboard', '/patients', '/inventory/sales/new', '/staff', '/api/dashboard'] as $url) {
            $r = $this->get($url, ['Accept' => 'application/json']);
            $this->assertContains($r->getStatusCode(), [302, 401], $url);
        }
    }
}
