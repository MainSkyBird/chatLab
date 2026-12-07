<?php

use App\Enums\ChatType;
use App\Models\Chat;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Foundation\Testing\RefreshDatabase;

pest()->use(RefreshDatabase::class);

test('user can make the chat', function () {
    $user = User::factory()->create();
    $recipient = User::factory()->create();

    $response = $this->actingAs($user)->postJson('/chats/private', [
        'user_id' => $recipient->id,
    ])->assertStatus(201)
        ->assertExactJsonStructure([
            'data' => [
                'id', 'name', 'type',
            ],
        ]);

    $this->assertDatabaseHas('chat_user', [
        'user_id' => $user->id,
        'chat_id' => $response->json('data.id'),
    ]);

    $this->assertDatabaseHas('chat_user', [
        'user_id' => $recipient->id,
        'chat_id' => $response->json('data.id'),
    ]);

    $this->assertDatabaseHas('chats', [
        'id' => $response->json('data.id'),
        'name' => null,
        'type' => 'private',
    ]);

    $this->assertDatabaseCount('chat_user', 2);
});

test('user cannot make the chat with himself', function () {
    $user = User::factory()->create();

    $this->actingAs($user)->postJson('/chats/private', [
        'user_id' => $user->id,
    ])->assertStatus(422)
        ->assertJsonValidationErrors(['user_id']);

    $this->assertDatabaseCount('chat_user', 0);
});

test('user cannot make the chat with non-existing user', function () {
    $user = User::factory()->create();

    $this->actingAs($user)->postJson('/chats/private', [
        'user_id' => 999,
    ])->assertStatus(422);

    $this->assertDatabaseCount('chat_user', 0);
});

test('user_id is required', function () {
    $user = User::factory()->create();

    $this->actingAs($user)->postJson('/chats/private', [])
        ->assertStatus(422)
        ->assertJsonValidationErrors(['user_id']);

    $this->assertDatabaseCount('chat_user', 0);
});

test('unauthenticated user cannot make the chat', function () {
    $recipient = User::factory()->create();

    $this->postJson('/chats/private', [
        'user_id' => $recipient->id,
    ])->assertStatus(401);

    $this->assertDatabaseCount('chat_user', 0);
});

test('keep private chat type even if type is provided', function () {
    $user1 = User::factory()->create();
    $user2 = User::factory()->create();

    $response = $this->actingAs($user1)->postJson('/chats/private', [
        'user_id' => $user2->id,
        'type' => ChatType::Group,
        'name' => 'Test Chat',
    ])->assertStatus(201);

    $this->assertDatabaseCount('chats', 1);

    $this->assertDatabaseHas('chats', [
        'id' => $response->json('data.id'),
        'type' => ChatType::Private,
        'name' => null,
    ]);
});

test('create chat with pair 15 42', function () {
    $user1 = User::factory()->create([
        'id' => 15,
    ]);
    $user2 = User::factory()->create([
        'id' => 42,
    ]);

    DB::table('chats')->insert([
        'name' => null,
        'type' => ChatType::Private->value,
        'private_user_low_id' => $user1->id,
        'private_user_high_id' => $user2->id,
    ]);

    $this->assertDatabaseHas('chats', [
        'private_user_low_id' => $user1->id,
        'private_user_high_id' => $user2->id,
        'type' => ChatType::Private->value,
    ]);
});

test('cannot create chat with the same pair 15 42', function () {
    $user1 = User::factory()->create([
        'id' => 15,
    ]);
    $user2 = User::factory()->create([
        'id' => 42,
    ]);

    DB::table('chats')->insert([
        'name' => null,
        'type' => ChatType::Private->value,
        'private_user_low_id' => $user1->id,
        'private_user_high_id' => $user2->id,
    ]);

    expect(function () use ($user1, $user2) {
        DB::table('chats')->insert([
            'name' => null,
            'type' => ChatType::Private->value,
            'private_user_low_id' => $user1->id,
            'private_user_high_id' => $user2->id,
        ]);
    })->toThrow(UniqueConstraintViolationException::class);

    $this->assertDatabaseHas('chats', [
        'private_user_low_id' => $user1->id,
        'private_user_high_id' => $user2->id,
        'type' => ChatType::Private->value,
    ]);

    $this->assertDatabaseCount('chats', 1);
});

test('create chat with another pair 15 43', function () {
    $user1 = User::factory()->create([
        'id' => 15,
    ]);
    $user2 = User::factory()->create([
        'id' => 42,
    ]);
    $user3 = User::factory()->create([
        'id' => 43,
    ]);

    DB::table('chats')->insert([
        'name' => null,
        'type' => ChatType::Private->value,
        'private_user_low_id' => $user1->id,
        'private_user_high_id' => $user2->id,
    ]);

    DB::table('chats')->insert([
        'name' => null,
        'type' => ChatType::Private->value,
        'private_user_low_id' => $user1->id,
        'private_user_high_id' => $user3->id,
    ]);

    $this->assertDatabaseHas('chats', [
        'private_user_low_id' => $user1->id,
        'private_user_high_id' => $user3->id,
        'type' => ChatType::Private->value,
    ]);
});

test('create several group chats and check private fields', function () {
    $chat = Chat::factory()->create([
        'type' => ChatType::Group,
    ]);
    $chat2 = Chat::factory()->create([
        'type' => ChatType::Group,
    ]);

    $this->assertDatabaseHas('chats', [
        'id' => $chat->id,
        'private_user_low_id' => null,
        'private_user_high_id' => null,
        'type' => ChatType::Group->value,
    ]);

    $this->assertDatabaseHas('chats', [
        'id' => $chat2->id,
        'private_user_low_id' => null,
        'private_user_high_id' => null,
        'type' => ChatType::Group->value,
    ]);
});

test('reuses existing private chats', function () {
    $user1 = User::factory()->create(['id' => 15]);
    $recipient = User::factory()->create(['id' => 42]);

    $firstResponse = $this->actingAs($user1)->postJson('/chats/private', ['user_id' => $recipient->id])->assertStatus(201);
    $secondResponse = $this->actingAs($recipient)->postJson('/chats/private', ['user_id' => $user1->id])->assertStatus(200);
    $thirdResponse = $this->actingAs($user1)->postJson('/chats/private', ['user_id' => $recipient->id])->assertStatus(200);

    expect($firstResponse->json('data.id'))->toBe($secondResponse->json('data.id'))
        ->and($thirdResponse->json('data.id'))->toBe($firstResponse->json('data.id'));

    $this->assertDatabaseHas('chats', [
        'id' => $firstResponse->json('data.id'),
        'private_user_low_id' => $user1->id,
        'private_user_high_id' => $recipient->id,
    ]);

    $this->assertDatabaseCount('chat_user', 2);

    $this->assertDatabaseCount('chats', 1);
});
