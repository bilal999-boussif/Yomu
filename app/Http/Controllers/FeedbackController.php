<?php

namespace App\Http\Controllers;

use App\Models\Feedback;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
class FeedbackController extends Controller
{
    public function store(Request $request): RedirectResponse
    {
        $ratingInput = $request->input('rating');
        if ($ratingInput === '' || $ratingInput === null) {
            $request->merge(['rating' => null]);
        }

        $validated = $request->validate([
            'subject' => ['required', 'string', 'max:255'],
            'message' => ['required', 'string', 'min:10', 'max:5000'],
            'rating' => ['nullable', 'integer', 'between:1,5'],
        ]);

        $rating = isset($validated['rating']) ? (int) $validated['rating'] : null;

        $user = $request->user();

        Feedback::query()->create([
            'user_id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'subject' => $validated['subject'],
            'message' => $validated['message'],
            'rating' => $rating,
            'status' => Feedback::STATUS_PENDING,
        ]);

        return redirect()
            ->route('profile.show')
            ->withFragment('send-feedback')
            ->with('status', 'Thank you! Your feedback was sent.');
    }

    public function userFeedback(Request $request): RedirectResponse
    {
        return redirect()->route('profile.show')->withFragment('my-feedback');
    }
}
