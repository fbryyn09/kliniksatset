@php($ketentuanVersi = config('ketentuan.versi'))

<div class="mb-3">
    <div class="form-check">
        <input type="checkbox"
               name="setuju_ketentuan"
               id="setuju_ketentuan"
               value="1"
               class="form-check-input @error('setuju_ketentuan') is-invalid @enderror @error('versi_ketentuan') is-invalid @enderror"
               @checked(old('setuju_ketentuan'))>

        <label class="form-check-label" for="setuju_ketentuan">
            Saya telah membaca dan menyetujui
            <a href="{{ route('ketentuan.show') }}" target="_blank" rel="noopener">Syarat &amp; Ketentuan</a>
            yang berlaku.
        </label>

        @error('setuju_ketentuan')
            <div class="invalid-feedback d-block">{{ $message }}</div>
        @enderror
        @error('versi_ketentuan')
            <div class="invalid-feedback d-block">{{ $message }}</div>
        @enderror
    </div>

    <input type="hidden" name="versi_ketentuan" value="{{ $ketentuanVersi }}">
</div>
