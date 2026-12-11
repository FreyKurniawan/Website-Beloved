<?php

namespace App\Http\Controllers;

use App\Http\Requests\AddressRequest;
use App\Models\Address;
use App\Services\AddressService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AddressController extends Controller
{
    public function __construct(private AddressService $addresses)
    {
    }

    public function index(Request $request): View
    {
        $addresses = $request->user()->addresses()->orderByDesc('is_primary')->latest('id')->get();

        return view('account.addresses.index', compact('addresses'));
    }

    public function create(): View
    {
        return view('account.addresses.form', ['address' => new Address(['label' => 'Rumah'])]);
    }

    public function store(AddressRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $data['is_primary'] = $request->boolean('is_primary');

        $this->addresses->create($request->user(), $data);

        return redirect()->route('addresses.index')->with('status', 'Alamat berhasil ditambahkan.');
    }

    public function edit(Address $address): View
    {
        $this->owned($address);

        return view('account.addresses.form', compact('address'));
    }

    public function update(AddressRequest $request, Address $address): RedirectResponse
    {
        $this->owned($address);

        $data = $request->validated();
        $data['is_primary'] = $request->boolean('is_primary');

        $this->addresses->update($address, $data);

        return redirect()->route('addresses.index')->with('status', 'Alamat berhasil diperbarui.');
    }

    public function destroy(Address $address): RedirectResponse
    {
        $this->owned($address);
        $this->addresses->delete($address);

        return redirect()->route('addresses.index')->with('status', 'Alamat dihapus.');
    }

    public function primary(Address $address): RedirectResponse
    {
        $this->owned($address);
        $this->addresses->makePrimary($address);

        return redirect()->route('addresses.index')->with('status', 'Alamat utama diubah.');
    }

    private function owned(Address $address): void
    {
        abort_unless($address->user_id === auth()->id(), 403);
    }
}
