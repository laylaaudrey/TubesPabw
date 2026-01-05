<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

class ProfileController extends Controller
{
    public function setup()
    {
        if (auth()->user()->profile_completed) {
            return redirect()->route('profile.show');
        }
        return view('profile_setup');
    }

    public function storeSetup(Request $request)
    {
        $data = $request->validate([
            'full_name' => 'required|string|max:100',
            'phone' => 'nullable|string|max:20',
            'address' => 'required|string|max:150',
            'location' => 'required|string|max:150',
        ]);

        $user = auth()->user();
        $user->full_name = $data['full_name'];
        $user->phone = $data['phone'] ?? null;
        $user->address = $data['address'];
        $user->location = $data['location'];
        $user->profile_completed = true;
        $user->save();

        return redirect()->route('profile.show')->with('ok', 'Profil berhasil disimpan');
    }

    public function show()
    {
        if (!auth()->user()->profile_completed) {
            return redirect()->route('profile.setup');
        }
        return view('profile_show', ['user' => auth()->user()]);
    }

    public function edit()
    {
        if (!auth()->user()->profile_completed) {
            return redirect()->route('profile.setup');
        }

        return view('profile_edit', ['user' => auth()->user()]);
    }

    public function update(Request $request)
    {
        $data = $request->validate([
            'full_name' => 'required|string|max:100',
            'address' => 'required|string|max:150',
            'location' => 'required|string|max:150',
        ]);

        auth()->user()->update($data);

        return redirect()->route('profile.show')
            ->with('ok', 'Profil berhasil diperbarui');
    }

}
