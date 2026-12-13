<?php

namespace Tests\Feature;

use App\Models\Season;
use App\Models\User;
use App\Notifications\NewUserRegistered;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class NewUserEmailTest extends TestCase
{
    use RefreshDatabase;

    private function register(string $name = 'Newbie'): \Illuminate\Testing\TestResponse
    {
        return $this->post('/register', [
            'player_name' => $name,
            'email' => strtolower($name) . '@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
        ]);
    }

    public function test_owner_is_emailed_when_an_account_is_created(): void
    {
        Notification::fake();
        Season::create(['is_active' => 1]);
        $owner = User::factory()->owner()->create(['player_name' => 'TheOwner']);
        $admin = User::factory()->admin()->create(['player_name' => 'AnAdmin']);

        $this->register()->assertRedirect(route('login'));

        $newbie = User::where('player_name', 'Newbie')->firstOrFail();
        Notification::assertSentTo($owner, NewUserRegistered::class, function ($n) use ($newbie, $owner) {
            $mail = $n->toMail($owner);

            return $n->user->is($newbie)
                && $mail->subject === 'SFL: new account Newbie'
                && in_array('Email: newbie@example.com', $mail->introLines, true)
                && in_array('IP address: 127.0.0.1', $mail->introLines, true)
                && $mail->actionUrl === route('admin.users.edit', $newbie);
        });
        Notification::assertNotSentTo($admin, NewUserRegistered::class);
        Notification::assertCount(1);
    }

    public function test_created_time_is_shown_in_eastern_time(): void
    {
        $owner = User::factory()->owner()->create();
        $winter = User::factory()->create(['created_at' => '2026-12-13 03:08:00']);
        $summer = User::factory()->create(['created_at' => '2026-07-04 16:30:00']);

        $this->assertContains('Created: Sat, Dec 12, 2026 10:08 PM EST', (new NewUserRegistered($winter))->toMail($owner)->introLines);
        $this->assertContains('Created: Sat, Jul 4, 2026 12:30 PM EDT', (new NewUserRegistered($summer))->toMail($owner)->introLines);
    }

    public function test_failed_registration_sends_nothing(): void
    {
        Notification::fake();
        Season::create(['is_active' => 1]);
        User::factory()->owner()->create(['player_name' => 'TheOwner']);

        $this->post('/register', ['player_name' => 'Newbie', 'email' => 'not-an-email', 'password' => 'x', 'password_confirmation' => 'y'])
            ->assertSessionHasErrors();

        Notification::assertNothingSent();
    }

    public function test_mail_failure_does_not_break_sign_up(): void
    {
        Season::create(['is_active' => 1]);
        User::factory()->owner()->create(['player_name' => 'TheOwner']);
        Notification::shouldReceive('send')->once()->andThrow(new \RuntimeException('smtp down'));

        $this->register()->assertRedirect(route('login'));
        $this->assertTrue(User::where('player_name', 'Newbie')->exists());
    }
}
