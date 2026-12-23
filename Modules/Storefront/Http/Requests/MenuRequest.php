<?php

namespace Modules\Storefront\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Modules\Storefront\Enums\MenuPlace;
use Modules\Storefront\Models\MenuLink;

class MenuRequest extends FormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'links' => ['present', 'array', 'max:60'],
            'links.*' => ['array:place,label,url'],
            'links.*.place' => ['required', Rule::enum(MenuPlace::class)],
            'links.*.label' => ['required', 'string', 'max:50'],
            'links.*.url' => ['required', 'string', 'max:255', MenuLink::URL_RULE],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'links.*.label.required' => 'Enter a name.',
            'links.*.url.required' => 'Enter an address.',
            'links.*.url.regex' => 'Start with / for a page of this shop, or https:// for another site.',
        ];
    }
}
