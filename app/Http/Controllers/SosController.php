<?php

namespace App\Http\Controllers;

use App\Models\SosReport;
use Illuminate\Http\Request;

class SosController extends Controller
{
    private function isAdmin(): bool
    {
        $email = strtolower(auth()->user()->email ?? '');
        return str_ends_with($email, '@mitigasi.plus');
    }

    // USER: kirim SOS
    public function send(Request $request)
    {
        $data = $request->validate([
            'lat' => ['required', 'numeric'],
            'lng' => ['required', 'numeric'],
            'address' => ['nullable', 'string', 'max:255'],
        ]);

        SosReport::create([
            'user_id' => auth()->id(),
            'lat' => $data['lat'],
            'lng' => $data['lng'],
            'address' => $data['address'] ?? null,
        ]);

        return response()->json([
            'ok' => true,
            'message' => 'SOS terkirim. Admin akan memproses.'
        ]);
    }

    // ADMIN: daftar SOS masuk
    public function adminIndex()
    {
        if (!$this->isAdmin())
            abort(403, 'Khusus admin');

        $reports = SosReport::with('user')->latest()->get();
        return view('admin_sos', compact('reports'));
    }

    // ADMIN: ubah status + catatan admin
    public function updateStatus(Request $request, $id)
    {
        if (!$this->isAdmin())
            abort(403, 'Khusus admin');

        $data = $request->validate([
            'status' => ['required', 'in:baru,diproses,selesai,ditolak'],
            'admin_note' => ['nullable', 'string', 'max:1000'],
        ]);

        $item = SosReport::findOrFail($id);
        $item->update([
            'status' => $data['status'],
            'admin_note' => $data['admin_note'] ?? null,
        ]);

        return back()->with('ok', 'Status SOS diperbarui.');
    }
}
