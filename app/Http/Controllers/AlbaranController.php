<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Albaran;

class AlbaranController extends Controller
{
    public function total($id)
    {
        $albaran = Albaran::findOrFail($id);

        $total = $albaran->computeTotal();

        return response()->json([
            'albaran_id' => $albaran->id,
            'total' => $total
        ]);
    }
    public function index()
    {
        return Albaran::with('empresa:id,name')->get();
    }

    /*  public function store(Request $request)
     {

         $request->validate([
             'bill_number' => 'required|string',
             'date' => 'required|date',
             'empresa_id' => 'required|integer',
             'user_id' => 'required|integer',
         ]);

         $albaran = Albaran::create($request->all());

         return response()->json($albaran, 201);
     } */

    public function store(Request $request)
    {
        $request->validate([
            'bill_number' => 'nullable|string'
        ]);

        $albaran = Albaran::create([
            'bill_number' => $request->bill_number ?? 'TEMP-' . now()->timestamp,
            'date' => now(),
            'user_id' => auth()->id(),
            'empresa_id' => auth()->user()->empresa_id,
        ]);

        return response()->json($albaran, 201);
    }

    public function show(string $id)
    {
        $albaran = Albaran::with('empresa:id,name')->find($id);

        if (!$albaran) {
            return response()->json(['message' => 'Albaran no encontrado'], 404);
        }

        return response()->json($albaran, 200);
    }

    public function lineasAlbaran(string $id)
    {
        $albaran = Albaran::with('lineas.producto:id,name,price,barcode')
            ->find($id);

        if (!$albaran) {
            return response()->json([
                'message' => 'Albarán no encontrado'
            ], 404);
        }

        return response()->json([
            'albaran_id' => $albaran->id,
            'lineas' => $albaran->lineas
        ], 200);
    }

    /* public function update(Request $request, string $id)
    {
        $albaran = Albaran::find($id);

        if (!$albaran) {
            return response()->json(['message' => 'Albaran no encontrado'], 404);
        }

        $request->validate([
            'date' => 'required|date',
            'empresa_id' => 'required|integer|exists:empresas,id',
            'user_id' => 'required|integer|exists:users,id',
        ]);

        $albaran->update($request->all());

        return response()->json($albaran, 201);
    } */

    public function update(Request $request, string $id)
    {
        $albaran = Albaran::find($id);

        if (!$albaran) {
            return response()->json(['message' => 'Albaran no encontrado'], 404);
        }

        $request->validate([
            'bill_number' => 'nullable|string|max:100',
        ]);

        $albaran->update([
            'bill_number' => $request->bill_number ?? $albaran->bill_number,
        ]);

        return response()->json($albaran, 200);
    }

    public function destroy(string $id)
    {
        $albaran = Albaran::find($id);

        if (!$albaran) {
            return response()->json(['message' => 'Albaran no encontrado'], 404);
        }

        $albaran->delete();

        return response()->json(['message' => 'Albaran eliminado correctamente'], 204);
    }
}
