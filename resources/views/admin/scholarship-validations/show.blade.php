<x-layouts.app title="Review Scholarship Application">
    <div class="mx-auto max-w-5xl space-y-6">
        <!-- Header & Back Navigation -->
        <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
            <div class="flex items-center gap-3">
                <a
                    href="{{ route('admin.scholarship-validations.index') }}"
                    class="rounded-xl border border-gray-200 bg-white p-2 text-gray-500 hover:bg-gray-50 hover:text-gray-900 transition-colors shadow-xs"
                    title="Back to validation queue"
                >
                    <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M10.5 19.5L3 12m0 0l7.5-7.5M3 12h18" />
                    </svg>
                </a>
                <div>
                    <div class="flex flex-wrap items-center gap-2.5">
                        <h1 class="text-2xl font-bold tracking-tight text-gray-900">
                            {{ $application->student?->name ?? 'Unknown Student' }}
                        </h1>
                        <x-badge :variant="$application->status->badgeColor()" size="lg">
                            {{ $application->status->label() }}
                        </x-badge>
                    </div>
                    <p class="mt-1 text-xs text-gray-500">
                        Applied for <span class="font-semibold text-gray-700">{{ $application->scholarship?->title }}</span>
                        on {{ $application->applied_at->format('M d, Y H:i') }}
                    </p>
                </div>
            </div>

            <x-button :href="route('admin.scholarship-validations.document', $application)" variant="secondary">
                Download Requirement File
            </x-button>
        </div>

        <x-input-error :messages="$errors->get('status')" />

        <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
            <!-- Left Column: Applicant Details & Scholarship Requirements -->
            <div class="space-y-6 lg:col-span-2">
                <x-card>
                    <x-slot:header>
                        <h2 class="text-sm font-bold uppercase tracking-wider text-gray-900">Applicant Submission</h2>
                    </x-slot:header>

                    <div class="space-y-4 text-sm">
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 pb-4 border-b border-gray-100">
                            <div>
                                <p class="text-xs font-semibold uppercase tracking-wider text-gray-400">Student Name</p>
                                <p class="mt-1 font-semibold text-gray-900">{{ $application->student?->name ?? '-' }}</p>
                            </div>
                            <div>
                                <p class="text-xs font-semibold uppercase tracking-wider text-gray-400">Email Address</p>
                                <p class="mt-1 text-gray-700">{{ $application->student?->email ?? '-' }}</p>
                            </div>
                        </div>

                        <div>
                            <p class="text-xs font-semibold uppercase tracking-wider text-gray-400 mb-2">Supporting Notes</p>
                            @if ($application->notes)
                                <div class="rounded-xl border border-gray-100 bg-gray-50 p-4 text-sm text-gray-700 whitespace-pre-line">
                                    {{ $application->notes }}
                                </div>
                            @else
                                <p class="text-xs text-gray-400 italic">No supporting notes provided by the applicant.</p>
                            @endif
                        </div>

                        <div class="pt-2 flex items-center justify-between rounded-xl border border-indigo-100 bg-indigo-50/60 p-4">
                            <div>
                                <p class="text-xs font-bold text-indigo-950">Uploaded Requirement File</p>
                                <p class="text-xs text-indigo-700 mt-0.5">{{ $application->downloadFilename() }}</p>
                            </div>
                            <x-button :href="route('admin.scholarship-validations.document', $application)" size="sm">
                                Download
                            </x-button>
                        </div>
                    </div>
                </x-card>

                @if ($application->scholarship)
                    <x-card>
                        <x-slot:header>
                            <div class="flex items-center justify-between">
                                <h2 class="text-sm font-bold uppercase tracking-wider text-gray-900">Program Requirements</h2>
                                <span class="text-xs text-gray-500">
                                    Remaining seats: <strong class="text-gray-900">{{ number_format($application->scholarship->remainingQuota()) }} / {{ number_format($application->scholarship->quota) }}</strong>
                                </span>
                            </div>
                        </x-slot:header>

                        <div class="rounded-xl border border-slate-100 bg-slate-50/70 p-4 text-sm text-gray-700 leading-relaxed whitespace-pre-line">
                            {{ $application->scholarship->requirements }}
                        </div>
                    </x-card>
                @endif
            </div>

            <!-- Right Column: Validation Decision Form -->
            <div class="space-y-6">
                <x-card>
                    <x-slot:header>
                        <h2 class="text-base font-bold text-gray-900">Validation Decision</h2>
                    </x-slot:header>

                    <form method="POST" action="{{ route('admin.scholarship-validations.update', $application) }}" class="space-y-4">
                        @csrf
                        @method('PATCH')

                        <div>
                            <x-label for="admin_notes" value="Validation Notes (Optional)" />
                            <x-textarea
                                id="admin_notes"
                                name="admin_notes"
                                rows="4"
                                placeholder="Provide feedback or reason for approval/rejection..."
                            >{{ old('admin_notes', $application->admin_notes) }}</x-textarea>
                            <x-input-error :messages="$errors->get('admin_notes')" />
                        </div>

                        <div class="grid grid-cols-2 gap-3 pt-1">
                            <button
                                type="submit"
                                name="status"
                                value="approved"
                                class="inline-flex items-center justify-center rounded-xl bg-emerald-600 px-4 py-2.5 text-xs font-semibold text-white shadow-xs hover:bg-emerald-700 focus:outline-none focus:ring-2 focus:ring-emerald-500 focus:ring-offset-1 transition-colors"
                            >
                                Approve
                            </button>

                            <button
                                type="submit"
                                name="status"
                                value="rejected"
                                class="inline-flex items-center justify-center rounded-xl bg-rose-600 px-4 py-2.5 text-xs font-semibold text-white shadow-xs hover:bg-rose-700 focus:outline-none focus:ring-2 focus:ring-rose-500 focus:ring-offset-1 transition-colors"
                            >
                                Reject
                            </button>
                        </div>
                    </form>

                    @if ($application->reviewed_at)
                        <div class="mt-4 pt-4 border-t border-gray-100 text-xs text-gray-500 space-y-1">
                            <div class="flex items-center justify-between">
                                <span>Last Reviewed:</span>
                                <span class="font-medium text-gray-900">{{ $application->reviewed_at->format('M d, Y H:i') }}</span>
                            </div>
                            <div class="flex items-center justify-between">
                                <span>Reviewed By:</span>
                                <span class="font-medium text-gray-900">{{ $application->reviewer?->name ?? 'System Admin' }}</span>
                            </div>
                        </div>
                    @endif
                </x-card>
            </div>
        </div>
    </div>
</x-layouts.app>
