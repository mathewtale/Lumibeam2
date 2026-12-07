from pathlib import Path
import shutil
import time

from media_queue import media_queue

UPLOAD_DIR = Path(__file__).resolve().parent / "uploads"
TEST_LIVE_DIR = Path(__file__).resolve().parent / "test_live"

IMAGE_EXTENSIONS = {".jpg", ".jpeg", ".png", ".webp"}
CHECK_INTERVAL_SECONDS = 3 * 60


def add_new_images(known_images):
    images = [
        file_path
        for file_path in UPLOAD_DIR.iterdir()
        if file_path.is_file()
        and file_path.suffix.lower() in IMAGE_EXTENSIONS
        and file_path not in known_images
    ]

    # Queue older uploads first.
    images.sort(key=lambda file_path: file_path.stat().st_mtime)

    for image_path in images:
        try:
            media_queue.enqueue(image_path)
        except ValueError:
            print("Queue is full. Cannot add more images right now.")
            break

        known_images.add(image_path)
        print(f"Added to queue: {image_path.name}")


def show_next_image():
    if media_queue.is_empty():
        return False

    image_path = media_queue.dequeue()
    TEST_LIVE_DIR.mkdir(exist_ok=True)

    new_image = TEST_LIVE_DIR / image_path.name
    shutil.copy2(image_path, new_image)

    for old_image in TEST_LIVE_DIR.iterdir():
        if (
            old_image.is_file()
            and old_image.suffix.lower() in IMAGE_EXTENSIONS
            and old_image != new_image
        ):
            old_image.unlink()

    print(f"Now showing: {new_image.name}")
    return True


def watch_uploads():
    UPLOAD_DIR.mkdir(exist_ok=True)
    known_images = set()

    print(f"Checking for new images every 3 minutes in: {UPLOAD_DIR}")

    while True:
        add_new_images(known_images)

        if not show_next_image():
            print("No images are waiting in the queue.")

        time.sleep(CHECK_INTERVAL_SECONDS)


if __name__ == "__main__":
    try:
        watch_uploads()
    except KeyboardInterrupt:
        print("Stopped watching the uploads folder.")
