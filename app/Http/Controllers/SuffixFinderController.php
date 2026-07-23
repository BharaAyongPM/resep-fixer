<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class SuffixFinderController extends Controller
{
    public function index(Request $request)
    {
        $range = trim((string) $request->get('range', ''));
        $rows  = [];

        $tz   = 'Asia/Jakarta';
        $to   = Carbon::now($tz)->toDateString();
        $from = Carbon::now($tz)->subDays(2)->toDateString(); // 3 hari: hari ini, -1, -2

        $minSuffix = null;
        $maxSuffix = null;
        $error     = null;

        if ($range !== '') {
            if (preg_match('/^\s*(\d{1,4})(?:\s*-\s*(\d{1,4}))?\s*$/', $range, $m)) {
                $min = str_pad($m[1], 4, '0', STR_PAD_LEFT);
                $max = isset($m[2]) ? str_pad($m[2], 4, '0', STR_PAD_LEFT) : $min;

                $minSuffix = (int) $min;
                $maxSuffix = (int) $max;
                if ($minSuffix > $maxSuffix) {
                    [$minSuffix, $maxSuffix] = [$maxSuffix, $minSuffix];
                }

                $conn = 'simrs';

                $rows = DB::connection($conn)->table('resep_obat')
                    ->selectRaw("
                        no_resep,
                        COALESCE(tgl_peresepan, tgl_perawatan) AS tgl,
                        no_rawat,
                        kd_dokter,
                        CAST(RIGHT(no_resep,4) AS UNSIGNED) AS suffix
                    ")
                    ->whereBetween(
                        DB::raw('COALESCE(tgl_peresepan, tgl_perawatan)'),
                        [$from, $to]
                    )
                    ->whereBetween(
                        DB::raw('CAST(RIGHT(no_resep,4) AS UNSIGNED)'),
                        [$minSuffix, $maxSuffix]
                    )
                    ->orderByDesc('tgl')
                    ->orderByDesc('suffix')
                    ->limit(10)
                    ->get()
                    ->map(fn($r) => (array) $r)
                    ->all();
            } else {
                $error = 'Format range tidak valid. Contoh: 4444 atau 4444-4450';
            }
        }

        return view('suffix_finder.index', [
            'range'     => $range,
            'minSuffix' => $minSuffix,
            'maxSuffix' => $maxSuffix,
            'from'      => $from,
            'to'        => $to,
            'rows'      => $rows,
            'error'     => $error,
        ]);
    }
}
