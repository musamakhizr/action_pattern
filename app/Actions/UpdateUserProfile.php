<?php

namespace App\Actions;

use App\Models\User;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;

class UpdateUserProfile
{
    /**
     * Update the account and, when it is sent, the profile. Both are saved or neither is.
     */
    public function handle(User $user, array $data): User
    {
        return DB::transaction(function () use ($user, $data) {
            $user->update(Arr::only($data, ['name', 'email']));

            if (isset($data['profile_data'])) {
                $user->profile()->updateOrCreate([], Arr::only($data['profile_data'], ['bio', 'location']));
            }

            return $user->load('profile');
        });
    }
}
