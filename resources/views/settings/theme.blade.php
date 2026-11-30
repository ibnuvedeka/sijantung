<x-app-layout>
    <x-slot name="header">Pengaturan Akun - Desainer Tema</x-slot>

    <div class="max-w-2xl mx-auto bg-white dark:bg-[#0f172a] border border-slate-200 dark:border-slate-800 rounded-xl p-6 shadow-xs">
        <div class="flex items-center justify-between gap-4 pb-4 border-b border-slate-200 dark:border-slate-800 mb-5">
            <div>
                <h2 class="text-sm font-bold uppercase tracking-wider text-[#001F5B] dark:text-[#FFC000]">Desainer Tema Antarmuka</h2>
                <p class="text-sm text-slate-500 dark:text-slate-400 mt-1">Kustomisasi warna aksen utama dan latar bilah sisi secara instan.</p>
            </div>
            <button type="button" onclick="resetTheme()" class="px-4 py-2 text-sm font-semibold border border-slate-200 dark:border-slate-700 rounded-lg text-slate-600 dark:text-slate-300 hover:bg-slate-50 dark:hover:bg-slate-800 transition-colors shrink-0">
                Bawaan
            </button>
        </div>

        <div id="theme-alert" class="hidden mb-5 px-4 py-3 text-sm text-emerald-800 dark:text-emerald-300 bg-emerald-50 dark:bg-emerald-950/30 border border-emerald-200 dark:border-emerald-800 rounded-xl">
            Tema berhasil disimpan dan langsung diterapkan!
        </div>

        <div class="space-y-6">
            {{-- Accent Color --}}
            <div>
                <label class="block text-sm font-medium text-slate-700 dark:text-slate-300 mb-2">Warna Aksen Utama</label>
                <div class="flex items-center gap-2.5 mb-3">
                    <button type="button" onclick="setCustomTheme('#001F5B', null)" class="w-8 h-8 rounded-lg border border-slate-300 dark:border-slate-600 bg-[#001F5B]" title="Deep Navy"></button>
                    <button type="button" onclick="setCustomTheme('#FFC000', null)" class="w-8 h-8 rounded-lg border border-slate-300 dark:border-slate-600 bg-[#FFC000]" title="Gold Yellow"></button>
                    <button type="button" onclick="setCustomTheme('#2563eb', null)" class="w-8 h-8 rounded-lg border border-slate-300 dark:border-slate-600 bg-blue-600" title="Royal Blue"></button>
                    <button type="button" onclick="setCustomTheme('#059669', null)" class="w-8 h-8 rounded-lg border border-slate-300 dark:border-slate-600 bg-emerald-600" title="Emerald"></button>
                    <button type="button" onclick="setCustomTheme('#e11d48', null)" class="w-8 h-8 rounded-lg border border-slate-300 dark:border-slate-600 bg-rose-600" title="Rose"></button>
                </div>
                <div class="flex items-center gap-3">
                    <input type="color" id="accent-picker" onchange="setCustomTheme(this.value, null)" class="w-10 h-9 p-0.5 border border-slate-300 dark:border-slate-600 rounded-lg bg-transparent cursor-pointer">
                    <span class="text-sm text-slate-500 dark:text-slate-400">Pilih warna aksen kustom</span>
                </div>
            </div>

            {{-- Sidebar Background --}}
            <div>
                <label class="block text-sm font-medium text-slate-700 dark:text-slate-300 mb-2">Warna Bilah Sisi (Sidebar)</label>
                <div class="flex items-center gap-2.5 mb-3">
                    <button type="button" onclick="setCustomTheme(null, '#ffffff')" class="w-8 h-8 rounded-lg border border-slate-300 dark:border-slate-600 bg-white" title="White"></button>
                    <button type="button" onclick="setCustomTheme(null, '#0f172a')" class="w-8 h-8 rounded-lg border border-slate-300 dark:border-slate-600 bg-[#0f172a]" title="Slate Dark"></button>
                    <button type="button" onclick="setCustomTheme(null, '#001F5B')" class="w-8 h-8 rounded-lg border border-slate-300 dark:border-slate-600 bg-[#001F5B]" title="Deep Navy"></button>
                    <button type="button" onclick="setCustomTheme(null, '#090e1a')" class="w-8 h-8 rounded-lg border border-slate-300 dark:border-slate-600 bg-[#090e1a]" title="Dark Navy"></button>
                </div>
                <div class="flex items-center gap-3">
                    <input type="color" id="sidebar-picker" onchange="setCustomTheme(null, this.value)" class="w-10 h-9 p-0.5 border border-slate-300 dark:border-slate-600 rounded-lg bg-transparent cursor-pointer">
                    <span class="text-sm text-slate-500 dark:text-slate-400">Pilih warna latar bilah sisi kustom</span>
                </div>
            </div>
        </div>
    </div>

    <script>
    (() => {
        function syncThemePickers() {
            const accentPicker = document.getElementById('accent-picker');
            const sidebarPicker = document.getElementById('sidebar-picker');
            if (!accentPicker || !sidebarPicker || accentPicker.dataset.initialized === 'true') return;
            accentPicker.dataset.initialized = 'true';

            const styles = getComputedStyle(document.documentElement);
            const curAccent = styles.getPropertyValue('--accent-primary').trim();
            const curSidebar = styles.getPropertyValue('--sidebar-bg').trim();
            if (/^#[0-9a-fA-F]{6}$/.test(curAccent)) accentPicker.value = curAccent;
            if (/^#[0-9a-fA-F]{6}$/.test(curSidebar)) sidebarPicker.value = curSidebar;
        }

        window.setCustomTheme = function(a, s) {
            const root = document.documentElement;
            if (a) root.style.setProperty('--accent-primary', a);
            if (s) root.style.setProperty('--sidebar-bg', s);
            const curA = a || getComputedStyle(root).getPropertyValue('--accent-primary').trim();
            const curS = s || getComputedStyle(root).getPropertyValue('--sidebar-bg').trim();
            localStorage.setItem('sijantung_custom_theme', JSON.stringify({ accent: curA, sidebar: curS }));
            const accentPicker = document.getElementById('accent-picker');
            const sidebarPicker = document.getElementById('sidebar-picker');
            if (accentPicker && /^#[0-9a-fA-F]{6}$/.test(curA)) accentPicker.value = curA;
            if (sidebarPicker && /^#[0-9a-fA-F]{6}$/.test(curS)) sidebarPicker.value = curS;
            const el = document.getElementById('theme-alert');
            if (el) { el.classList.remove('hidden'); setTimeout(() => el.classList.add('hidden'), 2000); }
        };

        window.resetTheme = function() {
            localStorage.removeItem('sijantung_custom_theme');
            document.documentElement.style.removeProperty('--accent-primary');
            document.documentElement.style.removeProperty('--sidebar-bg');
            const styles = getComputedStyle(document.documentElement);
            const accentPicker = document.getElementById('accent-picker');
            const sidebarPicker = document.getElementById('sidebar-picker');
            const curA = styles.getPropertyValue('--accent-primary').trim();
            const curS = styles.getPropertyValue('--sidebar-bg').trim();
            if (accentPicker && /^#[0-9a-fA-F]{6}$/.test(curA)) accentPicker.value = curA;
            if (sidebarPicker && /^#[0-9a-fA-F]{6}$/.test(curS)) sidebarPicker.value = curS;
            const el = document.getElementById('theme-alert');
            if (el) { el.classList.remove('hidden'); setTimeout(() => el.classList.add('hidden'), 2000); }
        };

        window.__initThemeDesignerPage = syncThemePickers;

        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', syncThemePickers, { once: true });
        } else {
            syncThemePickers();
        }
        if (!window.__themeDesignerNavListener) {
            window.__themeDesignerNavListener = true;
            document.addEventListener('livewire:navigated', () => {
                if (typeof window.__initThemeDesignerPage === 'function') window.__initThemeDesignerPage();
            });
        }
    })();
    </script>
</x-app-layout>