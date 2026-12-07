<?php

use App\Models\Chat;
use App\Models\Message;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

pest()->use(RefreshDatabase::class);

test('user removes own message', function () {
    $user = User::factory()->create();
    $chat = Chat::factory()->create();
    $chat->users()->attach($user);

    $message = Message::factory()->create([
        'chat_id' => $chat->id,
        'user_id' => $user->id,
    ]);

    $message1 = Message::factory()->create([
        'chat_id' => $chat->id,
    ]);

    $message2 = Message::factory()->create([
        'chat_id' => $chat->id,
        'user_id' => $user->id,
    ]);

    $this->actingAs($user)->deleteJson('/chats/'.$chat->id.'/messages/'.$message->id)
        ->assertNoContent();

    $this->assertDatabaseMissing('messages', [
        'id' => $message->id,
    ]);

    $this->assertDatabaseHas('messages', [
        'id' => $message1->id,
    ]);

    $this->assertDatabaseHas('messages', [
        'id' => $message2->id,
    ]);
});

test('participant cant delete other users messages', function () {
    $user = User::factory()->create();
    $participant = User::factory()->create();
    $chat = Chat::factory()->create();
    $chat->users()->attach([$user->id, $participant->id]);

    $message = Message::factory()->create([
        'chat_id' => $chat->id,
        'user_id' => $user->id,
    ]);

    $this->actingAs($participant)->deleteJson('/chats/'.$chat->id.'/messages/'.$message->id)
        ->assertForbidden();

    $this->assertDatabaseHas('messages', [
        'id' => $message->id,
    ]);
});

test('user left the chat and try to delete messages', function () {
    $user = User::factory()->create();
    $chat = Chat::factory()->create();
    $chat->users()->attach($user);

    $message = Message::factory()->create([
        'chat_id' => $chat->id,
        'user_id' => $user->id,
    ]);

    $chat->users()->detach($user);

    $this->actingAs($user)->deleteJson('/chats/'.$chat->id.'/messages/'.$message->id)
        ->assertForbidden();

    $this->assertDatabaseHas('messages', [
        'id' => $message->id,
    ]);
});

test('guest cannot delete message', function () {
    $chat = Chat::factory()->create();
    $message = Message::factory()->create([
        'chat_id' => $chat->id,
    ]);

    $this->actingAsGuest()->deleteJson('/chats/'.$chat->id.'/messages/'.$message->id)
        ->assertUnauthorized();

    $this->assertDatabaseHas('messages', [
        'id' => $message->id,
    ]);
});

test('message does not exist', function () {
    $user = User::factory()->create();
    $chat = Chat::factory()->create();
    $chat->users()->attach($user);
    $this->actingAs($user)->deleteJson('/chats/'.$chat->id.'/messages/999')
        ->assertNotFound();
});

test('cannot delete message from other chat', function () {
    $user = User::factory()->create();
    $chat = Chat::factory()->create();
    $chat->users()->attach($user);
    $chat2 = Chat::factory()->create();
    $chat2->users()->attach($user);

    $message = Message::factory()->create([
        'chat_id' => $chat->id,
        'user_id' => $user->id,
    ]);

    $this->actingAs($user)->deleteJson('/chats/'.$chat2->id.'/messages/'.$message->id)
        ->assertNotFound();
});

test('cannot delete message twice', function () {
    $user = User::factory()->create();
    $chat = Chat::factory()->create();
    $chat->users()->attach($user);

    $message = Message::factory()->create([
        'chat_id' => $chat->id,
        'user_id' => $user->id,
    ]);

    $this->actingAs($user)->deleteJson('/chats/'.$chat->id.'/messages/'.$message->id)
        ->assertNoContent();

    $this->actingAs($user)->deleteJson('/chats/'.$chat->id.'/messages/'.$message->id)
        ->assertNotFound();
});
