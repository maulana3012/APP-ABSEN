<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#014B82">
    <meta name="mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
    <meta name="apple-mobile-web-app-title" content="AbsenBiometrik">
    <link rel="manifest" href="/manifest.json">
    <link rel="apple-touch-icon" href="/icons/icon-192x192.png">
    <title>Sistem Presensi Wajah & Geolocation</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
</head>
<body class="bg-slate-100 min-h-screen flex flex-col justify-between text-slate-800">

    <nav class="bg-[#014B82] text-white shadow-md">
        <div class="max-w-5xl mx-auto px-4 py-4 flex flex-wrap justify-between items-center gap-3">
            <div class="flex items-center space-x-3">
                <svg class="w-7 h-7 text-sky-200" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 10l4.553-2.276A1 1 0 0121 8.618v6.764a1 1 0 01-1.447.894L15 14M5 18h8a2 2 0 002-2V8a2 2 0 00-2-2H5a2 2 0 00-2 2v8a2 2 0 002 2z"></path>
                </svg>
                <div>
                    <span class="font-bold text-lg tracking-wide block leading-tight">Smart Attendance Biometric</span>
                    <span class="text-xs text-sky-200">Sistem Presensi Wajah (SFace 128D) & Geolocation GPS</span>
                </div>
            </div>

            <div class="flex items-center space-x-3">
                <a href="{{ route('attendance.register') }}"
                    class="text-xs bg-white/15 hover:bg-white/25 px-3.5 py-2 rounded-lg font-medium transition border border-sky-300/30 flex items-center space-x-1.5">
                    <svg class="w-4 h-4 text-sky-200" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18 9v3m0 0v3m0-3h3m-3 0h-3m-2-5a4 4 0 11-8 0 4 4 0 018 0zM3 20a6 6 0 0112 0v1H3v-1z"></path>
                    </svg>
                    <span>Registrasi Wajah</span>
                </a>
                <button type="button" id="btn-install-pwa" onclick="installPWA()"
                    class="hidden text-xs bg-emerald-500 hover:bg-emerald-600 text-white px-3.5 py-2 rounded-lg font-semibold transition shadow-sm">
                    Install App
                </button>
                <div id="realtime-clock" class="text-sm font-mono bg-slate-900/40 px-3 py-1.5 rounded-lg border border-sky-400/30">
                    Memuat waktu...
                </div>
            </div>
        </div>
    </nav>

    <main class="max-w-5xl w-full mx-auto px-4 py-8 flex-grow">
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">

            <div class="lg:col-span-7 bg-white rounded-2xl shadow-sm border border-slate-200 p-5">
                <div class="flex justify-between items-center mb-4">
                    <h2 class="font-semibold text-slate-700 text-lg">Kamera Pemindai Wajah</h2>
                    <span id="gps-badge" class="text-xs font-medium px-2.5 py-1 rounded-full bg-amber-100 text-amber-700">
                        Mencari sinyal GPS...
                    </span>
                </div>

                <div class="relative bg-slate-900 rounded-xl overflow-hidden aspect-video flex items-center justify-center border border-slate-300">
                    <video id="webcam" autoplay playsinline class="w-full h-full object-cover transform -scale-x-100"></video>
                    <canvas id="canvas" class="hidden"></canvas>

                    <div class="absolute inset-0 pointer-events-none flex items-center justify-center">
                        <div class="w-48 h-56 border-2 border-dashed border-emerald-400/70 rounded-3xl"></div>
                    </div>
                </div>

                <div class="mt-4 flex flex-wrap items-center justify-between text-xs text-slate-500 gap-2">
                    <div id="coord-display">Koordinat: <span class="font-mono font-semibold text-slate-700">-</span></div>
                    <button type="button" onclick="refreshLocation()" class="text-[#014B82] hover:underline font-medium">
                        Perbarui Lokasi GPS
                    </button>
                </div>
            </div>

            <div class="lg:col-span-5 flex flex-col justify-between space-y-6">
                <div class="bg-white rounded-2xl shadow-sm border border-slate-200 p-6">
                    <h3 class="font-semibold text-slate-700 text-lg mb-2">Panel Presensi</h3>
                    <p class="text-sm text-slate-500 mb-6">
                        Posisikan wajah di dalam bingkai kamera, pastikan GPS aktif, lalu pilih jenis presensi.
                    </p>

                    <div class="space-y-4">
                        <button id="btn-clock-in" onclick="submitAttendance('clock_in')"
                            class="w-full py-3.5 px-5 bg-emerald-600 hover:bg-emerald-700 active:scale-[0.99] text-white font-semibold rounded-xl shadow-sm transition flex items-center justify-center space-x-2">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 16l-4-4m0 0l4-4m-4 4h14m-5 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h7a3 3 0 013 3v1"></path>
                            </svg>
                            <span>CLOCK IN (Absen Masuk)</span>
                        </button>

                        <button id="btn-clock-out" onclick="submitAttendance('clock_out')"
                            class="w-full py-3.5 px-5 bg-rose-600 hover:bg-rose-700 active:scale-[0.99] text-white font-semibold rounded-xl shadow-sm transition flex items-center justify-center space-x-2">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"></path>
                            </svg>
                            <span>CLOCK OUT (Absen Pulang)</span>
                        </button>
                    </div>

                    <div class="mt-5 pt-4 border-t border-slate-100 text-center">
                        <span class="text-xs text-slate-500">Wajah belum terdaftar? </span>
                        <a href="{{ route('attendance.register') }}" class="text-xs font-semibold text-[#014B82] hover:underline">
                            Daftar di sini &rarr;
                        </a>
                    </div>
                </div>

                <div class="bg-white rounded-2xl shadow-sm border border-slate-200 p-6">
                    <h4 class="font-semibold text-slate-700 text-sm mb-3">Cek Riwayat Kehadiran (NIM)</h4>
                    <div class="flex space-x-2">
                        <input type="text" id="search-nim" placeholder="Masukkan NIM..."
                            onkeydown="if(event.key === 'Enter') checkHistory()"
                            class="w-full px-3.5 py-2 text-sm border border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-[#014B82]">
                        <button type="button" onclick="checkHistory()"
                            class="px-4 py-2 bg-[#014B82] hover:bg-sky-900 text-white text-sm font-medium rounded-lg transition">
                            Cek
                        </button>
                    </div>
                </div>
            </div>

        </div>
    </main>

    <footer class="text-center py-4 text-xs text-slate-500">
        &copy; {{ date('Y') }} Sistem Presensi Biometrik &bull; FastAPI & Laravel
    </footer>

    <script>
        let currentLat = null;
        let currentLon = null;
        const video = document.getElementById('webcam');
        const canvas = document.getElementById('canvas');

        function updateClock() {
            const now = new Date();
            const options = {
                timeZone: 'Asia/Jakarta',
                weekday: 'short', year: 'numeric', month: 'short', day: 'numeric',
                hour: '2-digit', minute: '2-digit', second: '2-digit'
            };
            document.getElementById('realtime-clock').innerText = now.toLocaleString('id-ID', options) + ' WIB';
        }
        setInterval(updateClock, 1000);
        updateClock();

        async function initCamera() {
            try {
                const stream = await navigator.mediaDevices.getUserMedia({
                    video: { width: 640, height: 480, facingMode: "user" },
                    audio: false
                });
                video.srcObject = stream;
            } catch (err) {
                Swal.fire({
                    icon: 'error',
                    title: 'Akses Kamera Ditolak',
                    text: 'Pastikan browser memiliki izin mengakses webcam Anda.',
                    confirmButtonColor: '#014B82'
                });
            }
        }

        function refreshLocation() {
            const badge = document.getElementById('gps-badge');
            const coordDisplay = document.getElementById('coord-display');

            if (!navigator.geolocation) {
                badge.className = 'text-xs font-medium px-2.5 py-1 rounded-full bg-rose-100 text-rose-700';
                badge.innerText = 'GPS Tidak Didukung';
                return;
            }

            badge.className = 'text-xs font-medium px-2.5 py-1 rounded-full bg-amber-100 text-amber-700';
            badge.innerText = 'Memperbarui GPS...';

            navigator.geolocation.getCurrentPosition(
                (position) => {
                    currentLat = position.coords.latitude;
                    currentLon = position.coords.longitude;

                    badge.className = 'text-xs font-medium px-2.5 py-1 rounded-full bg-emerald-100 text-emerald-700';
                    badge.innerText = 'GPS Aktif';
                    coordDisplay.innerHTML = `Koordinat: <span class="font-mono font-semibold text-slate-700">${currentLat.toFixed(6)}, ${currentLon.toFixed(6)}</span>`;
                },
                (error) => {
                    badge.className = 'text-xs font-medium px-2.5 py-1 rounded-full bg-rose-100 text-rose-700';
                    badge.innerText = 'Izin GPS Ditolak';
                    Swal.fire({
                        icon: 'warning',
                        title: 'Lokasi GPS Diperlukan',
                        text: 'Aktifkan izin lokasi (Location) di browser Anda untuk melakukan presensi.',
                        confirmButtonColor: '#014B82'
                    });
                },
                { enableHighAccuracy: true, timeout: 10000 }
            );
        }

        async function submitAttendance(type) {
            if (currentLat === null || currentLon === null) {
                Swal.fire({
                    icon: 'warning',
                    title: 'Koordinat Belum Siap',
                    text: 'Tunggu hingga sinyal GPS aktif atau klik Perbarui Lokasi GPS.',
                    confirmButtonColor: '#014B82'
                });
                return;
            }

            canvas.width = video.videoWidth || 640;
            canvas.height = video.videoHeight || 480;
            const ctx = canvas.getContext('2d');
            ctx.drawImage(video, 0, 0, canvas.width, canvas.height);

            const labelText = type === 'clock_in' ? 'Clock In' : 'Clock Out';

            Swal.fire({
                title: `Memproses ${labelText}...`,
                text: 'Mencocokkan biometrik wajah dan radius lokasi',
                allowOutsideClick: false,
                didOpen: () => Swal.showLoading()
            });

            canvas.toBlob(async (blob) => {
                const formData = new FormData();
                formData.append('photo', blob, 'capture.jpg');
                formData.append('attendance_type', type);
                formData.append('latitude', currentLat);
                formData.append('longitude', currentLon);

                try {
                    const response = await fetch("{{ route('attendance.recognize') }}", {
                        method: 'POST',
                        headers: {
                            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                            'Accept': 'application/json'
                        },
                        body: formData
                    });

                    const res = await response.json();

                    if (!response.ok || !res.success) {
                        throw new Error(res.message || 'Terjadi kesalahan sistem.');
                    }

                    if (res.total_detected === 0) {
                        Swal.fire({
                            icon: 'warning',
                            title: 'Wajah Tidak Terdeteksi',
                            text: 'Pastikan pencahayaan cukup dan wajah menghadap lurus ke kamera.',
                            confirmButtonColor: '#014B82'
                        });
                        return;
                    }

                    const person = res.predictions[0];

                    if (!person.match || person.attendance_status === 'unrecognized') {
                        Swal.fire({
                            icon: 'error',
                            title: 'Wajah Tidak Dikenali',
                            html: `Data biometrik wajah belum terdaftar di sistem (Skor kemiripan: <b>${person.confidence}%</b>).`,
                            confirmButtonColor: '#014B82'
                        });
                    } else if (person.attendance_status === 'rejected_out_of_radius') {
                        Swal.fire({
                            icon: 'error',
                            title: 'Di Luar Radius Lokasi!',
                            html: `Halo <b>${person.nama}</b>, posisi Anda berjarak <b>${person.distance_meters} meter</b> dari titik kampus (Maksimal 100m).`,
                            confirmButtonColor: '#e11d48'
                        });
                    } else if (person.attendance_status === 'already_recorded_today') {
                        Swal.fire({
                            icon: 'info',
                            title: 'Presensi Sudah Tercatat',
                            html: `<b>${person.nama}</b> (${person.nim}) sudah melakukan <b>${labelText}</b> hari ini.`,
                            confirmButtonColor: '#014B82'
                        });
                    } else if (person.attendance_status === 'recorded') {
                        Swal.fire({
                            icon: 'success',
                            title: `${labelText} Berhasil!`,
                            html: `
                                <div class="text-left text-sm bg-slate-50 p-3 rounded-lg border border-slate-200 space-y-1">
                                    <div><b>Nama:</b> ${person.nama}</div>
                                    <div><b>NIM:</b> ${person.nim}</div>
                                    <div><b>Prodi / Kelas:</b> ${person.prodi} - ${person.kelas}</div>
                                    <div><b>Waktu:</b> ${person.attendance_date} ${person.attendance_time} WIB</div>
                                    <div><b>Jarak Lokasi:</b> ${person.distance_meters} meter</div>
                                    <div><b>Kecocokan Wajah:</b> ${person.confidence}%</div>
                                </div>
                            `,
                            confirmButtonColor: '#059669'
                        });
                    }

                } catch (error) {
                    Swal.fire({
                        icon: 'error',
                        title: 'Gagal Memproses',
                        text: error.message,
                        confirmButtonColor: '#e11d48'
                    });
                }
            }, 'image/jpeg', 0.9);
        }

        async function checkHistory() {
            const nim = document.getElementById('search-nim').value.trim();
            if (!nim) {
                Swal.fire({ icon: 'warning', title: 'Masukkan NIM terlebih dahulu', confirmButtonColor: '#014B82' });
                return;
            }

            Swal.fire({ title: 'Mengambil riwayat...', allowOutsideClick: false, didOpen: () => Swal.showLoading() });

            try {
                const response = await fetch(`/attendance/history/${nim}`);
                const res = await response.json();

                if (!res.success) {
                    throw new Error(res.message);
                }

                const data = res.data;
                let rowsHtml = '';
                if (data.histories.length === 0) {
                    rowsHtml = `<tr><td colspan="4" class="py-3 text-center text-slate-400">Belum ada riwayat presensi</td></tr>`;
                } else {
                    data.histories.forEach(item => {
                        rowsHtml += `
                            <tr class="border-b border-slate-100">
                                <td class="py-2 px-2 font-mono">${item.date}</td>
                                <td class="py-2 px-2 text-emerald-600 font-semibold">${item.clock_in || '-'}</td>
                                <td class="py-2 px-2 text-rose-600 font-semibold">${item.clock_out || '-'}</td>
                                <td class="py-2 px-2 text-slate-600">${item.duration}</td>
                            </tr>
                        `;
                    });
                }

                Swal.fire({
                    title: `Riwayat: ${data.nama}`,
                    width: '650px',
                    html: `
                        <div class="text-xs text-slate-500 mb-3">${data.nim} &bull; ${data.prodi} (${data.kelas})</div>
                        <div class="overflow-x-auto">
                            <table class="w-full text-xs text-left border-collapse">
                                <thead>
                                    <tr class="bg-slate-100 text-slate-700">
                                        <th class="py-2 px-2">Tanggal</th>
                                        <th class="py-2 px-2">Masuk</th>
                                        <th class="py-2 px-2">Pulang</th>
                                        <th class="py-2 px-2">Durasi</th>
                                    </tr>
                                </thead>
                                <tbody>${rowsHtml}</tbody>
                            </table>
                        </div>
                    `,
                    confirmButtonColor: '#014B82'
                });
            } catch (error) {
                Swal.fire({ icon: 'error', title: 'Tidak Ditemukan', text: error.message, confirmButtonColor: '#014B82' });
            }
        }

        window.addEventListener('DOMContentLoaded', () => {
            initCamera();
            refreshLocation();
        });
    </script>
    <script>
        if ('serviceWorker' in navigator) {
            window.addEventListener('load', () => {
                navigator.serviceWorker.register('/sw.js')
                    .catch((err) => console.error('Service Worker gagal terdaftar:', err));
            });
        }

        let deferredPrompt;
        const installBtn = document.getElementById('btn-install-pwa');

        window.addEventListener('beforeinstallprompt', (e) => {
            e.preventDefault();
            deferredPrompt = e;
            if (installBtn) {
                installBtn.classList.remove('hidden');
            }
        });

        async function installPWA() {
            if (!deferredPrompt) return;
            deferredPrompt.prompt();
            await deferredPrompt.userChoice;
            deferredPrompt = null;
            if (installBtn) {
                installBtn.classList.add('hidden');
            }
        }
    </script>
</body>
</html>