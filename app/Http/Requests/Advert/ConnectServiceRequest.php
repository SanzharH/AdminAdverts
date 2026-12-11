<?php

namespace App\Http\Requests\Advert;

use App\Enums\ServiceType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ConnectServiceRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('manageServices', $this->route('advert'));
    }

    public function rules(): array
    {
        return [
            'type' => ['required', Rule::enum(ServiceType::class)],
        ];
    }

    public function attributes(): array
    {
        return ['type' => 'услуга'];
    }

    public function serviceType(): ServiceType
    {
        return ServiceType::from($this->validated('type'));
    }
}
