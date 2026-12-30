import re
from pydantic import BaseModel, field_validator
from typing import List, Optional


class StudentProfile(BaseModel):
    nim: str
    nama: str
    prodi: str
    kelas: str

    @field_validator("nim")
    @classmethod
    def validate_nim(cls, v: str) -> str:
        v = v.strip()
        if not v:
            raise ValueError("NIM tidak boleh kosong.")
        if not re.fullmatch(r"[0-9]{1,20}", v):
            raise ValueError("NIM hanya boleh berisi angka dan maksimal 20 karakter.")
        return v

    @field_validator("nama")
    @classmethod
    def validate_nama(cls, v: str) -> str:
        v = re.sub(r"\s+", " ", v.strip())
        if not v:
            raise ValueError("Nama Lengkap tidak boleh kosong.")
        if not re.fullmatch(r"[a-zA-Z\s.'-]+", v) or not re.search(r"[a-zA-Z]", v):
            raise ValueError("Nama Lengkap tidak boleh mengandung angka atau karakter spesial.")
        return v

    @field_validator("prodi")
    @classmethod
    def validate_prodi(cls, v: str) -> str:
        v = re.sub(r"\s+", " ", v.strip())
        if not v:
            raise ValueError("Program Studi tidak boleh kosong.")
        if not re.fullmatch(r"[a-zA-Z0-9\s.\-/()&]+", v):
            raise ValueError("Program Studi mengandung karakter yang tidak diizinkan.")
        return v

    @field_validator("kelas")
    @classmethod
    def validate_kelas(cls, v: str) -> str:
        v = re.sub(r"\s+", " ", v.strip())
        if not v:
            raise ValueError("Kelas tidak boleh kosong.")
        if not re.fullmatch(r"[a-zA-Z0-9\s.\-/]+", v):
            raise ValueError("Kelas hanya boleh kombinasi huruf, angka, dan karakter akademik standar.")
        return v


class BoundingBox(BaseModel):
    x: int
    y: int
    width: int
    height: int


class RecognitionResult(BaseModel):
    bounding_box: BoundingBox
    match: bool
    nim: Optional[str] = None
    nama: str
    prodi: Optional[str] = None
    kelas: Optional[str] = None
    confidence: float
    attendance_type: str
    attendance_date: str
    attendance_time: str
    distance_meters: Optional[float] = None
    attendance_status: str


class DailyAttendanceHistory(BaseModel):
    date: str
    clock_in: Optional[str] = None
    clock_out: Optional[str] = None
    duration: str
    status: str


class StudentHistoryResponse(BaseModel):
    nim: str
    nama: str
    prodi: str
    kelas: str
    total_days: int
    histories: List[DailyAttendanceHistory]