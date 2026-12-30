<div class="row mb-3">
    <label for="password" class="col-md-4 col-form-label text-md-end">Nueva contraseña</label>
    <div class="col-md-6">
        <input id="password" type="password" name="password" required minlength="12" autocomplete="new-password"
            class="form-control @error('password') is-invalid @enderror"
            aria-describedby="password-ayuda @error('password') password-error @enderror"
            @error('password') aria-invalid="true" @enderror>
        <p id="password-ayuda" class="form-text mb-0">{{ __('auth.ayuda') }}</p>
        @error('password')
            <span class="invalid-feedback d-block" role="alert" id="password-error">{{ $message }}</span>
        @enderror
    </div>
</div>

<div class="row mb-3">
    <label for="password-confirm" class="col-md-4 col-form-label text-md-end">Confirmar contraseña</label>
    <div class="col-md-6">
        <input id="password-confirm" type="password" class="form-control" name="password_confirmation"
            required minlength="12" autocomplete="new-password">
    </div>
</div>
