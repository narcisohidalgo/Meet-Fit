@include('includes.header', ['tituloPagina' => 'Mi perfil'])

<main id="contenido" tabindex="-1" class="container page-shell">
    <h1 class="page-title mb-4">Mi perfil</h1>

    @if (session()->has('success'))
        <p class="alert alert-success" role="status">{{ session('success') }}</p>
    @endif

    <div class="row g-4">
        <section class="col-lg-6" aria-labelledby="perfil-datos">
            <div class="card h-100">
                <div class="card-body">
                    <h2 class="h4" id="perfil-datos">Datos personales</h2>

                    <form action="{{ route('perfil.modificar') }}" method="POST">
                        @csrf
                        <input type="hidden" name="seccion" value="datos">

                        <div class="mb-3">
                            <label for="nombre" class="form-label">Nombre</label>
                            <input type="text" id="nombre" name="nombre" value="{{ is_string($valor = old('nombre', $usuario->name)) ? $valor : '' }}"
                                required maxlength="191" autocomplete="given-name"
                                class="form-control @error('nombre') is-invalid @enderror"
                                @error('nombre') aria-invalid="true" aria-describedby="nombre-error" @enderror>
                            @error('nombre')
                                <p class="invalid-feedback" id="nombre-error">{{ $message }}</p>
                            @enderror
                        </div>

                        <div class="mb-3">
                            <label for="apellidos" class="form-label">Apellidos (opcional)</label>
                            <input type="text" id="apellidos" name="apellidos" value="{{ is_string($valor = old('apellidos', $usuario->apellidos)) ? $valor : '' }}"
                                maxlength="191" autocomplete="family-name"
                                class="form-control @error('apellidos') is-invalid @enderror"
                                @error('apellidos') aria-invalid="true" aria-describedby="apellidos-error" @enderror>
                            @error('apellidos')
                                <p class="invalid-feedback" id="apellidos-error">{{ $message }}</p>
                            @enderror
                        </div>

                        <div class="mb-3">
                            <label for="datos-cuenta" class="form-label">Correo de la cuenta</label>
                            <input type="email" id="datos-cuenta" name="username" value="{{ $usuario->email }}"
                                readonly autocomplete="username" class="form-control">
                        </div>

                        <div class="mb-3">
                            <label for="datos-password" class="form-label">Contraseña actual</label>
                            <input type="password" id="datos-password" name="current_password"
                                required autocomplete="current-password"
                                class="form-control {{ old('seccion') !== 'contrasena' && $errors->has('current_password') ? 'is-invalid' : '' }}"
                                @if (old('seccion') !== 'contrasena' && $errors->has('current_password')) aria-invalid="true" aria-describedby="datos-password-error" @endif>
                            @if (old('seccion') !== 'contrasena')
                                @error('current_password')
                                    <p class="invalid-feedback" id="datos-password-error">{{ $message }}</p>
                                @enderror
                            @endif
                        </div>

                        <button class="btn btn-primary" type="submit">Guardar datos</button>
                    </form>
                </div>
            </div>
        </section>

        <section class="col-lg-6" aria-labelledby="perfil-contrasena">
            <div class="card h-100">
                <div class="card-body">
                    <h2 class="h4" id="perfil-contrasena">Cambiar contraseña</h2>
                    <form action="{{ route('perfil.modificar') }}" method="POST">
                        @csrf
                        <input type="hidden" name="seccion" value="contrasena">

                        <div class="mb-3">
                            <label for="seguridad-cuenta" class="form-label">Correo de la cuenta</label>
                            <input type="email" id="seguridad-cuenta" name="username" value="{{ $usuario->email }}"
                                readonly autocomplete="username" class="form-control">
                        </div>

                        <div class="mb-3">
                            <label for="seguridad-password" class="form-label">Contraseña actual</label>
                            <input type="password" id="seguridad-password" name="current_password"
                                required autocomplete="current-password"
                                class="form-control {{ old('seccion') === 'contrasena' && $errors->has('current_password') ? 'is-invalid' : '' }}"
                                @if (old('seccion') === 'contrasena' && $errors->has('current_password')) aria-invalid="true" aria-describedby="seguridad-password-error" @endif>
                            @if (old('seccion') === 'contrasena')
                                @error('current_password')
                                    <p class="invalid-feedback" id="seguridad-password-error">{{ $message }}</p>
                                @enderror
                            @endif
                        </div>

                        <div class="mb-3">
                            <label for="new_password" class="form-label">Nueva contraseña</label>
                            <input type="password" id="new_password" name="new_password" required minlength="12"
                                autocomplete="new-password" class="form-control @error('new_password') is-invalid @enderror"
                                aria-describedby="nueva-regla @error('new_password') nueva-error @enderror"
                                @error('new_password') aria-invalid="true" @enderror>
                            <p class="form-text" id="nueva-regla">{{ __('auth.ayuda') }}</p>
                            @error('new_password')
                                <p class="invalid-feedback d-block" id="nueva-error">{{ $message }}</p>
                            @enderror
                        </div>

                        <div class="mb-3">
                            <label for="new_password_confirmation" class="form-label">Confirma la nueva contraseña</label>
                            <input type="password" id="new_password_confirmation" name="new_password_confirmation"
                                required minlength="12" autocomplete="new-password" class="form-control">
                        </div>

                        <button class="btn btn-primary" type="submit">Cambiar contraseña</button>
                    </form>
                </div>
            </div>
        </section>
    </div>
</main>

@include('includes.footer')
