<?php

namespace App\Http\Controllers;

use App\Traits\LogsAdminActivity;
use Illuminate\Http\Request;
use App\Models\UnreportedClass;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;
use App\Exports\LaporanKepatuhanExport;
use Maatwebsite\Excel\Facades\Excel;

class HumasMonitoringController extends Controller
{
    use LogsAdminActivity;

    public function index()
    {
        $complianceRate = $this->calculateComplianceRate();
        $onTimeCount = $this->getOnTimeCount();
        $lateCount = $this->getLateCount();
        $complianceIncrease = 'Data Real-Time';

        Carbon::setLocale('id');
        $today = Carbon::today()->toDateString();
        $namaHariIndo = Carbon::now()->translatedFormat('l');

        // ========== AMBIL DATA MASTER TERKINI ==========
        // Ambil data guru terbaru
        $guru = DB::table('guru')->select(
            'id',
            'nama_guru as name',
            'nik as identifier',
            DB::raw("'GURU' as category"),
            DB::raw("'Aktif' as status"),
            DB::raw("'bg-secondary' as statusColor"),
            DB::raw("'bg-blue-500' as color"),
            DB::raw("UPPER(LEFT(nama_guru, 2)) as initials"),
            'created_at'
        )->orderBy('created_at', 'desc')->limit(5)->get();

        // Ambil data siswa terbaru
        $siswa = DB::table('students')->select(
            'id',
            'name',
            'nisn as identifier',
            DB::raw("'SISWA' as category"),
            DB::raw("'Aktif' as status"),
            DB::raw("'bg-secondary' as statusColor"),
            DB::raw("'bg-green-500' as color"),
            DB::raw("UPPER(LEFT(name, 2)) as initials"),
            'created_at'
        )->orderBy('created_at', 'desc')->limit(5)->get();

        // Ambil data kelas terbaru
        $kelas = DB::table('kelas_master')
            ->leftJoin('guru', 'kelas_master.wali_kelas_id', '=', 'guru.id')
            ->select(
                'kelas_master.id',
                'kelas_master.nama_kelas as name',
                'guru.nama_guru as identifier',
                DB::raw("'KELAS' as category"),
                DB::raw("'Tersedia' as status"),
                DB::raw("'bg-secondary' as statusColor"),
                DB::raw("'bg-purple-500' as color"),
                DB::raw("UPPER(LEFT(kelas_master.nama_kelas, 2)) as initials"),
                'kelas_master.created_at'
            )
            ->orderBy('kelas_master.created_at', 'desc')
            ->limit(5)
            ->get();

        // Ambil data mapel terbaru
        $mapel = DB::table('mapel_master')->select(
            'id',
            'nama_mapel as name',
            'kode_mapel as identifier',
            DB::raw("'MATA PELAJARAN' as category"),
            DB::raw("'Aktif' as status"),
            DB::raw("'bg-secondary' as statusColor"),
            DB::raw("'bg-orange-500' as color"),
            DB::raw("UPPER(LEFT(nama_mapel, 2)) as initials"),
            'created_at'
        )->orderBy('created_at', 'desc')->limit(5)->get();

        // Ambil data jadwal terbaru
        $jadwal = DB::table('jadwals')
            ->join('guru', 'jadwals.guru_id', '=', 'guru.id')
            ->join('kelas_master', 'jadwals.kelas_id', '=', 'kelas_master.id')
            ->join('mapel_master', 'jadwals.mapel_id', '=', 'mapel_master.id')
            ->select(
                'jadwals.id',
                DB::raw("CONCAT(guru.nama_guru, ' - ', mapel_master.nama_mapel, ' (', kelas_master.nama_kelas, ')') as name"),
                DB::raw("CONCAT(jadwals.hari, ', Jam ', jadwals.jam_ke) as identifier"),
                DB::raw("'JADWAL' as category"),
                DB::raw("'Aktif' as status"),
                DB::raw("'bg-secondary' as statusColor"),
                DB::raw("'bg-red-500' as color"),
                DB::raw("UPPER(LEFT(guru.nama_guru, 2)) as initials"),
                'jadwals.created_at'
            )
            ->orderBy('jadwals.created_at', 'desc')
            ->limit(5)
            ->get();

        // Gabungkan semua data dan urutkan berdasarkan created_at terbaru
        $dataMaster = $guru->merge($siswa)
            ->merge($kelas)
            ->merge($mapel)
            ->merge($jadwal)
            ->sortByDesc('created_at')
            ->take(10)
            ->values();

        // Hitung total semua entitas
        $totalDataMaster = DB::table('guru')->count()
            + DB::table('students')->count()
            + DB::table('kelas_master')->count()
            + DB::table('mapel_master')->count()
            + DB::table('jadwals')->count();

        // ========== UNREPORTED CLASSES ==========
        $allTeachers = DB::table('guru')->get();

        $teacherIdsWithJurnal = DB::table('jurnals')
            ->whereDate('tanggal', $today)
            ->pluck('guru_id')
            ->toArray();

        $unreportedTeachers = collect();
        foreach ($allTeachers as $teacher) {
            if (!in_array($teacher->id, $teacherIdsWithJurnal)) {
                $alreadyReminded = DB::table('notifications')
                    ->where('user_id', $teacher->id)
                    ->whereDate('created_at', $today)
                    ->where('message', 'like', '%Pengingat%')
                    ->exists();

                if (!$alreadyReminded) {
                    $jadwalGuru = DB::table('jadwals')
                        ->join('kelas_master', 'jadwals.kelas_id', '=', 'kelas_master.id')
                        ->join('mapel_master', 'jadwals.mapel_id', '=', 'mapel_master.id')
                        ->where('jadwals.guru_id', $teacher->id)
                        ->where('jadwals.hari', $namaHariIndo)
                        ->select(
                            'kelas_master.nama_kelas as code',
                            'mapel_master.nama_mapel as subject',
                            DB::raw("CONCAT(jadwals.hari, ', ', TIME_FORMAT(jadwals.jam_mulai, '%H:%i'), ' - ', TIME_FORMAT(jadwals.jam_selesai, '%H:%i')) as schedule")
                        )
                        ->first();

                    if ($jadwalGuru) {
                        $unreportedTeachers->push((object) [
                            'id' => $teacher->id,
                            'teacher' => $teacher->nama_guru,
                            'code' => $jadwalGuru->code,
                            'subject' => $jadwalGuru->subject,
                            'schedule' => $jadwalGuru->schedule,
                            'date' => $today,
                            'reported' => false,
                        ]);
                    }
                }
            }
        }

        $unreportedFromDb = DB::table('unreported_classes')
            ->whereDate('date', $today)
            ->where('reported', false)
            ->get()
        ;

        $unreportedClasses = $unreportedTeachers->merge($unreportedFromDb);

        $jurnalPerluReview = DB::table('jurnals')
        ->where('status_review', 'pending')
        ->whereDate('tanggal', '>=', now()->subWeek()) 
        ->count();

        return view('humas.monitoring', compact(
            'complianceRate',
            'onTimeCount',
            'lateCount',
            'complianceIncrease',
            'unreportedClasses',
            'dataMaster',
            'totalDataMaster',
            'jurnalPerluReview'
        ));
    }

    private function calculateComplianceRate()
    {
        $totalTeachers = DB::table('guru')->count();
        if ($totalTeachers == 0) return 0;

        // Hitung jurnal yang masuk 7 hari terakhir
        $jurnals = DB::table('jurnals')
            ->whereDate('tanggal', '>=', now()->subWeek())
            ->count();

        // Target: 15 guru x 5 hari kerja = 75 jurnal per minggu
        $targetMingguan = $totalTeachers * 5; 

        // Hitung persentase (maksimal 100%)
        $rate = ($jurnals / $targetMingguan) * 100;
        return round(min(100, $rate), 1);
    }

    private function getOnTimeCount()
    {
        return DB::table('jurnals')
            ->whereDate('tanggal', today())
            ->whereTime('created_at', '<=', '12:00:00')
            ->count();
    }

    private function getLateCount()
    {
        return DB::table('jurnals')
            ->whereDate('tanggal', today())
            ->whereTime('created_at', '>', '12:00:00')
            ->count();
    }

    public function remindTeacher(Request $request)
    {
        try {
            $request->validate([
                'teacher' => 'required|string',
                'class' => 'required|string',
                'subject' => 'nullable|string',
            ]);

            $guru = DB::table('guru')
                ->where('nama_guru', 'like', '%' . $request->teacher . '%')
                ->first();

            if (!$guru) {
                $guru = DB::table('admins')
                    ->where('name', 'like', '%' . $request->teacher . '%')
                    ->first();
            }

            if ($guru) {
                $message = "Pengingat: Kelas {$request->class}";
                if ($request->subject) {
                    $message .= " ({$request->subject})";
                }
                $message .= " belum mengisi jurnal hari ini. Segera isi jurnal mengajar Anda!";

                DB::table('notifications')->insert([
                    'user_id' => $guru->id,
                    'user_type' => 'guru',
                    'message' => $message,
                    'link' => route('guru.pilih.sesi'),
                    'is_read' => 0,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);

                $this->logActivity(
                    'remind',
                    'monitoring',
                    "Mengirim pengingat ke guru {$request->teacher} untuk kelas {$request->class}",
                    null,
                    ['teacher' => $request->teacher, 'class' => $request->class]
                );

                return response()->json([
                    'success' => true,
                    'message' => "Pengingat berhasil dikirim ke {$request->teacher}"
                ]);
            }

            return response()->json([
                'success' => false,
                'message' => "Guru tidak ditemukan"
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Terjadi kesalahan: ' . $e->getMessage()
            ], 500);
        }
    }

    public function exportReport(Request $request)
    {
        $teachers = DB::table('guru')->get();
        
        $queryJurnal = DB::table('jurnals')
            ->join('guru', 'jurnals.guru_id', '=', 'guru.id')
            ->join('kelas_master', 'jurnals.kelas_id', '=', 'kelas_master.id')
            ->join('mapel_master', 'jurnals.mapel_id', '=', 'mapel_master.id')
            ->select(
                'jurnals.id',
                'jurnals.tanggal as tanggal_kbm',
                'jurnals.created_at as tanggal_input',
                'guru.nama_guru',
                'guru.nik',
                'kelas_master.nama_kelas',
                'mapel_master.nama_mapel',
                'jurnals.materi',
                'jurnals.status_review',
                'jurnals.catatan_admin', 
                'jurnals.target_next',
                DB::raw('DATEDIFF(jurnals.created_at, jurnals.tanggal) as selisih_hari'),
                DB::raw('CASE WHEN DATE(jurnals.created_at) > jurnals.tanggal THEN 1 ELSE 0 END as is_terlambat')
            );

        if ($request->filled('filter')) {
            $filter = $request->filter;
            if ($filter === 'hari_ini') {
                $queryJurnal->whereDate('jurnals.tanggal', today());
            } elseif ($filter === '1_minggu') {
                $queryJurnal->whereDate('jurnals.tanggal', '>=', now()->subWeek());
            } elseif ($filter === '1_bulan') {
                $queryJurnal->whereDate('jurnals.tanggal', '>=', now()->subMonth());
            } elseif ($filter === 'terlambat') {
                $queryJurnal->whereRaw('DATE(jurnals.created_at) > jurnals.tanggal');
            }
        }

        $jurnals = $queryJurnal->orderBy('jurnals.created_at', 'desc')->get();

        $this->logActivity('export', 'report', 'Mengekspor laporan kepatuhan', null, ['total' => $jurnals->count()]);

        $filename = "laporan_kepatuhan_" . date('Y-m-d_His') . ".xlsx";

        // GUNAKAN INI UNTUK FILE EXCEL (.xlsx)
        return Excel::download(new LaporanKepatuhanExport($jurnals, $teachers), $filename);
    }

    public function laporanIndex(Request $request)
    {
        $currentFilter = $request->query('filter');
        $search = $request->query('search');
        
        // ========== QUERY JURNAL ==========
        $queryJurnal = DB::table('jurnals')
            ->join('guru', 'jurnals.guru_id', '=', 'guru.id')
            ->join('kelas_master', 'jurnals.kelas_id', '=', 'kelas_master.id')
            ->join('mapel_master', 'jurnals.mapel_id', '=', 'mapel_master.id')
            ->select(
                'jurnals.id', 'jurnals.tanggal as tanggal_kbm', 'jurnals.created_at as tanggal_input',
                'guru.nama_guru', 'guru.nik', 'kelas_master.nama_kelas', 'mapel_master.nama_mapel',
                'jurnals.materi','jurnals.status_review','jurnals.catatan_admin',
                DB::raw('DATEDIFF(jurnals.created_at, jurnals.tanggal) as selisih_hari'),
                DB::raw('CASE WHEN DATE(jurnals.created_at) > jurnals.tanggal THEN 1 ELSE 0 END as is_terlambat')
            );

        if ($search) {
            $queryJurnal->where(function($q) use ($search) {
                $q->where('guru.nama_guru', 'like', "%{$search}%")
                ->orWhere('kelas_master.nama_kelas', 'like', "%{$search}%")
                ->orWhere('mapel_master.nama_mapel', 'like', "%{$search}%")
                ->orWhere('jurnals.materi', 'like', "%{$search}%");
            });
        }

        if ($currentFilter === 'hari_ini') {
            $queryJurnal->whereDate('jurnals.tanggal', today());
        } elseif ($currentFilter === '1_minggu') {
            $queryJurnal->whereDate('jurnals.tanggal', '>=', now()->subWeek());
        } elseif ($currentFilter === '1_bulan') {
            $queryJurnal->whereDate('jurnals.tanggal', '>=', now()->subMonth());
        } elseif ($currentFilter === 'terlambat') {
            $queryJurnal->whereRaw('DATE(jurnals.created_at) > jurnals.tanggal');
        }

        if ($currentFilter === 'belum_review') {
            $queryJurnal->where('jurnals.status_review', 'pending');
        }

        $jurnals = $queryJurnal->orderBy('jurnals.created_at', 'desc')->paginate(15)->withQueryString();

        // ========== STATISTIK UTAMA ==========
        $totalJurnal = DB::table('jurnals')->count();
        $totalTerlambat = DB::table('jurnals')->whereRaw('DATE(created_at) > tanggal')->count();
        $totalTepatWaktu = $totalJurnal - $totalTerlambat;
        $complianceRate = $totalJurnal > 0 ? round(($totalTepatWaktu / $totalJurnal) * 100, 1) : 0;

        // ========== AMBIL HARI LIBUR & HITUNG TARGET ==========
        $hariLibur = DB::table('hari_libur')->pluck('tanggal')->toArray();
        $targetHari = 0;
        $endDate = today();

        if ($currentFilter === 'hari_ini') {
            $isWeekend = in_array(today()->dayOfWeek, [0, 6]);
            $isLibur = in_array(today()->toDateString(), $hariLibur);
            $targetHari = ($isWeekend || $isLibur) ? 0 : 1;
        } elseif ($currentFilter === '1_minggu') {
            $startDate = now()->subWeek();
            for ($date = $startDate->copy(); $date <= $endDate; $date->addDay()) {
                if (!in_array($date->dayOfWeek, [0, 6]) && !in_array($date->toDateString(), $hariLibur)) $targetHari++;
            }
        } elseif ($currentFilter === '1_bulan') {
            $startDate = now()->subMonth();
            for ($date = $startDate->copy(); $date <= $endDate; $date->addDay()) {
                if (!in_array($date->dayOfWeek, [0, 6]) && !in_array($date->toDateString(), $hariLibur)) $targetHari++;
            }
        } else {
            $startDate = now()->startOfMonth();
            for ($date = $startDate->copy(); $date <= $endDate; $date->addDay()) {
                if (!in_array($date->dayOfWeek, [0, 6]) && !in_array($date->toDateString(), $hariLibur)) $targetHari++;
            }
        }

        // ========== STATUS PER GURU (HITUNG HARI UNIK & TOTAL JURNAL) ==========
        $teachers = DB::table('guru')->get();
        $teacherStatus = [];
        $teacherTotalCount = [];
        $teacherTotalJurnal = []; // 🔥 TAMBAHKAN INI (Untuk menyimpan jumlah jurnal)
        $teacherSkor = [];
        $teacherBelumIsi = [];
        $teacherLateStatus = [];
        $teacherLateCount = [];

        foreach ($teachers as $teacher) {
            $queryJurnalGuru = DB::table('jurnals')->where('guru_id', $teacher->id);

            if ($currentFilter === 'hari_ini') {
                $queryJurnalGuru->whereDate('tanggal', today());
            } elseif ($currentFilter === '1_minggu') {
                $queryJurnalGuru->whereDate('tanggal', '>=', now()->subWeek());
            } elseif ($currentFilter === '1_bulan') {
                $queryJurnalGuru->whereDate('tanggal', '>=', now()->subMonth());
            } elseif ($currentFilter === 'terlambat') {
                $queryJurnalGuru->whereRaw('DATE(created_at) > tanggal');
            }else {
                $queryJurnalGuru->whereDate('tanggal', '>=', now()->startOfMonth());
            }

            // 🔥 HITUNG TOTAL JURNAL (Jumlah baris)
            $totalJurnalGuru = $queryJurnalGuru->count(); 
            
            // 🔥 HITUNG HARI UNIK (Bukan total jurnal)
            $totalHariUnik = $queryJurnalGuru->distinct()->count(DB::raw('DATE(tanggal)'));
            $totalTerlambatGuru = $queryJurnalGuru->clone()->whereRaw('DATE(created_at) > tanggal')->count();

            $notifBelumDibaca = DB::table('notifications')
                ->where('user_id', $teacher->id)
                ->whereDate('created_at', today())
                ->where('is_read', 0)
                ->exists();

            // 🔥 SKOR MAKSIMAL 100%
            if ($targetHari > 0) {
                $skor = min(100, round(($totalHariUnik / $targetHari) * 100));
            } else {
                $skor = $totalHariUnik > 0 ? 100 : 0;
            }

            $teacherStatus[$teacher->id] = $totalHariUnik > 0;
            $teacherLateStatus[$teacher->id] = $totalTerlambatGuru > 0;
            $teacherLateCount[$teacher->id] = $totalTerlambatGuru;
            $teacherTotalCount[$teacher->id] = $totalHariUnik;
            $teacherTotalJurnal[$teacher->id] = $totalJurnalGuru; // 🔥 SIMPAN TOTAL JURNAL
            $teacherBelumIsi[$teacher->id] = $notifBelumDibaca;
            $teacherSkor[$teacher->id] = $skor;
        }

        $unreported = DB::table('unreported_classes')->where('reported', false)->get();

        $labelPeriode = 'Bulan Ini'; // Default
        if ($currentFilter === 'hari_ini') {
            $labelPeriode = 'Hari Ini';
        } elseif ($currentFilter === '1_minggu') {
            $labelPeriode = '1 Minggu Terakhir';
        } elseif ($currentFilter === '1_bulan') {
            $labelPeriode = '1 Bulan Terakhir';
        } elseif ($currentFilter === 'terlambat') {
            $labelPeriode = 'Semua Terlambat';
        }

        return view('humas.laporan', compact(
            'jurnals', 'totalJurnal', 'totalTerlambat', 'totalTepatWaktu', 'complianceRate',
            'teachers', 'teacherStatus', 'teacherLateStatus', 'teacherLateCount', 
            'teacherTotalCount', 'teacherBelumIsi', 'teacherSkor', 'teacherTotalJurnal', // 🔥 TAMBAHKAN DI COMPACT
            'targetHari', 'unreported', 'currentFilter', 'search','labelPeriode'
        ));
    }

    public function reviewJurnal(Request $request, $id)
    {
        $request->validate([
            'status_review' => 'required|in:pending,disetujui,revisi',
            'catatan_admin' => 'nullable|string|max:500',
        ]);

        $jurnal = DB::table('jurnals')->where('id', $id)->first();
        if (!$jurnal) return back()->with('error', 'Jurnal tidak ditemukan.');

        // Update status review
        DB::table('jurnals')->where('id', $id)->update([
            'status_review' => $request->status_review,
            'catatan_admin' => $request->catatan_admin,
        ]);

        // 🔥 Kirim Notifikasi ke Guru
        if ($request->status_review === 'revisi') {
            DB::table('notifications')->insert([
                'user_id' => $jurnal->guru_id,
                'user_type' => 'guru',
                'message' => "Jurnal Anda direvisi oleh Admin: " . $request->catatan_admin,
                'link' => route('guru.dashboard'), // Sesuaikan dengan route dashboard guru
                'is_read' => 0,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        return back()->with('success', 'Review jurnal berhasil disimpan.');
    }

    public function cetakPdf(Request $request)
    {
        // Logika filter sama persis dengan laporanIndex
        $currentFilter = $request->query('filter');
        $search = $request->query('search');

        // 1. Query Jurnal (Sama seperti laporanIndex)
        $queryJurnal = DB::table('jurnals')
            ->join('guru', 'jurnals.guru_id', '=', 'guru.id')
            ->join('kelas_master', 'jurnals.kelas_id', '=', 'kelas_master.id')
            ->join('mapel_master', 'jurnals.mapel_id', '=', 'mapel_master.id')
            ->select(
                'jurnals.id', 'jurnals.tanggal as tanggal_kbm', 'jurnals.created_at as tanggal_input',
                'guru.nama_guru', 'guru.nik', 'kelas_master.nama_kelas', 'mapel_master.nama_mapel',
                'jurnals.materi',
                DB::raw('DATEDIFF(jurnals.created_at, jurnals.tanggal) as selisih_hari'),
                DB::raw('CASE WHEN DATE(jurnals.created_at) > jurnals.tanggal THEN 1 ELSE 0 END as is_terlambat')
            );

        if ($search) {
            $queryJurnal->where(function($q) use ($search) {
                $q->where('guru.nama_guru', 'like', "%{$search}%")
                ->orWhere('kelas_master.nama_kelas', 'like', "%{$search}%")
                ->orWhere('mapel_master.nama_mapel', 'like', "%{$search}%")
                ->orWhere('jurnals.materi', 'like', "%{$search}%");
            });
        }

        if ($currentFilter === 'hari_ini') $queryJurnal->whereDate('jurnals.tanggal', today());
        elseif ($currentFilter === '1_minggu') $queryJurnal->whereDate('jurnals.tanggal', '>=', now()->subWeek());
        elseif ($currentFilter === '1_bulan') $queryJurnal->whereDate('jurnals.tanggal', '>=', now()->subMonth());
        elseif ($currentFilter === 'terlambat') $queryJurnal->whereRaw('DATE(jurnals.created_at) > jurnals.tanggal');

        $jurnals = $queryJurnal->orderBy('jurnals.created_at', 'desc')->get();

        // 2. Hitung Rekap Sederhana
        $totalJurnal = $jurnals->count();
        $totalTerlambat = $jurnals->where('is_terlambat', 1)->count();
        
        // 3. Kirim ke view khusus PDF
        return view('humas.laporan-pdf', compact('jurnals', 'totalJurnal', 'totalTerlambat', 'currentFilter'));
    }
}