@extends('theme::layouts.account')

@section('account')
    <div class="max-w-2xl">
        <h1 class="sf-page-title">Profile</h1>
        <p class="mt-2 text-sm text-sf-muted">Update your contact details. Changing email may require re-verification.</p>

        <form method="post" action="{{ route('customer.profile.update') }}" class="sf-card mt-6 space-y-4 p-6">
            @csrf
            @method('PATCH')
            <div>
                <label class="sf-label" for="name">Name</label>
                <input id="name" type="text" name="name" value="{{ old('name', $customer->name ?? '') }}" required class="sf-input">
            </div>
            <div>
                <label class="sf-label" for="email">Email</label>
                <input id="email" type="email" name="email" value="{{ old('email', $customer->email ?? '') }}" required class="sf-input">
            </div>
            <div>
                <label class="sf-label" for="phone">Phone</label>
                <input id="phone" type="text" name="phone" value="{{ old('phone', $customer->phone ?? '') }}" class="sf-input">
            </div>
            <x-theme::button type="submit">Save profile</x-theme::button>
        </form>

        <form method="post" action="{{ route('customer.profile.password') }}" class="sf-card mt-6 space-y-4 p-6">
            @csrf
            @method('PUT')
            <h2 class="text-lg font-semibold">Update password</h2>
            <div>
                <label class="sf-label" for="current_password">Current password</label>
                <input id="current_password" type="password" name="current_password" required class="sf-input">
            </div>
            <div>
                <label class="sf-label" for="password">New password</label>
                <input id="password" type="password" name="password" required class="sf-input">
            </div>
            <div>
                <label class="sf-label" for="password_confirmation">Confirm password</label>
                <input id="password_confirmation" type="password" name="password_confirmation" required class="sf-input">
            </div>
            <x-theme::button type="submit" variant="secondary">Change password</x-theme::button>
        </form>

        <form method="post" action="{{ route('customer.profile.destroy') }}" class="sf-card mt-6 space-y-4 border-sf-danger/40 p-6" onsubmit="return confirm('Delete your account permanently? Orders remain for store records but personal data is anonymized.');">
            @csrf
            @method('DELETE')
            <h2 class="text-lg font-semibold text-sf-danger">Delete account</h2>
            <p class="text-sm text-sf-muted">We anonymize your personal data and deactivate the account. This cannot be undone.</p>
            <div>
                <label class="sf-label" for="delete_password">Confirm with password</label>
                <input id="delete_password" type="password" name="password" required class="sf-input">
            </div>
            <button type="submit" class="inline-flex min-h-11 cursor-pointer items-center rounded-sf bg-red-700 px-5 py-2.5 text-sm font-semibold text-white transition hover:bg-red-800">Delete my account</button>
        </form>
    </div>
@endsection
