{{-- Form buat & edit (dibuat dari meta.json). $inv = null saat buat. Preview langsung: POST /preview/{template} -> iframe. --}}
@php
    $opt = \App\Support\Templates::cleanOptions($inv?->options, $meta);
    $hasOld = session()->hasOldInput();
    $accentDefault = $hasOld ? (bool) old('accent_default') : $opt['accent'] === '';
    $input = 'mt-1 w-full rounded-lg border border-stone-300 p-2.5 font-normal';
    $kb = fn ($n) => $n / 1024 . ' MB';
    $paket = ($inv?->user ?? auth()->user())->paket();
    $maxG = min(config('undangan.max_gallery'), $paket['maks_galeri']);
@endphp

@if ($errors->any())
    <div class="mb-4 rounded-lg bg-red-100 px-4 py-2.5 text-red-800">
        @foreach ($errors->all() as $msg)<p>{{ $msg }}</p>@endforeach
    </div>
@endif

<div class="lg:grid lg:grid-cols-[1fr_380px] lg:gap-8">
<form id="f" method="post" action="{{ $action }}" enctype="multipart/form-data" class="min-w-0 space-y-4">
    @csrf
    @if ($inv) @method('PUT') @endif
    <input type="hidden" name="template" value="{{ $tid }}">

    @if ($inv)
        <p class="font-semibold">Alamat link: <span class="font-normal text-stone-600">{{ request()->getHost() }}/{{ $inv->slug }} (tidak bisa diubah)</span></p>
    @else
        <label class="block font-semibold">Alamat link
            <input name="slug" required value="{{ old('slug') }}" placeholder="budi-sari" class="{{ $input }}">
            <small class="font-normal text-stone-500">Hasil: {{ request()->getHost() }}/<b>alamat-ini</b></small>
        </label>
    @endif

    @foreach ($meta['fields'] as $f)
        @php $k = $f['key']; $val = old($k, $inv->data[$k] ?? ''); @endphp
        <div>
            <label class="block font-semibold" for="f-{{ $k }}">{{ $f['label'] }}</label>
            @if (in_array($f['type'], ['textarea', 'list']))
                <textarea id="f-{{ $k }}" name="{{ $k }}" rows="3" class="{{ $input }}">{{ $val }}</textarea>
                @if ($f['type'] === 'list')
                    <small class="text-stone-500">Satu link gambar per baris (https://...), maksimal {{ $maxG }} (paket {{ $paket['label'] }}). Hapus baris untuk membuang foto.</small>
                    <input type="file" name="{{ $k }}_files[]" data-key="{{ $k }}" multiple accept="image/jpeg,image/png,image/webp" class="mt-2 block w-full text-sm">
                    <small class="text-stone-500">Atau unggah foto (JPG/PNG/WEBP, maks. {{ $kb(config('undangan.max_image_kb')) }} per foto).</small>
                @endif
            @elseif (in_array($f['type'], ['image', 'audio']))
                @php $audio = $f['type'] === 'audio'; $kunci = $audio && !$paket['musik']; @endphp
                @if ($kunci)<p class="mt-1 text-sm text-stone-500">Musik latar hanya untuk paket Premium. <a class="text-amber-800 underline" href="{{ route('paket') }}" target="_blank">Lihat paket</a></p>@endif
                <input id="f-{{ $k }}" type="text" name="{{ $k }}" value="{{ $val }}" placeholder="Tempel link https://... (opsional)" @disabled($kunci) class="{{ $input }}">
                <input type="file" name="{{ $k }}_file" data-key="{{ $k }}" @disabled($kunci) accept="{{ $audio ? 'audio/mpeg' : 'image/jpeg,image/png,image/webp' }}" class="mt-2 block w-full text-sm">
                <small class="text-stone-500">Atau unggah {{ $audio ? 'MP3, maks. ' . $kb(config('undangan.max_audio_kb')) : 'JPG/PNG/WEBP, maks. ' . $kb(config('undangan.max_image_kb')) }}. File baru menggantikan link di atas.</small>
            @else
                <input id="f-{{ $k }}" type="{{ ['date' => 'date', 'time' => 'time', 'url' => 'url'][$f['type']] ?? 'text' }}" name="{{ $k }}" value="{{ $val }}" class="{{ $input }}">
            @endif
        </div>
    @endforeach

    <fieldset class="space-y-3 rounded-lg border border-stone-300 bg-white p-4">
        <legend class="px-1 font-semibold">Tampilan</legend>
        <div>
            <label class="block font-semibold" for="opt_accent">Warna aksen</label>
            <div class="mt-1 flex items-center gap-3">
                <input id="opt_accent" type="color" name="opt_accent" value="{{ old('opt_accent', $opt['accent'] ?: '#b07a5b') }}"
                       oninput="this.form.accent_default.checked = false" class="h-10 w-16 cursor-pointer rounded border border-stone-300">
                <label class="text-sm"><input type="checkbox" name="accent_default" value="1" @checked($accentDefault)> Pakai warna bawaan template</label>
            </div>
        </div>
        <div>
            <label class="block font-semibold" for="opt_font">Font</label>
            <select id="opt_font" name="opt_font" class="{{ $input }}">
                <option value="">Bawaan template</option>
                @foreach (config('undangan.fonts') as $fk => $fv)
                    <option value="{{ $fk }}" @selected(old('opt_font', $opt['font']) === $fk)>{{ $fv[0] }}</option>
                @endforeach
            </select>
        </div>
        @if (!empty($meta['sections']))
            <div>
                <p class="font-semibold">Bagian yang ditampilkan</p>
                @foreach ($meta['sections'] as $sk => $sl)
                    <label class="mr-4 inline-block text-sm">
                        <input type="hidden" name="sections[{{ $sk }}]" value="0">
                        <input type="checkbox" name="sections[{{ $sk }}]" value="1" @checked($hasOld ? old("sections.$sk") === '1' : !in_array($sk, $opt['off']))> {{ $sl }}
                    </label>
                @endforeach
            </div>
        @endif
    </fieldset>

    <button class="rounded-lg bg-amber-800 px-6 py-3 text-white hover:bg-amber-900">{{ $submit }}</button>
</form>

<aside id="pv" class="fixed inset-0 z-50 hidden flex-col bg-stone-100 lg:sticky lg:top-4 lg:z-auto lg:flex lg:h-[calc(100vh-2rem)] lg:self-start lg:overflow-hidden lg:rounded-xl lg:border lg:border-stone-300">
    <div class="flex items-center justify-between bg-white px-3 py-2 text-sm">
        <b>Pratinjau</b>
        <button type="button" id="pv-close" class="rounded border border-stone-300 px-3 py-1 lg:hidden">Tutup</button>
    </div>
    <iframe id="pv-frame" title="Pratinjau undangan" sandbox="allow-scripts" class="w-full flex-1 border-0 bg-white"></iframe>
    <p class="bg-white px-3 py-1.5 text-xs text-stone-500">Foto/musik yang baru dipilih tampil sebagai contoh sampai disimpan.</p>
</aside>
</div>
<button type="button" id="pv-open" class="fixed bottom-4 right-4 z-40 rounded-full bg-stone-800 px-5 py-3 text-white shadow-lg lg:hidden">Pratinjau</button>

<script>
(() => {
  const form = document.getElementById('f'), pv = document.getElementById('pv'), frame = document.getElementById('pv-frame');
  const url = @json(route('preview.live', $tid));
  let timer, seq = 0;
  // ponytail: tiap update memuat ulang iframe (cover muncul lagi); cukup untuk pratinjau sederhana
  const refresh = () => {
    const fd = new FormData(form), n = ++seq;
    ['_method', 'slug'].forEach(k => fd.delete(k));
    form.querySelectorAll('input[type=file]').forEach(i => { fd.delete(i.name); if (i.files.length) fd.append('_pending[]', i.dataset.key); });
    fetch(url, { method: 'POST', body: fd, headers: { 'X-Requested-With': 'XMLHttpRequest' } })
      .then(r => r.ok ? r.text() : Promise.reject())
      .then(h => { if (n === seq) frame.srcdoc = h; })
      .catch(() => {});
  };
  form.addEventListener('input', () => { clearTimeout(timer); timer = setTimeout(refresh, 700); });
  const show = on => { pv.classList.toggle('hidden', !on); pv.classList.toggle('flex', on); };
  document.getElementById('pv-open').onclick = () => show(true);
  document.getElementById('pv-close').onclick = () => show(false);
  refresh();
})();
</script>
