<?php

namespace App\Http\Controllers;

use App\Models\Chat;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class ChatParticipantController extends Controller
{
    public function index(Chat $chat): JsonResponse
    {
        Gate::authorize('view', $chat);

        $participants = $chat->users()
            ->select('users.id', 'users.name')
            ->orderBy('users.id')
            ->get()->makeHidden(['pivot']);

        return response()->json([
            'data' => $participants,
        ]);
    }

    public function store(Request $request, Chat $chat): JsonResponse
    {
        Gate::authorize('add-participant', $chat);

        $validatedData = $request->validate([
            'user_id' => 'required|exists:users,id|integer',
        ]);

        try {
            DB::transaction(function () use ($chat, $validatedData) {
                $chat->users()->attach($validatedData['user_id']);
            });
        } catch (UniqueConstraintViolationException $e) {
            return response()->json([
                'message' => 'User is already a participant in this chat.',
            ], 409);
        }

        return response()->json([
            'data' => [
                'chat_id' => $chat->id,
                'user_id' => $validatedData['user_id'],
            ],
        ])->setStatusCode(201);
    }

    public function leave(Chat $chat): Response
    {
        Gate::authorize('leave', $chat);

        $user = auth()->user();

        $chat->users()->detach($user->id);

        return response()->noContent();
    }
}
