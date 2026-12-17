<?php

namespace Tests\Feature;

use App\Models\DispatchLoad;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class QuoteRequestTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_quote_request_creates_quote_and_quoted_dispatch_load(): void
    {
        Mail::fake();

        $this->post(route('quote.store'), [
            'contact_name' => 'Test Shipper', 'company_name' => 'Test Company',
            'email' => 'shipper@example.com', 'phone' => '9050000000',
            'service' => 'FTL tri-axle', 'pickup_city' => 'Mississauga',
            'delivery_city' => 'Brampton', 'pickup_date' => now()->addDay()->toDateString(),
            'freight_details' => 'Two pallets',
        ])->assertRedirect(route('quote.create'));

        $this->assertDatabaseHas('quote_requests', ['email' => 'shipper@example.com']);
        $this->assertDatabaseHas('dispatch_loads', [
            'company' => 'Test Company', 'status' => 'QUOTED', 'pickup' => 'Mississauga', 'delivery' => 'Brampton',
        ]);
    }
}
