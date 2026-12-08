@csrf
<div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
    <div class="sm:col-span-2">
        <x-label for="title" value="Judul / Topik Sesi Live" />
        <x-input id="title" name="title" type="text" class="mt-1 block w-full"
                 :value="old('title', $liveSession->title ?? '')" required placeholder="Contoh: Pertemuan 3 - Diskusi Studi Kasus" />
        <x-input-error :messages="$errors->get('title')" class="mt-1" />
    </div>

    <div>
        <x-label for="platform" value="Platform Meeting" />
        <select id="platform" name="platform"
                class="mt-1 block w-full rounded-lg border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
            @foreach (['zoom' => 'Zoom Meeting', 'google_meet' => 'Google Meet', 'teams' => 'Microsoft Teams', 'other' => 'Lainnya'] as $val => $label)
                <option value="{{ $val }}" @selected(old('platform', $liveSession->platform ?? 'zoom') === $val)>
                    {{ $label }}
                </option>
            @endforeach
        </select>
        <x-input-error :messages="$errors->get('platform')" class="mt-1" />
    </div>

    <div>
        <x-label for="meeting_url" value="Tautan (URL) Meeting" />
        <x-input id="meeting_url" name="meeting_url" type="url" class="mt-1 block w-full"
                 :value="old('meeting_url', $liveSession->meeting_url ?? '')" required placeholder="https://zoom.us/j/..." />
        <x-input-error :messages="$errors->get('meeting_url')" class="mt-1" />
    </div>

    <div>
        <x-label for="meeting_id" value="Meeting ID (Opsional)" />
        <x-input id="meeting_id" name="meeting_id" type="text" class="mt-1 block w-full"
                 :value="old('meeting_id', $liveSession->meeting_id ?? '')" placeholder="812 3456 7890" />
        <x-input-error :messages="$errors->get('meeting_id')" class="mt-1" />
    </div>

    <div>
        <x-label for="passcode" value="Passcode (Opsional)" />
        <x-input id="passcode" name="passcode" type="text" class="mt-1 block w-full"
                 :value="old('passcode', $liveSession->passcode ?? '')" placeholder="123456" />
        <x-input-error :messages="$errors->get('passcode')" class="mt-1" />
    </div>

    <div>
        <x-label for="scheduled_at" value="Tanggal & Waktu Mulai" />
        <x-input id="scheduled_at" name="scheduled_at" type="datetime-local" class="mt-1 block w-full"
                 :value="old('scheduled_at', isset($liveSession) ? $liveSession->scheduled_at->format('Y-m-d\TH:i') : '')" required />
        <x-input-error :messages="$errors->get('scheduled_at')" class="mt-1" />
    </div>

    <div>
        <x-label for="duration_minutes" value="Durasi (Menit)" />
        <x-input id="duration_minutes" name="duration_minutes" type="number" min="15" max="480" class="mt-1 block w-full"
                 :value="old('duration_minutes', $liveSession->duration_minutes ?? 60)" required />
        <x-input-error :messages="$errors->get('duration_minutes')" class="mt-1" />
    </div>

    @if (isset($liveSession))
        <div class="sm:col-span-2">
            <x-label for="status" value="Status Sesi" />
            <select id="status" name="status"
                    class="mt-1 block w-full rounded-lg border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                @foreach (['scheduled' => 'Terjadwal', 'ongoing' => 'Sedang Berlangsung', 'completed' => 'Selesai', 'cancelled' => 'Dibatalkan'] as $val => $label)
                    <option value="{{ $val }}" @selected(old('status', $liveSession->status) === $val)>
                        {{ $label }}
                    </option>
                @endforeach
            </select>
            <x-input-error :messages="$errors->get('status')" class="mt-1" />
        </div>
    @endif

    <div class="sm:col-span-2">
        <x-label for="description" value="Catatan / Agenda Sesi (Opsional)" />
        <x-textarea id="description" name="description" rows="3" class="mt-1 block w-full"
                    placeholder="Tuliskan materi yang akan dibahas atau persiapan sebelum sesi...">{{ old('description', $liveSession->description ?? '') }}</x-textarea>
        <x-input-error :messages="$errors->get('description')" class="mt-1" />
    </div>
</div>

<div class="mt-6 flex items-center justify-end gap-3">
    <a href="{{ route('instructor.courses.live-sessions.index', $course) }}"
       class="rounded-lg border border-gray-300 px-4 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50">
        Batal
    </a>
    <button type="submit"
            class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-medium text-white shadow-sm hover:bg-indigo-700">
        {{ $submitLabel ?? 'Simpan Jadwal' }}
    </button>
</div>