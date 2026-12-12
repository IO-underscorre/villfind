<section>
    <header>
        <h2 class="text-secondary">
            {{ __('Profile Information') }}
        </h2>

        <p class="mt-1 text-muted">
            {{ __('The address you sign in with. A new one starts working once you open the link we send to it.') }}
        </p>
    </header>

    <form id="send-verification" method="post" action="{{ route('verification.send') }}">
        @csrf
    </form>

    <form id="cancel-email-change" method="post" action="{{ route('profile.email.cancel') }}">
        @csrf
        @method('delete')
    </form>

    @if ($user->pending_email)
        <div class="alert alert-info mt-3" role="status">
            {{ __('Waiting for confirmation:') }} <strong>{{ $user->pending_email }}</strong>.
            {{ __('Open the link we sent there to start using it.') }}
            <button form="cancel-email-change" class="btn btn-link p-0 align-baseline">{{ __('Cancel the change') }}</button>
        </div>
    @endif

    @if (session('status') === 'email-change-requested')
        <p class="mt-2 text-success">{{ __('Check the inbox of your new address: the change is made when you open the link.') }}</p>
    @elseif (session('status') === 'email-change-cancelled')
        <p class="mt-2 text-success">{{ __('The change was cancelled. You keep signing in with your current address.') }}</p>
    @endif

    <form method="post" action="{{ route('profile.update') }}" class="mt-6 space-y-6">
        @csrf
        @method('patch')

        <div class="mb-2">
            <label for="email">
                {{ __('Email') }}
            </label>

            <input id="email" name="email" type="email" class="form-control"
                value="{{ old('email', $user->email) }}" required autocomplete="email" />

            @error('email')
                <span class="alert alert-danger mt-2" role="alert">
                    <strong>{{ $message }}</strong>
                </span>
            @enderror

            @if ($user instanceof \Illuminate\Contracts\Auth\MustVerifyEmail && !$user->hasVerifiedEmail())
                <div>
                    <p class="text-sm mt-2 text-muted">
                        {{ __('Your email address is unverified.') }}

                        <button form="send-verification" class="btn btn-outline-dark">
                            {{ __('Click here to re-send the verification email.') }}
                        </button>
                    </p>

                    @if (session('status') === 'verification-link-sent')
                        <p class="mt-2 text-success">
                            {{ __('A new verification link has been sent to your email address.') }}
                        </p>
                    @endif
                </div>
            @endif
        </div>

        <div class="mb-2">
            <label for="email_current_password">{{ __('Current Password') }}</label>
            <input id="email_current_password" name="current_password" type="password" class="form-control"
                required autocomplete="current-password" />

            @error('current_password')
                <span class="alert alert-danger mt-2" role="alert">
                    <strong>{{ $message }}</strong>
                </span>
            @enderror
        </div>

        <div class="d-flex align-items-center gap-4">
            <button class="btn btn-primary" type="submit">{{ __('Change email') }}</button>
        </div>
    </form>
</section>
