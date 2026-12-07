// Store all uploaded files here
let files = [];

// Get HTML elements
const views = document.querySelectorAll('.view');
const input = document.getElementById('fileInput');
const selected = document.getElementById('selected');
const drop = document.getElementById('drop');
const toast = document.getElementById('toast');

// ----------------------------------
// Helper functions
// ----------------------------------

function escapeHtml(value) {
    return String(value).replace(/[&<>"']/g, char => ({
        '&': '&amp;',
        '<': '&lt;',
        '>': '&gt;',
        '"': '&quot;',
        "'": '&#39;'
    }[char]));
}

function formatSize(bytes) {
    if (bytes < 1024) {
        return bytes + ' B';
    }

    const units = ['KB', 'MB', 'GB'];
    let size = bytes / 1024;
    let unit = 0;

    while (size >= 1024 && unit < units.length - 1) {
        size /= 1024;
        unit++;
    }

    return size.toFixed(1) + ' ' + units[unit];
}

function showMessage(message) {
    toast.textContent = message;
    toast.classList.add('show');

    setTimeout(() => {
        toast.classList.remove('show');
    }, 2400);
}

async function readJsonResponse(response) {
    const contentType = (response.headers.get('content-type') || '').toLowerCase();

    if (!contentType.includes('application/json')) {
        throw new Error(`The server returned an invalid response (HTTP ${response.status}).`);
    }

    try {
        return await response.json();
    } catch {
        throw new Error(`The server returned invalid JSON (HTTP ${response.status}).`);
    }
}


// ----------------------------------
// Display files
// ----------------------------------

function createFileRow(file) {
    return `
        <tr>
            <td><strong>${escapeHtml(file.name)}</strong></td>
            <td>${escapeHtml(file.type)}</td>
            <td>${formatSize(file.size)}</td>
            <td>
                ${new Intl.DateTimeFormat('nl-NL', {
                    dateStyle: 'short',
                    timeStyle: 'short'
                }).format(new Date(file.modified))}
            </td>
        </tr>
    `;
}

function renderFiles() {
    const search = document.getElementById('fileSearch').value.toLowerCase();
    const type = document.getElementById('typeFilter').value;

    // Filter files based on search and type
    const filteredFiles = files.filter(file => {
        return file.name.toLowerCase().includes(search)
            && (!type || file.type === type);
    });

    // Show the four most recent files
    document.getElementById('recent').innerHTML =
        files.slice(0, 4).map(createFileRow).join('');

    // Show all matching files
    document.getElementById('allFiles').innerHTML =
        filteredFiles.map(createFileRow).join('');

    // Show message when no files are found
    document.getElementById('empty').hidden = filteredFiles.length > 0;
}


// ----------------------------------
// Load files from PHP
// ----------------------------------

async function loadFiles() {
    const response = await fetch('index.php?api=files');
    const result = await readJsonResponse(response);

    if (!response.ok || !result.success) {
        throw new Error(result.message || 'Bestanden laden is mislukt.');
    }

    files = result.files;
    renderFiles();
}


// ----------------------------------
// Upload file to PHP
// ----------------------------------

async function uploadFile(file, maxWidth, maxHeight) {
    const formData = new FormData();

    // Add the file to the request
    formData.append('upload', file);
    formData.append('max_width', maxWidth);
    formData.append('max_height', maxHeight);

    // Send the file to PHP
    const response = await fetch('index.php?api=upload', {
        method: 'POST',
        body: formData
    });

    const result = await readJsonResponse(response);

    if (!response.ok || !result.success) {
        throw new Error(result.message || 'Upload mislukt.');
    }

    return result;
}


// ----------------------------------
// Select and display a file
// ----------------------------------

function showSelectedFile(file) {
    if (!file) return;

    selected.hidden = false;

    selected.innerHTML = `
        <strong>${escapeHtml(file.name)}</strong>
        <br>
        <small>${formatSize(file.size)}</small>
    `;
}

input.onchange = () => {
    showSelectedFile(input.files[0]);
};


// ----------------------------------
// Drag and drop
// ----------------------------------

['dragenter', 'dragover'].forEach(event => {
    drop.addEventListener(event, e => {
        e.preventDefault();
        drop.classList.add('drag');
    });
});

['dragleave', 'drop'].forEach(event => {
    drop.addEventListener(event, e => {
        e.preventDefault();
        drop.classList.remove('drag');
    });
});

drop.addEventListener('drop', e => {
    const file = e.dataTransfer.files[0];

    if (!file) return;

    input.files = e.dataTransfer.files;
    showSelectedFile(file);
});


// ----------------------------------
// Handle upload form
// ----------------------------------

document.getElementById('uploadForm').onsubmit = async function(e) {
    e.preventDefault();

    const file = input.files[0];
    const maxWidth = document.getElementById('maxWidth').value;
    const maxHeight = document.getElementById('maxHeight').value;

    if (!file) {
        showMessage('Kies eerst een bestand.');
        return;
    }

    try {
        // Upload the file
        const result = await uploadFile(file, maxWidth, maxHeight);

        // Refresh the file list
        await loadFiles();

        // Show success message
        showMessage(result.message || 'Upload voltooid.');

        // Reset the form
        input.value = '';
        selected.hidden = true;

    } catch (error) {
        showMessage(error.message || 'Upload mislukt.');
    }
};

loadFiles().catch(error => {
    showMessage(error.message);
});
