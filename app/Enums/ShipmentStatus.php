<?php

namespace App\Enums;

enum ShipmentStatus: string
{
    case Pending = 'PENDING';
    case Pickup = 'PICKUP';
    case InTransit = 'IN_TRANSIT';
    case Delivered = 'DELIVERED';
    case Returned = 'RETURNED';
    case Lost = 'LOST';
    case Exception = 'EXCEPTION';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Menunggu pickup',
            self::Pickup => 'Dijemput kurir',
            self::InTransit => 'Dalam perjalanan',
            self::Delivered => 'Diterima',
            self::Returned => 'Dikembalikan',
            self::Lost => 'Hilang',
            self::Exception => 'Exception pengiriman',
        };
    }

    /**
     * Status yang boleh dituju langsung dari status ini.
     *
     * @return array<int, self>
     */
    public function allowedNext(): array
    {
        return match ($this) {
            self::Pending => [self::Pickup, self::InTransit, self::Returned, self::Lost, self::Exception],
            self::Pickup => [self::InTransit, self::Returned, self::Lost, self::Exception],
            self::InTransit => [self::Delivered, self::Returned, self::Lost, self::Exception],
            self::Exception => [self::InTransit, self::Returned, self::Lost],
            self::Delivered, self::Returned, self::Lost => [],
        };
    }

    public function canTransitionTo(self $to): bool
    {
        return in_array($to, $this->allowedNext(), true);
    }

    public function isFinal(): bool
    {
        return $this->allowedNext() === [];
    }

    public function isDelivered(): bool
    {
        return $this === self::Delivered;
    }

    public function isReturned(): bool
    {
        return $this === self::Returned;
    }

    public function isLost(): bool
    {
        return $this === self::Lost;
    }

    public function isException(): bool
    {
        return $this === self::Exception;
    }
}
