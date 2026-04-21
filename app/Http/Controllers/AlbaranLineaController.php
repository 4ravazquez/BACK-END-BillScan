<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Albaran_linea;
use Illuminate\Support\Facades\Log;

class AlbaranLineaController extends Controller
{
    public function index(){
        return Albaran_linea::all();
    }

    public function store(Request $request){
        
    $request->validate([
       'producto_id' => 'required|integer',
       'unidades'   => 'required|integer|min:1',
       'importe'    => 'required|numeric|min:0',
       'albaran_id' => 'required|numeric|min:1'
    ]);

        if (Albaran_linea::where('producto_id', '=', $request->input('producto_id'))->first()){
            return response()->json(['message' => 'Esta linea ya existe'], 400);
        }

        Log::info($request->all());

        $albaran_linea = Albaran_linea::create($request->all());

        return response()->json($albaran_linea, 201);
    }

    public function show(string $id) {
        $albaran_linea = Albaran_linea::find($id);

        if (!$albaran_linea) {
            return response()->json(['message' => 'Linea no encontrada'], 404);
        }

        return response()->json($albaran_linea, 200);
    }

    public function destroy(string $id){
        $albaran_linea = Albaran_linea::find($id);

        if(!$albaran_linea) {
            return response()->json(['message' => 'Linea no encontrada'], 404);
        }

        $albaran_linea->delete();

        return response()->json(['message' => 'Linea eliminada correctamente'], 204);
    }
}
