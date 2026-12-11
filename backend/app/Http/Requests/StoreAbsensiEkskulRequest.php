<?php

namespace App\Http\Requests;

use App\Models\AbsensiEkskul;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreAbsensiEkskulRequest extends FormRequest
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
            'tanggal' => ['required', 'date', 'before_or_equal:today'],
            'rows' => ['nullable', 'array'],
            'rows.*.status' => ['required_with:rows', Rule::in(AbsensiEkskul::STATUS)],
            'rows.*.keterangan' => ['nullable', 'string', 'max:255'],
        ];
    }
}
