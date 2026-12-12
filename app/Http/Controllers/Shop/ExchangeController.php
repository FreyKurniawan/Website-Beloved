<?php

namespace App\Http\Controllers\Shop;

use App\Http\Controllers\Controller;
use App\Models\ExchangeRequest;
use App\Models\OrderItem;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class ExchangeController extends Controller
{
    public function store(Request $request): RedirectResponse
    {
        $user = $request->user();

        $validated = $request->validate([
            'order_item_id' => ['required', 'integer', 'exists:order_items,id'],
            'desired_size' => ['required', 'string', 'max:10'],
            'reason' => ['required', 'string', 'min:5', 'max:255'],
        ], [
            'order_item_id.required' => 'Item pesanan wajib dipilih.',
            'desired_size.required' => 'Ukuran tujuan penukaran wajib diisi.',
            'reason.required' => 'Alasan penukaran ukuran wajib diisi.',
        ]);

        /** @var OrderItem $orderItem */
        $orderItem = OrderItem::with(['order', 'product.variants'])
            ->where('id', $validated['order_item_id'])
            ->firstOrFail();

        if (! $orderItem->order || (int) $orderItem->order->user_id !== (int) $user->id) {
            abort(403);
        }

        if (! in_array($orderItem->order->status, ['delivered', 'shipped'], true)) {
            return back()->with('error', 'Penukaran ukuran hanya dapat diajukan untuk pesanan yang sudah dikirim atau diterima.');
        }

        $existingPending = ExchangeRequest::where('order_item_id', $orderItem->id)
            ->where('status', 'pending')
            ->exists();

        if ($existingPending) {
            return back()->with('error', 'Sudah ada pengajuan tukar ukuran yang masih menunggu proses untuk item ini.');
        }

        ExchangeRequest::create([
            'order_id' => $orderItem->order_id,
            'order_item_id' => $orderItem->id,
            'user_id' => $user->id,
            'desired_size' => strtoupper(trim($validated['desired_size'])),
            'reason' => $validated['reason'],
            'status' => 'pending',
        ]);

        return back()->with('success', "Pengajuan tukar ukuran ke {$validated['desired_size']} untuk {$orderItem->product_name} berhasil dikirim.");
    }
}
