<?php

namespace App\Http\Controllers;

use App\Models\Application;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class ApplicationMessageController extends Controller
{
    public function store(Request $request, Application $application): RedirectResponse
    {
        abort_unless($application->user_id === $request->user()->id, 404);

        $data = $request->validate([
            'body' => ['required', 'string', 'max:2000'],
        ]);

        $application->messages()->create([
            'sender_id' => $request->user()->id,
            'body' => $data['body'],
        ]);

        return redirect()->route('dashboard')->with('status', 'Pesan Anda berhasil dikirim ke HRD.');
    }
}
