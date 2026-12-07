<div class="bg-white/10 backdrop-blur-md border border-white/20 shadow-2xl rounded-2xl p-8 text-white">

    <div class="flex flex-col items-center mb-6">
        <div class="h-14 w-14 rounded-full bg-brand-blue flex items-center justify-center mb-4 shadow-lg overflow-hidden">
            @if($companySettings?->logo_path)
                <img src="{{ Storage::url($companySettings->logo_path) }}" alt="{{ $companySettings->business_name }}" class="h-full w-full object-cover">
            @else
                <svg xmlns="http://www.w3.org/2000/svg" class="h-7 w-7 text-white" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M11.42 15.17L17.25 21A2.652 2.652 0 0021 17.25l-5.877-5.877M11.42 15.17l2.496-3.03c.317-.384.74-.626 1.208-.766M11.42 15.17l-4.655 5.653a2.548 2.548 0 11-3.586-3.586l6.837-5.63m5.108-.233c.55-.164 1.163-.188 1.743-.14a4.5 4.5 0 004.486-6.336l-3.276 3.277a3.004 3.004 0 01-2.25-2.25l3.276-3.276a4.5 4.5 0 00-6.336 4.486c.091 1.076-.071 2.264-.904 2.95l-.102.085m-1.745 1.437L5.909 7.5H4.5L2.25 3.75l1.5-1.5L7.5 4.5v1.409l4.26 4.26m-1.745 1.437l1.745-1.437m6.615 8.206L15.75 15.75M4.867 19.125h.008v.008h-.008v-.008z" />
                </svg>
            @endif
        </div>
        <h1 class="text-xl font-semibold text-center">{{ $companySettings->business_name ?? 'Vehicle Service Center' }}</h1>
        <p class="text-sm text-white/60 mt-1">Login to your account</p>
    </div>

    <form wire:submit="login" class="space-y-4">
        <div>
            <div class="relative">
                <span class="absolute inset-y-0 left-0 flex items-center pl-3 text-white/50">
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 6a3.75 3.75 0 11-7.5 0 3.75 3.75 0 017.5 0zM4.501 20.118a7.5 7.5 0 0114.998 0A17.933 17.933 0 0112 21.75c-2.676 0-5.216-.584-7.499-1.632z" />
                    </svg>
                </span>
                <input type="email" wire:model="email"
                       placeholder="Email"
                       class="w-full rounded-lg bg-white/10 border border-white/20 pl-10 pr-3 py-2.5 text-white placeholder-white/50 focus:outline-none focus:ring-1 focus:ring-brand-blue focus:border-brand-blue"
                       autofocus>
            </div>
            @error('email') <span class="text-sm text-red-300">{{ $message }}</span> @enderror
        </div>

        <div x-data="{ show: false }">
            <div class="relative">
                <span class="absolute inset-y-0 left-0 flex items-center pl-3 text-white/50">
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M16.5 10.5V6.75a4.5 4.5 0 10-9 0v3.75m-.75 11.25h10.5a2.25 2.25 0 002.25-2.25v-6.75a2.25 2.25 0 00-2.25-2.25H6.75a2.25 2.25 0 00-2.25 2.25v6.75a2.25 2.25 0 002.25 2.25z" />
                    </svg>
                </span>
                <input :type="show ? 'text' : 'password'" wire:model="password"
                       placeholder="Password"
                       class="w-full rounded-lg bg-white/10 border border-white/20 pl-10 pr-10 py-2.5 text-white placeholder-white/50 focus:outline-none focus:ring-1 focus:ring-brand-blue focus:border-brand-blue">
                <button type="button" @click="show = !show" class="absolute inset-y-0 right-0 flex items-center pr-3 text-white/50 hover:text-white">
                    <svg x-show="!show" xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M2.036 12.322a1.012 1.012 0 010-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178z" />
                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                    </svg>
                    <svg x-show="show" xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" style="display:none;">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M3.98 8.223A10.477 10.477 0 001.934 12C3.226 16.338 7.244 19.5 12 19.5c.993 0 1.953-.138 2.863-.395M6.228 6.228A10.45 10.45 0 0112 4.5c4.756 0 8.774 3.162 10.066 7.498a10.523 10.523 0 01-4.293 5.774M6.228 6.228L3 3m3.228 3.228l3.65 3.65m7.894 7.894L21 21m-3.228-3.228l-3.65-3.65m0 0a3 3 0 10-4.243-4.243m4.242 4.242L9.88 9.88" />
                    </svg>
                </button>
            </div>
            @error('password') <span class="text-sm text-red-300">{{ $message }}</span> @enderror
        </div>

        <label class="flex items-center gap-2 text-sm text-white/70">
            <input type="checkbox" wire:model="remember" class="rounded border-white/30 bg-white/10 text-brand-blue focus:ring-brand-blue">
            Remember me
        </label>

        <button type="submit" class="w-full bg-brand-blue text-white py-2.5 rounded-lg font-medium hover:opacity-90 transition mt-2">
            Login
        </button>
    </form>
</div>