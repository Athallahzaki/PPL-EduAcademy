<x-layouts.app title="Create Event">
    <div class="mx-auto max-w-4xl space-y-6">
        <x-page-header title="Create Event & Webinar" description="Publish a public event or webinar with speaker information, schedule, and optional RSVP capacity." />

        <div class="rounded-2xl border border-gray-200/80 bg-white p-6 shadow-xs sm:p-8">
            <form
                method="POST"
                action="{{ route('admin.events.store') }}"
                class="space-y-6"
                x-data="{ venueType: @js(old('venue_type', 'platform')) }"
            >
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
                        <x-label for="description" value="Description & Agenda" required />
                        <x-textarea
                            id="description"
                            name="description"
                            rows="4"
                            minlength="20"
                            placeholder="Describe the seminar topics, target audience, and key takeaways..."
                            required
                        >{{ old('description') }}</x-textarea>
                        <p class="mt-1 text-xs text-gray-500">Required (minimum 20 characters). Use letters and numbers (cannot be blank or spaces only).</p>
                        <x-input-error :messages="$errors->get('description')" />
                    </div>
                </div>

                <div class="space-y-4 pt-2">
                    <h2 class="text-base font-semibold text-gray-900 border-b border-gray-100 pb-2">Schedule &amp; Venue</h2>

                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                        @php($minEventDateTime = now()->addDay()->startOfDay()->format('Y-m-d\TH:i'))
                        <div>
                            <x-label for="start_time" value="Start Date & Time" required />
                            <x-input
                                id="start_time"
                                name="start_time"
                                type="datetime-local"
                                min="{{ $minEventDateTime }}"
                                value="{{ old('start_time') }}"
                                required
                            />
                            <x-input-error :messages="$errors->get('start_time')" />
                        </div>

                        <div>
                            <x-label for="end_time" value="End Date & Time" required />
                            <x-input
                                id="end_time"
                                name="end_time"
                                type="datetime-local"
                                min="{{ $minEventDateTime }}"
                                value="{{ old('end_time') }}"
                                required
                            />
                            <x-input-error :messages="$errors->get('end_time')" />
                        </div>
                    </div>

                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <div>
                            <x-label for="venue_type" value="Venue / Platform" required />
                            <x-select id="venue_type" name="venue_type" x-model="venueType" required>
                                <option value="platform">Online Platform (Zoom / Google Meet / Teams)</option>
                                <option value="venue">Offline Venue (Physical Location)</option>
                            </x-select>
                            <x-input-error :messages="$errors->get('venue_type')" />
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

                    <div x-show="venueType === 'platform'" x-cloak>
                        <x-label for="meeting_url" value="Meeting Link (Zoom / Google Meet / Teams)" required />
                        <x-input
                            id="meeting_url"
                            name="meeting_url"
                            type="url"
                            placeholder="https://meet.google.com/..."
                            value="{{ old('meeting_url') }}"
                            x-bind:required="venueType === 'platform'"
                            x-bind:disabled="venueType !== 'platform'"
                        />
                        <p class="mt-1 text-xs text-gray-500">Must be a valid URL starting with http:// or https://.</p>
                        <x-input-error :messages="$errors->get('meeting_url')" />
                    </div>

                    <div x-show="venueType === 'venue'" x-cloak>
                        <x-label for="location" value="Venue Name / Address" required />
                        <x-input
                            id="location"
                            name="location"
                            type="text"
                            placeholder="Example: Main Auditorium, Telkom University"
                            value="{{ old('location') }}"
                            x-bind:required="venueType === 'venue'"
                            x-bind:disabled="venueType !== 'venue'"
                        />
                        <x-input-error :messages="$errors->get('location')" />
                    </div>
                </div>

                <x-form-actions :cancel="route('admin.events.index')" submit="Publish Event" />
            </form>
        </div>
    </div>
</x-layouts.app>
