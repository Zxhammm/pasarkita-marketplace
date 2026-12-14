<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\AddressController as WebAddressController;
use App\Http\Controllers\Controller;
use App\Models\UserAddress;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AddressController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        return response()->json(['data' => $request->user()->addresses()->get()]);
    }

    public function store(Request $request): JsonResponse
    {
        WebAddressController::normalizeInput($request);
        $data = $request->validate(WebAddressController::rules(), WebAddressController::messages());
        $address = WebAddressController::saveAddress($request->user(), $data);

        return response()->json(['message' => 'Alamat ditambahkan.', 'data' => $address], 201);
    }

    public function update(Request $request, UserAddress $address): JsonResponse
    {
        abort_unless($address->user_id === $request->user()->id, 403);
        WebAddressController::normalizeInput($request);
        $data = $request->validate(WebAddressController::rules(), WebAddressController::messages());
        $address = WebAddressController::saveAddress($request->user(), $data, $address);

        return response()->json(['message' => 'Alamat diperbarui.', 'data' => $address]);
    }

    public function destroy(Request $request, UserAddress $address): JsonResponse
    {
        abort_unless($address->user_id === $request->user()->id, 403);
        $wasDefault = $address->is_default;
        $address->delete();
        if ($wasDefault) {
            $request->user()->addresses()->first()?->update(['is_default' => true]);
        }

        return response()->json(['message' => 'Alamat dihapus.']);
    }
}
