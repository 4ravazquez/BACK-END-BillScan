<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Albaran;

class AlbaranController extends Controller
{
    public function index(){
        /* return Albaran::all(); */
        return Albaran::with('empresa:nombre')->get();
    }

    public function store(Request $request){
        
    $request->validate([
        'billNumber' => 'required|string',
        'date'       => 'required|date',
        'empresa_id' => 'required|integer',
        'user_id'    => 'required|integer',
    ]);

        $albaran = Albaran::create($request->all());

        return response()->json($albaran, 201);
    }

    public function show(string $id) {
        /* $albaran = Albaran::find($id); */
        $albaran = Albaran::with('empresa:nombre')->find($id);

        if (!$albaran) {
            return response()->json(['message' => 'Albaran no encontrado'], 404);
        }

        return response()->json($albaran, 200);
    }

    public function update(Request $request, string $id) {
        $albaran = Albaran::find($id);

        if(!$albaran) {
            return response()->json(['message' => 'Albaran no encontrado'], 404);
        }

        $request->validate([
            'date'       => 'required|date',
            'empresa_id' => 'required|integer|exists:empresas,id',
            'user_id'    => 'required|integer|exists:users,id',
        ]);

        $albaran->update($request->all());

        return response()->json($albaran, 201);
    }

    public function destroy(string $id){
        $albaran = Albaran::find($id);

        if(!$albaran) {
            return response()->json(['message' => 'Albaran no encontrado'], 404);
        }

        $albaran->delete();

        return response()->json(['message' => 'Albaran eliminado correctamente'], 204);
    }
}
