<x-instructor.course-layout :course="$course" :title="'Live Sessions - ' . $course->title">
    <div class="space-y-6">
        <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h2 class="text-lg font-semibold text-gray-900">Jadwal Sesi Live / Meet</h2>
                <p class="text-sm text-gray-500">Kelola jadwal tatap muka daring (Zoom / Google Meet) untuk kelas ini.</p>
            </div>
            <a href="{{ route('instructor.courses.live-sessions.create', $course) }}"
               class="inline-flex items-center justify-center rounded-lg bg-indigo-600 px-4 py-2 text-sm font-medium text-white shadow-sm hover:bg-indigo-700">
                + Buat Jadwal Sesi
            </a>
        </div>

        <x-card>
            @if ($liveSessions->isEmpty())
                <x-empty-state
                    title="Belum ada jadwal sesi live"
                    description="Buat jadwal Zoom atau Google Meet pertama untuk mahasiswa di kelas ini."
                />
            @else
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200 text-sm">
                        <thead class="bg-gray-50 text-left font-medium text-gray-600">
                            <tr>
                                <th class="px-4 py-3">Topik Sesi</th>
                                <th class="px-4 py-3">Platform & Tautan</th>
                                <th class="px-4 py-3">Waktu Pelaksanaan</th>
                                <th class="px-4 py-3">Status</th>
                                <th class="px-4 py-3 text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100 bg-white">
                            @foreach ($liveSessions as $session)
                                <tr>
                                    <td class="px-4 py-3">
                                        <div class="font-medium text-gray-900">{{ $session->title }}</div>
                                        @if ($session->description)
                                            <div class="line-clamp-1 text-xs text-gray-500">{{ $session->description }}</div>
                                        @endif
                                    </td>
                                    <td class="px-4 py-3">
                                        <div class="font-medium text-gray-800">{{ $session->platform_label }}</div>
                                        <a href="{{ $session->meeting_url }}" target="_blank" rel="noopener"
                                           class="text-xs text-indigo-600 hover:underline">
                                            Buka Link Meeting &nearr;
                                        </a>
                                        @if ($session->meeting_id || $session->passcode)
                                            <div class="mt-0.5 text-xs text-gray-500">
                                                @if ($session->meeting_id) ID: {{ $session->meeting_id }} @endif
                                                @if ($session->passcode) &bull; Pass: {{ $session->passcode }} @endif
                                            </div>
                                        @endif
                                    </td>
                                    <td class="px-4 py-3 text-gray-700">
                                        <div>{{ $session->scheduled_at->translatedFormat('d M Y, H:i') }} WIB</div>
                                        <div class="text-xs text-gray-500">Durasi: {{ $session->duration_minutes }} menit</div>
                                    </td>
                                    <td class="px-4 py-3">
                                        @php
                                            $badgeColor = match($session->status) {
                                                'ongoing' => 'bg-green-100 text-green-800',
                                                'completed' => 'bg-gray-100 text-gray-700',
                                                'cancelled' => 'bg-red-100 text-red-700',
                                                default => 'bg-blue-100 text-blue-800',
                                            };
                                            $statusLabel = match($session->status) {
                                                'ongoing' => 'Berlangsung',
                                                'completed' => 'Selesai',
                                                'cancelled' => 'Dibatalkan',
                                                default => 'Terjadwal',
                                            };
                                        @endphp
                                        <span class="inline-flex rounded-full px-2.5 py-0.5 text-xs font-medium {{ $badgeColor }}">
                                            {{ $statusLabel }}
                                        </span>
                                    </td>
                                    <td class="px-4 py-3 text-right">
                                        <div class="inline-flex items-center gap-2">
                                            <a href="{{ route('instructor.courses.live-sessions.edit', [$course, $session]) }}"
                                               class="rounded-md border border-gray-300 px-2.5 py-1 text-xs font-medium text-gray-700 hover:bg-gray-50">
                                                Edit
                                            </a>
                                            <form action="{{ route('instructor.courses.live-sessions.destroy', [$course, $session]) }}"
                                                  method="POST"
                                                  onsubmit="return confirm('Yakin ingin menghapus jadwal sesi live ini?');">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit"
                                                        class="rounded-md border border-red-200 bg-red-50 px-2.5 py-1 text-xs font-medium text-red-600 hover:bg-red-100">
                                                    Hapus
                                                </button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                <div class="mt-4">
                    {{ $liveSessions->links() }}
                </div>
            @endif
        </x-card>
    </div>
</x-instructor.course-layout>