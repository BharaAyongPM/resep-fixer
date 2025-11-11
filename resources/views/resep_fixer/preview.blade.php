@extends('layouts.app')

@section('content')
    <h3 class="mb-3">Preview Mapping ({{ $dateYmd }})</h3>

    <div class="alert alert-info">
        Start suffix: <strong>{{ $start_from }}</strong>. Nomor target yang sudah dipakai akan otomatis dilewati.
    </div>

    <form method="POST" action="{{ route('resep.fixer.apply') }}">
        @csrf
        <div class="table-responsive">
            <table class="table table-sm table-bordered align-middle">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>No Resep Lama</th>
                        <th>No Resep Baru</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    @php $i=1; @endphp
                    @foreach ($mapping as $old => $new)
                        @php
                            $row = $rowsByNoResep[$old] ?? null;
                            $noRawat = $row['no_rawat'] ?? null;
                        @endphp
                        <tr>
                            <td>{{ $i++ }}</td>
                            <td>
                                <code>{{ $old }}</code>
                                @if ($noRawat)
                                    <div class="text-muted small">No. Rawat: {{ $noRawat }}</div>
                                @endif
                            </td>
                            <td>
                                @if ($new)
                                    <code>{{ $new }}</code>
                                    <input type="hidden" name="mapping[{{ $old }}]" value="{{ $new }}">
                                    <input type="hidden" name="mapping_no_rawat[{{ $old }}]"
                                        value="{{ $noRawat }}">
                                @else
                                    <span class="text-danger">—</span>
                                @endif
                            </td>
                            <td>
                                @if ($new)
                                    <span class="badge bg-success">OK</span>
                                @else
                                    <span class="badge bg-danger">Tidak ada slot kosong</span>
                                @endif
                            </td>
                        </tr>
                    @endforeach

                </tbody>
            </table>
        </div>

        <div class="d-flex gap-2">
            <a href="{{ route('resep.fixer.index', ['date' => $dateYmd, 'scan' => 1]) }}"
                class="btn btn-secondary">Kembali</a>
            <button class="btn btn-danger" onclick="return confirm('Eksekusi update di 3 tabel?')">Apply Perubahan</button>
        </div>
    </form>
@endsection
