<?php

namespace App\Http\Controllers;

use App\Models\Announcement;
use App\Models\Setting;
use App\Models\User;
use Illuminate\View\View;

class WelcomeController extends Controller
{
    public function __invoke(): View
    {
        return view('welcome', [
            'schoolSettings' => Setting::current(),
            'announcements' => Announcement::visible()
                ->whereNull('section_id')
                ->with('section')
                ->orderByDesc('is_pinned')
                ->orderByDesc('publish_date')
                ->limit(3)
                ->get(),
        ]);
    }

    /**
     * Public faculty directory, fed by the active teacher accounts and the
     * photos the administration uploaded for them.
     */
    public function teachers(): View
    {
        return view('teachers', [
            'schoolSettings' => Setting::current(),
            'teachers' => User::query()
                ->whereIn('role', User::teachingRoles())
                ->where('is_active', true)
                ->with([
                    'subjects' => fn ($query) => $query->where('status', 'active')->orderBy('name'),
                    'sections' => fn ($query) => $query->orderBy('name'),
                ])
                ->orderBy('name')
                ->get(),
        ]);
    }
}
