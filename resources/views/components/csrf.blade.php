{{--
    CSRF token field.

    Laravel's built-in CSRF helper renders the hidden input with an
    `autocomplete="off"` attribute, which the HTML validator rejects on hidden
    inputs. This component emits the same field without that attribute.
--}}
<input type="hidden" name="_token" value="{{ csrf_token() }}">
