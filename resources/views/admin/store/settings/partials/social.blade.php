<x-admin.card title="Social media links">
    <form method="post" action="{{ route('admin.store.settings.update', 'social') }}" data-loading>
        @csrf @method('PUT')
        @php $social = $data['social']; @endphp
        <x-admin.input label="Facebook URL" name="facebook" type="url" :value="old('facebook', $social['facebook'])" />
        <x-admin.input label="Instagram URL" name="instagram" type="url" :value="old('instagram', $social['instagram'])" />
        <x-admin.input label="X / Twitter URL" name="twitter" type="url" :value="old('twitter', $social['twitter'])" />
        <x-admin.input label="YouTube URL" name="youtube" type="url" :value="old('youtube', $social['youtube'])" />
        <x-admin.input label="LinkedIn URL" name="linkedin" type="url" :value="old('linkedin', $social['linkedin'])" />
        <x-admin.button type="submit">Save social links</x-admin.button>
    </form>
</x-admin.card>