<x-app-layout>
    <x-slot name="header">Edit Surat</x-slot>

    <div class="max-w-2xl mx-auto bg-white dark:bg-[#0f172a] border border-slate-200 dark:border-slate-800 rounded-xl p-6 shadow-xs">
        <div class="flex items-center justify-between pb-4 border-b border-slate-200 dark:border-slate-800 mb-5">
            <h2 class="text-sm font-bold uppercase tracking-wider text-[#001F5B] dark:text-[#FFC000]">Form Edit Surat</h2>
            <a href="{{ route('surat.index') }}" wire:navigate class="px-3.5 py-2 text-sm font-semibold border border-slate-200 dark:border-slate-700 rounded-lg text-slate-600 dark:text-slate-300 hover:bg-slate-50 dark:hover:bg-slate-800 transition-colors">
                &larr; Kembali
            </a>
        </div>

        @if ($errors->any())
            <div class="mb-5 px-4 py-3 rounded-xl bg-red-50 dark:bg-red-950/30 border border-red-200 dark:border-red-800 text-red-700 dark:text-red-300 text-sm">
                <ul class="space-y-1">
                    @foreach ($errors->all() as $error)
                        <li>&bull; {{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form action="{{ route('surat.update', $surat->id) }}" method="POST" enctype="multipart/form-data" class="space-y-4">
            @csrf
            @method('PUT')

            <div>
                <label class="block text-sm font-medium text-slate-700 dark:text-slate-300 mb-1.5">Nomor Surat <span class="text-red-500">*</span></label>
                <input type="text" name="nomor_surat" value="{{ old('nomor_surat', $surat->nomor_surat) }}" required
                    class="w-full text-sm border border-slate-200 dark:border-slate-700 rounded-lg px-3.5 py-2.5 bg-white dark:bg-slate-900 text-slate-900 dark:text-slate-100 focus:outline-none focus:border-[#001F5B] dark:focus:border-[#FFC000]">
            </div>

            <div>
                <label class="block text-sm font-medium text-slate-700 dark:text-slate-300 mb-1.5">Perihal <span class="text-red-500">*</span></label>
                <input type="text" name="perihal" value="{{ old('perihal', $surat->perihal) }}" required
                    class="w-full text-sm border border-slate-200 dark:border-slate-700 rounded-lg px-3.5 py-2.5 bg-white dark:bg-slate-900 text-slate-900 dark:text-slate-100 focus:outline-none focus:border-[#001F5B] dark:focus:border-[#FFC000]">
            </div>

            <div>
                <label class="block text-sm font-medium text-slate-700 dark:text-slate-300 mb-1.5">Tanggal Surat <span class="text-red-500">*</span></label>
                <input type="date" name="tanggal_surat" value="{{ old('tanggal_surat', $surat->tanggal_surat) }}" required
                    class="w-full text-sm border border-slate-200 dark:border-slate-700 rounded-lg px-3.5 py-2.5 bg-white dark:bg-slate-900 text-slate-900 dark:text-slate-100 focus:outline-none focus:border-[#001F5B] dark:focus:border-[#FFC000]">
            </div>

            <div>
                <label class="block text-sm font-medium text-slate-700 dark:text-slate-300 mb-1.5">Pengirim <span class="text-red-500">*</span></label>
                <input type="text" name="pengirim" value="{{ old('pengirim', $surat->pengirim) }}" required
                    class="w-full text-sm border border-slate-200 dark:border-slate-700 rounded-lg px-3.5 py-2.5 bg-white dark:bg-slate-900 text-slate-900 dark:text-slate-100 focus:outline-none focus:border-[#001F5B] dark:focus:border-[#FFC000]">
            </div>

            <div>
                <label class="block text-sm font-medium text-slate-700 dark:text-slate-300 mb-1.5">Status <span class="text-red-500">*</span></label>
                <select name="status" required
                    class="w-full text-sm border border-slate-200 dark:border-slate-700 rounded-lg px-3.5 py-2.5 bg-white dark:bg-slate-900 text-slate-900 dark:text-slate-100 focus:outline-none focus:border-[#001F5B] dark:focus:border-[#FFC000]">
                    <option value="Masuk" {{ old('status', $surat->status) == 'Masuk' ? 'selected' : '' }}>Surat Masuk</option>
                    <option value="Keluar" {{ old('status', $surat->status) == 'Keluar' ? 'selected' : '' }}>Surat Keluar</option>
                </select>
            </div>

            <div>
                <label class="block text-sm font-medium text-slate-700 dark:text-slate-300 mb-1.5">File PDF <span class="text-slate-400 font-normal">(opsional)</span></label>
                @if($surat->file_pdf)
                    <div class="mb-2">
                        <a href="{{ asset($surat->file_pdf) }}" target="_blank" class="inline-flex items-center gap-1.5 text-sm font-medium text-emerald-600 dark:text-emerald-400 hover:underline">
                            &#8599; Lihat PDF saat ini
                        </a>
                    </div>
                @endif
                <input type="file" name="file_pdf" accept=".pdf"
                    class="w-full text-sm border border-slate-200 dark:border-slate-700 rounded-lg px-3.5 py-2.5 bg-white dark:bg-slate-900 text-slate-700 dark:text-slate-300 file:mr-3 file:py-1 file:px-3 file:rounded-md file:border-0 file:text-xs file:font-semibold file:bg-slate-100 dark:file:bg-slate-800 file:text-[#001F5B] dark:file:text-[#FFC000]">
                <p class="mt-1.5 text-xs text-slate-500 dark:text-slate-400">Pilih file baru untuk mengganti yang lama. Maks 10MB.</p>
            </div>

            <div class="pt-4 border-t border-slate-200 dark:border-slate-800 flex items-center justify-end gap-3">
                <a href="{{ route('surat.index') }}" wire:navigate class="px-4 py-2.5 text-sm font-semibold border border-slate-200 dark:border-slate-700 rounded-lg text-slate-700 dark:text-slate-300 hover:bg-slate-50 dark:hover:bg-slate-800 transition-colors">
                    Batal
                </a>
                <button type="submit" class="px-4 py-2.5 text-sm font-semibold text-white bg-[#001F5B] hover:bg-[#001744] dark:bg-[#FFC000] dark:text-[#001F5B] dark:hover:bg-[#e6ac00] rounded-lg transition-colors">
                    Update
                </button>
            </div>
        </form>
    </div>
</x-app-layout>