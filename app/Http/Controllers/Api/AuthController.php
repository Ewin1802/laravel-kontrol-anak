<?php

namespace App\Http\Controllers\Api;

use Illuminate\Support\Facades\DB;
use App\Actions\Fortify\CreateNewUser;
use App\Http\Controllers\Controller;
use App\Models\Device;
use App\Models\User;
use App\Support\PhotoStorage;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    /**
     * Pendaftaran orang tua (multipart/form-data, field "photo" wajib).
     * Logika lengkapnya ada di App\Actions\Fortify\CreateNewUser:
     * akun langsung aktif, membuat atau bergabung ke keluarga.
     */
    public function register(Request $request, CreateNewUser $creator): JsonResponse
    {
        $request->validate(['device_name' => ['nullable', 'string', 'max:100']]);

        $user = $creator->create($request->all());

        $token = $user->createToken($request->input('device_name', 'flutter-parent'), ['parent'])->plainTextToken;

        return response()->json([
            'message' => 'Pendaftaran berhasil.',
            'token' => $token,
            'user' => $this->userPayload($user->fresh('family')),
        ], 201);
    }

    public function login(Request $request): JsonResponse
    {
        $data = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
            'device_name' => ['nullable', 'string', 'max:100'],
        ]);

        $user = User::where('email', strtolower($data['email']))->first();

        if (! $user || ! $user->isParent() || ! Hash::check($data['password'], $user->password)) {
            throw ValidationException::withMessages(['email' => 'Email atau kata sandi salah.']);
        }

        if (! $user->isActive()) {
            return response()->json(['message' => 'Akun Anda sedang dinonaktifkan. Hubungi admin.'], 403);
        }

        $user->forceFill(['last_login_at' => now()])->save();
        $token = $user->createToken($data['device_name'] ?? 'flutter-parent', ['parent'])->plainTextToken;

        return response()->json([
            'token' => $token,
            'user' => $this->userPayload($user->load('family')),
        ]);
    }

    public function logout(Request $request): JsonResponse
    {
        $request->user()->currentAccessToken()->delete();

        return response()->json(['message' => 'Berhasil keluar.']);
    }

    /**
     * Hapus akun orang tua (wajib menurut kebijakan Google Play).
     * - Anggota biasa: hanya akunnya yang dihapus.
     * - Kepala keluarga dengan anggota lain: peran kepala keluarga pindah ke anggota terlama.
     * - Satu-satunya orang tua: seluruh data keluarga (anak, HP anak, laporan) ikut dihapus.
     * Langganan Google Play tidak berhenti otomatis; orang tua membatalkannya di Play Store.
     */
    public function deleteAccount(Request $request): JsonResponse
    {
        $request->validate(['password' => ['required', 'string']]);
        $user = $request->user();
        if (! Hash::check($request->input('password'), $user->password)) {
            return response()->json([
                'message' => 'Kata sandi salah.',
                'errors' => ['password' => ['Kata sandi salah.']],
            ], 422);
        }

        $familyDeleted = false;
        $hadSubscription = false;

        DB::transaction(function () use ($user, &$familyDeleted, &$hadSubscription) {
            $family = $user->family;
            if ($family) {
                $others = $family->members()->where('id', '!=', $user->id)->orderBy('created_at')->get();
                if ((int) $family->head_user_id === (int) $user->id) {
                    if ($others->isNotEmpty()) {
                        $family->update(['head_user_id' => $others->first()->id]);
                    } else {
                        $hadSubscription = $family->latestEntitledSubscription() !== null;
                        foreach ($family->devices as $device) {
                            $device->tokens()->delete();
                        }
                        foreach ($family->children as $child) {
                            PhotoStorage::delete($child->photo_path);
                        }
                        $user->update(['family_id' => null]);
                        $family->delete();
                        $familyDeleted = true;
                    }
                }
            }

            $user->tokens()->delete();
            PhotoStorage::delete($user->photo_path);
            $user->delete();
        });

        $message = $familyDeleted
            ? 'Akun dan seluruh data keluarga sudah dihapus.'
            : 'Akun Anda sudah dihapus.';
        if ($hadSubscription) {
            $message .= ' Langganan Google Play tidak berhenti otomatis: batalkan di Play Store › Pembayaran & langganan.';
        }

        return response()->json(['message' => $message]);
    }

    public function me(Request $request): JsonResponse
    {
        return response()->json(['user' => $this->userPayload($request->user()->load('family'))]);
    }

    /** Ganti foto profil. Foto tidak bisa dihapus, hanya diganti. */
    public function updatePhoto(Request $request): JsonResponse
    {
        $request->validate(['photo' => ['required', ...PhotoStorage::RULES]], PhotoStorage::MESSAGES);

        $user = $request->user();
        $old = $user->photo_path;
        $user->update(['photo_path' => PhotoStorage::store($request->file('photo'), 'users')]);
        PhotoStorage::delete($old);

        return response()->json(['user' => $this->userPayload($user->load('family'))]);
    }

    private function userPayload(User $user): array
    {
        $isHead = $user->isHeadOfFamily();

        return [
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'phone' => $user->phone,
            'photo_url' => $user->photo_url,
            'status' => $user->status,
            'is_family_head' => $isHead,
            'family' => $user->family ? [
                'id' => $user->family->id,
                'name' => $user->family->name,
                'invite_code' => $user->family->invite_code,
                // SafeKid Premium (berlaku untuk semua orang tua di keluarga).
                'premium' => $user->family->premiumPayload(),
            ] : null,
            // Untuk badge notifikasi di aplikasi kepala keluarga.
            'pending_devices_count' => $isHead
                ? Device::where('family_id', $user->family_id)->where('status', Device::STATUS_PENDING)->count()
                : 0,
            // Permintaan tambahan waktu: semua orang tua di keluarga boleh menjawab.
            'pending_time_requests_count' => $user->family_id
                ? \App\Models\TimeRequest::where('family_id', $user->family_id)
                    ->where('kind', \App\Models\TimeRequest::KIND_REQUEST)
                    ->where('status', \App\Models\TimeRequest::STATUS_PENDING)->count()
                : 0,
            // Permintaan anak untuk keluar dari mode anak.
            'pending_release_count' => $isHead
                ? Device::where('family_id', $user->family_id)
                    ->where('status', Device::STATUS_APPROVED)
                    ->whereNotNull('release_requested_at')->count()
                : 0,
        ];
    }
}
