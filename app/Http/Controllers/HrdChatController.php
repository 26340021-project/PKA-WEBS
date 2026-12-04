<?php

namespace App\Http\Controllers;

use App\Models\Application;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class HrdChatController extends Controller
{
    public function index(Request $request, ?Application $application = null): View
    {
        $search = trim((string) $request->query('search', ''));
        $threads = Application::query()
            ->with(['user.candidateProfile', 'careerListing'])
            ->withCount('messages')
            ->withMax('messages', 'created_at')
            ->when($search !== '', function ($query) use ($search) {
                $query->whereHas('user', function ($userQuery) use ($search) {
                    $userQuery->where('name', 'like', '%'.$search.'%')
                        ->orWhere('email', 'like', '%'.$search.'%');
                })->orWhereHas('careerListing', fn ($listingQuery) => $listingQuery->where('title', 'like', '%'.$search.'%'));
            })
            ->orderByDesc('messages_max_created_at')
            ->latest()
            ->paginate(20)
            ->withQueryString();

        if ($application) {
            $application->load([
                'user.candidateProfile',
                'careerListing',
                'messages' => fn ($query) => $query->with('sender')->oldest(),
            ]);
        } else {
            $application = $threads->first();
        }

        return view('hrd.chat', compact('threads', 'application', 'search'));
    }

    public function sendMessage(Request $request, Application $application): RedirectResponse
    {
        $data = $request->validate([
            'body' => ['required', 'string', 'max:2000'],
        ]);

        $application->messages()->create([
            'sender_id' => $request->user()->id,
            'body' => $data['body'],
        ]);

        return redirect()->route('hrd.chat.index', $application)
            ->with('status', 'Pesan berhasil dikirim kepada kandidat.');
    }
}
