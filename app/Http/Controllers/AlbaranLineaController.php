<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Producto;
use App\Models\Albaran_linea;
use Illuminate\Support\Facades\Log;

class AlbaranLineaController extends Controller
{
    public function index(){

        return Albaran_linea::with('producto:id,name,price,barcode')->get();
    }

    /* public function store(Request $request){
        
    $request->validate([
       'producto_id' => 'required|integer',
       'quantity'   => 'required|integer|min:1', // Tiene que ser quantity
       'albaran_id' => 'required|numeric|min:1'
    ]);

        if (Albaran_linea::where('producto_id', '=', $request->input('producto_id'))->first()){
            return response()->json(['message' => 'Esta linea ya existe'], 400);
        }

        Log::info($request->all()); 

        $albaran_linea = Albaran_linea::create($request->all());

        return response()->json($albaran_linea, 201);
    } */

    public function store(Request $request) {

        $request->validate([
            'producto_id' => 'required|integer|exists:productos,id',
            'quantity'    => 'required|integer|min:1',
            'albaran_id'  => 'required|integer|exists:albaranes,id',
        ]);

        if (Albaran_linea::where('producto_id', $request->producto_id)
            ->where('albaran_id', $request->albaran_id)
            ->exists()
        ) {
            return response()->json(['message' => 'Esta linea ya existe'], 400);
        }

        $producto = Producto::findOrFail($request->producto_id);

        $precio = $producto->price;
        $importe = $precio * $request->quantity;

        $albaran_linea = Albaran_linea::create([
            'producto_id' => $producto->id,
            'quantity'    => $request->quantity,
            'albaran_id'  => $request->albaran_id,
            'importe'     => $importe
        ]);

        $albaran_linea->load('producto:id,name,price,barcode');

        return response()->json($albaran_linea, 201); 
    }

    public function show(string $id){
        $albaran_linea = Albaran_linea::with('producto:id,name,price,barcode')
            ->find($id);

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
