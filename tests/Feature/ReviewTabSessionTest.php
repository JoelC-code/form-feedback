<?php

use App\Service\SupabaseAuth;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('review login is isolated to the tab that authenticated', function () {
    $signedInTab = '7c4c6a9c-a852-4a56-a489-d4f2e981a220';
    $guestTab = '88039a88-6c77-41e1-9c35-4fef78c213ba';

    $this->mock(SupabaseAuth::class)
        ->shouldReceive('signIn')
        ->once()
        ->with('fan@example.com', 'password123')
        ->andReturn([
            'id' => '302d46b8-fd9c-46c9-90f2-7f57151d3289',
            'email' => 'fan@example.com',
            'name' => 'Concert Fan',
        ]);

    $this->post(route('auth.login'), [
        'email' => 'fan@example.com',
        'password' => 'password123',
        'tab_id' => $signedInTab,
    ])->assertRedirect(route('home', ['tab_id' => $signedInTab]).'#reviews');

    $this->get(route('home', ['tab_id' => $signedInTab]))
        ->assertOk()
        ->assertSee('Concert Fan')
        ->assertSee('user-rating-');

    $this->get(route('home'))
        ->assertOk()
        ->assertSee('Want to join in?')
        ->assertDontSee('Concert Fan');

    $this->withHeader('X-Tab-Id', $signedInTab)
        ->get(route('reviews.account'))
        ->assertOk()
        ->assertSee('Concert Fan');

    $this->withHeader('X-Tab-Id', $guestTab)
        ->get(route('reviews.account'))
        ->assertOk()
        ->assertSee('Want to join in?')
        ->assertDontSee('Concert Fan');

    $this->withHeader('X-Tab-Id', $guestTab)
        ->post(route('reviews.store'), [
            'rating' => 5,
            'body' => 'Amazing show',
            'tab_id' => $guestTab,
        ])
        ->assertRedirect(route('home', ['tab_id' => $guestTab]).'#reviews');

    $this->assertDatabaseCount('user_ratings', 0);
});
