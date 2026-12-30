<?php

use App\Http\Controllers\Admin\AdminController;
use App\Http\Controllers\Admin\AntrianPoinController;
use App\Http\Controllers\Admin\AturanDasarFaanController;
use App\Http\Controllers\Admin\AturanMahjongController;
use App\Http\Controllers\Admin\AturanPembayaranController;
use App\Http\Controllers\Admin\AturanPointController;
use App\Http\Controllers\Admin\AuthController as AdminAuthController;
use App\Http\Controllers\Admin\BookingController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\FaanHandController;
use App\Http\Controllers\Admin\HargaJamMainController;
use App\Http\Controllers\Admin\JamMainController;
use App\Http\Controllers\Admin\KasirController;
use App\Http\Controllers\Admin\KategoriFaanController;
use App\Http\Controllers\Admin\KategoriMenuController;
use App\Http\Controllers\Admin\MahjongFaanRuleController;
use App\Http\Controllers\Admin\MejaController;
use App\Http\Controllers\Admin\MenuController;
use App\Http\Controllers\Admin\NotifikasiBookingController;
use App\Http\Controllers\Admin\PanggilanStaffController as AdminPanggilanStaffController;
use App\Http\Controllers\Admin\PembayaranController;
use App\Http\Controllers\Admin\PengaturanAiController;
use App\Http\Controllers\Admin\PengaturanScanPointController;
use App\Http\Controllers\Admin\PengaturanTvController;
use App\Http\Controllers\Admin\PenggunaController;
use App\Http\Controllers\Admin\PostController;
use App\Http\Controllers\Admin\PrinterController;
use App\Http\Controllers\Admin\QrcodevenueController;
use App\Http\Controllers\Admin\SettingBookingRoomController;
use App\Http\Controllers\Admin\StatusVoucherController;
use App\Http\Controllers\Admin\SuplayerFoodController;
use App\Http\Controllers\Admin\VanueController;
use App\Http\Controllers\Admin\VerifikasiRegistrasiController;
use App\Http\Controllers\Admin\VerifikasiwhatsappController;
use App\Http\Controllers\Admin\VoucherController;
use App\Http\Controllers\LeaderboardController;
use App\Http\Controllers\TvController;
use App\Http\Controllers\User\AuthController;
use App\Http\Controllers\User\GoogleAuthController;
use App\Http\Controllers\User\MejaSiapaMenangController;
use App\Http\Controllers\User\NotifikasiPenggunaController;
use App\Http\Controllers\User\PageController;
use App\Http\Controllers\User\PanggilanStaffController;
use App\Http\Controllers\User\PesananController;
use App\Http\Controllers\User\PointController;
use App\Http\Controllers\User\RankingController;
use App\Http\Controllers\User\TemanBermainController;
use App\Http\Controllers\Webhook\FonnteWebhookController;
use Illuminate\Support\Facades\Route;

Route::get('/', [PageController::class, 'landing'])->name('landing');
Route::get('/home', [PageController::class, 'home'])->name('home');
Route::get('/leaderboard', [LeaderboardController::class, 'index'])->name('leaderboard');
Route::get('/tv', [TvController::class, 'index'])->name('tv');
Route::get('/pesan', [PageController::class, 'pesan'])->name('pesan');
Route::get('/meja', [PageController::class, 'meja'])->name('meja');
Route::get('/meja/cari-pengguna', [PageController::class, 'cariPengguna'])->name('meja.cari-pengguna');
Route::get('/meja/{meja}/qr', [PageController::class, 'qrMeja'])->name('meja.qr');
Route::post('/meja/{meja}/pemain', [PageController::class, 'storePemain'])->name('meja.pemain.store');
Route::delete('/meja/{meja}/pemain/{pemain}', [PageController::class, 'destroyPemain'])->name('meja.pemain.destroy');
Route::post('/meja/{meja}/tukar-kursi', [PageController::class, 'tukarKursi'])->name('meja.kursi.tukar');
Route::post('/meja/{meja}/dealer', [PageController::class, 'aturDealer'])->name('meja.dealer.atur');
Route::post('/meja/{meja}/dealer/kocok', [PageController::class, 'kocokDealer'])->name('meja.dealer.kocok');
Route::post('/meja/{meja}/aturan-main', [PageController::class, 'pilihAturanMain'])->name('meja.aturan-main');
Route::post('/meja/{meja}/angin-putaran', [PageController::class, 'pilihAnginPutaran'])->name('meja.angin-putaran');
Route::post('/meja/{meja}/siapa-menang/foto', [MejaSiapaMenangController::class, 'foto'])->name('meja.siapa-menang.foto');
Route::post('/meja/{meja}/siapa-menang/hitung', [MejaSiapaMenangController::class, 'hitung'])->name('meja.siapa-menang.hitung');
Route::post('/meja/{meja}/siapa-menang/simpan', [MejaSiapaMenangController::class, 'simpan'])->name('meja.siapa-menang.simpan');
Route::delete('/meja/{meja}/sesi', [MejaSiapaMenangController::class, 'kosongkanSesi'])->name('meja.sesi.kosongkan');
Route::get('/meja/cari', [PageController::class, 'cariMeja'])->name('meja.cari');
Route::post('/pesan', [PesananController::class, 'store'])->name('pesan.store');
Route::post('/panggil-staff', [PanggilanStaffController::class, 'store'])->name('panggil-staff.store');
Route::patch('/panggil-staff/{panggilanStaff}/batal', [PanggilanStaffController::class, 'batal'])->name('panggil-staff.batal');
Route::get('/aturan', [PageController::class, 'aturan'])->name('aturan');
Route::get('/redaksi', [PageController::class, 'redaksi'])->name('redaksi');

Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
Route::post('/login', [AuthController::class, 'login'])->name('login.store');
Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
Route::post('/register', [AuthController::class, 'register'])->name('register.store');
Route::post('/register/verifikasi', [AuthController::class, 'mulaiVerifikasiRegister'])
    ->middleware('throttle:otp-register')
    ->name('register.verifikasi');
Route::get('/register/verifikasi/status', [AuthController::class, 'statusVerifikasiRegister'])
    ->name('register.verifikasi.status');
Route::post('/register/verifikasi/batal', [AuthController::class, 'batalkanVerifikasiRegister'])
    ->name('register.verifikasi.batal');

Route::post('/webhook/fonnte', [FonnteWebhookController::class, 'handle'])->name('webhook.fonnte');

Route::get('/auth/google', [GoogleAuthController::class, 'redirect'])->name('auth.google');
Route::get('/auth/google/callback', [GoogleAuthController::class, 'callback'])->name('auth.google.callback');

Route::middleware('pengguna.auth')->group(function () {
    Route::get('/booking', [PageController::class, 'booking'])->name('booking');
    Route::post('/booking', [PageController::class, 'storeBooking'])->name('booking.store');
    Route::get('/room-booking', [PageController::class, 'roomBooking'])->name('room.booking');
    Route::post('/room-booking/{kodeRoom}/join', [PageController::class, 'joinRoomBooking'])->name('room.booking.join');
    Route::get('/booking/pembayaran/{kodePembayaran}', [PageController::class, 'pembayaran'])->name('booking.pembayaran');
    Route::post('/booking/pembayaran/{kodePembayaran}', [PageController::class, 'storePembayaran'])->name('booking.pembayaran.store');
    Route::delete('/booking/pembayaran/{kodePembayaran}/sesi/{booking}', [PageController::class, 'destroyPembayaranSesi'])->name('booking.pembayaran.sesi.destroy');
    Route::get('/riwayat', [PageController::class, 'riwayat'])->name('riwayat');
    Route::get('/riwayat/pesanan', [PesananController::class, 'riwayat'])->name('riwayat.pesanan');
    Route::get('/voucher', [PageController::class, 'voucher'])->name('voucher');
    Route::get('/ranking', [RankingController::class, 'index'])->name('ranking');
    Route::delete('/riwayat/{booking}', [PageController::class, 'destroyRiwayat'])->name('riwayat.destroy');
    Route::get('/riwayat/{booking}/tiket', [PageController::class, 'downloadTiket'])->name('riwayat.tiket');
    Route::get('/riwayat/{booking}/download', [PageController::class, 'downloadTiket'])->name('riwayat.download');
    Route::get('/profil', [PageController::class, 'profil'])->name('profil');
    Route::post('/profil/whatsapp/otp', [PageController::class, 'kirimOtpNowa'])
        ->middleware('throttle:otp-register')
        ->name('profil.nowa.otp');
    Route::post('/profil/whatsapp', [PageController::class, 'updateNowa'])->name('profil.nowa');
    Route::post('/profil/keluar', [AuthController::class, 'logout'])->name('profil.logout');
    Route::get('/notifikasi-pengguna', [NotifikasiPenggunaController::class, 'index'])->name('notifikasi.pengguna.index');
    Route::post('/notifikasi-pengguna/dibaca-semua', [NotifikasiPenggunaController::class, 'dibacaSemua'])->name('notifikasi.pengguna.dibaca-semua');
    Route::post('/notifikasi-pengguna/{notifikasi}/dibaca', [NotifikasiPenggunaController::class, 'dibaca'])->name('notifikasi.pengguna.dibaca');
    Route::get('/point', [PointController::class, 'index'])->name('point');
    Route::get('/point/hasil', [PointController::class, 'hasil'])->name('point.hasil');
    Route::post('/point/scan', [PointController::class, 'scan'])->name('point.scan');
    Route::post('/point/scan/manual', [PointController::class, 'scanManual'])->name('point.scan.manual');
    Route::post('/point/cek-booking', [PointController::class, 'cekBooking'])->name('point.cek-booking');
    Route::post('/point/scan/{scan}/kartu', [PointController::class, 'perbaruiKartu'])->name('point.kartu');
    Route::post('/point/scan/{scan}/bandingkan', [PointController::class, 'bandingkanBukaan'])->name('point.bandingkan');
    Route::post('/point/scan/{scan}/aturan', [PointController::class, 'pilihAturan'])->name('point.aturan');
    Route::post('/point/scan/{scan}/aturan-main', [PointController::class, 'pilihAturanMain'])->name('point.aturan-main');
    Route::post('/point/scan/{scan}/konfirmasi', [PointController::class, 'antre'])->name('point.konfirmasi');
    Route::delete('/point/scan/{scan}', [PointController::class, 'batalkan'])->name('point.batalkan');
    Route::post('/point/teman', [TemanBermainController::class, 'store'])->name('point.teman.store');
    Route::delete('/point/teman/{teman}', [TemanBermainController::class, 'destroy'])->name('point.teman.destroy');
});

Route::prefix('admin')->name('admin.')->group(function () {
    Route::get('/login', [AdminAuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AdminAuthController::class, 'login'])->name('login.store');

    Route::middleware('admin.auth')->group(function () {
        Route::post('/logout', [AdminAuthController::class, 'logout'])->name('logout');
        Route::redirect('/', '/admin/dashboard');
        Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
        Route::get('/kasir', [KasirController::class, 'index'])->name('kasir.index');
        Route::get('/kasir/notifikasi', [KasirController::class, 'notifikasi'])->name('kasir.notifikasi');
        Route::get('/printers', [PrinterController::class, 'index'])->name('printers.index');
        Route::post('/printers', [PrinterController::class, 'store'])->name('printers.store');
        Route::delete('/printers/{printer}', [PrinterController::class, 'destroy'])->name('printers.destroy');
        Route::get('/qrcodevenues', [QrcodevenueController::class, 'index'])->name('qrcodevenues.index');
        Route::post('/qrcodevenues', [QrcodevenueController::class, 'store'])->name('qrcodevenues.store');
        Route::put('/qrcodevenues/{qrcodevenue}', [QrcodevenueController::class, 'update'])->name('qrcodevenues.update');
        Route::delete('/qrcodevenues/{qrcodevenue}', [QrcodevenueController::class, 'destroy'])->name('qrcodevenues.destroy');
        Route::get('/qrcodevenues/{qrcodevenue}/download', [QrcodevenueController::class, 'download'])->name('qrcodevenues.download');
        Route::post('/kasir', [KasirController::class, 'store'])->name('kasir.store');
        Route::patch('/kasir/{pesanan}/status', [KasirController::class, 'updateStatus'])->name('kasir.status');
        Route::get('/panggilan-staffs', [AdminPanggilanStaffController::class, 'index'])->name('panggilan-staffs.index');
        Route::delete('/panggilan-staffs/{panggilanStaff}', [AdminPanggilanStaffController::class, 'destroy'])->name('panggilan-staffs.destroy');
        Route::get('/antrian-poin', [AntrianPoinController::class, 'index'])->name('antrian-poin.index');
        Route::post('/antrian-poin/{scan}/setujui', [AntrianPoinController::class, 'setujui'])->name('antrian-poin.setujui');
        Route::post('/antrian-poin/{scan}/tolak', [AntrianPoinController::class, 'tolak'])->name('antrian-poin.tolak');
        Route::post('/antrian-poin/{scan}/tarik', [AntrianPoinController::class, 'tarik'])->name('antrian-poin.tarik');
        Route::get('mejas/qr-code/semua', [MejaController::class, 'downloadAllQrCodes'])->name('mejas.qr-code.semua');
        Route::get('mejas/{meja}/qr-code/gambar', [MejaController::class, 'qrCodeImage'])->name('mejas.qr-code.gambar');
        Route::get('mejas/{meja}/qr-code', [MejaController::class, 'downloadQrCode'])->name('mejas.qr-code');
        Route::resource('mejas', MejaController::class)->except(['create', 'edit', 'show']);
        Route::resource('vanues', VanueController::class)->except(['create', 'edit', 'show']);
        Route::resource('jam-mains', JamMainController::class)->except(['create', 'edit', 'show']);
        Route::resource('harga-jam-mains', HargaJamMainController::class)->except(['create', 'edit', 'show']);
        Route::post('harga-jam-mains/paket', [HargaJamMainController::class, 'storePaket'])->name('harga-jam-mains.paket.store');
        Route::put('harga-jam-mains/paket/{paket}', [HargaJamMainController::class, 'updatePaket'])->name('harga-jam-mains.paket.update');
        Route::delete('harga-jam-mains/paket/{paket}', [HargaJamMainController::class, 'destroyPaket'])->name('harga-jam-mains.paket.destroy');
        Route::resource('kategori-menus', KategoriMenuController::class)->except(['create', 'edit', 'show']);
        Route::patch('menus/{menu}/status', [MenuController::class, 'updateStatus'])->name('menus.status');
        Route::resource('menus', MenuController::class)->except(['create', 'edit', 'show']);
        Route::resource('posts', PostController::class)->except(['create', 'edit', 'show']);
        Route::resource('admins', AdminController::class)->except(['create', 'edit', 'show']);
        Route::patch('bookings/{booking}/approve', [BookingController::class, 'approve'])->name('bookings.approve');
        Route::patch('bookings/{booking}/reject', [BookingController::class, 'reject'])->name('bookings.reject');
        Route::patch('bookings/{booking}/verifikasi-pembayaran', [BookingController::class, 'verifikasiPembayaran'])->name('bookings.verifikasi-pembayaran');
        Route::post('bookings', [BookingController::class, 'store'])->name('bookings.store');
        Route::resource('bookings', BookingController::class)->only(['index', 'destroy']);
        Route::patch('penggunas/{pengguna}/status', [PenggunaController::class, 'updateStatus'])->name('penggunas.status');
        Route::resource('penggunas', PenggunaController::class)->only(['index', 'destroy']);
        Route::post('faan-hands/coba-kombinasi', [FaanHandController::class, 'cobaKombinasi'])->name('faan-hands.coba-kombinasi');
        Route::delete('faan-hands/bulk', [FaanHandController::class, 'destroyBulk'])->name('faan-hands.bulk-destroy');
        Route::resource('faan-hands', FaanHandController::class)->except(['create', 'edit', 'show']);
        Route::resource('kategori-faans', KategoriFaanController::class)->except(['create', 'edit', 'show']);
        Route::resource('aturan-dasar-faans', AturanDasarFaanController::class)->except(['create', 'edit', 'show']);
        Route::patch('aturan-pembayarans/{aturan_pembayaran}/status', [AturanPembayaranController::class, 'toggleStatus'])->name('aturan-pembayarans.status');
        Route::resource('aturan-pembayarans', AturanPembayaranController::class)->except(['create', 'edit', 'show']);
        Route::get('aturan-mahjongs/kode-baru', [AturanMahjongController::class, 'kodeBaru'])->name('aturan-mahjongs.kode');
        Route::put('aturan-mahjongs/{aturanMahjong}/faan', [AturanMahjongController::class, 'updateFaan'])->name('aturan-mahjongs.faan');
        Route::get('aturan-mahjongs/wizard', [AturanMahjongController::class, 'wizard'])->name('aturan-mahjongs.wizard');
        Route::post('aturan-mahjongs/wizard', [AturanMahjongController::class, 'simpanWizard'])->name('aturan-mahjongs.wizard.simpan');
        Route::get('aturan-mahjongs/{aturanMahjong}', [AturanMahjongController::class, 'show'])->name('aturan-mahjongs.show');
        Route::resource('aturan-mahjongs', AturanMahjongController::class)->except(['create', 'edit', 'show']);
        Route::resource('aturan-points', AturanPointController::class)->except(['create', 'edit', 'show']);
        Route::resource('mahjong-faan-rules', MahjongFaanRuleController::class)->except(['create', 'edit', 'show']);
        Route::resource('status-vouchers', StatusVoucherController::class)->except(['create', 'edit', 'show']);
        Route::resource('suplayer-foods', SuplayerFoodController::class)->except(['create', 'edit', 'show']);
        Route::get('suplayer-foods/kode-baru', [SuplayerFoodController::class, 'kodeBaru'])->name('suplayer-foods.kode');
        Route::get('pengaturan-scan-points', [PengaturanScanPointController::class, 'index'])->name('pengaturan-scan-points.index');
        Route::put('pengaturan-scan-points', [PengaturanScanPointController::class, 'update'])->name('pengaturan-scan-points.update');
        Route::get('pengaturan-ai', [PengaturanAiController::class, 'index'])->name('pengaturan-ai.index');
        Route::put('pengaturan-ai', [PengaturanAiController::class, 'update'])->name('pengaturan-ai.update');
        Route::post('pengaturan-ai/uji-koneksi', [PengaturanAiController::class, 'ujiKoneksi'])->name('pengaturan-ai.uji-koneksi');
        Route::get('tv', [PengaturanTvController::class, 'index'])->name('tv.index');
        Route::put('tv', [PengaturanTvController::class, 'update'])->name('tv.update');
        Route::post('tv/slides', [PengaturanTvController::class, 'storeSlide'])->name('tv.slides.store');
        Route::put('tv/slides/urutan', [PengaturanTvController::class, 'urutanSlide'])->name('tv.slides.urutan');
        Route::delete('tv/slides/{slide}', [PengaturanTvController::class, 'destroySlide'])->name('tv.slides.destroy');
        Route::patch('setting-booking-rooms/{settingBookingRoom}/status', [SettingBookingRoomController::class, 'updateStatus'])->name('setting-booking-rooms.status');
        Route::resource('setting-booking-rooms', SettingBookingRoomController::class)->except(['create', 'edit', 'show']);
        Route::get('/vouchers', [VoucherController::class, 'index'])->name('vouchers.index');
        Route::get('/vouchers/{voucher}', [VoucherController::class, 'show'])->name('vouchers.show');
        Route::patch('/vouchers/{voucher}/status', [VoucherController::class, 'updateStatus'])->name('vouchers.status');
        Route::delete('/vouchers/{voucher}', [VoucherController::class, 'destroy'])->name('vouchers.destroy');
        Route::get('/notifikasi', [NotifikasiBookingController::class, 'index'])->name('notifikasi.index');
        Route::post('/notifikasi/dibaca-semua', [NotifikasiBookingController::class, 'dibacaSemua'])->name('notifikasi.dibaca-semua');
        Route::post('/notifikasi/{notifikasi}/dibaca', [NotifikasiBookingController::class, 'dibaca'])->name('notifikasi.dibaca');
        Route::get('/pembayarans', [PembayaranController::class, 'index'])->name('pembayarans.index');
        Route::post('/pembayarans', [PembayaranController::class, 'store'])->name('pembayarans.store');
        Route::delete('/pembayarans/{pembayaran}', [PembayaranController::class, 'destroy'])->name('pembayarans.destroy');
        Route::resource('verifikasi-whatsapps', VerifikasiwhatsappController::class)
            ->except(['create', 'edit', 'show'])
            ->parameters(['verifikasi-whatsapps' => 'verifikasiwhatsapp']);
        Route::get('/verifikasi-registrasis', [VerifikasiRegistrasiController::class, 'index'])
            ->name('verifikasi-registrasis.index');
        Route::post('/verifikasi-registrasis/webhook-otomatis', [VerifikasiRegistrasiController::class, 'aktifkanWebhook'])
            ->name('verifikasi-registrasis.webhook');
        Route::post('/verifikasi-registrasis/{verifikasiRegistrasi}/setujui', [VerifikasiRegistrasiController::class, 'setujui'])
            ->name('verifikasi-registrasis.setujui');
        Route::delete('/verifikasi-registrasis/{verifikasiRegistrasi}', [VerifikasiRegistrasiController::class, 'destroy'])
            ->name('verifikasi-registrasis.destroy');
    });
});
