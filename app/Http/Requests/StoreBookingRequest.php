<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

/**
 * A customer's booking request from the provider profile page.
 *
 * Whether the time is still free is checked by BookingController, inside a database lock.
 */
class StoreBookingRequest extends FormRequest
{
    /**
     * Bookings can be made up to this many days ahead.
     */
    public const MAX_DAYS_AHEAD = 90;

    /**
     * The route's role:customer middleware already limits who gets here.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'service_id' => ['required', 'integer'],
            'date' => [
                'required',
                'date_format:Y-m-d',
                'after_or_equal:today',
                'before_or_equal:'.now()->addDays(self::MAX_DAYS_AHEAD)->toDateString(),
            ],
            'time' => ['required', 'date_format:H:i'],
            'phone' => ['required', 'string', 'max:20', 'regex:/^(?=(?:\D*\d){7})[\d\s()+\-.]+$/'],
            'location' => ['nullable', 'string', 'min:3', 'max:200', 'required_without:lat'],
            'lat' => ['nullable', 'numeric', 'between:-90,90', 'required_with:lng'],
            'lng' => ['nullable', 'numeric', 'between:-180,180', 'required_with:lat'],
            'notes' => ['nullable', 'string', 'max:500'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        $phone = 'Please enter a valid phone number so the provider can reach you.';
        $location = 'Please enter the location where the service is needed, or use your current location.';

        return [
            'service_id.required' => 'Please choose a service.',
            'date.required' => 'Please choose a date.',
            'date.date_format' => 'Please choose a date.',
            'date.after_or_equal' => 'Please choose today or a later date.',
            'date.before_or_equal' => 'Bookings can be made up to '.self::MAX_DAYS_AHEAD.' days ahead.',
            'time.required' => 'Please pick a time.',
            'time.date_format' => 'Please pick a time.',
            'phone.required' => $phone,
            'phone.regex' => $phone,
            'phone.max' => $phone,
            'location.required_without' => $location,
            'location.min' => $location,
            'lat.*' => 'Your pinned location could not be read. Please pin it again or type the address.',
            'lng.*' => 'Your pinned location could not be read. Please pin it again or type the address.',
        ];
    }
}
