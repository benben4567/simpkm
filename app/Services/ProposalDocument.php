<?php

namespace App\Services;

use App\Models\Proposal;

/**
 * Form Penilaian & Berita Acara (.doc dari template RTF di public/template). Dipakai admin, dosen, mahasiswa.
 * Placeholder yang dipakai template: [KETUA] [NIM] [PRODI] [EMAIL] [PENDAMPING] [JUDUL] [REVIEWER]
 * [NIDNREVIEWER] [PEMBUKAAN] [PENDANAAN] [SKEMA]. Data kosong diisi '-' (bukan error 500).
 */
class ProposalDocument
{
    public static function form(Proposal $proposal)
    {
        $ketua = $proposal->ketua->first();

        return self::render("template/{$proposal->skema}.rtf", [
            '[KETUA]' => optional($ketua)->nama,
            '[NIM]' => optional($ketua)->nim,
            '[PRODI]' => optional(optional($ketua)->major)->full_name,
            '[EMAIL]' => optional(optional($ketua)->user)->email,
            '[PENDAMPING]' => optional($proposal->pembimbing->first())->nama,
            '[JUDUL]' => $proposal->judul,
            '[REVIEWER]' => optional($proposal->reviewer->first())->nama,
        ], 'FORM_' . $proposal->skema);
    }

    public static function berita(Proposal $proposal)
    {
        if ($proposal->skema == 'PKM-GFK') {
            $template = 'template/BA-GFK.rtf';
        } elseif (in_array($proposal->skema, ['PKM-AI', 'PKM-GT'])) {
            $template = 'template/BA-GT-AI.rtf';
        } else {
            $template = 'template/BA-5Bidang.rtf';
        }
        $tahun = optional($proposal->period)->tahun;
        $reviewer = $proposal->reviewer->first();

        return self::render($template, [
            '[PEMBUKAAN]' => $tahun,
            '[PENDANAAN]' => $tahun ? $tahun + 1 : null,
            '[KETUA]' => optional($proposal->ketua->first())->nama,
            '[PENDAMPING]' => optional($proposal->pembimbing->first())->nama,
            '[JUDUL]' => $proposal->judul,
            '[SKEMA]' => $proposal->skema,
            '[REVIEWER]' => optional($reviewer)->nama,
            '[NIDNREVIEWER]' => optional($reviewer)->nidn,
        ], 'BA_' . $proposal->skema);
    }

    private static function render($template, array $data, $prefix)
    {
        // skema berasal dari input pengguna: hanya nama file sederhana di public/template.
        if (!preg_match('#^template/[A-Za-z0-9-]+\.rtf$#', $template)) {
            return back()->with('error', 'Skema usulan tidak valid.');
        }
        $prefix = preg_replace('/[^A-Za-z0-9_-]/', '', $prefix);

        $path = public_path($template);
        if (!is_file($path)) {
            // Skema baru (mis. PKM-RE, PKM-GFT) belum punya template Form Penilaian.
            return back()->with('error', 'Template ' . basename($template) . ' belum tersedia. Hubungi admin.');
        }

        // Escape karakter khusus RTF supaya nama/judul tidak merusak dokumen.
        $values = array_map(function ($v) {
            $v = ($v === null || $v === '') ? '-' : (string) $v;
            return str_replace(['\\', '{', '}'], ['\\\\', '\\{', '\\}'], $v);
        }, $data);

        $doc = str_replace(array_keys($values), array_values($values), file_get_contents($path));

        return response($doc, 200, [
            'Content-Type' => 'application/msword',
            'Content-Disposition' => 'inline; filename="' . $prefix . '_' . uniqid() . '.doc"',
        ]);
    }
}
