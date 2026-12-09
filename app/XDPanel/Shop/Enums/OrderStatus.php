<?php

namespace Pterodactyl\XDPanel\Shop\Enums;

final class OrderStatus
{
    public const DRAFT = 'draft';
    public const PENDING_PAYMENT = 'pending_payment';
    public const PAID = 'paid';
    public const PROVISIONING = 'provisioning';
    public const COMPLETED = 'completed';
    public const FAILED = 'failed';
    public const EXPIRED = 'expired';
    public const CANCELLED = 'cancelled';

    public static function terminal(): array
    {
        return [self::COMPLETED, self::FAILED, self::EXPIRED, self::CANCELLED];
    }

    public static function label(string $status): string
    {
        return match ($status) {
            self::DRAFT => 'Draft',
            self::PENDING_PAYMENT => 'Menunggu pembayaran',
            self::PAID => 'Dibayar',
            self::PROVISIONING => 'Membuat server',
            self::COMPLETED => 'Selesai',
            self::FAILED => 'Gagal',
            self::EXPIRED => 'Kedaluwarsa',
            self::CANCELLED => 'Dibatalkan',
            default => $status,
        };
    }
}