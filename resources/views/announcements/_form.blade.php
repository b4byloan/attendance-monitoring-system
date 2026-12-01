@php
    $announcement = $announcement ?? null;
@endphp

<div>
    <label class="block text-sm font-medium text-gray-700 mb-1">Title</label>
    <x-ui.form-field icon="megaphone" name="title">
        <input type="text" name="title" value="{{ old('title', $announcement->title ?? '') }}" maxlength="255" oninput="this.value = this.value.toUpperCase()" class="w-full border-0 bg-transparent px-3 py-2 text-sm text-gray-900 outline-none focus:ring-0">
    </x-ui.form-field>
    @error('title')<p class="text-red-600 text-xs mt-1">{{ $message }}</p>@enderror
</div>
<div>
    <label class="block text-sm font-medium text-gray-700 mb-1">Description</label>
    <x-ui.form-field icon="pencil" name="description">
        <textarea name="description" rows="5" maxlength="1000"
                  class="max-h-48 w-full resize-y overflow-y-auto border-0 bg-transparent px-3 py-2 text-sm text-gray-900 outline-none focus:ring-0">{{ old('description', $announcement->description ?? '') }}</textarea>
    </x-ui.form-field>
    @error('description')<p class="text-red-600 text-xs mt-1">{{ $message }}</p>@enderror
</div>
<div>
    <label class="block text-sm font-medium text-gray-700 mb-1">Announcement Image (optional)</label>
    @if (! empty($announcement?->image_path))
        <img src="{{ asset('storage/' . $announcement->image_path) }}" alt=""
             class="mb-2 block max-h-64 w-auto max-w-md rounded border border-gray-200 object-cover ">
    @endif
    <input type="file" name="image" accept="image/*"
           class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-emerald-500">
    <p class="mt-1 text-xs text-gray-500">Shown on announcement cards. JPG, PNG, GIF, BMP or WebP, maximum 5 MB.</p>
    @error('image')<p class="text-red-600 text-xs mt-1">{{ $message }}</p>@enderror
</div>

@if ($allowSchoolWide)
    <div>
        <label class="block text-sm font-medium text-gray-700 mb-1">Audience</label>
        <x-ui.form-field icon="users">
            <select name="section_id" class="w-full border-0 bg-transparent px-3 py-2 text-sm text-gray-900 outline-none focus:ring-0">
                <option value="">School-wide (everyone)</option>
                @foreach ($sections as $section)
                    <option value="{{ $section->id }}" @selected(old('section_id', $announcement->section_id ?? null) == $section->id)>{{ $section->name }} only</option>
                @endforeach
            </select>
        </x-ui.form-field>
    </div>
@elseif ($lockedSection)
    <div>
        <label class="block text-sm font-medium text-gray-700 mb-1">Audience</label>
        <x-ui.form-field icon="users">
            <p class="px-3 py-2 text-sm text-gray-700">{{ $lockedSection->name }} only</p>
        </x-ui.form-field>
    </div>
@else
    <div>
        <label class="block text-sm font-medium text-gray-700 mb-1">Audience</label>
        <x-ui.form-field icon="users">
            <select name="section_id" class="w-full border-0 bg-transparent px-3 py-2 text-sm text-gray-900 outline-none focus:ring-0">
                @foreach ($sections as $section)
                    <option value="{{ $section->id }}" @selected(old('section_id', $announcement->section_id ?? null) == $section->id)>{{ $section->name }} only</option>
                @endforeach
                @if ($allowAllSections ?? false)
                    <option value="all" @selected(old('section_id') === 'all')>To All Handled Sections ({{ $sections->count() }})</option>
                @endif
            </select>
        </x-ui.form-field>
        <p class="mt-1 text-xs text-gray-500">You can post to any of your assigned sections, or to every section you handle at once.</p>
    </div>
@endif

@isset($announcement)
    @if ($allowSchoolWide || $sections->count() > 1)
        <label class="flex items-center gap-2 text-sm text-gray-700">
            <input type="checkbox" name="is_pinned" value="1" @checked(old('is_pinned', $announcement->is_pinned)) class="h-4 w-4 rounded border-gray-300 text-emerald-600 focus:ring-emerald-500">
            Pin this announcement to the top
        </label>
    @endif
@endisset

<div class="grid grid-cols-2 gap-4">
    <div>
        <label class="block text-sm font-medium text-gray-700 mb-1">Publish Date</label>
        <x-ui.form-field icon="calendar" name="publish_date">
            <input type="date" name="publish_date" value="{{ old('publish_date', isset($announcement) ? $announcement->publish_date->toDateString() : now()->toDateString()) }}"
                   class="w-full border-0 bg-transparent px-3 py-2 text-sm text-gray-900 outline-none focus:ring-0">
        </x-ui.form-field>
        @error('publish_date')<p class="text-red-600 text-xs mt-1">{{ $message }}</p>@enderror
    </div>
    <div>
        <label class="block text-sm font-medium text-gray-700 mb-1">Expiration Date (optional)</label>
        <x-ui.form-field icon="calendar" name="expiration_date">
            <input type="date" name="expiration_date" value="{{ old('expiration_date', $announcement?->expiration_date?->toDateString() ?? '') }}"
                   class="w-full border-0 bg-transparent px-3 py-2 text-sm text-gray-900 outline-none focus:ring-0">
        </x-ui.form-field>
        @error('expiration_date')<p class="text-red-600 text-xs mt-1">{{ $message }}</p>@enderror
    </div>
</div>

<div>
    <label class="block text-sm font-medium text-gray-700 mb-1">Status</label>
    <x-ui.form-field icon="flag">
        <select name="status" class="w-full border-0 bg-transparent px-3 py-2 text-sm text-gray-900 outline-none focus:ring-0">
            <option value="draft" @selected(old('status', $announcement->status ?? null) === 'draft')>Draft (not visible yet)</option>
            <option value="published" @selected(old('status', $announcement->status ?? 'published') === 'published')>Published</option>
        </select>
    </x-ui.form-field>
</div>


