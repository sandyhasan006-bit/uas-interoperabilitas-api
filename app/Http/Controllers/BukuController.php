<?php

namespace App\Http\Controllers;

use App\Models\Buku;
use App\Http\Requests\StoreBukuRequest;
use App\Http\Requests\UpdateBukuRequest;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class BukuController extends Controller
{
    public function index(): JsonResponse
    {
        return response()->json(Buku::query()->latest()->get());
    }

    public function show(Buku $buku): JsonResponse
    {
        return response()->json($buku);
    }

    public function store(StoreBukuRequest $request): JsonResponse
    {
        $buku = $request->user()->bukus()->create($request->validated());

        return response()->json($buku, 201);
    }

    public function update(UpdateBukuRequest $request, Buku $buku): JsonResponse
    {
        $this->authorize('update', $buku);

        $buku->update($request->validated());

        return response()->json($buku->refresh());
    }

    public function destroy(Buku $buku): JsonResponse
    {
        $this->authorize('delete', $buku);
        $buku->delete();

        return response()->json(['message' => 'Buku berhasil dihapus.']);
    }
}
