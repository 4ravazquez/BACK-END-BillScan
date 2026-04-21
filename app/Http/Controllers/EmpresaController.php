<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Empresa;

class EmpresaController extends Controller
{
    public function index(){
        return Empresa::all();
    }

    public function store(Request $request){
        
    $request->validate([
            'name' => 'required|string|max:200',
        ]);

        if (Empresa::where('name', '=', $request->input('name'))->first()){
            return response()->json(['message' => 'Esta empresa ya existe'], 400);
        }

        $empresa = Empresa::create($request->all());

        return response()->json($empresa, 201);
    }

    public function show(string $id) {
        $empresa = Empresa::find($id);

        if (!$empresa) {
            return response()->json(['message' => 'Empresa no encontrada'], 404);
        }

        return response()->json($empresa, 200);
    }

    public function update(Request $request, string $id) {
        $empresa = Empresa::find($id);

        if(!$empresa) {
            return response()->json(['message' => 'Empresa no encontrada'], 404);
        }

        $request->validate([
            'name' => 'required|string|max:200',
        ]);

        $empresa->update($request->all());

        return response()->json(['id' => $empresa->id], 201);
    }

    public function destroy(string $id){
        $empresa = Empresa::find($id);

        if(!$empresa) {
            return response()->json(['message' => 'Empresa no encontrada'], 404);
        }

        $empresa->delete();

        return response()->json(['message' => 'Empresa eliminada correctamente'], 204);
    }
}
