<?php

namespace App\Services;

use App\Models\Address;
use App\Models\User;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;

class AddressService
{
    public function create(User $user, array $data): Address
    {
        return DB::transaction(function () use ($user, $data) {
            $primary = ! empty($data['is_primary']) || ! $user->addresses()->exists();

            if ($primary) {
                $user->addresses()->update(['is_primary' => false]);
            }

            return $user->addresses()->create(Arr::except($data, 'is_primary') + ['is_primary' => $primary]);
        });
    }

    public function update(Address $address, array $data): Address
    {
        return DB::transaction(function () use ($address, $data) {
            if (! empty($data['is_primary'])) {
                $address->user->addresses()->where('id', '!=', $address->id)->update(['is_primary' => false]);
                $address->is_primary = true;
            }

            $address->fill(Arr::except($data, 'is_primary'))->save();

            return $address->refresh();
        });
    }

    public function makePrimary(Address $address): Address
    {
        return DB::transaction(function () use ($address) {
            $address->user->addresses()->where('id', '!=', $address->id)->update(['is_primary' => false]);
            $address->update(['is_primary' => true]);

            return $address->refresh();
        });
    }

    public function delete(Address $address): void
    {
        DB::transaction(function () use ($address) {
            $user = $address->user;
            $wasPrimary = $address->is_primary;

            $address->delete();

            if ($wasPrimary) {
                $user->addresses()->latest('id')->first()?->update(['is_primary' => true]);
            }
        });
    }
}
