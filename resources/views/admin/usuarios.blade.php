@extends('admin.layout')

@section('contenido')
    <h2 class="h4">Cuentas</h2>
    <div class="table-panel mb-3"><div class="table-responsive" role="region" aria-label="Tabla de usuarios" tabindex="0">
        <table class="table align-middle">
            <thead>
                <tr>
                    <th scope="col">ID</th>
                    <th scope="col">Nombre</th>
                    <th scope="col">Acceso</th>
                    <th scope="col">Alta</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($usuarios as $usuario)
                    <tr>
                        <td>{{ $usuario->id }}</td>
                        <td>{{ $usuario->name }}</td>
                        <td>{{ $usuario->es_administrador ? 'Administración' : 'Cuenta estándar' }}</td>
                        <td>{{ $usuario->created_at?->format('d/m/Y') }}</td>
                    </tr>
                @empty
                    <tr><td colspan="4">No hay cuentas en esta página.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div></div>
    @include('admin.paginacion', ['pagina' => $usuarios])
@endsection
