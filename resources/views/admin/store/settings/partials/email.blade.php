<x-admin.card title="Email configuration" description="SMTP credentials are encrypted at rest. Passwords are never shown after saving.">
    <form method="post" action="{{ route('admin.store.settings.update', 'email') }}" data-loading>
        @csrf @method('PUT')
        @php $email = $data['email']; @endphp
        <x-admin.input label="From name" name="mail_from_name" :value="old('mail_from_name', $email['mail_from_name'] ?? '')" />
        <x-admin.input label="From address" name="mail_from_address" type="email" :value="old('mail_from_address', $email['mail_from_address'] ?? '')" />
        <x-admin.input label="SMTP host" name="mail_host" :value="old('mail_host', $email['mail_host'] ?? '')" />
        <x-admin.input label="SMTP port" name="mail_port" type="number" :value="old('mail_port', $email['mail_port'] ?? 587)" />
        <x-admin.input label="SMTP username" name="mail_username" :value="old('mail_username', $email['mail_username'] ?? '')" autocomplete="off" />
        <x-admin.input label="SMTP password" name="mail_password" type="password" value="" autocomplete="new-password" placeholder="{{ !empty($email['mail_password_set']) ? '•••••••• (leave blank to keep)' : '' }}" />
        <div class="mb-4">
            <label class="admin-label" for="mail_encryption">Encryption</label>
            <select id="mail_encryption" name="mail_encryption" class="admin-input">
                @foreach (['tls','ssl','none'] as $enc)
                    <option value="{{ $enc }}" @selected(old('mail_encryption', $email['mail_encryption'] ?? 'tls') === $enc)>{{ strtoupper($enc) }}</option>
                @endforeach
            </select>
        </div>
        <x-admin.button type="submit">Save email settings</x-admin.button>
    </form>
</x-admin.card>