<?php

namespace Modules\Website\Http\Controllers\Api;

use App\Rules\StrongPassword;
use App\Support\StrongPasswordGenerator;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PasswordSuggestionController
{
    public function __invoke(Request $request, StrongPasswordGenerator $generator): JsonResponse
    {
        $data = $request->validate([
            'length' => ['sometimes', 'required', 'integer', 'between:'.StrongPassword::MIN_LENGTH.','.StrongPassword::MAX_LENGTH],
        ]);
        $length = (int) ($data['length'] ?? StrongPassword::MAX_LENGTH);

        return response()->json([
            'success' => true,
            'data' => ['password' => $generator->generate($length), 'length' => $length],
        ])->header('Cache-Control', 'no-store, private')->header('Pragma', 'no-cache');
    }
}
