<?php

namespace App\Http\Controllers;

use App\Models\Buku;
use Illuminate\Http\Request;

class BukuController extends Controller
{
    //GET /api/buku - menampilkan semua data buku
    public function index()
    {
        $buku = Buku::all();
        return response()->json($buku, 200);
    }

    //GET /api/buku/{id} - menampilkan data buku berdasarkan id
    public function show($id)
    {
        $buku = Buku::find($id);
        if (!$buku) {
            return response()->json(['message' => "Buku dengan id $id tidak ditemukan"], 404);
        }
        return response()->json($buku, 200);
    }

    //POST /api/buku - menambahkan data buku baru
    public function store(Request $request)
    {
        $validated = $request->validate([
            'judul' => 'required|string',
            'penulis' => 'required|string',
            'stok' => 'required|integer',
        ]);

        $buku = Buku::create($validated);
        return response()->json($buku, 201);
    }

    //PATCH /api/buku/{id} - memperbarui data buku berdasarkan id
    public function update(Request $request, $id)
    {
        $buku = Buku::find($id);
        if (!$buku) {
            return response()->json(['message' => "Buku dengan id $id tidak ditemukan"], 404);
        }
        $buku->update($request->all());
        return response()->json($buku, 200);
    }

    //DELETE /api/buku/{id} - menghapus data buku berdasarkan id
    public function destroy($id)
    {
        $buku = Buku::find($id);
        if (!$buku) {
            return response()->json(['message' => "Buku dengan id $id tidak ditemukan"], 404);
        }
        $buku->delete();
        return response()->json(['message' => "Buku dengan id $id berhasil dihapus"], 200);

    }
}    