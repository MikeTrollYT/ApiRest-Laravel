<?php

namespace App\Http\Controllers;

use App\Models\Academy;
use App\Models\Course;
use App\Models\Student;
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

    // Devuelve los estudiantes inscritos en un curso (requiere token)
    public function students(string $id)
    {
        $course = Course::findOrFail($id);
        return response()->json($course->students);
    }

    // Enrola un estudiante en un curso (solo el dueño de la academia)
    public function enroll(Request $request, string $courseId, string $studentId)
    {
        $course  = Course::findOrFail($courseId);
        $student = Student::findOrFail($studentId);

        // Autorización: solo el dueño de la academia puede enrolar
        if ($request->user()->id !== $course->academy->user_id) {
            return response()->json(['message' => 'No tienes permiso para enrolar estudiantes en este curso'], 403);
        }

        // Comprobamos si el estudiante ya está inscrito
        if ($course->students()->where('student_id', $student->id)->exists()) {
            return response()->json(['message' => 'El estudiante ya está inscrito en este curso'], 409);
        }

        // Comprobamos si el curso tiene plazas libres
        if ($course->students()->count() >= $course->capacity) {
            return response()->json(['message' => 'El curso ha alcanzado su capacidad máxima'], 409);
        }

        // Inscribimos al estudiante guardando la fecha de matriculación en la pivote
        $course->students()->attach($student->id, ['enrolled_at' => now()]);

        return response()->json(['message' => 'Estudiante inscrito correctamente'], 201);
    }

    // Desenrola un estudiante de un curso (solo el dueño de la academia)
    public function unenroll(Request $request, string $courseId, string $studentId)
    {
        $course  = Course::findOrFail($courseId);
        $student = Student::findOrFail($studentId);

        // Autorización: solo el dueño de la academia puede desenrolar
        if ($request->user()->id !== $course->academy->user_id) {
            return response()->json(['message' => 'No tienes permiso para desenrolar estudiantes de este curso'], 403);
        }

        // Comprobamos si el estudiante realmente está inscrito
        if (! $course->students()->where('student_id', $student->id)->exists()) {
            return response()->json(['message' => 'El estudiante no está inscrito en este curso'], 404);
        }

        $course->students()->detach($student->id);

        return response()->json(['message' => 'Estudiante dado de baja correctamente']);
    }
}
