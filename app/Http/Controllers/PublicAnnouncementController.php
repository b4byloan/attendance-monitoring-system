<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Announcement;
use App\Models\Setting;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PublicAnnouncementController extends Controller
{
    public function __invoke(Request $request): View
    {
        $search = trim((string) $request->input('search'));

        $query = Announcement::visible()
            ->whereNull('section_id')
            ->with('section', 'author')
            ->orderByDesc('is_pinned')
            ->orderByDesc('publish_date');

        // The homepage announcement search matches the title, like the
        // search on the in-system announcements page.
        if ($search !== '') {
            $query->where('title', 'like', '%'.$search.'%');
        }

        return view('announcements.public-index', [
            'announcements' => $query->paginate(10)->withQueryString(),
            'schoolSettings' => Setting::current(),
        ]);
    }
}
