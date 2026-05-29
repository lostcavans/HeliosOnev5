@php
    $user = $user ?? null;
    $isEdit = (bool) ($isEdit ?? false);
    $isSuper = (bool) ($isSuper ?? false);

    $rolesList = isset($roles) && $roles instanceof \Illuminate\Support\Collection ? $roles : collect($roles ?? []);
    $shiftsList = isset($shifts) && $shifts instanceof \Illuminate\Support\Collection ? $shifts : collect($shifts ?? []);
    $nationalities = $nationalities ?? [];
    $departments = $departments ?? [];
    $ranges = $ranges ?? [];
    $today = $today ?? now()->toDateString();
    $maxBirthDate = $maxBirthDate ?? now()->subYears(18)->toDateString();

    $oldOrUser = function ($field, $default = null) use ($user) {
        return old($field, $user->{$field} ?? $default);
    };

    $birthValue = old('fec_nac_user', $user?->fec_nac_user ? \Illuminate\Support\Str::substr((string)$user->fec_nac_user, 0, 10) : '');
    $entryValue = $isEdit
        ? ($user?->fecha_ingreso ? \Illuminate\Support\Str::substr((string)$user->fecha_ingreso, 0, 10) : $today)
        : $today;
@endphp

<div class="form-grid-3 user-validation-form" data-user-validation-form>
    <div class="field">
        <label>Foto</label>
        <input type="file" name="foto_user" accept="image/*">
        <small class="field-help">Formatos permitidos: JPG, PNG o WEBP.</small>
    </div>

    <div class="field">
        <label>Nombres</label>
        <input
            name="nom_user"
            class="js-only-letters"
            required
            minlength="2"
            maxlength="50"
            pattern="[A-Za-zÁÉÍÓÚÜÑáéíóúüñ\s'.-]+"
            title="Solo letras. No se aceptan números."
            value="{{ $oldOrUser('nom_user') }}"
            autocomplete="off"
        >
        <small class="field-help">Solo letras. Máximo 50 caracteres.</small>
        <small class="field-error" data-error-for="nom_user"></small>
    </div>

    <div class="field">
        <label>Apellidos</label>
        <input
            name="apel_user"
            class="js-only-letters"
            required
            minlength="2"
            maxlength="50"
            pattern="[A-Za-zÁÉÍÓÚÜÑáéíóúüñ\s'.-]+"
            title="Solo letras. No se aceptan números."
            value="{{ $oldOrUser('apel_user') }}"
            autocomplete="off"
        >
        <small class="field-help">Solo letras. Máximo 50 caracteres.</small>
        <small class="field-error" data-error-for="apel_user"></small>
    </div>

    <div class="field">
        <label>CI</label>
        <input name="CI_user" required maxlength="8" value="{{ $oldOrUser('CI_user') }}">
        <small class="field-error" data-error-for="CI_user"></small>
    </div>

    <div class="field">
        <label>Fecha de nacimiento</label>
        <input
            type="date"
            name="fec_nac_user"
            class="js-birthdate"
            required
            max="{{ $maxBirthDate }}"
            value="{{ $birthValue }}"
        >
        <small class="field-help">Debe ser mayor de 18 años.</small>
        <small class="field-error" data-error-for="fec_nac_user"></small>
    </div>

    <div class="field">
        <label>Nacionalidad</label>
        <select name="nacionalidad" required>
            <option value="">Seleccione</option>
            @foreach($nationalities as $country)
                <option value="{{ $country }}" @selected($oldOrUser('nacionalidad', 'Bolivia') === $country)>
                    {{ $country }}
                </option>
            @endforeach
        </select>
        <small class="field-error" data-error-for="nacionalidad"></small>
    </div>

    <div class="field">
        <label>Estado civil</label>
        <select name="estado_civil">
            <option value="">Seleccione</option>
            @foreach(['Soltero(a)', 'Casado(a)', 'Divorciado(a)', 'Viudo(a)'] as $state)
                <option value="{{ $state }}" @selected($oldOrUser('estado_civil') === $state)>{{ $state }}</option>
            @endforeach
        </select>
    </div>

    <div class="field">
        <label>Grupo sanguíneo</label>
        <select name="tipo_sangre">
            <option value="">Seleccione</option>
            @foreach(['O+','O-','A+','A-','B+','B-','AB+','AB-'] as $blood)
                <option value="{{ $blood }}" @selected($oldOrUser('tipo_sangre') === $blood)>{{ $blood }}</option>
            @endforeach
        </select>
    </div>

    <div class="field">
        <label>Género</label>
        <select name="gen_user" required>
            <option value="1" @selected((string)$oldOrUser('gen_user', 1) === '1')>Masculino</option>
            <option value="2" @selected((string)$oldOrUser('gen_user') === '2')>Femenino</option>
            <option value="3" @selected((string)$oldOrUser('gen_user') === '3')>Otro</option>
        </select>
    </div>

    <div class="field">
        <label>Rango</label>
        <select name="rango">
            <option value="">Seleccione</option>
            @foreach($ranges as $range)
                <option value="{{ $range }}" @selected($oldOrUser('rango') === $range)>{{ $range }}</option>
            @endforeach
        </select>
        <small class="field-error" data-error-for="rango"></small>
    </div>

    <div class="field">
        <label>Cargo</label>
        <select name="id_cargo" required>
            <option value="">Seleccione</option>
            @foreach($rolesList as $role)
                @continue(!is_object($role))
                <option value="{{ $role->id_cargo }}" @selected((int)$oldOrUser('id_cargo') === (int)$role->id_cargo)>
                    {{ $role->nom_cargo }}
                </option>
            @endforeach
        </select>
        <small class="field-error" data-error-for="id_cargo"></small>
    </div>

    <div class="field">
        <label>Fecha de ingreso</label>
        <input type="date" value="{{ $entryValue }}" disabled>
        <input type="hidden" name="fecha_ingreso" value="{{ $entryValue }}">
        <small class="field-help">Se asigna automáticamente al registrar.</small>
    </div>

    <div class="field">
        <label>Departamento</label>
        <select name="departamento" required>
            <option value="">Seleccione</option>
            @foreach($departments as $department)
                <option value="{{ $department }}" @selected($oldOrUser('departamento') === $department)>
                    {{ $department }}
                </option>
            @endforeach
        </select>
        <small class="field-error" data-error-for="departamento"></small>
    </div>

    <div class="field">
        <label>Estación/Cuartel</label>
        <input name="estacion" maxlength="100" value="{{ $oldOrUser('estacion') }}">
    </div>

    <div class="field">
        <label>Turno de trabajo</label>
        <select name="turno">
            <option value="">Seleccione</option>
            @foreach($shiftsList as $shift)
                @continue(!is_object($shift))
                <option value="{{ $shift->nombre }}" @selected($oldOrUser('turno') === $shift->nombre)>
                    {{ $shift->nombre }} ({{ substr((string)$shift->hora_inicio, 0, 5) }} - {{ substr((string)$shift->hora_fin, 0, 5) }})
                </option>
            @endforeach
        </select>
    </div>

    <div class="field">
        <label>Dirección</label>
        <input name="dir_user" required maxlength="50" value="{{ $oldOrUser('dir_user') }}">
        <small class="field-error" data-error-for="dir_user"></small>
    </div>

    <div class="field">
        <label>Celular</label>
        <input
            name="cel_user"
            class="js-only-digits"
            required
            inputmode="numeric"
            minlength="8"
            maxlength="8"
            pattern="[0-9]{8}"
            title="El celular debe tener exactamente 8 dígitos."
            value="{{ $oldOrUser('cel_user') }}"
            autocomplete="off"
        >
        <small class="field-help">Exactamente 8 dígitos.</small>
        <small class="field-error" data-error-for="cel_user"></small>
    </div>

    <div class="field">
        <label>Teléfono emergencia</label>
        <input
            name="cel_emergencia"
            class="js-only-digits"
            required
            inputmode="numeric"
            minlength="8"
            maxlength="9"
            pattern="[0-9]{8,9}"
            title="El teléfono de emergencia debe tener entre 8 y 9 dígitos."
            value="{{ $oldOrUser('cel_emergencia') }}"
            autocomplete="off"
        >
        <small class="field-help">Entre 8 y 9 dígitos.</small>
        <small class="field-error" data-error-for="cel_emergencia"></small>
    </div>

    <div class="field">
        <label>Correo electrónico</label>
        <input type="email" name="email_user" required maxlength="80" value="{{ $oldOrUser('email_user') }}">
        <small class="field-error" data-error-for="email_user"></small>
    </div>

    @if($isEdit)
        <div class="field">
            <label>Estado</label>
            <select name="status_user" @disabled($isSuper)>
                <option value="1" @selected((int)$oldOrUser('status_user', 1) === 1)>Activo</option>
                @if(!$isSuper)
                    <option value="0" @selected((int)$oldOrUser('status_user') === 0)>Inactivo</option>
                @endif
            </select>
            @if($isSuper)
                <input type="hidden" name="status_user" value="1">
                <small style="color:#fca5a5">Super_ADM no puede ser inactivado.</small>
            @endif
        </div>
    @endif

    <div class="field">
        <label>{{ $isEdit ? 'Nueva contraseña' : 'Contraseña' }}</label>
        <input
            type="password"
            name="password"
            class="js-password"
            id="{{ $isEdit ? 'editPasswordInput' : 'passwordInput' }}"
            @required(!$isEdit)
            autocomplete="new-password"
            placeholder="{{ $isEdit ? 'Dejar vacío para no cambiar' : 'Mín. 10 caracteres, mayúscula, número y símbolo' }}"
            data-required-strong="{{ $isEdit ? '0' : '1' }}"
        >
        <small class="field-error" data-error-for="password"></small>
    </div>

    <div class="field">
        <label>{{ $isEdit ? 'Confirmar nueva contraseña' : 'Confirmar contraseña' }}</label>
        <input
            type="password"
            name="password_confirmation"
            class="js-password-confirm"
            autocomplete="new-password"
            @required(!$isEdit)
        >
        <small class="field-error" data-error-for="password_confirmation"></small>
    </div>
</div>

<div style="margin-top:14px;">
    <div class="progress">
        <span class="password-strength-bar" id="{{ $isEdit ? 'editPasswordStrength' : 'passwordStrength' }}" style="--value:0%"></span>
    </div>
    <div class="card-subtitle password-strength-text" id="{{ $isEdit ? 'editPasswordStrengthText' : 'passwordStrengthText' }}">
        Fuerza de contraseña: {{ $isEdit ? 'sin cambios' : 'sin evaluar' }}
    </div>
</div>

@if(!$isEdit)
    <label style="display:flex;gap:10px;align-items:flex-start;margin-top:18px;color:#cbd5e1;font-size:13px;">
        <input type="checkbox" name="confirmacion_datos" required>
        Confirmo que los datos del funcionario fueron revisados antes del registro.
    </label>
    <small class="field-error" data-error-for="confirmacion_datos"></small>
@endif

@once
@push('head')
<style>
    .field-help {
        color: #94a3b8;
        font-size: 12px;
        line-height: 1.3;
    }

    .field-error {
        display: none;
        color: #fca5a5;
        font-size: 12px;
        font-weight: 700;
        line-height: 1.3;
    }

    .field-error.is-visible {
        display: block;
    }

    .field input.is-invalid,
    .field select.is-invalid,
    .field textarea.is-invalid {
        border-color: rgba(248, 113, 113, .75) !important;
        box-shadow: 0 0 0 3px rgba(248, 113, 113, .12) !important;
    }

    .field input.is-valid,
    .field select.is-valid,
    .field textarea.is-valid {
        border-color: rgba(74, 222, 128, .50) !important;
    }

    .progress {
        width: 100%;
        height: 8px;
        background: rgba(255,255,255,.08);
        border-radius: 999px;
        overflow: hidden;
        border: 1px solid rgba(255,255,255,.08);
    }

    .progress span {
        display: block;
        height: 100%;
        width: var(--value, 0%);
        border-radius: inherit;
        transition: width .18s ease, background .18s ease;
        background: #b83a3a;
    }

    .progress span.is-medium {
        background: #d8a447;
    }

    .progress span.is-strong {
        background: #3f9b69;
    }
</style>
@endpush

@push('scripts')
<script>
(function () {
    const forms = document.querySelectorAll('[data-user-validation-form]');

    if (!forms.length) {
        return;
    }

    const onlyLettersRegex = /^[A-Za-zÁÉÍÓÚÜÑáéíóúüñ\s'.-]+$/;
    const invalidLettersRegex = /[^A-Za-zÁÉÍÓÚÜÑáéíóúüñ\s'.-]/g;
    const digitsRegex = /[^0-9]/g;

    function setFieldMessage(input, message) {
        if (!input || !input.name) return;

        const form = input.closest('form');
        const error = form ? form.querySelector('[data-error-for="' + input.name + '"]') : null;

        if (message) {
            input.classList.add('is-invalid');
            input.classList.remove('is-valid');
            input.setCustomValidity(message);

            if (error) {
                error.textContent = message;
                error.classList.add('is-visible');
            }
        } else {
            input.classList.remove('is-invalid');
            input.classList.add('is-valid');
            input.setCustomValidity('');

            if (error) {
                error.textContent = '';
                error.classList.remove('is-visible');
            }
        }
    }

    function clearFieldMessage(input) {
        if (!input || !input.name) return;

        input.classList.remove('is-invalid');

        if (!input.value) {
            input.classList.remove('is-valid');
        }

        input.setCustomValidity('');

        const form = input.closest('form');
        const error = form ? form.querySelector('[data-error-for="' + input.name + '"]') : null;

        if (error) {
            error.textContent = '';
            error.classList.remove('is-visible');
        }
    }

    function validateLetters(input) {
        const value = input.value.trim();

        if (!value) {
            setFieldMessage(input, 'Este campo es obligatorio.');
            return false;
        }

        if (value.length < 2) {
            setFieldMessage(input, 'Debe tener al menos 2 caracteres.');
            return false;
        }

        if (value.length > 50) {
            setFieldMessage(input, 'No puede tener más de 50 caracteres.');
            return false;
        }

        if (!onlyLettersRegex.test(value)) {
            setFieldMessage(input, 'Solo se permiten letras. No se aceptan números.');
            return false;
        }

        setFieldMessage(input, '');
        return true;
    }

    function validateBirthDate(input) {
        if (!input.value) {
            setFieldMessage(input, 'La fecha de nacimiento es obligatoria.');
            return false;
        }

        const selected = new Date(input.value + 'T00:00:00');
        const today = new Date();
        const eighteen = new Date(today.getFullYear() - 18, today.getMonth(), today.getDate());

        if (selected > eighteen) {
            setFieldMessage(input, 'El funcionario debe tener al menos 18 años.');
            return false;
        }

        setFieldMessage(input, '');
        return true;
    }

    function validateExactPhone(input) {
        const value = input.value.trim();

        if (input.name === 'cel_user') {
            if (!/^[0-9]{8}$/.test(value)) {
                setFieldMessage(input, 'El celular debe tener exactamente 8 dígitos.');
                return false;
            }
        }

        if (input.name === 'cel_emergencia') {
            if (!/^[0-9]{8,9}$/.test(value)) {
                setFieldMessage(input, 'El teléfono de emergencia debe tener entre 8 y 9 dígitos.');
                return false;
            }
        }

        setFieldMessage(input, '');
        return true;
    }

    function scorePassword(value) {
        let score = 0;

        if (value.length >= 10) score++;
        if (/[A-Z]/.test(value) && /[a-z]/.test(value)) score++;
        if (/[0-9]/.test(value)) score++;
        if (/[^A-Za-z0-9]/.test(value)) score++;

        return score;
    }

    function validatePassword(input) {
        const form = input.closest('form');
        const confirm = form ? form.querySelector('.js-password-confirm') : null;
        const bar = form ? form.querySelector('.password-strength-bar') : null;
        const text = form ? form.querySelector('.password-strength-text') : null;
        const requiredStrong = input.dataset.requiredStrong === '1';
        const value = input.value;
        const score = scorePassword(value);
        const pct = Math.min(100, score * 25);

        if (bar) {
            bar.style.setProperty('--value', pct + '%');
            bar.classList.remove('is-medium', 'is-strong');

            if (score === 3) {
                bar.classList.add('is-medium');
            }

            if (score >= 4) {
                bar.classList.add('is-strong');
            }
        }

        if (!value && !requiredStrong) {
            if (text) text.textContent = 'Fuerza de contraseña: sin cambios';
            setFieldMessage(input, '');
            if (confirm) setFieldMessage(confirm, '');
            return true;
        }

        if (!value && requiredStrong) {
            if (text) text.textContent = 'Fuerza de contraseña: sin evaluar';
            setFieldMessage(input, 'La contraseña es obligatoria.');
            return false;
        }

        if (score < 3) {
            if (text) text.textContent = 'Fuerza de contraseña: débil';
            setFieldMessage(input, 'Contraseña débil. Use mínimo 10 caracteres, mayúscula, minúscula, número y símbolo.');
            return false;
        }

        if (score === 3) {
            if (text) text.textContent = 'Fuerza de contraseña: media';
            setFieldMessage(input, 'La contraseña aún no es suficientemente fuerte.');
            return false;
        }

        if (text) text.textContent = 'Fuerza de contraseña: fuerte';
        setFieldMessage(input, '');

        if (confirm && value !== confirm.value) {
            if (confirm.value || requiredStrong) {
                setFieldMessage(confirm, 'La confirmación de contraseña no coincide.');
                return false;
            }
        } else if (confirm) {
            setFieldMessage(confirm, '');
        }

        return true;
    }

    function validateRequiredSelect(input) {
        if (input.required && !input.value) {
            setFieldMessage(input, 'Seleccione una opción.');
            return false;
        }

        setFieldMessage(input, '');
        return true;
    }

    forms.forEach(function (formWrapper) {
        const form = formWrapper.closest('form');

        if (!form) {
            return;
        }

        form.querySelectorAll('.js-only-letters').forEach(function (input) {
            input.addEventListener('beforeinput', function (event) {
                if (event.data && invalidLettersRegex.test(event.data)) {
                    event.preventDefault();
                    setFieldMessage(input, 'Solo se permiten letras. No se aceptan números.');
                    invalidLettersRegex.lastIndex = 0;
                }
            });

            input.addEventListener('input', function () {
                const original = input.value;
                const cleaned = original.replace(invalidLettersRegex, '');

                if (original !== cleaned) {
                    input.value = cleaned;
                    setFieldMessage(input, 'Se eliminaron caracteres inválidos. Solo se permiten letras.');
                } else {
                    validateLetters(input);
                }
            });

            input.addEventListener('blur', function () {
                validateLetters(input);
            });
        });

        form.querySelectorAll('.js-only-digits').forEach(function (input) {
            input.addEventListener('beforeinput', function (event) {
                if (event.data && /[^0-9]/.test(event.data)) {
                    event.preventDefault();
                    setFieldMessage(input, 'Solo se permiten números.');
                }
            });

            input.addEventListener('input', function () {
                const original = input.value;
                const cleaned = original.replace(digitsRegex, '');

                if (original !== cleaned) {
                    input.value = cleaned;
                    setFieldMessage(input, 'Solo se permiten números.');
                } else {
                    validateExactPhone(input);
                }
            });

            input.addEventListener('blur', function () {
                validateExactPhone(input);
            });
        });

        form.querySelectorAll('.js-birthdate').forEach(function (input) {
            input.addEventListener('change', function () {
                validateBirthDate(input);
            });

            input.addEventListener('blur', function () {
                validateBirthDate(input);
            });
        });

        form.querySelectorAll('select[required]').forEach(function (input) {
            input.addEventListener('change', function () {
                validateRequiredSelect(input);
            });
        });

        form.querySelectorAll('.js-password').forEach(function (input) {
            input.addEventListener('input', function () {
                validatePassword(input);
            });
        });

        form.querySelectorAll('.js-password-confirm').forEach(function (input) {
            input.addEventListener('input', function () {
                const password = form.querySelector('.js-password');
                if (password) {
                    validatePassword(password);
                }
            });
        });

        form.addEventListener('submit', function (event) {
            let valid = true;

            form.querySelectorAll('.js-only-letters').forEach(function (input) {
                valid = validateLetters(input) && valid;
            });

            form.querySelectorAll('.js-birthdate').forEach(function (input) {
                valid = validateBirthDate(input) && valid;
            });

            form.querySelectorAll('.js-only-digits').forEach(function (input) {
                valid = validateExactPhone(input) && valid;
            });

            form.querySelectorAll('select[required]').forEach(function (input) {
                valid = validateRequiredSelect(input) && valid;
            });

            form.querySelectorAll('.js-password').forEach(function (input) {
                valid = validatePassword(input) && valid;
            });

            if (!valid) {
                event.preventDefault();

                const firstInvalid = form.querySelector('.is-invalid');

                if (firstInvalid) {
                    firstInvalid.scrollIntoView({ behavior: 'smooth', block: 'center' });
                    firstInvalid.focus({ preventScroll: true });
                    firstInvalid.reportValidity();
                }
            }
        });
    });
})();
</script>
@endpush
@endonce
