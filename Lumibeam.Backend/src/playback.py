
import time
from media_queue import media_queue
from test_automation import (
    replace_current_display,
    import_and_select_image,
    TEST_LIVE_FOLDER
)

DISPLAY_TIME = 180  # 3 minutes

# First new image is thumbnail 11
next_thumbnail_number = 11


def playback_loop():
    global next_thumbnail_number

    while True:
        if not media_queue.is_empty():
            next_image = media_queue.dequeue()

            print(f"Playing next image: {next_image.name}")

            replace_current_display(next_image, TEST_LIVE_FOLDER)

            import_and_select_image(
                thumbnail_number=next_thumbnail_number
            )

            print(f"Selected thumbnail {next_thumbnail_number}")

            next_thumbnail_number += 1

            print("Image is now displayed for 3 minutes.")

            time.sleep(DISPLAY_TIME)

        else:
            time.sleep(1)


if __name__ == "__main__":
    playback_loop()

