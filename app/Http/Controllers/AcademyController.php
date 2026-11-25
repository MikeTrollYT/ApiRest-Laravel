<?php

namespace App\Http\Controllers;

use App\Models\Academy;
use Illuminate\Http\Request;

class AcademyController extends Controller
{
    // Cualquier usuario autenticado puede ver todas las academias
    public function index()
    {
        $academies = Academy::all();
        return response()->json($academies);
    }

    // Cualquier usuario autenticado puede ver una academia concreta
    public function show(string $id)
    {
        $academy = Academy::findOrFail($id);
        return response()->json($academy);
    }

    // Crea una academia asociada al usuario autenticado
    public function store(Request $request)
    {
        $request->validate([
            'name'        => 'required|string|max:100',
            'description' => 'nullable|string',
            'address'     => 'required|string',
            'phone'       => 'required|string|max:20',
            'email'       => 'required|email',
        ]);

        $academy = Academy::create([
            'user_id'     => $request->user()->id,
            'name'        => $request->name,
            'description' => $request->description,
            'address'     => $request->address,
            'phone'       => $request->phone,
            'email'       => $request->email,
        ]);

        return response()->json($academy, 201);
    }

    // Solo el dueño puede modificar su academia
    public function update(Request $request, string $id)
    {
        $academy = Academy::findOrFail($id);

        // Autorización: solo el creador puede editar
        if ($request->user()->id !== $academy->user_id) {
            return response()->json(['message' => 'No tienes permiso para modificar esta academia'], 403);
        }

        $request->validate([
            'name'        => 'sometimes|string|max:100',
            'description' => 'nullable|string',
            'address'     => 'sometimes|string',
            'phone'       => 'sometimes|string|max:20',
            'email'       => 'sometimes|email',
        ]);

        $academy->update($request->all());

        return response()->json($academy);
    }

    // Devuelve los cursos de una academia (ruta pública, sin token)
    public function courses(string $id)
    {
        $academy = Academy::find($id);

        if (!$academy) {
            return response()->json(['message' => 'Academia no encontrada'], 404);
        }

        return response()->json($academy->courses);
    }

    // Solo el dueño puede eliminar su academia
    public function destroy(Request $request, string $id)
    {
        $academy = Academy::findOrFail($id);

        // Autorización: solo el creador puede eliminar
        if ($request->user()->id !== $academy->user_id) {
            return response()->json(['message' => 'No tienes permiso para eliminar esta academia'], 403);
        }

        $academy->delete();

        return response()->json(null, 204);
    }
}
