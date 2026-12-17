<?php

namespace App\Models;

use App\Traits\Uuids;
use Illuminate\Database\Eloquent\Model;

class Proposal extends Model
{
    use Uuids;
    protected $fillable = ['period_id', 'skema', 'judul', 'status', 'file', 'file_url', 'file_path'];

    public function period()
    {
        return $this->belongsTo(Period::class);
    }

    public function students()
    {
        return $this->belongsToMany(Student::class)->withPivot('jabatan')->withTimestamps();
    }

    public function teachers()
    {
        return $this->belongsToMany(Teacher::class)->withPivot('jabatan')->withTimestamps();
    }

    public function pembimbing()
    {
        return $this->belongsToMany(Teacher::class)->wherePivot('jabatan', 'Pembimbing');
    }

    public function ketua()
    {
        return $this->belongsToMany(Student::class)->wherePivot('jabatan', 'Ketua');
    }

    public function anggota()
    {
        return $this->belongsToMany(Student::class)->wherePivot('jabatan', 'Anggota');
    }

    public function reviewer()
    {
        return $this->belongsToMany(Teacher::class)->wherePivot('jabatan', 'reviewer');
    }

    public function reviews()
    {
        return $this->hasMany(Review::class);
    }

    // Nama file unggahan: SKEMA_7-kata-judul_SUFFIX.pdf
    public static function fileName($skema, $judul, $suffix)
    {
        $title = preg_replace('/[^a-z0-9]+/', '-', strtolower(\Illuminate\Support\Str::words((string) $judul, 7, '')));

        return $skema . '_' . trim($title, '-') . '_' . $suffix . '.pdf';
    }

    public function scopeLolos($query)
    {
        return $query->where('status', '=', 'lolos');
    }
}
