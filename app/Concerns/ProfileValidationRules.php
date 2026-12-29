<?php

namespace App\Concerns;

use App\Enums\BloodGroup;
use App\Models\User;
use App\Support\BangladeshPhone;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Unique;

trait ProfileValidationRules
{
    /**
     * Get the validation rules used to validate user profiles.
     *
     * @return array<string, array<int, Unique|ValidationRule|array<mixed>|string|Closure>>
     */
    protected function profileRules(?int $userId = null): array
    {
        return [
            'name' => $this->nameRules(),
            'email' => $this->emailRules($userId),
            'phone' => $this->phoneRules($userId),
            'blood_group' => ['nullable', Rule::enum(BloodGroup::class)],
            'division' => ['required', 'string', Rule::in(array_keys(config('bd_locations.divisions')))],
            'district' => ['required', 'string', $this->districtRule()],
            'upazila' => ['nullable', 'string', 'max:100'],
            'latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180'],
        ];
    }

    /**
     * Get the validation rules used to validate user names.
     *
     * @return array<int, Unique|ValidationRule|array<mixed>|string>
     */
    protected function nameRules(): array
    {
        return ['required', 'string', 'max:255'];
    }

    /**
     * Get the validation rules used to validate user emails.
     *
     * @return array<int, Unique|ValidationRule|array<mixed>|string>
     */
    protected function emailRules(?int $userId = null): array
    {
        return [
            'required',
            'string',
            'email',
            'max:255',
            $userId === null
                ? Rule::unique(User::class)
                : Rule::unique(User::class)->ignore($userId),
        ];
    }

    /**
     * Phone must be a valid BD mobile number and unique among users.
     * The value is normalised to 01XXXXXXXXX before it is saved.
     *
     * @return array<int, Unique|ValidationRule|array<mixed>|string|Closure>
     */
    protected function phoneRules(?int $userId = null): array
    {
        return [
            'required',
            'string',
            function (string $attribute, mixed $value, Closure $fail): void {
                if (! BangladeshPhone::isValid((string) $value)) {
                    $fail('Enter a valid Bangladeshi mobile number, such as 017XXXXXXXX.');
                }
            },
            $userId === null
                ? Rule::unique(User::class, 'phone')
                : Rule::unique(User::class, 'phone')->ignore($userId),
        ];
    }

    /**
     * The district must belong to the division the user picked.
     */
    protected function districtRule(): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail): void {
            $division = request()->input('division');
            $districts = config('bd_locations.divisions.'.$division, []);

            if (! in_array($value, $districts, true)) {
                $fail('The selected district does not belong to the chosen division.');
            }
        };
    }
}
