from fastapi import FastAPI, UploadFile, File, HTTPException
from fastapi.middleware.cors import CORSMiddleware
from fastapi.staticfiles import StaticFiles
from pathlib import Path
import shutil
import uuid

app = FastAPI()
app.add_middleware(
    CORSMiddleware,
    allow_origins=[
        "http://localhost",
        "http://127.0.0.1",
        "http://localhost:5500",
        "http://127.0.0.1:5500",
    ],
    allow_methods=["GET", "POST"],
    allow_headers=["*"],
)

UPLOAD_DIR = Path(__file__).resolve().parent / "uploads"
UPLOAD_DIR.mkdir(exist_ok=True)

app.mount("/uploads", StaticFiles(directory=UPLOAD_DIR), name="uploads")

ALLOWED_EXTENSIONS = {
    "image/jpeg": ".jpg",
    "image/png": ".png",
    "image/webp": ".webp"
    }
 
def find_media_file(media_id: str):
    for extension in ALLOWED_EXTENSIONS.values():
        candidate_file = UPLOAD_DIR / f"{media_id}{extension}"

        if candidate_file.is_file():
            return candidate_file

    return None 

@app.post("/upload/")
async def upload_Image(image: UploadFile = File(...)):
    if image.content_type not in ALLOWED_EXTENSIONS:
        raise HTTPException(
            status_code=400,
            detail="Invalid file type. Only JPEG, PNG, and WEBP images are allowed.",
        )

    unique_id = uuid.uuid4().hex
    extension = ALLOWED_EXTENSIONS[image.content_type]

    filename = f"{unique_id}{extension}"
    file_path = UPLOAD_DIR / filename

    with file_path.open("wb") as buffer:
        shutil.copyfileobj(image.file, buffer)

    return {
        "message": f"Image '{image.filename}' uploaded successfully.",
        "media_id": unique_id,
        "filename": filename,
        "original_filename": image.filename,
        "saved_to": str(file_path),
    }

@app.get("/media")
async def get_media():
    media = []

    for file_path in UPLOAD_DIR.iterdir():
        if file_path.is_file():
            media.append({
                "filename": file_path.name,
                "path": str(file_path)
            })

    return {"media": media}

@app.post("/project/{media_id}")
async def project_image(media_id: str):
    file_path = find_media_file(media_id)

    if file_path is None:
        raise HTTPException(status_code=404, detail="Media file not found.")

    return {"message": "Image found.", "filename": file_path.name}
