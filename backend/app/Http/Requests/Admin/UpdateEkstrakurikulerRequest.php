<?php

namespace App\Http\Requests\Admin;

use App\Models\Guru;
use App\Models\User;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateEkstrakurikulerRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Gabungkan pilihan pembina menjadi tautan dan satu kolom `pembina`:
     * - `guru:{id}` → guru aktif tersebut.
     * - `user:{id}` → akun pelatih luar berrole `pembina` tanpa record guru.
     * - `__luar__` → pakai `pembina_manual` (pembina luar tanpa akun).
     * - selain itu → tanpa pembina.
     *
     * @return array{pembina_guru_id: int|string|null, pembina_user_id: int|string|null, pembina: string|null}
     */
    protected function prepareForValidation(): void
    {
        [$guruId, $userId, $pembina] = $this->resolvePembina();

        $this->merge([
            'pembina_guru_id' => $guruId,
            'pembina_user_id' => $userId,
            'pembina' => $pembina,
        ]);
    }

    private function resolvePembina(): array
    {
        $pilih = trim((string) $this->input('pembina_pilih', ''));

        if (str_starts_with($pilih, 'guru:')) {
            $raw = substr($pilih, 5);

            if (! ctype_digit($raw)) {
                return ['invalid', null, null];
            }

            $guru = Guru::whereKey((int) $raw)->first();
            $tetapDitautkan = $guru !== null
                && ($guru->is_aktif || $guru->id === $this->route('ekstrakurikuler')->pembina_guru_id);

            return [$tetapDitautkan ? $guru->id : (int) $raw, null, $tetapDitautkan ? $guru->nama : null];
        }

        if (str_starts_with($pilih, 'user:')) {
            $raw = substr($pilih, 5);

            if (! ctype_digit($raw)) {
                return [null, 'invalid', null];
            }

            $user = User::find((int) $raw);
            $eligible = $user !== null
                && (($user->hasRole('pembina') && ! Guru::where('user_id', $user->id)->exists())
                    || $user->id === $this->route('ekstrakurikuler')->pembina_user_id);

            return [null, $eligible ? $user->id : (int) $raw, $eligible ? $user->name : null];
        }

        if ($pilih === '__luar__') {
            $manual = trim((string) $this->input('pembina_manual', ''));

            return [null, null, $manual === '' ? null : $manual];
        }

        return [null, null, null];
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $id = $this->route('ekstrakurikuler')->id;

        return [
            'kode' => ['required', 'string', 'max:20', 'alpha_dash', 'unique:ekstrakurikulers,kode,'.$id],
            'nama' => ['required', 'string', 'max:255'],
            'pembina_pilih' => ['nullable', 'string', 'max:255'],
            'pembina_manual' => ['nullable', 'string', 'max:255', 'required_if:pembina_pilih,__luar__'],
            'pembina_guru_id' => ['nullable', 'integer', Rule::exists('gurus', 'id'), function (string $attribute, mixed $value, \Closure $fail): void {
                $guru = Guru::find($value);

                if ($guru === null || (! $guru->is_aktif && $guru->id !== $this->route('ekstrakurikuler')->pembina_guru_id)) {
                    $fail('Guru yang dipilih sudah tidak aktif.');
                }
            }],
            'pembina_user_id' => ['nullable', 'integer', Rule::exists('users', 'id'), function (string $attribute, mixed $value, \Closure $fail): void {
                $user = User::find($value);
                $tetapDitautkan = $user !== null && $user->id === $this->route('ekstrakurikuler')->pembina_user_id;

                if (! $tetapDitautkan && ($user === null || ! $user->hasRole('pembina') || Guru::where('user_id', $user->id)->exists())) {
                    $fail('Akun yang dipilih bukan pelatih luar yang aktif.');
                }
            }],
            'pembina' => ['nullable', 'string', 'max:255'],
            'jadwal' => ['nullable', 'string', 'max:255'],
            'deskripsi' => ['nullable', 'string'],
            'is_aktif' => ['required', 'boolean'],
        ];
    }
}
