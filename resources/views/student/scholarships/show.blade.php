<x-layouts.app :title="$scholarship->title">
    <div class="mx-auto max-w-5xl space-y-6">
        <!-- Back Navigation -->
        <div class="flex items-center justify-between">
            <a
                href="{{ route('student.scholarships.index') }}"
                class="inline-flex items-center gap-1.5 text-xs font-semibold text-gray-500 hover:text-gray-900 transition-colors"
            >
                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M10.5 19.5L3 12m0 0l7.5-7.5M3 12h18" />
                </svg>
                Back to Scholarships
            </a>

            <a
                href="{{ route('student.scholarships.index', ['tab' => 'applications']) }}"
                class="text-xs font-semibold text-indigo-600 hover:text-indigo-700"
            >
                View My Applications &rarr;
            </a>
        </div>

        <!-- Program Header -->
        <div class="rounded-2xl border border-gray-200/80 bg-white p-6 sm:p-8 shadow-xs">
            <div class="flex flex-wrap items-center gap-2.5 mb-3">
                @if ($scholarship->isOpen())
                    <x-badge variant="green">Open ({{ $scholarship->daysRemaining() }} days left)</x-badge>
                @elseif ($scholarship->isExpired())
                    <x-badge variant="rose">Registration Closed</x-badge>
                @else
                    <x-badge variant="amber">Not Yet Open</x-badge>
                @endif

                @if ($application)
                    <x-badge :variant="$application->status->badgeColor()">
                        Application: {{ $application->status->label() }}
                    </x-badge>
                @endif
            </div>

            <h1 class="text-2xl sm:text-3xl font-extrabold tracking-tight text-gray-900">
                {{ $scholarship->title }}
            </h1>

            <div class="mt-4 flex flex-wrap items-center gap-x-6 gap-y-2 text-xs text-gray-500">
                <span>Quota: <strong class="text-gray-900">{{ number_format($scholarship->remainingQuota()) }}</strong> of {{ number_format($scholarship->quota) }} seats remaining</span>
                @if ($scholarship->start_date)
                    <span>Opens: <strong class="text-gray-900">{{ $scholarship->start_date->format('M d, Y') }}</strong></span>
                @endif
                <span>Deadline: <strong class="text-gray-900">{{ $scholarship->deadline->format('M d, Y') }}</strong></span>
            </div>
        </div>

        <!-- Main Grid -->
        <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
            <!-- Left Column: Description & Requirements -->
            <div class="space-y-6 lg:col-span-2">
                @if ($scholarship->description)
                    <x-card>
                        <x-slot:header>
                            <h2 class="text-sm font-bold uppercase tracking-wider text-gray-900">Program Description</h2>
                        </x-slot:header>
                        <div class="text-sm text-gray-700 leading-relaxed whitespace-pre-line">
                            {{ $scholarship->description }}
                        </div>
                    </x-card>
                @endif

                <x-card>
                    <x-slot:header>
                        <div class="flex items-center justify-between">
                            <h2 class="text-sm font-bold uppercase tracking-wider text-gray-900">Eligibility &amp; Document Requirements</h2>
                            <span class="rounded-lg bg-indigo-50 px-2.5 py-1 text-xs font-semibold text-indigo-600">Required</span>
                        </div>
                    </x-slot:header>
                    <div class="rounded-xl border border-slate-100 bg-slate-50/70 p-4 text-sm text-gray-700 leading-relaxed whitespace-pre-line">
                        {{ $scholarship->requirements }}
                    </div>
                </x-card>
            </div>

            <!-- Right Column: Application Submission / Status -->
            <div class="space-y-6">
                @if ($application)
                    <!-- Existing Application Status Card -->
                    <x-card>
                        <x-slot:header>
                            <div class="flex items-center justify-between">
                                <h2 class="text-base font-bold text-gray-900">Your Application</h2>
                                <x-badge :variant="$application->status->badgeColor()">
                                    {{ $application->status->label() }}
                                </x-badge>
                            </div>
                        </x-slot:header>

                        <div class="space-y-4 text-xs">
                            <div class="space-y-2 border-b border-gray-100 pb-3">
                                <div class="flex items-center justify-between">
                                    <span class="text-gray-500">Submitted On</span>
                                    <span class="font-medium text-gray-900">{{ $application->applied_at->format('M d, Y H:i') }}</span>
                                </div>
                                @if ($application->reviewed_at)
                                    <div class="flex items-center justify-between">
                                        <span class="text-gray-500">Reviewed On</span>
                                        <span class="font-medium text-gray-900">{{ $application->reviewed_at->format('M d, Y H:i') }}</span>
                                    </div>
                                @endif
                            </div>

                            @if ($application->isApproved())
                                <div class="rounded-xl border border-emerald-200 bg-emerald-50 p-3 text-emerald-800 leading-relaxed">
                                    Congratulations! Your scholarship application has been <strong>approved</strong> by the administrator.
                                </div>
                            @elseif ($application->isRejected())
                                <div class="rounded-xl border border-rose-200 bg-rose-50 p-3 text-rose-800 leading-relaxed">
                                    Your scholarship application was <strong>rejected</strong>. Please review any feedback below.
                                </div>
                            @else
                                <div class="rounded-xl border border-amber-200 bg-amber-50 p-3 text-amber-800 leading-relaxed">
                                    Your application is currently <strong>pending review</strong> by the administrator.
                                </div>
                            @endif

                            @if ($application->admin_notes)
                                <div>
                                    <p class="font-semibold text-gray-700 mb-1">Admin Feedback</p>
                                    <p class="rounded-xl border border-gray-100 bg-gray-50 p-3 text-gray-700 whitespace-pre-line">
                                        {{ $application->admin_notes }}
                                    </p>
                                </div>
                            @endif

                            @if ($application->notes)
                                <div>
                                    <p class="font-semibold text-gray-700 mb-1">Your Supporting Notes</p>
                                    <p class="rounded-xl border border-gray-100 bg-gray-50 p-3 text-gray-700 whitespace-pre-line">
                                        {{ $application->notes }}
                                    </p>
                                </div>
                            @endif

                            <div>
                                <x-button
                                    :href="route('student.scholarships.applications.document', $application)"
                                    variant="secondary"
                                    size="sm"
                                    class="w-full"
                                >
                                    Download Uploaded Document
                                </x-button>
                            </div>
                        </div>
                    </x-card>

                    @if ($application->canBeModifiedByStudent())
                        <!-- Edit Pending Application -->
                        <x-card>
                            <x-slot:header>
                                <h3 class="text-sm font-bold text-gray-900">Update Pending Application</h3>
                            </x-slot:header>

                            <form
                                method="POST"
                                action="{{ route('student.scholarships.applications.update', $application) }}"
                                enctype="multipart/form-data"
                                class="space-y-4"
                            >
                                @csrf
                                @method('PUT')

                                <div>
                                    <x-label for="document" value="Replace Requirement File (Optional)" />
                                    <input
                                        id="document"
                                        name="document"
                                        type="file"
                                        accept=".pdf,.jpg,.jpeg,.png"
                                        class="mt-1 block w-full text-xs text-gray-500 file:mr-3 file:py-2 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-semibold file:bg-indigo-50 file:text-indigo-700 hover:file:bg-indigo-100 cursor-pointer border border-gray-300 rounded-lg p-1.5"
                                    />
                                    <p class="mt-1 text-[11px] text-gray-500">PDF, JPG, or PNG up to 5 MB. Leave blank to keep current file.</p>
                                    <x-input-error :messages="$errors->get('document')" />
                                </div>

                                <div>
                                    <x-label for="notes" value="Supporting Notes (Optional)" />
                                    <x-textarea
                                        id="notes"
                                        name="notes"
                                        rows="3"
                                        placeholder="Add any context or links relevant to your application..."
                                    >{{ old('notes', $application->notes) }}</x-textarea>
                                    <x-input-error :messages="$errors->get('notes')" />
                                </div>

                                <x-button type="submit" class="w-full" size="sm">
                                    Save Application Changes
                                </x-button>
                            </form>

                            <div class="mt-4 pt-4 border-t border-gray-100">
                                <form
                                    method="POST"
                                    action="{{ route('student.scholarships.applications.destroy', $application) }}"
                                    onsubmit="return confirm('Withdraw this scholarship application? Your uploaded file will be deleted.');"
                                >
                                    @csrf
                                    @method('DELETE')
                                    <x-button type="submit" variant="danger" size="sm" class="w-full">
                                        Withdraw Application
                                    </x-button>
                                </form>
                            </div>
                        </x-card>
                    @elseif ($application->isPending())
                        <x-card>
                            <form
                                method="POST"
                                action="{{ route('student.scholarships.applications.destroy', $application) }}"
                                onsubmit="return confirm('Withdraw this scholarship application? Your uploaded file will be deleted.');"
                            >
                                @csrf
                                @method('DELETE')
                                <x-button type="submit" variant="danger" size="sm" class="w-full">
                                    Withdraw Application
                                </x-button>
                            </form>
                        </x-card>
                    @endif
                @else
                    <!-- New Application Form -->
                    <x-card>
                        <x-slot:header>
                            <h2 class="text-base font-bold text-gray-900">Apply for This Scholarship</h2>
                        </x-slot:header>

                        @if ($scholarship->isOpen())
                            <form
                                method="POST"
                                action="{{ route('student.scholarships.applications.store', $scholarship) }}"
                                enctype="multipart/form-data"
                                class="space-y-4"
                            >
                                @csrf

                                <div>
                                    <x-label for="document" value="Requirement Document" required />
                                    <input
                                        id="document"
                                        name="document"
                                        type="file"
                                        accept=".pdf,.jpg,.jpeg,.png"
                                        required
                                        class="mt-1 block w-full text-xs text-gray-500 file:mr-3 file:py-2 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-semibold file:bg-indigo-50 file:text-indigo-700 hover:file:bg-indigo-100 cursor-pointer border border-gray-300 rounded-lg p-1.5"
                                    />
                                    <p class="mt-1 text-[11px] text-gray-500">Upload a merged PDF or image (PDF, JPG, PNG, max 5 MB).</p>
                                    <x-input-error :messages="$errors->get('document')" />
                                </div>

                                <div>
                                    <x-label for="notes" value="Supporting Notes (Optional)" />
                                    <x-textarea
                                        id="notes"
                                        name="notes"
                                        rows="4"
                                        placeholder="Briefly explain your eligibility, achievements, or link to portfolio..."
                                    >{{ old('notes') }}</x-textarea>
                                    <x-input-error :messages="$errors->get('notes')" />
                                </div>

                                <x-button type="submit" size="lg" class="w-full">
                                    Submit Application
                                </x-button>
                            </form>
                        @else
                            <div class="rounded-xl border border-amber-200 bg-amber-50 p-4 text-xs text-amber-800 leading-relaxed">
                                @if ($scholarship->isExpired())
                                    The application deadline for this scholarship has passed.
                                @else
                                    Applications for this scholarship have not opened yet.
                                @endif
                            </div>
                        @endif
                    </x-card>
                @endif
            </div>
        </div>
    </div>
</x-layouts.app>
