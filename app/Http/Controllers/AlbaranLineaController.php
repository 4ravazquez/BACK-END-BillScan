<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Producto;
use App\Models\Albaran;
use App\Models\AlbaranLinea;

class AlbaranLineaController extends Controller
{
    public function index()
    {
        return AlbaranLinea::with('producto:id,name,price,barcode')->get();
    }

    /*  public function store(Request $request)
     {

         $request->validate([
             'producto_id' => 'required|integer|exists:productos,id',
             'quantity' => 'required|integer|min:1',
             'albaran_id' => 'required|integer|exists:albaranes,id',
         ]);

         if (
             AlbaranLinea::where('producto_id', $request->producto_id)
                 ->where('albaran_id', $request->albaran_id)
                 ->exists()
         ) {
             return response()->json(['message' => 'Esta linea ya existe'], 400);
         }

         $producto = Producto::findOrFail($request->producto_id);

         $precio = $producto->price;
         $importe = $precio * $request->quantity;

         $albaranLinea = AlbaranLinea::create([
             'producto_id' => $producto->id,
             'quantity' => $request->quantity,
             'albaran_id' => $request->albaran_id,
             'importe' => $importe
         ]);

         // recalcular total
         $albaranLinea->albaran->computeTotal();

         $albaranLinea->load('producto:id,name,price,barcode');

         return response()->json($albaranLinea, 201);
     } */

    public function store(Request $request)
    {
        $request->validate([
            'producto_id' => 'required|integer|exists:productos,id',
            'quantity' => 'required|integer|min:1',
            'albaran_id' => 'required|integer|exists:albaranes,id',
        ]);

        $producto = Producto::findOrFail($request->producto_id);

        $linea = AlbaranLinea::where('producto_id', $request->producto_id)
            ->where('albaran_id', $request->albaran_id)
            ->first();

        if ($linea) {

            $linea->quantity += $request->quantity;

            $linea->importe = $linea->quantity * $producto->price;

            $linea->save();

        } else {

            $linea = AlbaranLinea::create([
                'producto_id' => $producto->id,
                'quantity' => $request->quantity,
                'albaran_id' => $request->albaran_id,
                'importe' => $producto->price * $request->quantity,
            ]);
        }

        $linea->albaran->computeTotal();

        return response()->json(
            $linea->load('producto:id,name,price,barcode'),
            201
        );
    }

    public function show(string $id)
    {
        $albaranLinea = AlbaranLinea::with('producto:id,name,price,barcode')
            ->find($id);

        if (!$albaranLinea) {
            return response()->json(['message' => 'Linea no encontrada'], 404);
        }

        return response()->json($albaranLinea, 200);
    }

    public function update(Request $request, string $id)
    {
        $albaranLinea = AlbaranLinea::find($id);

        if (!$albaranLinea) {
            return response()->json([
                'message' => 'Linea no encontrada'
            ], 404);
        }

        $request->validate([
            'quantity' => 'required|integer|min:1',
            'producto_id' => 'required|exists:productos,id',
        ]);

        $producto = Producto::findOrFail($request->producto_id);

        // Calcular importe directamente desde el producto
        $importe = $producto->price * $request->quantity;

        // Actualizar línea
        $albaranLinea->update([
            'producto_id' => $producto->id,
            'quantity' => $request->quantity,
            'importe' => $importe,
        ]);

        // recalcular total
        $albaranLinea->albaran->computeTotal();

        $albaranLinea->load('producto:id,name,price,barcode');

        return response()->json($albaranLinea, 200);
    }

    public function destroy(string $id)
    {
        $albaranLinea = AlbaranLinea::find($id);

        if (!$albaranLinea) {
            return response()->json(['message' => 'Linea no encontrada'], 404);
        }

        // guardamos referencia antes de borrar
        $albaran = $albaranLinea->albaran;
        $albaranLinea->delete();

        // recalcular total
        $albaran->computeTotal();

        /*    $albaranLinea->delete(); */

        return response()->json(['message' => 'Linea eliminada correctamente'], 204);
    }
}
