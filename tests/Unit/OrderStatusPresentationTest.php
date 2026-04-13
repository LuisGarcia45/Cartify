<?php

namespace Tests\Unit;

use App\Models\Order;
use PHPUnit\Framework\TestCase;

class OrderStatusPresentationTest extends TestCase
{
    public function test_it_exposes_consistent_status_metadata(): void
    {
        $order = new Order(['status' => 'pending']);

        $this->assertSame('Pendiente', $order->status_label);
        $this->assertSame('⏳', $order->status_icon);
        $this->assertSame('⏳ Pendiente', $order->status_display);
        $this->assertSame('bg-[rgba(217,119,6,0.14)] text-amber-700', $order->status_badge_classes);
    }

    public function test_it_falls_back_for_unknown_statuses(): void
    {
        $order = new Order(['status' => 'archived']);

        $this->assertSame('Archived', $order->status_label);
        $this->assertSame('•', $order->status_icon);
        $this->assertSame('• Archived', $order->status_display);
        $this->assertSame('bg-gray-100 text-gray-700', $order->status_badge_classes);
    }
}