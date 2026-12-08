<?php

namespace App\Features\Allowance\Http\Requests;

use App\Http\Requests\Concerns\ConvertsUuidsToIds;
use Illuminate\Foundation\Http\FormRequest;

class StoreEmployeeAllowanceRequest extends FormRequest
{
    use ConvertsUuidsToIds;

    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'employee_uuid' => 'required|string|exists:employees,uuid',
            'employee_id' => 'required|exists:employees,id',
            'type' => 'required|string|in:transport,meal,housing,medical,other',
            'description' => 'nullable|string|max:255',
            'amount' => 'required|numeric|min:0',
            'effective_from' => 'nullable|date',
            'effective_to' => 'nullable|date|after_or_equal:effective_from',
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge($this->convertUuidsToIds($this->all()));
    }

    public function validated($key = null, $default = null): array
    {
        $validated = parent::validated($key, $default);

        if (is_array($validated)) {
            unset($validated['employee_uuid']);
        }

        return $validated;
    }
}
