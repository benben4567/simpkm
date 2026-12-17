<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;

// password_sim (kredensial sistem lain yang diberikan admin ke mahasiswa) dienkripsi di database.
// Model Student memakai cast 'encrypted', jadi tampilan tetap menampilkan nilai aslinya.
class EncryptPasswordSimOnStudents extends Migration
{
    public function up()
    {
        // Hasil enkripsi > 255 karakter untuk password panjang. sqlite (test) tidak membatasi panjang varchar.
        if (DB::getDriverName() === 'mysql') {
            DB::statement('ALTER TABLE students MODIFY password_sim TEXT NULL');
        }

        DB::table('students')->whereNotNull('password_sim')->where('password_sim', '!=', '')->orderBy('id')
            ->each(function ($row) {
                DB::table('students')->where('id', $row->id)->update(['password_sim' => Crypt::encryptString($row->password_sim)]);
            });
    }

    public function down()
    {
        DB::table('students')->whereNotNull('password_sim')->where('password_sim', '!=', '')->orderBy('id')
            ->each(function ($row) {
                DB::table('students')->where('id', $row->id)->update(['password_sim' => Crypt::decryptString($row->password_sim)]);
            });
    }
}
