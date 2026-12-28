import { Head, Link, router, usePage } from '@inertiajs/react';
import { useCallback, useEffect, useMemo, useRef, useState } from 'react';
import PilihAturanModal from '../../Components/PilihAturanModal';
import PilihanJokerOrama, { GLIF_KARTU_JOKER } from '../../Components/PilihanJokerOrama';
import ScanQrTeman from '../../Components/ScanQrTeman';
import UserLayout from '../../Layouts/UserLayout';

function ambilXsrfToken() {
    const cookie = document.cookie
        .split('; ')
        .find((baris) => baris.startsWith('XSRF-TOKEN='));

    return cookie ? decodeURIComponent(cookie.split('=').slice(1).join('=')) : '';
}

const KUNCI_KODE_BOOKING = 'mahjong_kode_booking';

const BATAS_RIWAYAT_TAMPIL = 5;

const POSISI_DUDUK = [
    { value: 'z1', label: 'Timur', hanzi: '東' },
    { value: 'z2', label: 'Selatan', hanzi: '南' },
    { value: 'z3', label: 'Barat', hanzi: '西' },
    { value: 'z4', label: 'Utara', hanzi: '北' },
];

function KartuMahjongRiwayat({ code, label = null, ringkas = true }) {
    const kode = String(code ?? '');
    const grup = [
        { key: 'w', nama: 'Wan', aksen: 'bg-rose-500', glif: 'text-rose-700' },
        { key: 't', nama: 'Tong', aksen: 'bg-sky-500', glif: 'text-sky-700' },
        { key: 'b', nama: 'Bambu', aksen: 'bg-emerald-600', glif: 'text-emerald-700' },
        { key: 'z', nama: 'Honor', aksen: 'bg-violet-600', glif: 'text-violet-700' },
        { key: 'f', nama: 'Bunga', aksen: 'bg-fuchsia-600', glif: 'text-fuchsia-700' },
        { key: 'j', nama: 'Joker', aksen: 'bg-amber-500', glif: 'text-amber-700' },
    ].find((item) => item.key === kode?.[0]) ?? { aksen: 'bg-slate-400', glif: 'text-slate-700' };

    const glif = (() => {
        if (kode === 'j' || kode === 'joker') {
            return 'J';
        }

        if (['w', 't', 'b'].includes(kode?.[0])) {
            return kode.slice(1);
        }

        const glyphTile = GLIF_KARTU_JOKER[kode] ?? String.fromCodePoint(0x1F02B);
        // Untuk z5, paksa tampilan teks supaya tidak berubah jadi emoji warna.
        return kode === 'z5' ? `${glyphTile}\uFE0E` : glyphTile;
    })();

    return (
        <span
            title={label ?? kode}
            className={`relative flex select-none flex-col items-center justify-center overflow-hidden rounded-[7px] border border-[#d8cfb6] bg-gradient-to-b from-[#fffef8] via-[#f7f1de] to-[#e4d9bd] shadow-[inset_0_1px_0_rgba(255,255,255,0.95),0_3px_0_#bfb395,0_4px_10px_-5px_rgba(15,23,42,0.45)] ${
                ringkas ? 'h-12 w-9 px-0.5 py-1' : 'aspect-[2/3] w-full px-1 py-1.5'
            }`}
        >
            <span className={`pointer-events-none absolute inset-x-1 top-1 h-1 rounded-full ${grup.aksen} opacity-80`} />
            <span className="pointer-events-none absolute inset-[3px] rounded-[4px] border border-white/70 ring-1 ring-[#d8cfb6]/70" />
            <span className={`pointer-events-none relative mt-1.5 font-sans leading-none ${grup.glif} ${ringkas ? 'text-xl' : 'text-[28px]'} ${['w', 't', 'b'].includes(kode?.[0]) ? 'font-black tracking-tight' : ''}`}>
                {glif}
            </span>
            {!ringkas && <span className="relative mt-auto truncate text-[8px]">{label ?? kode}</span>}
        </span>
    );
}

function formatTanggal(value) {
    if (!value) {
        return '-';
    }

    return new Intl.DateTimeFormat('id-ID', {
        dateStyle: 'medium',
        timeStyle: 'short',
    }).format(new Date(value));
}

function ScanIcon({ className = 'h-5 w-5' }) {
    return (
        <svg xmlns="http://www.w3.org/2000/svg" className={className} fill="none" viewBox="0 0 24 24" strokeWidth={1.8} stroke="currentColor">
            <path strokeLinecap="round" strokeLinejoin="round" d="M6.827 6.175A2.31 2.31 0 0 1 5.186 7.23c-.38.054-.757.112-1.134.175C2.999 7.58 2.25 8.507 2.25 9.574V18a2.25 2.25 0 0 0 2.25 2.25h15A2.25 2.25 0 0 0 21.75 18V9.574c0-1.067-.75-1.994-1.802-2.169a47.865 47.865 0 0 0-1.134-.175 2.31 2.31 0 0 1-1.64-1.055l-.822-1.316a2.192 2.192 0 0 0-1.736-1.039 48.774 48.774 0 0 0-5.232 0 2.192 2.192 0 0 0-1.736 1.039l-.821 1.316Z" />
            <path strokeLinecap="round" strokeLinejoin="round" d="M16.5 12.75a4.5 4.5 0 1 1-9 0 4.5 4.5 0 0 1 9 0Z" />
        </svg>
    );
}

function BookIcon({ className = 'h-5 w-5' }) {
    return (
        <svg xmlns="http://www.w3.org/2000/svg" className={className} fill="none" viewBox="0 0 24 24" strokeWidth={1.8} stroke="currentColor">
            <path strokeLinecap="round" strokeLinejoin="round" d="M12 6.042A8.967 8.967 0 0 0 6 3.75c-1.052 0-2.062.18-3 .512v14.25A8.987 8.987 0 0 1 6 18c2.305 0 4.408.866 6 2.292m0-14.25a8.966 8.966 0 0 1 6-2.292c1.052 0 2.062.18 3 .512v14.25A8.987 8.987 0 0 0 18 18a8.967 8.967 0 0 0-6 2.292m0-14.25v14.25" />
        </svg>
    );
}

function StarIcon({ className = 'h-5 w-5' }) {
    return (
        <svg xmlns="http://www.w3.org/2000/svg" className={className} fill="none" viewBox="0 0 24 24" strokeWidth={1.8} stroke="currentColor">
            <path strokeLinecap="round" strokeLinejoin="round" d="M11.48 3.499a.562.562 0 0 1 1.04 0l2.125 5.111a.563.563 0 0 0 .475.345l5.518.442c.499.04.701.663.321.988l-4.204 3.602a.563.563 0 0 0-.182.557l1.285 5.385a.562.562 0 0 1-.84.61l-4.725-2.885a.562.562 0 0 0-.586 0L6.982 20.54a.562.562 0 0 1-.84-.61l1.285-5.386a.562.562 0 0 0-.182-.557l-4.204-3.602a.563.563 0 0 1 .321-.988l5.518-.442a.563.563 0 0 0 .475-.345L11.48 3.5Z" />
        </svg>
    );
}

function UsersIcon({ className = 'h-5 w-5' }) {
    return (
        <svg xmlns="http://www.w3.org/2000/svg" className={className} fill="none" viewBox="0 0 24 24" strokeWidth={1.8} stroke="currentColor">
            <path strokeLinecap="round" strokeLinejoin="round" d="M15 19.128a9.38 9.38 0 0 0 2.625.372 9.337 9.337 0 0 0 4.121-.952 4.125 4.125 0 0 0-7.533-2.493M15 19.128v-.003c0-1.113-.285-2.16-.786-3.07M15 19.128v.106A12.318 12.318 0 0 1 8.624 21c-2.331 0-4.512-.645-6.374-1.766l-.001-.109a6.375 6.375 0 0 1 11.964-3.07M12 6.375a3.375 3.375 0 1 1-6.75 0 3.375 3.375 0 0 1 6.75 0Zm8.25 2.25a2.625 2.625 0 1 1-5.25 0 2.625 2.625 0 0 1 5.25 0Z" />
        </svg>
    );
}

function LangkahBadge({ nomor, aktif }) {
    return (
        <span className={`flex h-5 w-5 shrink-0 items-center justify-center rounded-full text-[9px] font-black ${aktif ? 'bg-emerald-600 text-white' : 'bg-slate-200 text-slate-500'
            }`}>
            {nomor}
        </span>
    );
}

export default function Point({
    pengguna,
    points = 0,
    pendingScan = null,
    menungguScan = null,
    riwayat = [],
    aturanMain = null,
    chickenScoring = 'Chow 1 point · Pung 2 point · Kong 1 point · Own Flowers 1 point · Own Season 1 point',
    hkMinFaan = 3,
    hkMaxFaan = 13,
    pbMinPoint = 0,
    pbMaxPoint = null,
    faanValues = {},
    aturanPoint = { tersedia: true, nama: null, mode: 'hk' },
    pembayaranPratinjau = null,
    daftarAturan = [],
    temanBermain = [],
    daftarMain = [],
    kodeBookingGrup = null,
    batasTeman = 3,
    kapasitasMeja = 4,
    pengaturanScanPoint = null,
}) {
    const { flash, errors } = usePage().props;
    const modePenilaian = ['chicken', 'pb_orama', 'mcr'].includes(aturanPoint?.mode) ? aturanPoint.mode : 'hk';
    const modeFaan = modePenilaian === 'hk' || modePenilaian === 'pb_orama' || modePenilaian === 'mcr';
    const labelMode =
        modePenilaian === 'hk'
            ? 'HK Klasik'
            : modePenilaian === 'pb_orama'
                ? 'PB ORAMA'
                : modePenilaian === 'mcr'
                    ? 'MCR (Chinese Official)'
                    : 'Chicken Hand';
    const satuanNilai = modePenilaian === 'pb_orama' ? 'point' : 'faan';
    const totalPembayaranPending = pembayaranPratinjau?.total ?? 0;
    const wajibKodeBooking = pengaturanScanPoint?.wajib_kode_booking ?? true;
    const toleransiMenit = Number(pengaturanScanPoint?.toleransi_menit ?? 30);
    const fileRef = useRef(null);

    const [kodeBooking, setKodeBooking] = useState(() => {
        if (pendingScan?.kode_booking) {
            return String(pendingScan.kode_booking);
        }

        if (typeof window === 'undefined') {
            return kodeBookingGrup?.kode ?? '';
        }

        return window.localStorage.getItem(KUNCI_KODE_BOOKING) || kodeBookingGrup?.kode || '';
    });
    const [modalKodeTerbuka, setModalKodeTerbuka] = useState(false);
    const [memeriksaKode, setMemeriksaKode] = useState(false);
    const [galatKode, setGalatKode] = useState('');
    const [tujuanScan, setTujuanScan] = useState('foto');
    const [mengunggah, setMengunggah] = useState(false);
    const [memprosesManual, setMemprosesManual] = useState(false);

    const [seatWind, setSeatWind] = useState(pendingScan?.seat_wind ?? '');
    const [roundWind, setRoundWind] = useState(pendingScan?.round_wind ?? 'z1');
    const [wizardTerbuka, setWizardTerbuka] = useState(false);
    const [langkahWizard, setLangkahWizard] = useState(1);
    const [pemenangId, setPemenangId] = useState(
        pendingScan?.id_pemenang ? String(pendingScan.id_pemenang) : String(pengguna?.id ?? ''),
    );
    const [sumberKemenangan, setSumberKemenangan] = useState(pendingScan?.sumber_kemenangan ?? 'tarik_sendiri');
    const [jokerKind, setJokerKind] = useState(pendingScan?.joker_kind ?? 'none');
    const [pembuangId, setPembuangId] = useState(
        pendingScan?.id_pembuang ? String(pendingScan.id_pembuang) : '',
    );
    const [modalAturanMainTerbuka, setModalAturanMainTerbuka] = useState(false);
    const [filterAturanRiwayat, setFilterAturanRiwayat] = useState('');
    const [filterAturanModalTerbuka, setFilterAturanModalTerbuka] = useState(false);
    const [riwayatTerpilih, setRiwayatTerpilih] = useState(null);
    const [tampilkanSemuaRiwayat, setTampilkanSemuaRiwayat] = useState(false);

    const [modalTemanTerbuka, setModalTemanTerbuka] = useState(false);
    const [scanTemanTerbuka, setScanTemanTerbuka] = useState(false);
    const [kodeTeman, setKodeTeman] = useState('');
    const [galatTeman, setGalatTeman] = useState('');
    const [menambahTeman, setMenambahTeman] = useState(false);

    const riwayatAman = Array.isArray(riwayat) ? riwayat : [];
    const daftarAturanAman = Array.isArray(daftarAturan) ? daftarAturan : [];

    const nilaiPilihanAturan = (item) => String(item.id ?? item.kode ?? item.nama ?? '');
    const pilihanAturanRiwayat = (() => {
        const peta = new Map();

        const tambah = (item) => {
            if (!item) {
                return;
            }

            const kunci = nilaiPilihanAturan(item) || String(item.nama ?? '');
            if (kunci === '') {
                return;
            }

            peta.set(kunci, item);
        };

        daftarAturanAman.forEach(tambah);
        riwayatAman.forEach((item) => tambah({
            id: item.aturan_id ?? item.id_aturanmahjong ?? null,
            kode: item.aturan_kode ?? null,
            nama: item.aturan_nama ?? item.aturan_main ?? null,
            sistem_penilaian: item.sistem_penilaian ?? item.scoring_mode ?? null,
        }));

        return Array.from(peta.values()).sort((a, b) => String(a.nama ?? '').localeCompare(String(b.nama ?? '')));
    })();

    const cocokAturanRiwayat = (item, filter) => {
        if (filter === '') {
            return true;
        }

        return [
            item.aturan_id,
            item.id_aturanmahjong,
            item.aturan_kode,
            item.aturan_main,
            item.aturan_nama,
            item.kode ? item.kode : null,
            item.nama ? item.nama : null,
        ].some((nilai) => nilai !== null && nilai !== undefined && String(nilai) === filter);
    };

    const riwayatTersaring = riwayatAman.filter((item) => cocokAturanRiwayat(item, filterAturanRiwayat));
    const riwayatTampil = tampilkanSemuaRiwayat
        ? riwayatTersaring
        : riwayatTersaring.slice(0, BATAS_RIWAYAT_TAMPIL);
    const adaRiwayatTersembunyi = riwayatTersaring.length > BATAS_RIWAYAT_TAMPIL;

    const pilihFilterAturanRiwayat = (nilai) => {
        setFilterAturanRiwayat(String(nilai ?? ''));
        setTampilkanSemuaRiwayat(false);
    };

    const filterAturanModalOptions = [
        { value: '', label: 'Semua aturan mahjong', kode: null, sistem: null, keterangan: 'Tampilkan semua aturan' },
        ...pilihanAturanRiwayat.map((item) => ({
            value: nilaiPilihanAturan(item),
            label: String(item.nama ?? 'Aturan mahjong'),
            kode: item.kode ?? null,
            sistem: item.sistem_penilaian ?? null,
            keterangan: item.kode ? `Kode aturan ${item.kode}` : null,
        })),
    ];

    useEffect(() => {
        setSeatWind(pendingScan?.seat_wind ?? '');
        setRoundWind(pendingScan?.round_wind ?? 'z1');
        setPemenangId(pendingScan?.id_pemenang ? String(pendingScan.id_pemenang) : String(pengguna?.id ?? ''));
        setSumberKemenangan(pendingScan?.sumber_kemenangan ?? 'tarik_sendiri');
        setJokerKind(pendingScan?.joker_kind ?? 'none');
        setPembuangId(pendingScan?.id_pembuang ? String(pendingScan.id_pembuang) : '');
    }, [
        pengguna?.id,
        pendingScan?.id,
        pendingScan?.seat_wind,
        pendingScan?.round_wind,
        pendingScan?.id_pemenang,
        pendingScan?.sumber_kemenangan,
        pendingScan?.id_pembuang,
        pendingScan?.joker_kind,
    ]);

    const bukaModalKode = (tujuan = 'foto') => {
        setTujuanScan(tujuan);
        setGalatKode('');
        setModalKodeTerbuka(true);
    };

    const simpanKodeBooking = (kode) => {
        setKodeBooking(kode);

        if (typeof window !== 'undefined') {
            window.localStorage.setItem(KUNCI_KODE_BOOKING, kode);
        }
    };

    const kodeGrup = String(kodeBookingGrup?.kode ?? '').trim();
    const memakaiKodeGrup = kodeGrup !== '' && kodeBooking.trim().toUpperCase() === kodeGrup.toUpperCase();

    useEffect(() => {
        if (kodeGrup === '' || pendingScan?.kode_booking) {
            return;
        }

        if (kodeBooking.trim().toUpperCase() === kodeGrup.toUpperCase()) {
            return;
        }

        // Kalau kode dari grup teman masih berlaku, pakai otomatis supaya
        // anggota yang ditambahkan tidak perlu mengetik ulang. Kode lama yang
        // tersimpan di perangkat akan diperbarui. User tetap bisa menggantinya.
        if (kodeBookingGrup?.valid || kodeBooking.trim() === '') {
            simpanKodeBooking(kodeGrup);
        }
    }, [kodeGrup, kodeBookingGrup?.valid, kodeBooking, pendingScan?.kode_booking]);

    const pilihAturanMain = (nilai) => {
        if (!pendingScan) {
            return;
        }

        const aturanMain = String(nilai ?? '').trim();

        if (aturanMain === '') {
            return;
        }

        router.post(
            `/point/scan/${pendingScan.id}/aturan-main`,
            { aturan_main: aturanMain },
            { preserveScroll: true },
        );
    };

    const periksaKodeBooking = async (kode) => {
        const response = await fetch('/point/cek-booking', {
            method: 'POST',
            credentials: 'same-origin',
            headers: {
                Accept: 'application/json',
                'Content-Type': 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
                'X-XSRF-TOKEN': ambilXsrfToken(),
            },
            body: JSON.stringify({ kode_booking: kode }),
        });
        const hasil = await response.json().catch(() => ({}));

        return {
            valid: response.ok && Boolean(hasil.valid),
            message: hasil.message || 'Kode booking tidak valid.',
        };
    };

    const dataOpsi = () => ({
        seat_wind: seatWind || '',
        round_wind: roundWind || 'z1',
        self_draw: sumberKemenangan === 'tarik_sendiri' ? 1 : 0,
        concealed: 0,
        no_flowers: 0,
        last_tile: 0,
        robbing_kong: 0,
        kong_replacement: 0,
        single_wait: 0,
        fully_exposed: 0,
        joker_kind: jokerKind || 'none',
    });

    const metadataKemenangan = () => ({
        pemenang_id: pemenangId || String(pengguna?.id ?? ''),
        sumber_kemenangan: sumberKemenangan === 'makan_buangan' ? 'makan_buangan' : 'tarik_sendiri',
        ...(sumberKemenangan === 'makan_buangan' && pembuangId ? { id_pembuang: String(pembuangId) } : {}),
    });

    const daftarMeja = useMemo(() => {
        const sumber = daftarMain.length > 0
            ? daftarMain
            : pengguna
                ? [{
                    id: 'kamu',
                    kode_user: pengguna.kode_user ?? '-',
                    nama: [pengguna.nama_depan, pengguna.nama_balakang].filter(Boolean).join(' ') || 'Kamu',
                    avatar: pengguna.avatar ?? null,
                    points: Number(pengguna.points ?? 0),
                    kamu: true,
                    bisa_dihapus: false,
                }]
                : [];

        const anggota = sumber.map((item) => ({
            id: item.id ?? item.kode_user,
            id_pengguna: String(item.id_pengguna ?? (item.kamu ? pengguna?.id ?? '' : '')),
            kode_user: item.kode_user ?? '-',
            nama: item.nama || item.kode_user || '-',
            avatar: item.avatar ?? null,
            points: Number(item.points ?? 0),
            kamu: Boolean(item.kamu),
            bisa_dihapus: Boolean(item.bisa_dihapus),
            kursiKosong: false,
        }));

        for (let nomor = anggota.length + 1; nomor <= kapasitasMeja; nomor += 1) {
            anggota.push({
                id: `kosong-${nomor}`,
                id_pengguna: '',
                kode_user: '-',
                nama: `Kursi ${nomor}`,
                avatar: null,
                points: 0,
                kamu: false,
                bisa_dihapus: false,
                kursiKosong: true,
            });
        }

        return anggota;
    }, [daftarMain, kapasitasMeja, pengguna]);

    const anggotaMeja = useMemo(
        () => daftarMeja.filter((item) => !item.kursiKosong),
        [daftarMeja],
    );

    const jumlahAnggota = anggotaMeja.length;
    const temanPenuh = temanBermain.length >= batasTeman;
    const mejaPenuh = jumlahAnggota >= kapasitasMeja;

    useEffect(() => {
        if (pembuangId !== '' && pembuangId === pemenangId) {
            setPembuangId('');
        }
    }, [pembuangId, pemenangId]);

    const namaAnggota = (id) => {
        const anggota = anggotaMeja.find((item) => String(item.id_pengguna ?? item.id ?? '') === String(id));

        return anggota?.nama ?? '-';
    };

    const ringkasanPemenang = sumberKemenangan === 'makan_buangan' && pembuangId
        ? `${namaAnggota(pemenangId)} · makan buangan ${namaAnggota(pembuangId)}`
        : `${namaAnggota(pemenangId)} · tarik sendiri`;

    const ringkasanSumber = sumberKemenangan === 'makan_buangan' && pembuangId
        ? `Makan buangan ${namaAnggota(pembuangId)}`
        : 'Tarik sendiri dari dinding';

    /**
     * Kode booking divalidasi sekali, lalu dipakai untuk scan foto maupun manual.
     */
    const lanjutDenganKode = async (kode, tujuan = 'foto') => {
        const kodeBersih = kode.trim();

        if (kodeBersih === '' && wajibKodeBooking) {
            setGalatKode('Kode booking wajib diisi sebelum scan point.');

            return;
        }

        if (kodeBersih === '' && !wajibKodeBooking) {
            setModalKodeTerbuka(false);

            if (tujuan === 'manual') {
                setMemprosesManual(true);
                router.post('/point/scan/manual', {
                    kode_booking: '',
                    ...dataOpsi(),
                    ...metadataKemenangan(),
                }, {
                    preserveScroll: true,
                    onFinish: () => setMemprosesManual(false),
                });
            } else {
                setTimeout(() => fileRef.current?.click(), 0);
            }

            return;
        }

        setMemeriksaKode(true);
        setGalatKode('');

        try {
            const hasil = await periksaKodeBooking(kodeBersih);

            if (!hasil.valid) {
                setGalatKode(hasil.message);
                setModalKodeTerbuka(true);

                return;
            }

            simpanKodeBooking(kodeBersih);
            setModalKodeTerbuka(false);

            if (tujuan === 'manual') {
                setMemprosesManual(true);
                router.post('/point/scan/manual', {
                    kode_booking: kodeBersih,
                    ...dataOpsi(),
                    ...metadataKemenangan(),
                }, {
                    preserveScroll: true,
                    onFinish: () => setMemprosesManual(false),
                });
            } else {
                setTimeout(() => fileRef.current?.click(), 0);
            }
        } catch {
            setGalatKode('Gagal memeriksa kode booking. Periksa koneksi lalu coba lagi.');
            setModalKodeTerbuka(true);
        } finally {
            setMemeriksaKode(false);
        }
    };

    const bukaScan = () => {
        if (!wajibKodeBooking) {
            setTujuanScan('foto');
            lanjutDenganKode('', 'foto');

            return;
        }

        const kode = kodeBooking.trim();

        if (!kode) {
            bukaModalKode('foto');

            return;
        }

        setTujuanScan('foto');
        lanjutDenganKode(kode, 'foto');
    };

    const mulaiManual = () => {
        if (!aturanPoint?.tersedia || !seatWind || !pemenangId) {
            return;
        }

        if (!wajibKodeBooking) {
            setTujuanScan('manual');
            lanjutDenganKode('', 'manual');

            return;
        }

        const kode = kodeBooking.trim();

        if (!kode) {
            bukaModalKode('manual');

            return;
        }

        setTujuanScan('manual');
        lanjutDenganKode(kode, 'manual');
    };

    const lanjutkanScan = (event) => {
        event.preventDefault();
        lanjutDenganKode(kodeBooking, tujuanScan);
    };

    const pilihFoto = (event) => {
        const file = event.target.files?.[0];

        if (!aturanPoint?.tersedia || !file) {
            event.target.value = '';

            return;
        }

        if (!kodeBooking.trim() && wajibKodeBooking) {
            event.target.value = '';
            bukaModalKode('foto');

            return;
        }

        if (!seatWind || !pemenangId) {
            event.target.value = '';

            return;
        }

        setMengunggah(true);

        const formData = new FormData();
        formData.append('image', file);

        if (wajibKodeBooking && kodeBooking.trim() !== '') {
            formData.append('kode_booking', kodeBooking.trim());
        }

        Object.entries({ ...dataOpsi(), ...metadataKemenangan() }).forEach(([kunci, nilai]) => {
            if (nilai !== null && nilai !== undefined && nilai !== '') {
                formData.append(kunci, nilai);
            }
        });

        router.post('/point/scan', formData, {
            forceFormData: true,
            preserveScroll: true,
            onFinish: () => {
                setMengunggah(false);
                event.target.value = '';
            },
        });
    };

    const bukaWizardPemenang = () => {
        setLangkahWizard(1);
        setWizardTerbuka(true);
    };

    const bukaWizardSumber = () => {
        setLangkahWizard(2);
        setWizardTerbuka(true);
    };

    const tambahTeman = useCallback(
        (kode) => new Promise((resolve) => {
            const kodeBookingTeman = wajibKodeBooking ? kodeBooking.trim() : '';

            if (wajibKodeBooking && kodeBookingTeman === '') {
                const pesan = 'Kode booking wajib diisi sebelum menambah teman.';

                setGalatTeman(pesan);
                resolve({ ok: false, message: pesan });

                return;
            }

            setMenambahTeman(true);
            setGalatTeman('');

            router.post(
                '/point/teman',
                {
                    kode_user: kode,
                    ...(kodeBookingTeman !== '' ? { kode_booking: kodeBookingTeman } : {}),
                },
                {
                    preserveScroll: true,
                    onSuccess: () => {
                        setModalTemanTerbuka(false);
                        setKodeTeman('');

                        if (kodeBookingTeman !== '') {
                            simpanKodeBooking(kodeBookingTeman);
                        }

                        resolve({ ok: true });
                    },
                    onError: (galat) => {
                        const pesan = galat?.kode_user || galat?.kode_booking || 'Gagal menambahkan teman bermain.';

                        setGalatTeman(pesan);
                        resolve({ ok: false, message: pesan });
                    },
                    onFinish: () => setMenambahTeman(false),
                },
            );
        }),
        [kodeBooking, wajibKodeBooking],
    );

    const hapusTeman = useCallback((item) => {
        router.delete(`/point/teman/${item.id}`, { preserveScroll: true });
    }, []);

    const tutupScanTeman = useCallback(() => setScanTemanTerbuka(false), []);

    const pesanGalat = errors?.image
        || errors?.kode_booking
        || errors?.seat_wind
        || errors?.pemenang_id
        || errors?.sumber_kemenangan
        || errors?.id_pembuang;

    const bisaScan = aturanPoint?.tersedia && Boolean(seatWind) && Boolean(pemenangId);
    const memindaiKartu = mengunggah || memprosesManual;
    const sedangProsesScan = memindaiKartu || memeriksaKode;
    const judulLoadingScan = memeriksaKode
        ? 'Memeriksa kode booking'
        : memprosesManual
            ? 'Memproses scan manual'
            : 'Memindai kartu...';
    const keteranganLoadingScan = memeriksaKode
        ? 'Memastikan kode booking masih berlaku sebelum scan dimulai.'
        : memprosesManual
            ? 'Menyiapkan susunan kartu untuk dihitung. Mohon tunggu sebentar.'
            : 'Foto sedang diunggah dan susunan kartu dibaca sistem. Mohon tunggu beberapa detik.';

    return (
        <>
            <Head title="Point Mahjong" />

            <header className="relative overflow-hidden rounded-b-[2rem] bg-gradient-to-br from-emerald-600 to-emerald-800 px-5 pb-12 pt-6 text-white">
                <div className="pointer-events-none absolute -right-10 -top-12 h-40 w-40 rounded-full bg-white/10" />
                <div className="pointer-events-none absolute -bottom-16 -left-10 h-40 w-40 rounded-full bg-white/5" />
                <div className="relative">
                    <Link href="/profil" className="inline-flex items-center gap-1.5 text-xs font-semibold text-emerald-100 transition hover:text-white">
                        <svg xmlns="http://www.w3.org/2000/svg" className="h-4 w-4" fill="none" viewBox="0 0 24 24" strokeWidth={2} stroke="currentColor">
                            <path strokeLinecap="round" strokeLinejoin="round" d="M15.75 19.5 8.25 12l7.5-7.5" />
                        </svg>
                        Profil
                    </Link>

                    <div className="mt-4 flex items-end justify-between gap-3">
                        <div>
                            <p className="text-xs font-medium uppercase tracking-wide text-emerald-100">Total Point Mahjong</p>
                            <p className="mt-1 text-4xl font-black leading-none">{points}</p>
                            <p className="mt-1.5 text-[11px] text-emerald-100">Point terkumpul dari winning hand</p>
                        </div>
                        <span className="flex h-16 w-16 items-center justify-center rounded-2xl bg-white/15 ring-4 ring-white/10">
                            <StarIcon className="h-8 w-8" />
                        </span>
                    </div>
                </div>
            </header>

            <div className="relative -mt-7 space-y-4 px-5 pb-8">
                {flash?.success && (
                    <div className="rounded-2xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-xs font-medium leading-relaxed text-emerald-700">
                        {flash.success}
                    </div>
                )}

                {flash?.error && (
                    <div className="rounded-2xl border border-rose-200 bg-rose-50 px-4 py-3 text-xs font-medium leading-relaxed text-rose-700">
                        {flash.error}
                    </div>
                )}

                {pesanGalat && (
                    <div className="rounded-2xl border border-rose-200 bg-rose-50 px-4 py-3 text-xs font-medium leading-relaxed text-rose-700">
                        {pesanGalat}
                    </div>
                )}

                {!aturanPoint?.tersedia && (
                    <div className="rounded-2xl border border-rose-200 bg-rose-50 px-4 py-3 text-xs leading-relaxed text-rose-700">
                        <p className="font-bold">Aturan point belum dikonfigurasi.</p>
                        <p className="mt-0.5">
                            Scan point dinonaktifkan sampai admin mengaktifkan satu aturan mahjong dan melengkapi aturan dasar faan serta faan hand.
                        </p>
                    </div>
                )}

                {pendingScan && aturanMain && (
                    <section className="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
                        <div className="flex items-start gap-3 px-4 pt-4">
                            <span className="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-violet-50 text-violet-600">
                                <BookIcon className="h-5 w-5" />
                            </span>
                            <div className="min-w-0 flex-1">
                                <h2 className="text-sm font-bold text-slate-800">Aturan main</h2>
                                <p className="mt-1 text-xs leading-relaxed text-slate-500">
                                    {aturanMain.can_change
                                        ? 'Pilih aturan main yang berlaku untuk sesi ini.'
                                        : aturanMain.current
                                            ? 'Aturan main sudah ditetapkan dan tidak dapat diubah.'
                                            : aturanMain.mode === 'tetap'
                                                ? 'Aturan main sudah ditetapkan untuk meja ini.'
                                                : 'Aturan main mengikuti pengaturan venue/meja.'}
                                </p>
                            </div>
                            {aturanMain.can_change && (
                                <span className="shrink-0 rounded-full bg-violet-50 px-2.5 py-1 text-[9px] font-bold uppercase tracking-wide text-violet-700 ring-1 ring-violet-100">
                                    Bisa diubah
                                </span>
                            )}
                        </div>

                        <div className="px-4 pb-4 pt-3">
                            {aturanMain.can_change ? (
                                <button
                                    type="button"
                                    onClick={() => setModalAturanMainTerbuka(true)}
                                    className="flex w-full items-center gap-3 rounded-xl border border-slate-200 bg-white px-3 py-2.5 text-left shadow-sm transition hover:border-violet-300 hover:bg-violet-50/50 focus:outline-none focus-visible:ring-2 focus-visible:ring-violet-500/40 focus-visible:ring-offset-2"
                                >
                                    <span className="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-violet-50 text-violet-600">
                                        <BookIcon className="h-4 w-4" />
                                    </span>
                                    <span className="min-w-0 flex-1">
                                        <span className="block truncate text-sm font-semibold text-slate-800">
                                            {aturanMain.current || 'Pilih aturan main...'}
                                        </span>
                                        <span className="mt-0.5 block truncate text-[10px] font-medium text-slate-400">
                                            {aturanMain.options?.length > 0
                                                ? `${aturanMain.options.length} pilihan · Ketuk untuk mengubah`
                                                : 'Ketuk untuk menulis aturan main'}
                                        </span>
                                    </span>
                                    <span className="shrink-0 rounded-lg bg-violet-600 px-3 py-2 text-[10px] font-bold text-white transition hover:bg-violet-700">
                                        Pilih
                                    </span>
                                </button>
                            ) : (
                                <div className="rounded-xl border border-slate-100 bg-slate-50/60 px-3 py-2.5">
                                    <p className="text-sm font-semibold text-slate-800">
                                        {aturanMain.current || aturanMain.fixed || 'Aturan belum ditentukan (mengikuti pengaturan venue/meja).'}
                                    </p>
                                </div>
                            )}
                        </div>
                    </section>
                )}

                {menungguScan && (
                    <div className="rounded-2xl border border-amber-200 bg-amber-50 px-4 py-3 shadow-sm">
                        <p className="text-[10px] font-bold uppercase tracking-wide text-amber-700">
                            Menunggu persetujuan admin
                        </p>
                        <p className="mt-1 text-xs leading-relaxed text-amber-800">
                            Klaim <span className="font-bold">+{menungguScan.points ?? 0} point</span>
                            {menungguScan.kode_booking ? ` untuk booking ${menungguScan.kode_booking}` : ''} sudah dikirim.
                            Point baru masuk ke akun setelah admin menyetujuinya.
                        </p>
                    </div>
                )}

                {pendingScan && (
                    <Link
                        href="/point/hasil"
                        className="flex items-center justify-between gap-3 rounded-2xl border border-fuchsia-200 bg-gradient-to-r from-fuchsia-50 to-white px-4 py-3 shadow-sm transition hover:border-fuchsia-300 hover:shadow"
                    >
                        <span className="min-w-0">
                            <span className="block text-[10px] font-bold uppercase tracking-wide text-fuchsia-700">
                                {modePenilaian === 'pb_orama' || modePenilaian === 'chicken'
                                    ? 'Hasil point menunggu diperiksa'
                                    : 'Hasil faan menunggu diperiksa'}
                            </span>
                            <span className="mt-0.5 block truncate text-xs font-semibold text-slate-700">
                                {modePenilaian === 'hk'
                                    ? `${pendingScan.faan ?? 0} faan · ${pendingScan.points ?? 0} point`
                                    : modePenilaian === 'pb_orama'
                                        ? `${pendingScan.points ?? 0} point · PB ORAMA`
                                        : modePenilaian === 'mcr'
                                            ? `${pendingScan.faan ?? 0} fan · ${pendingScan.is_winning_hand ? 'MCR' : 'belum 8 fan'}${pembayaranPratinjau ? ` · +${totalPembayaranPending} point` : ''}`
                                            : pembayaranPratinjau
                                            ? `${pendingScan.faan ?? 0} faan · ${pembayaranPratinjau.tanpa_minus
                                                ? `${pembayaranPratinjau.jenis === 'makan_buangan' ? 'HU' : 'Zimo'} tanpa minus`
                                                : pembayaranPratinjau.jenis === 'makan_buangan'
                                                    ? `HU ${pembayaranPratinjau.pembuang}${Array.from(
                                                        { length: pembayaranPratinjau.jumlah_lainnya ?? 2 },
                                                        () => ` + ${pembayaranPratinjau.lainnya}`,
                                                    ).join('')}`
                                                    : `Zimo ${pembayaranPratinjau.per_lawan} × ${pembayaranPratinjau.jumlah_lawan ?? 3}`} · +${totalPembayaranPending} point · Chicken Hand`
                                            : `${pendingScan.faan ?? 0} faan · +${pendingScan.points ?? 0} point · Chicken Hand`}
                                {' · '}
                                {pendingScan.is_winning_hand ? 'Winning Hand' : 'Belum Winning'}
                            </span>
                        </span>
                        <span className="shrink-0 rounded-xl bg-fuchsia-600 px-3 py-2 text-[10px] font-bold text-white">
                            Lihat Hasil →
                        </span>
                    </Link>
                )}

                <section className="overflow-hidden rounded-2xl border border-emerald-100 bg-white shadow-sm">
                    <div className="flex items-start gap-3 px-4 pt-4">
                        <span className="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-emerald-50 text-emerald-600">
                            <ScanIcon />
                        </span>
                        <div className="min-w-0 flex-1">
                            <h2 className="text-sm font-bold text-slate-800">Mulai Penilaian Point</h2>
                            <p className="mt-1 text-xs leading-relaxed text-slate-500">
                                {modePenilaian === 'hk'
                                    ? `Ikuti urutannya: posisi duduk, siapa yang menang, sumber kemenangan, lalu scan. Faan HK klasik ${hkMinFaan}-${hkMaxFaan} faan dihitung di halaman hasil.`
                                    : modePenilaian === 'pb_orama'
                                        ? `Ikuti urutannya: posisi duduk, siapa yang menang, sumber kemenangan, lalu scan. Point dijumlahkan dari kondisi tangan, minimal ${pbMinPoint} point${pbMaxPoint === null ? '' : `, maksimal ${pbMaxPoint} point`}.`
                                        : modePenilaian === 'mcr'
                                            ? `Ikuti urutannya: posisi duduk, siapa yang menang, sumber kemenangan, lalu scan. MCR butuh minimal ${hkMinFaan} fan (bunga tidak dihitung); pembayaran memakai fan + 8.`
                                            : `Ikuti urutannya: posisi duduk, siapa yang menang, sumber kemenangan, lalu scan. Faan tetap ditampilkan sebagai rincian; pembayaran memakai nilai tetap dari aturan pembayaran Chicken Hand.`}
                            </p>
                            <p className="mt-1.5 text-[11px] font-semibold text-emerald-700">
                                Aturan aktif: {aturanPoint?.nama || '-'} · {labelMode}
                            </p>
                        </div>
                    </div>

                    <div className="space-y-4 px-4 pb-4 pt-4">
                        <div>
                            <div className="flex flex-wrap items-center justify-between gap-2">
                                <p className="flex items-center gap-2 text-[10px] font-bold uppercase tracking-wide text-slate-500">
                                    <LangkahBadge nomor={1} aktif={Boolean(seatWind)} />
                                    Posisi duduk <span className="text-rose-500">*</span>
                                </p>
                                <span className="text-[10px] font-semibold text-fuchsia-700">
                                    {modeFaan
                                        ? `+${faanValues.seatWindPung ?? 0} ${satuanNilai} angin kursi · +${faanValues.prevailingWindPung ?? 0} ${satuanNilai} angin meja`
                                        : 'Wajib dipilih sebelum scan'}
                                </span>
                            </div>
                            <div className="mt-2 grid grid-cols-4 gap-2">
                                {POSISI_DUDUK.map((item) => (
                                    <button
                                        key={item.value}
                                        type="button"
                                        onClick={() => setSeatWind(item.value)}
                                        className={`rounded-xl border px-2 py-2 text-center transition ${seatWind === item.value
                                            ? 'border-fuchsia-500 bg-fuchsia-50 ring-2 ring-fuchsia-200'
                                            : 'border-slate-200 bg-white hover:border-fuchsia-200'
                                            }`}
                                    >
                                        <span className={`block text-lg font-black leading-none ${seatWind === item.value ? 'text-fuchsia-700' : 'text-slate-700'}`}>
                                            {item.hanzi}
                                        </span>
                                        <span className={`mt-1 block text-[10px] font-bold ${seatWind === item.value ? 'text-fuchsia-700' : 'text-slate-500'}`}>
                                            {item.label}
                                        </span>
                                    </button>
                                ))}
                            </div>
                            {!seatWind && (
                                <p className="mt-1.5 text-[10px] font-semibold text-rose-500">
                                    Pilih posisi duduk dulu sebelum memilih pemenang.
                                </p>
                            )}
                        </div>

                        <div className="rounded-xl border border-slate-100 bg-slate-50/60 p-3">
                            <p className="flex items-center gap-2 text-[10px] font-bold uppercase tracking-wide text-slate-500">
                                <LangkahBadge nomor={1} aktif={Boolean(roundWind)} />
                                Angin putaran (meja)
                            </p>
                            <div className="mt-2 grid grid-cols-4 gap-2">
                                {POSISI_DUDUK.map((item) => (
                                    <button
                                        key={item.value}
                                        type="button"
                                        onClick={() => setRoundWind(item.value)}
                                        aria-pressed={roundWind === item.value}
                                        className={`rounded-xl border px-2 py-2 text-center transition ${roundWind === item.value
                                            ? 'border-emerald-500 bg-emerald-50 ring-2 ring-emerald-200'
                                            : 'border-slate-200 bg-white hover:border-emerald-200'
                                            }`}
                                    >
                                        <span className={`block text-base font-black leading-none ${roundWind === item.value ? 'text-emerald-700' : 'text-slate-700'}`}>
                                            {item.hanzi}
                                        </span>
                                        <span className={`mt-1 block text-[10px] font-bold ${roundWind === item.value ? 'text-emerald-700' : 'text-slate-500'}`}>
                                            {item.label}
                                        </span>
                                    </button>
                                ))}
                            </div>
                            <p className="mt-1.5 text-[10px] leading-relaxed text-slate-500">
                                Pilih angin ronde meja untuk menghitung Pong angin putaran.
                            </p>
                        </div>

                        <div className="rounded-xl border border-slate-100 bg-slate-50/60 p-3">
                            <p className="flex items-center gap-2 text-[10px] font-bold uppercase tracking-wide text-slate-500">
                                <LangkahBadge nomor={2} aktif={Boolean(pemenangId)} />
                                Siapa yang menang? <span className="text-rose-500">*</span>
                            </p>
                            <button
                                type="button"
                                onClick={bukaWizardPemenang}
                                disabled={!seatWind || anggotaMeja.length === 0}
                                className="mt-2 flex w-full items-center justify-between gap-3 rounded-xl border border-emerald-200 bg-white px-3 py-2.5 text-left transition hover:border-emerald-300 hover:bg-emerald-50 disabled:cursor-not-allowed disabled:opacity-60"
                            >
                                <span className="min-w-0">
                                    <span className="block truncate text-xs font-bold text-slate-700">{ringkasanPemenang}</span>
                                    <span className="mt-0.5 block text-[10px] text-slate-400">
                                        {seatWind ? 'Ketuk untuk mengubah pemenang' : 'Pilih posisi duduk dulu'}
                                    </span>
                                </span>
                                <span className="shrink-0 rounded-lg bg-emerald-600 px-2.5 py-1.5 text-[10px] font-bold text-white">
                                    Pilih
                                </span>
                            </button>
                        </div>

                        <div className="rounded-xl border border-slate-100 bg-slate-50/60 p-3">
                            <p className="flex items-center gap-2 text-[10px] font-bold uppercase tracking-wide text-slate-500">
                                <LangkahBadge nomor={3} aktif={Boolean(pemenangId)} />
                                Sumber kemenangan
                            </p>
                            <div className="mt-2 flex items-center justify-between gap-2">
                                <p className="min-w-0 truncate text-xs font-semibold text-slate-700">{ringkasanSumber}</p>
                                <button
                                    type="button"
                                    onClick={bukaWizardSumber}
                                    disabled={!seatWind || !pemenangId}
                                    className="shrink-0 text-[10px] font-bold text-emerald-700 underline decoration-emerald-300 underline-offset-2 transition hover:text-emerald-800 disabled:cursor-not-allowed disabled:text-slate-300"
                                >
                                    Ubah
                                </button>
                            </div>
                        </div>

                        <div>
                            <p className="flex items-center gap-2 text-[10px] font-bold uppercase tracking-wide text-slate-500">
                                <LangkahBadge nomor={4} aktif={bisaScan} />
                                Scan susunan kartu
                            </p>
                            <input
                                ref={fileRef}
                                type="file"
                                accept="image/*"
                                capture="environment"
                                onChange={pilihFoto}
                                className="hidden"
                            />
                            {modePenilaian === 'pb_orama' && (
                                <PilihanJokerOrama
                                    className="mt-3"
                                    nilai={jokerKind || 'none'}
                                    onPilih={setJokerKind}
                                />
                            )}
                            <div className="mt-2 grid gap-2 sm:grid-cols-2">
                                <button
                                    type="button"
                                    onClick={bukaScan}
                                    disabled={!bisaScan || sedangProsesScan}
                                    className="flex items-center justify-center gap-2 rounded-xl bg-emerald-600 px-4 py-3 text-xs font-bold text-white shadow-sm transition hover:bg-emerald-700 disabled:cursor-not-allowed disabled:bg-slate-300"
                                >
                                    {sedangProsesScan ? (
                                        <span className="h-4 w-4 animate-spin rounded-full border-2 border-white/30 border-t-white" />
                                    ) : (
                                        <ScanIcon className="h-4 w-4" />
                                    )}
                                    {memeriksaKode
                                        ? 'Memeriksa Kode...'
                                        : memindaiKartu
                                            ? 'Memindai Kartu...'
                                            : 'Buka Kamera / Pilih Foto'}
                                </button>
                                <button
                                    type="button"
                                    onClick={mulaiManual}
                                    disabled={!bisaScan || sedangProsesScan}
                                    className="flex items-center justify-center gap-2 rounded-xl border border-emerald-200 bg-white px-4 py-3 text-xs font-bold text-emerald-700 transition hover:bg-emerald-50 disabled:cursor-not-allowed disabled:border-slate-200 disabled:bg-slate-50 disabled:text-slate-300"
                                >
                                    {memprosesManual ? (
                                        <span className="h-4 w-4 animate-spin rounded-full border-2 border-emerald-200 border-t-emerald-600" />
                                    ) : (
                                        <UsersIcon className="h-4 w-4" />
                                    )}
                                    Susun Manual
                                </button>
                            </div>
                            <p className="mt-2 text-center text-[10px] leading-relaxed text-slate-400">
                                Pastikan seluruh kartu terlihat jelas, tidak terpotong, dan pencahayaan cukup.
                                Hasil faan dapat dikoreksi di halaman tersendiri setelah scan.
                            </p>
                            {wajibKodeBooking && kodeBooking && (
                                <p className="mt-1.5 text-center text-[10px] leading-relaxed text-slate-500">
                                    Kode booking {memakaiKodeGrup ? 'dari teman bermain' : 'tersimpan'}:{' '}
                                    <span className="font-bold text-slate-700">{kodeBooking}</span>
                                    <button
                                        type="button"
                                        onClick={() => bukaModalKode('foto')}
                                        disabled={sedangProsesScan}
                                        className="ml-1.5 font-bold text-emerald-700 underline decoration-emerald-300 underline-offset-2 transition hover:text-emerald-800 disabled:opacity-60"
                                    >
                                        Ganti
                                    </button>
                                </p>
                            )}
                        </div>
                    </div>
                </section>

                <section id="teman-bermain" className="overflow-hidden rounded-2xl border border-emerald-100 bg-white shadow-sm">
                    <div className="flex items-start gap-3 px-4 pt-4">
                        <span className="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-amber-50 text-amber-600">
                            <UsersIcon />
                        </span>
                        <div className="min-w-0 flex-1">
                            <h2 className="text-sm font-bold text-slate-800">Daftar Main</h2>
                            <p className="mt-1 text-xs leading-relaxed text-slate-500">
                                Satu meja berisi {kapasitasMeja} orang termasuk kamu. Daftar menampilkan kamu dan {batasTeman} teman bermain{wajibKodeBooking
                                    ? '; kode booking wajib diisi dan hanya berlaku pada tanggal serta jam main yang sesuai.'
                                    : '. Tanpa kode booking, teman tetap bisa ditambahkan lewat kode atau scan QR.'}
                            </p>
                        </div>
                        <span className={`shrink-0 rounded-full px-2.5 py-1 text-[10px] font-bold ring-1 ${temanPenuh
                            ? 'bg-rose-50 text-rose-700 ring-rose-200'
                            : 'bg-emerald-50 text-emerald-700 ring-emerald-200'
                            }`}>
                            {jumlahAnggota}/{kapasitasMeja} orang
                        </span>
                    </div>

                    <div className="mt-3 space-y-2 px-4">
                        {daftarMeja.map((item, indeks) => (
                            <div key={item.id} className={`flex items-center gap-3 rounded-xl border px-3 py-2.5 ${item.kursiKosong ? 'border-dashed border-slate-200 bg-white/60' : 'border-slate-100 bg-slate-50/60'}`}>
                                <span className={`flex h-9 w-9 shrink-0 items-center justify-center overflow-hidden rounded-full text-xs font-bold ${item.kursiKosong ? 'bg-slate-100 text-slate-400' : 'bg-emerald-100 text-emerald-700'}`}>
                                    {!item.kursiKosong && item.avatar ? (
                                        <img
                                            src={item.avatar}
                                            alt={item.nama}
                                            referrerPolicy="no-referrer"
                                            className="h-9 w-9 rounded-full object-cover"
                                        />
                                    ) : item.kursiKosong ? (
                                        indeks + 1
                                    ) : (
                                        (item.nama || '?').charAt(0).toUpperCase()
                                    )}
                                </span>
                                <div className="min-w-0 flex-1">
                                    <div className="flex items-center gap-1.5">
                                        <p className={`truncate text-xs font-semibold ${item.kursiKosong ? 'text-slate-400' : 'text-slate-700'}`}>{item.nama}</p>
                                        {!item.kursiKosong && (
                                            <span className={`rounded px-1.5 py-0.5 text-[9px] font-bold ${item.kamu ? 'bg-emerald-100 text-emerald-700' : 'bg-slate-200 text-slate-500'}`}>
                                                {item.kamu ? 'Kamu' : 'Teman'}
                                            </span>
                                        )}
                                    </div>
                                    <p className="text-[10px] font-medium text-slate-400">
                                        {item.kursiKosong ? 'Belum ada pemain di kursi ini' : item.kode_user}
                                    </p>
                                </div>
                                {!item.kursiKosong && (
                                    <span className={`shrink-0 rounded-lg px-2 py-1 text-[10px] font-bold ring-1 ${item.points < 0
                                        ? 'bg-rose-50 text-rose-700 ring-rose-200'
                                        : 'bg-emerald-50 text-emerald-700 ring-emerald-200'
                                        }`}>
                                        {item.points} point
                                    </span>
                                )}
                                {!item.kursiKosong && item.bisa_dihapus && (
                                    <button
                                        type="button"
                                        onClick={() => hapusTeman(item)}
                                        aria-label={`Hapus ${item.nama}`}
                                        className="flex h-8 w-8 shrink-0 items-center justify-center rounded-full text-slate-400 transition hover:bg-rose-50 hover:text-rose-600"
                                    >
                                        <svg xmlns="http://www.w3.org/2000/svg" className="h-4 w-4" fill="none" viewBox="0 0 24 24" strokeWidth={2} stroke="currentColor">
                                            <path strokeLinecap="round" strokeLinejoin="round" d="M6 18 18 6M6 6l12 12" />
                                        </svg>
                                    </button>
                                )}
                            </div>
                        ))}
                    </div>

                    {temanBermain.length === 0 && (
                        <p className="mt-2 px-4 text-xs leading-relaxed text-slate-500">
                            Belum ada teman bermain. Kode pengguna teman bisa dilihat di halaman Profil mereka.
                        </p>
                    )}

                    <div className="grid grid-cols-2 gap-2 px-4 pb-4 pt-3">
                        <button
                            type="button"
                            onClick={() => {
                                setKodeTeman('');
                                setGalatTeman('');
                                setModalTemanTerbuka(true);
                            }}
                            disabled={temanPenuh || mejaPenuh}
                            className="rounded-xl border border-slate-200 bg-white px-3 py-2.5 text-xs font-bold text-slate-700 transition hover:border-emerald-300 hover:bg-emerald-50 disabled:cursor-not-allowed disabled:border-slate-100 disabled:bg-slate-50 disabled:text-slate-300"
                        >
                            Masukkan Kode
                        </button>
                        <button
                            type="button"
                            onClick={() => {
                                setGalatTeman('');
                                setScanTemanTerbuka(true);
                            }}
                            disabled={temanPenuh || mejaPenuh}
                            className="flex items-center justify-center gap-1.5 rounded-xl bg-emerald-600 px-3 py-2.5 text-xs font-bold text-white shadow-sm transition hover:bg-emerald-700 disabled:cursor-not-allowed disabled:bg-slate-300"
                        >
                            <ScanIcon className="h-4 w-4" />
                            Scan QR Teman
                        </button>
                    </div>

                    {(temanPenuh || mejaPenuh) && (
                        <p className="border-t border-rose-100 bg-rose-50/60 px-4 py-2.5 text-center text-[11px] font-medium text-rose-700">
                            Meja sudah penuh ({kapasitasMeja} orang termasuk kamu). Hapus salah satu teman dulu untuk menambah yang baru.
                        </p>
                    )}
                </section>

                <section className="rounded-2xl border border-emerald-100 bg-white p-4 shadow-sm">
                    <div className="flex items-center justify-between">
                        <h2 className="text-sm font-bold text-slate-800">Riwayat Point</h2>
                        <span className="rounded-full bg-emerald-50 px-2.5 py-1 text-[10px] font-bold text-emerald-700 ring-1 ring-emerald-100">
                            {points} point
                        </span>
                    </div>

                    {riwayatAman.length === 0 ? (
                        <p className="mt-3 text-xs leading-relaxed text-slate-500">
                            Belum ada winning hand yang dikonfirmasi. Scan susunan mahjong pertamamu untuk mulai mengumpulkan point.
                        </p>
                    ) : (
                        <>
                            <div className="mt-3">
                                <label className="mb-1.5 block text-[10px] font-bold uppercase tracking-wide text-slate-400" htmlFor="filter-aturan-riwayat">
                                    Filter aturan mahjong
                                </label>
                                <button
                                    id="filter-aturan-riwayat"
                                    type="button"
                                    onClick={() => setFilterAturanModalTerbuka(true)}
                                    className="flex w-full items-center justify-between gap-3 rounded-xl border border-slate-200 bg-white px-3 py-2.5 text-left shadow-sm transition hover:border-emerald-300 hover:bg-emerald-50/40 hover:shadow focus:border-emerald-400 focus:outline-none focus:ring-2 focus:ring-emerald-100"
                                >
                                    {(() => {
                                        const terpilih = pilihanAturanRiwayat.find((item) => nilaiPilihanAturan(item) === filterAturanRiwayat);

                                        return (
                                            <>
                                                <span className="min-w-0">
                                                    <span className="block truncate text-xs font-bold text-slate-800">
                                                        {terpilih?.nama ?? 'Semua aturan mahjong'}
                                                    </span>
                                                    <span className="mt-0.5 block truncate text-[10px] font-medium text-slate-400">
                                                        {terpilih
                                                            ? `${terpilih.kode ? `${terpilih.kode} · ` : ''}${terpilih.sistem_penilaian ?? 'aturan aktif'}`
                                                            : 'Tampilkan semua aturan'}
                                                    </span>
                                                </span>
                                                <span className="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-emerald-50 text-emerald-600">
                                                    <svg xmlns="http://www.w3.org/2000/svg" className="h-4 w-4" fill="none" viewBox="0 0 24 24" strokeWidth={2} stroke="currentColor">
                                                        <path strokeLinecap="round" strokeLinejoin="round" d="m19.5 8.25-7.5 7.5-7.5-7.5" />
                                                    </svg>
                                                </span>
                                            </>
                                        );
                                    })()}
                                </button>
                                <p className="mt-1.5 text-[10px] font-semibold text-slate-400">
                                    {!tampilkanSemuaRiwayat && adaRiwayatTersembunyi
                                        ? `Menampilkan ${riwayatTampil.length} dari ${riwayatTersaring.length} riwayat`
                                        : `${riwayatTersaring.length}/${riwayatAman.length} riwayat`}
                                    {' · Ketuk kartu untuk lihat rincian'}
                                </p>
                            </div>

                            {riwayatTersaring.length === 0 ? (
                                <p className="mt-3 rounded-xl bg-slate-50 px-3 py-4 text-center text-xs leading-relaxed text-slate-500">
                                    Belum ada riwayat untuk aturan mahjong ini.
                                </p>
                            ) : (
                                <div className="mt-3">
                                    <div className="space-y-2">
                                        {riwayatTampil.map((item) => (
                                            <button
                                                key={item.id}
                                                type="button"
                                                onClick={() => setRiwayatTerpilih(item)}
                                                className="flex w-full items-center gap-3 rounded-xl border border-slate-100 bg-slate-50/60 px-3 py-2.5 text-left transition hover:border-emerald-300 hover:bg-emerald-50/60 hover:shadow-sm"
                                            >
                                                {item.image_url ? (
                                                    <img src={item.image_url} alt="Scan mahjong" className="h-10 w-10 shrink-0 rounded-lg object-cover" />
                                                ) : (
                                                    <span className="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg bg-emerald-100 text-emerald-600">
                                                        <StarIcon className="h-5 w-5" />
                                                    </span>
                                                )}
                                                <div className="min-w-0 flex-1">
                                                    <p className="truncate text-xs font-semibold text-slate-700">
                                                        {item.aturan_nama || item.combinations?.map((kombinasi) => kombinasi.type).join(' · ') || 'Winning hand'}
                                                    </p>
                                                    <p className="truncate text-[10px] text-slate-400">
                                                        {item.combinations?.map((kombinasi) => kombinasi.type).join(' · ') || 'Winning hand'}
                                                        {' · '}
                                                        {item.scoring_mode === 'hk'
                                                            ? `${item.faan ?? item.points} faan`
                                                            : item.scoring_mode === 'pb_orama'
                                                                ? `${item.points} point`
                                                                : item.scoring_mode === 'mcr'
                                                                    ? `${item.faan ?? 0} fan`
                                                                    : `${item.faan ?? 0} faan`}
                                                        {' · '}
                                                        {formatTanggal(item.confirmed_at)}
                                                    </p>
                                                </div>
                                                <span className="text-sm font-black text-emerald-700">
                                                    +{['chicken', 'hk', 'mcr'].includes(item.scoring_mode) ? (item.pembayaran_total ?? item.points ?? 0) : (item.points ?? 0)}
                                                </span>
                                            </button>
                                        ))}
                                    </div>

                                {adaRiwayatTersembunyi && (
                                    <button
                                        type="button"
                                        onClick={() => setTampilkanSemuaRiwayat((sebelumnya) => !sebelumnya)}
                                        aria-expanded={tampilkanSemuaRiwayat}
                                        className="mt-3 flex w-full items-center justify-center gap-1.5 rounded-xl border border-emerald-200 bg-emerald-50/60 px-3 py-2.5 text-[11px] font-bold text-emerald-700 transition hover:border-emerald-300 hover:bg-emerald-50 focus:outline-none focus-visible:ring-2 focus-visible:ring-emerald-500/30"
                                    >
                                        {tampilkanSemuaRiwayat
                                            ? 'Tampilkan lebih sedikit'
                                            : `Tampilkan semua (${riwayatTersaring.length} riwayat)`}
                                        <svg xmlns="http://www.w3.org/2000/svg" className={`h-3.5 w-3.5 transition-transform ${tampilkanSemuaRiwayat ? 'rotate-180' : ''}`} fill="none" viewBox="0 0 24 24" strokeWidth={2} stroke="currentColor">
                                            <path strokeLinecap="round" strokeLinejoin="round" d="m19.5 8.25-7.5 7.5-7.5-7.5" />
                                        </svg>
                                    </button>
                                )}
                                </div>
                            )}
                        </>
                    )}
                </section>
            </div>

            <PilihAturanModal
                open={filterAturanModalTerbuka}
                onClose={() => setFilterAturanModalTerbuka(false)}
                title="Filter aturan mahjong"
                subtitle="Pilih aturan untuk memfilter riwayat point."
                options={filterAturanModalOptions}
                value={filterAturanRiwayat}
                onSelect={pilihFilterAturanRiwayat}
            />

            {riwayatTerpilih && (
                <div
                    className="fixed inset-0 z-50 flex items-end justify-center bg-slate-900/50 p-4 backdrop-blur-sm sm:items-center"
                    role="dialog"
                    aria-modal="true"
                    aria-label="Rincian riwayat point"
                    onClick={() => setRiwayatTerpilih(null)}
                >
                    <div className="max-h-[88vh] w-full max-w-lg overflow-y-auto rounded-2xl bg-white p-4 shadow-2xl" onClick={(event) => event.stopPropagation()}>
                        <div className="flex items-start justify-between gap-3 border-b border-slate-100 pb-3">
                            <div className="min-w-0">
                                <p className="text-[10px] font-black uppercase tracking-wide text-emerald-600">
                                    {riwayatTerpilih.scoring_mode === 'hk'
                                        ? 'HK Klasik'
                                        : riwayatTerpilih.scoring_mode === 'pb_orama'
                                            ? 'PB ORAMA'
                                            : riwayatTerpilih.scoring_mode === 'mcr'
                                                ? 'MCR (Chinese Official)'
                                                : 'Chicken Hand'}
                                </p>
                                <h2 className="mt-1 truncate text-base font-bold text-slate-900">{riwayatTerpilih.aturan_nama || 'Aturan mahjong'}</h2>
                                <p className="mt-1 text-[11px] text-slate-500">
                                    {riwayatTerpilih.aturan_kode ? `${riwayatTerpilih.aturan_kode} · ` : ''}
                                    {formatTanggal(riwayatTerpilih.confirmed_at)}
                                </p>
                            </div>
                            <button
                                type="button"
                                onClick={() => setRiwayatTerpilih(null)}
                                className="flex h-9 w-9 shrink-0 items-center justify-center rounded-full text-slate-400 transition hover:bg-slate-100 hover:text-slate-700"
                                aria-label="Tutup rincian riwayat"
                            >
                                ×
                            </button>
                        </div>

                        {riwayatTerpilih.image_url && (
                            <img src={riwayatTerpilih.image_url} alt="Scan mahjong" className="mt-3 max-h-56 w-full rounded-xl object-contain" />
                        )}

                        <div className="mt-3 grid grid-cols-3 gap-2">
                            <div className="rounded-xl border border-fuchsia-100 bg-fuchsia-50 px-3 py-2">
                                <p className="text-[9px] font-bold uppercase tracking-wide text-fuchsia-500">{riwayatTerpilih.scoring_mode === 'pb_orama' ? 'Poin ORAMA' : riwayatTerpilih.scoring_mode === 'mcr' ? 'Fan MCR' : 'Faan'}</p>
                                <p className="mt-1 text-sm font-black text-fuchsia-700">{riwayatTerpilih.faan ?? 0}</p>
                            </div>
                            <div className="rounded-xl border border-sky-100 bg-sky-50 px-3 py-2">
                                <p className="text-[9px] font-bold uppercase tracking-wide text-sky-500">{riwayatTerpilih.scoring_mode === 'pb_orama' ? 'Match' : 'Point scan'}</p>
                                <p className="mt-1 text-sm font-black text-sky-700">{riwayatTerpilih.points ?? 0}</p>
                            </div>
                            <div className="rounded-xl border border-emerald-100 bg-emerald-50 px-3 py-2">
                                <p className="text-[9px] font-bold uppercase tracking-wide text-emerald-600">Pemenang</p>
                                <p className="mt-1 text-sm font-black text-emerald-700">
                                    +{['chicken', 'hk', 'mcr'].includes(riwayatTerpilih.scoring_mode) ? (riwayatTerpilih.pembayaran_total ?? riwayatTerpilih.points ?? 0) : (riwayatTerpilih.points ?? 0)}
                                </p>
                            </div>
                        </div>

                        <div className="mt-3 grid grid-cols-2 gap-2 text-[11px]">
                            <div className="rounded-xl bg-slate-50 px-3 py-2">
                                <p className="text-slate-400">Sistem</p>
                                <p className="mt-0.5 font-bold text-slate-700">{riwayatTerpilih.sistem_penilaian || riwayatTerpilih.scoring_mode || '-'}</p>
                            </div>
                            <div className="rounded-xl bg-slate-50 px-3 py-2">
                                <p className="text-slate-400">Sumber menang</p>
                                <p className="mt-0.5 font-bold text-slate-700">{riwayatTerpilih.sumber_kemenangan === 'makan_buangan' ? 'Makan buangan (HU)' : 'Zimo'}</p>
                            </div>
                        </div>

                        <section className="mt-4 rounded-2xl border border-slate-200 p-3">
                            <div className="flex items-center justify-between gap-2">
                                <h3 className="text-sm font-bold text-slate-900">
                                    {riwayatTerpilih.scoring_mode === 'pb_orama' ? 'Item poin terhitung' : 'Rincian Faan'}
                                </h3>
                                {riwayatTerpilih.scoring_mode === 'pb_orama' && (riwayatTerpilih.faan_details ?? []).length > 0 && (
                                    <span className={`rounded-lg px-2 py-0.5 text-[10px] font-bold ring-1 ${(riwayatTerpilih.faan_details ?? []).some((detail) => detail?.memakai_joker === true)
                                        ? 'bg-amber-50 text-amber-700 ring-amber-200'
                                        : 'bg-slate-100 text-slate-600 ring-slate-200'
                                        }`}>
                                        {(riwayatTerpilih.faan_details ?? []).some((detail) => detail?.memakai_joker === true) ? 'Pakai joker' : 'Tanpa joker'}
                                    </span>
                                )}
                            </div>
                            {(riwayatTerpilih.faan_details ?? []).length > 0 ? (
                                <>
                                    <div className="mt-2 max-h-52 overflow-y-auto divide-y divide-slate-100">
                                        {riwayatTerpilih.faan_details.map((detail, index) => {
                                            const pakaiJoker = Number(detail.faan_pakai_joker ?? detail.faan ?? 0);
                                            const tanpaJoker = Number(detail.faan_tanpa_joker ?? detail.faan ?? 0);
                                            const nilaiBerbedaJoker = riwayatTerpilih.scoring_mode === 'pb_orama' && pakaiJoker !== tanpaJoker;
                                            const detailPakaiJoker = riwayatTerpilih.scoring_mode === 'pb_orama'
                                                && typeof detail.memakai_joker === 'boolean'
                                                && detail.memakai_joker === true;

                                            return (
                                                <div key={`${detail.label}-${index}`} className="flex items-center justify-between gap-3 py-2 text-[11px]">
                                                    <div className="min-w-0">
                                                        <p className="truncate font-semibold text-slate-800">{detail.nama_faan ?? detail.label}</p>
                                                        {nilaiBerbedaJoker && (
                                                            <div className="mt-1 flex flex-wrap items-center gap-1.5">
                                                                <span className={`rounded px-1.5 py-0.5 text-[9px] font-bold ring-1 ${detailPakaiJoker
                                                                    ? 'bg-amber-50 text-amber-700 ring-amber-200'
                                                                    : 'bg-slate-100 text-slate-600 ring-slate-200'
                                                                    }`}>
                                                                    {detailPakaiJoker ? 'Pakai joker' : 'Tanpa joker'}
                                                                </span>
                                                                <span className="text-[9px] font-medium text-slate-500">
                                                                    Pakai joker +{pakaiJoker} · Tanpa joker +{tanpaJoker}
                                                                </span>
                                                            </div>
                                                        )}
                                                        {detail.nama_faan && detail.nama_faan !== detail.label && <p className="truncate text-[10px] text-slate-400">{detail.label}</p>}
                                                    </div>
                                                    <span className="shrink-0 font-black tabular-nums text-slate-800">+{detail.faan ?? 0}</span>
                                                </div>
                                            );
                                        })}
                                    </div>
                                    {riwayatTerpilih.scoring_mode === 'pb_orama' && (
                                        <div className="mt-2 grid grid-cols-2 gap-2 border-t border-slate-100 pt-2">
                                            <div className="rounded-xl bg-amber-50 px-2.5 py-2 text-amber-800 ring-1 ring-amber-200">
                                                <p className="text-[9px] font-bold uppercase tracking-wide">Pakai joker</p>
                                                <p className="mt-0.5 text-sm font-black tabular-nums">
                                                    +{(riwayatTerpilih.faan_details ?? []).reduce((total, detail) => total + Number(detail.faan_pakai_joker ?? detail.faan ?? 0), 0)}
                                                </p>
                                            </div>
                                            <div className="rounded-xl bg-slate-50 px-2.5 py-2 text-slate-700 ring-1 ring-slate-200">
                                                <p className="text-[9px] font-bold uppercase tracking-wide">Tanpa joker</p>
                                                <p className="mt-0.5 text-sm font-black tabular-nums">
                                                    +{(riwayatTerpilih.faan_details ?? []).reduce((total, detail) => total + Number(detail.faan_tanpa_joker ?? detail.faan ?? 0), 0)}
                                                </p>
                                            </div>
                                        </div>
                                    )}
                                </>
                            ) : (
                                <p className="mt-2 text-xs text-slate-500">Tidak ada rincian faan tersimpan.</p>
                            )}
                        </section>

                        <section className="mt-3 rounded-2xl border border-emerald-100 bg-emerald-50/50 p-3">
                            <h3 className="text-sm font-bold text-slate-900">Pembayaran ke pemenang</h3>
                            {riwayatTerpilih.pembayaran_rincian ? (
                                <div className="mt-2 space-y-1.5 text-[11px] text-slate-600">
                                    {riwayatTerpilih.pembayaran_rincian.tanpa_minus ? (
                                        <p>Pembuang / pemain lain tidak mendapat pengurangan.</p>
                                    ) : riwayatTerpilih.pembayaran_rincian.jenis === 'makan_buangan' ? (
                                        <>
                                            <p>Pembuang membayar <strong className="text-slate-800">{riwayatTerpilih.pembayaran_rincian.pembuang}</strong></p>
                                            <p>{riwayatTerpilih.pembayaran_rincian.jumlah_lainnya ?? 0} pemain lain masing-masing <strong className="text-slate-800">{riwayatTerpilih.pembayaran_rincian.lainnya}</strong></p>
                                        </>
                                    ) : (
                                        <p>{riwayatTerpilih.pembayaran_rincian.jumlah_lawan ?? 0} lawan × <strong className="text-slate-800">{riwayatTerpilih.pembayaran_rincian.per_lawan}</strong></p>
                                    )}
                                    <p className="font-bold text-emerald-700">Pemenang +{riwayatTerpilih.pembayaran_rincian.total}</p>
                                </div>
                            ) : (
                                <p className="mt-2 text-[11px] text-slate-600">
                                    Pemenang +{riwayatTerpilih.pembayaran_total ?? riwayatTerpilih.points ?? 0} point.
                                </p>
                            )}
                        </section>

                        <section className="mt-3 rounded-2xl border border-slate-200 p-3">
                            <h3 className="text-sm font-bold text-slate-900">Kombinasi</h3>
                            {(riwayatTerpilih.combinations ?? []).length > 0 ? (
                                <div className="mt-2 max-h-48 overflow-y-auto space-y-2">
                                    {riwayatTerpilih.combinations.map((kombinasi, index) => (
                                        <div key={`${kombinasi.type}-${index}`} className="rounded-xl bg-slate-50 px-3 py-2 text-[11px]">
                                            <p className="font-bold text-slate-800">{kombinasi.label ?? kombinasi.type}</p>
                                            <div className="mt-2 flex flex-wrap gap-1.5">
                                                {(kombinasi.tiles ?? []).length > 0
                                                    ? kombinasi.tiles.map((tile, tileIndex) => (
                                                        <KartuMahjongRiwayat key={`${tile}-${tileIndex}`} code={tile} label={tile} ringkas />
                                                    ))
                                                    : <span className="text-[10px] text-slate-400">-</span>}
                                            </div>
                                        </div>
                                    ))}
                                </div>
                            ) : (
                                <p className="mt-2 text-xs text-slate-500">Tidak ada kombinasi tersimpan.</p>
                            )}
                        </section>

                        {(riwayatTerpilih.tiles ?? []).length > 0 && (
                            <section className="mt-3 rounded-2xl border border-slate-200 p-3">
                                <h3 className="text-sm font-bold text-slate-900">Susunan ubin</h3>
                                <div className="mt-2 flex flex-wrap gap-1.5">
                                    {riwayatTerpilih.tiles.map((tile, index) => (
                                        <KartuMahjongRiwayat key={`${tile}-${index}`} code={tile} label={tile} ringkas />
                                    ))}
                                </div>
                            </section>
                        )}
                    </div>
                </div>
            )}

            {wizardTerbuka && (
                <div className="fixed inset-0 z-50 flex items-end justify-center bg-slate-900/50 p-4 backdrop-blur-sm sm:items-center">
                    <div className="w-full max-w-md rounded-2xl bg-white p-5 shadow-2xl">
                        <div className="flex items-start justify-between gap-3">
                            <div>
                                <span className="inline-flex rounded-full bg-emerald-50 px-2 py-0.5 text-[9px] font-bold uppercase tracking-wide text-emerald-700">
                                    Langkah {langkahWizard} dari 2
                                </span>
                                <h2 className="mt-1 text-sm font-bold text-slate-900">
                                    {langkahWizard === 1 ? 'Siapa yang menang?' : 'Dari mana ubin terakhirnya?'}
                                </h2>
                                <p className="mt-1 text-xs leading-relaxed text-slate-500">
                                    {langkahWizard === 1
                                        ? 'Pilih satu pemain di meja ini yang berhasil menang.'
                                        : 'Tarik sendiri dari dinding, atau makan buangan salah satu pemain.'}
                                </p>
                            </div>
                            <button
                                type="button"
                                onClick={() => setWizardTerbuka(false)}
                                aria-label="Tutup"
                                className="flex h-8 w-8 shrink-0 items-center justify-center rounded-full text-slate-400 transition hover:bg-slate-100 hover:text-slate-700"
                            >
                                <svg xmlns="http://www.w3.org/2000/svg" className="h-4 w-4" fill="none" viewBox="0 0 24 24" strokeWidth={2} stroke="currentColor">
                                    <path strokeLinecap="round" strokeLinejoin="round" d="M6 18 18 6M6 6l12 12" />
                                </svg>
                            </button>
                        </div>

                        {langkahWizard === 1 && (
                            <div className="mt-4 max-h-72 space-y-2 overflow-y-auto">
                                {anggotaMeja.map((item) => {
                                    const id = String(item.id_pengguna ?? item.id ?? '');
                                    const dipilih = id === String(pemenangId);

                                    return (
                                        <button
                                            key={`pemenang-${id}`}
                                            type="button"
                                            onClick={() => setPemenangId(id)}
                                            className={`flex w-full items-center gap-3 rounded-xl border px-3 py-2.5 text-left transition ${dipilih
                                                ? 'border-emerald-500 bg-emerald-50 ring-2 ring-emerald-200'
                                                : 'border-slate-200 bg-white hover:border-emerald-200'
                                                }`}
                                        >
                                            <span className="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-emerald-100 text-xs font-bold text-emerald-700">
                                                {(item.nama || '?').charAt(0).toUpperCase()}
                                            </span>
                                            <span className="min-w-0 flex-1">
                                                <span className="block truncate text-xs font-bold text-slate-700">{item.nama}</span>
                                                <span className="block text-[10px] text-slate-400">{item.kode_user}</span>
                                            </span>
                                            {item.kamu && (
                                                <span className="rounded bg-emerald-100 px-1.5 py-0.5 text-[9px] font-bold text-emerald-700">Kamu</span>
                                            )}
                                            {dipilih && <span className="text-xs font-bold text-emerald-700">✓</span>}
                                        </button>
                                    );
                                })}
                            </div>
                        )}

                        {langkahWizard === 2 && (
                            <div className="mt-4">
                                <div className="grid grid-cols-2 gap-2">
                                    <button
                                        type="button"
                                        onClick={() => {
                                            setSumberKemenangan('tarik_sendiri');
                                            setPembuangId('');
                                        }}
                                        className={`rounded-xl border px-3 py-3 text-left transition ${sumberKemenangan === 'tarik_sendiri'
                                            ? 'border-emerald-500 bg-emerald-50 ring-2 ring-emerald-200'
                                            : 'border-slate-200 bg-white hover:border-emerald-200'
                                            }`}
                                    >
                                        <span className="block text-xs font-bold text-slate-700">Tarik sendiri</span>
                                        <span className="mt-0.5 block text-[10px] text-slate-500">Ubin diambil dari dinding</span>
                                    </button>
                                    <button
                                        type="button"
                                        onClick={() => setSumberKemenangan('makan_buangan')}
                                        className={`rounded-xl border px-3 py-3 text-left transition ${sumberKemenangan === 'makan_buangan'
                                            ? 'border-fuchsia-500 bg-fuchsia-50 ring-2 ring-fuchsia-200'
                                            : 'border-slate-200 bg-white hover:border-fuchsia-200'
                                            }`}
                                    >
                                        <span className="block text-xs font-bold text-slate-700">Makan buangan</span>
                                        <span className="mt-0.5 block text-[10px] text-slate-500">Ambil buangan pemain lain</span>
                                    </button>
                                </div>

                                {sumberKemenangan === 'makan_buangan' && (
                                    <div className="mt-4 rounded-xl border border-fuchsia-100 bg-fuchsia-50/40 p-3">
                                        <p className="text-[10px] font-semibold uppercase tracking-wide text-fuchsia-700">
                                            Siapa yang membuang?
                                        </p>
                                        <div className="mt-2 space-y-1.5">
                                            {anggotaMeja
                                                .filter((item) => String(item.id_pengguna ?? item.id ?? '') !== String(pemenangId))
                                                .map((item) => {
                                                    const id = String(item.id_pengguna ?? item.id ?? '');
                                                    const dipilih = id === String(pembuangId);

                                                    return (
                                                        <button
                                                            key={`pembuang-${id}`}
                                                            type="button"
                                                            onClick={() => setPembuangId(id)}
                                                            className={`flex w-full items-center justify-between rounded-lg border px-2.5 py-2 text-left transition ${dipilih
                                                                ? 'border-fuchsia-500 bg-white ring-2 ring-fuchsia-200'
                                                                : 'border-fuchsia-100 bg-white/70 hover:border-fuchsia-300'
                                                                }`}
                                                        >
                                                            <span className="text-xs font-semibold text-slate-700">{item.nama}</span>
                                                            <span className="text-[10px] text-slate-400">{item.kode_user}</span>
                                                        </button>
                                                    );
                                                })}
                                        </div>
                                    </div>
                                )}
                            </div>
                        )}

                        <div className="mt-5 flex gap-2">
                            {langkahWizard > 1 ? (
                                <button
                                    type="button"
                                    onClick={() => setLangkahWizard((sebelumnya) => sebelumnya - 1)}
                                    className="flex-1 rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-xs font-bold text-slate-600 transition hover:bg-slate-50"
                                >
                                    Kembali
                                </button>
                            ) : (
                                <button
                                    type="button"
                                    onClick={() => setWizardTerbuka(false)}
                                    className="flex-1 rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-xs font-bold text-slate-600 transition hover:bg-slate-50"
                                >
                                    Batal
                                </button>
                            )}
                            {langkahWizard === 1 ? (
                                <button
                                    type="button"
                                    onClick={() => setLangkahWizard(2)}
                                    disabled={!pemenangId}
                                    className="flex-[1.2] rounded-xl bg-emerald-600 px-4 py-2.5 text-xs font-bold text-white transition hover:bg-emerald-700 disabled:cursor-not-allowed disabled:bg-slate-300"
                                >
                                    Lanjut
                                </button>
                            ) : (
                                <button
                                    type="button"
                                    onClick={() => setWizardTerbuka(false)}
                                    disabled={sumberKemenangan === 'makan_buangan' && !pembuangId}
                                    className="flex-[1.2] rounded-xl bg-emerald-600 px-4 py-2.5 text-xs font-bold text-white transition hover:bg-emerald-700 disabled:cursor-not-allowed disabled:bg-slate-300"
                                >
                                    Selesai
                                </button>
                            )}
                        </div>
                    </div>
                </div>
            )}

            {pendingScan && aturanMain?.can_change && (
                <PilihAturanModal
                    open={modalAturanMainTerbuka}
                    onClose={() => setModalAturanMainTerbuka(false)}
                    title="Pilih aturan main"
                    subtitle="Pilih aturan main yang berlaku untuk sesi ini."
                    options={aturanMain.options?.length > 0
                        ? aturanMain.options.map((nama) => ({ value: nama, label: nama }))
                        : []}
                    value={aturanMain.current ?? ''}
                    onSelect={pilihAturanMain}
                    allowCustom={!aturanMain.options || aturanMain.options.length === 0}
                    customPlaceholder="Tulis aturan main..."
                />
            )}

            {modalKodeTerbuka && wajibKodeBooking && (
                <div className="fixed inset-0 z-50 flex items-end justify-center bg-slate-900/50 p-4 backdrop-blur-sm sm:items-center">
                    <form onSubmit={lanjutkanScan} className="w-full max-w-md rounded-2xl bg-white p-5 shadow-2xl">
                        <div className="flex items-start gap-3">
                            <span className="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-emerald-50 text-emerald-600">
                                <ScanIcon className="h-5 w-5" />
                            </span>
                            <div>
                                <h2 className="text-sm font-bold text-slate-900">Masukkan Kode Booking</h2>
                                <p className="mt-1 text-xs leading-relaxed text-slate-500">
                                    Scan point hanya bisa dilakukan pada hari booking, mulai jam main dimulai sampai
                                    maksimal <span className="font-semibold text-slate-700">{toleransiMenit} menit</span> setelah jam
                                    main berakhir. Kode akan diingat di perangkat ini agar tidak perlu diketik ulang.
                                </p>
                                {kodeGrup && (
                                    <p className="mt-2 rounded-lg bg-emerald-50 px-2.5 py-1.5 text-[11px] font-medium text-emerald-700 ring-1 ring-emerald-100">
                                        Kode dari teman bermain: <span className="font-bold">{kodeGrup}</span>
                                        {kodeBookingGrup?.valid ? ' · sudah bisa dipakai' : ' · menunggu jadwal main'}
                                    </p>
                                )}
                            </div>
                        </div>

                        <label htmlFor="kode_booking_scan" className="mt-4 block text-[11px] font-semibold text-slate-600">
                            Kode Booking
                        </label>
                        <input
                            id="kode_booking_scan"
                            type="text"
                            value={kodeBooking}
                            onChange={(event) => setKodeBooking(event.target.value)}
                            placeholder="Contoh: BKG-20261120-ABCDE"
                            autoComplete="off"
                            className={`mt-1 w-full rounded-xl border px-3.5 py-2.5 text-sm font-semibold text-slate-800 shadow-sm transition placeholder:text-slate-400 focus:outline-none focus:ring-2 focus:ring-emerald-500/20 ${
                                galatKode ? 'border-rose-300 bg-rose-50/40' : 'border-slate-200 bg-white focus:border-emerald-500'
                            }`}
                        />
                        {galatKode && <p className="mt-1.5 text-xs font-medium text-rose-600">{galatKode}</p>}

                        <div className="mt-5 flex gap-2">
                            <button
                                type="button"
                                onClick={() => setModalKodeTerbuka(false)}
                                disabled={memeriksaKode}
                                className="flex-1 rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-xs font-bold text-slate-600 transition hover:bg-slate-50 disabled:opacity-60"
                            >
                                Batal
                            </button>
                            <button
                                type="submit"
                                disabled={memeriksaKode}
                                className="flex flex-[1.2] items-center justify-center gap-2 rounded-xl bg-emerald-600 px-4 py-2.5 text-xs font-bold text-white transition hover:bg-emerald-700 disabled:cursor-not-allowed disabled:bg-slate-300"
                            >
                                {memeriksaKode && (
                                    <span className="h-3.5 w-3.5 animate-spin rounded-full border-2 border-white/30 border-t-white" />
                                )}
                                {memeriksaKode ? 'Memeriksa...' : 'Lanjutkan Scan'}
                            </button>
                        </div>
                    </form>
                </div>
            )}

            {modalTemanTerbuka && (
                <div className="fixed inset-0 z-50 flex items-end justify-center bg-slate-900/50 p-4 backdrop-blur-sm sm:items-center">
                    <form
                        onSubmit={(event) => {
                            event.preventDefault();
                            tambahTeman(kodeTeman);
                        }}
                        className="w-full max-w-md rounded-2xl bg-white p-5 shadow-2xl"
                    >
                        <div className="flex items-start gap-3">
                            <span className="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-amber-50 text-amber-600">
                                <UsersIcon className="h-5 w-5" />
                            </span>
                            <div>
                                <h2 className="text-sm font-bold text-slate-900">Tambah Teman Bermain</h2>
                                <p className="mt-1 text-xs leading-relaxed text-slate-500">
                                    {wajibKodeBooking
                                        ? 'Masukkan kode booking yang sedang berlaku, lalu kode pengguna dari menu Profil temanmu. QR code mereka berisi kode yang sama.'
                                        : 'Masukkan kode pengguna dari menu Profil temanmu, atau scan QR code mereka. Kode booking tidak wajib di mode ini.'}
                                </p>
                            </div>
                        </div>

                        <label htmlFor="kode_booking_teman" className="mt-4 block text-[11px] font-semibold text-slate-600">
                            Kode Booking {wajibKodeBooking ? <span className="text-rose-500">*</span> : <span className="font-normal text-slate-400">(opsional)</span>}
                        </label>
                        <input
                            id="kode_booking_teman"
                            type="text"
                            value={kodeBooking}
                            onChange={(event) => simpanKodeBooking(event.target.value.toUpperCase())}
                            placeholder={wajibKodeBooking ? 'Contoh: BKG-ABC123' : 'Boleh dikosongkan'}
                            autoComplete="off"
                            className={`mt-1 w-full rounded-xl border px-3.5 py-2.5 text-sm font-semibold uppercase text-slate-800 shadow-sm transition placeholder:font-normal placeholder:normal-case placeholder:text-slate-400 focus:outline-none focus:ring-2 focus:ring-emerald-500/20 ${
                                errors?.kode_booking ? 'border-rose-300 bg-rose-50/40' : 'border-slate-200 bg-white focus:border-emerald-500'
                            }`}
                        />
                        {errors?.kode_booking && (
                            <p className="mt-1.5 text-xs font-medium leading-relaxed text-rose-600">{errors.kode_booking}</p>
                        )}
                        {!wajibKodeBooking && (
                            <p className="mt-1.5 text-[11px] leading-relaxed text-slate-400">
                                Sistem sedang memakai mode tanpa kode booking, jadi kode pengguna atau QR bisa langsung ditambahkan.
                            </p>
                        )}

                        <label htmlFor="kode_teman" className="mt-4 block text-[11px] font-semibold text-slate-600">
                            Kode Pengguna
                        </label>
                        <input
                            id="kode_teman"
                            type="text"
                            value={kodeTeman}
                            onChange={(event) => setKodeTeman(event.target.value.toUpperCase())}
                            placeholder="Contoh: PG-ABC123"
                            autoComplete="off"
                            className={`mt-1 w-full rounded-xl border px-3.5 py-2.5 text-sm font-semibold uppercase text-slate-800 shadow-sm transition placeholder:font-normal placeholder:normal-case placeholder:text-slate-400 focus:outline-none focus:ring-2 focus:ring-emerald-500/20 ${
                                galatTeman ? 'border-rose-300 bg-rose-50/40' : 'border-slate-200 bg-white focus:border-emerald-500'
                            }`}
                        />
                        {galatTeman && <p className="mt-1.5 text-xs font-medium leading-relaxed text-rose-600">{galatTeman}</p>}

                        <p className="mt-2 text-[11px] text-slate-400">
                            Terdaftar {temanBermain.length} dari {batasTeman} teman · daftar main {jumlahAnggota}/{kapasitasMeja} orang.
                        </p>

                        <div className="mt-5 flex gap-2">
                            <button
                                type="button"
                                onClick={() => setModalTemanTerbuka(false)}
                                disabled={menambahTeman}
                                className="flex-1 rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-xs font-bold text-slate-600 transition hover:bg-slate-50 disabled:opacity-60"
                            >
                                Batal
                            </button>
                            <button
                                type="submit"
                                disabled={menambahTeman || kodeTeman.trim() === ''}
                                className="flex-[1.2] rounded-xl bg-emerald-600 px-4 py-2.5 text-xs font-bold text-white transition hover:bg-emerald-700 disabled:cursor-not-allowed disabled:bg-slate-300"
                            >
                                {menambahTeman ? 'Menambah...' : 'Tambah Teman'}
                            </button>
                        </div>
                    </form>
                </div>
            )}

            <ScanQrTeman
                open={scanTemanTerbuka}
                onClose={tutupScanTeman}
                onKode={tambahTeman}
            />

            {sedangProsesScan && (
                <div
                    className="fixed inset-0 z-[70] flex items-center justify-center bg-slate-900/50 p-4 backdrop-blur-sm"
                    role="status"
                    aria-live="polite"
                    aria-busy="true"
                >
                    <div className="w-full max-w-xs rounded-3xl bg-white p-6 text-center shadow-2xl">
                        <div className="relative mx-auto flex h-20 w-20 items-center justify-center">
                            <span className="absolute inset-0 animate-spin rounded-full border-4 border-emerald-100 border-t-emerald-600" />
                            <span className="absolute inset-2 animate-pulse rounded-full bg-emerald-50" />
                            <ScanIcon className="relative h-7 w-7 text-emerald-600" />
                        </div>
                        <h2 className="mt-5 text-sm font-bold text-slate-900">{judulLoadingScan}</h2>
                        <p className="mt-1.5 text-[11px] leading-relaxed text-slate-500">{keteranganLoadingScan}</p>
                        <div className="mt-4 flex items-center justify-center gap-1.5">
                            <span className="h-1.5 w-1.5 animate-bounce rounded-full bg-emerald-500 [animation-delay:-0.2s]" />
                            <span className="h-1.5 w-1.5 animate-bounce rounded-full bg-emerald-500 [animation-delay:-0.1s]" />
                            <span className="h-1.5 w-1.5 animate-bounce rounded-full bg-emerald-500" />
                        </div>
                    </div>
                </div>
            )}
        </>
    );
}

Point.layout = (page) => <UserLayout>{page}</UserLayout>;
