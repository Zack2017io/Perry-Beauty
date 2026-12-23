<?php

namespace Modules\Reviews\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Modules\Core\Services\CustomerMedia;
use Modules\Reviews\Enums\RatingAspect;

class ReviewRequest extends FormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:100'],
            'rating' => ['required', 'integer', 'between:1,5'],
            'aspects' => ['nullable', 'array:'.implode(',', array_column(RatingAspect::cases(), 'value'))],
            'aspects.*' => ['integer', 'between:1,5'],
            'body' => ['required', 'string', 'max:5000'],
            'consent' => ['accepted'],
            ...CustomerMedia::rules(),
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'rating.required' => 'Choose a number of stars.',
            'body.required' => 'Write a few words about the product.',
            'consent.accepted' => 'We need your permission to show your review.',
        ];
    }

    /** @return array{name: string, rating: int, aspects: array<string, int>, body: string} */
    public function values(): array
    {
        return [
            ...$this->safe(['name', 'body']),
            'rating' => $this->integer('rating'),
            'aspects' => array_map(intval(...), $this->validated('aspects') ?? []),
        ];
    }
}
