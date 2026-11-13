<?php

namespace App\Http\Controllers;

use App\Http\Requests\Ai\AiChatRequest;
use App\Services\Ai\AiShoppingService;
use Illuminate\Http\JsonResponse;

class AiController extends Controller
{
    public function chat(AiChatRequest $request, AiShoppingService $ai): JsonResponse
    {
        $reply = $ai->chat(
            $request->string('message')->toString(),
            $request->productSlug(),
            $request->surface(),
        );

        return response()->json($reply->toArray());
    }
}
