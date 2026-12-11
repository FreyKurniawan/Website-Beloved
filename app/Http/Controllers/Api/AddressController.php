<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\AddressRequest;
use App\Http\Resources\AddressResource;
use App\Models\Address;
use App\Services\AddressService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

class AddressController extends Controller
{
    public function __construct(private AddressService $addresses)
    {
    }

    public function index(Request $request): AnonymousResourceCollection
    {
        $items = $request->user()->addresses()->orderByDesc('is_primary')->latest('id')->paginate(10);

        return AddressResource::collection($items);
    }

    public function store(AddressRequest $request): JsonResponse
    {
        $address = $this->addresses->create($request->user(), $request->validated());

        return (new AddressResource($address))->response()->setStatusCode(201);
    }

    public function show(Request $request, int|string $address): AddressResource
    {
        return new AddressResource($this->mine($request, $address));
    }

    public function update(AddressRequest $request, int|string $address): AddressResource
    {
        $model = $this->mine($request, $address);

        return new AddressResource($this->addresses->update($model, $request->validated()));
    }

    public function destroy(Request $request, int|string $address): Response
    {
        $this->addresses->delete($this->mine($request, $address));

        return response()->noContent();
    }

    public function primary(Request $request, int|string $address): AddressResource
    {
        return new AddressResource($this->addresses->makePrimary($this->mine($request, $address)));
    }

    private function mine(Request $request, int|string $id): Address
    {
        return $request->user()->addresses()->findOrFail((int) $id);
    }
}
