<?php

namespace App\Support;

/**
 * US06: Guided forms.
 *
 * Centralises the human-friendly validation copy used across the forms so the
 * same rule always produces the same contextual message, and the field is
 * referred to by its user-facing name instead of its database column.
 */
final class FormGuidance
{
    /**
     * Contextual messages keyed by Laravel validation rule.
     *
     * @return array<string, string>
     */
    public static function messages(): array
    {
        return [
            'required' => 'Please fill in the :attribute.',
            'string' => 'The :attribute must be text.',
            'email' => 'Enter a valid e-mail address, like name@example.com.',
            'unique' => 'That :attribute is already registered. Try signing in instead.',
            'confirmed' => 'The :attribute confirmation does not match.',
            'min.string' => 'The :attribute must have at least :min characters.',
            'max.string' => 'The :attribute must have at most :max characters.',
            'numeric' => 'Enter the :attribute as a number, for example 1500.00.',
            'gt' => 'The :attribute must be greater than :value.',
            'max.numeric' => 'The :attribute must not exceed :max.',
            'integer' => 'Choose a valid :attribute from the list.',
            'exists' => 'Choose a valid :attribute from the list.',
            'in' => 'Choose a valid :attribute option.',
            'date' => 'Enter a valid :attribute.',
            'after' => 'Choose a :attribute in the future.',
            'before_or_equal' => 'Choose an :attribute no later than :date.',
            'boolean' => 'The :attribute option is not valid.',
            'image' => 'The :attribute must be an image file.',
            'mimes' => 'The :attribute must be a JPG, PNG, WebP or GIF image.',
            'max.file' => 'The :attribute must be smaller than :max KB.',
            'accepted' => 'Please confirm the :attribute.',
            'current_password' => 'The :attribute does not match your account password.',
            'url' => 'Enter a valid http:// or https:// URL for :attribute.',
        ];
    }

    /**
     * User-facing names for the fields shared by the guided forms.
     *
     * @return array<string, string>
     */
    public static function attributes(): array
    {
        return [
            'name' => 'name',
            'email' => 'e-mail address',
            'password' => 'password',
            'password_confirmation' => 'password confirmation',
            'contact_details' => 'contact details',
            'photo' => 'profile photo',
            'remove_photo' => 'remove photo option',
            'title' => 'campaign title',
            'description' => 'campaign description',
            'category_id' => 'category',
            'goal' => 'funding goal (EUR)',
            'deadline' => 'deadline',
            'amount' => 'contribution amount (EUR)',
            'content' => 'content',
            'type' => 'support type',
            'is_anonymous' => 'anonymous option',
            'pay_opening_fee' => 'opening fee payment',
            'confirm_opening_fee' => 'opening fee payment confirmation',
            'reason' => 'reason',
            'status' => 'status',
            'current_password' => 'current password',
            'confirm_delete' => 'account deletion confirmation',
            'media_type' => 'media type',
            'media_file' => 'media file',
            'media_url' => 'media URL',
        ];
    }
}
