<?php

namespace App\Http\Requests\Stars;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Carbon;

class ScheduleStarRequest extends FormRequest
{
    use KnowsVersionSeen;

    /** What toISOString() gives in a browser: always in UTC, so that the time cannot be misread. */
    private const string FORMAT = 'Y-m-d\TH:i:s.v\Z';

    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [
            'scheduled_for' => [
                'bail', 'required', 'string', 'date_format:'.self::FORMAT,
                'after:now', 'before_or_equal:'.now()->addYear()->toIso8601String(),
            ],
            'seen' => $this->seenRules(),
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'scheduled_for.after' => __('Choose a time in the future.'),
            'scheduled_for.before_or_equal' => __('Choose a date within one year.'),
            // Last: the first key that matches wins, even over an exact one.
            'scheduled_for.*' => __('Choose a date and a time.'),
        ];
    }

    public function scheduledFor(): Carbon
    {
        return Carbon::parse($this->string('scheduled_for')->toString())->startOfSecond();
    }
}
