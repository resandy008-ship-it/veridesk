@php
    $months = [1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
    $dob = isset($record['date_of_birth']) ? \Carbon\Carbon::parse($record['date_of_birth']) : \Carbon\Carbon::parse('1999-05-02');
    $year = $record['graduation_year'] ?? 2021;
    $photo = $doc['photo'] ?? false;
@endphp
<!DOCTYPE html>
<html><head><meta charset="utf-8"><style>
    body{margin:0;width:1754px;height:1240px;font-family:'Times New Roman',serif;color:#1b2b20;
         background:{{ $photo ? 'radial-gradient(circle at 30% 20%,#8a8f94,#3d4247)' : '#fbf8ef' }}}
    .paper{position:absolute;inset:{{ $photo ? '70px 90px' : '0' }};background:#fbf8ef;padding:70px 110px;
           {{ $photo ? 'transform:rotate(-2.5deg);filter:blur(1.1px) brightness(.93);box-shadow:0 20px 60px rgba(0,0,0,.55);' : '' }}}
    .border{position:absolute;inset:30px;border:5px solid #2f5d3a;outline:2px solid #2f5d3a;outline-offset:8px}
    h1{text-align:center;margin:20px 0 0;font-size:50px;letter-spacing:2px}
    .sub{text-align:center;font-size:24px}
    .title{text-align:center;font-size:82px;letter-spacing:22px;margin:36px 0 10px;color:#2f5d3a}
    .no{text-align:center;font-size:24px}
    p{font-size:29px;text-align:center;line-height:1.55;margin:16px 0}
    .name{font-size:52px;font-weight:bold;letter-spacing:2px}
    .sign{position:absolute;bottom:90px;left:140px;right:140px;display:flex;justify-content:space-between;font-size:23px;text-align:center}
    .sig{font:italic 42px 'Brush Script MT',cursive;border-bottom:1px solid #1b2b20;width:360px}
</style></head><body>
@unless ($photo) @include('specimens.watermark') @endunless
<div class="paper">
    @if ($photo) @include('specimens.watermark') @endif
    <div class="border"></div>
    <h1>{{ strtoupper($record['institution'] ?? 'Universitas Nusantara Raya (fictional)') }}</h1>
    <div class="sub">Keputusan Rektor tentang Kelulusan Mahasiswa</div>
    <div class="title">IJAZAH</div>
    <div class="no">Nomor Ijazah: {{ $doc['number'] }}</div>
    <p>dengan ini menyatakan bahwa</p>
    <p class="name">{{ strtoupper($doc['name']) }}</p>
    <p>lahir di Padang, tanggal {{ $dob->day }} {{ $months[$dob->month] }} {{ $dob->year }},<br>
       telah menyelesaikan pendidikan pada program <b>{{ $record['program'] ?? 'Sarjana Ilmu Komunikasi (S1)' }}</b><br>
       dengan Indeks Prestasi Kumulatif <b>{{ number_format($doc['cgpa'], 2, ',', '.') }}</b> dari skala 4,00,<br>
       dinyatakan lulus pada tanggal 28 Agustus {{ $year }} dan berhak menyandang gelar akademik yang sesuai.</p>
    <div class="sign">
        <div><div class="sig">Hartono S.</div>Dekan</div>
        <div><div class="sig">Ratna Dewi</div>Rektor</div>
    </div>
</div>
</body></html>
