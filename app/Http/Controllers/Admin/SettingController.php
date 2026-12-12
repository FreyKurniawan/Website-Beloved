<?php
 
namespace App\Http\Controllers\Admin;
 
use App\Http\Controllers\Controller;
use App\Models\ShippingService;
use App\Models\StoreSetting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
 
class SettingController extends Controller
{
    private const KEYS = [
        'brand_name', 'contact_email', 'warehouse_address',
        'warehouse_capacity', 'free_shipping_min', 'insurance_fee', 'qris_expiry_minutes',
    ];
 
    public function edit(): View
    {
        $settings = [];
        foreach (self::KEYS as $key) {
            $settings[$key] = StoreSetting::get($key, $key === 'warehouse_capacity' ? 2000 : '');
        }
 
        return view('admin.settings.edit', [
            'settings' => $settings,
            'services' => ShippingService::orderBy('fee')->get(),
        ]);
    }
 
    public function update(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'brand_name' => ['required', 'string', 'max:80'],
            'contact_email' => ['required', 'email', 'max:150'],
            'warehouse_address' => ['nullable', 'string', 'max:200'],
            'warehouse_capacity' => ['required', 'integer', 'min:1'],
            'free_shipping_min' => ['required', 'integer', 'min:0'],
            'insurance_fee' => ['required', 'integer', 'min:0'],
            'qris_expiry_minutes' => ['required', 'integer', 'min:5', 'max:120'],
            'services' => ['required', 'array'],
            'services.*.fee' => ['required', 'integer', 'min:0'],
            'services.*.is_active' => ['nullable', 'boolean'],
        ]);
 
        $anyActive = collect($data['services'])->contains(fn ($s) => ! empty($s['is_active']));
 
        if (! $anyActive) {
            return back()->withInput()->with('error', 'Minimal satu layanan pengiriman harus aktif.');
        }
 
        foreach (self::KEYS as $key) {
            StoreSetting::set($key, $data[$key] ?? null);
        }
 
        foreach (ShippingService::all() as $service) {
            $input = $data['services'][$service->id] ?? null;
 
            if ($input) {
                $service->update([
                    'fee' => (int) $input['fee'],
                    'is_active' => ! empty($input['is_active']),
                ]);
            }
        }
 
        return back()->with('status', 'Pengaturan toko disimpan.');
    }
}
