<?php

namespace App\Actions\Fortify;

use App\Http\Requests\Staff\DonorRequest;
use App\Models\User;
use App\Services\DonorService;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Laravel\Fortify\Contracts\CreatesNewUsers;

/**
 * Self-registration. It always creates a donor: the user, the donor role and
 * the donor profile in one transaction (SPEC §5 Accounts).
 */
class CreateNewUser implements CreatesNewUsers
{
    use PasswordValidationRules;

    public function __construct(private DonorService $donors) {}

    /**
     * Validate and create a newly registered user.
     *
     * @param  array<string, string>  $input
     *
     * @throws ValidationException
     */
    public function create(array $input): User
    {
        $validated = Validator::make(
            $input,
            [
                'name' => ['required', 'string', 'max:255'],
                'email' => ['required', 'string', 'email', 'max:255', Rule::unique(User::class)],
                'password' => $this->passwordRules(),
                ...DonorRequest::profileRules(),
            ],
            attributes: [...DonorRequest::fieldNames(), 'password' => __('auth.password')],
        )->validate();

        $donor = $this->donors->register($validated, $validated['password']);

        return $donor->user()->firstOrFail();
    }
}
