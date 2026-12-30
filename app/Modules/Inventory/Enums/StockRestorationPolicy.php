<?php

namespace App\Modules\Inventory\Enums;

enum StockRestorationPolicy: string
{
    case OnCancel = 'on_cancel';
    case OnRefund = 'on_refund';
    case OnCancelOrRefund = 'on_cancel_or_refund';

    public function label(): string
    {
        return match ($this) {
            self::OnCancel => 'Restore stock on order cancellation',
            self::OnRefund => 'Restore stock on refund',
            self::OnCancelOrRefund => 'Restore on cancel or refund (once)',
        };
    }

    public function restoresOnCancel(): bool
    {
        return $this === self::OnCancel || $this === self::OnCancelOrRefund;
    }

    public function restoresOnRefund(): bool
    {
        return $this === self::OnRefund || $this === self::OnCancelOrRefund;
    }
}
