<x-layouts.app title="Create Event">
    <div class="mx-auto max-w-4xl space-y-6">
        <x-page-header title="Create Event &amp; Webinar" description="Publish a public event or webinar with speaker information, schedule, and optional RSVP capacity." />

        <div class="rounded-2xl border border-gray-200/80 bg-white p-6 shadow-xs sm:p-8">
            <form method="POST" action="{{ route('admin.events.store') }}" class="space-y-6">
                @csrf

                <div class="space-y-4">
                    <h2 class="text-base font-semibold text-gray-900 border-b border-gray-100 pb-2">Event Information</h2>

                    <div>
                        <x-label for="title" value="Event Title" required />
                        <x-input
                            id="title"
                            name="title"
                            type="text"
                            placeholder="Example: Career Readiness & Tech Portfolio Webinar"
                            value="{{ old('title') }}"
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
                                placeholder="Example: Dr. Sarah Jenkins"
                                value="{{ old('speaker') }}"
                            />
                            <x-input-error :messages="$errors->get('speaker')" />
                        </div>

                        <div>
                            <x-label for="status" value="Publication Status" required />
                            <x-select id="status" name="status" required>
                                <option value="published" @selected(old('status', 'published') === 'published')>Published (Open for RSVP)</option>
                                <option value="draft" @selected(old('status') === 'draft')>Draft (Hidden)</option>
                                <option value="closed" @selected(old('status') === 'closed')>Closed</option>
                                <option value="cancelled" @selected(old('status') === 'cancelled')>Cancelled</option>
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
                            placeholder="Describe the seminar topics, target audience, and key takeaways..."
                        >{{ old('description') }}</x-textarea>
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
                                value="{{ old('start_time') }}"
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
                                value="{{ old('end_time') }}"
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
                                placeholder="Example: Online via Zoom / Main Auditorium"
                                value="{{ old('location') }}"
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
                                placeholder="Leave blank for unlimited seats"
                                value="{{ old('quota') }}"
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
                            placeholder="https://meet.google.com/..."
                            value="{{ old('meeting_url') }}"
                        />
                        <x-input-error :messages="$errors->get('meeting_url')" />
                    </div>
                </div>

                <x-form-actions :cancel="route('admin.events.index')" submit="Publish Event" />
            </form>
        </div>
    </div>
</x-layouts.app>
