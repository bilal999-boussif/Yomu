<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\SiteSetting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SettingsController extends Controller
{
    public function index(): View
    {
        return view('admin.settings.index', [
            'siteName' => SiteSetting::get('site_name', 'Yomu'),
            'contactEmail' => SiteSetting::get('contact_email', ''),
            'maintenanceMode' => SiteSetting::get('maintenance_mode', '0') === '1',
            'maintenanceMessage' => SiteSetting::get('maintenance_message', 'Yomu is temporarily down for maintenance.'),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'contact_email' => ['nullable', 'email', 'max:255'],
            'maintenance_mode' => ['sometimes', 'boolean'],
            'maintenance_message' => ['nullable', 'string', 'max:500'],
        ]);

        SiteSetting::set('contact_email', $validated['contact_email'] ?? '');
        SiteSetting::set('maintenance_mode', $request->boolean('maintenance_mode') ? '1' : '0');
        SiteSetting::set('maintenance_message', $validated['maintenance_message'] ?? '');

        return back()->with('status', 'Settings saved.');
    }
}
