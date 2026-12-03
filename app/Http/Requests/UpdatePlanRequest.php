<?php

namespace App\Http\Requests;

use App\Tenancy\CurrentTenant;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdatePlanRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('manageBilling', app(CurrentTenant::class)->tenant());
    }

    public function rules(): array
    {
        return ['plan' => ['required', Rule::in(array_keys(config('tenancy.plans')))]];
    }
}
