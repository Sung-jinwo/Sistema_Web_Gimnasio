<?php

namespace App\Http\Controllers;

use App\Http\Requests\ProductoRequest;
use App\Models\Categoria;
use App\Models\Producto;
use App\Models\ProductoSede;
use App\Models\Sede;
use Illuminate\Http\Request;

class ProductoController extends Controller
{
    public function index(Request $request)
    {
        $this->authorize('viewAny', Producto::class);

        $query = Producto::with(['categoria', 'user', 'stocks.sede']);
        if ($request->filled('sede')) {
            $sedeId = $request->integer('sede');
            $query->whereHas('stocks', fn ($q) => $q->where('fksede', $sedeId));
        }

        if ($request->has('search') && $request->search) {
            $query->where('prod_nombre', 'like', '%'.$request->search.'%');
        }

        if ($request->has('fkcategoria') && $request->fkcategoria) {
            $query->where('fkcategoria', $request->fkcategoria);
        }

        $productos = $query->orderByDesc('updated_at')->paginate(12)->withQueryString();

        if ($request->expectsJson()) {
            return response()->json($productos);
        }

        $categorias = Categoria::where('cat_estado', true)->orderBy('cat_nombre')->get();
        $sedes = Sede::where('sede_estado', true)->orderBy('sede_nombre')->get();

        return $this->renderizarVista('productos.index', compact('productos', 'categorias', 'sedes'));
    }

    public function create()
    {
        $this->authorize('create', Producto::class);

        $categorias = Categoria::all();

        return redirect()->route('productos.index');
    }

    public function store(ProductoRequest $request)
    {
        $this->authorize('create', Producto::class);

        $data = $request->validated();
        $data['fkusers'] = auth()->id();
        $data['prod_estado'] = true;
        $iniciales = $data['stocks'] ?? [];
        unset($data['stocks']);

        $producto = Producto::create($data);

        // Todo producto nuevo nace con el stock indicado (0 si no se indica) en cada sede activa.
        $sedeIds = Sede::where('sede_estado', true)->pluck('id_sede');
        foreach ($sedeIds as $sedeId) {
            ProductoSede::firstOrCreate(
                ['fkproducto' => $producto->id_productos, 'fksede' => $sedeId],
                ['stock' => (int) ($iniciales[$sedeId] ?? 0), 'estado' => true]
            );
        }

        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'Producto creado exitosamente',
                'producto' => $producto,
            ]);
        }

        return redirect()->route('productos.index')
            ->with('success', 'Producto creado exitosamente');
    }

    public function show(string $id)
    {
        $producto = Producto::with(['categoria', 'user', 'stocks.sede'])->findOrFail($id);
        $this->authorize('view', $producto);

        return view('productos.show', compact('producto'));
    }

    public function edit(string $id)
    {
        $producto = Producto::findOrFail($id);
        $this->authorize('update', $producto);
        $categorias = Categoria::all();

        if (request()->expectsJson()) {
            return response()->json($producto);
        }

        return redirect()->route('productos.index');
    }

    public function update(ProductoRequest $request, string $id)
    {
        try {
            $producto = Producto::findOrFail($id);
            $this->authorize('update', $producto);
            $data = $request->validated();

            if (! isset($data['fkusers'])) {
                $data['fkusers'] = $producto->fkusers ?? auth()->id();
            }

            // El stock por sede se gestiona en el endpoint dedicado, no aquí.
            unset($data['stocks']);

            $producto->update($data);

            if ($request->expectsJson()) {
                return response()->json([
                    'success' => true,
                    'message' => 'Producto actualizado exitosamente',
                    'producto' => $producto->fresh(),
                ]);
            }

            return redirect()->route('productos.index')
                ->with('success', 'Producto actualizado exitosamente');
        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            if ($request->expectsJson()) {
                return response()->json(['error' => 'Producto no encontrado'], 404);
            }

            return redirect()->route('productos.index')
                ->withErrors(['error' => 'Producto no encontrado']);
        }
    }

    /**
     * Stock del producto por sede (alimenta el modal de stock).
     */
    public function stock(Request $request, string $id)
    {
        $producto = Producto::with('stocks.sede')->findOrFail($id);
        $this->authorize('view', $producto);

        $pivots = $this->pivotsVisibles($producto, $request->user());

        if ($request->expectsJson()) {
            return response()->json($pivots->values());
        }

        return redirect()->route('productos.index');
    }

    /**
     * Ajusta el stock por sede. El administrador edita todas las sedes activas;
     * el local solo la suya (requiere permiso productos.stock).
     */
    public function ajustarStock(Request $request, string $id)
    {
        $producto = Producto::findOrFail($id);
        $this->authorize('ajustarStock', $producto);

        $datos = $request->validate([
            'stocks' => 'required|array|min:1',
            'stocks.*' => 'integer|min:0|max:1000000',
        ]);

        $usuario = $request->user();
        $permitidas = $usuario->hasRole('Administrador')
            ? Sede::where('sede_estado', true)->pluck('id_sede')->map(fn ($sedeId) => (int) $sedeId)->all()
            : [(int) $usuario->fksede];

        foreach ($datos['stocks'] as $sedeId => $cantidad) {
            if (! in_array((int) $sedeId, $permitidas, true)) {
                abort(403, 'No tienes permiso para ajustar el stock de esa sede.');
            }
            ProductoSede::updateOrCreate(
                ['fkproducto' => $producto->id_productos, 'fksede' => (int) $sedeId],
                ['stock' => (int) $cantidad]
            );
        }

        $pivots = $this->pivotsVisibles($producto->fresh(), $usuario);

        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'Stock actualizado exitosamente',
                'stocks' => $pivots->values(),
            ]);
        }

        return redirect()->route('productos.index')
            ->with('success', 'Stock actualizado exitosamente');
    }

    private function pivotsVisibles(Producto $producto, $usuario)
    {
        $sedeIds = $usuario->hasRole('Administrador')
            ? Sede::where('sede_estado', true)->orderBy('sede_nombre')->pluck('id_sede')
            : collect([(int) $usuario->fksede]);

        $existentes = $producto->stocks->keyBy('fksede');

        return $sedeIds->map(function ($sedeId) use ($producto, $existentes) {
            $pivot = $existentes->get((int) $sedeId);
            if (! $pivot) {
                $pivot = new ProductoSede([
                    'fkproducto' => $producto->id_productos,
                    'fksede' => (int) $sedeId,
                    'stock' => 0,
                    'estado' => true,
                ]);
            }
            if (! $pivot->relationLoaded('sede')) {
                $pivot->setRelation('sede', Sede::find($sedeId));
            }

            return $pivot;
        });
    }

    public function destroy(Request $request, string $id)
    {
        try {
            $producto = Producto::findOrFail($id);
            $this->authorize('delete', $producto);
            $producto->update(['prod_estado' => ! ($producto->prod_estado ?? true)]);

            if ($request->expectsJson()) {
                return response()->json([
                    'success' => true,
                    'message' => $producto->prod_estado ? 'Producto activado.' : 'Producto desactivado.',
                ]);
            }

            return redirect()->route('productos.index')
                ->with('success', $producto->prod_estado ? 'Producto activado.' : 'Producto desactivado.');
        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            if ($request->expectsJson()) {
                return response()->json(['error' => 'Producto no encontrado'], 404);
            }

            return redirect()->route('productos.index')
                ->withErrors(['error' => 'Producto no encontrado']);
        }
    }
}
