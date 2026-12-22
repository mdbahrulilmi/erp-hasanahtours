@extends('layouts.guest')

@section('title', 'Login')

@section('content')
    <body class="min-h-screen flex items-center justify-center p-4 sm:p-8 bg-gradient-to-br from-[#06544f] via-[#033835] to-[#022422]">

        <div class="w-full max-w-5xl bg-[#f7faf9] rounded-2xl shadow-2xl border border-[#0b5c57]/20 overflow-hidden grid grid-cols-1 md:grid-cols-2 min-h-[600px]">

            <div class="hidden md:flex flex-col justify-between p-10 bg-gradient-to-b from-[#e4f0ed] via-[#eef6f4] to-[#dcebe7] border-r border-[#cde0db]">
                <div class="flex items-center gap-3">
                    <div class="w-10 h-10 rounded-xl bg-[#f59e0b] text-white font-bold flex items-center justify-center shadow-sm">H</div>
                    <div>
                        <p class="text-xs font-bold tracking-widest uppercase text-[#033835]">Hasanah One</p>
                        <p class="text-[11px] tracking-wider uppercase text-[#4d6b68]">Tour &amp; Travel ERP</p>
                    </div>
                </div>

                <div class="w-full max-w-sm mx-auto flex flex-col items-center my-auto">
                    <svg viewBox="0 0 360 280" fill="none" class="w-full h-auto drop-shadow-sm">
                        <ellipse cx="180" cy="242" rx="135" ry="10" fill="#033835" fill-opacity="0.14"/>
                        <path d="M98 160 C 130 225, 225 225, 260 155" stroke="#f59e0b" stroke-width="2.5" stroke-linecap="round"/>
                        <path d="M122 145 C 165 190, 210 190, 245 140" stroke="#d97706" stroke-width="1.5" stroke-dasharray="5 5" stroke-linecap="round"/>
                        <path d="M88 185 L78 238" stroke="#d97706" stroke-width="7" stroke-linecap="round"/>
                        <path d="M108 188 L104 238" stroke="#f59e0b" stroke-width="7" stroke-linecap="round"/>
                        <path d="M126 185 L136 238" stroke="#d97706" stroke-width="7" stroke-linecap="round"/>
                        <path d="M62 145 C62 115 95 102 122 120 C142 132 146 168 128 184 C112 196 76 196 64 176 C58 166 62 155 62 145Z" fill="#033835"/>
                        <path d="M236 185 L226 238" stroke="#d97706" stroke-width="7" stroke-linecap="round"/>
                        <path d="M256 188 L252 238" stroke="#f59e0b" stroke-width="7" stroke-linecap="round"/>
                        <path d="M276 185 L286 238" stroke="#d97706" stroke-width="7" stroke-linecap="round"/>
                        <path d="M220 145 C220 118 250 104 278 118 C302 130 306 168 286 184 C268 196 232 196 220 176 Z" fill="#0b6b64"/>
                        <path d="M240 120 C255 95 290 105 280 130 C272 148 242 138 252 116 C262 94 295 110 278 138" stroke="#f59e0b" stroke-width="2.5" stroke-linecap="round" fill="none"/>
                    </svg>
                    <p class="mt-6 text-xs tracking-widest uppercase text-[#033835]/75 font-semibold">Integrated Management System</p>
                </div>

                <div class="text-xs text-[#4d6b68]">Akses terpadu operasional, keuangan, dan keberangkatan jamaah.</div>
            </div>

            <div class="flex flex-col justify-center px-8 py-12 sm:px-14 lg:px-16 bg-[#f7faf9]">
                <div class="w-full max-w-sm mx-auto">

                    <div class="flex justify-center mb-6">
                        <div class="w-16 h-16 rounded-full bg-[#d8ece7] border border-[#b9dcd3] flex items-center justify-center">
                            <svg class="w-8 h-8 text-[#033835]" viewBox="0 0 24 24" fill="currentColor">
                                <circle cx="12" cy="4.5" r="2"/><circle cx="12" cy="19.5" r="2"/><circle cx="4.5" cy="12" r="2"/><circle cx="19.5" cy="12" r="2"/>
                                <circle cx="6.7" cy="6.7" r="1.8"/><circle cx="17.3" cy="6.7" r="1.8"/><circle cx="6.7" cy="17.3" r="1.8"/><circle cx="17.3" cy="17.3" r="1.8"/>
                                <circle cx="12" cy="12" r="2.2"/>
                            </svg>
                        </div>
                    </div>

                    <div class="text-center mb-8">
                        <p class="text-[11px] font-semibold tracking-widest uppercase text-[#0b6b64] mb-1">ERP Hasanah Tours</p>
                        <h1 class="font-serif-display text-3xl font-medium text-[#0f2422] tracking-tight">Selamat Datang</h1>
                        <p class="text-sm text-[#58706d] mt-2">Gunakan email dan password akun internal.</p>
                    </div>

                    @if ($errors->any())
                        <div class="mb-5 rounded-lg bg-red-50 border border-red-200 px-3.5 py-2.5 text-sm text-red-700">
                            {{ $errors->first() }}
                        </div>
                    @endif

                    <form method="POST" action="{{ route('login.store') }}" class="space-y-4">
                        @csrf

                        <div>
                            <label for="email" class="sr-only">Email</label>
                            <input id="email" name="email" type="email" value="{{ old('email') }}" placeholder="Hasanah@one.com" required autofocus
                                class="w-full rounded-lg border border-[#cadbd7] bg-white px-3.5 py-2.5 text-sm text-[#0f2422] placeholder:text-[#889e9b] focus:border-[#044440] focus:ring-2 focus:ring-[#044440]/15 outline-none transition">
                        </div>

                        <div class="relative">
                            <label for="password" class="sr-only">Password</label>
                            <input id="password" name="password" type="password" placeholder="Password" required
                                class="w-full rounded-lg border border-[#cadbd7] bg-white px-3.5 py-2.5 pr-10 text-sm text-[#0f2422] placeholder:text-[#889e9b] focus:border-[#044440] focus:ring-2 focus:ring-[#044440]/15 outline-none transition">
                            <button type="button" id="togglePassword" aria-label="Tampilkan password"
                                class="absolute inset-y-0 right-0 flex items-center pr-3 text-[#6a827f] hover:text-[#033835] transition">
                                <svg id="eyeClosed" class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M3.98 8.223A10.477 10.477 0 0 0 1.934 12C3.226 16.338 7.244 19.5 12 19.5c.993 0 1.953-.138 2.863-.395M6.228 6.228A10.451 10.451 0 0 1 12 4.5c4.756 0 8.773 3.162 10.065 7.498a10.522 10.522 0 0 1-4.293 5.774M6.228 6.228 3 3m3.228 3.228 3.65 3.65m7.894 7.894L21 21m-3.228-3.228-3.65-3.65m0 0a3 3 0 1 0-4.243-4.243m4.242 4.242L9.88 9.88"/>
                                </svg>
                                <svg id="eyeOpen" class="w-4 h-4 hidden" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M2.036 12.322a1.012 1.012 0 0 1 0-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178Z"/>
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z"/>
                                </svg>
                            </button>
                        </div>

                        <div class="flex items-center justify-between pt-0.5">
                            <label class="inline-flex items-center gap-2 text-xs text-[#616e7c] cursor-pointer">
                                <input type="checkbox" name="remember" value="1" class="rounded border-[#cadbd7] text-[#033835] focus:ring-[#033835]">
                                Ingat saya
                            </label>
                            @if (Route::has('password.request'))
                                <a href="{{ route('password.request') }}" class="text-xs font-medium text-[#0b6b64] hover:text-[#033835] transition">Lupa password?</a>
                            @endif
                        </div>

                        <button type="submit" class="w-full mt-2 rounded-lg bg-[#033835] text-white py-2.5 text-sm font-medium hover:bg-[#054e4a] active:scale-[0.99] transition shadow-sm">
                            Masuk
                        </button>
                    </form>

                    <p class="mt-8 text-center text-xs text-[#7b8794]">&copy; {{ date('Y') }} Hasanah Tours. Akses khusus internal.</p>
                </div>
            </div>

        </div>

        <script>
            const toggleBtn = document.getElementById('togglePassword');
            const passwordInput = document.getElementById('password');
            const eyeClosed = document.getElementById('eyeClosed');
            const eyeOpen = document.getElementById('eyeOpen');

            toggleBtn?.addEventListener('click', () => {
                const isPassword = passwordInput.type === 'password';
                passwordInput.type = isPassword ? 'text' : 'password';
                eyeClosed.classList.toggle('hidden', isPassword);
                eyeOpen.classList.toggle('hidden', !isPassword);
            });
        </script>
    </body>
@endsection
