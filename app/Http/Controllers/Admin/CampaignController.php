<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\StoreSetting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class CampaignController extends Controller
{
    public const SETTING_KEY = 'hero_campaign_image';

    public function update(Request $request): RedirectResponse
    {
        $request->validate([
            'campaign_image' => ['required', 'file', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ], [
            'campaign_image.required' => 'Pilih gambar terlebih dahulu.',
            'campaign_image.mimes' => 'Format gambar harus JPG, PNG, atau WebP.',
            'campaign_image.max' => 'Ukuran gambar maksimal 2 MB.',
            'campaign_image.uploaded' => 'Gambar gagal diunggah. Pastikan ukurannya tidak lebih dari 2 MB.',
        ]);

        $oldPath = StoreSetting::get(self::SETTING_KEY);

        // Simpan file baru dulu, baru hapus yang lama.
        try {
            $newPath = $request->file('campaign_image')->store('campaigns', 'public');
        } catch (\Throwable $e) {
            report($e);
            $sebab = ($e->getPrevious() ?? $e)->getMessage();

            return redirect()->route('home')->withErrors([
                'campaign_image' => 'Gagal unggah: ' . \Illuminate\Support\Str::limit($sebab, 500),
            ]);
        }
        StoreSetting::set(self::SETTING_KEY, $newPath);

        if ($oldPath && $oldPath !== $newPath && str_starts_with($oldPath, 'campaigns/')) {
            Storage::disk('public')->delete($oldPath);
        }

        return redirect()->route('home')->with('status', 'Foto kampanye berhasil diperbarui.');
    }
}
