<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Session;
use Carbon\Carbon;

class GuruDashboardController extends Controller
{
    // Halaman Pilih Sesi (route: guru.pilih.sesi)
    public function index()
    {
        date_default_timezone_set('Asia/Jakarta');
        $guruId = session('guru_id');

        if (!$guruId) {
            if (session('admin_id')) {
                $guruId = session('admin_id');
            } else {
                return redirect()->route('login');
            }
        }

        Carbon::setLocale('id');
        $now = Carbon::now('Asia/Jakarta');
        $namaHariIndo = $now->translatedFormat('l');

        $jadwalHariIni = DB::table('jadwals')
            ->where('guru_id', $guruId)
            ->where('hari', $namaHariIndo)
            ->select('kelas_id', 'mapel_id')
            ->get();

        $daftar_kelas = DB::table('jadwals')
            ->join('kelas_master', 'jadwals.kelas_id', '=', 'kelas_master.id')
            ->where('jadwals.guru_id', $guruId)
            ->select('kelas_master.id as id', 'kelas_master.nama_kelas as nama_kelas')
            ->distinct()
            ->orderBy('kelas_master.nama_kelas')
            ->get();

        $daftar_mapel = DB::table('jadwals')
            ->join('mapel_master', 'jadwals.mapel_id', '=', 'mapel_master.id')
            ->where('jadwals.guru_id', $guruId)
            ->select('mapel_master.id as id', 'mapel_master.nama_mapel as nama_mapel')
            ->distinct()
            ->orderBy('mapel_master.nama_mapel')
            ->get();

        if ($daftar_kelas->isEmpty()) {
            return view('guru.pilih-sesi', compact('daftar_kelas', 'daftar_mapel', 'jadwalHariIni', 'namaHariIndo'))
                ->with('warning', 'Belum ada jadwal yang ditugaskan untuk Anda.');
        }

        return view('guru.pilih-sesi', compact('daftar_kelas', 'daftar_mapel', 'jadwalHariIni', 'namaHariIndo'));
    }

    // Menampilkan halaman edit profil
    public function editProfile()
    {
        $guruId = session('guru_id') ?? session('admin_id');
        if (!$guruId) {
            return redirect()->route('login');
        }

        $user = DB::table('users')->where('id', $guruId)->first();
        $guru = DB::table('guru')->where('id', $guruId)->first();

        return view('guru.profile', compact('user', 'guru'));
    }

    // METHOD TERPADU: UPDATE DATA PROFIL (FOTO, NO HP, PASSWORD - OPSIONAL)
    public function updateProfile(Request $request)
    {
        $guruId = session('guru_id') ?? session('admin_id');
        if (!$guruId) {
            return redirect()->route('login');
        }

        $guru = DB::table('guru')->where('id', $guruId)->first();
        $user = DB::table('users')->where('id', $guruId)->first();

        $request->validate([
            'photo'            => 'nullable|image|mimes:jpg,jpeg,png|max:2048',
            'kode_negara'      => 'nullable|string|max:10',
            'no_hp_lokal'      => 'nullable|string|max:20',
            'no_hp'            => 'nullable|string|max:25',
            'current_password' => 'nullable|required_with:new_password',
            'new_password'     => 'nullable|min:6|confirmed',
        ], [
            'photo.image'                    => 'File foto harus berupa gambar.',
            'photo.mimes'                    => 'Format foto harus: JPG, JPEG, PNG.',
            'photo.max'                      => 'Ukuran foto maksimal 2MB.',
            'kode_negara.max'                => 'Kode negara maksimal 10 karakter.',
            'no_hp_lokal.max'                => 'Nomor WhatsApp maksimal 20 karakter.',
            'no_hp.max'                      => 'Nomor WhatsApp maksimal 25 karakter.',
            'current_password.required_with' => 'Password saat ini harus diisi jika ingin mengganti password baru.',
            'new_password.min'               => 'Password baru minimal 6 karakter.',
            'new_password.confirmed'         => 'Konfirmasi password baru tidak cocok.',
        ]);

        $updateData = ['updated_at' => now()];

        if ($request->hasFile('photo')) {
            $file = $request->file('photo');
            $filename = time() . '_' . uniqid() . '.' . $file->getClientOriginalExtension();

            $destinationPath = base_path('../public/uploads/profiles');
            if (!file_exists($destinationPath)) {
                $destinationPath = public_path('uploads/profiles');
            }

            if (!file_exists($destinationPath)) {
                mkdir($destinationPath, 0755, true);
            }

            $file->move($destinationPath, $filename);

            if ($guru && !empty($guru->foto)) {
                $oldFilePath = public_path($guru->foto);
                if (file_exists($oldFilePath)) {
                    @unlink($oldFilePath);
                }
            }

            $updateData['foto'] = 'uploads/profiles/' . $filename;
        }

        $rawPhoneInput = $request->input('no_hp');
        $localPhoneInput = $request->input('no_hp_lokal');
        $countryCodeInput = $request->input('kode_negara', '+62');

        if ($request->has('no_hp_lokal') && $localPhoneInput !== null && trim((string) $localPhoneInput) !== '') {
            $codeDigits = preg_replace('/[^0-9]/', '', (string) $countryCodeInput) ?: '62';
            $localDigits = preg_replace('/[^0-9]/', '', (string) $localPhoneInput);

            if (str_starts_with($localDigits, $codeDigits) && strlen($localDigits) > strlen($codeDigits)) {
                $localDigits = substr($localDigits, strlen($codeDigits));
            }

            $localDigits = ltrim($localDigits, '0');
            $updateData['no_hp'] = $localDigits !== '' ? ($codeDigits . $localDigits) : null;
        } elseif ($request->filled('no_hp')) {
            $digits = preg_replace('/[^0-9]/', '', (string) $rawPhoneInput);
            if (str_starts_with($digits, '0')) {
                $digits = '62' . ltrim($digits, '0');
            }
            $updateData['no_hp'] = $digits !== '' ? $digits : null;
        }

        if ($request->filled('new_password')) {
            $currentPasswordDb = $guru->password ?? ($user->password ?? '');

            if (!Hash::check($request->current_password, $currentPasswordDb)) {
                return back()->withErrors(['current_password' => 'Password saat ini salah!']);
            }

            $hashedPassword = Hash::make($request->new_password);
            $updateData['password'] = $hashedPassword;

            if ($user) {
                DB::table('users')->where('id', $guruId)->update([
                    'password'   => $hashedPassword,
                    'updated_at' => now()
                ]);
            }
        }

        DB::table('guru')->where('id', $guruId)->update($updateData);

        return redirect()->route('guru.dashboard')->with('success', 'Data profil berhasil diperbarui!');
    }

    // Dashboard Ringkasan
    public function dashboard(Request $request)
    {
        date_default_timezone_set('Asia/Jakarta');
        $guruId = session('guru_id');

        if (!$guruId) {
            if (session('admin_id')) {
                $guruId = session('admin_id');
            } else {
                return redirect()->route('login');
            }
        }

        // LOGIKA PENGINGAT MUNDUR TERINTEGRASI HARI LIBUR & DATABASE SYNC (MULAI 1 SEPTEMBER 2026)
        if (session('user_role') === 'guru') {
            Carbon::setLocale('id');
            $now = Carbon::now('Asia/Jakarta');
            $today = $now->toDateString();

            $startDateLimit = '2026-09-01';

            // 1. BERSIHKAN OTOMATIS NOTIFIKASI LAMA YANG JATUH PADA HARI LIBUR NASIONAL
            $daftarHariLibur = DB::table('hari_libur')->pluck('tanggal')->toArray();
            if (!empty($daftarHariLibur)) {
                DB::table('notifications')
                    ->where('user_id', $guruId)
                    ->whereIn(DB::raw('DATE(created_at)'), $daftarHariLibur)
                    ->delete();
            }

            // 2. BERSIHKAN OTOMATIS NOTIFIKASI LAMA YANG JATUH PADA AKHIR PEKAN (Sabtu / Minggu)
            DB::table('notifications')
                ->where('user_id', $guruId)
                ->where(function ($query) {
                    $query->whereRaw('DAYOFWEEK(created_at) = 1') // Minggu
                        ->orWhereRaw('DAYOFWEEK(created_at) = 7'); // Sabtu
                })
                ->delete();

            $jadwalGuru = DB::table('jadwals')
                ->join('kelas_master', 'jadwals.kelas_id', '=', 'kelas_master.id')
                ->join('mapel_master', 'jadwals.mapel_id', '=', 'mapel_master.id')
                ->where('jadwals.guru_id', $guruId)
                ->select('jadwals.kelas_id', 'jadwals.mapel_id', 'jadwals.hari', 'kelas_master.nama_kelas', 'mapel_master.nama_mapel')
                ->distinct()
                ->get();

            $currentDate = Carbon::parse($today, 'Asia/Jakarta');
            $limitDate = Carbon::parse($startDateLimit, 'Asia/Jakarta');

            $loopCount = 0;
            while ($currentDate->greaterThanOrEqualTo($limitDate) && $loopCount < 120) {
                $tanggalStr = $currentDate->toDateString();
                $namaHariIndo = $currentDate->translatedFormat('l');

                // Cek Akhir Pekan (Sabtu = 6, Minggu = 0)
                $dayOfWeek = $currentDate->dayOfWeek;
                $isWeekend = in_array($dayOfWeek, [0, 6]);

                // Cek Hari Libur Nasional dari Tabel Admin (hari_libur)
                $isHariLibur = in_array($tanggalStr, $daftarHariLibur);

                // Proses hanya jika BUKAN weekend dan BUKAN hari libur nasional
                if (!$isWeekend && !$isHariLibur) {
                    foreach ($jadwalGuru as $jadwal) {
                        if ($jadwal->hari === $namaHariIndo) {
                            $jurnalAda = DB::table('jurnals')
                                ->where('guru_id', $guruId)
                                ->where('kelas_id', $jadwal->kelas_id)
                                ->where('mapel_id', $jadwal->mapel_id)
                                ->whereDate('tanggal', $tanggalStr)
                                ->exists();

                            $notifExisting = DB::table('notifications')
                                ->where('user_id', $guruId)
                                ->whereDate('created_at', $tanggalStr)
                                ->where('message', 'like', "%kelas {$jadwal->nama_kelas}%")
                                ->where('message', 'like', "%({$jadwal->nama_mapel})%")
                                ->first();

                            if ($jurnalAda) {
                                // Jika jurnal sudah dikerjakan, ubah database is_read menjadi 1 secara permanen
                                if ($notifExisting && $notifExisting->is_read == 0) {
                                    DB::table('notifications')
                                        ->where('id', $notifExisting->id)
                                        ->update([
                                            'is_read'    => 1,
                                            'updated_at' => now()
                                        ]);
                                }
                            } else {
                                // Jika belum dikerjakan, simpan/pertahankan notif di database (is_read = 0)
                                if (!$notifExisting) {
                                    $pesanNotif = "Pengingat Jurnal: Jurnal mengajar kelas {$jadwal->nama_kelas} ({$jadwal->nama_mapel}) belum diisi!";

                                    DB::table('notifications')->insert([
                                        'user_id'    => $guruId,
                                        'message'    => $pesanNotif,
                                        'is_read'    => 0,
                                        'created_at' => $tanggalStr . ' 07:00:00',
                                        'updated_at' => now(),
                                    ]);
                                }
                            }
                        }
                    }
                }

                $currentDate->subDay();
                $loopCount++;
            }
        }

        // Ambil notifikasi yang belum dibaca (is_read = 0) mulai 1 September 2026
        $notifications = DB::table('notifications')
            ->where('user_id', $guruId)
            ->where('is_read', 0)
            ->whereDate('created_at', '>=', '2026-09-01')
            ->orderBy('created_at', 'asc')
            ->get();

        $jadwalsGuruFull = DB::table('jadwals')
            ->join('kelas_master', 'jadwals.kelas_id', '=', 'kelas_master.id')
            ->join('mapel_master', 'jadwals.mapel_id', '=', 'mapel_master.id')
            ->where('jadwals.guru_id', $guruId)
            ->select('jadwals.kelas_id', 'jadwals.mapel_id', 'jadwals.hari', 'kelas_master.nama_kelas', 'mapel_master.nama_mapel')
            ->get();

        foreach ($notifications as $notif) {
            $notif->target_kelas_id = null;
            $notif->target_mapel_id = null;

            Carbon::setLocale('id');
            $tglNotifCarbon = Carbon::parse($notif->created_at);
            $hariKbmNotif = $tglNotifCarbon->translatedFormat('l');

            foreach ($jadwalsGuruFull as $j) {
                $kelasMatch = str_contains(strtolower($notif->message), strtolower($j->nama_kelas));
                $cleanMapel = trim(preg_replace('/\s+/', ' ', str_replace(['(', ')'], '', $j->nama_mapel)));
                $firstWord = explode(' ', $cleanMapel)[0] ?? $j->nama_mapel;
                $mapelMatch = str_contains(strtolower($notif->message), strtolower($cleanMapel)) || str_contains(strtolower($notif->message), strtolower($firstWord));

                if ($kelasMatch && $mapelMatch && strtolower($j->hari) === strtolower($hariKbmNotif)) {
                    $notif->target_kelas_id = $j->kelas_id;
                    $notif->target_mapel_id = $j->mapel_id;
                    break;
                }
            }

            if (!$notif->target_kelas_id || !$notif->target_mapel_id) {
                foreach ($jadwalsGuruFull as $j) {
                    $kelasMatch = str_contains(strtolower($notif->message), strtolower($j->nama_kelas));
                    $cleanMapel = trim(preg_replace('/\s+/', ' ', str_replace(['(', ')'], '', $j->nama_mapel)));
                    $firstWord = explode(' ', $cleanMapel)[0] ?? $j->nama_mapel;
                    $mapelMatch = str_contains(strtolower($notif->message), strtolower($cleanMapel)) || str_contains(strtolower($notif->message), strtolower($firstWord));

                    if ($kelasMatch && $mapelMatch) {
                        $notif->target_kelas_id = $j->kelas_id;
                        $notif->target_mapel_id = $j->mapel_id;
                        break;
                    }
                }
            }
        }

        Carbon::setLocale('id');
        $nowWib = Carbon::now('Asia/Jakarta');
        $todayStr = $nowWib->toDateString();
        $hariIniIndo = $nowWib->translatedFormat('l');

        $guruRecord = DB::table('guru')->where('id', $guruId)->first();
        $guruIds = array_values(array_unique(array_filter([
            $guruId,
            $guruRecord->id ?? null,
            $guruRecord->user_id ?? null,
        ])));

        // Daftar Kelas unik milik guru untuk pop-up
        $daftarKelasStat = DB::table('jadwals')
            ->join('kelas_master', 'jadwals.kelas_id', '=', 'kelas_master.id')
            ->whereIn('jadwals.guru_id', $guruIds)
            ->select('kelas_master.id', 'kelas_master.nama_kelas')
            ->distinct()
            ->orderBy('kelas_master.nama_kelas')
            ->get();

        // Daftar Mapel unik milik guru untuk pop-up
        $daftarMapelStat = DB::table('jadwals')
            ->join('mapel_master', 'jadwals.mapel_id', '=', 'mapel_master.id')
            ->whereIn('jadwals.guru_id', $guruIds)
            ->select('mapel_master.id', 'mapel_master.nama_mapel')
            ->distinct()
            ->orderBy('mapel_master.nama_mapel')
            ->get();

        // Ambil jadwal hari ini & kelompokkan per (kelas_id + mapel_id) agar 2 jam = 1 pertemuan
        $rawJadwalHariIni = DB::table('jadwals')
            ->join('kelas_master', 'jadwals.kelas_id', '=', 'kelas_master.id')
            ->join('mapel_master', 'jadwals.mapel_id', '=', 'mapel_master.id')
            ->whereIn('jadwals.guru_id', $guruIds)
            ->where('jadwals.hari', $hariIniIndo)
            ->select(
                'jadwals.kelas_id',
                'jadwals.mapel_id',
                'jadwals.jam_ke',
                'jadwals.jam_mulai',
                'jadwals.jam_selesai',
                'kelas_master.nama_kelas',
                'mapel_master.nama_mapel'
            )
            ->orderBy('jadwals.jam_ke', 'asc')
            ->get();

        $groupedJadwalHariIni = $rawJadwalHariIni->groupBy(function ($item) {
            return $item->kelas_id . '_' . $item->mapel_id;
        });

        $listJurnalHariIni = [];
        foreach ($groupedJadwalHariIni as $items) {
            $first = $items->first();
            $jamList = $items->pluck('jam_ke')
                ->filter(fn ($v) => $v !== null && $v !== '')
                ->unique()
                ->values()
                ->all();

            if (count($jamList) > 1) {
                $jamLabel = 'Jam ke ' . implode(', ', $jamList);
            } elseif (count($jamList) === 1) {
                $jamLabel = 'Jam ke-' . $jamList[0];
            } else {
                $jamLabel = 'Jam ke-1';
            }

            $waktuList = [];
            foreach ($items as $row) {
                if (!empty($row->jam_mulai) && !empty($row->jam_selesai)) {
                    $m = Carbon::parse($row->jam_mulai)->format('H:i');
                    $s = Carbon::parse($row->jam_selesai)->format('H:i');
                    $waktuList[] = "{$m} - {$s}";
                }
            }

            $listJurnalHariIni[] = [
                'kelas'  => $first->nama_kelas,
                'mapel'  => $first->nama_mapel,
                'jam_ke' => $jamLabel,
                'waktu'  => implode(' | ', array_unique($waktuList)),
            ];
        }

        $totalKelas = $daftarKelasStat->count();
        $totalMapel = $daftarMapelStat->count();
        $jurnalHariIni = count($listJurnalHariIni);

        $queryJurnal = DB::table('jurnals')
            ->join('kelas_master', 'jurnals.kelas_id', '=', 'kelas_master.id')
            ->join('mapel_master', 'jurnals.mapel_id', '=', 'mapel_master.id')
            ->whereIn('jurnals.guru_id', $guruIds)
            ->select('jurnals.*', 'kelas_master.nama_kelas as nama_kelas', 'mapel_master.nama_mapel as nama_mapel');

        if ($request->filled('search')) {
            $search = $request->search;
            $queryJurnal->where(function ($q) use ($search) {
                $q->where('jurnals.materi', 'like', "%{$search}%")
                    ->orWhere('jurnals.target_next', 'like', "%{$search}%")
                    ->orWhere('kelas_master.nama_kelas', 'like', "%{$search}%")
                    ->orWhere('mapel_master.nama_mapel', 'like', "%{$search}%");
            });
        }

        $currentFilter = $request->query('filter');
        $startDate = null;

        if ($request->filled('tanggal')) {
            $queryJurnal->whereDate('jurnals.tanggal', $request->tanggal);
            $currentFilter = 'custom';
        } elseif ($currentFilter) {
            if ($currentFilter === 'hari_ini') {
                $queryJurnal->whereDate('jurnals.tanggal', '=', $todayStr);
            } elseif ($currentFilter === '1_minggu') {
                $startDate = $nowWib->copy()->subWeek()->toDateString();
                $queryJurnal->whereDate('jurnals.tanggal', '>=', $startDate);
            } elseif ($currentFilter === '1_bulan') {
                $startDate = $nowWib->copy()->subMonth()->toDateString();
                $queryJurnal->whereDate('jurnals.tanggal', '>=', $startDate);
            }
        }

        $jurnalTerbaru = $queryJurnal->orderBy('jurnals.created_at', 'desc')->paginate(10)->withQueryString();

        foreach ($jurnalTerbaru as $j) {
            Carbon::setLocale('id');
            $hariJurnal = Carbon::parse($j->tanggal)->translatedFormat('l');

            $tglKbm = Carbon::parse($j->tanggal)->startOfDay();
            $tglInput = Carbon::parse($j->created_at)->startOfDay();
            $j->is_telat = $tglInput->greaterThan($tglKbm);

            $jadwalMatching = DB::table('jadwals')
                ->whereIn('guru_id', $guruIds)
                ->where('kelas_id', $j->kelas_id)
                ->where('mapel_id', $j->mapel_id)
                ->where('hari', $hariJurnal)
                ->orderBy('jam_ke', 'asc')
                ->get();

            $waktuSesiArr = [];
            $jamKeList = [];

            if ($jadwalMatching->isNotEmpty()) {
                foreach ($jadwalMatching as $jm) {
                    $jamKeList[] = $jm->jam_ke;
                    if (!empty($jm->jam_mulai) && !empty($jm->jam_selesai)) {
                        $m = Carbon::parse($jm->jam_mulai)->format('H:i');
                        $s = Carbon::parse($jm->jam_selesai)->format('H:i');
                        $waktuSesiArr[] = "{$m} - {$s}";
                    }
                }
            }

            $j->waktu_sesi_list = $waktuSesiArr;
            $uniqueJamKe = array_unique($jamKeList);

            if (count($uniqueJamKe) > 1) {
                $j->jam_ke_label = 'Jam ke ' . min($uniqueJamKe) . ' & ' . max($uniqueJamKe);
            } elseif (count($uniqueJamKe) == 1) {
                $j->jam_ke_label = 'Jam ke-' . reset($uniqueJamKe);
            } else {
                $j->jam_ke_label = 'Jam ke-' . ($j->jam_ke ?? '1');
            }
        }

        return view('guru.dashboard-ringkasan', compact(
            'totalKelas',
            'totalMapel',
            'jurnalHariIni',
            'daftarKelasStat',
            'daftarMapelStat',
            'listJurnalHariIni',
            'jurnalTerbaru',
            'notifications',
            'currentFilter'
        ));
    }

    public function previewPdf(Request $request)
    {
        date_default_timezone_set('Asia/Jakarta');
        $guruId = session('guru_id') ?? session('admin_id');
        if (!$guruId)
            return redirect()->route('login');

        $guruUser = DB::table('users')->where('id', $guruId)->first();
        $guruName = $guruUser->name ?? (session('user_name') ?? 'Guru');

        $dataGuru = DB::table('guru')->where('id', $guruId)->orWhere('nama_guru', $guruName)->first();
        $rawIdentitas = $dataGuru->nik ?? ($dataGuru->nip ?? ($guruUser->nip ?? ''));
        $digitOnly = preg_replace('/[^0-9]/', '', (string) $rawIdentitas);
        $guruNip = (strlen($digitOnly) === 18) ? $digitOnly : '-';

        $jadwalGuruIds = array_unique(array_filter([$guruId, $dataGuru->id ?? null]));

        $jadwals = DB::table('jadwals')
            ->join('kelas_master', 'jadwals.kelas_id', '=', 'kelas_master.id')
            ->join('mapel_master', 'jadwals.mapel_id', '=', 'mapel_master.id')
            ->whereIn('jadwals.guru_id', $jadwalGuruIds)
            ->select('kelas_master.nama_kelas', 'mapel_master.nama_mapel')
            ->distinct()
            ->get();

        $daftarKelasGuru = $jadwals->pluck('nama_kelas')->unique()->values();

        $mapelPerKelas = [];
        foreach ($jadwals->groupBy('nama_kelas') as $kelas => $items) {
            $mapelPerKelas[$kelas] = $items->pluck('nama_mapel')->unique()->implode(' / ');
        }

        $allMapel = $jadwals->pluck('nama_mapel')->unique()->implode(' / ');

        $year = (int) date('Y');
        $month = (int) date('n');
        if ($month >= 7) {
            $tahunAjaran = $year . '/' . ($year + 1);
            $semester = '1 (GANJIL)';
        } else {
            $tahunAjaran = ($year - 1) . '/' . $year;
            $semester = '2 (GENAP)';
        }

        return view('guru.jurnal-preview-pdf', compact('guruName', 'guruNip', 'daftarKelasGuru', 'mapelPerKelas', 'allMapel', 'tahunAjaran', 'semester'));
    }

    public function exportPdf(Request $request)
    {
        date_default_timezone_set('Asia/Jakarta');
        $guruId = session('guru_id') ?? session('admin_id');
        if (!$guruId)
            return redirect()->route('login');

        $guruUser = DB::table('users')->where('id', $guruId)->first();
        $guruName = $guruUser->name ?? (session('user_name') ?? 'Guru');

        $dataGuru = DB::table('guru')->where('id', $guruId)->orWhere('nama_guru', $guruName)->first();
        $rawIdentitas = $dataGuru->nik ?? ($dataGuru->nip ?? ($guruUser->nip ?? ''));
        $digitOnly = preg_replace('/[^0-9]/', '', (string) $rawIdentitas);
        $guruNip = (strlen($digitOnly) === 18) ? $digitOnly : '-';

        $queryJurnal = DB::table('jurnals')
            ->join('kelas_master', 'jurnals.kelas_id', '=', 'kelas_master.id')
            ->join('mapel_master', 'jurnals.mapel_id', '=', 'mapel_master.id')
            ->where('jurnals.guru_id', $guruId)
            ->select('jurnals.*', 'kelas_master.nama_kelas', 'mapel_master.nama_mapel');

        if ($request->filled('kelas_pilihan') && $request->kelas_pilihan !== 'semua') {
            $queryJurnal->where('kelas_master.nama_kelas', $request->kelas_pilihan);
        }

        $currentFilter = $request->query('filter');
        if ($request->filled('tanggal')) {
            $queryJurnal->whereDate('jurnals.tanggal', $request->tanggal);
        } elseif ($currentFilter === 'hari_ini') {
            $queryJurnal->whereDate('jurnals.tanggal', Carbon::today('Asia/Jakarta'));
        } elseif ($currentFilter === '1_minggu') {
            $queryJurnal->whereDate('jurnals.tanggal', '>=', Carbon::now('Asia/Jakarta')->subWeek());
        } elseif ($currentFilter === '1_bulan') {
            $queryJurnal->whereDate('jurnals.tanggal', '>=', Carbon::now('Asia/Jakarta')->subMonth());
        }

        $jurnals = $queryJurnal->orderBy('jurnals.tanggal', 'asc')->get();
        $detectedMapel = $jurnals->pluck('nama_mapel')->unique()->implode(' / ');

        $namaPenyusun = $request->input('nama_penyusun', $guruName);
        $nipPenyusun = $request->input('nip_penyusun', $guruNip) ?: '-';
        $satuanPendidikan = $request->input('satuan_pendidikan', 'MIN 2 Kota Malang');
        $mataPelajaran = $request->filled('mata_pelajaran') ? $request->input('mata_pelajaran') : ($detectedMapel ?: 'Coding');
        $faseKelas = $request->input('kelas_pilihan') && $request->kelas_pilihan !== 'semua' ? $request->input('kelas_pilihan') : 'Semua Kelas';
        $tahunAjaran = $request->input('tahun_ajaran', '2026/2027');
        $semester = $request->input('semester', '1 (GANJIL)');
        $namaKepala = 'NANANG SUKMAWAN SETYABUDI, S.Pd, M.PdI';
        $nipKepala = '1978112720050111002';

        foreach ($jurnals as $index => $j) {
            Carbon::setLocale('id');
            $j->hari_format = Carbon::parse($j->tanggal)->translatedFormat('l');
            $j->tanggal_format = Carbon::parse($j->tanggal)->translatedFormat('d F Y');

            $jadwalMatching = DB::table('jadwals')
                ->where('guru_id', $guruId)
                ->where('kelas_id', $j->kelas_id)
                ->where('mapel_id', $j->mapel_id)
                ->where('hari', $j->hari_format)
                ->orderBy('jam_ke', 'asc')
                ->pluck('jam_ke')
                ->toArray();

            if (count($jadwalMatching) > 1) {
                $j->jam_sesi_display = min($jadwalMatching) . ' - ' . max($jadwalMatching);
            } elseif (count($jadwalMatching) == 1) {
                $j->jam_sesi_display = (string) $jadwalMatching[0];
            } else {
                $j->jam_sesi_display = (string) ($j->jam_ke ?? '1');
            }

            $students = json_decode($j->student_ids, true) ?? [];
            $absenList = [];
            if (is_array($students)) {
                foreach ($students as $s) {
                    if (isset($s['status']) && strtolower($s['status']) !== 'hadir') {
                        $absenList[] = $s['status'];
                    }
                }
            }

            $j->atp_code = "1." . ($index + 1);
            $j->penilaian_text = "Formatif (Observasi KBM)";
            $j->refleksi_text = count($absenList) > 0 ? "KBM berjalan lancar. Terdapat " . count($absenList) . " siswa tidak hadir (" . implode(', ', array_unique($absenList)) . ")." : "Peserta didik antusias, konsep dasar dan target materi tersampaikan dengan baik.";
        }

        $tglDownload = Carbon::now('Asia/Jakarta')->format('d-m-Y');
        $fileName = 'Jurnal_Mengajar_SIJAMPANG_' . $tglDownload . '.pdf';

        if (class_exists('\Barryvdh\DomPDF\Facade\Pdf')) {
            $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadView('guru.jurnal-pdf-template', compact('jurnals', 'namaPenyusun', 'nipPenyusun', 'namaKepala', 'nipKepala', 'satuanPendidikan', 'mataPelajaran', 'faseKelas', 'tahunAjaran', 'semester', 'tglDownload'))->setPaper('a4', 'landscape');
            return $pdf->stream($fileName);
        }

        return view('guru.jurnal-pdf-template', compact('jurnals', 'namaPenyusun', 'nipPenyusun', 'namaKepala', 'nipKepala', 'satuanPendidikan', 'mataPelajaran', 'faseKelas', 'tahunAjaran', 'semester', 'tglDownload'));
    }

    public function exportExcel(Request $request)
    {
        date_default_timezone_set('Asia/Jakarta');
        $guruId = session('guru_id') ?? session('admin_id');
        if (!$guruId)
            return redirect()->route('login');

        $guruName = session('user_name') ?? 'Guru';

        $queryJurnal = DB::table('jurnals')
            ->join('kelas_master', 'jurnals.kelas_id', '=', 'kelas_master.id')
            ->join('mapel_master', 'jurnals.mapel_id', '=', 'mapel_master.id')
            ->where('jurnals.guru_id', $guruId)
            ->select('jurnals.*', 'kelas_master.nama_kelas', 'mapel_master.nama_mapel');

        $currentFilter = $request->query('filter');
        $periodeLabel = 'Semua Periode';

        if ($request->filled('tanggal')) {
            $queryJurnal->whereDate('jurnals.tanggal', $request->tanggal);
            $periodeLabel = Carbon::parse($request->tanggal)->format('d/m/Y');
        } elseif ($currentFilter === 'hari_ini') {
            $queryJurnal->whereDate('jurnals.tanggal', Carbon::today('Asia/Jakarta'));
            $periodeLabel = 'Hari Ini (' . Carbon::today('Asia/Jakarta')->format('d/m/Y') . ')';
        } elseif ($currentFilter === '1_minggu') {
            $queryJurnal->whereDate('jurnals.tanggal', '>=', Carbon::now('Asia/Jakarta')->subWeek());
            $periodeLabel = '1 Minggu Terakhir';
        } elseif ($currentFilter === '1_bulan') {
            $queryJurnal->whereDate('jurnals.tanggal', '>=', Carbon::now('Asia/Jakarta')->subMonth());
            $periodeLabel = '1 Bulan Terakhir';
        }

        $jurnals = $queryJurnal->orderBy('jurnals.tanggal', 'desc')->get();
        $fileName = 'Riwayat_Jurnal_Mengajar_' . date('Y-m-d_H-i') . '.csv';

        $headers = [
            "Content-type" => "text/csv; charset=UTF-8",
            "Content-Disposition" => "attachment; filename=$fileName",
            "Pragma" => "no-cache",
            "Cache-Control" => "must-revalidate, post-check=0, pre-check=0",
            "Expires" => "0"
        ];

        $callback = function () use ($jurnals, $guruName, $periodeLabel, $guruId) {
            $file = fopen('php://output', 'w');
            fputs($file, "\xEF\xBB\xBF");

            fputcsv($file, ['LAPORAN REKAPITULASI JURNAL MENGAJAR GURU']);
            fputcsv($file, ['Nama Guru', $guruName]);
            fputcsv($file, ['Tanggal Export', Carbon::now('Asia/Jakarta')->translatedFormat('d F Y H:i')]);
            fputcsv($file, ['Periode Laporan', $periodeLabel]);
            fputcsv($file, []);

            fputcsv($file, ['No', 'Tanggal Input', 'Tanggal KBM', 'Kelas', 'Mata Pelajaran', 'Waktu Sesi', 'Bahasan Materi', 'Target Berikutnya', 'Ringkasan Kehadiran', 'Catatan Khusus Siswa']);

            $no = 1;
            foreach ($jurnals as $jurnal) {
                Carbon::setLocale('id');
                $hariJ = Carbon::parse($jurnal->tanggal)->translatedFormat('l');
                $jadwalMatch = DB::table('jadwals')
                    ->where('guru_id', $guruId)
                    ->where('kelas_id', $jurnal->kelas_id)
                    ->where('mapel_id', $jurnal->mapel_id)
                    ->where('hari', $hariJ)
                    ->get();

                $waktuArr = [];
                foreach ($jadwalMatch as $jm) {
                    if (!empty($jm->jam_mulai) && !empty($jm->jam_selesai)) {
                        $waktuArr[] = Carbon::parse($jm->jam_mulai)->format('H:i') . ' - ' . Carbon::parse($jm->jam_selesai)->format('H:i');
                    }
                }
                $waktuSesi = count($waktuArr) > 0 ? implode(' | ', $waktuArr) : ('Jam ke-' . ($jurnal->jam_ke ?? '-'));

                $students = json_decode($jurnal->student_ids, true);
                $hadirCount = 0;
                $sakitCount = 0;
                $izinCount = 0;
                $alphaCount = 0;
                $catatanArr = [];

                if (is_array($students)) {
                    foreach ($students as $s) {
                        $status = strtolower($s['status'] ?? 'hadir');
                        if ($status === 'hadir')
                            $hadirCount++;
                        elseif ($status === 'sakit')
                            $sakitCount++;
                        elseif ($status === 'izin')
                            $izinCount++;
                        elseif ($status === 'alpha')
                            $alphaCount++;

                        if (!empty($s['catatan'])) {
                            $siswaDb = DB::table('students')->where('id', $s['student_id'] ?? 0)->first();
                            $nama = $siswaDb ? $siswaDb->name : ('ID:' . ($s['student_id'] ?? '-'));
                            $catatanArr[] = $nama . ' (' . ucfirst($status) . '): "' . $s['catatan'] . '"';
                        }
                    }
                }

                $summaryAbsen = "Hadir: {$hadirCount}, Sakit: {$sakitCount}, Izin: {$izinCount}, Alpha: {$alphaCount}";
                $txtCatatan = count($catatanArr) > 0 ? implode(' | ', $catatanArr) : '-';

                fputcsv($file, [
                    $no++,
                    Carbon::parse($jurnal->created_at)->format('d/m/Y H:i'),
                    Carbon::parse($jurnal->tanggal)->format('d/m/Y'),
                    $jurnal->nama_kelas,
                    $jurnal->nama_mapel,
                    $waktuSesi,
                    $jurnal->materi ?? '-',
                    $jurnal->target_next ?? '-',
                    $summaryAbsen,
                    $txtCatatan
                ]);
            }
            fclose($file);
        };

        return response()->stream($callback, 200, $headers);
    }
}