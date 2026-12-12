<section>
    <header>
        <h2 class="text-lg font-medium text-gray-900">
            {{ __('Update Password') }}
        </h2>

        <p class="mt-1 text-sm text-gray-600">
            {{ __('Ensure your account is using a long, random password to stay secure. Changing it signs you out everywhere else.') }}
        </p>
    </header>

    <form method="post" action="{{ route('password.update') }}" class="mt-6 space-y-6">
        @csrf
        @method('put')

        {{-- The errors of this form are in their own bag (UpdatePasswordRequest) --}}
        <div class="mb-2">
            <label for="current_password">{{__('Current Password')}}</label>
            <input class="mt-1 form-control @error('current_password', 'updatePassword') is-invalid @enderror" type="password" name="current_password" id="current_password" autocomplete="current-password">
            @error('current_password', 'updatePassword')
            <span class="invalid-feedback mt-2" role="alert">
                <strong>{{ $message }}</strong>
            </span>
            @enderror
        </div>

        <div class="mb-2">
            <label for="password">{{__('New Password')}}</label>
            <input class="mt-1 form-control @error('password', 'updatePassword') is-invalid @enderror" type="password" name="password" id="password" autocomplete="new-password">
            @error('password', 'updatePassword')
            <span class="invalid-feedback mt-2" role="alert">
                <strong>{{ $message }}</strong>
            </span>
            @enderror
        </div>

        <div class="mb-2">

            <label for="password_confirmation">{{__('Confirm Password')}}</label>
            <input class="mt-2 form-control" type="password" name="password_confirmation" id="password_confirmation" autocomplete="new-password">
        </div>

        <div class="d-flex align-items-center gap-4">
            <button type="submit" class="btn btn-primary">{{ __('Save') }}</button>

            @if (session('status') === 'password-updated')
            <p class="fs-5 text-success mb-0" role="status">{{ __('Password changed.') }}</p>
            @endif
        </div>
    </form>
</section>
