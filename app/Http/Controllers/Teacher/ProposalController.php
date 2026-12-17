<?php

namespace App\Http\Controllers\Teacher;

use App\Helpers\CloudStorage;
use App\Helpers\ResponseFormatter;
use App\Http\Controllers\Controller;
use App\Jobs\UploadReview;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use App\Models\Teacher;
use App\Models\Proposal;
use App\Models\Period;
use App\Models\Review;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

class ProposalController extends Controller
{
    /**
     * Proposal yang terhubung dengan dosen login (pivot proposal_teacher), atau null.
     * $reviewerOnly = true untuk aksi reviewer: upload review, ACC, form penilaian, berita acara.
     * Data pivot berisi 'Reviewer' sedangkan relasi model memakai 'reviewer'; dibandingkan huruf kecil.
     */
    private function teacherProposal($id, $reviewerOnly = false)
    {
        $teacherId = optional(Auth::user()->teacher)->id;

        return Proposal::whereKey($id)
            ->whereHas('teachers', function ($q) use ($teacherId, $reviewerOnly) {
                $q->where('teachers.id', $teacherId);
                if ($reviewerOnly) {
                    $q->whereRaw('LOWER(proposal_teacher.jabatan) = ?', ['reviewer']);
                }
            })->first();
    }

    public function index(Request $request)
    {
        $periods = Period::all()->sortByDesc('tahun');
        $now = $periods->first();

        if ($now) {
            if ($request->input('periode')) {
                $periode = $request->input('periode');
                $now = Period::where('id', $periode)->first();

                $teacher = Teacher::with([
                    'proposals' => function ($q) use ($now) {
                        $q->where('period_id', $now->id);
                        $q->wherePivot('jabatan', '=', 'Pembimbing')->get();
                    }
                ])->whereId(Auth::user()->teacher->id)->first();

                return view('pages.teacher.proposal', compact('teacher', 'periods', 'now', 'periode'));
            } else {
                // Only show if jabatan == Pembimbing
                $teacher = Teacher::with([
                    'proposals' => function ($q) use ($now) {
                        $q->where('period_id', $now->id);
                        $q->wherePivot('jabatan', '=', 'Pembimbing')->get();
                    }
                ])->whereId(Auth::user()->teacher->id)->first();
            }
        } else {
            $teacher = Teacher::with([
                'proposals' => function ($q) use ($now) {
                    $q->wherePivot('jabatan', '=', 'Pembimbing')->get();
                }
            ])->whereId(Auth::user()->teacher->id)->first();
        }

        return view('pages.teacher.proposal', compact('teacher', 'periods', 'now'));
    }

    public function show(Request $request, $id)
    {
        $proposal = $this->teacherProposal($id);
        if (!$proposal) {
            return response()->json(['success' => false, 'msg' => 'Data not found.'], 404);
        }
        $ketua = $proposal->ketua->first();
        $pembimbing = $proposal->pembimbing->first();
        $reviewer = $proposal->reviewer->first();
        $anggota = $proposal->anggota->toArray();
        if ($request->ajax()) {
            if ($proposal) {
                return response()->json([
                    'success' => true,
                    'data' => [
                        'proposal' => $proposal,
                        'ketua' => $ketua,
                        'pembimbing' => $pembimbing,
                        'reviewer' => $reviewer,
                        'anggota' => $anggota
                    ],
                ]);
            } else {
                return response()->json([
                    'success' => false,
                    'msg' => 'Data not found.'
                ], 404);
            }
        }
    }

    public function review(Request $request)
    {
        $periods = Period::all()->sortByDesc('tahun');
        $now = $periods->first();

        if ($now) {
            if ($request->input('periode')) {
                $periode = $request->input('periode');
                $now = Period::where('id', $periode)->first();

                $teacher = Teacher::with([
                    'proposals' => function ($q) use ($now) {
                        $q->where('period_id', $now->id);
                        $q->wherePivot('jabatan', 'reviewer')->get();
                    }
                ])->whereId(Auth::user()->teacher->id)->first();

                return view('pages.teacher.reviewer', compact('teacher', 'periods', 'now', 'periode'));
            } else {
                // Only show if jabatan == Reviewer
                $teacher = Teacher::with([
                    'proposals' => function ($q) use ($now) {
                        $q->where('period_id', $now->id);
                        $q->wherePivot('jabatan', 'reviewer')->get();
                    }
                ])->whereId(Auth::user()->teacher->id)->first();
            }
        } else {
            // Only show if jabatan == Reviewer
            $teacher = Teacher::with([
                'proposals' => function ($q) use ($now) {
                    $q->wherePivot('jabatan', '!=', 'Pembimbing')->get();
                }
            ])->whereId(Auth::user()->teacher->id)->first();
        }

        return view('pages.teacher.reviewer', compact('teacher', 'periods', 'now'));
    }

    public function reviewer($id)
    {
        $proposal = $this->teacherProposal($id) ?? abort(404);
        $proposal->load('reviews.user');
        $periode = $proposal->period;
        $ketua = $proposal->ketua->first();
        $pembimbing = $proposal->pembimbing->first();
        $reviewer = $proposal->reviewer->first();
        $anggota = $proposal->anggota->toArray();

        return view('pages.teacher.reviewer_detail', compact('proposal', 'periode', 'ketua', 'pembimbing', 'reviewer', 'anggota'));
    }

public function reviewerStore(Request $request)
{
    $validator = Validator::make($request->all(), [
        'id_proposal' => 'required|exists:proposals,id',
        'deskripsi' => 'required|string',
        'file' => 'required|file|mimes:pdf|max:5120',
        'acc' => 'sometimes|boolean'
    ]);

    if ($validator->fails()) {
        return ResponseFormatter::error(null, $validator->errors(), 422);
    }

    if ($denied = $this->reviewerGuard($request->id_proposal)) {
        return $denied;
    }

    try {
        // Persiapkan direktori temp
        $tempDir = storage_path('app/temp_proposal_review');
        if (!file_exists($tempDir)) {
            mkdir($tempDir, 0755, true);
        }

        // Simpan file sementara
        $tempFilename = Str::random(10) . '.pdf';
        $tempPath = $tempDir . '/' . $tempFilename;

        $request->file('file')->move($tempDir, $tempFilename);

        // Dispatch job
        UploadReview::dispatch(
            [
                'id' => auth()->user()->id,
                'roles' => auth()->user()->getRoleNames()[0]
            ],
            $tempPath,
            $request->id_proposal,
            $request->deskripsi,
            $request->input('acc', 0)
        );

        return ResponseFormatter::success(null, 'Review sedang diproses', 202);

    } catch (\Exception $e) {
        Log::error("ProposalController::reviewerStore() " . $e->getMessage(), [
            'user_id' => auth()->id(),
            'proposal_id' => $request->id_proposal
        ]);
        return ResponseFormatter::error(null, 'Terjadi kesalahan saat memproses review', 500);
    }
}

    public function reviewerAcc(Request $request)
    {
        if($request->acc == "1") {
            $request->merge(['acc' => true]);
        }
        try {
            $validator = Validator::make($request->all(), [
                'file' => 'required|file|mimes:pdf|max:5120',
                'id_proposal' => 'required',
            ]);

            if ($validator->fails()) {
                return ResponseFormatter::error(null, $validator->errors(), 422);
            }

            if ($denied = $this->reviewerGuard($request->id_proposal)) {
                return $denied;
            }

            if (!is_dir(storage_path('app/temp_proposal_review'))) {
                mkdir(storage_path('app/temp_proposal_review'), 0755, true);
            }

            $tempFilename = Str::random(10) . '.pdf';
            $tempPath = storage_path('app/temp_proposal_review/' . $tempFilename);

            $request->file('file')->move(storage_path('app/temp_proposal_review'), $tempFilename);
            UploadReview::dispatch(['id' => auth()->user()->id, 'roles' => auth()->user()->getRoleNames()[0]], $tempPath, $request->id_proposal, $request->input('deskripsi'), $request->input('acc'));

            return ResponseFormatter::success(null, 'Data Berhasil disimpan', 201);
        } catch (\Exception $e) {
            Log::error("ProposalController::reviewerAcc() " . $e->getMessage());
            return ResponseFormatter::error(null, 'Data Gagal disimpan', 500);
        }
    }

    // Upload review & ACC: hanya reviewer proposal ini, dan belum di-ACC.
    private function reviewerGuard($proposalId)
    {
        $proposal = $this->teacherProposal($proposalId, true);
        if (!$proposal) {
            return ResponseFormatter::error(null, 'Hanya reviewer proposal ini yang dapat mengunggah review.', 403);
        }
        if ($proposal->status == 'selesai') {
            return ResponseFormatter::error(null, 'Proposal sudah di-ACC.', 409);
        }
        return null;
    }

    public function download(Request $request)
    {
        $proposal = $this->teacherProposal($request->id, true) ?? abort(404);
        $skema = $proposal->skema;

        $data = array(
            '[KETUA]' => $proposal->ketua->first()->nama,
            '[NIM]' => $proposal->ketua->first()->nim,
            '[PRODI]' => $proposal->ketua->first()->major->full_name,
            '[EMAIL]' => $proposal->ketua->first()->user->email,
            '[PENDAMPING]' => $proposal->pembimbing->first()->nama,
            '[JUDUL]' => $proposal->judul,
            '[REVIEWER]' => $proposal->reviewer->first()->nama,
        );

        $this->exportForm($data, $skema);
    }

    public function download2(Request $request)
    {
        $proposal = $this->teacherProposal($request->id, true) ?? abort(404);
        $periode = $proposal->period->tahun;
        $skema = $proposal->skema;

        $data = array(
            '[PEMBUKAAN]' => $proposal->period->tahun,
            '[PENDANAAN]' => $periode + 1,
            '[KETUA]' => $proposal->ketua->first()->nama,
            '[PENDAMPING]' => $proposal->pembimbing->first()->nama,
            '[JUDUL]' => $proposal->judul,
            '[SKEMA]' => $proposal->skema,
            '[REVIEWER]' => $proposal->reviewer->first()->nama,
            '[NIDNREVIEWER]' => $proposal->reviewer->first()->nidn,
        );

        $this->exportBerita($data, $skema);
    }

    public function downloadProposal(Request $request)
    {
        $review = Review::forDownload($request->id);
        if (!$review || !$this->teacherProposal($review->proposal_id)) {
            abort(404);
        }

        return CloudStorage::downloadResponse($review);
    }

    public function exportBerita($data, $skema)
    {
        if ($skema == 'PKM-GFK') {
            $file = public_path('template/BA-GFK.rtf');
        } elseif ($skema == 'PKM-AI' || $skema == 'PKM-GT') {
            $file = public_path('template/BA-GT-AI.rtf');
        } else {
            $file = public_path('template/BA-5Bidang.rtf');
        }

        $rand = uniqid();
        $nama_file = 'BA_' . $rand . '.doc';

        return \WordTemplate::export($file, $data, $nama_file);
    }

    public function exportForm($data, $skema)
    {
    $filePath = public_path('template/' . $skema . '.rtf');

    if (!file_exists($filePath)) {
        throw new \Exception("Template file not found: " . $filePath);
    }

    $rand = uniqid();
    $nama_file = 'FORM_' . $skema . '_' . $rand . '.doc';

    return \WordTemplate::export($filePath, $data, $nama_file);
    }

    public function print(Request $request)
    {
        if ($request->input('jenis') == 'usulan') {
            $teacher = Teacher::with([
                'proposals' => function ($q) {
                    $q->wherePivot('jabatan', '=', 'Pembimbing')->get();
                }
            ])->whereId(Auth::user()->teacher->id)->first();

            $period = $teacher->proposals->first();
            $tahun = $period->period->tahun;

            return view('pages.teacher.print_usulan', compact('teacher', 'tahun'));

        } else {
            $teacher = Teacher::with([
                'proposals' => function ($q) {
                    $q->wherePivot('jabatan', '!=', 'Pembimbing')->get();
                }
            ])->whereId(Auth::user()->teacher->id)->first();

            $period = $teacher->proposals->first();
            $tahun = $period->period->tahun;
            return view('pages.teacher.print_reviewer', compact('teacher', 'tahun'));
        }



    }
}
