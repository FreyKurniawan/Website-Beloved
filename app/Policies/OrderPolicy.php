<?php

namespace App\Policies;

use App\Models\Order;
use App\Models\User;

class OrderPolicy
{
    public function view(User $user, Order $order): bool
    {
        return (int) $order->user_id === (int) $user->id
            || ($user->is_admin ?? false)
            || (($user->role ?? null) === 'admin');
    }

    public function pay(User $user, Order $order): bool
    {
        return (int) $order->user_id === (int) $user->id;
    }

    public function cancel(User $user, Order $order): bool
    {
        return (int) $order->user_id === (int) $user->id && $order->canBeCancelled();
    }

    public function confirmReceived(User $user, Order $order): bool
    {
        return (int) $order->user_id === (int) $user->id && $order->status === 'shipped';
    }
}
