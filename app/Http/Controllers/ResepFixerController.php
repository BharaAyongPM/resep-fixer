<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Services\ResepFixerService;
use Illuminate\Support\Facades\DB;

class ResepFixerController extends Controller
{
    public function __construct(private ResepFixerService $svc) {}

    public function index(Request $req)
    {
        $dateYmd   = $req->get('date', now('Asia/Jakarta')->format('Ymd'));
        $minSuffix = (int)($req->get('min_suffix', 9000));
        $maxSuffix = (int)($req->get('max_suffix', 9999));

        $rows = [];
        if ($req->has('scan')) {
            $rows = $this->svc->scan($dateYmd, $minSuffix, $maxSuffix);
        }

        return view('resep_fixer.index', compact('dateYmd', 'minSuffix', 'maxSuffix', 'rows'));
    }

    public function preview(Request $req)
    {
        $data = $req->validate([
            'date'        => 'required|digits:8',
            'start_from'  => 'required|integer|min:1|max:9999',
            'min_suffix'  => 'required|integer|min:1|max:9999',
            'max_suffix'  => 'required|integer|min:1|max:9999',
        ]);

        $rows = $this->svc->scan($data['date'], $data['min_suffix'], $data['max_suffix']);
        $mapping = $this->svc->makePreviewMapping($data['date'], $rows, (int)$data['start_from']);

        // lookup no_rawat per no_resep lama
        $rowsByNoResep = collect($rows)->keyBy('no_resep')->toArray();


        return view('resep_fixer.preview', [
            'dateYmd'       => $data['date'],
            'start_from'    => (int)$data['start_from'],
            'rows'          => $rows,
            'rowsByNoResep' => $rowsByNoResep, // <-- dikirim ke view
            'mapping'       => $mapping,
        ]);
    }
    public function apply(Request $req)
    {
        $validated = $req->validate([
            'mapping'           => 'required|array',
            'mapping_no_rawat'  => 'nullable|array',
        ]);

        $noRawatMap = $validated['mapping_no_rawat'] ?? [];
        $result = $this->svc->applyMapping($validated['mapping'], $noRawatMap);

        return redirect()->route('resep.fixer.index')
            ->with('status', "Updated: {$result['updated']}, Skipped: {$result['skipped']}");
    }

    public function history(Request $req)
    {
        $q        = trim((string)$req->get('q', ''));
        $dateFrom = $req->get('date_from'); // format YYYY-MM-DD
        $dateTo   = $req->get('date_to');   // format YYYY-MM-DD

        $logs = DB::table('resep_fixer_logs')
            ->when($q !== '', function ($qb) use ($q) {
                $like = "%{$q}%";
                $qb->where(function ($w) use ($like) {
                    $w->where('old_no_resep', 'like', $like)
                        ->orWhere('new_no_resep', 'like', $like)
                        ->orWhere('no_rawat', 'like', $like)
                        ->orWhere('date_prefix', 'like', $like);
                });
            })
            ->when($dateFrom, function ($qb) use ($dateFrom) {
                // compare by changed_at (timestamp)
                $qb->whereDate('changed_at', '>=', $dateFrom);
            })
            ->when($dateTo, function ($qb) use ($dateTo) {
                $qb->whereDate('changed_at', '<=', $dateTo);
            })
            ->orderByDesc('changed_at')
            ->paginate(20)
            ->withQueryString();

        return view('resep_fixer.history', compact('logs', 'q', 'dateFrom', 'dateTo'));
    }
    public function detail(string $noResep)
    {
        try {
            // no_resep 12–14 digit (YYYYMMDD + 4 digit, beberapa instalasi 14 char)
            if (!preg_match('/^\d{12,14}$/', $noResep)) {
                return response()->json(['ok' => false, 'message' => 'Format no_resep tidak valid'], 422);
            }

            $conn = 'simrs';

            // Header resep (opsional ada/tidak)
            $header = DB::connection($conn)->table('resep_obat')
                ->selectRaw("no_resep, COALESCE(tgl_peresepan, tgl_perawatan) AS tgl, no_rawat, kd_dokter")
                ->where('no_resep', $noResep)
                ->first();

            // === Helper cek kolom via SHOW COLUMNS (tanpa Doctrine) ===
            $getCols = function (string $table) use ($conn) {
                try {
                    $rows = DB::connection($conn)->select("SHOW COLUMNS FROM {$table}");
                    // kembalikan set lowercase untuk gampang dibandingkan
                    $set = [];
                    foreach ($rows as $r) {
                        $name = is_array($r) ? ($r['Field'] ?? null) : ($r->Field ?? null);
                        if ($name) $set[strtolower($name)] = true;
                    }
                    return $set;
                } catch (\Throwable $e) {
                    return []; // table tak ada / tak bisa diakses
                }
            };
            $has = function (array $set, string $col) {
                return isset($set[strtolower($col)]);
            };

            // ===== resep_dokter =====
            $rdSet = $getCols('resep_dokter');

            // map kolom dinamis
            $colKodeBiasa   = $has($rdSet, 'kode_brng') ? 'kode_brng' : ($has($rdSet, 'kode_barang') ? 'kode_barang' : null);
            $colJumlahBiasa = $has($rdSet, 'jml') ? 'jml' : ($has($rdSet, 'jumlah') ? 'jumlah' : null);
            $colAturanBiasa = $has($rdSet, 'aturan_pakai') ? 'aturan_pakai' : null;
            $colKetBiasa    = $has($rdSet, 'keterangan') ? 'keterangan' : null; // opsional

            $selectBiasa = ['no_resep'];
            if ($colKodeBiasa)   $selectBiasa[] = "{$colKodeBiasa} as kode";
            if ($colJumlahBiasa) $selectBiasa[] = "{$colJumlahBiasa} as jumlah";
            if ($colAturanBiasa) $selectBiasa[] = "{$colAturanBiasa} as aturan_pakai";
            if ($colKetBiasa)    $selectBiasa[] = "{$colKetBiasa} as keterangan";

            $biasa = collect(); // default kosong
            if (count($selectBiasa) > 1) {
                $biasa = DB::connection($conn)->table('resep_dokter')
                    ->selectRaw(implode(', ', $selectBiasa))
                    ->where('no_resep', $noResep)
                    ->limit(500)
                    ->get();
            }

            // ===== resep_dokter_racikan (bisa jadi tidak ada) =====
            $racik = collect();
            $rdrSet = $getCols('resep_dokter_racikan');
            if (!empty($rdrSet)) {
                $colNoRacik   = $has($rdrSet, 'no_racik') ? 'no_racik' : null;
                $colNamaRacik = $has($rdrSet, 'nama_racik') ? 'nama_racik' : null;
                $colJumlahR   = $has($rdrSet, 'jml_dr') ? 'jml_dr' : ($has($rdrSet, 'jumlah') ? 'jumlah' : null);
                $colAturanR   = $has($rdrSet, 'aturan_pakai') ? 'aturan_pakai' : null;
                $colKetR      = $has($rdrSet, 'keterangan') ? 'keterangan' : null;

                $selectRacik = ['no_resep'];
                if ($colNoRacik)   $selectRacik[] = "{$colNoRacik} as no_racik";
                if ($colNamaRacik) $selectRacik[] = "{$colNamaRacik} as nama_racik";
                if ($colJumlahR)   $selectRacik[] = "{$colJumlahR} as jumlah";
                if ($colAturanR)   $selectRacik[] = "{$colAturanR} as aturan_pakai";
                if ($colKetR)      $selectRacik[] = "{$colKetR} as keterangan";

                if (count($selectRacik) > 1) {
                    $racik = DB::connection($conn)->table('resep_dokter_racikan')
                        ->selectRaw(implode(', ', $selectRacik))
                        ->where('no_resep', $noResep)
                        ->limit(500)
                        ->get();
                }
            }

            return response()->json([
                'ok'     => true,
                'header' => $header,
                'biasa'  => $biasa,
                'racik'  => $racik,
                'counts' => ['biasa' => $biasa->count(), 'racik' => $racik->count()],
            ], 200);
        } catch (\Throwable $e) {
            return response()->json([
                'ok'      => false,
                'message' => 'Terjadi kesalahan server saat mengambil detail.',
                'debug'   => app()->hasDebugModeEnabled() ? $e->getMessage() : null,
            ], 500);
        }
    }
}
