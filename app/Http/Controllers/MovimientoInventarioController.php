<?php

namespace App\Http\Controllers;

use App\Models\MovimientoInventario;
use App\Models\Insumo;
use Illuminate\Http\Request;
use App\Models\User;
use Illuminate\Support\Facades\Notification;
use App\Notifications\StockBajo;
use App\Notifications\StockRepuesto;
use App\Helpers\HistorialHelper;

class MovimientoInventarioController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        $query = \App\Models\MovimientoInventario::query();
        if ($request->filled('fecha_inicio')) {
            $query->whereDate('created_at', '>=', $request->fecha_inicio);
        }
        if ($request->filled('fecha_fin')) {
            $query->whereDate('created_at', '<=', $request->fecha_fin);
        }
        $movimientos = $query->paginate();
        return view('movimientos.index', compact('movimientos'))
            ->with('i', (request()->input('page', 1) - 1) * $movimientos->perPage());
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        $insumos = Insumo::all();
        return view('movimientos.create', compact('insumos'));
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $request->validate([
            'cantidad' => 'required|numeric',
            'tipo' => 'required|in:entrada,salida',
            'motivo' => 'required|string|max:100',
            'insumo_id' => 'required|exists:insumos,id',
            'fecha' => 'required|date',
        ]);

        // Validación para salidas: no permitir más que el stock disponible
        if ($request->tipo === 'salida') {
            $insumo = Insumo::find($request->insumo_id);
            $stockDisponible = $insumo->getCantidadTotal();
            if ($request->cantidad > $stockDisponible) {
                return back()->withErrors(['cantidad' => 'No hay suficiente stock disponible para realizar esta salida. Stock actual: ' . $stockDisponible]);
            }
        }

        // Crear el movimiento de inventario
        $movimiento = MovimientoInventario::create([
            'cantidad' => $request->cantidad,
            'tipo' => $request->tipo,
            'motivo' => $request->motivo,
            'insumo_id' => $request->insumo_id,
            'created_at' => $request->fecha,
        ]);
        HistorialHelper::registrar('Registró movimiento', 'Tipo: ' . $movimiento->tipo . ', Insumo ID: ' . $movimiento->insumo_id . ', Cantidad: ' . $movimiento->cantidad, 'Movimientos');

        $insumo = Insumo::find($request->insumo_id);
        $stockActual = $insumo->getCantidadTotal();

        // Si es salida, verificar stock después de registrar el movimiento
        if ($request->tipo === 'salida') {
            if ($stockActual <= $insumo->stock_minimo) {
                $usuarios = \App\Models\User::role(['admin', 'cocinero', 'director', 'ayudante_cocina'])->get();
                \Illuminate\Support\Facades\Notification::send($usuarios, new \App\Notifications\StockBajo($insumo, $request->cantidad, now()));
            }
        }

        // Si es entrada, verificar si había alerta y notificar reposición
        if ($request->tipo === 'entrada') {
            if ($stockActual > $insumo->stock_minimo) {
                $usuarios = \App\Models\User::role(['admin', 'cocinero', 'director', 'ayudante'])->get();
                foreach ($usuarios as $usuario) {
                    $notificaciones = $usuario->unreadNotifications()->where('type', 'App\\Notifications\\StockBajo')->where('data->insumo_id', $insumo->id)->get();
                    foreach ($notificaciones as $notificacion) {
                        $notificacion->markAsRead();
                    }
                    $usuario->notify(new \App\Notifications\StockRepuesto($insumo, $request->cantidad, now()));
                }
            }
        }

        return redirect()->route('movimientos.index')->with('success', 'Movimiento registrado correctamente');
    }

    /**
     * Display the specified resource.
     */
    public function show(MovimientoInventario $movimiento)
    {
        //
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(MovimientoInventario $movimiento)
    {
        $insumos = \App\Models\Insumo::all();
        return view('movimientos.edit', compact('movimiento', 'insumos'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, MovimientoInventario $movimiento)
    {
        $request->validate([
            'cantidad' => 'required|numeric',
            'tipo' => 'required|in:entrada,salida',
            'motivo' => 'required|string|max:100',
            'insumo_id' => 'required|exists:insumos,id',
            'fecha' => 'required|date',
        ]);

        $movimiento->cantidad = $request->cantidad;
        $movimiento->tipo = $request->tipo;
        $movimiento->motivo = $request->motivo;
        $movimiento->insumo_id = $request->insumo_id;
        $movimiento->created_at = $request->fecha;
        $movimiento->save();
        HistorialHelper::registrar('Actualizó movimiento', 'Tipo: ' . $movimiento->tipo . ', Insumo ID: ' . $movimiento->insumo_id . ', Cantidad: ' . $movimiento->cantidad, 'Movimientos');

        return redirect()->route('movimientos.index')->with('success', 'Movimiento actualizado correctamente');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(MovimientoInventario $movimiento)
    {
        $info = 'Tipo: ' . $movimiento->tipo . ', Insumo ID: ' . $movimiento->insumo_id . ', Cantidad: ' . $movimiento->cantidad;
        $movimiento->delete();
        HistorialHelper::registrar('Eliminó movimiento', $info, 'Movimientos');
        return redirect()->route('movimientos.index')->with('success', 'Movimiento eliminado correctamente');
    }
}
