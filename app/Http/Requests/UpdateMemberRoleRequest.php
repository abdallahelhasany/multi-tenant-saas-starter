<?php

namespace App\Http\Requests;

use App\Tenancy\CurrentTenant;
use App\Tenancy\Roles;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateMemberRoleRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('update', $this->route('membership'));
    }

    public function rules(): array
    {
        return ['role' => ['required', Rule::in(Roles::assignableBy(app(CurrentTenant::class)->role()))]];
    }
}
