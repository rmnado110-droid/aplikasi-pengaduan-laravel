<?php

namespace App\Http\Controllers;

use App\Models\Pengaduan;
use App\Models\Respons;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class ResponsController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
    }

    // Menyimpan respons baru
    public function store(Request $request, Pengaduan $pengaduan)
    {
        // Hanya admin/staff yang bisa memberikan respons
        if (Auth::user()->role !== 'admin' && Auth::user()->role !== 'staff') {
            return redirect()->back()->with('error', 'Anda tidak memiliki izin untuk memberikan respons.');
        }

        $request->validate([
            'isi_respons' => 'required|string|min:10',
        ]);

        Respons::create([
            'pengaduan_id' => $pengaduan->id,
            'user_id' => Auth::id(),
            'isi_respons' => $request->isi_respons,
            'status_respons' => 'dikirim',
        ]);

        return redirect()->route('pengaduan.show', $pengaduan)->with('success', 'Respons berhasil dikirim!');
    }

    // Menghapus respons (hanya untuk admin/staff)
    public function destroy(Respons $respons)
    {
        $pengaduan = $respons->pengaduan;

        if (Auth::user()->role !== 'admin' && Auth::user()->role !== 'staff') {
            return redirect()->back()->with('error', 'Anda tidak memiliki izin untuk menghapus respons.');
        }

        $respons->delete();

        return redirect()->route('pengaduan.show', $pengaduan)->with('success', 'Respons berhasil dihapus!');
    }
}
