{{-- Shown instead of the simulasi login / pages while Mode Sedang Ujian is on.
     Uses the same auth layout as the login; the layout shows the closure notice and reopen time. --}}
@php
    $card = new \Illuminate\Support\HtmlString(view('ujian.closed-card')->render());
@endphp
{!! view('layouts.auth', ['title' => 'Sedang Berlangsung Ujian', 'slot' => $card])->render() !!}
