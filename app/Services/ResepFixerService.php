<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;

class ResepFixerService
{
    /** SIMRS: hanya untuk READ+UPDATE no_resep */
    protected string $simrsConn = 'simrs';

    /** LOG: disimpan di koneksi default (lokal) */
    protected string $logConn; // <— HAPUS = null

    protected array $tables = ['resep_obat', 'resep_dokter', 'resep_dokter_racikan'];

    public function __construct()
    {
        // pakai default connection untuk log (DB::getDefaultConnection())
        $this->logConn = config('database.default');
    }

    public function scan(string $dateYmd, int $minSuffix = 9000, int $maxSuffix = 9999): array
    {
        $prefix = $dateYmd;
        $like   = $prefix . '%';

        $rows = DB::connection($this->simrsConn)
            ->table('resep_obat as ro')
            ->selectRaw("ro.no_resep, RIGHT(ro.no_resep,4) AS suffix,
                         COALESCE(ro.tgl_peresepan, ro.tgl_perawatan) AS tgl,
                         ro.no_rawat, ro.kd_dokter")
            ->whereRaw("ro.no_resep LIKE ?", [$like])
            ->whereBetween(DB::raw("RIGHT(ro.no_resep,4)"), [
                str_pad($minSuffix, 4, '0', STR_PAD_LEFT),
                str_pad($maxSuffix, 4, '0', STR_PAD_LEFT),
            ])
            ->orderBy('suffix', 'desc')
            ->get()
            ->map(fn($r) => (array)$r)
            ->all();

        return $rows;
    }

    public function existsInAny(string $noResep): bool
    {
        foreach ($this->tables as $t) {
            if (DB::connection($this->simrsConn)->table($t)->where('no_resep', $noResep)->exists()) {
                return true;
            }
        }
        return false;
    }

    public function nextFreeNumber(string $dateYmd, int &$cursorSuffix, int $maxSuffix = 9999): ?string
    {
        $prefix = $dateYmd;
        while ($cursorSuffix <= $maxSuffix) {
            $candidate = $prefix . str_pad($cursorSuffix, 4, '0', STR_PAD_LEFT);
            if (!$this->existsInAny($candidate)) {
                return $candidate;
            }
            $cursorSuffix++;
        }
        return null;
    }

    public function makePreviewMapping(string $dateYmd, array $badRows, int $startSuffix): array
    {
        $mapping = [];
        $cursor  = $startSuffix;

        foreach ($badRows as $row) {
            $old = $row['no_resep'];
            if ($old === ($dateYmd . str_pad($cursor, 4, '0', STR_PAD_LEFT))) {
                $cursor++;
                continue;
            }
            $new = $this->nextFreeNumber($dateYmd, $cursor);
            if ($new === null) {
                $mapping[$old] = null;
                break;
            }
            $mapping[$old] = $new;
            $cursor++;
        }

        return $mapping;
    }

    /**
     * Fase-1: transaksi di SIMRS (update 3 tabel).
     * Fase-2: insert log di DB lokal (non-transactional cross-DB).
     */
    public function applyMapping(array $mapping, array $noRawatMap = []): array
    {
        $updated = 0;
        $skipped = 0;
        $errors = [];
        $committedChanges = [];

        DB::connection($this->simrsConn)->transaction(function () use ($mapping, &$updated, &$skipped, &$committedChanges, $noRawatMap) {
            foreach ($mapping as $old => $new) {
                if (!$new) {
                    $skipped++;
                    continue;
                }
                if ($this->existsInAny($new)) {
                    $skipped++;
                    continue;
                }

                foreach ($this->tables as $t) {
                    DB::connection($this->simrsConn)->table($t)->where('no_resep', $old)->update(['no_resep' => $new]);
                }

                $updated++;
                $committedChanges[] = [
                    'old'         => $old,
                    'new'         => $new,
                    'date_prefix' => substr($new, 0, 8),
                    'no_rawat'    => $noRawatMap[$old] ?? null, // <-- simpan no_rawat
                ];
            }
        });

        if (!empty($committedChanges)) {
            $now = now();
            $bulk = array_map(function ($c) use ($now) {
                return [
                    'old_no_resep' => $c['old'],
                    'new_no_resep' => $c['new'],
                    'date_prefix'  => $c['date_prefix'],
                    'no_rawat'     => $c['no_rawat'],   // <-- ke kolom baru
                    'changed_at'   => $now,
                    'changed_by'   => auth()->id() ?? null,
                    'meta'         => json_encode([]),
                ];
            }, $committedChanges);

            DB::connection($this->logConn)->table('resep_fixer_logs')->insert($bulk);
        }

        return compact('updated', 'skipped', 'errors');
    }
}
