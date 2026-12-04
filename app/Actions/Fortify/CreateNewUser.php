<?php

namespace App\Actions\Fortify;

use App\Models\Family;
use App\Models\User;
use App\Support\PhotoStorage;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use Laravel\Fortify\Contracts\CreatesNewUsers;
use Throwable;

/**
 * Satu-satunya tempat logika pendaftaran orang tua.
 * Dipakai oleh API (POST /api/v1/auth/register). Pendaftaran web Fortify dimatikan.
 *
 * - Akun langsung aktif (disetujui otomatis).
 * - Foto wajib.
 * - Tanpa invite_code: membuat keluarga baru, pendaftar menjadi kepala keluarga.
 * - Dengan invite_code: bergabung ke keluarga yang ada sebagai anggota.
 */
class CreateNewUser implements CreatesNewUsers
{
    use PasswordValidationRules;

    public function create(array $input): User
    {
        Validator::make($input, [
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:150', 'unique:users,email'],
            'phone' => ['nullable', 'string', 'max:20', 'unique:users,phone'],
            'password' => $this->passwordRules(),
            'photo' => ['required', ...PhotoStorage::RULES],
            'family_name' => ['nullable', 'string', 'max:100'],
            'invite_code' => ['nullable', 'string', 'max:12'],
        ], PhotoStorage::MESSAGES + $this->passwordMessages() + [
            'email.unique' => 'Email sudah terdaftar.',
            'phone.unique' => 'Nomor HP sudah terdaftar.',
        ])->validate();

        $family = null;
        if (! empty($input['invite_code'])) {
            $family = Family::where('invite_code', strtoupper(trim($input['invite_code'])))->first();
            if (! $family) {
                throw ValidationException::withMessages(['invite_code' => 'Kode undangan keluarga tidak ditemukan.']);
            }
        }

        $photoPath = PhotoStorage::store($input['photo'], 'users');

        try {
            return DB::transaction(function () use ($input, $family, $photoPath) {
                $user = User::create([
                    'name' => $input['name'],
                    'email' => strtolower($input['email']),
                    'phone' => $input['phone'] ?? null,
                    'password' => $input['password'],
                    'photo_path' => $photoPath,
                    'role' => User::ROLE_PARENT,
                    'status' => User::STATUS_ACTIVE,
                ]);

                if (! $family) {
                    $family = Family::create([
                        'name' => $input['family_name'] ?? 'Keluarga '.$input['name'],
                        'head_user_id' => $user->id,
                        'invite_code' => Family::generateInviteCode(),
                    ]);
                }

                $user->forceFill(['family_id' => $family->id, 'last_login_at' => now()])->save();

                return $user;
            });
        } catch (Throwable $e) {
            PhotoStorage::delete($photoPath);
            throw $e;
        }
    }
}
