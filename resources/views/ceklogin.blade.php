<!doctype html>
<html lang="en">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Cek Login</title>
</head>

<body>
    <h1>Cek Login</h1>

    @if (!$user)
        <p>Belum login</p>
        <p><a href="/login">Login</a></p>
    @else
        <p>Sudah login sebagai
            <strong>{{ $user->role instanceof \BackedEnum ? $user->role->value : $user->role }}</strong></p>
        <form method="POST" action="/logout">
            @csrf
            <button type="submit">Logout</button>
        </form>
    @endif
</body>

</html>
