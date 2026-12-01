<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\LoadsNotificationBell;
use App\Http\Controllers\Concerns\RedirectsAfterForm;
use App\Models\ActivityLog;
use App\Models\Announcement;
use App\Models\Section;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AnnouncementController extends Controller
{
    use LoadsNotificationBell;
    use RedirectsAfterForm;

    public function index(Request $request)
    {
        $user = $request->user();
        $query = Announcement::with('section', 'author');

        if (! $user->isAdmin()) {
            $query->where(function ($q) use ($user) {
                $q->where('status', 'published')->orWhere('author_id', $user->id);
            });
        }

        if ($search = $request->input('search')) {
            $query->where('title', 'like', "%{$search}%");
        }

        $audience = (string) $request->input('audience', '');
        $gradeLevel = (string) $request->input('grade_level', '');

        if ($audience === 'school') {
            $query->whereNull('section_id');
        } elseif ($audience === 'section') {
            $query->whereNotNull('section_id');
        }

        if (in_array($gradeLevel, Section::GRADE_LEVELS, true)) {
            $query->whereHas('section', fn ($section) => $section->where('grade_level', $gradeLevel));
        }

        $announcements = $query
            ->with(['seenBy' => fn ($seenQuery) => $seenQuery->whereKey($user->id)])
            ->orderByDesc('is_pinned')
            ->orderByDesc('publish_date')
            ->paginate(10)
            ->withQueryString();

        // The "New" flags render from this pre-visit snapshot, then the feed is
        // recorded as seen so the highlight clears on the next visit.
        Announcement::markSeenBy($user, $announcements->pluck('id'));

        return view('announcements.index', array_merge(
            compact('announcements', 'audience', 'gradeLevel'),
            $this->formContext($user),
            [
                'gradeLevels' => Section::GRADE_LEVELS,
                'totalAnnouncements' => $user->isAdmin()
                    ? Announcement::count()
                    : Announcement::where('author_id', $user->id)->count(),
            ],
        ))->with($this->notificationBellData());
    }

    public function create(Request $request)
    {
        $context = $this->formContext($request->user());

        if (! $context['canCreate']) {
            return redirect()->route('announcements.index')
                ->withErrors(['section' => 'You are not assigned to any section yet, so you cannot create announcements.']);
        }

        return view('announcements.create', $context)->with($this->notificationBellData());
    }

    public function store(Request $request)
    {
        $user = $request->user();

        $rules = [
            'title' => ['required', 'string', 'max:255'],
            'description' => ['required', 'string'],
            'publish_date' => ['required', 'date'],
            'expiration_date' => ['nullable', 'date', 'after_or_equal:publish_date'],
            'status' => ['required', 'in:draft,published'],
            'image' => ['nullable', 'image', 'max:5120'],
        ];

        if ($user->isAdmin()) {
            $rules['section_id'] = ['nullable', 'exists:sections,id'];
        }

        $validated = $request->validate($rules);

        $postToAllHandledSections = false;
        $handledSections = collect();

        if ($user->isAdmin()) {
            $validated['section_id'] = $request->input('section_id') ?: null;
        } elseif ($request->input('section_id') === 'all') {
            $handledSections = $user->sections()->orderBy('name')->get();

            if ($handledSections->isEmpty()) {
                return back()->withErrors(['section_id' => 'You are not assigned to any section yet.']);
            }

            $postToAllHandledSections = true;
        } else {
            $sectionId = $this->assignedSectionId($user, $request->input('section_id'));

            if (! $sectionId) {
                return back()->withErrors(['section_id' => 'Choose one of your assigned sections as the audience.']);
            }

            $validated['section_id'] = $sectionId;
        }

        $validated['author_id'] = $user->id;
        $validated['is_pinned'] = false;

        $this->storeUploadedImage($request, $validated);

        if ($postToAllHandledSections) {
            DB::transaction(function () use ($handledSections, $validated): void {
                foreach ($handledSections as $section) {
                    Announcement::create([...$validated, 'section_id' => $section->id]);
                }
            });

            return $this->redirectAfterForm($request, route('announcements.index'))
                ->with('success', 'Announcement posted to all '.$handledSections->count().' handled sections.');
        }

        Announcement::create($validated);

        return $this->redirectAfterForm($request, route('announcements.index'))
            ->with('success', 'Announcement created.');
    }

    public function edit(Request $request, Announcement $announcement)
    {
        $this->authorizeManage($announcement, $request->user());

        $user = $request->user();
        $sections = $user->isAdmin() ? Section::orderBy('name')->get() : $user->sections()->orderBy('name')->get();

        return view('announcements.edit', [
            'announcement' => $announcement,
            'sections' => $sections,
            'allowSchoolWide' => $user->isAdmin(),
            'allowAllSections' => false,
        ])->with($this->notificationBellData());
    }

    /**
     * Move an uploaded announcement image onto the public disk.
     *
     * @param  array<string, mixed>  $validated
     */
    private function storeUploadedImage(Request $request, array &$validated): void
    {
        unset($validated['image']);

        if ($request->hasFile('image')) {
            $validated['image_path'] = $request->file('image')->store('announcements', 'public');
        }
    }

    /** @return array<string, mixed> */
    private function formContext(User $user): array
    {
        if ($user->isAdmin()) {
            return [
                'sections' => Section::orderBy('name')->get(),
                'lockedSection' => null,
                'allowSchoolWide' => true,
                'allowAllSections' => false,
                'canCreate' => true,
            ];
        }

        $mySections = $user->sections()->orderBy('name')->get();

        return [
            'sections' => $mySections,
            'lockedSection' => $mySections->count() === 1 ? $mySections->first() : null,
            'allowSchoolWide' => false,
            'allowAllSections' => $mySections->count() > 1,
            'canCreate' => $mySections->isNotEmpty(),
        ];
    }

    private function assignedSectionId($user, mixed $sectionId): ?int
    {
        $assigned = $user->sections()->orderBy('name')->get();

        if ($sectionId) {
            return $assigned->firstWhere('id', (int) $sectionId)?->id;
        }

        return $assigned->count() === 1 ? $assigned->first()->id : null;
    }

    public function update(Request $request, Announcement $announcement)
    {
        $user = $request->user();
        $this->authorizeManage($announcement, $user);

        $rules = [
            'title' => ['required', 'string', 'max:255'],
            'description' => ['required', 'string'],
            'publish_date' => ['required', 'date'],
            'expiration_date' => ['nullable', 'date', 'after_or_equal:publish_date'],
            'status' => ['required', 'in:draft,published'],
            'image' => ['nullable', 'image', 'max:5120'],
        ];

        if ($user->isAdmin()) {
            $rules['section_id'] = ['nullable', 'exists:sections,id'];
        } else {
            $rules['section_id'] = ['nullable', 'integer'];
        }

        $validated = $request->validate($rules);

        if ($user->isAdmin()) {
            $validated['section_id'] = $request->input('section_id') ?: null;
            $validated['is_pinned'] = $request->boolean('is_pinned');
        } else {
            $sectionId = $this->assignedSectionId($user, $request->input('section_id'));

            if (! $sectionId) {
                return back()->withErrors(['section_id' => 'Choose one of your assigned sections as the audience.']);
            }

            $validated['section_id'] = $sectionId;
        }

        $this->storeUploadedImage($request, $validated);

        $announcement->update($validated);

        return redirect()->route('announcements.index')->with('success', 'Announcement updated.');
    }

    public function destroy(Request $request, Announcement $announcement)
    {
        $this->authorizeManage($announcement, $request->user());

        $announcement->delete();

        return redirect()->route('announcements.index')->with('success', 'Announcement deleted.');
    }

    public function destroyAll(Request $request)
    {
        $user = $request->user();
        $query = Announcement::query();

        if (! $user->isAdmin()) {
            $query->where('author_id', $user->id);
        }

        $deleted = (clone $query)->count();

        $query->delete();

        ActivityLog::create([
            'user_id' => $user->id,
            'action' => $user->isAdmin() ? 'announcements_deleted' : 'own_announcements_deleted',
            'description' => $user->isAdmin()
                ? "Deleted all {$deleted} announcement(s)."
                : "Deleted all {$deleted} announcement(s) they created.",
            'ip_address' => $request->ip(),
        ]);

        return redirect()->route('announcements.index')
            ->with('success', match (true) {
                $deleted === 0 => 'There were no announcements to delete.',
                $user->isAdmin() => "All {$deleted} announcement(s) deleted.",
                default => "Your {$deleted} announcement(s) were deleted.",
            });
    }

    public function togglePin(Request $request, Announcement $announcement)
    {
        if (! $request->user()->isAdmin()) {
            abort(403, 'Only Admin can pin announcements.');
        }

        $announcement->update(['is_pinned' => ! $announcement->is_pinned]);

        return back()->with('success', 'Pin status updated.');
    }

    private function authorizeManage(Announcement $announcement, $user): void
    {
        if ($user->isAdmin()) {
            return;
        }

        if ($announcement->author_id !== $user->id) {
            abort(403, 'You can only manage announcements you created.');
        }
    }
}
