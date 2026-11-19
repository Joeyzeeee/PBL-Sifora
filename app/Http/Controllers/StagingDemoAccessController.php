<?php

namespace App\Http\Controllers;

use App\Support\StagingDemoMode;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class StagingDemoAccessController extends Controller
{
    public function __invoke(Request $request, StagingDemoMode $demo): RedirectResponse
    {
        try {
            $demo->grant($request);
        } catch (\RuntimeException) {
            abort(404);
        }

        return redirect()->route('guest.booking.create')
            ->with('status', StagingDemoMode::LABEL);
    }
}
