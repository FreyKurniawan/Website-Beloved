<?php

namespace App\Http\Controllers\Storefront;

use App\Http\Controllers\Controller;
use App\Models\Drop;
use App\Models\DropReservation;
use App\Models\Product;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;
use Illuminate\Support\Facades\Auth;

class DropController extends Controller
{
    private const RSVP_SLOTS = 45;

    public function index(): View
    {
        $upcoming = Drop::status('upcoming')->orderBy('release_at')->first();

        $schedule = Drop::whereIn('status', ['live', 'upcoming'])
            ->orderByRaw("FIELD(status, 'live', 'upcoming')")
            ->orderBy('release_at')
            ->get();

        $liveProducts = Product::live()
            ->whereNotNull('edition_no')
            ->with(['images', 'variants', 'category'])
            ->orderBy('edition_no')
            ->limit(4)
            ->get();

        $preview = $upcoming
            ? $upcoming->products()->with(['images', 'variants', 'category'])->get()
            : collect();

        $reservedCount = $upcoming ? $upcoming->reservations()->count() : 0;
        $slotsLeft = max(0, self::RSVP_SLOTS - $reservedCount);

        $alreadyReserved = $upcoming && Auth::check()
            && $upcoming->reservations()->where('user_id', Auth::id())->exists();

        return view('storefront.drops', [
            'upcoming' => $upcoming,
            'schedule' => $schedule,
            'liveProducts' => $liveProducts,
            'preview' => $preview,
            'slotsLeft' => $slotsLeft,
            'totalSlots' => self::RSVP_SLOTS,
            'alreadyReserved' => $alreadyReserved,
        ]);
    }

    public function reserve(Drop $drop): RedirectResponse
    {
        abort_unless($drop->status === 'upcoming', 404);

        if ($drop->reservations()->count() >= self::RSVP_SLOTS) {
            return back()->with('error', 'Slot reservasi sudah penuh.');
        }

        DropReservation::firstOrCreate([
            'drop_id' => $drop->id,
            'user_id' => Auth::id(),
        ]);

        return back()->with('status', 'Slot pre-order untuk ' . $drop->name . ' berhasil direservasi.');
    }
}
