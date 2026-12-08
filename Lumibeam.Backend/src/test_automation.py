
import pyautogui
import time
from pathlib import Path
import shutil

# Ghost Arcade button and thumbnail positions
ADD_FILES_BUTTON = (1582, 950)
FILE_PICKER_IMAGE = (284, 216)
TEST_LIVE_FOLDER = Path(
    r"C:\github repositories\Lumibeam2\Lumibeam.Backend\src\test_live"
)

def get_thumbnail_position(number):
    columns = 3
    first_x = 1564
    first_y = 264
    horizontal_spacing = 143
    vertical_spacing = 110

    index = number - 1
    column = index % columns
    row = index // columns

    x = first_x + (column * horizontal_spacing)
    y = first_y + (row * vertical_spacing)

    return x, y


def replace_current_display(source_path, test_live_folder):
    source_path = Path(source_path)
    test_live_folder = Path(test_live_folder)

    for old_file in test_live_folder.glob("current_display.*"):
        old_file.unlink()

    destination = test_live_folder / f"current_display{source_path.suffix}"

    shutil.copy2(source_path, destination)

    print(f"Current display updated: {destination}")

    return destination


def import_and_select_image(thumbnail_number):
    print("Starting Ghost Arcade automation...")
    
    time.sleep(3)

    print("Clicking Add Files...")
    pyautogui.click(*ADD_FILES_BUTTON)

    time.sleep(8)

    # Double-click the image to import it
    pyautogui.doubleClick(*FILE_PICKER_IMAGE, interval=0.2)
    time.sleep(5)

    print("Selecting new thumbnail...")
    thumbnail_position = get_thumbnail_position(thumbnail_number)

    pyautogui.click(*thumbnail_position)
    time.sleep(1)

    time.sleep(3)

    print("Selecting new thumbnail...")
    thumbnail_position = get_thumbnail_position(thumbnail_number)

    pyautogui.click(*thumbnail_position)

    time.sleep(1)

    print(f"Selected thumbnail number {thumbnail_number}")


if __name__ == "__main__":

    UPLOAD_FOLDER = Path(
        r"C:\github repositories\Lumibeam2\Lumibeam.Backend\src\uploads"
    )

    uploaded_images = list(UPLOAD_FOLDER.glob("*.png"))

    if not uploaded_images:
        print("No PNG images found in uploads!")

    else:
        test_image = uploaded_images[0]

        print("Using image:", test_image.name)

        replace_current_display(test_image, TEST_LIVE_FOLDER)

        import_and_select_image(thumbnail_number=11)
