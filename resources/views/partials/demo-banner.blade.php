@if (config('demo.enabled'))
    @php
        $minutes = (int) config('demo.reset_every_minutes');
        $last = \Illuminate\Support\Facades\Cache::get(\App\Console\Commands\DemoReset::LAST_RESET_KEY);
        $next = $minutes && $last ? \Illuminate\Support\Carbon::parse($last)->addMinutes($minutes) : null;
    @endphp
    <div class="bg-indigo-600 px-4 py-1.5 text-center text-sm text-white">
        This is a live demo with sample data. Changes are wiped{{ $next ? ' '.$next->diffForHumans() : ' regularly' }}.{{ config('demo.allow_mail') ? '' : ' Emails are not sent.' }}
    </div>
@endif
