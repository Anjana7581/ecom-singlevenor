<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $setting->site_name }}</title>
</head>
<body style="margin:0;background:#f4f4f5;font-family:Arial,sans-serif;color:#333;">

<table width="100%" cellpadding="0" cellspacing="0" style="padding:30px 10px;">
    <tr>
        <td align="center">
            <table width="600" cellpadding="0" cellspacing="0"
                   style="max-width:600px;background:#fff;border-radius:10px;overflow:hidden;">

                <tr>
                    <td align="center" style="padding:25px;background:#18181b;color:#fff;">
                        @if($logoUrl)
                            <img src="{{ $logoUrl }}" alt="{{ $setting->site_name }}"
                                 style="max-width:150px;max-height:65px;">
                        @else
                            <h2 style="margin:0;">{{ $setting->site_name }}</h2>
                        @endif

                        @if($setting->tagline)
                            <p style="margin:8px 0 0;color:#ddd;">
                                {{ $setting->tagline }}
                            </p>
                        @endif
                    </td>
                </tr>

                <tr>
                    <td style="padding:30px;">
                        @yield('content')
                    </td>
                </tr>

                <tr>
                    <td style="padding:22px;background:#f4f4f5;text-align:center;font-size:13px;color:#666;">
                        @if($setting->footer_about)
                            <p>{{ $setting->footer_about }}</p>
                        @endif

                        @if($setting->email)
                            <p>Email: {{ $setting->email }}</p>
                        @endif

                        @if($setting->phone)
                            <p>Phone: {{ $setting->phone }}</p>
                        @endif

                        @if($setting->address)
                            <p>{{ $setting->address }}</p>
                        @endif

                        <p>
                            {{ $setting->footer_copyright ?: '© ' . date('Y') . ' ' . $setting->site_name }}
                        </p>

                        <a href="{{ $siteUrl }}" style="color:#555;">
                            Visit our store
                        </a>
                    </td>
                </tr>

            </table>
        </td>
    </tr>
</table>

</body>
</html>