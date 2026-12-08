<?php

namespace App\Http\Controllers;

use App\Enums\ChatType;
use App\Models\Chat;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class ChatController extends Controller
{
    public function index() : JsonResponse
    {
        $user = Auth::user();

        return response()->json([
            'data' => $user->chats()
                ->select(['chats.id', 'chats.name', 'chats.type'])
                ->orderByDesc('chats.id')
                ->get()->makeHidden(['pivot']),
        ]);
    }

    public function store(Request $request) : JsonResponse
    {
        $validatedData = $request->validate([
            'name' => 'required|string|max:255',
        ]);

        $user = Auth::user();

        $chat = DB::transaction(function () use ($validatedData, $user) {
            $chat = Chat::create([
                'name' => $validatedData['name'],
                'type' => ChatType::Group,
            ]);

            $user->chats()->attach($chat->id);

            return $chat;
        });

        return response()->json([
            'data' => [
                'id' => $chat->id,
                'name' => $chat->name,
                'type' => $chat->type,
            ],
        ])
            ->setStatusCode(201);
    }

    public function storePrivate(Request $request) : JsonResponse
    {
        $validatedData = $request->validate([
            'user_id' => ['required', 'integer', 'exists:users,id', Rule::notIn([Auth::id()])],
        ]);

        $userId = Auth::user()->id;
        $recipientId = $validatedData['user_id'];

        $privateUserLowId = min($userId, $recipientId);
        $privateUserHighId = max($userId, $recipientId);

        try {
            $chat = DB::transaction(function () use ($userId, $recipientId, $privateUserLowId, $privateUserHighId) {
                $chat = Chat::firstOrCreate([
                    'name' => null,
                    'type' => ChatType::Private,
                    'private_user_low_id' => $privateUserLowId,
                    'private_user_high_id' => $privateUserHighId,
                ]);

                if ($chat->wasRecentlyCreated) {
                    $chat->users()->attach([$userId, $recipientId]);
                }

                return $chat;
            });
        } catch (UniqueConstraintViolationException $e) {
            $chat = Chat::where([
                'private_user_low_id' => $privateUserLowId,
                'private_user_high_id' => $privateUserHighId,
            ])->first();

            if (! $chat) {
                throw $e;
            }
        }

        $statusCode = $chat->wasRecentlyCreated ? 201 : 200;

        return response()->json([
            'data' => [
                'id' => $chat->id,
                'name' => $chat->name,
                'type' => $chat->type,
            ],
        ])->setStatusCode($statusCode);
    }

    public function update(Request $request, Chat $chat) : JsonResponse
    {
        Gate::authorize('update', $chat);

        $validatedData = $request->validate([
            'name' => 'required|string|max:255',
        ]);

        $chat->update([
            'name' => $validatedData['name'],
        ]);

        return response()->json([
            'data' => [
                'id' => $chat->id,
                'name' => $chat->name,
                'type' => $chat->type,
            ],
        ])->setStatusCode(200);
    }
}
