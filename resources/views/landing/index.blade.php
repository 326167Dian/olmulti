<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title }}</title>
    <style>
        * { box-sizing: border-box; }
        body {
            margin: 0;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            background: #eef2f6;
            font-family: -apple-system, 'Segoe UI', Roboto, Arial, sans-serif;
            color: #1f2937;
        }
        .card {
            background: #fff;
            border-radius: 12px;
            box-shadow: 0 10px 30px rgba(15, 23, 42, .08);
            padding: 2.5rem 2rem;
            width: 100%;
            max-width: 420px;
            text-align: center;
        }
        h1 {
            font-size: 1.15rem;
            margin: 0 0 1.5rem;
            letter-spacing: .02em;
        }
        ul {
            list-style: none;
            margin: 0;
            padding: 0;
            text-align: left;
        }
        li + li { margin-top: .6rem; }
        a.apotek-link {
            display: block;
            padding: .85rem 1rem;
            border-radius: 8px;
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            color: #0f172a;
            text-decoration: none;
            font-weight: 600;
            transition: background .15s, border-color .15s;
        }
        a.apotek-link:hover {
            background: #eff6ff;
            border-color: #93c5fd;
        }
        .empty {
            color: #64748b;
            font-size: .95rem;
        }
    </style>
</head>
<body>
    <div class="card">
        <h1>{{ $title }}</h1>

        @if ($tenants->isEmpty())
            <p class="empty">Belum ada apotek terdaftar.</p>
        @else
            <ul>
                @foreach ($tenants as $tenant)
                    <li>
                        <a class="apotek-link" href="{{ $tenant['url'] }}">{{ $tenant['name'] }}</a>
                    </li>
                @endforeach
            </ul>
        @endif
    </div>
</body>
</html>
