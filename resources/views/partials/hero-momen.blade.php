{{-- Slideshow momen sekolah di banner Home: foto berganti otomatis dengan gerak zoom pelan.
     Memakai $slides = [['url' => ..., 'judul' => ...], ...] (minimal 2 foto). --}}
<div class="hero-momen absolute inset-0" data-hero-momen role="img" aria-label="Momen kegiatan {{ $site['nama_sekolah'] }}">
    @foreach ($slides as $i => $s)
        <div class="hero-momen__slide {{ $i === 0 ? 'is-aktif' : '' }}" data-judul="{{ $s['judul'] }}">
            {{-- latar buram dari foto yang sama, agar poster tegak tidak menyisakan ruang kosong --}}
            <img src="{{ $s['url'] }}" alt="" aria-hidden="true" class="hero-momen__latar absolute inset-0 w-full h-full object-cover">
            <img src="{{ $s['url'] }}" alt="{{ $s['judul'] ?: 'Momen kegiatan sekolah' }}" class="hero-momen__foto absolute inset-0 w-full h-full object-contain"
                 @if ($i > 0) loading="lazy" @endif decoding="async">
        </div>
    @endforeach

    <p class="hero-momen__judul absolute left-3 right-3 bottom-3 sm:left-4 sm:bottom-4 z-10 max-w-[80%] truncate rounded-xl bg-white/90 border-2 border-navy px-3 py-1.5 font-display font-bold text-navy text-sm sm:text-base" data-judul-teks hidden></p>

    <div class="absolute right-3 bottom-4 z-10 flex gap-1.5" aria-hidden="true">
        @foreach ($slides as $i => $s)
            <span class="hero-momen__titik {{ $i === 0 ? 'is-aktif' : '' }}"></span>
        @endforeach
    </div>
</div>

<style>
    .hero-momen__slide { position: absolute; inset: 0; opacity: 0; transition: opacity 1s ease; overflow: hidden; }
    .hero-momen__slide.is-aktif { opacity: 1; z-index: 1; }
    .hero-momen__latar { filter: blur(18px); transform: scale(1.25); opacity: .55; }
    .hero-momen__slide.is-aktif .hero-momen__foto { animation: hero-momen-jalan 6.5s ease-out forwards; }
    @keyframes hero-momen-jalan { from { transform: scale(1); } to { transform: scale(1.06); } }
    .hero-momen__titik { width: .6rem; height: .6rem; border-radius: 9999px; background: rgba(255, 255, 255, .7); border: 2px solid #2b2140; transition: width .3s, background .3s; }
    .hero-momen__titik.is-aktif { width: 1.4rem; background: #ffc53d; }
    @media (prefers-reduced-motion: reduce) {
        .hero-momen__slide.is-aktif .hero-momen__foto { animation: none; }
    }
</style>

<script>
    (function () {
        var kotak = document.querySelector('[data-hero-momen]');
        if (!kotak) return;
        var slide = kotak.querySelectorAll('.hero-momen__slide');
        var titik = kotak.querySelectorAll('.hero-momen__titik');
        var teks = kotak.querySelector('[data-judul-teks]');
        var sekarang = 0, timer = null, jeda = 5000;

        function tampil(n) {
            slide[sekarang].classList.remove('is-aktif'); titik[sekarang].classList.remove('is-aktif');
            sekarang = n % slide.length;
            // mulai ulang animasi zoom pada foto yang baru tampil
            var img = slide[sekarang].querySelector('.hero-momen__foto'); img.style.animation = 'none'; void img.offsetWidth; img.style.animation = '';
            slide[sekarang].classList.add('is-aktif'); titik[sekarang].classList.add('is-aktif');
            var j = slide[sekarang].getAttribute('data-judul');
            teks.textContent = j || ''; teks.hidden = !j;
        }
        function mulai() { if (!timer) timer = setInterval(function () { tampil(sekarang + 1); }, jeda); }
        function henti() { clearInterval(timer); timer = null; }

        tampil(0);
        mulai();
        kotak.addEventListener('mouseenter', henti);
        kotak.addEventListener('mouseleave', mulai);
        document.addEventListener('visibilitychange', function () { document.hidden ? henti() : mulai(); });
    })();
</script>
