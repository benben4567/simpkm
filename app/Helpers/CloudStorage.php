<?php

namespace App\Helpers;

use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

/**
 * File proposal & review di S3 (cloudhost). Kolom baru: file_path (key S3) + file_url.
 * Kolom lama `file`: ID Google Drive (sudah tidak bisa diakses) atau key S3 hasil putFileAs lama.
 */
class CloudStorage
{
    protected static $path = 'simpkm';

    // File proposal berisi data mahasiswa: private, diakses lewat signed URL.
    public static function upload($pathName, $fileContent, $fileName, $visibility = 'private')
    {
        // Objek file (UploadedFile) harus dikirim sebagai isi: put() menganggap path sebagai folder dan memberi nama acak.
        if ($fileContent instanceof \SplFileInfo) {
            $fileContent = file_get_contents($fileContent->getRealPath());
        }

        if (empty(pathinfo($fileName, PATHINFO_EXTENSION))) {
            $fileName .= '.pdf';
        }

        $path = self::$path . '/' . trim($pathName, '/') . '/' . ltrim($fileName, '/');

        try {
            if (!Storage::cloud()->put($path, $fileContent, ['visibility' => $visibility])) {
                throw new \Exception("Failed to upload file to S3");
            }

            return [
                'status' => true,
                'path' => $path,
                'full_path' => $path,
                'url' => Storage::cloud()->url($path),
            ];
        } catch (\Exception $e) {
            Log::error("CloudStorage upload failed: " . $e->getMessage());
            return [
                'status' => false,
                'error' => $e->getMessage()
            ];
        }
    }

    // Simpan file upload ke folder temp untuk diproses job UploadReview; return path lengkap.
    public static function toTemp($uploadedFile)
    {
        $dir = storage_path('app/temp_proposal_review');
        if (!is_dir($dir)) {
            mkdir($dir, 0755, true);
        }
        $name = \Illuminate\Support\Str::random(10) . '.pdf';
        $uploadedFile->move($dir, $name);

        return $dir . '/' . $name;
    }

    // $fileName boleh dengan atau tanpa prefix 'simpkm/' (file_path tersimpan sudah berprefix).
    public static function deleteFile($fileName)
    {
        $key = strpos($fileName, self::$path . '/') === 0 ? $fileName : self::$path . '/' . ltrim($fileName, '/');

        return Storage::cloud()->delete($key);
    }

    // Hapus file proposal + semua file review-nya (dipanggil sebelum proposal dihapus; review ikut terhapus via cascade).
    public static function deleteProposalFiles($proposal)
    {
        foreach ($proposal->reviews()->get()->push($proposal) as $record) {
            try {
                if ($record->file_path) {
                    self::deleteFile($record->file_path);
                } elseif ($record->file && Storage::cloud()->exists($record->file)) {
                    Storage::cloud()->delete($record->file);
                }
            } catch (\Exception $e) {
                Log::warning("CloudStorage deleteProposalFiles: " . $e->getMessage());
            }
        }
    }

    /**
     * Response unduh untuk Review/Proposal. Signed URL 10 menit, berlaku untuk objek private maupun public lama.
     * File lama Google Drive tidak bisa diambil -> kembali dengan pesan.
     */
    public static function downloadResponse($record)
    {
        if ($record && $record->file_path) {
            return redirect()->away(Storage::cloud()->temporaryUrl($record->file_path, now()->addMinutes(10)));
        }

        if ($record && $record->file && Storage::cloud()->exists($record->file)) {
            return Storage::cloud()->download($record->file, basename($record->file));
        }

        return back()->with('error', 'File tidak tersedia. File lama (Google Drive) belum dipindahkan, silahkan hubungi admin.');
    }
}
