const ambil = (id) => document.getElementById(id);

const tombolLogin = document.querySelectorAll('.tombol-login');
const tombolButuhLogin = document.querySelectorAll('.butuh-login');
const modalLogin = ambil('loginModal');
const tombolTutupLogin = document.querySelector('.tutup-login');
const formLogin = ambil('loginForm');
const statusForm = ambil('formStatus');
const namaInput = ambil('nama');
const passwordInput = ambil('password');
const formRegister = ambil('registerForm');
const formAdminGate = ambil('adminGateForm');
const formAdminLogin = ambil('adminLoginForm');
const namaRegisterInput = ambil('namaRegister');
const emailRegisterInput = ambil('emailRegister');
const jenisKelaminRegisterInput = ambil('jenisKelaminRegister');
const kelompokUmurRegisterInput = ambil('kelompokUmurRegister');
const passwordRegisterInput = ambil('passwordRegister');
const konfirmasiPasswordInput = ambil('konfirmasiPassword');
const negaraRegisterInput = ambil('negaraRegister');
const wilayahIndonesia = ambil('wilayahIndonesia');
const provinsiRegisterInput = ambil('provinsiRegister');
const kotaKabupatenRegisterInput = ambil('kotaKabupatenRegister');
const kecamatanRegisterInput = ambil('kecamatanRegister');
const statusWilayah = ambil('statusWilayah');
const tombolBukaRegister = ambil('bukaRegister');
const tombolBukaRegisterLanding = ambil('bukaRegisterLanding');
const tombolKembaliKeLogin = ambil('kembaliKeLogin');
const tombolKembaliKeLoginDariVerifikasi = ambil('kembaliKeLoginDariVerifikasi');
const tombolBukaAdminGate = ambil('bukaAdminGate');
const tombolKembaliDariAdminGate = ambil('kembaliDariAdminGate');
const tombolKembaliKeAdminGate = ambil('kembaliKeAdminGate');
const adminGatePasswordInput = ambil('adminGatePassword');
const namaAdminInput = ambil('namaAdmin');
const passwordAdminInput = ambil('passwordAdmin');
const formVerifyEmail = ambil('verifyEmailForm');
const emailVerifyInput = ambil('emailVerify');
const otpVerifyInput = ambil('otpVerify');
const tombolKirimUlangOtp = ambil('resendOtp');
const judulModal = ambil('loginTitle');
const pesanModal = document.querySelector('.pesan-login');
const tombolLihatPassword = ambil('togglePassword');
let passwordTerlihat = false;
const apiWilayahIndonesia = 'https://www.emsifa.com/api-wilayah-indonesia/v2';
const permintaanWilayah = {};

if (negaraRegisterInput.options.length <= 1) {
    negaraRegisterInput.disabled = true;
    statusWilayah.textContent = 'Daftar negara tidak berhasil dimuat. Muat ulang halaman.';
}

function resetPilihanWilayah(select, placeholder) {
    select.replaceChildren(new Option(placeholder, ''));
    select.disabled = true;
}

function namaPilihan(select) {
    return select.value ? select.selectedOptions[0].textContent : '';
}

function resetRangkaianWilayah() {
    Object.values(permintaanWilayah).forEach((controller) => controller.abort());
    resetPilihanWilayah(provinsiRegisterInput, 'Pilih provinsi');
    resetPilihanWilayah(kotaKabupatenRegisterInput, 'Pilih kota/kabupaten');
    resetPilihanWilayah(kecamatanRegisterInput, 'Pilih kecamatan');
}

async function muatPilihanWilayah(select, url, placeholder, key) {
    if (permintaanWilayah[key]) {
        permintaanWilayah[key].abort();
    }

    const controller = new AbortController();
    permintaanWilayah[key] = controller;
    resetPilihanWilayah(select, placeholder);
    statusWilayah.textContent = 'Memuat data wilayah...';

    try {
        const response = await fetch(url, { signal: controller.signal });
        if (!response.ok) {
            throw new Error('Data wilayah tidak dapat dimuat dari API.');
        }

        const result = await response.json();
        if (!Array.isArray(result.data)) {
            throw new Error('Format data wilayah dari API tidak sesuai.');
        }

        if (permintaanWilayah[key] !== controller) {
            return;
        }

        result.data.forEach((item) => {
            select.add(new Option(item.name, item.id));
        });
        select.disabled = result.data.length === 0;
        statusWilayah.textContent = result.data.length
            ? ''
            : 'Data wilayah untuk pilihan ini tidak tersedia.';
    } catch (error) {
        if (error.name === 'AbortError') {
            return;
        }

        if (permintaanWilayah[key] === controller) {
            statusWilayah.textContent = error instanceof Error
                ? error.message
                : 'Gagal memuat data wilayah. Periksa koneksi internet.';
        }
    }
}

negaraRegisterInput.addEventListener('change', async () => {
    resetRangkaianWilayah();
    statusWilayah.textContent = '';
    wilayahIndonesia.hidden = negaraRegisterInput.value !== 'Indonesia';

    if (negaraRegisterInput.value === 'Indonesia') {
        await muatPilihanWilayah(
            provinsiRegisterInput,
            `${apiWilayahIndonesia}/provinces.json`,
            'Pilih provinsi',
            'provinsi'
        );
    } else if (negaraRegisterInput.value) {
        statusWilayah.textContent = 'Pilihan provinsi, kota/kabupaten, dan kecamatan otomatis saat ini tersedia untuk Indonesia.';
    }
});

provinsiRegisterInput.addEventListener('change', async () => {
    resetPilihanWilayah(kotaKabupatenRegisterInput, 'Pilih kota/kabupaten');
    resetPilihanWilayah(kecamatanRegisterInput, 'Pilih kecamatan');
    statusWilayah.textContent = '';

    if (provinsiRegisterInput.value) {
        await muatPilihanWilayah(
            kotaKabupatenRegisterInput,
            `${apiWilayahIndonesia}/regencies/${encodeURIComponent(provinsiRegisterInput.value)}.json`,
            'Pilih kota/kabupaten',
            'kotaKabupaten'
        );
    }
});

kotaKabupatenRegisterInput.addEventListener('change', async () => {
    resetPilihanWilayah(kecamatanRegisterInput, 'Pilih kecamatan');
    statusWilayah.textContent = '';

    if (kotaKabupatenRegisterInput.value) {
        await muatPilihanWilayah(
            kecamatanRegisterInput,
            `${apiWilayahIndonesia}/districts/${encodeURIComponent(kotaKabupatenRegisterInput.value)}.json`,
            'Pilih kecamatan',
            'kecamatan'
        );
    }
});

formLogin.setAttribute('novalidate', 'true');
formRegister.setAttribute('novalidate', 'true');

function validasiLogin() {
    const nama = namaInput.value.trim();
    const password = passwordInput.value.trim();

    if (nama.length === 0 || password.length === 0) {
        statusForm.textContent = 'Nama dan password wajib diisi.';
        statusForm.classList.remove('berhasil');
        return false;
    }

    statusForm.textContent = '';
    statusForm.classList.remove('berhasil');
    return true;
}

function aturTampilanPassword() {
    passwordInput.type = passwordTerlihat ? 'text' : 'password';
}

namaInput.addEventListener('input', validasiLogin);

tombolLihatPassword.addEventListener('click', () => {
    passwordTerlihat = !passwordTerlihat;
    aturTampilanPassword();

    tombolLihatPassword.setAttribute('aria-label', passwordTerlihat ? 'Sembunyikan password' : 'Tampilkan password');
    tombolLihatPassword.title = passwordTerlihat ? 'Sembunyikan password' : 'Tampilkan password';
    tombolLihatPassword.innerHTML = '&#128065;';
    passwordInput.focus();
});

aturTampilanPassword();

function tampilkanFormLogin() {
    formLogin.hidden = false;
    formRegister.hidden = true;
    formAdminGate.hidden = true;
    formAdminLogin.hidden = true;
    formVerifyEmail.hidden = true;
    judulModal.textContent = 'Login';
    pesanModal.textContent = 'Tolong Login Dulu.';
}

function tampilkanFormRegister() {
    formLogin.hidden = true;
    formRegister.hidden = false;
    formAdminGate.hidden = true;
    formAdminLogin.hidden = true;
    formVerifyEmail.hidden = true;
    judulModal.textContent = 'Register';
    pesanModal.textContent = 'Buat akun baru.';
    statusForm.textContent = '';
    statusForm.classList.remove('berhasil');
    namaRegisterInput.focus();
}

function tampilkanFormVerifikasi(email = '') {
    formLogin.hidden = true;
    formRegister.hidden = true;
    formAdminGate.hidden = true;
    formAdminLogin.hidden = true;
    formVerifyEmail.hidden = false;
    emailVerifyInput.value = email;
    judulModal.textContent = 'Verifikasi Email';
    pesanModal.textContent = 'Masukkan kode 6 digit yang dikirim ke email Anda.';
    statusForm.textContent = '';
    statusForm.classList.remove('berhasil');
    otpVerifyInput.focus();
}

function tampilkanFormAdminGate() {
    formLogin.hidden = true;
    formRegister.hidden = true;
    formAdminGate.hidden = false;
    formAdminLogin.hidden = true;
    formVerifyEmail.hidden = true;
    judulModal.textContent = 'Khusus Admin';
    pesanModal.textContent = 'Verifikasi password akses admin terlebih dahulu.';
    statusForm.textContent = '';
    statusForm.classList.remove('berhasil');
    adminGatePasswordInput.value = '';
    adminGatePasswordInput.focus();
}

function tampilkanFormAdminLogin() {
    formLogin.hidden = true;
    formRegister.hidden = true;
    formAdminGate.hidden = true;
    formAdminLogin.hidden = false;
    formVerifyEmail.hidden = true;
    judulModal.textContent = 'Login Admin';
    pesanModal.textContent = 'Masukkan akun admin untuk melanjutkan.';
    namaAdminInput.focus();
}

const parameterURL = new URLSearchParams(window.location.search);
const hasilLogin = parameterURL.get('login');
const hasilRegister = parameterURL.get('register');
if (hasilLogin || hasilRegister) {
    modalLogin.classList.add('terbuka');
    modalLogin.setAttribute('aria-hidden', 'false');

    if (hasilRegister) {
        if (hasilRegister === 'berhasil') {
            tampilkanFormLogin();
            statusForm.textContent = 'Pendaftaran berhasil. Silakan login.';
            statusForm.classList.add('berhasil');
            namaInput.focus();
        } else {
            tampilkanFormRegister();
            statusForm.textContent = hasilRegister === 'nama_dipakai'
                ? 'Nama pengguna sudah digunakan.'
                : hasilRegister === 'data_tidak_valid'
                    ? 'Data pendaftaran tidak valid.'
                    : 'Pendaftaran belum dapat diproses. Periksa koneksi database.';
        }
    } else {
        tampilkanFormLogin();
        statusForm.textContent = hasilLogin === 'gagal'
            ? 'Nama atau password salah.'
            : 'Login belum dapat diproses. Periksa koneksi database.';
        namaInput.focus();
    }
}

function bukaModalLogin(event) {
    event.preventDefault();
    modalLogin.classList.add('terbuka');
    modalLogin.setAttribute('aria-hidden', 'false');
    namaInput.focus();
}

function tutupModalLogin() {
    modalLogin.classList.remove('terbuka');
    modalLogin.setAttribute('aria-hidden', 'true');
    statusForm.textContent = '';
    statusForm.classList.remove('berhasil');
    tampilkanFormLogin();
}

tombolLogin.forEach((tombol) => {
    tombol.addEventListener('click', bukaModalLogin);
});
tombolButuhLogin.forEach((tombol) => {
    tombol.addEventListener('click', (event) => {
        event.preventDefault();
        bukaModalLogin(event);
        pesanModal.textContent = tombol.dataset.loginMessage || 'Silakan login untuk melanjutkan.';
    });
});
tombolTutupLogin.addEventListener('click', tutupModalLogin);
tombolBukaRegister.addEventListener('click', tampilkanFormRegister);
tombolBukaRegisterLanding.addEventListener('click', (event) => {
    event.preventDefault();
    modalLogin.classList.add('terbuka');
    modalLogin.setAttribute('aria-hidden', 'false');
    tampilkanFormRegister();
});
tombolBukaAdminGate.addEventListener('click', tampilkanFormAdminGate);
tombolKembaliKeLogin.addEventListener('click', () => {
    tampilkanFormLogin();
    statusForm.textContent = '';
    statusForm.classList.remove('berhasil');
    namaInput.focus();
});
tombolKembaliKeLoginDariVerifikasi.addEventListener('click', () => {
    tampilkanFormLogin();
    statusForm.textContent = '';
    statusForm.classList.remove('berhasil');
    namaInput.focus();
});
tombolKembaliDariAdminGate.addEventListener('click', () => {
    adminGatePasswordInput.value = '';
    tampilkanFormLogin();
    statusForm.textContent = '';
    namaInput.focus();
});
tombolKembaliKeAdminGate.addEventListener('click', () => {
    tampilkanFormAdminGate();
});

modalLogin.addEventListener('click', (event) => {
    if (event.target === modalLogin) {
        tutupModalLogin();
    }
});

document.addEventListener('keydown', (event) => {
    if (event.key === 'Escape' && modalLogin.classList.contains('terbuka')) {
        tutupModalLogin();
    }
});

formLogin.addEventListener('submit', async (event) => {
    event.preventDefault();

    if (!validasiLogin()) {
        if (namaInput.value.trim().length === 0) {
            namaInput.focus();
        } else {
            passwordInput.focus();
        }
        return;
    }

    statusForm.textContent = '';
    statusForm.classList.remove('berhasil');

    await kirimForm(formLogin, {
        nama: namaInput.value.trim(),
        password: passwordInput.value
    }, (result) => {
        statusForm.textContent = result.message || 'Login berhasil.';
        statusForm.classList.add('berhasil');
        window.location.href = result.redirect || 'dasboard.html/beranda.html';
    });
});

formRegister.addEventListener('submit', async (event) => {
    event.preventDefault();

    const nama = namaRegisterInput.value.trim();
    const email = emailRegisterInput.value.trim();
    const jenisKelamin = jenisKelaminRegisterInput.value;
    const kelompokUmur = kelompokUmurRegisterInput.value;
    const password = passwordRegisterInput.value;
    const konfirmasiPassword = konfirmasiPasswordInput.value;
    const negara = negaraRegisterInput.value;
    const provinsi = namaPilihan(provinsiRegisterInput);
    const kotaKabupaten = namaPilihan(kotaKabupatenRegisterInput);
    const kecamatan = namaPilihan(kecamatanRegisterInput);

    if (!nama || !email || !jenisKelamin || !kelompokUmur || !negara || !password || !konfirmasiPassword) {
        statusForm.textContent = 'Nama, email, gender, kelompok umur, negara, dan password wajib diisi.';
        statusForm.classList.remove('berhasil');
        return;
    }
    if (!emailRegisterInput.checkValidity()) {
        statusForm.textContent = 'Masukkan alamat email yang valid.';
        statusForm.classList.remove('berhasil');
        emailRegisterInput.focus();
        return;
    }

    if (negara === 'Indonesia' && (!provinsi || !kotaKabupaten || !kecamatan)) {
        statusForm.textContent = 'Pilih provinsi, kota/kabupaten, dan kecamatan.';
        statusForm.classList.remove('berhasil');
        return;
    }

    if (password.length < 8) {
        statusForm.textContent = 'Password harus minimal 8 karakter.';
        statusForm.classList.remove('berhasil');
        passwordRegisterInput.focus();
        return;
    }

    if (password.length > 72) {
        statusForm.textContent = 'Password tidak boleh lebih dari 72 karakter.';
        statusForm.classList.remove('berhasil');
        passwordRegisterInput.focus();
        return;
    }

    if (password !== konfirmasiPassword) {
        statusForm.textContent = 'Konfirmasi password tidak sama.';
        statusForm.classList.remove('berhasil');
        konfirmasiPasswordInput.focus();
        return;
    }

    statusForm.textContent = '';
    statusForm.classList.remove('berhasil');

    await kirimForm(formRegister, {
        nama,
        email,
        jenis_kelamin: jenisKelamin,
        kelompok_umur: kelompokUmur,
        negara,
        provinsi: negara === 'Indonesia' ? provinsi : '',
        kota_kabupaten: negara === 'Indonesia' ? kotaKabupaten : '',
        kecamatan: negara === 'Indonesia' ? kecamatan : '',
        password,
        konfirmasi_password: konfirmasiPassword
    }, (result) => {
        namaInput.value = nama;
        tampilkanFormVerifikasi(result.data && result.data.email ? result.data.email : email);
        statusForm.textContent = result.message || 'Kode verifikasi telah dikirim ke email Anda.';
        statusForm.classList.add('berhasil');
    });
});

formVerifyEmail.addEventListener('submit', async (event) => {
    event.preventDefault();
    const email = emailVerifyInput.value.trim();
    const otp = otpVerifyInput.value.trim();
    if (!emailVerifyInput.checkValidity() || !/^\d{6}$/.test(otp)) {
        statusForm.textContent = 'Masukkan email valid dan kode OTP 6 digit.';
        statusForm.classList.remove('berhasil');
        if (!emailVerifyInput.checkValidity()) emailVerifyInput.focus();
        else otpVerifyInput.focus();
        return;
    }

    await kirimForm(formVerifyEmail, { email, otp }, (result) => {
        tampilkanFormLogin();
        passwordInput.value = '';
        otpVerifyInput.value = '';
        statusForm.textContent = result.message || 'Email berhasil diverifikasi. Silakan login.';
        statusForm.classList.add('berhasil');
        namaInput.focus();
    });
});

tombolKirimUlangOtp.addEventListener('click', async () => {
    if (!emailVerifyInput.checkValidity()) {
        statusForm.textContent = 'Masukkan email valid untuk mengirim ulang kode.';
        statusForm.classList.remove('berhasil');
        emailVerifyInput.focus();
        return;
    }

    tombolKirimUlangOtp.disabled = true;
    statusForm.textContent = 'Mengirim ulang kode...';
    statusForm.classList.remove('berhasil');
    try {
        const response = await fetch('koneksi.php/api/resend-otp.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ email: emailVerifyInput.value.trim() })
        });
        const result = await response.json();
        if (!response.ok || result.status !== 'success') {
            throw new Error(result.message || 'Kode belum dapat dikirim ulang.');
        }
        statusForm.textContent = result.message || 'Kode baru telah dikirim.';
        statusForm.classList.add('berhasil');
    } catch (error) {
        statusForm.textContent = error instanceof Error
            ? error.message
            : 'Kode belum dapat dikirim ulang. Periksa koneksi server.';
        statusForm.classList.remove('berhasil');
    } finally {
        tombolKirimUlangOtp.disabled = false;
    }
});

otpVerifyInput.addEventListener('input', () => {
    otpVerifyInput.value = otpVerifyInput.value.replace(/\D/g, '').slice(0, 6);
});

formAdminGate.addEventListener('submit', async (event) => {
    event.preventDefault();

    const password = adminGatePasswordInput.value;
    if (!password) {
        statusForm.textContent = 'Password akses admin wajib diisi.';
        statusForm.classList.remove('berhasil');
        adminGatePasswordInput.focus();
        return;
    }

    await kirimForm(formAdminGate, { password }, (result) => {
        adminGatePasswordInput.value = '';
        tampilkanFormAdminLogin();
        statusForm.textContent = result.message || 'Verifikasi berhasil.';
        statusForm.classList.add('berhasil');
    });
});

formAdminLogin.addEventListener('submit', async (event) => {
    event.preventDefault();

    const nama = namaAdminInput.value.trim();
    const password = passwordAdminInput.value;
    if (!nama || !password) {
        statusForm.textContent = 'Nama akun dan password admin wajib diisi.';
        statusForm.classList.remove('berhasil');
        return;
    }

    await kirimForm(formAdminLogin, { nama, password }, (result) => {
        window.location.href = result.redirect || 'koneksi.php/admin_dashboard.php';
    });
});

async function kirimForm(form, data, ketikaBerhasil) {
    const tombolKirim = form.querySelector('button[type="submit"]');
    tombolKirim.disabled = true;
    statusForm.textContent = 'Sedang memproses...';
    statusForm.classList.remove('berhasil');

    try {
        const response = await fetch(form.action, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify(data)
        });
        const result = await response.json();

        if (!response.ok || result.status !== 'success') {
            if (result.code === 'email_not_verified') {
                tampilkanFormVerifikasi(result.email || '');
                statusForm.textContent = result.message || 'Email belum diverifikasi.';
                return;
            }
            throw new Error(result.message || 'Permintaan belum dapat diproses.');
        }

        ketikaBerhasil(result);
    } catch (error) {
        statusForm.textContent = error instanceof Error
            ? error.message
            : 'Tidak dapat terhubung ke server. Pastikan Apache dan MySQL aktif.';
        statusForm.classList.remove('berhasil');
    } finally {
        tombolKirim.disabled = false;
    }
}

const provinceMap = ambil('provinceMap');
const recipeGrid = ambil('recipeGrid');
const recipeStatus = ambil('recipeStatus');
const provinceTitle = ambil('provinceTitle');
const provinceIntro = ambil('provinceIntro');
const recipeSearch = ambil('recipeSearch');
const favoriteFilter = ambil('favoriteFilter');
const recipePanel = ambil('recipePanel');
const recipeLayout = document.querySelector('.resep-layout');
const closeRecipePanel = ambil('closeRecipePanel');
const recipePanelBackdrop = ambil('recipePanelBackdrop');
const recipeDialog = ambil('recipeDialog');
const recipeDetail = ambil('recipeDetail');
const closeRecipeDialog = ambil('closeRecipeDialog');
const guestMenu = ambil('guestMenu');
const userMenu = ambil('userMenu');
const adminMenu = ambil('adminMenu');
const openProfileButton = ambil('bukaProfil');
const profileDialog = ambil('profileDialog');
const closeProfileButton = ambil('closeProfileDialog');
const profileStatus = ambil('profileStatus');
const profileFavoritesStatus = ambil('profileFavoritesStatus');
const profileFavoritesList = ambil('profileFavoritesList');
let adminLoggedIn = false;
let selectedProvince = '';
let selectedProvinceName = '';
let loggedIn = false;
let favoriteOnly = false;
let sessionCheckFailed = false;
const recipeImagePlaceholder = 'makanan-placeholder.svg';
const localFoodImages = [
    { province: 'Gorontalo', food: 'Bilenthango', file: 'Bilenthango.jpg', aliases: ['Ikan Bilenthango'] },
    { province: 'Gorontalo', food: 'Binte Biluhuta', file: 'Binte Biluhuta.jpg' },
    { province: 'Gorontalo', food: 'Ikan Iloni', file: 'Ikan Iloni.jpg', aliases: ['Iloni'] },
    { province: 'Gorontalo', food: 'Ilabulo', file: 'Ilabulo.jpg' },
    { province: 'Maluku', food: 'Colo colo', file: 'Colo colo.jpg', aliases: ['Colo-colo', 'Sambal Colo-colo'] },
    { province: 'Maluku', food: 'Ikan Asar', file: 'Ikan Asar.jpg' },
    { province: 'Maluku', food: 'Ikan Kuah Kuning', file: 'Ikan Kuah Kuning.jpg' },
    { province: 'Maluku', food: 'Kohu-kohu', file: 'Kohu-kohu.jpg' },
    { province: 'Maluku', food: 'Nasi Lapola', file: 'Nasi Lapola.jpg' },
    { province: 'Maluku', food: 'Papeda', file: 'Papeda.jpg' },
    { province: 'Maluku', food: 'Sagu lempeng', file: 'Sagu lempeng.jpg' },
    { province: 'Maluku Utara', food: 'Bagea', file: 'Bagea.jpg' },
    { province: 'Maluku Utara', food: 'Gohu Ikan', file: 'Gohu Ikan.jpg' },
    { province: 'Maluku Utara', food: 'Papeda', file: 'Papeda.jpg' },
    { province: 'Papua', food: 'Bakar batu', file: 'Bakar batu.jpg' },
    { province: 'Papua', food: 'Kue Lontar', file: 'Kue Lontar.jpg' },
    { province: 'Papua', food: 'Papeda', file: 'Papeda.jpg' },
    { province: 'Papua', food: 'Ulat Sagu', file: 'Ulat Sagu.jpg' },
    { province: 'Papua Barat', food: 'Aunu Senebre', file: 'Aunu Senebre.jpg' },
    { province: 'Papua Barat', food: 'Papeda', file: 'Papeda.jpg' },
    { province: 'Papua Barat Daya', food: 'Ikan Kuning', file: 'ikan kuning.jpg', aliases: ['Ikan Kuah Kuning'] },
    { province: 'Papua Barat Daya', food: 'Papeda', file: 'Papeda.jpg' },
    { province: 'Papua Pegunungan', food: 'Bakar Batu', file: 'Bakar Batu.jpg' },
    { province: 'Papua Pegunungan', food: 'Hipere', file: 'Hipere.jpg' },
    { province: 'Papua Pegunungan', food: 'Udang Selingkuh', file: 'Udang Selingkuh.jpg' },
    { province: 'Papua Selatan', food: 'Papeda', file: 'Papeda.jpg' },
    { province: 'Papua Selatan', food: 'Sagu Bakar', file: 'Sagu Bakar.jpg' },
    { province: 'Papua Tengah', food: 'Bakar batu', file: 'Bakar batu.jpg' },
    { province: 'Papua Tengah', food: 'Papeda', file: 'Papeda.jpg' },
    { province: 'Sulawesi Utara', food: 'Brenebon', file: 'Brenebon.jpg' },
    { province: 'Sulawesi Utara', food: 'Cakalang Fufu', file: 'Cakalang Fufu.jpg' },
    { province: 'Sulawesi Utara', food: 'Ikan Woku', file: 'ikan woku.jpg', aliases: ['Woku'] },
    { province: 'Sulawesi Utara', food: 'Klappertaart', file: 'Klappertaart.jpg' },
    { province: 'Sulawesi Utara', food: 'Panada', file: 'Panada.jpg' },
    { province: 'Sulawesi Utara', food: 'Rica Rica', file: 'Rica Rica.jpg', aliases: ['Rica-rica', 'Ayam Rica-rica'] },
    { province: 'Sulawesi Utara', food: 'Tinutuan', file: 'Tinutuan.jpg' }
];
const provinceIntros = {
    Papua: 'Dari papeda berbahan sagu hingga bakar batu, hidangan Papua mencerminkan bahan dan cara masak setempat.'
};

function kunciPencocokanGambar(value) {
    return String(value || '')
        .normalize('NFD')
        .replace(/[\u0300-\u036f]/g, '')
        .toLocaleLowerCase('id-ID')
        .replace(/[^a-z0-9]/g, '');
}

function urlGambarLokal(image) {
    return `Foto%20Roti/${encodeURIComponent(`Provinsi ${image.province}`)}/${encodeURIComponent(image.file)}`;
}

function gambarLokal(recipe) {
    const province = kunciPencocokanGambar(recipe.nama_provinsi);
    const food = kunciPencocokanGambar(recipe.nama_makanan);
    const image = localFoodImages.find((item) =>
        kunciPencocokanGambar(item.province) === province
        && [item.food, ...(item.aliases || [])].some((name) => kunciPencocokanGambar(name) === food)
    );

    return image ? urlGambarLokal(image) : '';
}

function aturPengantarProvinsi(name) {
    const intro = provinceIntros[name] || '';
    provinceIntro.textContent = intro;
    provinceIntro.hidden = !intro;
}

function jenisHidangan(recipe) {
    const name = String(recipe.nama_makanan || '').toLocaleLowerCase('id-ID');
    const details = `${name} ${String(recipe.deskripsi || '').toLocaleLowerCase('id-ID')}`;

    if (name === 'papeda') return 'Makanan pokok';
    if (name.includes('bakar batu')) return 'Masakan adat';
    if (/\b(kopi|teh|wedang|bandrek|bajigur|cendol|es|sekoteng|sarabba)\b/.test(details)) {
        return 'Minuman';
    }
    if (/\b(kue|keripik|kerupuk|jajanan|camilan|dodol|klepon|serabi|getuk|rempeyek)\b/.test(details)) {
        return 'Camilan';
    }
    if (/\b(lauk|ikan|ayam|daging|telur|sate|rendang|gulai|sambal)\b/.test(details)) {
        return 'Lauk';
    }
    return '';
}

function escapeHtml(value) {
    return String(value ?? '')
        .replaceAll('&', '&amp;')
        .replaceAll('<', '&lt;')
        .replaceAll('>', '&gt;')
        .replaceAll('"', '&quot;')
        .replaceAll("'", '&#039;');
}

async function cekSesi() {
    try {
        const response = await fetch('koneksi.php/api/sesi.php');
        if (!response.ok) throw new Error('Status login belum dapat diperiksa.');
        const result = await response.json();
        const session = result.data || {};
        loggedIn = Boolean(session.logged_in && session.role === 'user');
        adminLoggedIn = session.role === 'admin';
    } catch (_error) {
        sessionCheckFailed = true;
        loggedIn = false;
        adminLoggedIn = false;
    }
    guestMenu.hidden = loggedIn || adminLoggedIn;
    userMenu.hidden = !loggedIn;
    adminMenu.hidden = !adminLoggedIn;
}

async function bukaProfil() {
    profileDialog.showModal();
    profileStatus.textContent = 'Memuat profil...';
    profileFavoritesStatus.textContent = 'Memuat favorit...';
    profileFavoritesList.replaceChildren();
    try {
        const response = await fetch('koneksi.php/api/profile.php');
        const result = await response.json();
        if (!response.ok || result.status !== 'success') {
            throw new Error(result.message || 'Profil belum dapat dimuat.');
        }

        const profile = result.data;
        ambil('profileUsername').textContent = profile.nama || '-';
        ambil('profileGender').textContent = profile.jenis_kelamin || 'Belum diisi';
        ambil('profileAge').textContent = profile.kelompok_umur || 'Belum diisi';
        ambil('profileLocation').textContent = profile.lokasi || 'Belum diisi';
        profileStatus.textContent = '';
    } catch (error) {
        profileStatus.textContent = error instanceof Error
            ? error.message
            : 'Profil belum dapat dimuat.';
    }
    await muatFavoritProfil();
}

async function muatFavoritProfil() {
    try {
        const response = await fetch('koneksi.php/api/favorit.php?action=list');
        const result = await response.json();
        if (!response.ok || result.status !== 'success') {
            throw new Error(result.message || 'Favorit belum dapat dimuat.');
        }

        profileFavoritesList.replaceChildren();
        if (!result.data.length) {
            profileFavoritesStatus.textContent = 'Belum ada resep favorit.';
            return;
        }

        profileFavoritesStatus.textContent = '';
        result.data.forEach((recipe) => {
            const button = document.createElement('button');
            button.className = 'profile-favorite-link';
            button.type = 'button';
            button.textContent = recipe.nama_makanan;
            const province = document.createElement('span');
            province.textContent = recipe.nama_provinsi;
            button.appendChild(province);
            button.addEventListener('click', () => {
                profileDialog.close();
                bukaDetail(recipe.id);
            });
            profileFavoritesList.appendChild(button);
        });
    } catch (error) {
        profileFavoritesStatus.textContent = error instanceof Error
            ? error.message
            : 'Favorit belum dapat dimuat.';
    }
}

openProfileButton.addEventListener('click', (event) => {
    event.preventDefault();
    bukaProfil();
});
closeProfileButton.addEventListener('click', () => profileDialog.close());
profileDialog.addEventListener('click', (event) => {
    if (event.target === profileDialog) profileDialog.close();
});

function aturLabelPeta(name, visible, selected) {
    const label = Array.from(provinceMap.querySelectorAll('[data-label]'))
        .find((item) => item.dataset.label === name);
    if (!label) return;

    if (visible) {
        const svg = provinceMap.querySelector('svg');
        const marker = Array.from(provinceMap.querySelectorAll('[data-dot]'))
            .find((item) => item.dataset.dot === name);
        const rect = label.querySelector('rect');
        const text = label.querySelector('text');
        const leader = label.previousElementSibling;
        if (svg && marker && rect && text) {
            const viewBox = svg.viewBox.baseVal;
            const markerX = Number(marker.getAttribute('cx'));
            const markerY = Number(marker.getAttribute('cy'));
            const labelWidth = Number(rect.getAttribute('width'));
            const labelHeight = Number(rect.getAttribute('height'));
            const margin = 14;
            const clamp = (value, min, max) => Math.max(min, Math.min(value, max));
            const candidates = [
                { x: markerX - labelWidth / 2, y: markerY - labelHeight - margin },
                { x: markerX + margin, y: markerY - labelHeight / 2 },
                { x: markerX - labelWidth - margin, y: markerY - labelHeight / 2 },
                { x: markerX - labelWidth / 2, y: markerY + margin }
            ].map((candidate, index) => {
                candidate.x = clamp(candidate.x, viewBox.x + 4, viewBox.x + viewBox.width - labelWidth - 4);
                candidate.y = clamp(candidate.y, viewBox.y + 4, viewBox.y + viewBox.height - labelHeight - 4);
                candidate.index = index;
                candidate.collisions = Array.from(provinceMap.querySelectorAll('[data-dot]'))
                    .filter((other) => other !== marker)
                    .filter((other) => {
                        const x = Number(other.getAttribute('cx'));
                        const y = Number(other.getAttribute('cy'));
                        const padding = Number(other.getAttribute('r')) + 4;
                        return x >= candidate.x - padding
                            && x <= candidate.x + labelWidth + padding
                            && y >= candidate.y - padding
                            && y <= candidate.y + labelHeight + padding;
                    }).length;
                return candidate;
            });
            candidates.sort((first, second) => first.collisions - second.collisions || first.index - second.index);
            const position = candidates[0];
            rect.setAttribute('x', position.x);
            rect.setAttribute('y', position.y);
            text.setAttribute('x', position.x + labelWidth / 2);
            text.setAttribute('y', position.y + labelHeight / 2 + 5);
            if (leader && leader.classList.contains('province-label-leader')) {
                leader.setAttribute('x1', markerX);
                leader.setAttribute('y1', markerY);
                leader.setAttribute('x2', clamp(markerX, position.x, position.x + labelWidth));
                leader.setAttribute('y2', clamp(markerY, position.y, position.y + labelHeight));
            }
        }
    }

    label.classList.toggle('terlihat', visible);
    label.classList.toggle('aktif', selected);
    const leader = label.previousElementSibling;
    if (leader && leader.classList.contains('province-label-leader')) {
        leader.classList.toggle('terlihat', visible);
        leader.classList.toggle('aktif', selected);
    }
}

async function muatProvinsi() {
    const mapResponse = await fetch('peta-indonesia.svg?v=20261126-4');
    if (!mapResponse.ok) throw new Error('Peta provinsi belum dapat dimuat.');
    provinceMap.innerHTML = await mapResponse.text();

    let provinceData = [];
    try {
        const response = await fetch('koneksi.php/api/resep.php?action=provinces');
        const result = await response.json();
        if (response.ok && Array.isArray(result.data)) {
            provinceData = result.data;
        }
    } catch (_error) {
        provinceData = [];
    }

    provinceMap.querySelectorAll('[data-province]').forEach((shape) => {
        const provinceName = shape.dataset.province;
        const province = provinceData.find((item) => item.nama_provinsi === provinceName);
        if (!province) return;
        const hasRecipes = Boolean(Number(province.has_recipes))
            || localFoodImages.some((image) => image.province === provinceName);
        shape.setAttribute('aria-hidden', 'true');
        shape.dataset.id = province.id;
        shape.dataset.hasRecipes = String(hasRecipes);
        const pilih = () => pilihProvinsi(province.id, provinceName);
        shape.addEventListener('pointerenter', () => {
            const selected = provinceName === selectedProvinceName;
            aturLabelPeta(provinceName, true, selected);
        });
        shape.addEventListener('pointerleave', () => {
            aturLabelPeta(provinceName, provinceName === selectedProvinceName, provinceName === selectedProvinceName);
        });
        shape.addEventListener('click', pilih);
    });

    provinceMap.querySelectorAll('[data-dot]').forEach((dot) => {
        const provinceName = dot.dataset.dot;
        const province = provinceData.find((item) => item.nama_provinsi === provinceName);
        if (!province) return;
        const hasRecipes = Boolean(Number(province.has_recipes))
            || localFoodImages.some((image) => image.province === provinceName);
        dot.dataset.id = province.id;
        dot.dataset.hasRecipes = String(hasRecipes);
        const hitArea = document.createElementNS('http://www.w3.org/2000/svg', 'circle');
        hitArea.classList.add('province-dot-hit-target');
        hitArea.dataset.dotHit = provinceName;
        hitArea.setAttribute('cx', dot.getAttribute('cx'));
        hitArea.setAttribute('cy', dot.getAttribute('cy'));
        hitArea.setAttribute('r', dot.getAttribute('r'));
        hitArea.setAttribute('aria-hidden', 'true');
        hitArea.setAttribute('pointer-events', 'all');
        dot.parentNode.insertBefore(hitArea, dot);
        dot.setAttribute('role', 'button');
        dot.setAttribute('tabindex', '0');
        dot.setAttribute(
            'aria-label',
            hasRecipes
                ? `${provinceName}, foto makanan atau resep tersedia. Lihat hidangan.`
                : `${provinceName}, foto makanan dan resep belum tersedia.`
        );
        const icon = document.createElementNS('http://www.w3.org/2000/svg', 'text');
        icon.classList.add('province-dot-icon');
        icon.dataset.hasRecipes = String(hasRecipes);
        icon.setAttribute('x', dot.getAttribute('cx'));
        icon.setAttribute('y', dot.getAttribute('cy'));
        icon.setAttribute('aria-hidden', 'true');
        icon.setAttribute('pointer-events', 'none');
        icon.textContent = hasRecipes ? '✓' : '−';
        dot.parentNode.insertBefore(icon, dot.nextSibling);
        const pilih = () => pilihProvinsi(province.id, provinceName);
        hitArea.addEventListener('pointerenter', () => {
            aturLabelPeta(provinceName, true, provinceName === selectedProvinceName);
        });
        hitArea.addEventListener('pointerleave', () => {
            aturLabelPeta(provinceName, provinceName === selectedProvinceName, provinceName === selectedProvinceName);
        });
        dot.addEventListener('pointerenter', () => {
            const selected = provinceName === selectedProvinceName;
            aturLabelPeta(provinceName, true, selected);
        });
        dot.addEventListener('pointerleave', () => {
            aturLabelPeta(provinceName, provinceName === selectedProvinceName, provinceName === selectedProvinceName);
        });
        dot.addEventListener('focus', () => {
            const selected = provinceName === selectedProvinceName;
            aturLabelPeta(provinceName, true, selected);
        });
        dot.addEventListener('blur', () => {
            aturLabelPeta(provinceName, provinceName === selectedProvinceName, provinceName === selectedProvinceName);
        });
        dot.addEventListener('keydown', (event) => {
            if (event.key === 'Enter' || event.key === ' ') {
                event.preventDefault();
                pilih();
            }
        });
    });
}

provinceMap.addEventListener('click', (event) => {
    const target = event.target instanceof Element
        ? event.target.closest('[data-dot], [data-dot-hit]')
        : null;
    if (!target) return;

    const svg = provinceMap.querySelector('svg');
    const matrix = svg && svg.getScreenCTM();
    if (!svg || !matrix) return;

    const point = svg.createSVGPoint();
    point.x = event.clientX;
    point.y = event.clientY;
    const mapPoint = point.matrixTransform(matrix.inverse());
    const nearest = Array.from(provinceMap.querySelectorAll('[data-dot]'))
        .map((dot) => ({
            dot,
            distance: Math.hypot(
                mapPoint.x - Number(dot.getAttribute('cx')),
                mapPoint.y - Number(dot.getAttribute('cy'))
            )
        }))
        .sort((first, second) => first.distance - second.distance)[0];

    if (nearest) {
        pilihProvinsi(nearest.dot.dataset.id, nearest.dot.dataset.dot);
    }
});

async function muatResep() {
    if (!loggedIn) {
        recipeStatus.textContent = sessionCheckFailed
            ? 'Status login belum dapat diperiksa. Muat ulang halaman untuk mencoba kembali.'
            : 'Silakan login untuk melihat dan mencari resep.';
        recipeGrid.innerHTML = '';
        return;
    }

    if (favoriteOnly) {
        await muatFavorit();
        return;
    }

    const params = new URLSearchParams();
    if (selectedProvince) params.set('province', selectedProvince);
    if (recipeSearch.value.trim()) params.set('q', recipeSearch.value.trim());
    recipeStatus.textContent = 'Memuat resep...';

    try {
        const response = await fetch(`koneksi.php/api/resep.php?action=list&${params}`);
        const result = await response.json();
        if (!response.ok) throw new Error(result.message || 'Resep belum dapat dimuat.');
        renderRecipes(result.data);
    } catch (error) {
        recipeStatus.textContent = error instanceof Error ? error.message : 'Resep belum dapat dimuat.';
    }
}

async function muatFavorit() {
    recipeStatus.textContent = 'Memuat favorit...';
    try {
        const response = await fetch('koneksi.php/api/favorit.php?action=list');
        const result = await response.json();
        if (!response.ok) throw new Error(result.message || 'Favorit belum dapat dimuat.');
        renderRecipes(result.data);
    } catch (error) {
        recipeStatus.textContent = error instanceof Error ? error.message : 'Favorit belum dapat dimuat.';
    }
}

function renderRecipes(recipes) {
    const searchTerm = recipeSearch.value.trim();
    const searchKey = kunciPencocokanGambar(searchTerm);
    const localPhotos = !favoriteOnly && selectedProvinceName
        ? localFoodImages.filter((image) =>
            kunciPencocokanGambar(image.province) === kunciPencocokanGambar(selectedProvinceName)
            && (!searchKey || [image.food, ...(image.aliases || [])]
                .some((name) => kunciPencocokanGambar(name).includes(searchKey)))
            && !recipes.some((recipe) => gambarLokal(recipe) === urlGambarLokal(image))
        )
        : [];
    const visibleCount = recipes.length + localPhotos.length;
    recipeStatus.textContent = visibleCount
        ? favoriteOnly
            ? `${recipes.length} hidangan favorit`
            : selectedProvinceName && !searchTerm
                ? `${visibleCount} hidangan dari ${selectedProvinceName}`
                : `${visibleCount} hidangan${searchTerm ? ' cocok dengan pencarian' : ''}`
        : searchTerm
            ? 'Tidak ada hidangan yang cocok dengan pencarian.'
            : selectedProvinceName
                ? `Belum ada foto atau resep untuk ${selectedProvinceName}.`
                : 'Belum ada hidangan.';
    recipeGrid.innerHTML = '';

    recipes.forEach((recipe) => {
        const card = document.createElement('article');
        card.className = 'recipe-card';
        const category = jenisHidangan(recipe);
        const isFavorite = favoriteOnly || Number(recipe.is_favorite) === 1;
        const imageSrc = gambarLokal(recipe) || recipe.gambar || recipeImagePlaceholder;
        card.innerHTML = `
            <button type="button" class="recipe-card-open" data-detail="${escapeHtml(recipe.id)}" aria-label="Buka resep ${escapeHtml(recipe.nama_makanan)}">
                <img src="${escapeHtml(imageSrc)}" alt="${escapeHtml(recipe.nama_makanan)}">
                <span class="recipe-card-body">
                    <span class="recipe-card-heading">
                        <span class="recipe-card-title">${escapeHtml(recipe.nama_makanan)}</span>
                        <span class="recipe-card-leader" aria-hidden="true"></span>
                        ${category ? `<span class="recipe-card-category">${escapeHtml(category)}</span>` : ''}
                    </span>
                    <span class="recipe-card-description">${escapeHtml(recipe.deskripsi || '')}</span>
                </span>
            </button>
            <button type="button" class="favorite-icon-button${isFavorite ? ' aktif' : ''}" data-favorite="${escapeHtml(recipe.id)}" aria-label="${isFavorite ? 'Hapus' : 'Tambahkan'} ${escapeHtml(recipe.nama_makanan)} ${isFavorite ? 'dari' : 'ke'} favorit" aria-pressed="${isFavorite}" title="${isFavorite ? 'Hapus dari favorit' : 'Tambahkan ke favorit'}">
                <span aria-hidden="true">${isFavorite ? '♥' : '♡'}</span>
            </button>
        `;
        pasangFallbackGambar(card.querySelector('img'));
        recipeGrid.appendChild(card);
    });

    localPhotos.forEach((image) => {
        const card = document.createElement('article');
        card.className = 'recipe-card recipe-photo-card';
        card.innerHTML = `
            <img src="${escapeHtml(urlGambarLokal(image))}" alt="${escapeHtml(image.food)}">
            <div>
                <h3 class="recipe-card-title">${escapeHtml(image.food)}</h3>
                <span class="recipe-photo-caption">Foto makanan khas ${escapeHtml(image.province)}</span>
            </div>
        `;
        pasangFallbackGambar(card.querySelector('img'));
        recipeGrid.appendChild(card);
    });

    recipeGrid.querySelectorAll('[data-detail]').forEach((button) => {
        button.addEventListener('click', () => bukaDetail(button.dataset.detail));
    });
    recipeGrid.querySelectorAll('[data-favorite]').forEach((button) => {
        button.addEventListener('click', () => toggleFavorite(button.dataset.favorite, button));
    });
}

function pasangFallbackGambar(image) {
    image.addEventListener('error', () => {
        if (image.dataset.fallbackApplied) return;
        image.dataset.fallbackApplied = 'true';
        image.classList.add('placeholder');
        image.src = recipeImagePlaceholder;
    });
}

function pilihProvinsi(id, name) {
    if (!loggedIn) {
        bukaModalLogin(new Event('click'));
        pesanModal.textContent = 'Login dahulu untuk membuka resep provinsi.';
        return;
    }
    selectedProvince = String(id);
    selectedProvinceName = name;
    provinceTitle.textContent = `Resep Khas ${name}`;
    aturPengantarProvinsi(name);
    favoriteOnly = false;
    favoriteFilter.classList.remove('aktif');
    provinceMap.querySelectorAll('[data-province], [data-dot]').forEach((marker) => {
        marker.classList.toggle('aktif', marker.dataset.id === selectedProvince);
    });
    provinceMap.querySelectorAll('[data-label]').forEach((label) => {
        const selected = label.dataset.label === selectedProvinceName;
        aturLabelPeta(label.dataset.label, selected, selected);
    });
    bukaPanelResep();
    muatResep();
}

function bukaPanelResep() {
    recipeLayout.classList.add('panel-terbuka');
    recipePanel.classList.add('terbuka');
    recipePanel.setAttribute('aria-hidden', 'false');
    recipePanelBackdrop.classList.add('terbuka');
    recipePanelBackdrop.setAttribute('aria-hidden', 'false');
}

function tutupPanelResep() {
    recipeLayout.classList.remove('panel-terbuka');
    recipePanel.classList.remove('terbuka');
    recipePanel.setAttribute('aria-hidden', 'true');
    recipePanelBackdrop.classList.remove('terbuka');
    recipePanelBackdrop.setAttribute('aria-hidden', 'true');
}

closeRecipePanel.addEventListener('click', tutupPanelResep);
recipePanelBackdrop.addEventListener('click', tutupPanelResep);

let searchTimer;
recipeSearch.addEventListener('input', () => {
    clearTimeout(searchTimer);
    searchTimer = setTimeout(() => {
        favoriteOnly = false;
        favoriteFilter.classList.remove('aktif');
        if (selectedProvince) {
            provinceTitle.textContent = `Resep Khas ${selectedProvinceName}`;
            aturPengantarProvinsi(selectedProvinceName);
        } else {
            provinceTitle.textContent = recipeSearch.value.trim()
                ? 'Hasil pencarian'
                : 'Pilih provinsi';
            aturPengantarProvinsi('');
        }
        if (recipeSearch.value.trim()) {
            bukaPanelResep();
        }
        muatResep();
    }, 300);
});

favoriteFilter.addEventListener('click', () => {
    if (!loggedIn) {
        bukaModalLogin(new Event('click'));
        return;
    }
    favoriteOnly = !favoriteOnly;
    favoriteFilter.classList.toggle('aktif', favoriteOnly);
    if (favoriteOnly) {
        provinceTitle.textContent = 'Resep favorit';
        aturPengantarProvinsi('');
        bukaPanelResep();
    } else if (selectedProvince) {
        provinceTitle.textContent = `Resep Khas ${selectedProvinceName}`;
        aturPengantarProvinsi(selectedProvinceName);
    } else {
        provinceTitle.textContent = recipeSearch.value.trim() ? 'Hasil pencarian' : 'Pilih provinsi';
        aturPengantarProvinsi('');
    }
    muatResep();
});

async function toggleFavorite(id, button) {
    if (!loggedIn) {
        bukaModalLogin(new Event('click'));
        return;
    }
    try {
        const response = await fetch('koneksi.php/api/favorit.php?action=toggle', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ id: Number(id) })
        });
        const result = await response.json();
        if (!response.ok) throw new Error(result.message || 'Favorit belum dapat diperbarui.');
        const isFavorite = Boolean(result.data && result.data.favorite);
        button.classList.toggle('aktif', isFavorite);
        button.setAttribute('aria-pressed', String(isFavorite));
        button.setAttribute(
            'aria-label',
            `${isFavorite ? 'Hapus' : 'Tambahkan'} ${button.closest('.recipe-card').querySelector('.recipe-card-title').textContent} ${isFavorite ? 'dari' : 'ke'} favorit`
        );
        button.title = isFavorite ? 'Hapus dari favorit' : 'Tambahkan ke favorit';
        button.querySelector('span').textContent = isFavorite ? '♥' : '♡';
        if (favoriteOnly) muatFavorit();
    } catch (error) {
        recipeStatus.textContent = error instanceof Error ? error.message : 'Favorit belum dapat diperbarui.';
    }
}

async function bukaDetail(id) {
    recipeDialog.showModal();
    recipeDetail.innerHTML = '<p role="status">Memuat detail resep...</p>';
    try {
        const response = await fetch(`koneksi.php/api/resep.php?action=detail&id=${encodeURIComponent(id)}`);
        const result = await response.json();
        if (!response.ok) throw new Error(result.message || 'Detail resep belum dapat dimuat.');
        const recipe = result.data;
        const bahan = recipe.bahan.map((item) => `<li>${escapeHtml(item.nama_bahan)}${item.takaran ? ` - ${escapeHtml(item.takaran)}` : ''}</li>`).join('');
        const alat = recipe.alat.map((item) => `<li>${escapeHtml(item.nama_alat)}</li>`).join('');
        const langkah = recipe.langkah.map((item) => `<li>${escapeHtml(item.deskripsi)}</li>`).join('');
        const recipeNote = recipe.status_verifikasi === 'resep_adaptasi'
            ? '<p class="recipe-adaptation-note" role="note">Resep adaptasi sementara; belum diverifikasi sebagai resep tradisional. Bahan dan langkah dapat berbeda menurut variasi daerah.</p>'
            : '';
        const recipeSources = String(recipe.sumber_referensi || '')
            .split(/\r?\n/)
            .map((source) => source.trim())
            .filter((source) => {
                try {
                    return new URL(source).protocol === 'https:';
                } catch (_error) {
                    return false;
                }
            });
        const sourceNote = recipeSources.length
            ? `<p class="recipe-source">Sumber resep: ${recipeSources.map((source) => `<a href="${escapeHtml(source)}" target="_blank" rel="noopener noreferrer">Buka referensi</a>`).join(' · ')}</p>`
            : '';
        const imageSrc = gambarLokal(recipe) || recipe.gambar || recipeImagePlaceholder;
        const placeholderClass = imageSrc === recipeImagePlaceholder ? ' placeholder' : '';
        recipeDetail.innerHTML = `
            <img class="recipe-detail-image${placeholderClass}" src="${escapeHtml(imageSrc)}" alt="${escapeHtml(recipe.nama_makanan)}">
            <p class="section-kicker">${escapeHtml(recipe.nama_provinsi)}</p>
            <h2>${escapeHtml(recipe.nama_makanan)}</h2>
            <p>${escapeHtml(recipe.deskripsi)}</p>
            ${recipeNote}
            ${sourceNote}
            <section class="recipe-detail-section"><h3>Bahan</h3><ul>${bahan}</ul></section>
            <section class="recipe-detail-section"><h3>Alat</h3><ul>${alat}</ul></section>
            <section class="recipe-detail-section"><h3>Langkah Pembuatan</h3><ol>${langkah}</ol></section>
            <div class="recipe-detail-footer">
                <button type="button" class="button button-secondary button-light" data-back-map>Kembali ke peta</button>
            </div>
        `;
        pasangFallbackGambar(recipeDetail.querySelector('img'));
        recipeDetail.querySelector('[data-back-map]').addEventListener('click', () => {
            recipeDialog.close();
            tutupPanelResep();
            document.querySelector('.peta-panel').scrollIntoView({ behavior: 'smooth', block: 'center' });
        });
    } catch (error) {
        recipeDetail.innerHTML = `<p role="alert">${escapeHtml(error instanceof Error ? error.message : 'Detail resep belum dapat dimuat.')}</p>`;
    }
}

closeRecipeDialog.addEventListener('click', () => recipeDialog.close());
recipeDialog.addEventListener('click', (event) => {
    if (event.target === recipeDialog) recipeDialog.close();
});

(async () => {
    try {
        await cekSesi();
        await muatProvinsi();
        await muatResep();
    } catch (error) {
        recipeStatus.textContent = error instanceof Error
            ? error.message
            : 'Data belum dapat dimuat. Silakan coba lagi.';
    }
})();