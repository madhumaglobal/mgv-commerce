<x-admin.card title="Contact & address" description="How customers reach your business.">
    <form method="post" action="{{ route('admin.store.settings.update', 'contact') }}" data-loading>
        @csrf @method('PUT')
        <x-admin.input label="Contact email" name="contact_email" type="email" :value="old('contact_email', $data['contact_email'])" required />
        <x-admin.input label="Contact phone" name="contact_phone" :value="old('contact_phone', $data['contact_phone'])" />
        <x-admin.input label="Address line 1" name="address_line1" :value="old('address_line1', $data['address_line1'])" />
        <x-admin.input label="Address line 2" name="address_line2" :value="old('address_line2', $data['address_line2'])" />
        <div class="grid gap-4 sm:grid-cols-2">
            <x-admin.input label="City" name="city" :value="old('city', $data['city'])" />
            <x-admin.input label="State / province" name="state" :value="old('state', $data['state'])" />
        </div>
        <div class="grid gap-4 sm:grid-cols-2">
            <x-admin.input label="Postal code" name="postal_code" :value="old('postal_code', $data['postal_code'])" />
            <x-admin.input label="Country (ISO)" name="country" :value="old('country', $data['country'])" required maxlength="2" />
        </div>
        <x-admin.button type="submit">Save contact settings</x-admin.button>
    </form>
</x-admin.card>