<?php

use App\Enums\ChatType;
use App\Models\Chat;
use App\Models\Message;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

pest()->use(RefreshDatabase::class);

test('participant can leave a chat', function () {
    $user1 = User::factory()->create();
    $user2 = User::factory()->create();

    $chat = Chat::factory()->create([
        'type' => ChatType::Group,
    ]);

    $chat->users()->attach([$user1, $user2]);

    $this->actingAs($user1)->deleteJson("/chats/{$chat->id}/participants/me")
        ->assertNoContent()
        ->assertStatus(204);

    $this->assertDatabaseMissing('chat_user', [
        'user_id' => $user1->id,
        'chat_id' => $chat->id,
    ]);

    $this->assertDatabaseHas('chat_user', [
        'user_id' => $user2->id,
        'chat_id' => $chat->id,
    ]);
});

test('after leaving a chat, messages still exists for other participants', function () {
    $user1 = User::factory()->create();
    $user2 = User::factory()->create();

    $chat = Chat::factory()->create([
        'type' => ChatType::Group,
    ]);

    $chat->users()->attach([$user1, $user2]);

    $message = Message::factory()->create([
        'chat_id' => $chat->id,
        'user_id' => $user1->id,
        'body' => 'Hello World',
    ]);

    $this->actingAs($user1)->deleteJson("/chats/{$chat->id}/participants/me")
        ->assertStatus(204);

    $this->assertDatabaseMissing('chat_user', [
        'user_id' => $user1->id,
        'chat_id' => $chat->id,
    ]);

    $this->assertDatabaseHas('chat_user', [
        'user_id' => $user2->id,
        'chat_id' => $chat->id,
    ]);

    $this->assertDatabaseHas('messages', [
        'id' => $message->id,
        'chat_id' => $chat->id,
        'user_id' => $user1->id,
        'body' => 'Hello World',
    ]);
});

test('non-participant cannot leave a chat', function () {
    $user1 = User::factory()->create();
    $user2 = User::factory()->create();

    $chat = Chat::factory()->create([
        'type' => ChatType::Group,
    ]);

    $chat->users()->attach([$user1]);

    $this->actingAs($user2)->deleteJson("/chats/{$chat->id}/participants/me")
        ->assertStatus(403);
});

test('attempting to leave private chat results in 403', function () {
    $user1 = User::factory()->create();
    $user2 = User::factory()->create();

    $chat = Chat::factory()->create([
        'type' => ChatType::Private,
    ]);

    $chat->users()->attach([$user1, $user2]);

    $this->actingAs($user1)->deleteJson("/chats/{$chat->id}/participants/me")
        ->assertStatus(403);
});

test('guest user cannot leave a chat', function () {
    $user1 = User::factory()->create();
    $user2 = User::factory()->create();

    $chat = Chat::factory()->create([
        'type' => ChatType::Group,
    ]);

    $chat->users()->attach([$user1, $user2]);

    $this->deleteJson("/chats/{$chat->id}/participants/me")
        ->assertStatus(401);
});

test('attempting to leave a non-existent chat results in 404', function () {
    $user = User::factory()->create();

    $this->actingAs($user)->deleteJson('/chats/999/participants/me')
        ->assertStatus(404);
});

test('user cannot leave a chat more than once', function () {
    $user = User::factory()->create();

    $chat = Chat::factory()->create([
        'type' => ChatType::Group,
    ]);

    $chat->users()->attach([$user]);

    $this->actingAs($user)->deleteJson("/chats/{$chat->id}/participants/me")
        ->assertStatus(204);

    $this->actingAs($user)->deleteJson("/chats/{$chat->id}/participants/me")
        ->assertStatus(403);
});
