import { useEffect, useRef } from 'react';
import { createPortal } from 'react-dom';

const WARNA_PERAYAAN = [
    '#fbbf24',
    '#f59e0b',
    '#34d399',
    '#10b981',
    '#38bdf8',
    '#f472b6',
    '#f87171',
    '#fde68a',
    '#ffffff',
];

/**
 * Efek perayaan (confetti & kembang api) saat hasil mencapai batas maksimal
 * faan/point. Dirender di atas modal dan tidak menangkap interaksi.
 */
export default function PerayaanMaksimal({ durasi = 4200 }) {
    const canvasRef = useRef(null);

    useEffect(() => {
        const canvas = canvasRef.current;

        if (!canvas || typeof window === 'undefined') {
            return undefined;
        }

        const ctx = canvas.getContext('2d');

        if (!ctx) {
            return undefined;
        }

        const kurangiGerakan = window.matchMedia?.('(prefers-reduced-motion: reduce)')?.matches;
        const partikel = [];
        const timers = [];
        let lebar = 0;
        let tinggi = 0;
        let rasio = 1;
        let rafId = null;
        let dihentikan = false;
        const mulai = performance.now();

        const ukur = () => {
            rasio = Math.min(window.devicePixelRatio || 1, 2);
            lebar = window.innerWidth;
            tinggi = window.innerHeight;
            canvas.width = Math.floor(lebar * rasio);
            canvas.height = Math.floor(tinggi * rasio);
            canvas.style.width = `${lebar}px`;
            canvas.style.height = `${tinggi}px`;
            ctx.setTransform(rasio, 0, 0, rasio, 0, 0);
        };

        const buatPartikel = (x, y, jumlah, kekuatan) => {
            for (let i = 0; i < jumlah; i += 1) {
                const sudut = Math.random() * Math.PI * 2;
                const kecepatan = (0.35 + Math.random() * 0.65) * kekuatan;

                partikel.push({
                    x,
                    y,
                    vx: Math.cos(sudut) * kecepatan,
                    vy: Math.sin(sudut) * kecepatan - 1.5,
                    ukuran: 5 + Math.random() * 7,
                    panjang: 8 + Math.random() * 10,
                    warna: WARNA_PERAYAAN[Math.floor(Math.random() * WARNA_PERAYAAN.length)],
                    rotasi: Math.random() * Math.PI * 2,
                    putaran: (Math.random() - 0.5) * 0.3,
                    bentuk: Math.random() > 0.35 ? 'pita' : 'bulat',
                    hidup: 1,
                });
            }
        };

        ukur();

        if (!kurangiGerakan) {
            buatPartikel(lebar * 0.5, tinggi * 0.42, 85, 12);
            timers.push(window.setTimeout(() => {
                if (!dihentikan) {
                    buatPartikel(lebar * 0.2, tinggi * 0.32, 55, 9.5);
                }
            }, 230));
            timers.push(window.setTimeout(() => {
                if (!dihentikan) {
                    buatPartikel(lebar * 0.8, tinggi * 0.32, 55, 9.5);
                }
            }, 430));
            timers.push(window.setTimeout(() => {
                if (!dihentikan) {
                    buatPartikel(lebar * 0.5, tinggi * 0.28, 70, 10.5);
                }
            }, 700));
        }

        const gambar = (sekarang) => {
            const berlalu = sekarang - mulai;
            const sisa = Math.max(0, Math.min(1, (durasi - berlalu) / 700));

            ctx.clearRect(0, 0, lebar, tinggi);

            for (let i = partikel.length - 1; i >= 0; i -= 1) {
                const p = partikel[i];

                p.vx *= 0.988;
                p.vy = p.vy * 0.988 + 0.26;
                p.x += p.vx;
                p.y += p.vy;
                p.rotasi += p.putaran;
                p.hidup = Math.max(0, p.hidup - 0.0045);

                if (p.y > tinggi + 40 || p.hidup <= 0) {
                    partikel.splice(i, 1);

                    continue;
                }

                ctx.save();
                ctx.globalAlpha = Math.min(1, p.hidup * 1.6) * sisa;
                ctx.translate(p.x, p.y);
                ctx.rotate(p.rotasi);
                ctx.fillStyle = p.warna;

                if (p.bentuk === 'pita') {
                    const kedip = 0.35 + Math.abs(Math.cos(p.rotasi * 1.4)) * 0.65;
                    ctx.fillRect(-p.ukuran / 2, -p.panjang / 2, p.ukuran, p.panjang * kedip);
                } else {
                    ctx.beginPath();
                    ctx.arc(0, 0, p.ukuran * 0.45, 0, Math.PI * 2);
                    ctx.fill();
                }

                ctx.restore();
            }

            if (!dihentikan && berlalu < durasi) {
                rafId = window.requestAnimationFrame(gambar);
            } else {
                ctx.clearRect(0, 0, lebar, tinggi);
            }
        };

        if (!kurangiGerakan) {
            rafId = window.requestAnimationFrame(gambar);
        }

        window.addEventListener('resize', ukur);

        return () => {
            dihentikan = true;
            timers.forEach((timer) => window.clearTimeout(timer));

            if (rafId !== null) {
                window.cancelAnimationFrame(rafId);
            }

            window.removeEventListener('resize', ukur);
        };
    }, [durasi]);

    if (typeof document === 'undefined') {
        return null;
    }

    return createPortal(
        <div className="pointer-events-none fixed inset-0 z-[90] overflow-hidden" aria-hidden="true">
            <div className="perayaan-kilau absolute inset-0 bg-[radial-gradient(circle_at_50%_38%,rgba(251,191,36,0.28),transparent_55%)]" />
            <canvas ref={canvasRef} className="absolute inset-0 h-full w-full" />
        </div>,
        document.body,
    );
}
