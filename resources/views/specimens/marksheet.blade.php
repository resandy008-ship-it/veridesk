@php
    $max = 300;
    $total = $doc['total'];
    $pct = number_format($total / 2400 * 100, 2);
@endphp
<!DOCTYPE html>
<html><head><meta charset="utf-8"><style>
    body{margin:0;width:1240px;height:1754px;background:#f7f3e8;font-family:Georgia,serif;color:#1d2a3a}
    .frame{position:absolute;inset:40px;border:6px double #44546a;padding:60px 70px}
    h1{margin:0;text-align:center;font-size:46px;letter-spacing:1px}
    .sub{text-align:center;font-size:22px;margin-top:6px;color:#44546a}
    h2{text-align:center;font-size:30px;margin:40px 0 30px;letter-spacing:6px;border-top:2px solid #44546a;border-bottom:2px solid #44546a;padding:12px 0}
    .grid{display:grid;grid-template-columns:260px 1fr;row-gap:14px;font-size:25px}
    .grid b{font-weight:normal;color:#44546a}
    table{width:100%;border-collapse:collapse;margin-top:40px;font-size:24px}
    th,td{border:1px solid #44546a;padding:11px 14px}
    th{background:#e5dfcf;text-align:left}
    td.n{text-align:right;width:170px}
    .totals{margin-top:30px;font-size:26px;display:grid;grid-template-columns:1fr 1fr;row-gap:12px}
    .sign{position:absolute;bottom:90px;left:70px;right:70px;display:flex;justify-content:space-between;font-size:22px}
    .sig{font:italic 40px 'Brush Script MT',cursive;border-bottom:1px solid #1d2a3a;width:330px;text-align:center}
</style></head><body>
@include('specimens.watermark')
<div class="frame">
    <h1>{{ $record['institution'] ?? 'Kaveri University (fictional)' }}</h1>
    <div class="sub">Office of the Controller of Examinations</div>
    <h2>STATEMENT OF MARKS</h2>
    <div class="grid">
        <b>Name of Candidate</b><span>{{ strtoupper($doc['name']) }}</span>
        <b>Roll No.</b><span>{{ $doc['number'] }}</span>
        <b>Programme</b><span>{{ $record['program'] ?? '' }}</span>
        <b>Date of Birth</b><span>{{ isset($record['date_of_birth']) ? \Carbon\Carbon::parse($record['date_of_birth'])->format('d/m/Y') : '' }}</span>
        <b>Year of Passing</b><span>{{ $record['graduation_year'] ?? '' }}</span>
    </div>
    <table>
        <tr><th>Subject</th><th>Max. Marks</th><th>Marks Obtained</th></tr>
        @foreach ($subjects as $name => $marks)
            <tr><td>{{ $name }}</td><td class="n">{{ $max }}</td><td class="n">{{ $marks }}</td></tr>
        @endforeach
    </table>
    <div class="totals">
        <span>Grand Total: <b>{{ $total }} / 2400</b></span><span>Percentage: <b>{{ $pct }}%</b></span>
        <span>CGPA: <b>{{ number_format($doc['cgpa'], 1) }} / 10</b></span><span>Result: <b>PASS - First Division</b></span>
    </div>
    <div class="sign">
        <div>Date of issue: 15/07/{{ $record['graduation_year'] ?? 2023 }}</div>
        <div style="text-align:center"><div class="sig">A. Raghavan</div>Controller of Examinations</div>
    </div>
</div>
</body></html>
