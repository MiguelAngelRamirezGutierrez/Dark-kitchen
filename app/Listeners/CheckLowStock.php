<?php

namespace App\Listeners;

use App\Events\SaleRegistered;
use App\Models\User;
use App\Notifications\LowStockNotification;
use Illuminate\Support\Facades\Notification;

/**
 * Regla automática: cuando una venta deja un producto en stock bajo, avisar a quienes compran.
 * Laravel conecta este listener con el evento automáticamente por el tipo del parámetro de handle().
 */
class CheckLowStock
{
    public function handle(SaleRegistered $event): void
    {
        $threshold = config('erp.low_stock_threshold');
        $event->sale->loadMissing('details.product');

        foreach ($event->sale->details as $detail) {
            $product = $detail->product?->fresh();
            if (! $product) {
                continue;
            }

            $before = $product->stock + $detail->quantity;

            // Solo se alerta cuando el producto CRUZA el umbral (evita repetir la alerta en cada venta)
            if ($before > $threshold && $product->stock <= $threshold) {
                Notification::send($this->recipients(), new LowStockNotification($product));
            }
        }
    }

    // Usuarios activos que pueden crear compras (por rol o por permiso directo), y el usuario que hace la venta para ver la alerta
    private function recipients()
    {
        $users = User::permission('crear-compras')->where('active', true)->get();

        if (auth()->check() && ! $users->contains('id', auth()->id())) {
            $users->push(auth()->user());
        }

        return $users;
    }
}
