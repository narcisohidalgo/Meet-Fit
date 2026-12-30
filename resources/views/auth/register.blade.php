@extends('layouts.app')
@section('titulo', 'Crear cuenta')

@section('content')
<div class="container">
    <div class="row justify-content-center">
        <div class="col-md-8">
            <div class="card">
                <h1 class="card-header">Crear cuenta</h1>

                <div class="card-body">
                    <form method="POST" action="{{ route('register') }}">
                        @csrf

                        <div class="row mb-3">
                            <label for="name" class="col-md-4 col-form-label text-md-end">{{ __('Nombre') }}</label>

                            <div class="col-md-6">
                                <input id="name" type="text" class="form-control @error('name') is-invalid @enderror" name="name" value="{{ is_string($valor = old('name')) ? $valor : '' }}" required maxlength="191" autocomplete="given-name" @error('name') aria-invalid="true" aria-describedby="name-error" @enderror>

                                @error('name')
                                    <span class="invalid-feedback" role="alert" id="name-error">
                                        <strong>{{ $message }}</strong>
                                    </span>
                                @enderror
                            </div>
                        </div>

                        <div class="row mb-3">
                            <label for="apellidos" class="col-md-4 col-form-label text-md-end">Apellidos (opcional)</label>
                            <div class="col-md-6">
                                <input id="apellidos" type="text" name="apellidos" maxlength="191" autocomplete="family-name"
                                    value="{{ is_string($valor = old('apellidos')) ? $valor : '' }}"
                                    class="form-control @error('apellidos') is-invalid @enderror"
                                    @error('apellidos') aria-invalid="true" aria-describedby="apellidos-error" @enderror>
                                @error('apellidos')
                                    <span class="invalid-feedback" role="alert" id="apellidos-error">{{ $message }}</span>
                                @enderror
                            </div>
                        </div>

                        <div class="row mb-3">
                            <label for="email" class="col-md-4 col-form-label text-md-end">{{ __('Dirección de correo electrónico') }}</label>

                            <div class="col-md-6">
                                <input id="email" type="email" class="form-control @error('email') is-invalid @enderror" name="email" value="{{ is_string($valor = old('email')) ? $valor : '' }}" required autocomplete="username" @error('email') aria-invalid="true" aria-describedby="email-error" @enderror>

                                @error('email')
                                    <span class="invalid-feedback" role="alert" id="email-error">
                                        <strong>{{ $message }}</strong>
                                    </span>
                                @enderror
                            </div>
                        </div>

                        @include('auth.passwords.nueva')

                        <div class="row mb-0">
                            <div class="col-md-6 offset-md-4">
                                <button type="submit" class="btn btn-primary">
                                    {{ __('Crear cuenta') }}
                                </button>
                                <a href="{{ route('login') }}" class="btn btn-primary">
                                    {{ __('Iniciar sesión') }}
                                </a>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
