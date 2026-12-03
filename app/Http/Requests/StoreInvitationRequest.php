<?php

namespace App\Http\Requests;

use App\Models\Invitation;
use App\Tenancy\CurrentTenant;
use App\Tenancy\Roles;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class StoreInvitationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return Gate::allows('create', Invitation::class);
    }

    public function rules(): array
    {
        return [
            'email' => ['required', 'email:rfc', 'max:190'],
            'role' => ['required', Rule::in(Roles::assignableBy(app(CurrentTenant::class)->role()))],
        ];
    }
}
