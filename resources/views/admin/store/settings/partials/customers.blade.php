<x-admin.card title="Customer account settings">
    <form method="post" action="{{ route('admin.store.settings.update', 'customers') }}" data-loading>
        @csrf @method('PUT')
        @php $customers = $data['customers']; @endphp
        <label class="mb-3 flex items-start gap-2 text-sm">
            <input type="checkbox" name="login_enabled" value="1" class="mt-1" @checked($errors->any() ? old('login_enabled') : ($customers['login_enabled'] ?? true))>
            <span>
                Allow customer login on the website
                <span class="block text-mgv-muted">Turn this off to hide the Account button and the sign-in and registration pages. Shoppers then check out as guests. Customer records stay available in the admin panel.</span>
            </span>
        </label>
        <label class="mb-3 flex items-start gap-2 text-sm">
            <input type="checkbox" name="registration_enabled" value="1" class="mt-1" @checked($errors->any() ? old('registration_enabled') : $customers['registration_enabled'])>
            <span>
                Allow customer registration
                <span class="block text-mgv-muted">Lets visitors create their own account on the website. Registration is also off whenever customer login is off.</span>
            </span>
        </label>
        <label class="mb-3 flex items-center gap-2 text-sm"><input type="checkbox" name="require_email_verification" value="1" @checked(old('require_email_verification', $customers['require_email_verification']))> Require email verification</label>
        <label class="mb-3 flex items-center gap-2 text-sm"><input type="checkbox" name="allow_guest_accounts" value="1" @checked(old('allow_guest_accounts', $customers['allow_guest_accounts']))> Allow guest accounts / checkout identity</label>
        <x-admin.button type="submit">Save customer settings</x-admin.button>
    </form>
</x-admin.card>