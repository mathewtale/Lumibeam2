const previewDropzone = document.querySelector('.custom-file-upload');
const previewInput = document.getElementById('file');
const previewCanvas = document.getElementById('preview');
const dimensionsLabel = document.getElementById('dimensions');
const editorPanel = document.getElementById('editor-panel');
const dropzoneRow = document.getElementById('dropzone-row');
const uploadButton = document.getElementById('upload-button');
const uploadStatus = document.getElementById('upload-status');

const rotateLeftBtn = document.getElementById('rotate-left-btn');
const rotateRightBtn = document.getElementById('rotate-right-btn');
const cropSquareBtn = document.getElementById('crop-square-btn');
const crop169Btn = document.getElementById('crop-16-9-btn');
const crop43Btn = document.getElementById('crop-4-3-btn');
const cropFullBtn = document.getElementById('crop-full-btn');
const filterSelect = document.getElementById('filter-select');
const resetEditsBtn = document.getElementById('reset-edits-btn');

let originalImage = null;
let rotation = 0;
let cropRatio = null;
let filterValue = 'none';
let selectedFile = null;

function gcd(a, b) {
   return b === 0 ? a : gcd(b, a % b);
}

// Show pixel dimensions alongside their simplified aspect ratio.
function showDimensions(width, height) {
   const divisor = gcd(width, height);
   dimensionsLabel.textContent = `${width}x${height} (${width / divisor}:${height / divisor})`;
}

// Calculate a centered crop rectangle; a null ratio keeps the whole image.
function computeCropRect(image, ratio) {
   if (!ratio) {
      return { sx: 0, sy: 0, sw: image.width, sh: image.height };
   }

   const targetAspect = ratio.w / ratio.h;
   const imageAspect = image.width / image.height;

   let sw, sh;
   if (imageAspect > targetAspect) {
      sh = image.height;
      sw = sh * targetAspect;
   } else {
      sw = image.width;
      sh = sw / targetAspect;
   }

   return {
      sx: (image.width - sw) / 2,
      sy: (image.height - sh) / 2,
      sw,
      sh
   };
}

// Rebuild the preview from the original image so edits don't compound.
function redraw() {
   if (!originalImage) return;

   const crop = computeCropRect(originalImage, cropRatio);
   const swapped = rotation === 90 || rotation === 270;
   const outWidth = swapped ? crop.sh : crop.sw;
   const outHeight = swapped ? crop.sw : crop.sh;

   previewCanvas.width = outWidth;
   previewCanvas.height = outHeight;

   const context = previewCanvas.getContext('2d');
   context.clearRect(0, 0, outWidth, outHeight);

   // Apply the filter and rotation while drawing only the selected crop.
   context.save();
   context.filter = filterValue;
   context.translate(outWidth / 2, outHeight / 2);
   context.rotate((rotation * Math.PI) / 180);
   context.drawImage(originalImage, crop.sx, crop.sy, crop.sw, crop.sh, -crop.sw / 2, -crop.sh / 2, crop.sw, crop.sh);
   context.restore();

   showDimensions(outWidth, outHeight);
}

// Load a selected file and reset editing controls for the new image.
function renderPreview(file) {
   if (!file) return;

   const reader = new FileReader();
   reader.readAsDataURL(file);
   reader.onload = () => {
      const image = new Image();
      image.src = reader.result;
      image.onload = () => {
         originalImage = image;
         rotation = 0;
         cropRatio = null;
         filterValue = 'none';
         filterSelect.value = 'none';

         dropzoneRow.hidden = true;
         editorPanel.hidden = false;
         redraw();
      };
   };
}

function selectFile(file) {
   if (!file) return;

   selectedFile = file;
   uploadButton.disabled = false;
   uploadStatus.textContent = '';
   renderPreview(file);
}

previewInput.addEventListener('change', () => selectFile(previewInput.files[0]));

previewDropzone.addEventListener('drop', e => {
   e.preventDefault();
   selectFile(e.dataTransfer.files[0]);
});

previewDropzone.addEventListener('dragover', e => {
   e.preventDefault();
});

// Keep the original file as the main upload and attach a rendered copy only when
// a filter is selected. The canvas preview already includes crop and rotation.
uploadButton.addEventListener('click', async () => {
   if (!selectedFile) return;

   uploadButton.disabled = true;
   uploadStatus.textContent = 'Uploading...';

   try {
      const formData = new FormData();
      formData.append('upload', selectedFile);

      if (filterValue !== 'none') {
         // Match the generated image format to the input's JPEG/PNG type.
         const filteredType = selectedFile.type === 'image/jpeg' ? 'image/jpeg' : 'image/png';
         const filteredExtension = filteredType === 'image/jpeg' ? 'jpg' : 'png';
         const filteredBlob = await new Promise(resolve => {
            previewCanvas.toBlob(resolve, filteredType, 0.9);
         });

         if (!filteredBlob) {
            throw new Error('The filtered image could not be created.');
         }

         formData.append('filtered', filteredBlob, `filtered.${filteredExtension}`);
      }

      const response = await fetch('index.php?api=upload', {
         method: 'POST',
         body: formData
      });
      const contentType = (response.headers.get('content-type') || '').toLowerCase();

      if (!contentType.includes('application/json')) {
         throw new Error(`The server returned an invalid response (HTTP ${response.status}).`);
      }

      const result = await response.json();
      if (!response.ok || !result.success) {
         throw new Error(result.message || 'Upload failed.');
      }

      uploadStatus.textContent = result.message || 'Image uploaded successfully.';
   } catch (error) {
      // Show server and client-side upload errors in the status area.
      uploadStatus.textContent = error instanceof Error ? error.message : 'Upload failed.';
   } finally {
      uploadButton.disabled = !selectedFile;
   }
});

rotateLeftBtn.addEventListener('click', () => {
   rotation = (rotation - 90 + 360) % 360;
   redraw();
});

rotateRightBtn.addEventListener('click', () => {
   rotation = (rotation + 90) % 360;
   redraw();
});

cropSquareBtn.addEventListener('click', () => {
   cropRatio = { w: 1, h: 1 };
   redraw();
});

crop169Btn.addEventListener('click', () => {
   cropRatio = { w: 16, h: 9 };
   redraw();
});

crop43Btn.addEventListener('click', () => {
   cropRatio = { w: 4, h: 3 };
   redraw();
});

cropFullBtn.addEventListener('click', () => {
   cropRatio = null;
   redraw();
});

filterSelect.addEventListener('change', () => {
   filterValue = filterSelect.value;
   redraw();
});

resetEditsBtn.addEventListener('click', () => {
   rotation = 0;
   cropRatio = null;
   filterValue = 'none';
   filterSelect.value = 'none';
   redraw();
});
