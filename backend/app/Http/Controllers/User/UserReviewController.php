<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use App\Http\Controllers\ReviewController;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class UserReviewController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        return app(ReviewController::class)->index($request);
    }

    public function store(Request $request): JsonResponse
    {
        return app(ReviewController::class)->store($request);
    }
}
