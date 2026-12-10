@extends('layouts.main')

@section('content')
    <!-- HERO SECTION (Serasi dengan Beranda) -->
    <section class="bg-primary-brown pt-10 pb-12 sm:pt-12 sm:pb-16 px-5 md:px-12 lg:px-24 rounded-b-[30px] md:rounded-b-[50px] shadow-lg border-b-4 border-dark-brown/20 mb-10 sm:mb-14">
        <div class="max-w-4xl mx-auto text-center text-white">
            <span class="inline-flex items-center gap-1.5 bg-white/15 backdrop-blur-xs border border-white/25 text-white px-3.5 py-1 rounded-full text-[11px] sm:text-xs font-bold tracking-wider uppercase mb-3">
                <i class="fa-solid fa-bread-slice"></i> Tentang Al-Fazza Bakery
            </span>
            <h1 class="text-2xl sm:text-4xl md:text-5xl font-black m-0 mb-3 leading-tight tracking-tight drop-shadow-sm">
                Hangat dari Dapur Keluarga
            </h1>
            <p class="text-xs sm:text-sm md:text-base font-medium text-white/90 m-0 max-w-2xl mx-auto leading-relaxed">
                Mengenal lebih dekat cerita, visi &amp; misi, serta tim di balik pengembangan layanan digital Al-Fazza Bakery.
            </p>
        </div>
    </section>

    <div class="max-w-6xl mx-auto pb-12 sm:pb-16 px-4 sm:px-6 space-y-10 sm:space-y-14">
        <!-- Sejarah Al-Fazza Bakery -->
        <section class="bg-white rounded-2xl sm:rounded-3xl p-5 sm:p-8 md:p-10 shadow-[0_6px_24px_rgba(166,124,82,0.08)] border border-border-cream">
            <div class="flex flex-col-reverse md:flex-row items-center gap-6 sm:gap-10">
                <div class="flex-1 min-w-0">
                    <span class="inline-flex items-center gap-1.5 text-[11px] font-bold uppercase tracking-wider text-primary-brown bg-bg-cream px-3 py-1 rounded-full mb-3">
                        <i class="fa-solid fa-book-open"></i> Cerita Kami
                    </span>
                    <h2 class="text-xl sm:text-2xl md:text-3xl font-extrabold text-dark-brown m-0 mb-3.5 leading-snug">
                        Sejarah Al-Fazza Bakery
                    </h2>
                    <div class="space-y-3 text-xs sm:text-sm md:text-[15px] text-text-medium leading-relaxed text-left sm:text-justify">
                        <p class="m-0">Al-Fazza Bakery berawal dari kecintaan keluarga kami terhadap dunia <em>baking</em> dan komitmen untuk menyajikan hidangan berkualitas di meja makan. Berawal dari dapur rumah tangga yang sederhana, kami mulai memproduksi aneka roti dan kue dengan resep andalan keluarga.</p>
                        <p class="m-0">Setiap produk Al-Fazza Bakery lahir dari tangan terampil sang Ayah, yang mendedikasikan waktunya di dapur untuk meracik adonan, memilih bahan-bahan premium, dan memanggangnya hingga sempurna. Kami percaya bahwa kualitas rasa berawal dari proses pembuatan yang jujur dan penuh dedikasi.</p>
                        <p class="m-0">Kini, melalui manajemen pemasaran yang dikelola langsung oleh sang Ibu, Al-Fazza terus berkembang untuk menjangkau lebih banyak keluarga, memastikan setiap pesanan diantarkan dengan pelayanan yang hangat dan penuh senyum.</p>
                    </div>
                </div>
                <div class="flex-1 w-full">
                    <div class="rounded-2xl overflow-hidden shadow-[0_8px_20px_rgba(166,124,82,0.14)] border-2 sm:border-4 border-border-cream">
                        <img loading="lazy" src="{{ asset('assets/img/tempat2.png') }}" alt="Dapur Al-Fazza" class="w-full h-auto block object-cover">
                    </div>
                </div>
            </div>
        </section>

        <!-- Visi & Misi Kami -->
        <section class="bg-white rounded-2xl sm:rounded-3xl p-5 sm:p-8 md:p-10 shadow-[0_6px_24px_rgba(166,124,82,0.08)] border border-border-cream">
            <div class="flex flex-col md:flex-row items-center gap-6 sm:gap-10">
                <div class="flex-1 w-full">
                    <div class="rounded-2xl overflow-hidden shadow-[0_8px_20px_rgba(166,124,82,0.14)] border-2 sm:border-4 border-border-cream">
                        <img loading="lazy" src="{{ asset('assets/img/pisangbolen 1.png') }}" alt="Produk Al-Fazza" class="w-full h-auto block object-cover">
                    </div>
                </div>
                <div class="flex-1 min-w-0">
                    <span class="inline-flex items-center gap-1.5 text-[11px] font-bold uppercase tracking-wider text-primary-brown bg-bg-cream px-3 py-1 rounded-full mb-3">
                        <i class="fa-solid fa-bullseye"></i> Komitmen Kami
                    </span>
                    <h2 class="text-xl sm:text-2xl md:text-3xl font-extrabold text-dark-brown m-0 mb-3.5 leading-snug">
                        Visi &amp; Misi Kami
                    </h2>
                    <p class="text-xs sm:text-sm md:text-[15px] text-text-medium leading-relaxed text-left sm:text-justify m-0 mb-4">
                        Visi kami adalah menjadikan produk Al-Fazza Bakery sebagai pilihan utama dan sajian favorit di setiap momen istimewa keluarga Anda.
                    </p>
                    <p class="text-xs sm:text-sm font-bold text-dark-brown m-0 mb-2.5">Misi kami adalah:</p>
                    <ul class="list-none p-0 m-0 space-y-2.5 text-xs sm:text-sm md:text-[15px] text-text-medium leading-relaxed">
                        <li class="flex items-start gap-2.5">
                            <i class="fa-solid fa-circle-check text-primary-brown mt-1 shrink-0 text-xs sm:text-sm"></i>
                            <span>Terus berinovasi mengembangkan produk roti dan kue yang berkualitas tinggi, bergizi, dan sehat dengan cita rasa autentik.</span>
                        </li>
                        <li class="flex items-start gap-2.5">
                            <i class="fa-solid fa-circle-check text-primary-brown mt-1 shrink-0 text-xs sm:text-sm"></i>
                            <span>Menggunakan bahan-bahan premium pilihan tanpa kompromi untuk menjaga standar rasa.</span>
                        </li>
                        <li class="flex items-start gap-2.5">
                            <i class="fa-solid fa-circle-check text-primary-brown mt-1 shrink-0 text-xs sm:text-sm"></i>
                            <span>Memberikan pelayanan pelanggan yang ramah, hangat, dan responsif layaknya keluarga sendiri.</span>
                        </li>
                    </ul>
                </div>
            </div>
        </section>

        <!-- Dosen Pengampu & Tim Pengembang -->
        <section class="pt-4">
            <div class="text-center mb-7 sm:mb-9">
                <span class="inline-flex items-center gap-1.5 bg-bg-cream text-primary-brown border border-primary-brown/25 px-3.5 py-1 rounded-full text-[11px] sm:text-xs font-bold tracking-wider uppercase mb-2.5">
                    <i class="fa-solid fa-graduation-cap"></i> Kredit Pengembangan
                </span>
                <h2 class="text-xl sm:text-2xl md:text-3xl font-extrabold text-dark-brown m-0 mb-2">Dosen Pengampu &amp; Tim Pengembang</h2>
                <p class="text-xs sm:text-sm md:text-base text-text-medium m-0 max-w-xl mx-auto leading-relaxed">
                    Platform web Al-Fazza Bakery ini dikembangkan atas bimbingan dosen pengampu bersama tim pengembang berikut.
                </p>
            </div>

            <!-- Kartu Dosen Pengampu -->
            <div class="max-w-lg mx-auto mb-6 sm:mb-8">
                <div class="bg-white rounded-2xl p-4 sm:p-6 shadow-[0_6px_20px_rgba(166,124,82,0.12)] border-2 border-primary-brown/30 flex flex-col sm:flex-row items-center text-center sm:text-left gap-3.5 sm:gap-4">
                    <div class="w-12 h-12 sm:w-14 sm:h-14 rounded-2xl bg-[#4a3728] text-[#f3dcc4] shrink-0 flex items-center justify-center text-xl sm:text-2xl shadow-sm">
                        <i class="fa-solid fa-chalkboard-user"></i>
                    </div>
                    <div class="min-w-0">
                        <span class="inline-block text-[10px] sm:text-[11px] font-bold uppercase tracking-wider text-primary-brown bg-bg-cream px-2.5 py-0.5 rounded-full mb-1">
                            Dosen Pengampu
                        </span>
                        <h3 class="text-base sm:text-lg md:text-xl font-extrabold text-dark-brown m-0 leading-snug break-words">
                            Dr. Muh. Asriadi AM, S.Pd., M.Pd.
                        </h3>
                    </div>
                </div>
            </div>

            <!-- Grid Tim Pengembang (1 kolom mobile, 2 kolom tablet, 4 kolom laptop/desktop) -->
            @php
                $devTeam = [
                    ['name' => 'Azka Fadhlan Ramadhan', 'initials' => 'AF'],
                    ['name' => 'Muhammad Haikal Akbar', 'initials' => 'MH'],
                    ['name' => 'Naufal Zahran Fadhlurrohman', 'initials' => 'NZ'],
                    ['name' => 'Rafi Ghazy Athallah', 'initials' => 'RG'],
                ];
            @endphp
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3.5 sm:gap-5">
                @foreach($devTeam as $member)
                    <div class="bg-white rounded-2xl p-4 sm:p-5 shadow-[0_4px_16px_rgba(166,124,82,0.08)] border border-border-cream hover:border-primary-brown/50 hover:-translate-y-0.5 transition-all duration-200 flex sm:flex-col items-center sm:text-center gap-3.5 sm:gap-0">
                        <div class="w-11 h-11 sm:w-14 sm:h-14 rounded-full bg-bg-cream border-2 border-primary-brown/30 text-[#4a3728] shrink-0 flex items-center justify-center font-extrabold text-sm sm:text-base tracking-wide sm:mb-3 shadow-xs">
                            {{ $member['initials'] }}
                        </div>
                        <div class="min-w-0 text-left sm:text-center">
                            <h4 class="text-sm sm:text-base font-bold text-dark-brown m-0 leading-snug break-words">
                                {{ $member['name'] }}
                            </h4>
                            <span class="inline-block mt-0.5 sm:mt-1.5 text-[11px] sm:text-xs font-semibold text-primary-brown">Tim Pengembang</span>
                        </div>
                    </div>
                @endforeach
            </div>
        </section>
    </div>
@endsection