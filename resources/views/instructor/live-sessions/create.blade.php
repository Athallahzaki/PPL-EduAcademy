<x-instructor.course-layout :course="$course" :title="'Create Live Session - ' . $course->title">
    <x-card>
        <form method="POST" action="{{ route('instructor.courses.live-sessions.store', $course) }}">
            @include('instructor.live-sessions._form')
        </form>
    </x-card>
</x-instructor.course-layout>