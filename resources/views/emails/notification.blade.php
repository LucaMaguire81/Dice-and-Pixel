<!DOCTYPE html>
<html lang="en">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>{{ $headline }}</title>
    </head>
    <body style="background-color: #f4f2f8; color: #24202e; font-family: Arial, Helvetica, sans-serif; margin: 0; padding: 24px;">
        <div style="background-color: #ffffff; border: 1px solid #ded9e8; border-radius: 12px; margin: 0 auto; max-width: 520px; padding: 32px;">
            <h1 style="font-size: 22px; margin: 0 0 16px;">{{ $headline }}</h1>

            @if ($campaignTitle)
                <p style="line-height: 1.5; margin: 0 0 16px;">
                    Campaign: <strong>{{ $campaignTitle }}</strong>
                </p>
            @endif

            @if ($campaignUrl)
                <p style="margin: 24px 0;">
                    <a href="{{ $campaignUrl }}" style="background-color: #6f42c1; border-radius: 8px; color: #ffffff; display: inline-block; font-weight: bold; padding: 12px 20px; text-decoration: none;">
                        Open Dice &amp; Pixel
                    </a>
                </p>
            @endif

            <p style="line-height: 1.5; margin: 0 0 16px;">
                You are receiving this message because you have activity on Dice &amp; Pixel.
                You can read all your notifications after signing in.
            </p>
        </div>
    </body>
</html>
