<?php

use App\Models\Chat;
use App\Models\Message;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

pest()->use(RefreshDatabase::class);

test('user edits own message', function () {
    $user = User::factory()->create();
    $chat = Chat::factory()->create();
    $chat->users()->attach($user);
    $originMessage = Message::factory()->create([
        'chat_id' => $chat->id,
        'user_id' => $user->id,
        'body' => 'test message',
    ]);

    $this->actingAs($user)->patchJson('chats/'.$chat->id.'/messages/'.$originMessage->id, [
        'body' => 'altered message',
    ])
        ->assertExactJsonStructure([
            'data' => [
                'id', 'user_id', 'body', 'created_at',
            ],
        ])
        ->assertJsonPath('data.body', 'altered message')->assertOk();

    $this->assertDatabaseHas('messages', [
        'id' => $originMessage->id,
        'body' => 'altered message',
    ]);
});

test('user cannot edit other user\'s messages', function () {
    $user1 = User::factory()->create();
    $user2 = User::factory()->create();
    $chat = Chat::factory()->create();
    $chat->users()->attach([$user1, $user2]);

    $messageFromUser1 = Message::factory()->create([
        'chat_id' => $chat->id,
        'user_id' => $user1->id,
        'body' => 'test message',
    ]);

    $this->actingAs($user2)->patchJson('chats/'.$chat->id.'/messages/'.$messageFromUser1->id, [
        'body' => 'altered message',
    ])->assertForbidden();

    $this->assertDatabaseHas('messages', [
        'id' => $messageFromUser1->id,
        'body' => 'test message',
    ]);
});

test('user cannot edit message after leaving chat', function () {
    $user = User::factory()->create();
    $chat = Chat::factory()->create();
    $chat->users()->attach($user);

    $originMessage = Message::factory()->create([
        'chat_id' => $chat->id,
        'user_id' => $user->id,
        'body' => 'test message',
    ]);

    $chat->users()->detach($user);

    $this->actingAs($user)->patchJson('chats/'.$chat->id.'/messages/'.$originMessage->id, [
        'body' => 'altered message',
    ])
        ->assertForbidden();

    $this->assertDatabaseHas('messages', [
        'id' => $originMessage->id,
        'body' => 'test message',
    ]);
});

test('guest cannot edit other user\'s messages', function () {
    $chat = Chat::factory()->create();
    $originMessage = Message::factory()->create([
        'chat_id' => $chat->id,
        'body' => 'test message',
    ]);

    $this->actingAsGuest()->patchJson('chats/'.$chat->id.'/messages/'.$originMessage->id, [
        'body' => 'altered message',
    ])->assertUnauthorized();

    $this->assertDatabaseHas('messages', [
        'id' => $originMessage->id,
        'body' => 'test message',
    ]);
});

test('message does not exist', function () {
    $user = User::factory()->create();
    $chat = Chat::factory()->create();
    $chat->users()->attach($user);

    $this->actingAs($user)->patchJson('chats/'.$chat->id.'/messages/999', [
        'body' => 'altered message',
    ])->assertNotFound();

});

test('message belongs to another chat', function () {
    $user = User::factory()->create();
    $chat = Chat::factory()->create();
    $chat->users()->attach($user);
    $chat2 = Chat::factory()->create();
    $chat2->users()->attach($user);

    $originMessage = Message::factory()->create([
        'chat_id' => $chat->id,
        'user_id' => $user->id,
        'body' => 'test message',
    ]);

    $this->actingAs($user)->patchJson('chats/'.$chat2->id.'/messages/'.$originMessage->id, [
        'body' => 'altered message',
    ])->assertNotFound();
});

test('message wrong body', function ($body) {
    $user = User::factory()->create();
    $chat = Chat::factory()->create();
    $chat->users()->attach($user);
    $originMessage = Message::factory()->create([
        'chat_id' => $chat->id,
        'user_id' => $user->id,
        'body' => 'test message',
    ]);

    $this->actingAs($user)->patchJson('chats/'.$chat->id.'/messages/'.$originMessage->id, [
        'body' => $body,
    ])->assertUnprocessable();
})->with([
    'empty body' => '',
    'over limit body' => str_repeat('a', 5001),
]);

test('user cannot modify protected message fields', function ($parameter) {
    $user = User::factory()->create();
    $chat = Chat::factory()->create();
    $chat->users()->attach($user);
    $originMessage = Message::factory()->create([
        'chat_id' => $chat->id,
        'user_id' => $user->id,
        'body' => 'test message',
    ]);

    $this->actingAs($user)->patchJson('chats/'.$chat->id.'/messages/'.$originMessage->id, [
        'body' => 'altered message',
        $parameter => 2,
    ])->assertOk();

    $this->assertDatabaseHas('messages', [
        'id' => $originMessage->id,
        'chat_id' => $chat->id,
        'user_id' => $user->id,
        'body' => 'altered message',
    ]);

})->with([
    'user_id' => 'user_id',
    'chat_id' => 'chat_id',
]);
