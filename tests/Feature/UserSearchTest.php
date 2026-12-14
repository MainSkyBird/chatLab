<?php

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Sequence;
use Illuminate\Foundation\Testing\RefreshDatabase;

use function PHPUnit\Framework\assertCount;

pest()->use(RefreshDatabase::class);

test('the users were found', function () {
    $user = User::factory()->create();
    $participants = User::factory(30)
        ->state(new Sequence(
            function (Sequence $sequence) {
                if ($sequence->index < 10) {
                    return ['name' => 'Test User'];
                } elseif ($sequence->index < 20) {
                    return ['name' => 'Alexa Potter'];
                }

                return ['name' => 'Some Stranger'];
            }
        ))
        ->create();

    $participantsData = $participants->map(function ($participant) {
        return ['id' => $participant->id, 'name' => $participant->name];
    })->toArray();

    $filteredParticipants = array_filter($participantsData, function ($participant) {
        return str_contains($participant['name'], 'Tes');
    });

    $this->actingAs($user)->getJson('users?search=Tes')
        ->assertExactJsonStructure([
            'data' => [
                '*' => [
                    'id', 'name',
                ],
            ],
        ])
        ->assertJson([
            'data' => $filteredParticipants,
        ])
        ->assertOk();
});

test('users did not match', function () {
    $user = User::factory()->create();
    User::factory(30)
        ->state(new Sequence(
            function (Sequence $sequence) {
                if ($sequence->index < 10) {
                    return ['name' => 'Test User'];
                } elseif ($sequence->index < 20) {
                    return ['name' => 'Alexa Potter'];
                }

                return ['name' => 'Some Stranger'];
            }
        ))
        ->create();

    $this->actingAs($user)->getJson('users?search=Xray')
        ->assertJson([
            'data' => [],
        ])
        ->assertOk();
});

test('do not return own profile', function () {
    $user = User::factory()->create(['name' => 'Owner Jonson']);
    $user2 = User::factory()->create(['name' => 'Belicia Jontana']);

    $this->actingAs($user)->getJson('users?search=Jon')
        ->assertJson([
            'data' => [
                ['id' => $user2->id, 'name' => $user2->name],
            ],
        ])
        ->assertOk();

    $this->assertDatabaseCount('users', 2);
});

test('found more than 20 users', function () {
    $user = User::factory()->create();
    $participants = User::factory(30)
        ->state(new Sequence(
            function (Sequence $sequence) {
                if ($sequence->index < 25) {
                    return ['name' => 'Test User'];
                }

                return ['name' => 'Some Stranger'];
            }
        ))
        ->create();

    $participantsData = $participants->map(function ($participant) {
        return ['id' => $participant->id, 'name' => $participant->name];
    })->toArray();

    $filteredParticipants = array_filter($participantsData, function ($participant) {
        return str_contains($participant['name'], 'Tes');
    });

    $limitedParticipants = array_slice($filteredParticipants, 0, 20);

    $response = $this->actingAs($user)->getJson('users?search=Tes')
        ->assertJson([
            'data' => $limitedParticipants,
        ])
        ->assertOk();

    assertCount(20, $response->json('data'));
});

test('search word is unprocessable', function ($searchWord) {
    $user = User::factory()->create();

    $this->actingAs($user)->getJson('users?search='.$searchWord)
        ->assertUnprocessable();
})->with([
    'too short' => 'T',
    'required' => '',
    'too long' => 'Te'.str_repeat('a', 50),
]);

test('search parameter is absent', function () {
    $user = User::factory()->create();
    $this->actingAs($user)->getJson('users')
        ->assertUnprocessable();
});

test('guest can not search', function () {
    $this->actingAsGuest()->getJson('users?search=Tes')
        ->assertUnauthorized();
});
