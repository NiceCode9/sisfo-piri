<?php

namespace App\Http\Requests;

use App\Models\NilaiEkskul;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreNilaiEkskulRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'semester' => ['required', 'string', Rule::in(NilaiEkskul::SEMESTER)],
            'rows' => ['nullable', 'array'],
            'rows.*.predikat' => ['nullable', Rule::in(array_keys(NilaiEkskul::PREDIKAT))],
        ];
    }
}
