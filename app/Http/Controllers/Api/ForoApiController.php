<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Kreait\Laravel\Firebase\Facades\Firebase;

/**
 * Foro de la comunidad para la app móvil (mismos datos que el foro de la web).
 */
class ForoApiController extends Controller
{
    private const CATEGORIAS = [
        'general' => 'General',
        'salud' => 'Salud',
        'alimentacion' => 'Alimentación',
        'comportamiento' => 'Comportamiento',
    ];

    public function categorias()
    {
        $lista = [];
        foreach (self::CATEGORIAS as $clave => $nombre) {
            $lista[] = ['id' => $clave, 'nombre' => $nombre];
        }
        return response()->json($lista);
    }

    /** Publicaciones de una categoría, de la más nueva a la más vieja. */
    public function index(Request $request)
    {
        $categoria = $request->query('categoria', 'general');
        if (!array_key_exists($categoria, self::CATEGORIAS)) {
            $categoria = 'general';
        }

        $db = Firebase::database();
        $posts = $db->getReference('foro/' . $categoria)->getValue() ?? [];
        $respuestas = $db->getReference('foro_respuestas')->getValue() ?? [];

        $lista = [];
        foreach ($posts as $id => $p) {
            if (!is_array($p)) {
                continue;
            }
            $lista[] = [
                'id' => $id,
                'titulo' => $p['titulo'] ?? '',
                'contenido' => $p['contenido'] ?? '',
                'autor_nombre' => $p['autor_nombre'] ?? '',
                'autor_rol' => $p['autor_rol'] ?? 'user',
                'created_at' => $p['created_at'] ?? '',
                'respuestas' => isset($respuestas[$id]) && is_array($respuestas[$id]) ? count($respuestas[$id]) : 0,
            ];
        }
        usort($lista, fn($a, $b) => strcmp($b['created_at'], $a['created_at']));

        return response()->json(['categoria' => $categoria, 'publicaciones' => $lista]);
    }

    public function show(string $categoria, string $postId)
    {
        $db = Firebase::database();
        $post = $db->getReference('foro/' . $categoria . '/' . $postId)->getValue();
        if (!is_array($post)) {
            return response()->json(['message' => 'Publicación no encontrada.'], 404);
        }

        $lista = [];
        foreach (($db->getReference('foro_respuestas/' . $postId)->getValue() ?? []) as $id => $r) {
            if (!is_array($r)) {
                continue;
            }
            $lista[] = [
                'id' => $id,
                'contenido' => $r['contenido'] ?? '',
                'autor_nombre' => $r['autor_nombre'] ?? '',
                'autor_rol' => $r['autor_rol'] ?? 'user',
                'created_at' => $r['created_at'] ?? '',
            ];
        }
        usort($lista, fn($a, $b) => strcmp($a['created_at'], $b['created_at']));

        return response()->json([
            'publicacion' => [
                'id' => $postId,
                'categoria' => $categoria,
                'titulo' => $post['titulo'] ?? '',
                'contenido' => $post['contenido'] ?? '',
                'autor_nombre' => $post['autor_nombre'] ?? '',
                'autor_rol' => $post['autor_rol'] ?? 'user',
                'created_at' => $post['created_at'] ?? '',
            ],
            'respuestas' => $lista,
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'categoria' => 'required|in:general,salud,alimentacion,comportamiento',
            'titulo' => 'required|string|max:150',
            'contenido' => 'required|string|max:2000',
        ]);

        $usuario = $request->attributes->get('usuario');
        $ref = Firebase::database()->getReference('foro/' . $data['categoria'])->push([
            'titulo' => trim($data['titulo']),
            'contenido' => trim($data['contenido']),
            'autor_id' => $request->attributes->get('uid'),
            'autor_nombre' => $usuario['name'] ?? '',
            'autor_rol' => $usuario['role'] ?? 'user',
            'created_at' => now()->toDateTimeString(),
        ]);

        return response()->json(['id' => $ref->getKey(), 'categoria' => $data['categoria']], 201);
    }

    public function responder(Request $request, string $categoria, string $postId)
    {
        $data = $request->validate(['contenido' => 'required|string|max:1000']);

        $db = Firebase::database();
        if (!is_array($db->getReference('foro/' . $categoria . '/' . $postId)->getValue())) {
            return response()->json(['message' => 'Publicación no encontrada.'], 404);
        }

        $usuario = $request->attributes->get('usuario');
        $db->getReference('foro_respuestas/' . $postId)->push([
            'contenido' => trim($data['contenido']),
            'autor_id' => $request->attributes->get('uid'),
            'autor_nombre' => $usuario['name'] ?? '',
            'autor_rol' => $usuario['role'] ?? 'user',
            'created_at' => now()->toDateTimeString(),
        ]);

        return response()->json(['ok' => true], 201);
    }

    public function destroyPost(Request $request, string $categoria, string $postId)
    {
        if (($request->attributes->get('usuario')['role'] ?? '') !== 'admin') {
            return response()->json(['message' => 'Solo el administrador puede eliminar.'], 403);
        }
        $db = Firebase::database();
        $db->getReference('foro/' . $categoria . '/' . $postId)->remove();
        $db->getReference('foro_respuestas/' . $postId)->remove();
        return response()->json(['ok' => true]);
    }

    public function destroyRespuesta(Request $request, string $categoria, string $postId, string $respuestaId)
    {
        if (($request->attributes->get('usuario')['role'] ?? '') !== 'admin') {
            return response()->json(['message' => 'Solo el administrador puede eliminar.'], 403);
        }
        Firebase::database()->getReference('foro_respuestas/' . $postId . '/' . $respuestaId)->remove();
        return response()->json(['ok' => true]);
    }
}
