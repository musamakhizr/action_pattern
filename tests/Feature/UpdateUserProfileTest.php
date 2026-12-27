<?php

namespace Tests\Feature;

use App\Actions\UpdateUserProfile;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UpdateUserProfileTest extends TestCase
{
    use RefreshDatabase;

    private function userWithProfile(): User
    {
        $user = User::factory()->create(['name' => 'Old name', 'email' => 'old@example.com']);
        $user->profile()->create(['bio' => 'Old bio', 'location' => 'Lahore']);

        return $user;
    }

    private function input(array $changes = []): array
    {
        return array_replace([
            'name' => 'New name',
            'email' => 'new@example.com',
            'profile_data' => ['bio' => 'New bio', 'location' => 'Karachi'],
        ], $changes);
    }

    public function test_it_updates_the_user_and_the_profile(): void
    {
        $user = $this->userWithProfile();
        $token = $user->createToken('test')->plainTextToken;

        $this->withToken($token)->putJson("/api/users/{$user->id}", $this->input())
            ->assertOk()
            ->assertJsonPath('user.name', 'New name')
            ->assertJsonPath('user.profile.bio', 'New bio');

        $this->assertDatabaseHas('users', ['id' => $user->id, 'email' => 'new@example.com']);
        $this->assertDatabaseCount('profiles', 1);
        $this->assertDatabaseHas('profiles', ['user_id' => $user->id, 'bio' => 'New bio', 'location' => 'Karachi']);
    }

    public function test_the_profile_stays_when_it_is_not_sent(): void
    {
        $user = $this->userWithProfile();

        $this->actingAs($user, 'sanctum')
            ->putJson("/api/users/{$user->id}", ['name' => 'New name', 'email' => 'old@example.com'])
            ->assertOk();

        $this->assertSame('New name', $user->fresh()->name);
        $this->assertSame('Old bio', $user->fresh()->profile->bio);
    }

    public function test_it_creates_the_profile_when_there_is_none(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user, 'sanctum')->putJson("/api/users/{$user->id}", $this->input())->assertOk();

        $this->assertSame('New bio', $user->fresh()->profile->bio);
    }

    public function test_the_name_is_not_changed_when_the_profile_fails(): void
    {
        $user = $this->userWithProfile();

        try {
            app(UpdateUserProfile::class)->handle($user, $this->input([
                'profile_data' => ['bio' => null, 'location' => 'Karachi'],
            ]));
            $this->fail('The profile should have been refused.');
        } catch (QueryException) {
            $this->assertSame('Old name', $user->fresh()->name);
            $this->assertSame('Old bio', $user->fresh()->profile->bio);
        }
    }

    public function test_a_visitor_cannot_update_anyone(): void
    {
        $user = $this->userWithProfile();

        $this->putJson("/api/users/{$user->id}", $this->input())->assertUnauthorized();

        $this->assertSame('Old name', $user->fresh()->name);
    }

    public function test_a_user_cannot_update_someone_else(): void
    {
        $user = $this->userWithProfile();

        $this->actingAs(User::factory()->create(), 'sanctum')
            ->putJson("/api/users/{$user->id}", $this->input())
            ->assertForbidden();

        $this->assertSame('Old name', $user->fresh()->name);
    }

    public function test_the_email_of_someone_else_is_refused(): void
    {
        $user = $this->userWithProfile();
        User::factory()->create(['email' => 'taken@example.com']);

        $this->actingAs($user, 'sanctum')
            ->putJson("/api/users/{$user->id}", $this->input(['email' => 'taken@example.com']))
            ->assertJsonValidationErrorFor('email');
    }

    public function test_a_profile_cannot_be_moved_to_someone_else(): void
    {
        $user = $this->userWithProfile();
        $other = User::factory()->create();
        $data = $this->input(['profile_data' => ['bio' => 'New bio', 'location' => 'Karachi', 'user_id' => $other->id]]);

        $this->actingAs($user, 'sanctum')
            ->putJson("/api/users/{$user->id}", $data)
            ->assertJsonValidationErrorFor('profile_data');

        app(UpdateUserProfile::class)->handle($user, $data);
        $this->assertNull($other->fresh()->profile);
    }
}
