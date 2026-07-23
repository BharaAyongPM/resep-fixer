@extends('layouts.app')

@section('content')
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h3 class="mb-0">Cari Berdasarkan Suffix (3 hari terakhir)</h3>
        <div class="d-flex gap-2">
            <a href="{{ route('resep.fixer.index') }}" class="btn btn-outline-secondary">Tool Tanggal</a>
            <a href="{{ route('resep.fixer.history') }}" class="btn btn-outline-secondary">History</a>
        </div>
    </div>

    <div class="alert alert-info">
        Window data: <strong>{{ $from }}</strong> s.d. <strong>{{ $to }}</strong> (maks. 10 baris).
    </div>

    @if (session('status'))
        <div class="alert alert-success">{{ session('status') }}</div>
    @endif

    @if (session('error'))
        <div class="alert alert-danger">{{ session('error') }}</div>
    @endif

    @if ($error)
        <div class="alert alert-danger">{{ $error }}</div>
    @endif

    <form method="GET" class="row g-2 mb-4">
        <div class="col-md-4">
            <label class="form-label">Suffix (4 digit) atau Range</label>
            <input class="form-control" name="range" value="{{ $range }}" placeholder="cth: 4444 atau 4444-4450"
                required>
            <div class="form-text">Contoh: <code>4444</code> atau <code>4444-4445</code></div>
        </div>
        <div class="col-md-2 align-self-end">
            <button class="btn btn-primary w-100">Cari</button>
        </div>
    </form>

    @if (!empty($rows))
        <div class="table-responsive">
            <table class="table table-sm table-striped">
                <thead>
                    <tr>
                        <th style="width:60px">#</th>
                        <th>No Resep</th>
                        <th>Suffix</th>
                        <th>Tanggal</th>
                        <th>No. Rawat</th>
                        <th>Kode Dokter</th>
                        <th style="width:260px;">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($rows as $i => $r)
                        @php
                            $tglYmd = \Carbon\Carbon::parse($r['tgl'])->format('Ymd');
                        @endphp
                        <tr>
                            <td>{{ $i + 1 }}</td>
                            <td><code>{{ $r['no_resep'] }}</code></td>
                            <td>{{ $r['suffix'] }}</td>
                            <td>{{ $r['tgl'] }}</td>
                            <td>{{ $r['no_rawat'] }}</td>
                            <td>{{ $r['kd_dokter'] }}</td>
                            <td>
                                <div class="d-flex flex-wrap gap-2">
                                    {{-- Detail --}}
                                    <button type="button" class="btn btn-sm btn-outline-info btn-detail"
                                        data-no-resep="{{ $r['no_resep'] }}" data-bs-toggle="modal"
                                        data-bs-target="#detailModal">
                                        Detail
                                    </button>

                                    {{-- Change via ResepFixer (single) --}}
                                    <button type="button" class="btn btn-sm btn-outline-warning btn-change-fixer"
                                        data-no-resep="{{ $r['no_resep'] }}" data-tgl="{{ $r['tgl'] }}"
                                        data-tglymd="{{ $tglYmd }}" data-suffix="{{ $r['suffix'] }}"
                                        data-bs-toggle="modal" data-bs-target="#changeModal">
                                        Change
                                    </button>
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        {{-- Modal Detail Resep (pakai endpoint resep.fixer.detail) --}}
        <div class="modal fade" id="detailModal" tabindex="-1" aria-labelledby="detailModalLabel" aria-hidden="true">
            <div class="modal-dialog modal-xl modal-dialog-scrollable">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title" id="detailModalLabel">Detail Resep</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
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

        {{-- Modal Change → kirim ke ResepFixer::preview --}}
        <div class="modal fade" id="changeModal" tabindex="-1" aria-labelledby="changeModalLabel" aria-hidden="true">
            <div class="modal-dialog">
                <div class="modal-content">
                    <form method="POST" action="{{ route('resep.fixer.preview') }}">
                        @csrf
                        <div class="modal-header">
                            <h5 class="modal-title" id="changeModalLabel">Pindah Nomor Resep (via ResepFixer)</h5>
                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                        </div>
                        <div class="modal-body">
                            <p class="mb-2">
                                <strong>No Resep:</strong> <code id="cfNoResep">-</code><br>
                                <strong>Tanggal:</strong> <span id="cfTgl">-</span><br>
                                <strong>Suffix Saat Ini:</strong> <span id="cfSuffix">-</span>
                            </p>

                            {{-- Hidden input yang diharapkan ResepFixer::preview --}}
                            <input type="hidden" name="date" id="cfInputDate">
                            <input type="hidden" name="min_suffix" id="cfInputMin">
                            <input type="hidden" name="max_suffix" id="cfInputMax">

                            <div class="mb-3">
                                <label class="form-label">Mulai geser ke suffix (Start From)</label>
                                <input type="number" name="start_from" id="cfInputStart" class="form-control"
                                    min="0" max="9999" placeholder="mis. 2000" required>
                                <div class="form-text">
                                    ResepFixer akan mencari suffix kosong mulai angka ini, lalu menampilkan preview mapping
                                    seperti biasa.
                                </div>
                            </div>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                            <button type="submit" class="btn btn-primary">
                                Lanjut ke Preview ResepFixer
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    @elseif(request()->has('range'))
        <div class="alert alert-warning">Tidak ada data untuk suffix tersebut pada 3 hari terakhir.</div>
    @endif

    @push('scripts')
        <script>
            (function() {
                const loadingEl = document.getElementById('detailLoading');
                const contentEl = document.getElementById('detailContent');
                const errorEl = document.getElementById('detailError');
                const titleEl = document.getElementById('detailModalLabel');
                let currentNoResep = null;

                // DETAIL
                document.addEventListener('click', function(e) {
                    const btn = e.target.closest('.btn-detail');
                    if (!btn) return;

                    currentNoResep = btn.getAttribute('data-no-resep') || '';
                    titleEl.textContent = 'Detail Resep ' + currentNoResep;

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

                    html += `
        <div class="row g-2 mb-3">
          <div class="col-md-3"><strong>No Resep:</strong> <code>${escapeHtml(currentNoResep)}</code></div>
          <div class="col-md-3"><strong>Tanggal:</strong> ${escapeHtml(h?.tgl ?? '—')}</div>
          <div class="col-md-3"><strong>No. Rawat:</strong> ${escapeHtml(h?.no_rawat ?? '—')}</div>
          <div class="col-md-3"><strong>Kode Dokter:</strong> ${escapeHtml(h?.kd_dokter ?? '—')}</div>
        </div>
      `;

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

                // CHANGE → isi form di modal untuk kirim ke ResepFixer::preview
                const cfNoResep = document.getElementById('cfNoResep');
                const cfTgl = document.getElementById('cfTgl');
                const cfSuffix = document.getElementById('cfSuffix');
                const cfInputDate = document.getElementById('cfInputDate');
                const cfInputMin = document.getElementById('cfInputMin');
                const cfInputMax = document.getElementById('cfInputMax');
                const cfInputStart = document.getElementById('cfInputStart');

                document.addEventListener('click', function(e) {
                    const btn = e.target.closest('.btn-change-fixer');
                    if (!btn) return;

                    const noResep = btn.getAttribute('data-no-resep') || '';
                    const tgl = btn.getAttribute('data-tgl') || '';
                    const tglYmd = btn.getAttribute('data-tglymd') || '';
                    const suffix = btn.getAttribute('data-suffix') || '';

                    cfNoResep.textContent = noResep;
                    cfTgl.textContent = tgl;
                    cfSuffix.textContent = suffix;

                    cfInputDate.value = tglYmd; // YYYYMMDD
                    cfInputMin.value = suffix; // min_suffix = suffix
                    cfInputMax.value = suffix; // max_suffix = suffix

                    cfInputStart.value = ''; // kosongkan tiap buka
                });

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
