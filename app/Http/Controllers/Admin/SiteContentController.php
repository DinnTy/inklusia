<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\SiteContentRequest;
use App\Models\SiteContent;
use App\Support\ActivityLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class SiteContentController extends Controller
{
    public function index(): View
    {
        return view('admin.contents.index', ['contents' => SiteContent::with('editor:id,name')->orderBy('id')->get()]);
    }

    public function edit(SiteContent $content): View
    {
        return view('admin.contents.edit', compact('content'));
    }

    public function update(SiteContentRequest $request, SiteContent $content): RedirectResponse
    {
        $content->update($request->validated() + ['updated_by' => $request->user()->id]);
        ActivityLogger::log('content.updated', "Memperbarui konten landing: {$content->label}", $content);

        return redirect()->route('admin.contents.index')->with('success', 'Konten landing page diperbarui.');
    }
}
