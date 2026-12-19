<?php

namespace App\Http\Controllers;

use App\Models\Pet;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PetController extends Controller
{
    public function show(Request $request): JsonResponse
    {
        return response()->json(Pet::forSession($request)->toState());
    }

    /** feed | play | clean | yes | no */
    public function act(Request $request, string $action): JsonResponse
    {
        $pet = Pet::forSession($request);

        $result = match ($action) {
            'yes' => $pet->answer(true),
            'no' => $pet->answer(false),
            default => $pet->perform($action),
        };

        return response()->json(
            $pet->toState($result['message'], $result['effect'], $result['ok'])
        );
    }
}
