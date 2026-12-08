<x-student.course-layout :course="$course">
    <div class="space-y-6">
        <div>
            <h2 class="text-lg font-semibold text-gray-900">Jadwal Sesi Live / Meet</h2>
            <p class="text-sm text-gray-500">Ikuti sesi pertemuan daring bersama instruktur kelas.</p>
        </div>

        <x-card>
            <h3 class="mb-4 text-base font-semibold text-gray-800">Sesi Mendatang & Berlangsung</h3>
            @if ($upcomingSessions->isEmpty())
                <x-empty-state
                    title="Tidak ada sesi live terdekat"
                    description="Instruktur belum menjadwalkan sesi Zoom atau Google Meet baru untuk kelas ini."
                />
            @else
                <div class="divide-y divide-gray-100">
                    @foreach ($upcomingSessions as $session)
                        <div class="flex flex-col justify-between gap-4 py-4 sm:flex-row sm:items-center">
                            <div class="space-y-1">
                                <div class="flex items-center gap-2">
                                    <span class="rounded bg-indigo-50 px-2 py-0.5 text-xs font-semibold text-indigo-700">
                                        {{ $session->platform_label }}
                                    </span>
                                    <span class="text-xs text-gray-500">
                                        {{ $session->scheduled_at->translatedFormat('l, d M Y • H:i') }} WIB ({{ $session->duration_minutes }} mnt)
                                    </span>
                                </div>
                                <h4 class="font-semibold text-gray-900">{{ $session->title }}</h4>
                                @if ($session->description)
                                    <p class="text-sm text-gray-600">{{ $session->description }}</p>
                                @endif
                                @if ($session->meeting_id || $session->passcode)
                                    <p class="text-xs text-gray-500">
                                        @if ($session->meeting_id) Meeting ID: <span class="font-mono font-medium">{{ $session->meeting_id }}</span> @endif
                                        @if ($session->passcode) &bull; Passcode: <span class="font-mono font-medium">{{ $session->passcode }}</span> @endif
                                    </p>
                                @endif
                            </div>

                            @if ($session->status !== 'cancelled')
                                <a href="{{ $session->meeting_url }}" target="_blank" rel="noopener"
                                   class="inline-flex shrink-0 items-center justify-center rounded-lg bg-indigo-600 px-4 py-2 text-sm font-medium text-white hover:bg-indigo-700">
                                    Gabung Sesi &nearr;
                                </a>
                            @endif
                        </div>
                    @endforeach
                </div>
            @endif
        </x-card>

        @if ($pastSessions->isNotEmpty())
            <x-card>
                <h3 class="mb-3 text-base font-semibold text-gray-800">Riwayat Sesi Sebelumnya</h3>
                <div class="divide-y divide-gray-100 text-sm">
                    @foreach ($pastSessions as $session)
                        <div class="flex items-center justify-between py-3">
                            <div>
                                <div class="font-medium text-gray-800">{{ $session->title }}</div>
                                <div class="text-xs text-gray-500">
                                    {{ $session->platform_label }} &bull; {{ $session->scheduled_at->translatedFormat('d M Y, H:i') }} WIB
                                </div>
                            </div>
                            <span class="rounded-full bg-gray-100 px-2.5 py-0.5 text-xs text-gray-600">
                                {{ $session->status === 'cancelled' ? 'Dibatalkan' : 'Selesai' }}
                            </span>
                        </div>
                    @endforeach
                </div>
            </x-card>
        @endif
    </div>
</x-student.course-layout>