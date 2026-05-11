<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Producto;
use Illuminate\Support\Facades\Log;

// Añadir imagen

class ProductoController extends Controller
{
    public function index(){
        return Producto::all();
    }

    public function store(Request $request){
        
    $request->validate([
            'barcode' => 'required|string|size:13',
            'name' => 'required|string|max:200',
            'description' => 'nullable|string|max:1000',
            'image' => 'nullable|string',
            'price' => 'required|numeric|regex:/^\d+(\.\d{1,2})?$/|min:0',
        ]);

        if (Producto::where('barcode', '=', $request->input('barcode'))->first()){
            return response()->json(['message' => 'Este producto ya existe'], 400);
        }


        $producto = Producto::create($request->all());

        return response()->json($producto, 201);
    }

    public function show(string $id) {
        $producto = Producto::find($id);

        if (!$producto) {
            return response()->json(['message' => 'Producto no encontrado'], 404);
        }

        return response()->json($producto, 200);
    }

    public function update(Request $request, string $id) {
        $producto = Producto::find($id);

        if(!$producto) {
            return response()->json(['message' => 'Producto no encontrado'], 404);
        }

        $request->validate([
            'name' => 'required|string|max:200',
            'description' => 'sometimes|string|max:1000',
            'price' => 'required|numeric|regex:/^\d+(\.\d{1,2})?$/|min:0',
            'image' => 'sometimes|string',
        ]);

        $producto->update($request->all());

        return response()->json($producto, 201);
    }

    public function destroy(string $id){
        $producto = Producto::find($id);

        if(!$producto) {
            return response()->json(['message' => 'Producto no encontrado'], 404);
        }

        $producto->delete();

        return response()->json(['message' => 'Producto eliminado correctamente'], 204);
    }
}
