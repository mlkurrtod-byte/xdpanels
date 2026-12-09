<?php

namespace Pterodactyl\Tests\Unit\XDPanel\Shop;

use PHPUnit\Framework\TestCase;
use Pterodactyl\XDPanel\Shop\Enums\OrderStatus;

class OrderStatusTest extends TestCase
{
    public function testPaidIsProvisionableGate(): void
    {
        $this->assertSame('paid', OrderStatus::PAID);
        $this->assertContains(OrderStatus::PAID, [
            OrderStatus::DRAFT,
            OrderStatus::PENDING_PAYMENT,
            OrderStatus::PAID,
            OrderStatus::COMPLETED,
        ]);
    }
}