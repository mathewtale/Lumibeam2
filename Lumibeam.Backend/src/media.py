
from pathlib import Path
import time
import threading

from watchdog.observers import Observer
from watchdog.events import FileSystemEventHandler

from media_queue import media_queue
from playback import playback_loop

UPLOAD_DIR = Path(__file__).resolve().parent / "uploads"

IMAGE_EXTENSIONS = {
    ".jpg",
    ".jpeg",
    ".png",
    ".webp"
}


def wait_for_file_ready(file_path):
    previous_size = -1
    stable_checks = 0

    while stable_checks < 3:
        if not file_path.exists():
            return False

        current_size = file_path.stat().st_size

        if current_size == previous_size and current_size > 0:
            stable_checks += 1
        else:
            stable_checks = 0

        previous_size = current_size
        time.sleep(0.5)

    return True


class UploadHandler(FileSystemEventHandler):

    def process_media(self, file_path):
        if file_path.suffix.lower() not in IMAGE_EXTENSIONS:
            return

        if not wait_for_file_ready(file_path):
            return

        try:
            media_queue.enqueue(file_path)
            print(f"New image added to queue: {file_path.name}")
            print(f"Queue size: {media_queue.size()}")

        except ValueError:
            print("Queue is full. Cannot add more images.")

    def on_created(self, event):
        if event.is_directory:
            return

        file_path = Path(event.src_path)
        self.process_media(file_path)

    def on_moved(self, event):
        if event.is_directory:
            return

        file_path = Path(event.dest_path)
        self.process_media(file_path)


if __name__ == "__main__":

    playback_thread = threading.Thread(
        target=playback_loop,
        daemon=True
    )
    playback_thread.start()

    UPLOAD_DIR.mkdir(exist_ok=True)

    event_handler = UploadHandler()
    observer = Observer()

    observer.schedule(
        event_handler,
        str(UPLOAD_DIR),
        recursive=False
    )

    observer.start()

    print("Lumibeam is watching for new uploads!")

    try:
        while True:
            time.sleep(1)

    except KeyboardInterrupt:
        observer.stop()

    observer.join()
