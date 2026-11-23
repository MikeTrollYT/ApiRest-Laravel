<?php

namespace App\Http\Controllers;

use App\Models\Academy;
use App\Models\Course;
use Illuminate\Http\Request;

class CourseController extends Controller
{
    // Cualquier usuario autenticado puede ver todos los cursos
    public function index()
    {
        $courses = Course::all();
        return response()->json($courses);
    }

    // Cualquier usuario autenticado puede ver un curso concreto
    public function show(string $id)
    {
        $course = Course::findOrFail($id);
        return response()->json($course);
    }

    // Crea un curso dentro de una academia que pertenezca al usuario autenticado
    public function store(Request $request)
    {
        $request->validate([
            'academy_id'  => 'required|exists:academies,id',
            'name'        => 'required|string|max:100',
            'description' => 'nullable|string',
            'start_date'  => 'required|date',
            'end_date'    => 'required|date|after:start_date',
            'capacity'    => 'required|integer|min:1',
        ]);

        // Comprobamos que la academia pertenece al usuario autenticado
        $academy = Academy::findOrFail($request->academy_id);

        if ($request->user()->id !== $academy->user_id) {
            return response()->json(['message' => 'No puedes crear cursos en una academia que no es tuya'], 403);
        }

        $course = Course::create($request->all());

        return response()->json($course, 201);
    }

    // Solo el dueño de la academia puede modificar sus cursos
    public function update(Request $request, string $id)
    {
        $course = Course::findOrFail($id);

        // Navegamos curso → academia para comprobar el dueño
        if ($request->user()->id !== $course->academy->user_id) {
            return response()->json(['message' => 'No tienes permiso para modificar este curso'], 403);
        }

        $request->validate([
            'name'        => 'sometimes|string|max:100',
            'description' => 'nullable|string',
            'start_date'  => 'sometimes|date',
            'end_date'    => 'sometimes|date|after:start_date',
            'capacity'    => 'sometimes|integer|min:1',
        ]);

        $course->update($request->all());

        return response()->json($course);
    }

    // Solo el dueño de la academia puede eliminar sus cursos
    public function destroy(Request $request, string $id)
    {
        $course = Course::findOrFail($id);

        // Navegamos curso → academia para comprobar el dueño
        if ($request->user()->id !== $course->academy->user_id) {
            return response()->json(['message' => 'No tienes permiso para eliminar este curso'], 403);
        }

        $course->delete();

        return response()->json(null, 204);
    }
}
