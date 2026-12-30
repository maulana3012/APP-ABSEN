import os
import cv2
import json
import hashlib
import urllib.request
import numpy as np
from datetime import datetime
from zoneinfo import ZoneInfo
from typing import List, Optional, Tuple
from sqlalchemy.orm import Session

from app.models.orm import Student, Attendance
from app.models.student import (
    StudentProfile,
    RecognitionResult,
    BoundingBox,
    DailyAttendanceHistory,
    StudentHistoryResponse
)
from app.redis_client import redis_client
from app.es_client import es_client
from app.utils.geo import is_within_geofence

YUNET_URL = "https://github.com/opencv/opencv_zoo/raw/main/models/face_detection_yunet/face_detection_yunet_2023mar.onnx"
SFACE_URL = "https://github.com/opencv/opencv_zoo/raw/main/models/face_recognition_sface/face_recognition_sface_2021dec.onnx"

class SFaceRecognizerService:
    def __init__(self, dataset_dir: str = "dataset", trainer_dir: str = "trainer"):
        self.dataset_dir = dataset_dir
        self.trainer_dir = trainer_dir
        self.yunet_path = os.path.join(trainer_dir, "face_detection_yunet_2023mar.onnx")
        self.sface_path = os.path.join(trainer_dir, "face_recognition_sface_2021dec.onnx")
        self.embeddings_path = os.path.join(trainer_dir, "embeddings.json")

        self._ensure_directories()
        self._ensure_models()

        self.detector = cv2.FaceDetectorYN.create(
            model=self.yunet_path,
            config="",
            input_size=(320, 320),
            score_threshold=0.80,
            nms_threshold=0.3,
            top_k=5000
        )
        self.recognizer = cv2.FaceRecognizerSF.create(
            model=self.sface_path,
            config=""
        )

    def _ensure_directories(self):
        os.makedirs(self.dataset_dir, exist_ok=True)
        os.makedirs(self.trainer_dir, exist_ok=True)

    def _ensure_models(self):
        if not os.path.exists(self.yunet_path):
            urllib.request.urlretrieve(YUNET_URL, self.yunet_path)
        if not os.path.exists(self.sface_path):
            urllib.request.urlretrieve(SFACE_URL, self.sface_path)

    def _detect_faces(self, bgr_img: np.ndarray):
        h, w, _ = bgr_img.shape
        self.detector.setInputSize((w, h))
        _, faces = self.detector.detect(bgr_img)
        return faces if faces is not None else []

    def _extract_embedding(self, bgr_img: np.ndarray, face_row: np.ndarray) -> np.ndarray:
        aligned_face = self.recognizer.alignCrop(bgr_img, face_row)
        feature = self.recognizer.feature(aligned_face)
        return feature[0]

    def _validate_registration_frame(self, bgr_img: np.ndarray, faces) -> Tuple[bool, str]:
        if len(faces) == 0:
            return False, "Wajah tidak terdeteksi pada frame."
        if len(faces) > 1:
            return False, f"Terdeteksi {len(faces)} wajah. Pastikan hanya 1 orang di depan kamera saat registrasi."

        face_row = faces[0]
        x, y, w, h = int(face_row[0]), int(face_row[1]), int(face_row[2]), int(face_row[3])
        det_score = float(face_row[14])

        if det_score < 0.85:
            return False, "Keyakinan deteksi wajah terlalu rendah. Perbaiki pencahayaan ruangan."

        if w < 100 or h < 100:
            return False, "Posisi wajah terlalu jauh dari kamera. Dekatkan wajah ke dalam bingkai."

        img_h, img_w, _ = bgr_img.shape
        if x < 5 or y < 5 or (x + w) > (img_w - 5) or (y + h) > (img_h - 5):
            return False, "Wajah terpotong tepi kamera. Posisikan wajah tepat di tengah bingkai."

        x1, y1 = max(0, x), max(0, y)
        x2, y2 = min(img_w, x + w), min(img_h, y + h)
        face_roi_gray = cv2.cvtColor(bgr_img[y1:y2, x1:x2], cv2.COLOR_BGR2GRAY)
        sharpness = cv2.Laplacian(face_roi_gray, cv2.CV_64F).var()
        if sharpness < 45.0:
            return False, "Gambar wajah terlalu buram/goyang. Tahan posisi kepala saat pengambilan foto."

        return True, "OK"

    def _check_duplicate_face(
        self,
        db: Session,
        new_vectors: List[np.ndarray],
        duplicate_threshold: float = 0.45
    ) -> Tuple[bool, str]:
        if not os.path.exists(self.embeddings_path):
            return False, ""

        with open(self.embeddings_path, "r") as f:
            embeddings_db = json.load(f)

        if not embeddings_db:
            return False, ""

        for query_vec_raw in new_vectors:
            query_vec = query_vec_raw.reshape(1, -1)
            for existing_nim, vec_list in embeddings_db.items():
                for ref_vec_list in vec_list:
                    ref_vec = np.array(ref_vec_list, dtype=np.float32).reshape(1, -1)
                    score = self.recognizer.match(query_vec, ref_vec, cv2.FaceRecognizerSF_FR_COSINE)
                    if score >= duplicate_threshold:
                        existing_student = db.query(Student).filter(Student.nim == existing_nim).first()
                        owner_info = (
                            f"{existing_student.nama} (NIM: {existing_nim})"
                            if existing_student else f"NIM: {existing_nim}"
                        )
                        similarity_pct = round(float(score) * 100, 2)
                        return True, (
                            f"Citra wajah ditolak karena sudah terdaftar sebelumnya atas nama {owner_info} "
                            f"(Tingkat kemiripan: {similarity_pct}%)."
                        )

        return False, ""

    def save_student_to_db(self, db: Session, profile: StudentProfile) -> Student:
        student = db.query(Student).filter(Student.nim == profile.nim).first()
        if not student:
            student = Student(
                nim=profile.nim,
                nama=profile.nama,
                prodi=profile.prodi,
                kelas=profile.kelas
            )
            db.add(student)
            db.commit()
            db.refresh(student)
        else:
            student.nama = profile.nama
            student.prodi = profile.prodi
            student.kelas = profile.kelas
            db.commit()
            db.refresh(student)
            redis_client.delete(f"student:{student.nim}")
        return student

    def save_dataset_and_train(self, db: Session, profile: StudentProfile, images_bytes: List[bytes]) -> int:
        # 1. Cegah registrasi ulang jika NIM sudah memiliki wajah terdaftar
        if os.path.exists(self.embeddings_path):
            with open(self.embeddings_path, "r") as f:
                existing_embeddings = json.load(f)
            if profile.nim in existing_embeddings and len(existing_embeddings[profile.nim]) > 0:
                raise ValueError(f"Mahasiswa dengan NIM {profile.nim} sudah memiliki data wajah terdaftar.")

        valid_frames = []
        valid_vectors = []
        seen_hashes = set()
        rejection_reasons = []

        for idx, img_bytes in enumerate(images_bytes):
            # 2. Cegah file citra identik/duplikat dalam satu kali pengiriman
            img_hash = hashlib.sha256(img_bytes).hexdigest()
            if img_hash in seen_hashes:
                rejection_reasons.append(f"Foto #{idx + 1}: Citra identik/duplikat terdeteksi.")
                continue
            seen_hashes.add(img_hash)

            nparr = np.frombuffer(img_bytes, np.uint8)
            img = cv2.imdecode(nparr, cv2.IMREAD_COLOR)
            if img is None:
                rejection_reasons.append(f"Foto #{idx + 1}: Format gambar tidak valid.")
                continue

            faces = self._detect_faces(img)
            is_valid, reason = self._validate_registration_frame(img, faces)
            if not is_valid:
                rejection_reasons.append(f"Foto #{idx + 1}: {reason}")
                continue

            vec = self._extract_embedding(img, faces[0])

            # 3. Validasi konsistensi identitas antar-sampel foto
            if valid_vectors:
                ref_vec = valid_vectors[0].reshape(1, -1)
                cur_vec = vec.reshape(1, -1)
                consistency = self.recognizer.match(ref_vec, cur_vec, cv2.FaceRecognizerSF_FR_COSINE)
                if consistency < 0.50:
                    rejection_reasons.append(f"Foto #{idx + 1}: Wajah tidak konsisten dengan sampel pertama.")
                    continue

            valid_frames.append(img)
            valid_vectors.append(vec)

        if len(valid_frames) < 3:
            detail_msg = rejection_reasons[0] if rejection_reasons else "Jumlah sampel wajah valid kurang dari 3 foto."
            raise ValueError(f"Validasi registrasi gagal ({len(valid_frames)}/{len(images_bytes)} foto lolos). {detail_msg}")

        # 4. Validasi biometrik: pastikan wajah belum pernah disimpan di sistem
        is_duplicate, dup_message = self._check_duplicate_face(db, valid_vectors, duplicate_threshold=0.45)
        if is_duplicate:
            raise ValueError(dup_message)

        student = self.save_student_to_db(db, profile)
        user_dir = os.path.join(self.dataset_dir, student.nim)
        os.makedirs(user_dir, exist_ok=True)

        for old_file in os.listdir(user_dir):
            os.remove(os.path.join(user_dir, old_file))

        for idx, img in enumerate(valid_frames):
            file_path = os.path.join(user_dir, f"{student.nim}_{idx + 1}.jpg")
            cv2.imwrite(file_path, img)

        self.train_model(db)
        return len(valid_frames)

    def train_model(self, db: Session):
        students = db.query(Student).order_by(Student.id.asc()).all()
        embeddings_db = {}

        for student in students:
            user_dir = os.path.join(self.dataset_dir, student.nim)
            if not os.path.exists(user_dir):
                continue

            student_vectors = []
            for img_name in os.listdir(user_dir):
                if img_name.endswith(('.jpg', '.jpeg', '.png')):
                    path = os.path.join(user_dir, img_name)
                    bgr_img = cv2.imread(path)
                    if bgr_img is None:
                        continue

                    faces = self._detect_faces(bgr_img)
                    if len(faces) > 0:
                        largest_face = max(faces, key=lambda f: f[2] * f[3])
                        vec = self._extract_embedding(bgr_img, largest_face)
                        student_vectors.append(vec.tolist())

            if student_vectors:
                embeddings_db[student.nim] = student_vectors

        with open(self.embeddings_path, "w") as f:
            json.dump(embeddings_db, f)

    def recognize_frame(
        self,
        db: Session,
        image_bytes: bytes,
        attendance_type: str = "clock_in",
        latitude: Optional[float] = None,
        longitude: Optional[float] = None,
        cosine_threshold: float = 0.40
    ) -> List[RecognitionResult]:
        if not os.path.exists(self.embeddings_path):
            raise FileNotFoundError("Model wajah belum terdaftar atau belum di-train.")

        with open(self.embeddings_path, "r") as f:
            embeddings_db = json.load(f)

        if not embeddings_db:
            raise FileNotFoundError("Database embedding wajah masih kosong.")

        nparr = np.frombuffer(image_bytes, np.uint8)
        img = cv2.imdecode(nparr, cv2.IMREAD_COLOR)
        if img is None:
            return []

        faces = self._detect_faces(img)
        if len(faces) == 0:
            return []

        wib_tz = ZoneInfo("Asia/Jakarta")
        now_wib = datetime.now(wib_tz)
        today_date = now_wib.strftime("%Y-%m-%d")
        current_time = now_wib.strftime("%H:%M:%S")
        timestamp_naive = now_wib.replace(tzinfo=None)

        results = []
        for face_row in faces:
            x, y, w, h = int(face_row[0]), int(face_row[1]), int(face_row[2]), int(face_row[3])
            box = BoundingBox(x=x, y=y, width=w, height=h)

            query_vec = self._extract_embedding(img, face_row).reshape(1, -1)

            best_nim = None
            best_score = -1.0

            for nim, vec_list in embeddings_db.items():
                scores = []
                for ref_vec_list in vec_list:
                    ref_vec = np.array(ref_vec_list, dtype=np.float32).reshape(1, -1)
                    score = self.recognizer.match(query_vec, ref_vec, cv2.FaceRecognizerSF_FR_COSINE)
                    scores.append(score)

                max_student_score = max(scores) if scores else -1.0
                if max_student_score > best_score:
                    best_score = max_student_score
                    best_nim = nim

            similarity_pct = round(max(0.0, float(best_score)) * 100, 2)

            if best_nim is not None and best_score >= cosine_threshold:
                cached_student = redis_client.get(f"student:{best_nim}")
                if cached_student:
                    student_data = json.loads(cached_student)
                else:
                    student_db = db.query(Student).filter(Student.nim == best_nim).first()
                    if student_db:
                        student_data = {
                            "id": student_db.id,
                            "nim": student_db.nim,
                            "nama": student_db.nama,
                            "prodi": student_db.prodi,
                            "kelas": student_db.kelas
                        }
                        redis_client.setex(f"student:{best_nim}", 3600, json.dumps(student_data))
                    else:
                        student_data = None

                if student_data:
                    is_valid_loc = True
                    dist_meters = 0.0
                    if latitude is not None and longitude is not None:
                        is_valid_loc, dist_meters = is_within_geofence(latitude, longitude)

                    daily_lock_key = f"attendance:{student_data['id']}:{attendance_type}:{today_date}"
                    attendance_status = "recorded"

                    if not is_valid_loc:
                        attendance_status = "rejected_out_of_radius"
                    elif redis_client.exists(daily_lock_key):
                        attendance_status = "already_recorded_today"
                    else:
                        attendance = Attendance(
                            student_id=student_data["id"],
                            attendance_type=attendance_type,
                            confidence_score=similarity_pct,
                            latitude=latitude,
                            longitude=longitude,
                            is_valid_location=is_valid_loc,
                            detected_at=timestamp_naive
                        )
                        db.add(attendance)
                        db.commit()

                        redis_client.setex(daily_lock_key, 43200, current_time)

                        doc = {
                            "student_id": student_data["id"],
                            "nim": student_data["nim"],
                            "nama": student_data["nama"],
                            "prodi": student_data["prodi"],
                            "kelas": student_data["kelas"],
                            "attendance_type": attendance_type,
                            "confidence_score": similarity_pct,
                            "latitude": latitude,
                            "longitude": longitude,
                            "distance_meters": dist_meters,
                            "is_valid_location": is_valid_loc,
                            "date": today_date,
                            "time": current_time,
                            "detected_at": timestamp_naive.isoformat()
                        }
                        try:
                            es_client.index(index="attendance_logs", document=doc)
                        except Exception:
                            pass

                    results.append(
                        RecognitionResult(
                            bounding_box=box,
                            match=True,
                            nim=student_data["nim"],
                            nama=student_data["nama"],
                            prodi=student_data["prodi"],
                            kelas=student_data["kelas"],
                            confidence=similarity_pct,
                            attendance_type=attendance_type,
                            attendance_date=today_date,
                            attendance_time=current_time,
                            distance_meters=dist_meters,
                            attendance_status=attendance_status
                        )
                    )
            else:
                results.append(
                    RecognitionResult(
                        bounding_box=box,
                        match=False,
                        nama="Unknown",
                        confidence=similarity_pct,
                        attendance_type=attendance_type,
                        attendance_date=today_date,
                        attendance_time=current_time,
                        attendance_status="unrecognized"
                    )
                )

        return results

    def get_student_history(self, db: Session, nim: str) -> Optional[StudentHistoryResponse]:
        student = db.query(Student).filter(Student.nim == nim).first()
        if not student:
            return None

        records = (
            db.query(Attendance)
            .filter(Attendance.student_id == student.id)
            .order_by(Attendance.detected_at.asc())
            .all()
        )

        daily_map = {}
        for rec in records:
            date_key = rec.detected_at.strftime("%Y-%m-%d")
            if date_key not in daily_map:
                daily_map[date_key] = {"clock_in": None, "clock_out": None}

            if rec.attendance_type == "clock_in" and daily_map[date_key]["clock_in"] is None:
                daily_map[date_key]["clock_in"] = rec.detected_at
            elif rec.attendance_type == "clock_out":
                daily_map[date_key]["clock_out"] = rec.detected_at

        histories = []
        for date_str, times in sorted(daily_map.items(), reverse=True):
            cin = times["clock_in"]
            cout = times["clock_out"]

            cin_str = cin.strftime("%H:%M:%S") if cin else None
            cout_str = cout.strftime("%H:%M:%S") if cout else None

            if cin and cout:
                delta = cout - cin
                total_seconds = max(0, int(delta.total_seconds()))
                hours, remainder = divmod(total_seconds, 3600)
                minutes, seconds = divmod(remainder, 60)
                duration_str = f"{hours} jam {minutes} menit {seconds} detik"
                status_str = "Lengkap (Hadir & Pulang)"
            elif cin and not cout:
                duration_str = "Belum Clock Out"
                status_str = "Belum Absen Pulang"
            else:
                duration_str = "-"
                status_str = "Tidak Ada Clock In"

            histories.append(
                DailyAttendanceHistory(
                    date=date_str,
                    clock_in=cin_str,
                    clock_out=cout_str,
                    duration=duration_str,
                    status=status_str
                )
            )

        return StudentHistoryResponse(
            nim=student.nim,
            nama=student.nama,
            prodi=student.prodi,
            kelas=student.kelas,
            total_days=len(histories),
            histories=histories
        )

    def verify_guided_pose(self, image_bytes: bytes, target_pose: str, neutral_metrics: Optional[dict] = None) -> dict:
        nparr = np.frombuffer(image_bytes, np.uint8)
        img = cv2.imdecode(nparr, cv2.IMREAD_COLOR)
        if img is None:
            return {"valid": False, "message": "Gambar tidak terbaca."}

        faces = self._detect_faces(img)
        is_ok, reason = self._validate_registration_frame(img, faces)
        if not is_ok:
            return {"valid": False, "message": reason}

        face = faces[0]
        # Landmark YuNet: [4:6]=mata kanan, [6:8]=mata kiri, [8:10]=hidung, [10:12]=mulut kanan, [12:14]=mulut kiri
        re_x, re_y = float(face[4]), float(face[5])
        le_x, le_y = float(face[6]), float(face[7])
        nose_x, nose_y = float(face[8]), float(face[9])
        rm_x, rm_y = float(face[10]), float(face[11])
        lm_x, lm_y = float(face[12]), float(face[13])

        eye_dist = max(abs(le_x - re_x), 1.0)
        eye_mid_x = (re_x + le_x) / 2.0
        eye_mid_y = (re_y + le_y) / 2.0
        mouth_mid_y = (rm_y + lm_y) / 2.0

        # Rasio geometri wajah (tidak terpengaruh jarak jauh/dekat kamera)
        yaw_ratio = (nose_x - eye_mid_x) / eye_dist          # Negatif/Positif menunjukkan arah menoleh
        pitch_ratio = (nose_y - eye_mid_y) / eye_dist        # Posisi vertikal hidung
        mouth_drop_ratio = (mouth_mid_y - nose_y) / eye_dist # Jarak mulut turun dari hidung (saat buka mulut "A")

        metrics = {
            "yaw": round(yaw_ratio, 3),
            "pitch": round(pitch_ratio, 3),
            "mouth_drop": round(mouth_drop_ratio, 3)
        }

        if target_pose == "front":
            if abs(yaw_ratio) > 0.14:
                return {"valid": False, "message": "Wajah masih miring. Hadap lurus ke depan kamera.", "metrics": metrics}
            return {"valid": True, "message": "Pose hadap depan sesuai!", "metrics": metrics}

        elif target_pose == "left":
            # Karena video webcam di-mirror (-scale-x-100) di layar, menoleh ke kiri pengguna menggeser nose_x > eye_mid_x
            if yaw_ratio < 0.16:
                return {"valid": False, "message": "Silakan tolehkan kepala sedikit ke KIRI.", "metrics": metrics}
            return {"valid": True, "message": "Pose hadap kiri sesuai!", "metrics": metrics}

        elif target_pose == "right":
            if yaw_ratio > -0.16:
                return {"valid": False, "message": "Silakan tolehkan kepala sedikit ke KANAN.", "metrics": metrics}
            return {"valid": True, "message": "Pose hadap kanan sesuai!", "metrics": metrics}

        elif target_pose == "up":
            base_pitch = neutral_metrics.get("pitch", 0.55) if neutral_metrics else 0.55
            if pitch_ratio > (base_pitch - 0.06):
                return {"valid": False, "message": "Angkat dagu sedikit ke ATAS (mendongak).", "metrics": metrics}
            return {"valid": True, "message": "Pose mendongak sesuai!", "metrics": metrics}

        elif target_pose == "mouth_open":
            base_mouth = neutral_metrics.get("mouth_drop", 0.52) if neutral_metrics else 0.52
            if mouth_drop_ratio < (base_mouth + 0.08):
                return {"valid": False, "message": "Buka mulut lebar seperti mengucapkan huruf 'A'.", "metrics": metrics}
            return {"valid": True, "message": "Ekspresi mulut terbuka 'A' sesuai!", "metrics": metrics}

        return {"valid": True, "message": "OK", "metrics": metrics}