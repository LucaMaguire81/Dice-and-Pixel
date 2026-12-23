<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $headline }}</title>
</head>
<body style="background:#f4f2f8;color:#24202e;font-family:Arial,sans-serif;padding:24px;margin:0">
    <main style="background:#fff;max-width:560px;margin:auto;padding:24px;border:1px solid #ded9e8;border-radius:12px">
        <h1 style="font-size:23px;margin-top:0">{{ $headline }}</h1>
        @foreach ($campaigns as $campaign)
            <section style="border-top:1px solid #ded9e8;padding:16px 0">
                <h2 style="font-size:18px;margin:0 0 8px"><a style="color:#5931a4" href="{{ $campaign['url'] }}">{{ $campaign['title'] }}</a></h2>
                <p style="margin:0 0 8px">{{ ucfirst($campaign['status']) }} · {{ number_format($campaign['raised'], 2) }} EUR raised of {{ number_format($campaign['goal'], 2) }} EUR</p>
                @if (isset($campaign['deadline']))
                    <p style="margin:0">Last day to support · {{ $campaign['deadline'] }}</p>
                @else
                    <p style="margin:0">While you followed this month · {{ number_format($campaign['monthly_raised'], 2) }} EUR raised · {{ $campaign['supports'] }} non-monetary {{ Str::plural('contribution', $campaign['supports']) }} · {{ $campaign['updates'] }} new {{ Str::plural('update', $campaign['updates']) }}</p>
                    @if ($campaign['result'])
                        <p style="margin:8px 0 0">Campaign closed this month · {{ ucfirst($campaign['result']) }}</p>
                    @endif
                @endif
            </section>
        @endforeach
        @if ($preferencesUrl)
            <p style="font-size:14px">You receive this summary because you follow campaigns on Dice &amp; Pixel. <a href="{{ $preferencesUrl }}">Manage or disable monthly summaries.</a></p>
        @else
            <p style="font-size:14px">You receive this message as the creator of the campaign.</p>
        @endif
    </main>
</body>
</html>
