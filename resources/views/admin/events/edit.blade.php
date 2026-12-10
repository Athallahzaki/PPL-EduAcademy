<x-layouts.app title="Edit Event">
    <div class="mx-auto max-w-4xl space-y-6">
        <x-page-header title="Edit Event &amp; Webinar" description="Update event details, schedule, meeting link, or publication status." />

        <div class="rounded-2xl border border-gray-200/80 bg-white p-6 shadow-xs sm:p-8">
            <form method="POST" action="{{ route('admin.events.update', $event) }}" class="space-y-6">
                @csrf
                @method('PUT')

                <div class="space-y-4">
                    <h2 class="text-base font-semibold text-gray-900 border-b border-gray-100 pb-2">Event Information</h2>

                    <div>
                        <x-label for="title" value="Event Title" required />
                        <x-input
                            id="title"
                            name="title"
                            type="text"
                            value="{{ old('title', $event->title) }}"
                            required
                            autofocus
                        />
                        <x-input-error :messages="$errors->get('title')" />
                    </div>

                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <div>
                            <x-label for="speaker" value="Speaker / Host" />
                            <x-input
                                id="speaker"
                                name="speaker"
                                type="text"
                                value="{{ old('speaker', $event->speaker) }}"
                            />
                            <x-input-error :messages="$errors->get('speaker')" />
                        </div>

                        <div>
                            <x-label for="status" value="Publication Status" required />
                            <x-select id="status" name="status" required>
                                <option value="published" @selected(old('status', $event->status->value) === 'published')>Published</option>
                                <option value="draft" @selected(old('status', $event->status->value) === 'draft')>Draft</option>
                                <option value="closed" @selected(old('status', $event->status->value) === 'closed')>Closed</option>
                                <option value="cancelled" @selected(old('status', $event->status->value) === 'cancelled')>Cancelled</option>
                            </x-select>
                            <x-input-error :messages="$errors->get('status')" />
                        </div>
                    </div>

                    <div>
                        <x-label for="description" value="Description &amp; Agenda" />
                        <x-textarea
                            id="description"
                            name="description"
                            rows="4"
                        >{{ old('description', $event->description) }}</x-textarea>
                        <x-input-error :messages="$errors->get('description')" />
                    </div>
                </div>

                <div class="space-y-4 pt-2">
                    <h2 class="text-base font-semibold text-gray-900 border-b border-gray-100 pb-2">Schedule &amp; Venue</h2>

                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <div>
                            <x-label for="start_time" value="Start Date &amp; Time" required />
                            <x-input
                                id="start_time"
                                name="start_time"
                                type="datetime-local"
                                value="{{ old('start_time', $event->start_time->format('Y-m-d\TH:i')) }}"
                                required
                            />
                            <x-input-error :messages="$errors->get('start_time')" />
                        </div>

                        <div>
                            <x-label for="end_time" value="End Date &amp; Time" required />
                            <x-input
                                id="end_time"
                                name="end_time"
                                type="datetime-local"
                                value="{{ old('end_time', $event->end_time->format('Y-m-d\TH:i')) }}"
                                required
                            />
                            <x-input-error :messages="$errors->get('end_time')" />
                        </div>
                    </div>

                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <div>
                            <x-label for="location" value="Venue / Platform" />
                            <x-input
                                id="location"
                                name="location"
                                type="text"
                                value="{{ old('location', $event->location) }}"
                            />
                            <x-input-error :messages="$errors->get('location')" />
                        </div>

                        <div>
                            <x-label for="quota" value="Participant Quota (Optional)" />
                            <x-input
                                id="quota"
                                name="quota"
                                type="number"
                                min="1"
                                value="{{ old('quota', $event->quota) }}"
                            />
                            <x-input-error :messages="$errors->get('quota')" />
                        </div>
                    </div>

                    <div>
                        <x-label for="meeting_url" value="Meeting Link (Zoom / Google Meet / Teams)" />
                        <x-input
                            id="meeting_url"
                            name="meeting_url"
                            type="url"
                            value="{{ old('meeting_url', $event->meeting_url) }}"
                        />
                        <x-input-error :messages="$errors->get('meeting_url')" />
                    </div>
                </div>

                <x-form-actions :cancel="route('admin.events.show', $event)" submit="Save Changes" />
            </form>
        </div>
    </div>
</x-layouts.app>
