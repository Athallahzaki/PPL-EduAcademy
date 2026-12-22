<?php

namespace App\Http\Controllers\Instructor;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rules\File;
use Illuminate\View\View;
use Throwable;

class ProfileController extends Controller
{
    public function show(Request $request): View
    {
        $profile = $request->user()->instructorProfile;

        return view('instructor.profile.show', compact('profile'));
    }

    public function edit(Request $request): View
    {
        $profile = $request->user()->instructorProfile;

        return view('instructor.profile.edit', compact('profile'));
    }

    public function update(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'bio' => ['required', 'string', 'max:1000'],
            'expertise' => ['required', 'string', 'max:255'],
            'portfolio_url' => ['nullable', 'url:http,https', 'max:255'],
            'cv' => ['nullable', File::types(['pdf'])->max(2 * 1024)],
        ]);

        $user = $request->user();
        $profile = $user->instructorProfile;

        $disk = Storage::disk('local');
        $oldPath = $profile?->cv_path;
        $newPath = null;

        if ($request->hasFile('cv')) {
            $newPath = $request->file('cv')->store('instructor-cvs', 'local');

            if (! $newPath) {
                return back()
                    ->withInput()
                    ->withErrors(['cv' => 'Failed to upload the new CV.']);
            }

            $validated['cv_path'] = $newPath;
        }

        unset($validated['cv']);

        try {
            DB::transaction(function () use ($user, $validated): void {
                $user->instructorProfile()->updateOrCreate(
                    ['user_id' => $user->id],
                    $validated
                );
            });
        } catch (Throwable $e) {
            if ($newPath && $disk->exists($newPath)) {
                $disk->delete($newPath);
            }

            throw $e;
        }

        if ($newPath && $oldPath && $oldPath !== $newPath) {
            try {
                if ($disk->exists($oldPath)) {
                    $disk->delete($oldPath);
                }
            } catch (Throwable $e) {
                Log::warning('Failed to delete previous instructor CV.', [
                    'user_id' => $user->id,
                    'old_path' => $oldPath,
                    'error' => $e->getMessage(),
                ]);
            }
        }

        return redirect()->route('instructor.profile.show')
            ->with('success', 'Instructor profile updated successfully.');
    }

    public function downloadCv(Request $request)
    {
        $profile = $request->user()->instructorProfile;

        abort_unless(
            $profile?->cv_path && Storage::disk('local')->exists($profile->cv_path),
            404
        );

        return Storage::disk('local')->download($profile->cv_path, 'CV-'.str($request->user()->name)->slug().'.pdf');
    }
}
