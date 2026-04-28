<x-layouts.guest title="Connexion">
    <div class="w-full max-w-sm" style="animation: fadeUp .3s ease-out both;">

        {{-- Logo --}}
        <div class="text-center mb-8">
            <div class="w-16 h-16 rounded-2xl flex items-center justify-center mx-auto mb-5 shadow-2xl"
                 style="background: linear-gradient(135deg, #3b82f6 0%, #2563eb 100%); box-shadow: 0 0 40px rgba(59,130,246,.4);">
                <svg class="w-9 h-9 text-white" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8"
                        d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"/>
                </svg>
            </div>
            <h1 class="text-2xl font-bold text-white tracking-tight">Moutamakine</h1>
            <p class="text-sm text-slate-400 mt-1">Centre de langues · Gestion</p>
        </div>

        {{-- Card --}}
        <div style="background:rgba(255,255,255,.04);border:1px solid rgba(255,255,255,.08);border-radius:1.25rem;backdrop-filter:blur(20px);padding:2rem;box-shadow:0 25px 50px rgba(0,0,0,.5);">
            <form method="POST" action="{{ route('login.post') }}">
                @csrf

                <div class="mb-4">
                    <label class="block text-sm font-medium text-slate-300 mb-1.5">Email</label>
                    <input type="email" name="email" value="{{ old('email') }}"
                           class="block w-full rounded-xl text-sm px-3.5 py-2.5 border transition-all duration-150
                                  @error('email') border-red-500 bg-red-500/10 text-red-200 @else border-white/10 bg-white/5 text-white placeholder-slate-500 @enderror
                                  focus:outline-none focus:border-blue-500 focus:ring-1 focus:ring-blue-500 focus:bg-white/8"
                           placeholder="admin@moutamakine.ma" autofocus required>
                    @error('email')
                        <p class="text-xs text-red-400 mt-1">{{ $message }}</p>
                    @enderror
                </div>

                <div class="mb-5">
                    <label class="block text-sm font-medium text-slate-300 mb-1.5">Mot de passe</label>
                    <input type="password" name="password"
                           class="block w-full rounded-xl text-sm px-3.5 py-2.5 border transition-all duration-150
                                  @error('password') border-red-500 bg-red-500/10 text-red-200 @else border-white/10 bg-white/5 text-white placeholder-slate-500 @enderror
                                  focus:outline-none focus:border-blue-500 focus:ring-1 focus:ring-blue-500 focus:bg-white/8"
                           placeholder="••••••••" required>
                    @error('password')
                        <p class="text-xs text-red-400 mt-1">{{ $message }}</p>
                    @enderror
                </div>

                <div class="flex items-center justify-between mb-6">
                    <label class="flex items-center gap-2 text-sm text-slate-400 cursor-pointer">
                        <input type="checkbox" name="remember" class="rounded border-white/20 bg-white/5 text-blue-500 focus:ring-blue-500 focus:ring-offset-0">
                        Se souvenir de moi
                    </label>
                </div>

                <button type="submit"
                        class="w-full flex items-center justify-center gap-2 py-2.5 rounded-xl text-sm font-semibold text-white cursor-pointer transition-all duration-150 hover:-translate-y-px"
                        style="background: linear-gradient(135deg, #3b82f6 0%, #2563eb 100%); box-shadow: 0 4px 20px rgba(59,130,246,.35);">
                    Se connecter
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 7l5 5m0 0l-5 5m5-5H6"/></svg>
                </button>
            </form>
        </div>

        <p class="text-center text-xs text-slate-600 mt-6">Moutamakine © {{ date('Y') }}</p>
    </div>
</x-layouts.guest>
