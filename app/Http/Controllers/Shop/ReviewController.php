<?php

namespace App\Http\Controllers\Shop;

use App\Http\Controllers\Controller;
use App\Models\OrderItem;
use App\Models\Review;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class ReviewController extends Controller
{
    public function store(Request $request): RedirectResponse
    {
        $user = $request->user();

        $validated = $request->validate([
            'order_item_id' => ['required', 'integer', 'exists:order_items,id'],
            'rating' => ['required', 'integer', 'min:1', 'max:5'],
            'fit' => ['nullable', Rule::in(['small', 'true', 'large'])],
            'highlights' => ['nullable', 'array'],
            'highlights.*' => ['string', 'max:80'],
            'body' => ['required', 'string', 'min:5', 'max:2000'],
            'photo' => ['nullable', 'image', 'max:2048'],
        ], [
            'order_item_id.required' => 'Item pesanan wajib dipilih.',
            'rating.required' => 'Rating bintang wajib diisi.',
            'body.required' => 'Isi ulasan wajib ditulis.',
        ]);

        /** @var OrderItem $orderItem */
        $orderItem = OrderItem::with(['order', 'review'])
            ->where('id', $validated['order_item_id'])
            ->firstOrFail();

        if (! $orderItem->order || (int) $orderItem->order->user_id !== (int) $user->id) {
            abort(403);
        }

        if ($orderItem->order->status !== 'delivered') {
            return back()->with('error', 'Ulasan hanya dapat diberikan setelah pesanan berstatus Diterima (Selesai).');
        }

        if ($orderItem->review || Review::where('order_item_id', $orderItem->id)->exists()) {
            return back()->with('error', 'Item ini sudah pernah Anda ulas.');
        }

        $photoPath = null;
        if ($request->hasFile('photo')) {
            $photoPath = $request->file('photo')->store('reviews', 'public');
        }

        $highlights = array_values(array_filter(
            array_map('strval', $validated['highlights'] ?? [])
        ));

        DB::transaction(function () use ($user, $orderItem, $validated, $highlights, $photoPath) {
            Review::create([
                'product_id' => $orderItem->product_id,
                'user_id' => $user->id,
                'order_item_id' => $orderItem->id,
                'rating' => (int) $validated['rating'],
                'fit' => $validated['fit'] ?? null,
                'highlights' => ! empty($highlights) ? $highlights : null,
                'body' => $validated['body'],
                'photo_path' => $photoPath,
                'size_bought' => $orderItem->size,
            ]);
        });

        return back()->with('success', "Terima kasih! Ulasan untuk {$orderItem->product_name} berhasil disimpan.");
    }
}
