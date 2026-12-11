<?php

namespace App\Http\Requests\Siswa;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class StorePendaftaranEkskulRequest extends FormRequest
{
    public function authorize(): bool
    {
        $siswa = auth()->user()?->siswa;

        return $siswa !== null && $siswa->is_aktif;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [];
    }
}
