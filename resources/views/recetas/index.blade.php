@extends('layouts.app')

@section('content')
    <!-- ========== title-wrapper start ========== -->
    <div class="title-wrapper pt-30">
        <div class="row align-items-center">
            <div class="col-md-6">
                <div class="title mb-30">
                    <h2>{{ __('Recetas') }}</h2>
                </div>
            </div>
            <!-- end col -->
        </div>
        <!-- end row -->
    </div>
    <!-- ========== title-wrapper end ========== -->

    <div class="tables-wrapper">
        <div class="row">
            <div class="col-lg-12">
                <div class="card-style mb-30">
                    <h6 class="mb-10">Tabla de recetas</h6>
                    <p>Estas recetas son platillos que prepara el sistema, cada receta está calculada para 1 porción.</p>
                    @role('admin|cocinero')
                    <a href="{{ route('recetas.create') }}" class="main-btn dark-btn btn-hover mt-3">
                        <i class="lni lni-circle-plus"></i>
                        Crear nuevo
                    </a>
                    @endrole

                    <form method="GET" class="mb-3 row g-2">
                        <div class="col-md-8">
                            <input type="text" name="buscar" class="form-control" value="{{ request('buscar') }}" placeholder="Buscar receta por nombre...">
                        </div>
                        <div class="col-md-4">
                            <button type="submit" class="btn btn-primary w-100">Buscar</button>
                        </div>
                    </form>

                    <div class="table-wrapper table-responsive">
                        <table class="table">
                            <thead>
                                <tr>
                                    <th class="lead-info">
                                        <h6>Nombre</h6>
                                    </th>
                                    <th class="lead-precio">
                                        <h6>Precio</h6>
                                    </th>
                                    <th class="lead-email">
                                        <h6>Tiempo de preparación</h6>
                                    </th>
                                    <th class="lead-indicaciones">
                                        <h6>Indicaciones</h6>
                                    </th>
                                    <th>Visible</th>
                                    @role('admin|cocinero')
                                    <th>
                                        <h6>Acciones</h6>
                                    </th>
                                    @endunless
                                </tr>
                                <!-- end table row-->
                            </thead>
                            <tbody>
                                @forelse ($recetas as $receta)
                                    <tr>
                                        <td class="min-width">
                                            <div class="lead">
                                                <div class="lead-image">
                                                    <img src="{{ $receta->imagen ? asset('storage/' . $receta->imagen) : asset('images/recetas.jpg') }}" alt="">
                                                </div>
                                                <div class="lead-text">
                                                    <p>{{$receta->nombre}}</p>
                                                </div>
                                            </div>
                                        </td>
                                        <td class="min-width">
                                            <p>${{ number_format($receta->precio, 2) }}</p>
                                        </td>
                                        <td class="min-width">
                                            <p>{{ $receta->tiempo_preparacion }} minutos</p>
                                        </td>
                                        <td class="min-width">
                                            <button type="button" class="btn btn-info btn-sm" data-bs-toggle="modal" data-bs-target="#indicacionesModal{{ $receta->id }}">
                                                Ver Indicaciones
                                            </button>
                                            <!-- Modal -->
                                            <div class="modal fade" id="indicacionesModal{{ $receta->id }}" tabindex="-1" aria-labelledby="indicacionesModalLabel{{ $receta->id }}" aria-hidden="true">
                                                <div class="modal-dialog modal-dialog-centered modal-lg">
                                                    <div class="modal-content">
                                                        <div class="modal-header">
                                                            <h5 class="modal-title" id="indicacionesModalLabel{{ $receta->id }}">{{ $receta->nombre }}</h5>
                                                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                                                        </div>
                                                        <div class="modal-body">
                                                            <div style="white-space: pre-line;">
                                                                {!! nl2br(e($receta->indicaciones)) !!}
                                                            </div>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                        </td>
                                        <td>
                                            @role('admin')
                                            <form action="{{ route('recetas.toggleVisible', $receta->id) }}" method="POST" style="display:inline;">
                                                @csrf
                                                <input type="checkbox" name="visible" onchange="this.form.submit()" {{ $receta->visible ? 'checked' : '' }}>
                                            </form>
                                            @else
                                            <input type="checkbox" disabled {{ $receta->visible ? 'checked' : '' }}>
                                            @endrole
                                        </td>
                                        @unless(auth()->user()->hasRole('mesero'))
                                        <td>
                                            <div class="action d-flex gap-2">
                                                @role('admin|cocinero')
                                                <a href="{{ route('recetas.edit', $receta->id) }}"
                                                   class="main-btn dark-btn btn-hover"
                                                   style="background-color: #5A2828; border-color: #5A2828; font-size: 14px; padding: 5px 15px; border-radius: 6px;">
                                                    EDITAR
                                                </a>
                                                <form action="{{ route('recetas.destroy', $receta->id) }}" method="POST" class="d-inline">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit"
                                                            class="main-btn dark-btn btn-hover"
                                                            style="background-color: #5A2828; border-color: #5A2828; font-size: 14px; padding: 5px 15px; border-radius: 6px;"
                                                            onclick="return confirm('¿Estás seguro de que deseas eliminar esta receta?')">
                                                        ELIMINAR
                                                    </button>
                                                </form>
                                                @endrole
                                            </div>
                                        </td>
                                        @endunless
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="3" class="text-center">No existen recetas disponibles</td>
                                    </tr>
                                @endforelse
                                <!-- end table row -->
                            </tbody>
                        </table>
                        <!-- end table -->
                    </div>
                </div>
                <!-- end card -->
            </div>
            <!-- end col -->
        </div>
        <!-- end row -->
    </div>
@endsection
