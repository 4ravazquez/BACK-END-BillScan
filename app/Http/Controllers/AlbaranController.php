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
        $totales = // for con totales -> crear variable donde se guarden los importes;

            $albaranes = Albaran::with('empresa:nombre')->get();

        $resultado-> // $albaran[i] con total [i];



            
        return $resultado;
    }

    public function store(Request $request)
    {

        $request->validate([
            'bill_number' => 'required|string',
            'date' => 'required|date',
            'empresa_id' => 'required|integer',
            'user_id' => 'required|integer',
        ]);

        $albaran = Albaran::create($request->all());

        return response()->json($albaran, 201);
    }

    public function show(string $id)
    {
        $albaran = Albaran::with('empresa:nombre')->find($id);

        if (!$albaran) {
            return response()->json(['message' => 'Albaran no encontrado'], 404);
        }

        $albaran['total'] = $albaran->total($id);
        return response()->json($albaran, 200);
    }

    public function update(Request $request, string $id)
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
