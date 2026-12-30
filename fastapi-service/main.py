from fastapi import FastAPI, File, UploadFile, Form, HTTPException, Depends
from typing import List, Optional
from sqlalchemy.orm import Session

from app.database import get_db, engine, Base
import app.models.orm
from app.es_client import init_es_indices
from app.models.student import StudentProfile, StudentHistoryResponse
from app.services.face_recognizer import SFaceRecognizerService

Base.metadata.create_all(bind=engine)
init_es_indices()

app = FastAPI(
    title="Face Recognition & Geolocation Attendance API",
    version="4.0.0",
    description="Microservice presensi biometrik (YuNet + SFace 128D) dengan validasi radius GPS dan realtime WIB"
)
face_service = SFaceRecognizerService()

@app.get("/")
def read_root():
    return {"status": "online", "service": "Face Recognition FastAPI (SFace 128D)"}

@app.post("/register")
async def register(
    nim: str = Form(...),
    nama: str = Form(...),
    prodi: str = Form(...),
    kelas: str = Form(...),
    photos: List[UploadFile] = File(...),
    db: Session = Depends(get_db)
):
    student = StudentProfile(nim=nim, nama=nama, prodi=prodi, kelas=kelas)
    images_bytes = [await photo.read() for photo in photos]
    try:
        saved_count = face_service.save_dataset_and_train(db, student, images_bytes)
    except ValueError as e:
        raise HTTPException(status_code=422, detail=str(e))

    return {
        "success": True,
        "message": f"Data {student.nama} berhasil disimpan dan divalidasi.",
        "samples_saved": saved_count
    }

@app.post("/recognize")
async def recognize(
    file: UploadFile = File(...),
    attendance_type: str = Form("clock_in"),
    latitude: Optional[float] = Form(None),
    longitude: Optional[float] = Form(None),
    db: Session = Depends(get_db)
):
    if attendance_type not in ["clock_in", "clock_out"]:
        raise HTTPException(
            status_code=400,
            detail="Parameter attendance_type harus bernilai 'clock_in' atau 'clock_out'."
        )

    try:
        content = await file.read()
        predictions = face_service.recognize_frame(
            db=db,
            image_bytes=content,
            attendance_type=attendance_type,
            latitude=latitude,
            longitude=longitude
        )
        return {
            "success": True,
            "total_detected": len(predictions),
            "predictions": predictions
        }
    except FileNotFoundError as e:
        raise HTTPException(status_code=400, detail=str(e))
    except Exception as e:
        raise HTTPException(status_code=500, detail=f"Internal Error: {str(e)}")

@app.get("/attendances/history/{nim}", response_model=StudentHistoryResponse)
def get_attendance_history(nim: str, db: Session = Depends(get_db)):
    history = face_service.get_student_history(db=db, nim=nim)
    if not history:
        raise HTTPException(status_code=404, detail=f"Mahasiswa dengan NIM {nim} tidak ditemukan.")
    return history

import json

@app.post("/verify-pose")
async def verify_pose(
    file: UploadFile = File(...),
    target_pose: str = Form(...),
    neutral_metrics: Optional[str] = Form(None)
):
    content = await file.read()
    parsed_metrics = json.loads(neutral_metrics) if neutral_metrics else None
    result = face_service.verify_guided_pose(
        image_bytes=content,
        target_pose=target_pose,
        neutral_metrics=parsed_metrics
    )
    return result