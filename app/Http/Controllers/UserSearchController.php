<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class UserSearchController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'search' => 'required|string|min:2|max:50',
        ]);

        $users = User::select(['id', 'name'])
            ->where('name', 'like', '%'.$validated['search'].'%')
            ->where('id', '!=', auth()->user()->id)
            ->orderBy('id')
            ->limit(20)
            ->get();

        return response()->json([
            'data' => $users,
        ]);
    }
}
