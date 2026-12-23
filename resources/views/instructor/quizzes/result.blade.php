<div class="container">
    <h1>Rekap Nilai — {{ $quiz->title }}</h1>

    <ul>
        <li>Jumlah Siswa Mengerjakan: <strong>{{ $stats['participants'] }}</strong></li>
        <li>Rata-rata Nilai: <strong>{{ $stats['average'] }}</strong></li>
        <li>Nilai Tertinggi: <strong>{{ $stats['highest'] }}</strong></li>
        <li>Nilai Terendah: <strong>{{ $stats['lowest'] }}</strong></li>
    </ul>

    <table border="1" cellpadding="8">
        <thead>
            <tr>
                <th>No</th>
                <th>Nama Siswa</th>
                <th>Benar</th>
                <th>Total Soal</th>
                <th>Nilai</th>
                <th>Waktu Submit</th>
            </tr>
        </thead>
        <tbody>
            @forelse($attempts as $i => $attempt)
                <tr>
                    <td>{{ $i + 1 }}</td>
                    <td>{{ $attempt->student->name ?? 'Siswa #' . $attempt->student_id }}</td>
                    <td>{{ $attempt->correct_count }}</td>
                    <td>{{ $attempt->total_questions }}</td>
                    <td>{{ $attempt->score }}</td>
                    <td>{{ optional($attempt->submitted_at)->format('d M Y H:i') }}</td>
                </tr>
            @empty
                <tr><td colspan="6">Belum ada siswa yang mengerjakan.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>