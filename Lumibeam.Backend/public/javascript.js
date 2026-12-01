const dropzone = document.querySelector('.custom-file-upload');
const input = document.getElementById('file');
const label = document.getElementById('upload-label');

async function uploadFile(file) {
   if (!file) return;

   label.textContent = `Uploading "${file.name}"...`;

   const formData = new FormData();
   formData.append('image', file);

   try {
      const response = await fetch('/upload/', { method: 'POST', body: formData });
      const result = await response.json();

      label.textContent = result.error
         ? result.error
         : `Uploaded "${result.original_filename}"`;
   } catch (err) {
      label.textContent = 'Upload failed. Is the server running?';
   }
}

input.addEventListener('change', () => uploadFile(input.files[0]));

dropzone.addEventListener('dragover', e => {
   e.preventDefault();
   dropzone.classList.add('dragover');
});

dropzone.addEventListener('dragleave', () => {
   dropzone.classList.remove('dragover');
});

dropzone.addEventListener('drop', e => {
   e.preventDefault();
   dropzone.classList.remove('dragover');
   uploadFile(e.dataTransfer.files[0]);
});