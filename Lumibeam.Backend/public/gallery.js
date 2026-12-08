const galleryGrid = document.getElementById('gallery-grid');
const galleryEmpty = document.getElementById('gallery-empty');

function fileUrl(file) {
   const params = new URLSearchParams({ api: 'file', name: file.name, variant: file.variant });
   return `index.php?${params.toString()}`;
}

function formatModified(isoDate) {
   return new Date(isoDate).toLocaleString();
}

function renderFiles(files) {
   galleryGrid.innerHTML = '';

   if (files.length === 0) {
      galleryEmpty.hidden = false;
      return;
   }

   galleryEmpty.hidden = true;

   for (const file of files) {
      const column = document.createElement('div');
      column.className = 'col-md-4';
      column.innerHTML = `
         <div class="card mb-4 shadow-sm">
            <img src="${fileUrl(file)}" class="card-img-top" alt="${file.name}">
            <div class="card-body">
               <p class="card-text text-truncate" title="${file.name}">${file.name}</p>
               <div class="d-flex justify-content-between align-items-center">
                  <span class="badge badge-secondary">${file.variant}</span>
                  <small class="text-muted">${formatModified(file.modified)}</small>
               </div>
            </div>
         </div>
      `;
      galleryGrid.appendChild(column);
   }
}

async function loadGallery() {
   try {
      const response = await fetch('index.php?api=files');
      const result = await response.json();

      if (!result.success) {
         throw new Error(result.message || 'Could not load the gallery.');
      }

      renderFiles(result.files);
   } catch (error) {
      galleryEmpty.hidden = false;
      galleryEmpty.textContent = error instanceof Error ? error.message : 'Could not load the gallery.';
   }
}

loadGallery();
