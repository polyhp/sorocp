<?php

namespace App\Http\Controllers\Api;

use App\Contracts\GeocoderInterface;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class GeocodeController extends Controller
{
    public function __construct(
        private readonly GeocoderInterface $geocoder,
    ) {}

    public function search(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'q' => ['required', 'string', 'min:2', 'max:150'],
        ]);

        return response()->json([
            'data' => $this->geocoder->search($validated['q'], 'bj'),
        ]);
    }

    public function reverse(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'lat' => ['required', 'numeric', 'between:-90,90'],
            'lng' => ['required', 'numeric', 'between:-180,180'],
        ]);

        return response()->json([
            'data' => $this->geocoder->reverse((float) $validated['lat'], (float) $validated['lng']),
        ]);
    }
}
