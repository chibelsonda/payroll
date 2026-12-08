<?php

namespace App\Features\Attendance\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ImportAttendanceLogsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'file' => 'required|file|mimes:csv,txt',
        ];
    }
}
