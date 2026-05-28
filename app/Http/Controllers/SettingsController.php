<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SettingsController extends Controller
{
    public function index(): View
    {
        $settings = auth()->user()->getOrCreateSettings();

        return view('settings.index', compact('settings'));
    }

    public function update(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'theme' => ['required', 'in:dark,light,system'],
            'notifications' => ['sometimes', 'boolean'],
            'autoplay' => ['sometimes', 'boolean'],
        ]);

        $settings = auth()->user()->getOrCreateSettings();
        $settings->update([
            'theme' => $validated['theme'],
            'notifications' => $request->boolean('notifications'),
            'autoplay' => $request->boolean('autoplay'),
        ]);

        return back()->with('status', 'Settings saved.');
    }
}
