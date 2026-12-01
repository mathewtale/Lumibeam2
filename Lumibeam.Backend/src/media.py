from pathlib import Path
from watchdog.observers import Observer
from watchdog.events import FileSystemEventHandler
import time

UPLOAD_DIR = Path(__file__).resolve().parent / "uploads"

print("Media folder:", UPLOAD_DIR.resolve())
print("Folder exists:", UPLOAD_DIR.exists())

ALLOWED_EXTENSIONS = {
    ".jpg",
    ".jpeg",
    ".png",
    ".webp",
    ".mp4",
    ".webm"
    }

def get_uploaded_media():
    media = []

    for file_path in UPLOAD_DIR.iterdir():
        if file_path.is_file() and file_path.suffix.lower() in ALLOWED_EXTENSIONS:
           media.append(file_path)

    return media

class UploadHandler(FileSystemEventHandler):
    def on_created(self, event):

        #ignore folder
        if event.is_directory:
            return

        file_path = Path(event.src_path)

        #only supported extensions
        if file_path.suffix.lower() not in ALLOWED_EXTENSIONS:
            return

        print(f"New media uploaded: {file_path.name}")


if __name__=="__main__":

    event_handler = UploadHandler()

    observer = Observer()
    observer.schedule(event_handler, str(UPLOAD_DIR), recursive=False)

    observer.start()

    print("watching upload folder for new media")

    try: 
        while True:
            time.sleep(1)

    except KeyboardInterrupt:
        observer.stop()

    observer.join()
