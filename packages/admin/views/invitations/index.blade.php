@layout('admin::layout')
@section('content')
<header class="mb-7 flex flex-col items-start gap-4 sm:flex-row sm:items-center sm:justify-between">
    <div>
        <h1 class="font-display text-4xl leading-tight text-forest sm:text-5xl">Kirim undangan</h1>
        <p class="mt-2 max-w-2xl text-sm leading-6 text-ink/75">Unggah daftar tamu dari Excel, kirim undangan lewat WhatsApp, lalu catat status pengirimannya di sini.</p>
    </div>
    <a class="inline-flex min-h-11 shrink-0 items-center rounded-lg border border-forest/15 bg-white px-4 py-2 text-sm font-semibold text-forest transition hover:border-gold focus:outline-none focus:ring-2 focus:ring-gold focus:ring-offset-2" href="{{ asset('templates/daftar-tamu.xlsx') }}" download>Unduh template Excel</a>
</header>

@include('admin::partials.alerts')
@if ($error)
    <p class="my-6 rounded-r-lg border-l-4 border-clay bg-white px-5 py-4 text-sm text-clay-strong shadow-sm" role="alert">{{ $error }}</p>
@endif

@if ($wedding)
    <form class="rounded-xl border border-forest/10 bg-white p-4 shadow-sm sm:p-5" method="post" action="{{ url('admin/invitations') }}" enctype="multipart/form-data">
        {!! csrf_field() !!}
        <label for="guest-list" class="mb-1.5 block text-sm font-semibold text-forest">Daftar tamu Excel</label>
        <p id="guest-list-help" class="mb-3 max-w-2xl text-sm leading-6 text-ink/75">Gunakan kolom <strong>Nama</strong> dan <strong>No WA</strong> di lembar pertama. Format .xlsx, maksimal 2 MB dan 2.000 tamu. Unggah ulang nama dan nomor yang sama untuk mempertahankan statusnya.</p>
        <div class="grid gap-3 sm:grid-cols-2 sm:items-center">
            <input id="guest-list" name="guest_list" class="block min-h-11 w-full rounded-lg border border-forest/15 bg-cream/50 p-2 text-sm text-ink file:mr-3 file:rounded-lg file:border-0 file:bg-forest file:px-3 file:py-2 file:text-xs file:font-semibold file:text-white focus:outline-none focus:ring-2 focus:ring-gold" type="file" accept=".xlsx" aria-describedby="guest-list-help" required>
            <div><button type="submit" class="min-h-11 rounded-lg bg-forest px-5 text-sm font-semibold text-white transition hover:bg-clay-strong focus:outline-none focus:ring-2 focus:ring-gold focus:ring-offset-2">Unggah daftar tamu</button></div>
        </div>
    </form>
@elseif (! $error)
    <p class="rounded-xl border border-forest/10 bg-white px-5 py-4 text-sm text-ink">Belum ada undangan aktif.</p>
@endif

@if (count($issues))
    <details class="mt-6 rounded-xl border border-forest/10 bg-white p-4 shadow-sm sm:p-5" {{ ! count($guests) ? 'open' : '' }}>
        <summary class="cursor-pointer rounded text-sm font-semibold text-clay-strong focus:outline-none focus:ring-2 focus:ring-gold">{{ count($issues) }} baris dilewati</summary>
        <ul class="mt-3 list-disc space-y-1 pl-5 text-sm leading-6 text-ink/75">
            @foreach ($issues as $row => $issue)
                <li>Baris {{ $row }}. {{ $issue }}</li>
            @endforeach
        </ul>
    </details>
@endif

@if ($counts['all'])
    <section class="mt-7" aria-labelledby="recipient-title">
        <h2 id="recipient-title" class="font-display text-2xl text-forest">Daftar penerima</h2>
        <p class="mt-1 text-sm leading-6 text-ink/75">Setelah mengirim pesan di WhatsApp, kembali ke halaman ini dan klik <strong>Tandai terkirim</strong>.</p>
        <nav class="mt-4 flex flex-wrap gap-2" aria-label="Filter status pengiriman">
            @foreach (['all' => 'Semua', 'pending' => 'Belum terkirim', 'sent' => 'Terkirim'] as $value => $label)
                <a class="inline-flex min-h-11 items-center rounded-lg border border-forest/15 px-4 py-2 text-sm font-semibold focus:outline-none focus:ring-2 focus:ring-gold focus:ring-offset-2 {{ $filter === $value ? 'bg-forest text-white' : 'bg-white text-forest hover:border-gold' }}" href="{{ url('admin/invitations?filter='.$value) }}" aria-current="{{ $filter === $value ? 'page' : 'false' }}">{{ $label }} ({{ $counts[$value] }})</a>
            @endforeach
        </nav>

        @if (count($guests))
            <ul class="mt-4 divide-y divide-forest/10 rounded-xl border border-forest/10 bg-white shadow-sm">
                @foreach ($guests as $guest)
                    <li class="flex flex-col items-start gap-3 px-4 py-4 sm:flex-row sm:items-center sm:justify-between sm:px-5">
                        <div class="min-w-0">
                            <p class="break-words font-semibold text-forest">{{ $guest->name }}</p>
                            <p class="mt-1 text-sm text-ink/75">+{{ $guest->phone }}</p>
                            <p class="mt-1 text-xs font-semibold {{ $guest->is_sent ? 'text-forest' : 'text-clay-strong' }}">{{ $guest->is_sent ? 'Terkirim' : 'Belum terkirim' }}</p>
                        </div>
                        <div class="flex shrink-0 flex-wrap items-center gap-2">
                            <a class="inline-flex min-h-11 items-center rounded-lg bg-forest px-4 py-2 text-sm font-semibold text-white transition hover:bg-clay-strong focus:outline-none focus:ring-2 focus:ring-gold focus:ring-offset-2" href="{{ $guest->whatsapp_url }}" target="_blank" rel="noopener noreferrer" aria-label="Kirim WhatsApp ke {{ $guest->name }} di nomor +{{ $guest->phone }} (membuka tab baru)">Kirim WhatsApp <span class="ml-2" aria-hidden="true">↗</span></a>
                            <form method="post" action="{{ url('admin/invitations/'.$guest->id.'/status?filter='.$filter.'&page='.$page) }}">
                                {!! csrf_field() !!}
                                <input type="hidden" name="status" value="{{ $guest->is_sent ? 'pending' : 'sent' }}">
                                <button class="min-h-11 rounded-lg border border-forest/15 px-4 py-2 text-sm font-semibold text-forest transition hover:border-gold focus:outline-none focus:ring-2 focus:ring-gold focus:ring-offset-2" type="submit">{{ $guest->is_sent ? 'Batalkan tanda' : 'Tandai terkirim' }}<span class="sr-only"> untuk {{ $guest->name }}</span></button>
                            </form>
                        </div>
                    </li>
                @endforeach
            </ul>
        @else
            <p class="mt-4 rounded-xl border border-forest/10 bg-white px-5 py-4 text-sm text-ink">Belum ada penerima dengan status ini.</p>
        @endif

        @if ($last_page > 1)
            <nav class="mt-4 flex flex-col gap-3 rounded-xl border border-forest/10 bg-white px-4 py-3 text-sm sm:flex-row sm:items-center sm:justify-between" aria-label="Navigasi halaman penerima">
                <span class="text-ink/75">Halaman {{ $page }} dari {{ $last_page }}</span>
                <div class="flex flex-wrap gap-2">
                    @if ($page > 1)
                        <a class="inline-flex min-h-11 items-center rounded-lg border border-forest/15 px-4 py-2 font-semibold text-forest hover:border-gold focus:outline-none focus:ring-2 focus:ring-gold" href="{{ url('admin/invitations?filter='.$filter.'&page='.($page - 1)) }}">Sebelumnya</a>
                    @endif
                    @if ($page < $last_page)
                        <a class="inline-flex min-h-11 items-center rounded-lg border border-forest/15 px-4 py-2 font-semibold text-forest hover:border-gold focus:outline-none focus:ring-2 focus:ring-gold" href="{{ url('admin/invitations?filter='.$filter.'&page='.($page + 1)) }}">Berikutnya</a>
                    @endif
                </div>
            </nav>
        @endif
    </section>
@endif
@endsection
