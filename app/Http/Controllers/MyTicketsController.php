<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\View\View;

class MyTicketsController extends Controller
{
    /**
     * Show the ticket registrations of the signed in user.
     */
    public function __invoke(Request $request): View
    {
        return view('my-tickets', [
            'registrations' => $request->user()->registrations()->latest()->get(),
        ]);
    }
}
