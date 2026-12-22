@extends('public.layout')
@section('title', __('eyadati.public.book_title'))
@section('heading', $clinic->name)
@section('content')
    @if ($errors->any())
        <div class="say bad" role="alert">@foreach ($errors->all() as $e)<div>{{ $e }}</div>@endforeach</div>
    @endif
    <h2>{{ __('eyadati.public.book_title') }}</h2>
    <p class="muted">{{ $clinic->address }}، <a class="ltr" href="tel:{{ $clinic->phone }}">{{ $clinic->phone }}</a></p>
    <form method="post" action="{{ url('/book/'.$clinic->slug) }}" class="card" id="book">
        @csrf
        <label for="doctor">{{ __('eyadati.public.doctor') }}</label>
        <select id="doctor" name="doctor_id" required>
            <option value="">{{ __('eyadati.public.choose_doctor') }}</option>
            @foreach ($doctors as $d)
                <option value="{{ $d->id }}" @selected(old('doctor_id') == $d->id)>{{ $d->displayName() }}، {{ $d->specialty }}، {{ $d->feeLabel() }}</option>
            @endforeach
        </select>

        <label for="date">{{ __('eyadati.public.date') }}</label>
        <input id="date" type="date" lang="en-GB" name="date" min="{{ $today }}" max="{{ $maxDate }}" value="{{ old('date', $today) }}" required>

        <div class="label" id="time-label">{{ __('eyadati.public.time') }}</div>
        <div id="slots" class="slots" role="group" aria-labelledby="time-label" aria-live="polite"><span class="muted">{{ __('eyadati.public.choose_doctor') }}</span></div>

        <label for="name">{{ __('eyadati.public.name') }}</label>
        <input id="name" name="name" value="{{ old('name') }}" required minlength="3" maxlength="120" autocomplete="name">

        <label for="phone">{{ __('eyadati.public.phone') }}</label>
        <input id="phone" name="phone" value="{{ old('phone') }}" required inputmode="tel" dir="ltr" placeholder="{{ __('eyadati.public.phone_hint') }}" autocomplete="tel">

        {{-- Honeypot, visually hidden without pushing the RTL page sideways (left:-9999px made it ~10000px wide on phones). --}}
        <div style="position:absolute;width:1px;height:1px;overflow:hidden;clip:rect(0 0 0 0);clip-path:inset(50%);white-space:nowrap" aria-hidden="true"><input name="website" tabindex="-1" autocomplete="off"></div>
        <button type="submit">{{ __('eyadati.public.book') }}</button>
    </form>
    <script>
        (function () {
            var doctor = document.getElementById('doctor'), date = document.getElementById('date'), box = document.getElementById('slots');
            var oldTime = @json(old('time'));
            function load() {
                if (!doctor.value || !date.value) return;
                box.innerHTML = '<span class="muted">{{ __('eyadati.public.loading') }}</span>';
                fetch('{{ url('/book/'.$clinic->slug.'/slots') }}?doctor=' + doctor.value + '&date=' + date.value, {headers: {Accept: 'application/json'}})
                    .then(function (r) { return r.json(); })
                    .then(function (j) {
                        if (!j.data || !j.data.length) { box.innerHTML = '<span class="muted">{{ __('eyadati.public.no_slots') }}</span>'; return; }
                        box.innerHTML = j.data.map(function (s, i) {
                            return '<label><input type="radio" name="time" required value="' + s.time + '"' + (s.time === oldTime ? ' checked' : '') + '><span>' + s.time + '</span></label>';
                        }).join('');
                    })
                    .catch(function () { box.innerHTML = '<span class="muted">{{ __('eyadati.public.slots_failed') }}</span>'; });
            }
            doctor.addEventListener('change', load); date.addEventListener('change', load); load();
        })();
    </script>
@endsection
