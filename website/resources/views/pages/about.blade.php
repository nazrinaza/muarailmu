<x-layout title="Tentang Kami" description="Latar belakang Ustaz Johari Mohd Som al-Muari dan Muara Ilmu.">
    <div class="wrap grid gap-10 py-12 lg:grid-cols-[1fr_2fr] lg:gap-16 lg:py-16">
        <img src="{{ asset('images/ustaz-johari.webp') }}" width="720" height="900" alt="Ustaz Johari Mohd Som al-Muari" class="w-full max-w-sm rounded-card">
        <div class="prose-shop">
            <h1 style="font-size: var(--t-h2)">Ustaz Johari Mohd Som al-Muari</h1>
            <p class="mt-4">Pengasas Muara Ilmu, penceramah dan pendakwah bebas, serta penulis kitab tasawuf, akhlak dan fiqh. Beliau ialah Mudir Madrasah Tahfiz Wal Ulum Ummu Fatem dan Mudir Pondok Al-Fath Ar-Robbani.</p>
            <h2>Pengajian</h2>
            <ul>
                <li>Darul Mustofa, Tarim, Hadramaut, Yemen</li>
                <li>Pondok Pasir Tumbuh, Kelantan</li>
                <li>Madrasah al-Yamani Kampung Baru, Kuala Lumpur</li>
                <li>Madrasah Lughotul Quran, Muar, Johor</li>
                <li>Sijil Pengajian Syariah, Pusat Pendidikan Berterusan Universiti Malaya (UMCCed)</li>
                <li>Sijil Pengajian Bahasa Arab, Kolej Islam Antarabangsa Sultan Ismail Petra, Nilam Puri</li>
            </ul>
            <h2>Tauliah mengajar</h2>
            <ul>
                <li>Jabatan Agama Islam Selangor</li>
                <li>Jabatan Agama Islam Wilayah Persekutuan</li>
                <li>Jabatan Hal Ehwal Islam Negeri Sembilan</li>
                <li>Majlis Agama Islam dan Adat Melayu Perak Darul Ridzuan</li>
                <li>Majlis Agama Islam Melaka</li>
                <li>Majlis Ugama Islam dan Adat Resam Melayu Pahang</li>
            </ul>
            <h2>Khidmat masyarakat</h2>
            <ul>
                <li>Pengasas Pertubuhan Kebajikan Ummu Fatem</li>
                <li>Pengerusi Yayasan Nur Ar-Ri'ayah</li>
                <li>Pengerusi Nusa Qurban dan Rehlah Adha Kemboja</li>
                <li>Pembimbing belia melalui Kelas Malam Anak Bonda</li>
            </ul>
            <x-button :href="route('books.index')" class="mt-4 no-underline!">Lihat karya beliau</x-button>
        </div>
    </div>
</x-layout>
