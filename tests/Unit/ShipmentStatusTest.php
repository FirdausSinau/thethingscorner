<?php

namespace Tests\Unit;

use App\Enums\ShipmentStatus;
use PHPUnit\Framework\TestCase;

class ShipmentStatusTest extends TestCase
{
    public function test_shipment_status_has_indonesian_labels(): void
    {
        $this->assertSame('Menunggu pickup', ShipmentStatus::Pending->label());
        $this->assertSame('Dalam perjalanan', ShipmentStatus::InTransit->label());
        $this->assertSame('Diterima', ShipmentStatus::Delivered->label());
        $this->assertSame('Hilang', ShipmentStatus::Lost->label());
        $this->assertSame('Exception pengiriman', ShipmentStatus::Exception->label());
    }

    public function test_pending_can_skip_pickup_and_capture_exceptions(): void
    {
        $this->assertTrue(ShipmentStatus::Pending->canTransitionTo(ShipmentStatus::Pickup));
        $this->assertTrue(ShipmentStatus::Pending->canTransitionTo(ShipmentStatus::InTransit));
        $this->assertTrue(ShipmentStatus::Pending->canTransitionTo(ShipmentStatus::Returned));
        $this->assertTrue(ShipmentStatus::Pending->canTransitionTo(ShipmentStatus::Lost));
        $this->assertTrue(ShipmentStatus::Pending->canTransitionTo(ShipmentStatus::Exception));
    }

    public function test_in_transit_can_be_delivered_returned_lost_or_exception(): void
    {
        $this->assertTrue(ShipmentStatus::InTransit->canTransitionTo(ShipmentStatus::Delivered));
        $this->assertTrue(ShipmentStatus::InTransit->canTransitionTo(ShipmentStatus::Returned));
        $this->assertTrue(ShipmentStatus::InTransit->canTransitionTo(ShipmentStatus::Lost));
        $this->assertTrue(ShipmentStatus::InTransit->canTransitionTo(ShipmentStatus::Exception));
        $this->assertFalse(ShipmentStatus::InTransit->canTransitionTo(ShipmentStatus::Pickup));
    }

    public function test_exception_can_resolve_to_transit_returned_or_lost(): void
    {
        $this->assertTrue(ShipmentStatus::Exception->canTransitionTo(ShipmentStatus::InTransit));
        $this->assertTrue(ShipmentStatus::Exception->canTransitionTo(ShipmentStatus::Returned));
        $this->assertTrue(ShipmentStatus::Exception->canTransitionTo(ShipmentStatus::Lost));
        $this->assertFalse(ShipmentStatus::Exception->canTransitionTo(ShipmentStatus::Delivered));
    }

    public function test_delivered_returned_and_lost_are_final(): void
    {
        $this->assertTrue(ShipmentStatus::Delivered->isFinal());
        $this->assertTrue(ShipmentStatus::Returned->isFinal());
        $this->assertTrue(ShipmentStatus::Lost->isFinal());
        $this->assertTrue(ShipmentStatus::Delivered->isDelivered());
        $this->assertTrue(ShipmentStatus::Returned->isReturned());
        $this->assertTrue(ShipmentStatus::Lost->isLost());
        $this->assertTrue(ShipmentStatus::Exception->isException());
    }
}
