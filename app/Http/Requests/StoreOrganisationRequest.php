<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreOrganisationRequest extends FormRequest
{
    public function rules(): array
    {
        return ['name' => ['required', 'string', 'min:2', 'max:120']];
    }
}
