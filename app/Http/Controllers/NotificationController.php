<?php

namespace App\Http\Controllers;

use App\Models\Advisory;

class NotificationController extends Controller
{
    public function index()
    {
        return view('notifications', [
            'alerts' => Advisory::with('location')->where('rain_expected', true)->latest()->paginate(15),
        ]);
    }

    public function read()
    {
        Advisory::whereNull('read_at')->update(['read_at' => now()]);

        return redirect()->route('notifications');
    }
}
