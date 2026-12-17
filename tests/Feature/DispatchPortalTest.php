<?php

namespace Tests\Feature;

use App\Models\DispatchLoad;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DispatchPortalTest extends TestCase
{
    use RefreshDatabase;

    public function test_dispatch_portal_requires_login(): void
    {
        $this->get(route('dispatch.index'))->assertRedirect(route('dispatch.login'));
    }

    public function test_sales_style_rows_import_invoice_number_notes_and_initial_invoice_status(): void
    {
        $importer = app(\App\Services\DispatchImportService::class);
        $result = $importer->importRows([
            ['', 'SN', 'Driver/Trucker', 'Company Name', 'Load No', 'Invoice No', 'Pick up from', 'Delivery to', 'Amount$', 'Remarks', 'Applied for Payment'],
            ['2026-12-18', '1', 'RAVI', 'Test Broker', 'RW-500', 'INV-500', 'Mississauga, ON', 'Brampton, ON', '450.00', 'Payment received', 'Rev Done (12/18/2026)'],
        ]);

        $load = DispatchLoad::where('load_number', 'RW-500')->firstOrFail();
        $this->assertSame(1, $result['added']);
        $this->assertSame('INV-500', $load->invoice_number);
        $this->assertSame('Payment received', $load->notes);
        $this->assertSame('Paid', $load->invoice_status);
        $this->assertTrue($load->applied_for_payment);
    }

    public function test_importer_deduplicates_same_load_number_across_dates_drivers_and_spacing(): void
    {
        $importer = app(\App\Services\DispatchImportService::class);
        $result = $importer->importRows([
            ['Work day', 'SN', 'Driver', 'Company', 'Load No', 'Invoice No', 'Pickup', 'Delivery', 'Amount', 'Remarks'],
            ['2026-12-17', '1', 'RAVI', 'Test Broker', 'RW 500', 'INV-500', 'Toronto, ON', 'Brampton, ON', '450', ''],
            ['2026-12-18', '2', '', 'Test Broker', 'rw500', 'INV-500', 'Toronto, ON', 'Brampton, ON', '450', ''],
        ]);

        $this->assertSame(1, $result['added']);
        $this->assertSame(0, $result['updated']);
        $this->assertSame(1, $result['skipped']);
        $this->assertDatabaseCount('dispatch_loads', 1);
        $this->assertDatabaseHas('dispatch_loads', [
            'load_number' => 'RW 500',
            'driver' => 'RAVI',
            'load_number_key' => 'RW500',
        ]);
        $this->assertDatabaseCount('dispatch_load_duplicate_archives', 1);

        // Uploading the same source row again must update the existing load, not create a second one.
        $reimport = $importer->importRows([
            ['Work day', 'SN', 'Driver', 'Company', 'Load No', 'Invoice No', 'Pickup', 'Delivery', 'Amount', 'Remarks'],
            ['2026-12-17', '1', 'RAVI', 'Test Broker', 'RW 500', 'INV-500', 'Toronto, ON', 'Brampton, ON', '450', ''],
        ]);
        $this->assertSame(0, $reimport['added']);
        $this->assertSame(1, $reimport['updated']);
        $this->assertDatabaseCount('dispatch_loads', 1);
    }

    public function test_manual_load_entry_rejects_an_existing_load_number_even_on_another_day(): void
    {
        $user = User::create(['name' => 'Test Dispatcher', 'email' => 'unique@example.com', 'password' => 'test-password']);
        $this->actingAs($user);
        DispatchLoad::create([
            'work_day' => '2026-12-17', 'company' => 'Test Broker',
            'load_number' => 'RW-UNIQUE-1', 'driver' => 'RAVI',
        ]);

        $this->post(route('dispatch.loads.store'), [
            'work_day' => '2026-12-18', 'company' => 'Another Broker',
            'load_number' => ' rw-unique-1 ', 'driver' => '',
        ])->assertSessionHasErrors('load_number');

        $this->assertDatabaseCount('dispatch_loads', 1);
    }

    public function test_authenticated_user_can_add_and_edit_a_load(): void
    {
        $user = User::create(['name' => 'Test Dispatcher', 'email' => 'dispatch@example.com', 'password' => 'test-password']);
        $this->actingAs($user);

        $this->post(route('dispatch.loads.store'), [
            'work_day' => '2026-12-17', 'sequence' => '1', 'driver' => 'RAVI',
            'company' => 'Test Broker', 'load_number' => 'RW-100', 'status' => 'AT PKUP',
            'pickup' => 'Mississauga, ON', 'delivery' => 'Brampton, ON', 'amount' => '450.00',
        ])->assertRedirect(route('dispatch.index'));

        $load = DispatchLoad::where('load_number', 'RW-100')->firstOrFail();
        $this->assertSame('RAVI', $load->driver);

        $this->put(route('dispatch.loads.update', $load), [
            'work_day' => '2026-12-17', 'sequence' => '1', 'driver' => 'RAVI',
            'company' => 'Test Broker', 'load_number' => 'RW-100', 'status' => 'DELIVERED',
            'pickup' => 'Mississauga, ON', 'delivery' => 'Brampton, ON', 'amount' => '450.00',
        ])->assertRedirect(route('dispatch.index'));

        $this->assertDatabaseHas('dispatch_loads', ['id' => $load->id, 'status' => 'DELIVERED']);
    }
}
