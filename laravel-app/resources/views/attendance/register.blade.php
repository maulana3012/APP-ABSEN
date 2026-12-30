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
    <title>Registrasi Biometrik Wajah Mahasiswa</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
</head>
<body class="bg-slate-100 min-h-screen flex flex-col justify-between text-slate-800">

    <nav class="bg-[#014B82] text-white shadow-md">
        <div class="max-w-5xl mx-auto px-4 py-4 flex justify-between items-center">
            <div>
                <span class="font-bold text-lg tracking-wide block leading-tight">Registrasi Biometrik Mahasiswa</span>
                <span class="text-xs text-sky-200">Pendaftaran Interaktif 5 Pose & Pelatihan Model SFace 128D</span>
            </div>
            <a href="{{ route('attendance.index') }}" class="text-sm bg-white/15 hover:bg-white/25 px-3.5 py-2 rounded-lg transition font-medium">
                &larr; Kembali ke Presensi
            </a>
        </div>
    </nav>

    <main class="max-w-5xl w-full mx-auto px-4 py-8 flex-grow">
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">

            <div class="lg:col-span-6 bg-white rounded-2xl shadow-sm border border-slate-200 p-5">
                <div class="flex justify-between items-center mb-3">
                    <h2 class="font-semibold text-slate-700 text-lg">
                        Pemindaian 5 Pose <span class="text-rose-500">*</span>
                    </h2>
                    <div class="flex items-center space-x-2">
                        <span id="camera-badge" class="text-xs font-medium px-2.5 py-1 rounded-full bg-amber-100 text-amber-700">
                            Memuat Kamera...
                        </span>
                        <span id="sample-counter" class="text-xs font-semibold px-2.5 py-1 rounded-full bg-sky-100 text-[#014B82]">
                            0 / 5 Pose
                        </span>
                    </div>
                </div>

                <!-- Banner Instruksi Pose Aktif -->
                <div id="pose-instruction-box" class="mb-3 p-3 rounded-xl bg-slate-900 text-white flex items-center justify-between">
                    <div>
                        <div id="pose-step-label" class="text-[11px] uppercase tracking-wider text-sky-300 font-semibold">
                            Siap Memulai
                        </div>
                        <div id="pose-instruction-text" class="text-sm font-bold">
                            Klik "Mulai Panduan 5 Pose" di bawah kamera
                        </div>
                    </div>
                    <span id="pose-icon" class="text-2xl">📸</span>
                </div>

                <div class="relative bg-slate-900 rounded-xl overflow-hidden aspect-video flex items-center justify-center border border-slate-300">
                    <video id="webcam" autoplay playsinline class="w-full h-full object-cover transform -scale-x-100"></video>
                    <canvas id="canvas" class="hidden"></canvas>
                    <div class="absolute inset-0 pointer-events-none flex items-center justify-center">
                        <div id="face-guide" class="w-44 h-52 border-2 border-dashed border-sky-400/80 rounded-3xl transition-colors duration-200"></div>
                    </div>
                </div>

                <div class="mt-4 flex gap-2">
                    <button type="button" id="btn-capture" onclick="startGuidedCapture()"
                        class="w-full py-2.5 px-4 bg-[#014B82] hover:bg-sky-900 text-white text-sm font-semibold rounded-xl transition">
                        Mulai Panduan 5 Pose
                    </button>
                    <button type="button" onclick="resetSamples()"
                        class="py-2.5 px-4 bg-slate-200 hover:bg-slate-300 text-slate-700 text-sm font-semibold rounded-xl transition">
                        Reset
                    </button>
                </div>

                <!-- Grid Pratinjau 5 Pose -->
                <div class="grid grid-cols-5 gap-2 mt-4">
                    <div class="text-center">
                        <div id="slot-0" class="h-14 bg-slate-100 rounded-lg border border-dashed border-slate-300 flex items-center justify-center text-[10px] text-slate-400 overflow-hidden">1. Depan</div>
                        <span class="text-[10px] text-slate-500 block mt-1">Depan</span>
                    </div>
                    <div class="text-center">
                        <div id="slot-1" class="h-14 bg-slate-100 rounded-lg border border-dashed border-slate-300 flex items-center justify-center text-[10px] text-slate-400 overflow-hidden">2. Kiri</div>
                        <span class="text-[10px] text-slate-500 block mt-1">Kiri</span>
                    </div>
                    <div class="text-center">
                        <div id="slot-2" class="h-14 bg-slate-100 rounded-lg border border-dashed border-slate-300 flex items-center justify-center text-[10px] text-slate-400 overflow-hidden">3. Kanan</div>
                        <span class="text-[10px] text-slate-500 block mt-1">Kanan</span>
                    </div>
                    <div class="text-center">
                        <div id="slot-3" class="h-14 bg-slate-100 rounded-lg border border-dashed border-slate-300 flex items-center justify-center text-[10px] text-slate-400 overflow-hidden">4. Atas</div>
                        <span class="text-[10px] text-slate-500 block mt-1">Atas</span>
                    </div>
                    <div class="text-center">
                        <div id="slot-4" class="h-14 bg-slate-100 rounded-lg border border-dashed border-slate-300 flex items-center justify-center text-[10px] text-slate-400 overflow-hidden">5. Buka "A"</div>
                        <span class="text-[10px] text-slate-500 block mt-1">Huruf "A"</span>
                    </div>
                </div>
            </div>

            <div class="lg:col-span-6 bg-white rounded-2xl shadow-sm border border-slate-200 p-6">
                <div class="flex justify-between items-center mb-4">
                    <h3 class="font-semibold text-slate-700 text-lg">Identitas Mahasiswa</h3>
                    <span class="text-xs text-slate-500"><span class="text-rose-500 font-bold">*</span> Wajib diisi</span>
                </div>

                <form id="register-form" onsubmit="submitRegistration(event)" novalidate class="space-y-4">
                    <div>
                        <label for="nim" class="block text-xs font-semibold text-slate-600 mb-1">
                            NIM <span class="text-rose-500">*</span>
                        </label>
                        <input type="text" id="nim" name="nim" required maxlength="20" inputmode="numeric"
                            placeholder="Contoh: 12127654 (Hanya angka, maks. 20 digit)"
                            oninput="this.value = this.value.replace(/[^0-9]/g, '').slice(0, 20)"
                            class="w-full px-3.5 py-2.5 text-sm border border-slate-300 rounded-xl focus:outline-none focus:ring-2 focus:ring-[#014B82]">
                        <p id="err-nim" class="text-[11px] text-rose-600 mt-1 hidden"></p>
                    </div>

                    <div>
                        <label for="nama" class="block text-xs font-semibold text-slate-600 mb-1">
                            Nama Lengkap <span class="text-rose-500">*</span>
                        </label>
                        <input type="text" id="nama" name="nama" required maxlength="100"
                            placeholder="Contoh: Muhammad Maulana Rachman"
                            oninput="this.value = this.value.replace(/[^a-zA-Z\s.'-]/g, '')"
                            class="w-full px-3.5 py-2.5 text-sm border border-slate-300 rounded-xl focus:outline-none focus:ring-2 focus:ring-[#014B82]">
                        <p id="err-nama" class="text-[11px] text-rose-600 mt-1 hidden"></p>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label for="prodi" class="block text-xs font-semibold text-slate-600 mb-1">
                                Program Studi <span class="text-rose-500">*</span>
                            </label>
                            <input type="text" id="prodi" name="prodi" required maxlength="100"
                                placeholder="Contoh: S1 Teknik Informatika"
                                oninput="this.value = this.value.replace(/[^a-zA-Z0-9\s.\-\/()&]/g, '')"
                                class="w-full px-3.5 py-2.5 text-sm border border-slate-300 rounded-xl focus:outline-none focus:ring-2 focus:ring-[#014B82]">
                            <p id="err-prodi" class="text-[11px] text-rose-600 mt-1 hidden"></p>
                        </div>
                        <div>
                            <label for="kelas" class="block text-xs font-semibold text-slate-600 mb-1">
                                Kelas <span class="text-rose-500">*</span>
                            </label>
                            <input type="text" id="kelas" name="kelas" required maxlength="50"
                                placeholder="Contoh: TI-2026A / Reguler"
                                oninput="this.value = this.value.replace(/[^a-zA-Z0-9\s.\-\/]/g, '')"
                                class="w-full px-3.5 py-2.5 text-sm border border-slate-300 rounded-xl focus:outline-none focus:ring-2 focus:ring-[#014B82]">
                            <p id="err-kelas" class="text-[11px] text-rose-600 mt-1 hidden"></p>
                        </div>
                    </div>

                    <div class="pt-2">
                        <button type="submit" id="btn-submit"
                            class="w-full py-3.5 px-5 bg-emerald-600 hover:bg-emerald-700 text-white font-semibold rounded-xl shadow-sm transition">
                            Simpan Data & Daftarkan Wajah
                        </button>
                    </div>
                </form>
            </div>

        </div>
    </main>

    <footer class="text-center py-4 text-xs text-slate-500">
        &copy; {{ date('Y') }} Sistem Presensi Biometrik &bull; FastAPI & Laravel
    </footer>

    <script>
        const video = document.getElementById('webcam');
        const canvas = document.getElementById('canvas');
        const cameraBadge = document.getElementById('camera-badge');
        const faceGuide = document.getElementById('face-guide');

        const POSE_STEPS = [
            { key: 'front',      label: 'Langkah 1 / 5', text: 'Hadap LURUS ke depan kamera (netral)', icon: '😐' },
            { key: 'left',       label: 'Langkah 2 / 5', text: 'Tolehkan kepala sedikit ke KIRI',      icon: '👈' },
            { key: 'right',      label: 'Langkah 3 / 5', text: 'Tolehkan kepala sedikit ke KANAN',     icon: '👉' },
            { key: 'up',         label: 'Langkah 4 / 5', text: 'Angkat wajah sedikit ke ATAS',         icon: '👆' },
            { key: 'mouth_open', label: 'Langkah 5 / 5', text: 'Buka mulut ucapkan huruf "A"',         icon: '😮' }
        ];

        let capturedBlobs = [];
        let neutralMetrics = null;
        let isCapturing = false;

        async function initCamera() {
            try {
                const stream = await navigator.mediaDevices.getUserMedia({
                    video: { width: 640, height: 480, facingMode: "user" },
                    audio: false
                });
                video.srcObject = stream;
                video.onloadedmetadata = () => {
                    cameraBadge.className = 'text-xs font-medium px-2.5 py-1 rounded-full bg-emerald-100 text-emerald-700';
                    cameraBadge.innerText = 'Kamera Aktif';
                };
            } catch (err) {
                cameraBadge.className = 'text-xs font-medium px-2.5 py-1 rounded-full bg-rose-100 text-rose-700';
                cameraBadge.innerText = 'Kamera Ditolak';
            }
        }

        function resetSamples() {
            isCapturing = false;
            capturedBlobs = [];
            neutralMetrics = null;
            document.getElementById('sample-counter').innerText = '0 / 5 Pose';
            document.getElementById('pose-step-label').innerText = 'Siap Memulai';
            document.getElementById('pose-instruction-text').innerText = 'Klik "Mulai Panduan 5 Pose" di bawah kamera';
            document.getElementById('pose-icon').innerText = '📸';
            faceGuide.className = 'w-44 h-52 border-2 border-dashed border-sky-400/80 rounded-3xl transition-colors duration-200';

            const defaultLabels = ['1. Depan', '2. Kiri', '3. Kanan', '4. Atas', '5. Buka "A"'];
            for (let i = 0; i < 5; i++) {
                const slot = document.getElementById(`slot-${i}`);
                slot.innerHTML = defaultLabels[i];
                slot.className = 'h-14 bg-slate-100 rounded-lg border border-dashed border-slate-300 flex items-center justify-center text-[10px] text-slate-400 overflow-hidden';
            }

            const btn = document.getElementById('btn-capture');
            btn.disabled = false;
            btn.innerText = 'Mulai Panduan 5 Pose';
        }

        async function startGuidedCapture() {
            if (!video.srcObject || video.readyState < 2) {
                Swal.fire({
                    icon: 'warning',
                    title: 'Kamera Belum Siap',
                    text: 'Tunggu hingga tampilan webcam aktif sebelum memulai.',
                    confirmButtonColor: '#014B82'
                });
                return;
            }

            resetSamples();
            isCapturing = true;
            const btn = document.getElementById('btn-capture');
            btn.disabled = true;
            btn.innerText = 'Memindai Pose...';

            canvas.width = video.videoWidth || 640;
            canvas.height = video.videoHeight || 480;
            const ctx = canvas.getContext('2d');

            for (let stepIdx = 0; stepIdx < POSE_STEPS.length; stepIdx++) {
                if (!isCapturing) return;

                const step = POSE_STEPS[stepIdx];
                document.getElementById('pose-step-label').innerText = step.label;
                document.getElementById('pose-instruction-text').innerText = step.text;
                document.getElementById('pose-icon').innerText = step.icon;
                faceGuide.className = 'w-44 h-52 border-2 border-dashed border-amber-400 rounded-3xl transition-colors duration-200';

                let poseMatched = false;

                while (!poseMatched && isCapturing) {
                    ctx.drawImage(video, 0, 0, canvas.width, canvas.height);
                    const dataUrl = canvas.toDataURL('image/jpeg', 0.92);
                    const blob = await new Promise(resolve => canvas.toBlob(resolve, 'image/jpeg', 0.92));

                    const formData = new FormData();
                    formData.append('photo', blob, `${step.key}.jpg`);
                    formData.append('target_pose', step.key);
                    if (neutralMetrics) {
                        formData.append('neutral_metrics', JSON.stringify(neutralMetrics));
                    }

                    try {
                        const res = await fetch("{{ route('attendance.verify.pose') }}", {
                            method: 'POST',
                            headers: {
                                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                                'Accept': 'application/json'
                            },
                            body: formData
                        });
                        const data = await res.json();

                        if (data.valid) {
                            poseMatched = true;
                            if (step.key === 'front' && data.metrics) {
                                neutralMetrics = data.metrics;
                            }

                            capturedBlobs.push(blob);

                            const slot = document.getElementById(`slot-${stepIdx}`);
                            slot.innerHTML = `<img src="${dataUrl}" class="w-full h-full object-cover transform -scale-x-100">`;
                            slot.className = 'h-14 rounded-lg border-2 border-emerald-500 overflow-hidden';

                            document.getElementById('sample-counter').innerText = `${capturedBlobs.length} / 5 Pose`;
                            faceGuide.className = 'w-44 h-52 border-2 border-solid border-emerald-400 rounded-3xl transition-colors duration-200';

                            await new Promise(r => setTimeout(r, 500));
                        } else {
                            document.getElementById('pose-instruction-text').innerText = `${step.text} — (${data.message})`;
                            await new Promise(r => setTimeout(r, 600));
                        }
                    } catch (err) {
                        await new Promise(r => setTimeout(r, 800));
                    }
                }
            }

            isCapturing = false;
            document.getElementById('pose-step-label').innerText = 'Selesai';
            document.getElementById('pose-instruction-text').innerText = 'Semua 5 pose berhasil direkam!';
            document.getElementById('pose-icon').innerText = '✅';
            btn.disabled = false;
            btn.innerText = 'Ulangi Panduan 5 Pose';
        }

        function setFieldError(fieldId, message) {
            const inputEl = document.getElementById(fieldId);
            const errEl = document.getElementById(`err-${fieldId}`);
            if (message) {
                inputEl.classList.add('border-rose-500', 'ring-1', 'ring-rose-500');
                errEl.innerText = message;
                errEl.classList.remove('hidden');
            } else {
                inputEl.classList.remove('border-rose-500', 'ring-1', 'ring-rose-500');
                errEl.innerText = '';
                errEl.classList.add('hidden');
            }
        }

        function validateFormInputs() {
            const nim = document.getElementById('nim').value.trim();
            const nama = document.getElementById('nama').value.trim().replace(/\s+/g, ' ');
            const prodi = document.getElementById('prodi').value.trim().replace(/\s+/g, ' ');
            const kelas = document.getElementById('kelas').value.trim().replace(/\s+/g, ' ');

            let isValid = true;

            if (!nim) {
                setFieldError('nim', 'NIM wajib diisi.');
                isValid = false;
            } else if (!/^[0-9]{1,20}$/.test(nim)) {
                setFieldError('nim', 'NIM hanya boleh berisi angka dan maksimal 20 digit.');
                isValid = false;
            } else {
                setFieldError('nim', '');
            }

            if (!nama) {
                setFieldError('nama', 'Nama Lengkap wajib diisi.');
                isValid = false;
            } else if (!/^[a-zA-Z\s.'-]+$/.test(nama) || !/[a-zA-Z]/.test(nama)) {
                setFieldError('nama', 'Nama Lengkap hanya boleh berisi huruf tanpa angka atau karakter spesial.');
                isValid = false;
            } else {
                setFieldError('nama', '');
            }

            if (!prodi) {
                setFieldError('prodi', 'Program Studi wajib diisi.');
                isValid = false;
            } else if (!/^[a-zA-Z0-9\s.\-\/()&]+$/.test(prodi)) {
                setFieldError('prodi', 'Program Studi mengandung karakter yang tidak diizinkan.');
                isValid = false;
            } else {
                setFieldError('prodi', '');
            }

            if (!kelas) {
                setFieldError('kelas', 'Kelas wajib diisi.');
                isValid = false;
            } else if (!/^[a-zA-Z0-9\s.\-\/]+$/.test(kelas)) {
                setFieldError('kelas', 'Kelas hanya boleh kombinasi huruf, angka, spasi, titik, strip (-), atau garis miring (/).');
                isValid = false;
            } else {
                setFieldError('kelas', '');
            }

            return { isValid, nim, nama, prodi, kelas };
        }

        async function submitRegistration(e) {
            e.preventDefault();

            const { isValid, nim, nama, prodi, kelas } = validateFormInputs();
            if (!isValid) {
                Swal.fire({
                    icon: 'warning',
                    title: 'Data Belum Sesuai',
                    text: 'Periksa kembali kolom bertanda (*) yang ditandai merah.',
                    confirmButtonColor: '#014B82'
                });
                return;
            }

            if (capturedBlobs.length < 5) {
                Swal.fire({
                    icon: 'warning',
                    title: 'Panduan Pose Belum Selesai',
                    text: 'Selesaikan seluruh 5 pose wajah terlebih dahulu sebelum menyimpan.',
                    confirmButtonColor: '#014B82'
                });
                return;
            }

            const btnSubmit = document.getElementById('btn-submit');
            btnSubmit.disabled = true;

            Swal.fire({
                title: 'Memvalidasi & Mendaftarkan Wajah...',
                text: 'Mengecek anti-duplikasi dan menyimpan vektor biometrik SFace 128D',
                allowOutsideClick: false,
                didOpen: () => Swal.showLoading()
            });

            const formData = new FormData();
            formData.append('nim', nim);
            formData.append('nama', nama);
            formData.append('prodi', prodi);
            formData.append('kelas', kelas);

            capturedBlobs.forEach((blob, idx) => {
                formData.append('photos[]', blob, `pose_${POSE_STEPS[idx].key}.jpg`);
            });

            try {
                const response = await fetch("{{ route('attendance.register.store') }}", {
                    method: 'POST',
                    headers: {
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                        'Accept': 'application/json'
                    },
                    body: formData
                });

                const res = await response.json();

                if (!response.ok || !res.success) {
                    const firstValidationError = res.errors ? Object.values(res.errors)[0][0] : null;
                    throw new Error(firstValidationError || res.message || 'Gagal mendaftarkan mahasiswa.');
                }

                Swal.fire({
                    icon: 'success',
                    title: 'Registrasi Berhasil!',
                    text: `${res.message} (${res.samples_saved} pose wajah tersimpan).`,
                    confirmButtonColor: '#059669'
                }).then(() => {
                    window.location.href = "{{ route('attendance.index') }}";
                });
            } catch (error) {
                Swal.fire({
                    icon: 'error',
                    title: 'Validasi / Registrasi Gagal',
                    text: error.message,
                    confirmButtonColor: '#e11d48'
                });
            } finally {
                btnSubmit.disabled = false;
            }
        }

        window.addEventListener('DOMContentLoaded', initCamera);
    </script>
</body>
</html>