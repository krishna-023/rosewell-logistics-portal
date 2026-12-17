<?php

namespace Tests\Feature;

use App\Support\LoadStatus;
use PHPUnit\Framework\TestCase;

class LoadStatusTest extends TestCase
{
    public function test_status_text_maps_to_the_same_dispatch_groups_as_the_design(): void
    {
        self::assertSame('Needs attention', LoadStatus::group('100$ REVISED'));
        self::assertSame('Delivered', LoadStatus::group('DELIVERED'));
        self::assertSame('At pickup', LoadStatus::group('AT PKUP'));
        self::assertSame('In transit', LoadStatus::group('ETA TO DEL 6PM'));
        self::assertSame('Pending', LoadStatus::group('QUOTED'));
    }
}
