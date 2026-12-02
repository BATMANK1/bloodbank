<?php

namespace App\Notifications;

/**
 * To admins, daily: which blood type + component pairs are low on stock.
 */
class LowStockSummary extends BloodBankNotification
{
    /**
     * @param  list<string>  $items  e.g. ["O- Red cells: 2", ...], already in "type component: count" form.
     */
    public function __construct(public int $count, public array $items) {}

    protected function messageKey(): string
    {
        return 'notifications.low_stock';
    }

    protected function messageParams(): array
    {
        return ['count' => $this->count, 'items' => implode(', ', array_slice($this->items, 0, 8)).($this->count > 8 ? ', …' : '')];
    }

    protected function url(): ?string
    {
        return route('blood-units.stock');
    }

    protected function icon(): string
    {
        return 'exclamation-diamond';
    }
}
