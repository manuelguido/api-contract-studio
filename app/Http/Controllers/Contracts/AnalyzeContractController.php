<?php

namespace App\Http\Controllers\Contracts;

use App\Http\Controllers\Controller;
use App\Services\Contracts\JsonContractAnalyzer;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use JsonException;

final class AnalyzeContractController extends Controller
{
    public function __invoke(Request $request, JsonContractAnalyzer $analyzer): JsonResponse
    {
        $validated = $request->validate([
            'json' => ['required', 'string', 'max:200000'],
        ]);

        try {
            return response()->json($analyzer->analyze($validated['json']));
        } catch (JsonException $exception) {
            return response()->json([
                'message' => 'Invalid JSON.',
                'errors' => [
                    'json' => ['Invalid JSON: '.$exception->getMessage()],
                ],
            ], 422);
        }
    }
}
