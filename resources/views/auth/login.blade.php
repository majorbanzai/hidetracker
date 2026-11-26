<!DOCTYPE html>
<html lang="en">
<head>
    <x-head />
    <title>Sign in · Hide Tracker</title>
</head>
<body class="flex min-h-dvh items-center justify-center bg-hide-800 px-4 font-sans antialiased">
    <form method="POST" action="{{ route('login') }}" class="w-full max-w-sm space-y-4 rounded-2xl bg-white p-6 shadow-xl">
        @csrf
        <div class="text-center">
            <img src="/icons/icon.svg" alt="" class="mx-auto mb-2 size-14">
            <h1 class="text-xl font-bold">Hide Tracker</h1>
        </div>
        <div>
            <label class="label" for="email">Email</label>
            <input class="input" id="email" name="email" type="email" autocomplete="username" value="{{ old('email') }}" required autofocus>
            @error('email') <p class="error">{{ $message }}</p> @enderror
        </div>
        <div>
            <label class="label" for="password">Password</label>
            <input class="input" id="password" name="password" type="password" autocomplete="current-password" required>
        </div>
        <button class="btn-primary w-full">Sign in</button>
    </form>
</body>
</html>
