<?php

namespace App\Http\Controllers;

use App\Http\Requests\OrganizerLoginRequest;
use App\Models\Organizer;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class OrganizerAuthController extends Controller
{
    public function showLogin()
    {
        if (Organizer::find(session('organizer_id'))) {
            return redirect()->route('organizer.events.index');
        }
        return response()->view('auth.login')->header('Cache-Control', 'no-store, no-cache, must-revalidate');
    }

    public function login(OrganizerLoginRequest $request)
    {
        $data = $request->validated();
        $organizer = Organizer::where('email', $data['email'])->first();
        if (!$organizer || !Hash::check($data['password'], $organizer->password_hash)) {
            return back()->withInput($request->only('email'))->withErrors([
                'login' => 'Email or password not correct',
            ]);
        }

        $request->session()->regenerate();
        $request->session()->put([
            'organizer_id' => $organizer->id,
            'organizer_name' => $organizer->name,
        ]);
        return redirect()->intended(route('organizer.events.index'));
    }

    public function logout(Request $request)
    {
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        return redirect()->route('login')->with('status', 'Signed out');
    }
}
