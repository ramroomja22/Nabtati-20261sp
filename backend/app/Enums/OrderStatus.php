<?php

namespace App\Enums;

enum OrderStatus: string
{
    case PendingConfirmation = 'pending_confirmation';
    case Confirmed = 'confirmed';
    case Preparing = 'preparing';
    case OutForDelivery = 'out_for_delivery';
    case ReadyForPickup = 'ready_for_pickup';
    case Completed = 'completed';
    case Cancelled = 'cancelled';
    case Rejected = 'rejected';

    public function label(): string
    {
        return match ($this) {
            self::PendingConfirmation => 'بانتظار التأكيد',
            self::Confirmed => 'مؤكد',
            self::Preparing => 'قيد التجهيز',
            self::OutForDelivery => 'في الطريق إليك',
            self::ReadyForPickup => 'جاهز للاستلام',
            self::Completed => 'مكتمل',
            self::Cancelled => 'ملغى',
            self::Rejected => 'مرفوض',
        };
    }

    public function nextSteps(ReceiveType $receiveType): array
    {
        return match ($this) {
            self::Confirmed => [self::Preparing],
            self::Preparing => [$receiveType === ReceiveType::Delivery ? self::OutForDelivery : self::ReadyForPickup],
            self::OutForDelivery, self::ReadyForPickup => [self::Completed],
            default => [],
        };
    }

    public function isCancellableByManager(): bool
    {
        return in_array($this, [self::Confirmed, self::Preparing, self::ReadyForPickup], true);
    }

    public function hasDeductedStock(): bool
    {
        return in_array($this, [self::Confirmed, self::Preparing, self::OutForDelivery, self::ReadyForPickup, self::Completed], true);
    }
}
