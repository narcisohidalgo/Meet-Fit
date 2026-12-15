@extends('layouts.app')
@section('titulo', 'Verifica tu correo')

@section('content')
<div class="container">
    <div class="row justify-content-center">
        <div class="col-md-8">
            <div class="card">
                <h1 class="card-header">Verifica tu correo</h1>

                <div class="card-body">
                    @if (session('resent'))
                        <div class="alert alert-success" role="status" role="alert">
                            {{ __('Te hemos enviado otro enlace de verificación.') }}
                        </div>
                    @endif

                    {{ __('Revisa tu correo y abre el enlace de verificación.') }}
                    {{ __('Si no has recibido el correo') }},
                    <form class="d-inline" method="POST" action="{{ route('verification.resend') }}">
                        @csrf
                        <button type="submit" class="btn btn-link p-0 m-0 align-baseline">{{ __('Solicitar otro enlace') }}</button>.
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
