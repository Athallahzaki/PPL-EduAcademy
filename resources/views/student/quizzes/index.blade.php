<div class="container">
    <h1>Daftar Kuis</h1>
    <table border="1" cellpadding="8">
        <thead>
            <tr>
                <th>Judul Kuis</th>
                <th>Jumlah Soal</th>
                <th>Status</th>
                <th>Aksi</th>
            </tr>
        </thead>
        <tbody>
            @forelse($quizzes as $quiz)
                @php $attempt = $quiz->attempts->first(); @endphp
                <tr>
                    <td>{{ $quiz->title }}</td>
                    <td>{{ $quiz->questions_count }}</td>
                    <td>{{ $attempt ? 'Selesai (Nilai: ' . $attempt->score . ')' : 'Belum Dikerjakan' }}</td>
                    <td>
                        @if($attempt)
                            <a href="{{ route('student.quizzes.result', $attempt) }}">Lihat Hasil</a>
                        @else
                            <a href="{{ route('student.quizzes.show', $quiz) }}">Kerjakan Kuis</a>
                        @endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="4">Belum ada kuis tersedia.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>