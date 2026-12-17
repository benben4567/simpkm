<?php

namespace App\Http\Controllers\Student;

use App\Helpers\CloudStorage;
use App\Helpers\ResponseFormatter;
use App\Http\Controllers\Controller;
use App\Jobs\UploadProposal;
use App\Jobs\UploadReview;
use App\Models\RefSkema;
use Illuminate\Http\Request;
use App\Models\Period;
use App\Models\Teacher;
use App\Models\Proposal;
use App\Models\Review;
use App\Models\Student;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Codedge\Fpdf\Facades\Fpdf;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Log;

class ProposalController extends Controller
{
    /**
     * Proposal milik mahasiswa yang login, atau null.
     * $ketuaOnly = true untuk aksi yang mengubah data (edit, hapus, anggota, upload revisi).
     */
    private function ownProposal($id, $ketuaOnly = false)
    {
        $studentId = optional(Auth::user()->student)->id;

        return Proposal::whereKey($id)
            ->whereHas($ketuaOnly ? 'ketua' : 'students', function ($q) use ($studentId) {
                $q->where('students.id', $studentId);
            })->first();
    }

    private static function periodeTutup(Proposal $proposal)
    {
        return optional($proposal->period)->pendaftaran == 'tutup';
    }


    public function index(Request $request)
    {
        $periods = Period::all()->sortByDesc('tahun');
        $now = collect($periods->first());
        $now->put('hash', Crypt::encryptString($now['id']));

        if ($now) {
            if ($request->input('periode')) {
                $periode = $request->input('periode');

                $now = Period::where('id', $periode)->first();
                $now = collect($now);
                $now->put('hash', Crypt::encryptString($now['id']));

                $student = Student::with([
                    'proposals' => function ($q) use ($now) {
                        $q->where('period_id', $now['id']);
                    }
                ])->whereId(Auth::user()->student->id)->first();

                return view('pages.student.proposal', compact('student', 'periods', 'now', 'periode'));
            } else {
                $student = Student::with([
                    'proposals' => function ($q) use ($now) {
                        $q->where('period_id', $now['id']);
                    }
                ])->whereId(Auth::user()->student->id)->first();
            }
        } else {
            $student = Student::whereId(Auth::user()->student->id)->first();
        }


        return view('pages.student.proposal', compact('student', 'periods', 'now'));
    }

    public function show($id)
    {
        $proposal = $this->ownProposal($id) ?? abort(404);
        $members = $proposal->students;
        $pembimbing = $proposal->pembimbing->first();
        $reviewer = $proposal->reviewer->first();
        return view('pages.student.proposal_show', compact('proposal', 'members', 'pembimbing', 'reviewer'));
    }

    public function create(Request $request)
    {
        $id_periode = Crypt::decryptString($request->input('periode'));

        $periode = Period::where('id', $id_periode)->first();
        $teachers = Teacher::all();
        $skema = RefSkema::where('is_aktif', true)->get();
        return view('pages.student.proposal_create', compact('periode', 'teachers', 'skema'));
    }

    public function store(Request $request)
    {
        $this->validate($request, [
            'tahun' => 'required',
            'skema' => 'required',
            'dosen' => 'required',
            'judul' => 'required',
            'file' => 'required|mimes:pdf|max:2048'
        ]);

        try {
            DB::transaction(function () use ($request) {
                $periode = Period::where('tahun', $request->input('tahun'))->firstOrFail();

                // Buat nama file yang unik
                $title = preg_replace('/[^a-z0-9]+/', '-', strtolower(Str::words($request->input('judul'), 7, '')));
                $filename = $request->input('skema') . '_' . $title . '_' . time() . '.pdf';

                // Simpan file sementara
                $tempDir = storage_path('app/temp_proposal');
                if (!file_exists($tempDir)) {
                    mkdir($tempDir, 0755, true);
                }

                $tempFilename = Str::random(10) . '.pdf';
                $tempPath = $tempDir . '/' . $tempFilename;

                // Simpan file dengan cara yang lebih aman
                $request->file('file')->move($tempDir, $tempFilename);

                // Simpan proposal
                $proposal = Proposal::create([
                    'period_id' => $periode->id,
                    'skema' => $request->input('skema'),
                    'judul' => $request->input('judul'),
                    'status' => 'kompilasi',
                ]);

                // Buat review
                $review = $proposal->reviews()->create([
                    'user_id' => auth()->user()->id,
                    'type' => auth()->user()->roles->pluck('name')[0],
                    'description' => 'Usulan Proposal Awal',
                ]);

                // Dispatch job
                UploadProposal::dispatch($tempPath, $filename, $periode->tahun, $review->id);

                // Attach relasi
                $proposal->students()->attach(auth()->user()->student->id, ['jabatan' => 'Ketua']);
                $proposal->teachers()->attach($request->input('dosen'), ['jabatan' => 'Pembimbing']);
            });

            return redirect()->route('proposal.index')->with('success', 'Data berhasil disimpan');
        } catch (\Exception $e) {
            Log::error('ProposalController@store Error: ' . $e->getMessage());
            return redirect()->route('proposal.index')->with('error', 'Data gagal disimpan: ' . $e->getMessage());
        }
    }


    public function edit($id)
    {
        $proposal = $this->ownProposal($id, true) ?? abort(404);
        if (self::periodeTutup($proposal)) {
            return redirect()->route('proposal.index')->with('error', 'Usulan tidak dapat diubah karena pendaftaran periode sudah ditutup.');
        }
        $pembimbing = $proposal->teachers->first();
        $teachers = Teacher::all();

        return view('pages.student.proposal_edit', compact('proposal', 'pembimbing', 'teachers'));
    }

    public function update(Request $request)
    {

        $proposal = $this->ownProposal($request->input('id'), true) ?? abort(404);
        if (self::periodeTutup($proposal)) {
            return redirect()->route('proposal.index')->with('error', 'Usulan tidak dapat diubah karena pendaftaran periode sudah ditutup.');
        }
        if ($proposal->status != 'kompilasi') {
            return redirect()->route('proposal.index')->with('error', 'Usulan sudah diproses dan tidak dapat diubah.');
        }

        $this->validate($request, [
            'id' => 'required',
            'judul' => 'required',
            'file' => 'required|mimes:pdf|max:2048'
        ]);

        // DB Transaction
        $oldPaths = [];
        try {
            DB::transaction(function () use ($request, $proposal, &$oldPaths) {
                if ($request->file('file')) {
                    // Review awal ("Usulan Proposal Awal") menyimpan file pengajuan; review dosen tidak disentuh.
                    $awal = $proposal->reviews()->oldest()->first();

                    $title = preg_replace('/[^a-z0-9]+/', '-', strtolower(Str::words($request->input('judul'), 7, '')));
                    $filename = $proposal->skema . '_' . $title . '_' . Str::random(7) . '.pdf';

                    $file = CloudStorage::upload($proposal->period->tahun . '/proposal', $request->file('file'), $filename);
                    if (!$file['status']) {
                        throw new \Exception('Upload file gagal: ' . ($file['error'] ?? ''));
                    }

                    $oldPaths = array_unique(array_filter([$proposal->file_path, optional($awal)->file_path]));
                    if ($awal) {
                        $awal->update(['file_path' => $file['path'], 'file_url' => $file['url']]);
                    }
                    $proposal->update(['file_path' => $file['path'], 'file_url' => $file['url']]);
                }

                $proposal->update(['judul' => $request->input('judul')]);
            });
        } catch (\Exception $e) {
            Log::error('ProposalController@update: ' . $e->getMessage());
            return redirect()->route('proposal.index')->with('error', 'Data gagal diupdate. Silahkan coba lagi.');
        }

        // File lama dihapus setelah file baru tersimpan dan transaksi berhasil.
        foreach ($oldPaths as $old) {
            CloudStorage::deleteFile($old);
        }

        return redirect()->route('proposal.index')->with('success', 'Data berhasil diupdate');
    }

    public function member($id)
    {
        $proposal = $this->ownProposal($id, true) ?? abort(404);
        if (self::periodeTutup($proposal)) {
            return redirect()->route('proposal.index')->with('error', 'Anggota tidak dapat diubah karena pendaftaran periode sudah ditutup.');
        }
        $members = $proposal->students;
        $members_id = $proposal->students->pluck('id')->toArray();
        $students = Student::whereNotIn('id', $members_id)->get();
        $pembimbing = $proposal->pembimbing->first();
        $reviewer = $proposal->reviewer->first();
        $ketua = $proposal->ketua->first();

        return view('pages.student.proposal_member', compact('proposal', 'members', 'students', 'pembimbing', 'reviewer', 'ketua'));
    }

    // Cek untuk endpoint AJAX anggota. JS lama tidak menangani HTTP error, jadi balas 200 + success false.
    private function memberGuard($proposal)
    {
        if (!$proposal) {
            return response()->json(['success' => false, 'msg' => 'Hanya ketua yang dapat mengubah anggota.']);
        }
        if (self::periodeTutup($proposal)) {
            return response()->json(['success' => false, 'msg' => 'Anggota tidak dapat diubah karena pendaftaran periode sudah ditutup.']);
        }
        return null;
    }

    public function memberAdd(Request $request)
    {
        $proposal = $this->ownProposal($request->input('proposal'), true);
        if ($denied = $this->memberGuard($proposal)) {
            return $denied;
        }

        $student_id = $request->input('student');
        if (!Student::whereKey($student_id)->exists() || $proposal->students()->whereKey($student_id)->exists()) {
            return response()->json(['success' => false, 'msg' => 'Mahasiswa tidak ditemukan atau sudah menjadi anggota.']);
        }
        $proposal->students()->attach($student_id, ['jabatan' => 'Anggota']);

        return response()->json([
            'success' => true,
            'msg' => 'Anggota telah ditambahkan'
        ]);
    }

    public function memberRemove(Request $request)
    {
        $proposal = $this->ownProposal($request->input('proposal'), true);
        if ($denied = $this->memberGuard($proposal)) {
            return $denied;
        }

        // Ketua tidak boleh menghapus dirinya sendiri: proposal jadi tanpa ketua.
        $student_id = $request->input('student');
        if ($proposal->ketua()->whereKey($student_id)->exists()) {
            return response()->json(['success' => false, 'msg' => 'Ketua tidak dapat dihapus dari anggota.']);
        }
        $proposal->students()->detach($student_id);

        return response()->json([
            'success' => true,
            'msg' => 'Anggota telah dihapus'
        ]);
    }

    public function review($id)
    {
        $proposal = $this->ownProposal($id) ?? abort(404);
        $proposal->load('reviews.user');
        $periode = $proposal->period;
        $ketua = $proposal->ketua->first();
        $pembimbing = $proposal->pembimbing->first();
        $reviewer = $proposal->reviewer->first();
        $anggota = $proposal->anggota->toArray();



        return view('pages.student.review', compact('proposal', 'periode', 'ketua', 'pembimbing', 'reviewer', 'anggota'));
    }

    public function reviewStore(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'id-proposal' => 'required',
            'deskripsi' => 'nullable',
            'file' => 'required|file|mimes:pdf|max:5120',
        ]);

        if ($validator->fails()) {
            return ResponseFormatter::error(null, $validator->errors(), 422);
        }

        $proposal = $this->ownProposal($request->input('id-proposal'), true);
        if (!$proposal) {
            return ResponseFormatter::error(null, 'Hanya ketua yang dapat mengunggah revisi.', 403);
        }

        try {
            UploadReview::dispatchSync(
                ['id' => auth()->id(), 'roles' => 'student'],
                CloudStorage::toTemp($request->file('file')),
                $proposal->id,
                $request->deskripsi
            );
        } catch (\Exception $e) {
            Log::error('Student ProposalController@reviewStore: ' . $e->getMessage());
            return ResponseFormatter::error(null, 'Data Gagal disimpan', 500);
        }

        return ResponseFormatter::success($proposal->reviews()->latest()->first(), 'Data Berhasil disimpan', 201);
    }

    public function download(Request $request)
    {
        $proposal = $this->ownProposal($request->id) ?? abort(404);
        $skema = $proposal->skema;

        $data = array(
            '[KETUA]' => $proposal->ketua->first()->nama,
            '[NIM]' => $proposal->ketua->first()->nim,
            '[PRODI]' => $proposal->ketua->first()->major->full_name,
            '[EMAIL]' => $proposal->ketua->first()->user->email,
            '[PENDAMPING]' => $proposal->pembimbing->first()->nama,
            '[JUDUL]' => $proposal->judul,
            '[REVIEWER1]' => $proposal->reviewer1->first()->nama,
            '[REVIEWER2]' => $proposal->reviewer2->first()->nama
        );

        $this->exportForm($data, $skema);
    }

    public function download2(Request $request)
    {
        $proposal = $this->ownProposal($request->id) ?? abort(404);
        $periode = $proposal->period->tahun;
        $skema = $proposal->skema;

        $data = array(
            '[PEMBUKAAN]' => $proposal->period->tahun,
            '[PENDANAAN]' => $periode + 1,
            '[KETUA]' => $proposal->ketua->first()->nama,
            '[PENDAMPING]' => $proposal->pembimbing->first()->nama,
            '[JUDUL]' => $proposal->judul,
            '[SKEMA]' => $proposal->skema,
            '[REVIEWER1]' => $proposal->reviewer1->first()->nama,
            '[REVIEWER2]' => $proposal->reviewer2->first()->nama,
            '[NIDNREVIEWER1]' => $proposal->reviewer1->first()->nidn,
        );

        $this->exportBerita($data, $skema);
    }

    public function downloadProposal(Request $request)
    {
        $review = Review::forDownload($request->id);
        if (!$review || !$this->ownProposal($review->proposal_id)) {
            abort(404);
        }

        return CloudStorage::downloadResponse($review);

    }

    public function exportBerita($data, $skema)
    {
        if ($skema == 'PKM-GFK') {
            $file = asset('template/BA-GFK.rtf');
        } elseif ($skema == 'PKM-AI' || $skema == 'PKM-GT') {
            $file = asset('template/BA-GT-AI.rtf');
        } else {
            $file = asset('template/BA-5Bidang.rtf');
        }

        $rand = uniqid();
        $nama_file = 'BA_' . $skema . '_' . $rand . '.doc';

        return \WordTemplate::export($file, $data, $nama_file);
    }

    public function exportForm($data, $skema)
    {
        $file = asset('template/' . $skema . '.rtf');

        $rand = uniqid();
        $nama_file = 'FORM_' . $skema . '_' . $rand . '.doc';

        return \WordTemplate::export($file, $data, $nama_file);
    }

    public function destroy(Request $request)
    {
        $proposal = $this->ownProposal($request->input('id'), true) ?? abort(404);
        if (self::periodeTutup($proposal)) {
            return redirect()->back()->with('error', 'Usulan tidak dapat dihapus karena pendaftaran periode sudah ditutup.');
        }

        CloudStorage::deleteProposalFiles($proposal);

        // delete in pivot table
        $pivot = DB::table('proposal_student')->where('proposal_id', $request->input('id'))->delete();
        // delete proposal
        $proposal = Proposal::destroy($request->input('id'));

        return redirect()->back();
    }
}
