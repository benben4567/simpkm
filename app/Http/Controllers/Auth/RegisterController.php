<?php

namespace App\Http\Controllers\Auth;

use App\Helpers\ResponseFormatter;
use App\Http\Controllers\Controller;
use App\Models\Major;
use App\Models\Student;
use App\Models\User;
use App\Notifications\ActivateAccount;
use App\Services\GetStudentService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Symfony\Component\HttpKernel\Exception\HttpException;

/**
 * Registrasi mahasiswa:
 * 1. Cek NIM ke Siakad (checkNim) -> tampilkan data, email & HP di-mask.
 * 2. Daftar (register) -> buat akun pending (nonaktif, belum verifikasi), kirim link aktivasi ke email Siakad.
 * 3. Klik link (showActivate/activate) -> buat password -> akun aktif.
 * Email salah/kosong? Mahasiswa perbarui email di Siakad lalu daftar ulang: link dikirim ulang ke email terbaru.
 */
class RegisterController extends Controller
{
    public function __construct()
    {
        $this->middleware('guest');
        $this->middleware('throttle:10,1')->only(['checkNim', 'register', 'activate']);
    }

    public function showRegistrationForm()
    {
        return view('auth.register2');
    }

    public function checkNim(Request $request)
    {
        try {
            [$siakad, $prodi] = $this->lookup($request->input('angkatan'), $request->input('nim'));

            return ResponseFormatter::success([
                'nim' => $siakad['nim'],
                'nama' => $siakad['nama_mahasiswa'],
                'prodi' => $prodi->kode_prodi . ' - ' . $prodi->jenjang . ' ' . $prodi->nama,
                'telepon' => self::mask($siakad['telepon'] ?? '', 4, 2),
                'email' => self::maskEmail($siakad['email']),
            ], 'Data ditemukan');
        } catch (HttpException $e) {
            return ResponseFormatter::error(null, $e->getMessage(), $e->getStatusCode());
        } catch (\Exception $e) {
            Log::error("RegisterController@checkNim: {$e->getMessage()}");
            return ResponseFormatter::error(null, 'Gagal cek data mahasiswa. Silahkan coba lagi nanti.', 500);
        }
    }

    public function register(Request $request)
    {
        try {
            [$siakad, $prodi, $user] = $this->lookup($request->input('angkatan'), $request->input('nim'));
        } catch (HttpException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        $user = DB::transaction(function () use ($siakad, $prodi, $user) {
            $user = $user ?? new User(['password' => Hash::make(Str::random(40))]);
            $user->fill([
                'username' => $siakad['nim'],
                'name' => trim($siakad['nama_mahasiswa']),
                'email' => $siakad['email'],
                'no_hp' => $siakad['telepon'] ?? null,
                'status' => 'nonaktif',
                'email_verified_at' => null,
            ])->save();

            $user->syncRoles('student');

            $user->student()->updateOrCreate([], [
                'major_id' => $prodi->id,
                'nim' => $siakad['nim'],
                'nama' => ucwords(trim($siakad['nama_mahasiswa'])),
                'jk' => ($siakad['jenis_kelamin'] ?? '') == 'L' ? 'laki' : 'perempuan',
                'tempat_lahir' => $siakad['tempat_lahir'] ?? null,
                'tgl_lahir' => $siakad['tanggal_lahir'] ?? null,
                'no_hp' => $siakad['telepon'] ?? null,
            ]);

            return $user;
        });

        try {
            $user->notify(new ActivateAccount);
        } catch (\Exception $e) {
            Log::error("RegisterController@register mail: {$e->getMessage()}");
            return back()->withInput()->with('error', 'Email aktivasi ke ' . self::maskEmail($user->email) . ' gagal dikirim. Coba lagi beberapa menit lagi. '
                . 'Jika tetap gagal, pastikan email di Siakad benar atau hubungi admin.');
        }

        return redirect()->route('login')->with('status',
            'Link aktivasi dikirim ke ' . self::maskEmail($user->email) . '. Cek inbox/spam, link berlaku 60 menit. '
            . 'Email salah? Perbarui di Siakad lalu daftar ulang.');
    }

    public function showActivate(Request $request, $id, $hash)
    {
        if ($error = $this->activationError($request, $id, $hash)) {
            return redirect()->route('register')->with('error', $error);
        }

        return view('auth.activate', ['user' => User::find($id)]);
    }

    public function activate(Request $request, $id, $hash)
    {
        if ($error = $this->activationError($request, $id, $hash)) {
            return redirect()->route('register')->with('error', $error);
        }

        $request->validate(['password' => ['required', 'string', 'min:8', 'confirmed']]);

        $user = User::find($id);
        $baru = self::isPending($user);
        $user->password = Hash::make($request->password);
        if ($baru) {
            // Aktivasi akun baru. Reset password oleh admin tidak mengubah status (akun yang dinonaktifkan admin tetap nonaktif).
            $user->email_verified_at = now();
            $user->status = 'aktif';
        }
        $user->save();

        return redirect()->route('login')->with('status', ($baru ? 'Akun berhasil diaktifkan.' : 'Password berhasil dibuat.')
            . ' Silahkan login dengan username ' . $user->username . ' dan password baru Anda.');
    }

    /**
     * Ambil & cek data mahasiswa dari Siakad. Gagal -> HttpException berisi pesan untuk user.
     * Return [data siakad, prodi, user pending atau null].
     */
    private function lookup($angkatan, $nim)
    {
        if (!preg_match('/^\d{4}$/', (string) $angkatan) || !preg_match('/^\d{5,20}$/', (string) $nim)) {
            abort(422, 'Angkatan dan NIM wajib diisi dengan benar.');
        }

        $user = User::where('username', $nim)->first();
        if ($user && !self::isPending($user)) {
            abort(409, 'NIM sudah pernah terdaftar. Silahkan login untuk masuk ke sistem.');
        }
        $otherStudent = Student::where('nim', $nim)
            ->when($user, function ($q) use ($user) { $q->where('user_id', '!=', $user->id); });
        if ($otherStudent->exists()) {
            abort(409, 'NIM sudah pernah terdaftar. Hubungi admin.');
        }

        $response = GetStudentService::checkNim($angkatan, $nim);
        if ($response === false) {
            abort(503, 'Tidak dapat mengakses Siakad. Silahkan coba lagi nanti.');
        }

        $siakad = $response['data'] ?? null;
        if (empty($siakad)) {
            abort(404, 'Data tidak ditemukan. Pastikan Tahun Angkatan dan NIM sudah benar.');
        }

        $siakad['email'] = trim($siakad['email'] ?? '');
        if (!filter_var($siakad['email'], FILTER_VALIDATE_EMAIL)) {
            abort(422, 'Email Anda di Siakad kosong atau tidak valid. Perbarui email di Siakad terlebih dahulu, lalu daftar ulang.');
        }

        $emailTaken = User::where('email', $siakad['email'])
            ->when($user, function ($q) use ($user) { $q->where('id', '!=', $user->id); });
        if ($emailTaken->exists()) {
            abort(409, 'Email Siakad Anda sudah dipakai akun lain. Perbarui email di Siakad atau hubungi admin.');
        }

        $prodi = Major::where('kode_prodi', $siakad['kode_prodi'] ?? null)->first();
        if (!$prodi) {
            abort(422, 'Program studi Anda belum terdaftar di SIMPKM. Hubungi admin.');
        }

        return [$siakad, $prodi, $user];
    }

    // Pending = daftar tapi belum aktivasi. Akun dinonaktifkan admin tetap punya email_verified_at, jadi tidak ikut.
    private static function isPending(User $user)
    {
        return $user->email_verified_at === null && $user->status === 'nonaktif';
    }

    private function activationError(Request $request, $id, $hash)
    {
        $user = User::find($id);

        // Link sekali pakai: hash mengikat email + password, jadi berubah setelah password dibuat.
        if (!$request->hasValidSignature() || !$user || !hash_equals($user->activationHash(), (string) $hash)) {
            return 'Link tidak valid, sudah dipakai, atau sudah kedaluwarsa. Minta link baru lewat registrasi ulang atau admin.';
        }

        return null;
    }

    // Endpoint check-nim publik: jangan bocorkan email/telepon utuh.
    private static function mask($value, $head, $tail)
    {
        $value = (string) $value;
        $len = strlen($value);
        if ($len <= $head + $tail) {
            return str_repeat('*', $len);
        }
        return substr($value, 0, $head) . str_repeat('*', $len - $head - $tail) . substr($value, $len - $tail);
    }

    private static function maskEmail($email)
    {
        if (strpos($email, '@') === false) {
            return self::mask($email, 1, 0);
        }
        [$local, $domain] = explode('@', $email, 2);
        // mask 3 karakter terakhir sebelum @
        return self::mask($local, max(0, strlen($local) - 3), 0) . '@' . $domain;
    }
}
