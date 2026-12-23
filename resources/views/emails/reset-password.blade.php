<!DOCTYPE html>
<html lang="en">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>Reset your Dice &amp; Pixel password</title>
    </head>
    <body style="background-color: #f4f2f8; color: #24202e; font-family: Arial, Helvetica, sans-serif; margin: 0; padding: 24px;">
        <div style="background-color: #ffffff; border: 1px solid #ded9e8; border-radius: 12px; margin: 0 auto; max-width: 520px; padding: 32px;">
            <h1 style="font-size: 22px; margin: 0 0 16px;">Reset your password</h1>

            <p style="line-height: 1.5; margin: 0 0 16px;">
                We received a request to reset the password for your Dice &amp; Pixel account.
                Click the button below to choose a new password.
            </p>

            <p style="margin: 24px 0;">
                <a href="{{ $resetUrl }}" style="background-color: #6f42c1; border-radius: 8px; color: #ffffff; display: inline-block; font-weight: bold; padding: 12px 20px; text-decoration: none;">
                    Reset password
                </a>
            </p>

            <p style="line-height: 1.5; margin: 0 0 16px;">
                This link expires in {{ config('auth.passwords.'.config('auth.defaults.passwords').'.expire') }} minutes.
                If you did not request a password reset, you can safely ignore this e-mail.
            </p>

            <p style="color: #6d6880; font-size: 12px; line-height: 1.5; margin: 24px 0 0; word-break: break-all;">
                If the button does not work, copy and paste this address into your browser:<br>
                {{ $resetUrl }}
            </p>
        </div>
    </body>
</html>
