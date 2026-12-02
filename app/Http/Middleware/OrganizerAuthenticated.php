<?php

namespace App\Http\Middleware;

use App\Models\Organizer;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class OrganizerAuthenticated
{
    public function handle(Request $request, Closure $next): Response
    {
        $organizer = Organizer::find($request->session()->get('organizer_id'));
        if (!$organizer) {
            $request->session()->forget(['organizer_id', 'organizer_name']);
            return redirect()->route('login');
        }

        $request->attributes->set('organizer', $organizer);
        $response = $next($request);
        $response->headers->set('Cache-Control', 'private, no-store, no-cache, must-revalidate, max-age=0');
        $response->headers->set('Pragma', 'no-cache');
        return $response;
    }
}
