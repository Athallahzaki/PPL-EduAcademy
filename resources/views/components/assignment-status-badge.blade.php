@props(['status'])

@php
    use App\Support\AssignmentStatus;
    $key = $status instanceof AssignmentStatus ? $status->key : $status;
    $label = $status instanceof AssignmentStatus ? $status->label : ucfirst($status);
@endphp

@if($key === 'graded')
    <span class="inline-flex items-center gap-1.5 px-2 py-0.5 rounded text-xs font-semibold bg-emerald-50 text-emerald-700 border border-emerald-200">
        <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
        {{ $label }}
    </span>
@elseif($key === 'late')
    <span class="inline-flex items-center gap-1.5 px-2 py-0.5 rounded text-xs font-semibold bg-orange-50 text-orange-700 border border-orange-200">
        <span class="w-1.5 h-1.5 rounded-full bg-orange-500"></span>
        {{ $label }}
    </span>
@elseif($key === 'submitted')
    <span class="inline-flex items-center gap-1.5 px-2 py-0.5 rounded text-xs font-semibold bg-indigo-50 text-indigo-700 border border-indigo-200">
        <span class="w-1.5 h-1.5 rounded-full bg-indigo-500"></span>
        {{ $label }}
    </span>
@elseif($key === 'overdue')
    <span class="inline-flex items-center gap-1.5 px-2 py-0.5 rounded text-xs font-semibold bg-red-50 text-red-700 border border-red-200">
        <span class="w-1.5 h-1.5 rounded-full bg-red-500"></span>
        {{ $label }}
    </span>
@else
    <span class="inline-flex items-center gap-1.5 px-2 py-0.5 rounded text-xs font-semibold bg-amber-50 text-amber-700 border border-amber-200">
        <span class="w-1.5 h-1.5 rounded-full bg-amber-500"></span>
        {{ $label }}
    </span>
@endif
