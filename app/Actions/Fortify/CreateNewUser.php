<?php

namespace App\Actions\Fortify;

use App\Models\User;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Laravel\Fortify\Contracts\CreatesNewUsers;
use Laravel\Jetstream\Jetstream;
use Spatie\Permission\Models\Role;

class CreateNewUser implements CreatesNewUsers
{
    use PasswordValidationRules;

    /**
     * Create a newly registered user.
     *
     * @param  array<string, string>  $input
     */
    public function create(array $input): User
    {
        $input['username'] = strtolower(trim((string) ($input['username'] ?? '')));

        if (blank($input['password'] ?? null) && blank($input['password_confirmation'] ?? null)) {
            $encrypted = Storage::disk('local')->get('private/new-user-password.enc');
            if ($encrypted) {
                $input['password'] = Crypt::decryptString($encrypted);
                $input['password_confirmation'] = $input['password'];
            }
        }

        Validator::make($input, [
            'name' => ['required', 'string', 'max:255'],
            'username' => ['required', 'string', 'max:50', 'alpha_dash', 'unique:users,username'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users'],
            'password' => $this->passwordRules(),
            'terms' => Jetstream::hasTermsAndPrivacyPolicyFeature() ? ['accepted', 'required'] : '',
        ])->validate();

        $defaultRoleId = Role::query()
            ->whereRaw('LOWER(name) = ?', ['user'])
            ->value('id');

        return User::create([
            'name' => $input['name'],
            'username' => $input['username'],
            'email' => $input['email'],
            'role_id' => $defaultRoleId,
            'password' => Hash::make($input['password']),
        ]);
    }
}
