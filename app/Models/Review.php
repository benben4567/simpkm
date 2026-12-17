<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Review extends Model
{
    protected $fillable = ['user_id', 'type', 'description', 'file', 'file_url', 'file_path', 'acc'];

    public function proposal()
    {
        return $this->belongsTo(Proposal::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Review untuk tombol unduh. $id = ID review, atau UUID proposal ("Download Proposal ACC"):
     * review ACC terbaru, kalau belum ada ACC -> review pertama (pengajuan awal).
     */
    public static function forDownload($id)
    {
        if (!is_scalar($id)) {
            return null;
        }
        if (!\Illuminate\Support\Str::isUuid((string) $id)) {
            return static::find($id);
        }

        return static::where('proposal_id', $id)->where('acc', 1)->latest()->first()
            ?? static::where('proposal_id', $id)->oldest()->first();
    }
}
