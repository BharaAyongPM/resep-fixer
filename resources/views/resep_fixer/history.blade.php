@extends('layouts.app')

@section('content')
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h3 class="mb-0">History Perubahan Nomor Resep</h3>
        <a href="{{ route('resep.fixer.index') }}" class="btn btn-outline-primary">Kembali ke Tool</a>
    </div>

    <form method="GET" class="row g-2 mb-3">
        <div class="col-md-4">
            <label class="form-label">Cari (no resep / no rawat / date prefix)</label>
            <input type="text" class="form-control" name="q" value="{{ $q }}"
                placeholder="mis: 202511109999, 20251110, 1234/56/XX">
        </div>
        <div class="col-md-3">
            <label class="form-label">Dari Tanggal</label>
            <input type="date" class="form-control" name="date_from" value="{{ $dateFrom }}">
        </div>
        <div class="col-md-3">
            <label class="form-label">Sampai Tanggal</label>
            <input type="date" class="form-control" name="date_to" value="{{ $dateTo }}">
        </div>
        <div class="col-md-2 align-self-end">
            <button class="btn btn-secondary w-100">Filter</button>
        </div>
    </form>

    <div class="card">
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-sm table-striped mb-0">
                    <thead>
                        <tr>
                            <th style="width: 60px;">#</th>
                            <th>Waktu</th>
                            <th>Old No Resep</th>
                            <th>New No Resep</th>
                            <th>Date Prefix</th>
                            <th>No. Rawat</th>
                            <th>Changed By</th>
                            <th>Aksi</th> {{-- NEW --}}
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($logs as $i => $log)
                            <tr>
                                <td>{{ ($logs->currentPage() - 1) * $logs->perPage() + $i + 1 }}</td>
                                <td>{{ \Carbon\Carbon::parse($log->changed_at)->timezone('Asia/Jakarta')->format('Y-m-d H:i:s') }}
                                </td>
                                <td><code>{{ $log->old_no_resep }}</code></td>
                                <td><code>{{ $log->new_no_resep }}</code></td>
                                <td>{{ $log->date_prefix }}</td>
                                <td>{{ $log->no_rawat ?? '—' }}</td>
                                <td>{{ $log->changed_by ?? '—' }}</td>
                                <td class="d-flex gap-2">
                                    {{-- Detail resep BARU (default) --}}
                                    <button type="button" class="btn btn-sm btn-outline-primary btn-detail"
                                        data-no-resep="{{ $log->new_no_resep }}" data-bs-toggle="modal"
                                        data-bs-target="#detailModal">
                                        Detail
                                    </button>

                                    {{-- Opsional: detail resep LAMA (hapus tombol ini kalau tidak perlu)
                                    <button type="button" class="btn btn-sm btn-outline-secondary btn-detail"
                                        data-no-resep="{{ $log->old_no_resep }}" data-bs-toggle="modal"
                                        data-bs-target="#detailModal">
                                        Old
                                    </button> --}}
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="text-center text-muted p-3">Belum ada data</td>
                            </tr>
                        @endforelse
                    </tbody>

                </table>
                <!-- Modal Detail Resep (single) -->
                <div class="modal fade" id="detailModal" tabindex="-1" aria-labelledby="detailModalLabel"
                    aria-hidden="true">
                    <div class="modal-dialog modal-xl modal-dialog-scrollable">
                        <div class="modal-content">
                            <div class="modal-header">
                                <h5 class="modal-title" id="detailModalLabel">Detail Resep</h5>
                                <button type="button" class="btn-close" data-bs-dismiss="modal"
                                    aria-label="Tutup"></button>
                            </div>
                            <div class="modal-body">
                                <div id="detailLoading" class="text-muted">Memuat...</div>
                                <div id="detailError" class="alert alert-danger d-none"></div>
                                <div id="detailContent" class="d-none"></div>
                            </div>
                            <div class="modal-footer">
                                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Tutup</button>
                            </div>
                        </div>
                    </div>
                </div>

            </div>
        </div>
        @if ($logs->hasPages())
            <div class="card-footer">
                {{ $logs->links() }}
            </div>
        @endif
    </div>
    @push('scripts')
        <script>
            (function() {
                const loadingEl = document.getElementById('detailLoading');
                const contentEl = document.getElementById('detailContent');
                const errorEl = document.getElementById('detailError');
                const titleEl = document.getElementById('detailModalLabel');
                let currentNoResep = null;

                document.addEventListener('click', function(e) {
                    const btn = e.target.closest('.btn-detail');
                    if (!btn) return;

                    currentNoResep = btn.getAttribute('data-no-resep') || '';
                    titleEl.textContent = 'Detail Resep ' + currentNoResep;

                    // reset UI
                    loadingEl.classList.remove('d-none');
                    contentEl.classList.add('d-none');
                    contentEl.innerHTML = '';
                    errorEl.classList.add('d-none');
                    errorEl.textContent = '';

                    fetch(`{{ route('resep.fixer.detail', ':no') }}`.replace(':no', currentNoResep), {
                            headers: {
                                'Accept': 'application/json'
                            }
                        })
                        .then(async r => {
                            const ct = r.headers.get('content-type') || '';
                            if (!r.ok) throw new Error(await r.text() || `HTTP ${r.status}`);
                            if (!ct.includes('application/json')) throw new Error(await r.text() ||
                                'Response bukan JSON');
                            return r.json();
                        })
                        .then(data => {
                            if (!data.ok) throw new Error(data.message || 'Gagal memuat detail');
                            renderDetail(data);
                        })
                        .catch(err => {
                            loadingEl.classList.add('d-none');
                            errorEl.classList.remove('d-none');
                            errorEl.textContent = err.message || 'Terjadi kesalahan';
                        });
                });

                function renderDetail(data) {
                    const h = data.header;
                    const biasa = data.biasa || [];
                    const racik = data.racik || [];
                    const totalBiasa = data.counts?.biasa ?? biasa.length;
                    const totalRacik = data.counts?.racik ?? racik.length;

                    let html = '';

                    // Header ringkas
                    html += `
      <div class="row g-2 mb-3">
        <div class="col-md-3"><strong>No Resep:</strong> <code>${escapeHtml(currentNoResep)}</code></div>
        <div class="col-md-3"><strong>Tanggal:</strong> ${escapeHtml(h?.tgl ?? '—')}</div>
        <div class="col-md-3"><strong>No. Rawat:</strong> ${escapeHtml(h?.no_rawat ?? '—')}</div>
        <div class="col-md-3"><strong>Kode Dokter:</strong> ${escapeHtml(h?.kd_dokter ?? '—')}</div>
      </div>
    `;

                    // Resep Biasa
                    html += `
      <div class="mb-2 d-flex align-items-center gap-2">
        <h6 class="mb-0">Resep Biasa</h6>
        <span class="badge bg-primary">${totalBiasa}</span>
      </div>
      <div class="table-responsive mb-4">
        <table class="table table-sm table-bordered">
          <thead>
            <tr><th>#</th><th>Kode</th><th>Jumlah</th><th>Aturan Pakai</th><th>Keterangan</th></tr>
          </thead>
          <tbody>
            ${totalBiasa === 0 ? `
                              <tr><td colspan="5" class="text-center text-muted">Tidak ada</td></tr>`
            : biasa.map((row, i) => {
                const kode   = row.kode ?? row.kode_barang ?? row.kode_brng ?? '';
                const jumlah = row.jumlah ?? row.jml ?? '';
                const aturan = row.aturan_pakai ?? '';
                const ket    = row.keterangan ?? '';
                return `
                                  <tr>
                                    <td>${i+1}</td>
                                    <td>${escapeHtml(kode)}</td>
                                    <td>${escapeHtml(jumlah)}</td>
                                    <td>${escapeHtml(aturan)}</td>
                                    <td>${escapeHtml(ket)}</td>
                                  </tr>
                                `;
            }).join('')}
          </tbody>
        </table>
      </div>
    `;

                    // Resep Racikan
                    html += `
      <div class="mb-2 d-flex align-items-center gap-2">
        <h6 class="mb-0">Resep Racikan</h6>
        <span class="badge bg-success">${totalRacik}</span>
      </div>
      <div class="table-responsive">
        <table class="table table-sm table-bordered">
          <thead>
            <tr><th>#</th><th>No Racik</th><th>Nama Racik</th><th>Jumlah</th><th>Aturan Pakai</th><th>Keterangan</th></tr>
          </thead>
          <tbody>
            ${totalRacik === 0 ? `
                              <tr><td colspan="6" class="text-center text-muted">Tidak ada</td></tr>`
            : racik.map((row, i) => {
                const noRacik = row.no_racik ?? '';
                const nama    = row.nama_racik ?? '';
                const jumlah  = row.jumlah ?? row.jml_dr ?? '';
                const aturan  = row.aturan_pakai ?? '';
                const ket     = row.keterangan ?? '';
                return `
                                  <tr>
                                    <td>${i+1}</td>
                                    <td>${escapeHtml(noRacik)}</td>
                                    <td>${escapeHtml(nama)}</td>
                                    <td>${escapeHtml(jumlah)}</td>
                                    <td>${escapeHtml(aturan)}</td>
                                    <td>${escapeHtml(ket)}</td>
                                  </tr>
                                `;
            }).join('')}
          </tbody>
        </table>
      </div>
    `;

                    contentEl.innerHTML = html;
                    loadingEl.classList.add('d-none');
                    contentEl.classList.remove('d-none');
                }

                function escapeHtml(s) {
                    if (s === null || s === undefined) return '';
                    return String(s)
                        .replace(/&/g, '&amp;')
                        .replace(/</g, '&lt;')
                        .replace(/>/g, '&gt;')
                        .replace(/"/g, '&quot;')
                        .replace(/'/g, '&#039;');
                }
            })();
        </script>
    @endpush
@endsection
