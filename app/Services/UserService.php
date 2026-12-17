<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class UserService
{
    public function showAll($role)
    {
        switch ($role) {
            case 'teacher':
                $users = User::role('teacher')->with('teacher.major')->get();
                break;
            case 'student':
                $users = User::role('student')->with('student.major')->get();
                break;
            default:
                $users = User::role($role)->get();
                break;
        }
        return $users;
    }

    public function show($role, $id)
    {
        switch ($role) {
            case 'admin':
                $user = User::whereId($id)->first();
                break;
            case 'student':
                $user = User::whereId($id)->with('student')->first();
                break;
            case 'teacher':
                $user = User::whereId($id)->with('teacher')->first();
                break;
            default:
                break;
        }

        return $user;
    }

    public function update($data, $role)
    {
        $user = User::whereId($data['id'] ?? null)->first();
        if (!$user) {
            return ['success' => false, 'data' => null, 'msg' => 'Data tidak ditemukan', 'code' => 404];
        }

        if (!empty($data['password'])) {
            $data['password'] = Hash::make($data['password']);
            $user->update($data);
        } else {
            // Role dikelola spatie (tidak ada kolom users.role): cek lewat hasRole.
            if ($user->hasRole('admin')) {
                $admin = User::role('admin')->where('status', 'aktif')->count();
                if ($admin < 2 && $user->status == 'aktif' && ($data['status'] ?? null) == "nonaktif") {
                    $res = [
                        'success' => false,
                        'data' => null,
                        'msg' => 'Minimal 1 admin harus aktif.',
                        'code' => 422
                    ];
                    return $res;
                } else {
                    unset($data['password']);
                    $user->update($data);
                }
            } else {
                unset($data['password']);
                $user->update($data);
            }
        }

        // update table teacher
        switch ($role) {
            case 'teacher':
                $data = [
                    'major_id' => $data['major'],
                    'nama' => $data['name'],
                    'tempat_lahir' => $data['tempat'],
                    'tgl_lahir' => $data['tgl'],
                    'no_hp' => $data['no_hp'],
                    'jk' => $data['jk']
                ];
                $user->teacher()->update($data);
                break;
            case 'student':
                $data = [
                    'major_id' => $data['major'],
                    'nim' => $data['nim'],
                    'nama' => $data['name'],
                    'tempat_lahir' => $data['tempat'],
                    'tgl_lahir' => $data['tgl'],
                    'no_hp' => $data['no_hp'],
                    'jk' => $data['jk']
                ];
                $user->student()->update($data);
                break;
            default:
                break;
        }

        // Send back response
        if ($user) {
            if ($role == 'student') {
                $user = DB::table('users')
                    ->join('students', 'users.id', '=', 'students.user_id')
                    ->select('users.*', 'students.nama', 'students.nim')
                    ->get();
            } elseif ($role == 'teacher') {
                $user = DB::table('users')
                    ->join('teachers', 'users.id', '=', 'teachers.user_id')
                    ->join('majors', 'majors.id', '=', 'teachers.major_id')
                    ->select('users.*', 'teachers.nama', 'teachers.nidn', 'majors.*')
                    ->get();
            } else {
                $user = User::role($role)->get();
            }

            $res = [
                'success' => true,
                'data' => $user,
                'msg' => 'Data berhasil disimpan',
                'code' => 201
            ];

            return $res;

        } else {

            $res = [
                'success' => false,
                'data' => null,
                'msg' => 'Data gagal disimpan',
                'code' => 500
            ];
            return $res;

        }
    }

    public function showSim($id)
    {
        $student = optional(User::role('student')->find($id))->student;
        if (!$student) {
            return ['success' => false, 'data' => null, 'msg' => 'Data tidak ditemukan', 'code' => 404];
        }

        if ($student->username_sim) {
            return [
                'success' => true,
                'data' => ['username_sim' => $student->username_sim, 'password_sim' => $student->password_sim],
                'msg' => 'Data ditemukan',
                'code' => 200
            ];
        }

        return [
            'success' => true,
            'data' => ['username_sim' => '072026' . $student->nim],
            'msg' => 'Data belum dibuat',
            'code' => 200
        ];
    }

    public function updateSim($data)
    {
        $validator = \Illuminate\Support\Facades\Validator::make($data, [
            'id' => 'required',
            'username_sim' => 'required|string|max:100',
            'password_sim' => 'required|string|max:100',
        ]);
        if ($validator->fails()) {
            return ['success' => false, 'data' => $validator->errors(), 'msg' => 'Data tidak valid', 'code' => 422];
        }

        $student = optional(User::role('student')->find($data['id']))->student;
        if (!$student) {
            return ['success' => false, 'data' => null, 'msg' => 'Data tidak ditemukan', 'code' => 404];
        }

        $student->update(['username_sim' => $data['username_sim'], 'password_sim' => $data['password_sim']]);

        return [
            'success' => true,
            'data' => null,
            'msg' => 'Data berhasil diupdate',
            'code' => 201
        ];
    }
}
