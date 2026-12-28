<?php

namespace App\Services;

use App\Models\ProductVariant;
use App\Models\User;
use App\Models\Voucher;
use App\Models\WishlistItem;
use Illuminate\Contracts\Session\Session;

class CartService
{
    public const SESSION_KEY = 'beloved_cart';
    public const SELECTION_KEY = 'beloved_cart_selected';
    public const VOUCHER_KEY = 'beloved_cart_voucher';

    public function __construct(
        private readonly Session $session,
    ) {}

    public function rawItems(): array
    {
        $items = $this->session->get(self::SESSION_KEY, []);

        if (! is_array($items)) {
            return [];
        }

        $normalized = [];
        foreach ($items as $variantId => $qty) {
            $id = (int) $variantId;
            $q = (int) $qty;
            if ($id > 0 && $q > 0) {
                $normalized[$id] = $q;
            }
        }

        return $normalized;
    }

    public function count(): int
    {
        return array_sum($this->rawItems());
    }

    public function add(ProductVariant $variant, int $quantity = 1): array
    {
        $quantity = max(1, $quantity);
        $variant->loadMissing('product');

        if (! $variant->product || $variant->product->status !== 'live') {
            return [
                'ok' => false,
                'message' => 'Produk ini tidak tersedia untuk dibeli saat ini.',
            ];
        }

        if ($variant->stock <= 0) {
            return [
                'ok' => false,
                'message' => 'Stok varian ini sedang habis.',
            ];
        }

        $items = $this->rawItems();
        $currentQty = $items[$variant->id] ?? 0;
        $targetQty = $currentQty + $quantity;

        $maxPerAccount = (int) ($variant->product->max_per_account ?? 0);
        if ($maxPerAccount > 0 && $targetQty + $this->otherVariantsQty($variant) > $maxPerAccount) {
            return [
                'ok' => false,
                'message' => "Maksimal pembelian produk ini adalah {$maxPerAccount} pcs per akun.",
            ];
        }

        if ($targetQty > $variant->stock) {
            return [
                'ok' => false,
                'message' => "Stok tersisa hanya {$variant->stock} pcs untuk varian {$variant->color} / {$variant->size}.",
            ];
        }

        $items[$variant->id] = $targetQty;
        $this->session->put(self::SESSION_KEY, $items);

        $selected = $this->selectedIds();
        if (! in_array($variant->id, $selected, true)) {
            $selected[] = $variant->id;
            $this->session->put(self::SELECTION_KEY, $selected);
        }

        return [
            'ok' => true,
            'message' => 'Produk berhasil ditambahkan ke keranjang.',
        ];
    }
    /** Jumlah ukuran/warna lain dari produk yang sama di keranjang. */
    private function otherVariantsQty(ProductVariant $variant): int
    {
        $items = $this->rawItems();
        unset($items[$variant->id]);

        return (int) ProductVariant::where('product_id', $variant->product_id)
            ->whereIn('id', array_keys($items))
            ->pluck('id')
            ->sum(fn($id) => $items[$id]);
    }

    public function updateQuantity(int $variantId, int $quantity): array
    {
        $items = $this->rawItems();

        if (! isset($items[$variantId])) {
            return [
                'ok' => false,
                'message' => 'Item tidak ditemukan di keranjang.',
            ];
        }

        if ($quantity <= 0) {
            return $this->remove($variantId);
        }

        $variant = ProductVariant::with('product')->find($variantId);
        if (! $variant || ! $variant->product || $variant->product->status !== 'live') {
            return $this->remove($variantId);
        }

        $maxPerAccount = (int) ($variant->product->max_per_account ?? 0);
        if ($maxPerAccount > 0 && $quantity + $this->otherVariantsQty($variant) > $maxPerAccount) {
            return [
                'ok' => false,
                'message' => "Maksimal pembelian produk ini adalah {$maxPerAccount} pcs per akun.",
            ];
        }

        if ($quantity > $variant->stock) {
            return [
                'ok' => false,
                'message' => "Stok tersedia hanya {$variant->stock} pcs.",
            ];
        }

        $items[$variantId] = $quantity;
        $this->session->put(self::SESSION_KEY, $items);

        return [
            'ok' => true,
            'message' => 'Jumlah item diperbarui.',
        ];
    }

    public function remove(int $variantId): array
    {
        $items = $this->rawItems();
        unset($items[$variantId]);
        $this->session->put(self::SESSION_KEY, $items);

        $selected = array_values(array_filter(
            $this->selectedIds(),
            fn(int $id) => $id !== $variantId
        ));
        $this->session->put(self::SELECTION_KEY, $selected);

        return [
            'ok' => true,
            'message' => 'Item dihapus dari keranjang.',
        ];
    }

    public function setSelectedIds(array $variantIds): void
    {
        $validIds = array_keys($this->rawItems());
        $clean = [];

        foreach ($variantIds as $id) {
            $intId = (int) $id;
            if (in_array($intId, $validIds, true) && ! in_array($intId, $clean, true)) {
                $clean[] = $intId;
            }
        }

        $this->session->put(self::SELECTION_KEY, $clean);
    }

    public function selectedIds(): array
    {
        $items = $this->rawItems();
        $validIds = array_keys($items);
        $rawSelected = $this->session->get(self::SELECTION_KEY);

        if ($rawSelected === null) {
            return $validIds;
        }

        if (! is_array($rawSelected)) {
            return [];
        }

        return array_values(array_filter(
            array_map('intval', $rawSelected),
            fn(int $id) => in_array($id, $validIds, true)
        ));
    }

    public function moveToWishlist(int $variantId, User $user): array
    {
        $items = $this->rawItems();
        if (! isset($items[$variantId])) {
            return [
                'ok' => false,
                'message' => 'Item tidak ditemukan di keranjang.',
            ];
        }

        $variant = ProductVariant::with('product')->find($variantId);
        if ($variant && $variant->product_id) {
            WishlistItem::firstOrCreate([
                'user_id' => $user->id,
                'product_id' => $variant->product_id,
            ]);
        }

        $this->remove($variantId);

        return [
            'ok' => true,
            'message' => 'Produk dipindahkan ke Wishlist.',
        ];
    }

    public function applyVoucher(string $code, ?User $user, int $selectedSubtotal): array
    {
        $normalized = strtoupper(trim($code));
        if ($normalized === '') {
            return [
                'ok' => false,
                'message' => 'Masukkan kode voucher terlebih dahulu.',
            ];
        }

        $voucher = Voucher::whereRaw('UPPER(code) = ?', [$normalized])->first();
        if (! $voucher) {
            return [
                'ok' => false,
                'message' => 'Kode voucher tidak ditemukan.',
            ];
        }

        if ($user && ! $voucher->isUsableBy($user, $selectedSubtotal)) {
            return [
                'ok' => false,
                'message' => 'Voucher belum dapat digunakan untuk pesanan ini (cek masa berlaku, tier akun, atau minimal belanja).',
            ];
        }

        if (! $user && (! $voucher->is_active || ($voucher->expires_at && $voucher->expires_at->isPast()) || $selectedSubtotal < (int) $voucher->min_subtotal)) {
            return [
                'ok' => false,
                'message' => 'Voucher tidak berlaku atau belum memenuhi minimal belanja.',
            ];
        }

        $this->session->put(self::VOUCHER_KEY, $voucher->code);

        return [
            'ok' => true,
            'message' => "Voucher {$voucher->code} berhasil dipasang.",
        ];
    }

    public function removeVoucher(): void
    {
        $this->session->forget(self::VOUCHER_KEY);
    }

    public function voucherCode(): ?string
    {
        $code = $this->session->get(self::VOUCHER_KEY);

        return is_string($code) && $code !== '' ? $code : null;
    }

    public function calculateDiscount(?Voucher $voucher, int $selectedSubtotal): int
    {
        if (! $voucher || $selectedSubtotal <= 0) {
            return 0;
        }

        $discount = (int) round($selectedSubtotal * ((int) $voucher->discount_percent) / 100);

        return max(0, min($discount, $selectedSubtotal));
    }

    public function summary(?User $user = null): array
    {
        $rawItems = $this->rawItems();
        if (empty($rawItems)) {
            $this->removeVoucher();

            return [
                'lines' => collect(),
                'selected_lines' => collect(),
                'selected_ids' => [],
                'subtotal' => 0,
                'discount' => 0,
                'total_after_discount' => 0,
                'voucher' => null,
            ];
        }

        $variants = ProductVariant::with(['product.images'])
            ->whereIn('id', array_keys($rawItems))
            ->get()
            ->keyBy('id');

        $selectedIds = $this->selectedIds();
        $lines = collect();
        $subtotal = 0;

        foreach ($rawItems as $variantId => $qty) {
            /** @var ?ProductVariant $variant */
            $variant = $variants->get($variantId);
            if (! $variant || ! $variant->product) {
                continue;
            }

            $product = $variant->product;
            $unitPrice = (int) $product->final_price;
            $lineSubtotal = $unitPrice * $qty;
            $isSelected = in_array($variant->id, $selectedIds, true);

            $maxPerAccount = (int) ($product->max_per_account ?? 0);
            $exceedsStock = $qty > $variant->stock || $variant->stock <= 0;
            $exceedsLimit = $maxPerAccount > 0 && $qty > $maxPerAccount;
            $unavailable = $product->status !== 'live';

            $lines->push([
                'variant_id' => $variant->id,
                'variant' => $variant,
                'product' => $product,
                'quantity' => $qty,
                'unit_price' => $unitPrice,
                'line_subtotal' => $lineSubtotal,
                'is_selected' => $isSelected,
                'exceeds_stock' => $exceedsStock,
                'exceeds_limit' => $exceedsLimit,
                'unavailable' => $unavailable,
                'has_issue' => $exceedsStock || $exceedsLimit || $unavailable,
            ]);

            if ($isSelected && ! ($exceedsStock || $exceedsLimit || $unavailable)) {
                $subtotal += $lineSubtotal;
            }
        }

        $selectedLines = $lines->where('is_selected', true)->values();

        $voucher = null;
        $code = $this->voucherCode();
        if ($code) {
            $candidate = Voucher::where('code', $code)->first();
            if ($candidate && $subtotal > 0) {
                $usable = $user
                    ? $candidate->isUsableBy($user, $subtotal)
                    : ($candidate->is_active && (! $candidate->expires_at || $candidate->expires_at->isFuture()) && $subtotal >= (int) $candidate->min_subtotal);

                if ($usable) {
                    $voucher = $candidate;
                } else {
                    $this->removeVoucher();
                }
            } else {
                $this->removeVoucher();
            }
        }

        $discount = $this->calculateDiscount($voucher, $subtotal);
        $totalAfterDiscount = max(0, $subtotal - $discount);

        return [
            'lines' => $lines->values(),
            'selected_lines' => $selectedLines,
            'selected_ids' => $selectedIds,
            'subtotal' => $subtotal,
            'discount' => $discount,
            'total_after_discount' => $totalAfterDiscount,
            'voucher' => $voucher,
        ];
    }

    public function removeCheckedOut(array $checkedOutVariantIds): void
    {
        $ids = array_map('intval', $checkedOutVariantIds);
        foreach ($ids as $id) {
            $this->remove($id);
        }

        if (empty($this->rawItems())) {
            $this->removeVoucher();
        }
    }

    public function clear(): void
    {
        $this->session->forget([
            self::SESSION_KEY,
            self::SELECTION_KEY,
            self::VOUCHER_KEY,
        ]);
    }
}
