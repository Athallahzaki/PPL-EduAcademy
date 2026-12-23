<div class="container">
    <h1>Manajemen Kuis</h1>
    <a href="{{ route('instructor.quizzes.create') }}">+ Buat Kuis</a>

    @if(session('success'))
        <p>{{ session('success') }}</p>
    @endif

    <table border="1" cellpadding="8">
        <thead>
            <tr>
                <th>Judul</th>
                <th>Jumlah Soal</th>
                <th>Peserta</th>
                <th>Status</th>
                <th>Aksi</th>
            </tr>
        </thead>
        <tbody>
            @forelse($quizzes as $quiz)
                <tr>
                    <td>{{ $quiz->title }}</td>
                    <td>{{ $quiz->questions_count }}</td>
                    <td>{{ $quiz->attempts_count }}</td>
                    <td>{{ $quiz->is_published ? 'Published' : 'Draft' }}</td>
                    <td>
                        <a href="{{ route('instructor.quizzes.edit', $quiz) }}">Edit & Soal</a> |
                        <a href="{{ route('instructor.quizzes.results', $quiz) }}">Rekap Nilai</a> |
                        <form action="{{ route('instructor.quizzes.destroy', $quiz) }}" method="POST" style="display:inline" onsubmit="return confirm('Hapus kuis ini?')">
                            @csrf
                            @method('DELETE')
                            <button type="submit">Hapus</button>
                        </form>
                    </td>
                </tr>
            @empty
                <tr><td colspan="5">Belum ada kuis.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>