<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Feedback;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AdminFeedbackController extends Controller
{
    public function index(Request $request): View
    {
        $query = Feedback::query()->with('user:id,name,email');

        if ($status = $request->string('status')->toString()) {
            if (in_array($status, [Feedback::STATUS_PENDING, Feedback::STATUS_READ, Feedback::STATUS_RESOLVED], true)) {
                $query->where('status', $status);
            }
        }

        if ($search = trim((string) $request->get('q', ''))) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
                    ->orWhere('subject', 'like', "%{$search}%")
                    ->orWhere('message', 'like', "%{$search}%");
            });
        }

        $feedback = $query->orderByDesc('created_at')->paginate(20)->withQueryString();

        return view('admin.feedback.index', compact('feedback', 'status', 'search'));
    }

    public function reply(Request $request, Feedback $feedback): RedirectResponse
    {
        $validated = $request->validate([
            'admin_reply' => ['required', 'string', 'min:2', 'max:5000'],
            'status' => ['nullable', 'in:read,resolved,pending'],
        ]);

        $feedback->admin_reply = $validated['admin_reply'];
        $feedback->status = $validated['status'] ?? Feedback::STATUS_RESOLVED;
        $feedback->save();

        return back()->with('status', 'Reply saved.');
    }

    public function updateStatus(Request $request, Feedback $feedback): RedirectResponse
    {
        $validated = $request->validate([
            'status' => ['required', 'in:pending,read,resolved'],
        ]);

        $feedback->update(['status' => $validated['status']]);

        return back()->with('status', 'Status updated.');
    }

    public function destroy(Feedback $feedback): RedirectResponse
    {
        $feedback->delete();

        return back()->with('status', 'Feedback deleted.');
    }
}
