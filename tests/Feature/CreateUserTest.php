<?php

namespace Tests\Feature;

use App\Actions\CreateUserAction;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class CreateUserTest extends TestCase
{
    use RefreshDatabase;

    private function input(array $changes = []): array
    {
        return array_replace_recursive([
            'name' => 'Sara Example',
            'email' => 'sara@example.com',
            'password' => 'password123',
            'profile_data' => ['bio' => 'Developer', 'location' => 'Lahore'],
        ], $changes);
    }

    public function test_it_creates_a_user_with_a_profile(): void
    {
        $this->postJson('/api/users', $this->input())
            ->assertCreated()
            ->assertJsonPath('user.email', 'sara@example.com')
            ->assertJsonPath('profile.bio', 'Developer');

        $user = User::sole();
        $this->assertSame('Lahore', $user->profile->location);
    }

    public function test_the_password_is_hashed_and_never_returned(): void
    {
        $this->postJson('/api/users', $this->input())->assertJsonMissingPath('user.password');

        $this->assertTrue(Hash::check('password123', User::sole()->password));
    }

    public function test_no_user_is_left_behind_when_the_profile_fails(): void
    {
        // The database refuses a profile without a bio, after the user was already inserted.
        $data = $this->input();
        $data['profile_data']['bio'] = null;

        try {
            app(CreateUserAction::class)->handle($data);
            $this->fail('The profile should have been refused.');
        } catch (QueryException) {
            $this->assertDatabaseCount('users', 0);
            $this->assertDatabaseCount('profiles', 0);
        }
    }

    public function test_an_email_can_be_used_only_once(): void
    {
        User::factory()->create(['email' => 'sara@example.com']);

        $this->postJson('/api/users', $this->input())->assertJsonValidationErrorFor('email');

        $this->assertDatabaseCount('users', 1);
    }

    #[DataProvider('wrongInput')]
    public function test_wrong_input_is_refused(array $changes, string $field): void
    {
        $this->postJson('/api/users', $this->input($changes))
            ->assertUnprocessable()
            ->assertJsonValidationErrorFor($field);

        $this->assertDatabaseCount('users', 0);
    }

    public static function wrongInput(): array
    {
        return [
            'no name' => [['name' => ''], 'name'],
            'not an email' => [['email' => 'sara'], 'email'],
            'short password' => [['password' => '1234567'], 'password'],
            'no bio' => [['profile_data' => ['bio' => '']], 'profile_data.bio'],
            'bio longer than the column' => [['profile_data' => ['bio' => str_repeat('a', 256)]], 'profile_data.bio'],
            'no location' => [['profile_data' => ['location' => '']], 'profile_data.location'],
        ];
    }
}
