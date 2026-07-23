@extends('layouts.app')

@section('content')
    <h3 class="mb-3">Perbaikan Nomor Resep per Tanggal</h3>
    <a href="{{ route('resep.fixer.history') }}" class="btn btn-outline-secondary">
        History
    </a>
    <a href="{{ route('suffix.finder.index') }}" class="btn btn-outline-secondary">
        Manual Fix
    </a>
    @if (session('status'))
        <div class="alert alert-success">{{ session('status') }}</div>
    @endif

    <form method="GET" class="row g-2 mb-4">
        <div class="col-md-3">
            <label class="form-label">Tanggal (YYYYMMDD)</label>
            <input class="form-control" name="date" value="{{ $dateYmd }}" placeholder="20251110" required>
        </div>
        <div class="col-md-2">
            <label class="form-label">Min Suffix</label>
            <input class="form-control" name="min_suffix" value="{{ $minSuffix }}" required>
        </div>
        <div class="col-md-2">
            <label class="form-label">Max Suffix</label>
            <input class="form-control" name="max_suffix" value="{{ $maxSuffix }}" required>
        </div>
        <div class="col-md-2 align-self-end">
            <button class="btn btn-primary w-100" name="scan" value="1">Scan</button>
        </div>
    </form>

    @if (!empty($rows))
        <div class="card mb-3">
            <div class="card-body">
                <form method="POST" action="{{ route('resep.fixer.preview') }}" class="row g-2">
                    @csrf
                    <input type="hidden" name="date" value="{{ $dateYmd }}">
                    <input type="hidden" name="min_suffix" value="{{ $minSuffix }}">
                    <input type="hidden" name="max_suffix" value="{{ $maxSuffix }}">
                    <div class="col-md-3">
                        <label class="form-label">Mulai geser ke (Start Suffix)</label>
                        <input class="form-control" name="start_from" value="2000" required>
                    </div>
                    <div class="col-md-2 align-self-end">
                        <button class="btn btn-warning w-100">Preview Mapping</button>
                    </div>
                </form>
            </div>
        </div>

        <div class="table-responsive">
            <table class="table table-sm table-striped">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>No Resep</th>
                        <th>Suffix</th>
                        <th>Tanggal</th>
                        <th>No. Rawat</th>
                        <th>Kode Dokter</th>
                        <th>Aksi</th> {{-- NEW --}}
                    </tr>
                </thead>
                <tbody>
                    @foreach ($rows as $i => $r)
                        <tr>
                            <td>{{ $i + 1 }}</td>
                            <td><code>{{ $r['no_resep'] }}</code></td>
                            <td>{{ $r['suffix'] }}</td>
                            <td>{{ $r['tgl'] }}</td>
                            <td>{{ $r['no_rawat'] }}</td>
                            <td>{{ $r['kd_dokter'] }}</td>
                            <td>
                                <button type="button" class="btn btn-sm btn-outline-info btn-detail"
                                    data-no-resep="{{ $r['no_resep'] }}" data-bs-toggle="modal"
                                    data-bs-target="#detailModal">
                                    Detail
                                </button>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
            <!-- Modal Detail Resep -->
            <div class="modal fade" id="detailModal" tabindex="-1" aria-labelledby="detailModalLabel" aria-hidden="true">
                <div class="modal-dialog modal-xl modal-dialog-scrollable">
                    <div class="modal-content">
                        <div class="modal-header">
                            <h5 class="modal-title" id="detailModalLabel">Detail Resep</h5>
                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                        </div>
                        <div class="modal-body">
                            <div id="detailLoading" class="text-muted">Memuat...</div>
                            <div id="detailContent" class="d-none"></div>
                            <div id="detailError" class="alert alert-danger d-none"></div>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Tutup</button>
                        </div>
                    </div>
                </div>
            </div>

        </div>
    @elseif(request()->has('scan'))
        <div class="alert alert-info">Tidak ditemukan data pada rentang tersebut.</div>
    @endif
    @push('scripts')
        <script>
            (function() {
                const modal = document.getElementById('detailModal');
                const loadingEl = document.getElementById('detailLoading');
                const contentEl = document.getElementById('detailContent');
                const errorEl = document.getElementById('detailError');
                let currentNoResep = null;

                // Klik tombol Detail
                document.addEventListener('click', function(e) {
                    const btn = e.target.closest('.btn-detail');
                    if (!btn) return;
                    currentNoResep = btn.getAttribute('data-no-resep');
                    // Reset state modal
                    loadingEl.classList.remove('d-none');
                    contentEl.classList.add('d-none');
                    errorEl.classList.add('d-none');
                    errorEl.textContent = '';
                    document.getElementById('detailModalLabel').textContent = 'Detail Resep ' + currentNoResep;

                    // Fetch data
                    fetch(`{{ route('resep.fixer.detail', ':no') }}`.replace(':no', currentNoResep), {
                            headers: {
                                'Accept': 'application/json'
                            }
                        })
                        .then(async (r) => {
                            // Kalau bukan 2xx → coba baca text untuk ditampilkan
                            const ct = r.headers.get('content-type') || '';
                            if (!r.ok) {
                                const txt = await r.text();
                                throw new Error(txt || `HTTP ${r.status}`);
                            }
                            // Pastikan JSON
                            if (!ct.includes('application/json')) {
                                const txt = await r.text();
                                throw new Error(txt || 'Response bukan JSON');
                            }
                            return r.json();
                        })
                        .then((data) => {
                            if (!data.ok) throw new Error(data.message || 'Gagal memuat detail');
                            renderDetail(data);
                        })
                        .catch(err => {
                            loadingEl.classList.add('d-none');
                            errorEl.classList.remove('d-none');
                            errorEl.textContent = err.message || 'Terjadi kesalahan memuat detail.';
                        });

                });

                function renderDetail(data) {
                    const h = data.header;
                    const biasa = data.biasa || [];
                    const racik = data.racik || [];
                    const totalBiasa = data.counts?.biasa ?? biasa.length;
                    const totalRacik = data.counts?.racik ?? racik.length;

                    let html = '';

                    // Header
                    html += `
      <div class="row g-2 mb-3">
        <div class="col-md-3"><strong>No Resep:</strong> <code>${currentNoResep}</code></div>
        <div class="col-md-3"><strong>Tanggal:</strong> ${h?.tgl ?? '—'}</div>
        <div class="col-md-3"><strong>No. Rawat:</strong> ${h?.no_rawat ?? '—'}</div>
        <div class="col-md-3"><strong>Kode Dokter:</strong> ${h?.kd_dokter ?? '—'}</div>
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
        <tr>
          <th>#</th>
          <th>Kode Barang</th>
          <th>Jumlah</th>
          <th>Aturan Pakai</th>
          <th>Keterangan</th>
        </tr>
      </thead>
      <tbody>
        ${totalBiasa === 0 ? `
                          <tr><td colspan="5" class="text-center text-muted">Tidak ada</td></tr>`
        : biasa.map((row, i) => {
            const kode = row.kode ?? row.kode_barang ?? row.kode_brng ?? '';
            const jumlah = row.jumlah ?? row.jml ?? '';
            const aturan = row.aturan_pakai ?? '';
            const ket   = row.keterangan ?? '';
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
        <tr>
          <th>#</th>
          <th>No Racik</th>
          <th>Nama Racik</th>
          <th>Jumlah</th>
          <th>Aturan Pakai</th>
          <th>Keterangan</th>
        </tr>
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
