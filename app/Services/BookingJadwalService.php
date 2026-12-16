<?php

namespace App\Services;

use App\Models\Booking;
use App\Models\Pengaturanscanpoint;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Throwable;

/**
 * Memeriksa apakah sebuah kode booking sedang berlaku. Dipakai bersama oleh
 * scan point dan penambahan teman bermain supaya aturan waktunya identik.
 */
class BookingJadwalService
{
    /**
     * Toleransi bawaan setelah jam main berakhir.
     *
     * @deprecated Gunakan Pengaturanscanpoint::toleransiMenit() agar mengikuti
     *             pengaturan admin.
     */
    public const TOLERANSI_MENIT = Pengaturanscanpoint::TOLERANSI_MENIT_DEFAULT;

    private const ZONA_WAKTU = 'Asia/Jakarta';

    /**
     * Kode booking boleh dipakai pengguna lain selama jadwalnya valid.
     *
     * @return array{valid: bool, message: string}
     */
    public function periksaKodeBooking(string $kodeBooking, string $aktivitas = 'scan point'): array
    {
        $kodeBooking = trim($kodeBooking);
        $toleransiMenit = Pengaturanscanpoint::toleransiMenit();

        $bookings = Booking::query()
            ->where('kode_booking', $kodeBooking)
            ->where('status_hapus', '!=', '1')
            ->get();

        if ($bookings->isEmpty()) {
            return [
                'valid' => false,
                'message' => 'Kode booking tidak ditemukan.',
            ];
        }

        // Satu kode booking dipakai bersama oleh semua sesi (mis. 18-19 dan
        // 19-20). Ambil sesi dengan waktu selesai paling akhir agar kode tetap
        // valid selama seluruh rangkaian sesi main, bukan hanya sesi terakhir
        // yang tersimpan.
        $booking = $bookings
            ->sortByDesc(fn (Booking $item): string => substr((string) $item->tgl_main, 0, 10).' '.substr((string) $item->jam_selesai, 0, 5))
            ->first();

        try {
            $sekarang = Carbon::now(self::ZONA_WAKTU);
            $tanggalMain = Carbon::parse((string) $booking->tgl_main, self::ZONA_WAKTU)->startOfDay();
            $jamSelesai = substr((string) $booking->jam_selesai, 0, 5);
            $batasBerlaku = Carbon::parse($tanggalMain->toDateString().' '.$jamSelesai, self::ZONA_WAKTU)
                ->addMinutes($toleransiMenit);

            // Kode baru berlaku sejak sesi paling awal, bukan sebelum jam main
            // dimulai.
            $sesiAwal = $bookings
                ->sortBy(fn (Booking $item): string => substr((string) $item->tgl_main, 0, 10).' '.substr((string) $item->jam_mulai, 0, 5))
                ->first();
            $jamMulai = substr((string) $sesiAwal->jam_mulai, 0, 5);
            $mulaiBerlaku = Carbon::parse($tanggalMain->toDateString().' '.$jamMulai, self::ZONA_WAKTU);
        } catch (Throwable) {
            return [
                'valid' => false,
                'message' => 'Jadwal booking tidak valid. Hubungi admin untuk bantuan.',
            ];
        }

        $label = ucfirst($aktivitas);
        $hariIni = $sekarang->copy()->startOfDay();

        if ($tanggalMain->lt($hariIni)) {
            return [
                'valid' => false,
                'message' => 'Tanggal booking sudah lewat, '.$aktivitas.' tidak dapat dilakukan.',
            ];
        }

        if ($tanggalMain->gt($hariIni)) {
            return [
                'valid' => false,
                'message' => $label.' baru bisa dilakukan pada hari booking, yaitu '.$tanggalMain->translatedFormat('d F Y').' (WIB).',
            ];
        }

        if ($sekarang->lessThan($mulaiBerlaku)) {
            return [
                'valid' => false,
                'message' => $label.' baru bisa dilakukan mulai jam '.$jamMulai.' WIB sesuai jadwal booking.',
            ];
        }

        if ($sekarang->greaterThan($batasBerlaku)) {
            return [
                'valid' => false,
                'message' => 'Waktu main sudah lewat lebih dari '.$toleransiMenit.' menit, '.$aktivitas.' tidak dapat dilakukan.',
            ];
        }

        return [
            'valid' => true,
            'message' => 'Kode booking valid. Silakan lanjutkan '.$aktivitas.'.',
        ];
    }

    /**
     * Booking aktif terbaru untuk sebuah kode booking. Kode booking bisa
     * dipakai bersama oleh beberapa sesi (mis. 18-19 dan 19-20), sehingga sesi
     * dengan waktu selesai paling akhir yang dipilih.
     */
    public function bookingAktif(string $kodeBooking): ?Booking
    {
        $daftar = $this->daftarBookingAktif($kodeBooking);

        if ($daftar->isEmpty()) {
            return null;
        }

        // Satu kode booking dipakai bersama oleh seluruh rangkaian sesi main.
        // Ambil sesi dengan waktu selesi paling akhir agar kode tetap valid
        // selama seluruh rangkaian sesi main, bukan hanya sesi terakhir yang
        // tersimpan.
        return $daftar
            ->sortByDesc(fn (Booking $item): string => substr((string) $item->tgl_main, 0, 10).' '.substr((string) $item->jam_selesi, 0, 5))
            ->first();
    }

    /**
     * Sesi awal untuk sebuah kode booking, yaitu sesi dengan jam mulai paling
     * dini. Kode booking baru berlaku sejak sesi ini, bukan sebelum jam main
     * dimulai.
     */
    public function bookingAwal(string $kodeBooking): ?Booking
    {
        $daftar = $this->daftarBookingAktif($kodeBooking);

        if ($daftar->isEmpty()) {
            return null;
        }

        return $daftar
            ->sortBy(fn (Booking $item): string => substr((string) $item->tgl_main, 0, 10).' '.substr((string) $item->jam_mulai, 0, 5))
            ->first();
    }

    /**
     * @return Collection<int, Booking>
     */
    private function daftarBookingAktif(string $kodeBooking): Collection
    {
        return Booking::query()
            ->where('kode_booking', $kodeBooking)
            ->where('status_hapus', '!=', '1')
            ->get();
    }
}
