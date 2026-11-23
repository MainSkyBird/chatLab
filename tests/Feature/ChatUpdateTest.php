<?php

use App\Enums\ChatType;
use App\Models\Chat;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

pest()->use(RefreshDatabase::class);

test('participants can update chat name', function () {
    $user1 = User::factory()->create();
    $user2 = User::factory()->create();

    $chat = Chat::factory()->create([
        'type' => ChatType::Group,
    ]);

    $chat->users()->attach([$user1, $user2]);

    $this->actingAs($user1)->patchJson("/chats/{$chat->id}", [
        'name' => 'Updated Chat Name',
    ])
        ->assertExactJsonStructure([
            'data' => [
                'id', 'name', 'type',
            ],
        ])
        ->assertOk();

    $this->assertDatabaseHas('chats', [
        'id' => $chat->id,
        'name' => 'Updated Chat Name',
    ]);
});

test('non-participants cannot update chat name', function () {
    $user1 = User::factory()->create();
    $user2 = User::factory()->create();

    $chat = Chat::factory()->create([
        'type' => ChatType::Group,
    ]);

    $chat->users()->attach([$user1]);

    $this->actingAs($user2)->patchJson("/chats/{$chat->id}", [
        'name' => 'Updated Chat Name',
    ])->assertForbidden();

    $this->assertDatabaseMissing('chats', [
        'id' => $chat->id,
        'name' => 'Updated Chat Name',
    ]);
});

test('guest users cannot update chat name', function () {
    $chat = Chat::factory()->create([
        'type' => ChatType::Group,
    ]);

    $this->patchJson("/chats/{$chat->id}", [
        'name' => 'Updated Chat Name',
    ])->assertUnauthorized();

    $this->assertDatabaseMissing('chats', [
        'id' => $chat->id,
        'name' => 'Updated Chat Name',
    ]);
});

test('unexisting chat cannot be updated', function () {
    $user = User::factory()->create();

    $this->actingAs($user)->patchJson('/chats/999', [
        'name' => 'Updated Chat Name',
    ])->assertNotFound();
});

test('cannot update a private chat', function () {
    $user = User::factory()->create();
    $chat = Chat::factory()->create([
        'type' => ChatType::Private,
    ]);

    $chat->users()->attach([$user]);

    $this->actingAs($user)->patchJson("/chats/{$chat->id}", [
        'name' => 'Updated Chat Name',
    ])->assertForbidden();

    $this->assertDatabaseMissing('chats', [
        'id' => $chat->id,
        'name' => 'Updated Chat Name',
    ]);
});

test('chat name cannot be empty', function () {
    $user = User::factory()->create();
    $chat = Chat::factory()->create([
        'type' => ChatType::Group,
    ]);

    $chat->users()->attach([$user]);

    $this->actingAs($user)->patchJson("/chats/{$chat->id}", [
        'name' => '',
    ])->assertUnprocessable()
        ->assertJsonValidationErrors(['name']);

    $this->assertDatabaseMissing('chats', [
        'id' => $chat->id,
        'name' => '',
    ]);
});

test('chat name cannot exceed 255 characters', function () {
    $user = User::factory()->create();
    $chat = Chat::factory()->create([
        'type' => ChatType::Group,
    ]);

    $chat->users()->attach([$user]);

    $this->actingAs($user)->patchJson("/chats/{$chat->id}", [
        'name' => str_repeat('a', 256),
    ])->assertUnprocessable()
        ->assertJsonValidationErrors(['name']);

    $this->assertDatabaseMissing('chats', [
        'id' => $chat->id,
        'name' => str_repeat('a', 256),
    ]);
});

test('cannot change chat type', function () {
    $user = User::factory()->create();
    $chat = Chat::factory()->create([
        'type' => ChatType::Group,
    ]);

    $chat->users()->attach([$user]);

    $this->actingAs($user)->patchJson("/chats/{$chat->id}", [
        'name' => 'Updated Chat Name',
        'type' => ChatType::Private,
    ])->assertOk();

    $this->assertDatabaseHas('chats', [
        'id' => $chat->id,
        'name' => 'Updated Chat Name',
        'type' => ChatType::Group,
    ]);
});
