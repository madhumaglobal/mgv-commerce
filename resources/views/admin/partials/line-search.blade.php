<div class="relative mb-4">
    <label class="admin-label" for="line-search">Add a product</label>
    <input
        id="line-search"
        type="text"
        class="admin-input"
        placeholder="Search by name or SKU, or scan a barcode"
        autocomplete="off"
        spellcheck="false"
        role="combobox"
        aria-autocomplete="list"
        aria-expanded="false"
        aria-controls="line-results"
        data-line-search
        @if ($autofocus ?? true) autofocus @endif
    >
    <ul id="line-results" role="listbox" aria-label="Matching products" class="absolute z-20 mt-1 hidden max-h-80 w-full overflow-y-auto rounded-xl border border-mgv-line bg-white p-2 shadow-lg" data-line-results></ul>
</div>
