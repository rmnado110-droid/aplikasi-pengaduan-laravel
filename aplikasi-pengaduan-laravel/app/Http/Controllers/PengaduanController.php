<?php

namespace App\Http\Controllers;

use App\Models\Pengaduan;
use App\Models\Respons;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class PengaduanController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
    }

    // Menampilkan daftar pengaduan
    public function index()
    {
        $user = Auth::user();
        
        // Jika user adalah admin/staff, tampilkan semua pengaduan
        $pengaduans = $user->role === 'admin' || $user->role === 'staff' 
            ? Pengaduan::with('user')->latest()->paginate(10)
            : Pengaduan::where('user_id', $user->id)->with('user')->latest()->paginate(10);

        return view('pengaduan.index', compact('pengaduans'));
    }

    // Menampilkan form untuk membuat pengaduan baru
    public function create()
    {
        return view('pengaduan.create');
    }

    // Menyimpan pengaduan baru
    public function store(Request $request)
    {
        $request->validate([
            'judul' => 'required|string|max:255',
            'deskripsi' => 'required|string|min:10',
            'kategori' => 'required|in:akademik,fasilitas,dosen,teman,lainnya',
            'prioritas' => 'required|in:rendah,sedang,tinggi',
            'file_lampiran' => 'nullable|file|mimes:pdf,doc,docx,jpg,png|max:2048',
        ]);

        $data = $request->all();
        $data['user_id'] = Auth::id();

        if ($request->hasFile('file_lampiran')) {
            $file = $request->file('file_lampiran');
            $fileName = time() . '_' . $file->getClientOriginalName();
            $file->storeAs('pengaduans', $fileName, 'public');
            $data['file_lampiran'] = $fileName;
        }

        Pengaduan::create($data);

        return redirect()->route('pengaduan.index')->with('success', 'Pengaduan berhasil dibuat!');
    }

    // Menampilkan detail pengaduan
    public function show(Pengaduan $pengaduan)
    {
        $this->authorize('view', $pengaduan);
        $respons = $pengaduan->respons()->latest()->get();
        
        return view('pengaduan.show', compact('pengaduan', 'respons'));
    }

    // Menampilkan form edit pengaduan
    public function edit(Pengaduan $pengaduan)
    {
        $this->authorize('update', $pengaduan);
        
        return view('pengaduan.edit', compact('pengaduan'));
    }

    // Memperbarui pengaduan
    public function update(Request $request, Pengaduan $pengaduan)
    {
        $this->authorize('update', $pengaduan);

        $request->validate([
            'judul' => 'required|string|max:255',
            'deskripsi' => 'required|string|min:10',
            'kategori' => 'required|in:akademik,fasilitas,dosen,teman,lainnya',
            'prioritas' => 'required|in:rendah,sedang,tinggi',
            'file_lampiran' => 'nullable|file|mimes:pdf,doc,docx,jpg,png|max:2048',
        ]);

        $data = $request->all();

        if ($request->hasFile('file_lampiran')) {
            // Hapus file lama jika ada
            if ($pengaduan->file_lampiran && file_exists(storage_path('app/public/pengaduans/' . $pengaduan->file_lampiran))) {
                unlink(storage_path('app/public/pengaduans/' . $pengaduan->file_lampiran));
            }

            $file = $request->file('file_lampiran');
            $fileName = time() . '_' . $file->getClientOriginalName();
            $file->storeAs('pengaduans', $fileName, 'public');
            $data['file_lampiran'] = $fileName;
        }

        $pengaduan->update($data);

        return redirect()->route('pengaduan.show', $pengaduan)->with('success', 'Pengaduan berhasil diperbarui!');
    }

    // Menghapus pengaduan
    public function destroy(Pengaduan $pengaduan)
    {
        $this->authorize('delete', $pengaduan);

        if ($pengaduan->file_lampiran && file_exists(storage_path('app/public/pengaduans/' . $pengaduan->file_lampiran))) {
            unlink(storage_path('app/public/pengaduans/' . $pengaduan->file_lampiran));
        }

        $pengaduan->delete();

        return redirect()->route('pengaduan.index')->with('success', 'Pengaduan berhasil dihapus!');
    }

    // Update status pengaduan (hanya untuk admin/staff)
    public function updateStatus(Request $request, Pengaduan $pengaduan)
    {
        if (Auth::user()->role !== 'admin' && Auth::user()->role !== 'staff') {
            return response()->json(['error' => 'Unauthorized'], 403);
        }

        $request->validate([
            'status' => 'required|in:pending,diproses,selesai,ditolak',
        ]);

        $pengaduan->update(['status' => $request->status]);

        return response()->json(['success' => 'Status berhasil diperbarui!']);
    }
}
