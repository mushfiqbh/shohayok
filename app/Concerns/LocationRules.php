<?php

namespace App\Concerns;

use Closure;

/**
 * Division, district and upazila rules for forms that store a location.
 */
trait LocationRules
{
    /**
     * @return array<string, array<int, mixed>>
     */
    protected function locationRules(): array
    {
        return [
            'division' => ['required', 'string', 'in:'.implode(',', array_keys(config('bd_locations.divisions')))],
            'district' => ['required', 'string', $this->districtInDivision()],
            'upazila' => ['nullable', 'string', 'max:100'],
        ];
    }

    /**
     * @return array<string, array<int, string>>
     */
    protected function coordinateRules(bool $required = false): array
    {
        $rule = $required ? 'required' : 'nullable';

        return [
            'latitude' => [$rule, 'numeric', 'between:-90,90'],
            'longitude' => [$rule, 'numeric', 'between:-180,180'],
        ];
    }

    protected function districtInDivision(): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail): void {
            $districts = config('bd_locations.divisions.'.request()->input('division'), []);

            if (! in_array($value, $districts, true)) {
                $fail('The selected district does not belong to the chosen division.');
            }
        };
    }
}
