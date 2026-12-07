<?php

namespace App\Http\Controllers;

use App\Http\Resources\OrderTrackingResource;
use App\Models\Setting;
use App\Models\TransOrder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class OrderTrackingController extends Controller
{
    /**
     * Render the public order tracking page (/track).
     */
    public function index(Request $request): View
    {
        $searchCode = strtoupper($request->string('code')->trim()->toString());
        $orderData = null;
        $notFound = false;

        if ($searchCode !== '') {
            $order = TransOrder::findForPublicTracking($searchCode);

            if ($order !== null) {
                $orderData = OrderTrackingResource::make($order)->resolve($request);
            } else {
                $notFound = true;
            }
        }

        return view('track.index', [
            'searchCode' => $searchCode,
            'orderData' => $orderData,
            'notFound' => $notFound,
        ]);
    }

    /**
     * Return public order tracking details as JSON (GET /api/v1/orders/{order_code}).
     */
    public function showApi(Request $request, string $orderCode): JsonResponse
    {
        $order = TransOrder::findForPublicTracking($orderCode);

        if ($order === null) {
            return response()
                ->json(['message' => 'Pesanan dengan kode tersebut tidak ditemukan.'], 404)
                ->header('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0')
                ->header('Pragma', 'no-cache');
        }

        return OrderTrackingResource::make($order)
            ->response($request)
            ->header('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0')
            ->header('Pragma', 'no-cache');
    }

    /**
     * Return public store profile identity as JSON (GET /api/v1/store-profile).
     */
    public function storeProfileApi(): JsonResponse
    {
        $profile = Setting::storeProfileSafe();

        return response()->json([
            'data' => [
                'store_name' => $profile['store_name'],
                'store_address' => $profile['store_address'],
                'store_phone' => $profile['store_phone'],
                'store_city' => $profile['store_city'],
                'logo_url' => Setting::storeLogoUrl($profile['store_logo'] ?? null),
            ],
        ]);
    }
}
