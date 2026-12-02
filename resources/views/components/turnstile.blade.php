@props(['model' => 'turnstile'])
{{--
    Widget Cloudflare Turnstile untuk formulir publik yang mengirim email (arsi 4).
    Jawabannya diisikan ke properti Livewire $model, lalu diperiksa aturan App\Rules\Turnstile.
    Widget dibuat ulang setelah setiap kiriman, karena satu jawaban hanya berlaku sekali.
--}}
<div
    wire:ignore
    x-data="{
        idWidget: null,
        pasang() {
            if (! window.turnstile) { return setTimeout(() => this.pasang(), 200); }
            this.idWidget = window.turnstile.render(this.$refs.wadah, {
                sitekey: @js(config('services.turnstile.site_key')),
                language: 'id',
                callback: (jawaban) => $wire.set(@js($model), jawaban, false),
                'expired-callback': () => $wire.set(@js($model), '', false),
            });
        },
    }"
    x-init="pasang()"
    x-on:turnstile-ulang.window="window.turnstile && idWidget !== null && window.turnstile.reset(idWidget)"
    {{ $attributes->class('min-h-16') }}
>
    <div x-ref="wadah"></div>
</div>

@once
    <script src="https://challenges.cloudflare.com/turnstile/v0/api.js?render=explicit" async defer></script>
@endonce

@error($model)
    <p class="mt-1.5 text-sm text-bahaya" role="alert">{{ $message }}</p>
@enderror
