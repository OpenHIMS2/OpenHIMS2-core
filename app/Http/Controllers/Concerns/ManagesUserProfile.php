<?php

namespace App\Http\Controllers\Concerns;

use App\Models\User;
use Illuminate\Http\Request;

/**
 * Shared profile handling for the admin and unit-admin "create/edit user"
 * forms: the same validation rules, the same scalar fields, and one place
 * that stores the uploaded picture (mirrors ProfileController's own upload).
 */
trait ManagesUserProfile
{
    /** Validation rules for the profile fields both forms collect. */
    protected function profileFieldRules(): array
    {
        return [
            'phone'           => ['nullable', 'string', 'max:20'],
            'age'             => ['nullable', 'integer', 'min:0', 'max:150'],
            'gender'          => ['nullable', 'in:male,female,other'],
            'specialty'       => ['nullable', 'string', 'max:100'],
            'qualification'   => ['nullable', 'string', 'max:200'],
            'registration_no' => ['nullable', 'string', 'max:50'],
            'profile_image'   => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ];
    }

    /**
     * The scalar profile values (image is stored separately, after the user exists).
     * Age has no column of its own — it is stored as a rough DOB (today minus that
     * many years), so the record keeps a single, comparable date of birth.
     */
    protected function profileFieldValues(Request $request): array
    {
        $values = $request->only([
            'phone', 'gender', 'specialty', 'qualification', 'registration_no',
        ]);

        $age = $request->input('age');
        $values['dob'] = ($age === null || $age === '')
            ? null
            : now()->subYears((int) $age)->format('Y-m-d');

        return $values;
    }

    /** Store an uploaded picture on the user, replacing any previous one. */
    protected function storeProfileImage(Request $request, User $user): void
    {
        if (! $request->hasFile('profile_image')) {
            return;
        }

        $dir = public_path('profile_images');
        if (! is_dir($dir)) {
            mkdir($dir, 0755, true);
        }

        if ($user->profile_image && file_exists($dir . '/' . $user->profile_image)) {
            unlink($dir . '/' . $user->profile_image);
        }

        $filename = 'user_' . $user->id . '_' . time() . '.' . $request->file('profile_image')->getClientOriginalExtension();
        $request->file('profile_image')->move($dir, $filename);

        $user->update(['profile_image' => $filename]);
    }
}
