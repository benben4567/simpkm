<?php

namespace App\Services;

/**
 * Ambil file lama dari Google Drive berdasarkan file ID (format kolom `file`: "folderId/fileId").
 * Hanya dipakai perintah simpkm:migrate-drive. Kredensial: config filesystems.disks.google.
 */
class LegacyDriveFetcher
{
    private $drive;

    private function drive()
    {
        if (!$this->drive) {
            $cfg = config('filesystems.disks.google');
            $client = new \Google_Client();
            $client->setClientId($cfg['clientId']);
            $client->setClientSecret($cfg['clientSecret']);
            $token = $client->fetchAccessTokenWithRefreshToken($cfg['refreshToken']);
            if (isset($token['error'])) {
                throw new \RuntimeException('Kredensial Google Drive ditolak: ' . $token['error'] . ' ' . ($token['error_description'] ?? ''));
            }
            $this->drive = new \Google_Service_Drive($client);
        }

        return $this->drive;
    }

    // ['name' => nama file di Drive]; melempar exception bila tidak bisa diakses.
    public function metadata($fileId)
    {
        $f = $this->drive()->files->get($fileId, ['fields' => 'id,name,trashed', 'supportsAllDrives' => true]);

        return ['name' => $f->getName(), 'trashed' => (bool) $f->getTrashed()];
    }

    public function content($fileId)
    {
        $res = $this->drive()->files->get($fileId, ['alt' => 'media', 'supportsAllDrives' => true]);

        return (string) $res->getBody();
    }
}
