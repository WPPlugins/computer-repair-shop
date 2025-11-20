// Job Detail Page Functionality
document.addEventListener('DOMContentLoaded', function() {
    initializeJobDetail();
    initializeEventListeners();
    loadUserPreferences();
});

function initializeJobDetail() {
    // Load job data from localStorage or API
    const jobData = getJobData();
    populateJobData(jobData);
    updateTotals();
}

function getJobData() {
    // In real app, this would be an API call
    return {
        id: 'JOB-001',
        title: 'MacBook Pro Screen Replacement',
        status: 'in-progress',
        priority: 'high',
        created: '2024-01-15',
        due: '2024-01-22',
        issue: 'Screen is cracked and unresponsive. Customer reported accidental drop.',
        notes: 'Diagnosed screen damage. LCD replacement required. Check for additional internal damage.',
        customer: {
            name: 'John Smith',
            email: 'john.smith@email.com',
            phone: '+1 (555) 123-4567',
            address: '123 Main St, City, State 12345'
        },
        device: {
            type: 'laptop',
            brand: 'Apple',
            model: 'MacBook Pro 14-inch',
            serial: 'C02XYZ123ABC',
            color: 'Space Gray',
            condition: 'Good condition except for cracked screen. Minor scratches on casing.'
        },
        parts: [
            { name: 'MacBook Pro 14" LCD Screen', partNo: 'APP-MBP14-LCD-001', qty: 1, price: 249.00 },
            { name: 'Screen Adhesive Kit', partNo: 'ADH-KIT-001', qty: 1, price: 12.50 }
        ],
        services: [
            { name: 'Screen Replacement Service', description: 'Includes labor and testing', price: 99.00 },
            { name: 'Diagnostic Fee', description: 'Initial device assessment', price: 49.00 }
        ],
        totals: {
            parts: 261.50,
            services: 148.00,
            tax: 32.60,
            discount: 32.60,
            total: 409.50
        },
        payment: {
            status: 'paid',
            amount: 409.50,
            method: 'card'
        },
        technician: {
            assigned: '2',
            hours: 2.5,
            qualityCheck: true
        },
        extras: {
            warranty: '90',
            pickupLocation: 'Front Counter',
            dataBackup: true,
            cleaningService: false,
            protectiveCase: false
        }
    };
}

function populateJobData(data) {
    // Populate form fields with data
    document.getElementById('jobTitle').value = data.title;
    document.getElementById('jobStatus').value = data.status;
    document.getElementById('jobPriority').value = data.priority;
    document.getElementById('createdDate').value = data.created;
    document.getElementById('dueDate').value = data.due;
    document.getElementById('issueDescription').value = data.issue;
    document.getElementById('technicianNotes').value = data.notes;

    // Customer data
    document.getElementById('customerName').value = data.customer.name;
    document.getElementById('customerEmail').value = data.customer.email;
    document.getElementById('customerPhone').value = data.customer.phone;
    document.getElementById('customerAddress').value = data.customer.address;

    // Device data
    document.getElementById('deviceType').value = data.device.type;
    document.getElementById('deviceBrand').value = data.device.brand;
    document.getElementById('deviceModel').value = data.device.model;
    document.getElementById('deviceSerial').value = data.device.serial;
    document.getElementById('deviceColor').value = data.device.color;
    document.getElementById('deviceCondition').value = data.device.condition;

    // Payment data
    document.getElementById('paymentStatus').value = data.payment.status;
    document.getElementById('amountPaid').value = data.payment.amount;
    document.getElementById('paymentMethod').value = data.payment.method;

    // Technician data
    document.getElementById('assignedTechnician').value = data.technician.assigned;
    document.getElementById('workHours').value = data.technician.hours;
    document.getElementById('qualityCheck').checked = data.technician.qualityCheck;

    // Extras data
    document.getElementById('warrantyPeriod').value = data.extras.warranty;
    document.getElementById('pickupLocation').value = data.extras.pickupLocation;
    document.getElementById('dataBackup').checked = data.extras.dataBackup;
    document.getElementById('cleaningService').checked = data.extras.cleaningService;
    document.getElementById('protectiveCase').checked = data.extras.protectiveCase;
}

function updateTotals() {
    // Calculate and update totals in real-time
    const partsTotal = calculatePartsTotal();
    const servicesTotal = calculateServicesTotal();
    const tax = (partsTotal + servicesTotal) * 0.08; // 8% tax
    const discount = tax; // Example discount equal to tax
    const total = partsTotal + servicesTotal + tax - discount;

    // Update UI
    document.querySelector('.job-totals .h5:nth-child(1)').textContent = `$${partsTotal.toFixed(2)}`;
    document.querySelector('.job-totals .h5:nth-child(2)').textContent = `$${servicesTotal.toFixed(2)}`;
    document.querySelector('.job-totals .h5:nth-child(3)').textContent = `$${tax.toFixed(2)}`;
    document.querySelector('.job-totals .h5:nth-child(4)').textContent = `-$${discount.toFixed(2)}`;
    document.querySelector('.job-totals .h2').textContent = `$${total.toFixed(2)}`;
}

function calculatePartsTotal() {
    // Calculate total from parts list
    const partItems = document.querySelectorAll('.part-item');
    let total = 0;
    partItems.forEach(item => {
        const priceText = item.querySelector('strong').textContent.replace('$', '');
        total += parseFloat(priceText);
    });
    return total;
}

function calculateServicesTotal() {
    // Calculate total from services list
    const serviceItems = document.querySelectorAll('.service-item');
    let total = 0;
    serviceItems.forEach(item => {
        const priceText = item.querySelector('strong').textContent.replace('$', '');
        total += parseFloat(priceText);
    });
    return total;
}

function initializeEventListeners() {
    // Save job
    document.getElementById('saveJob').addEventListener('click', saveJob);

    // Add log entry
    document.getElementById('addLogEntry').addEventListener('click', addLogEntry);

    // File upload
    document.getElementById('uploadFileBtn').addEventListener('click', uploadFile);

    // Quick actions
    document.getElementById('createInvoiceBtn').addEventListener('click', createInvoice);
    document.getElementById('duplicateJobBtn').addEventListener('click', duplicateJob);

    // Real-time calculations
    document.addEventListener('input', function(e) {
        if (e.target.matches('.form-control, .form-select')) {
            updateTotals();
        }
    });

    // Sidebar toggle
    const sidebarToggle = document.getElementById('sidebarToggle');
    const sidebar = document.getElementById('sidebar');
    if (sidebarToggle && sidebar) {
        sidebarToggle.addEventListener('click', function() {
            sidebar.classList.toggle('show');
        });
    }

    // Fullscreen toggle
    const fullscreenToggle = document.getElementById('fullscreenToggle');
    if (fullscreenToggle) {
        fullscreenToggle.addEventListener('click', toggleFullscreen);
    }

    // Theme switcher
    const themeOptions = document.querySelectorAll('.theme-option');
    themeOptions.forEach(option => {
        option.addEventListener('click', function(e) {
            e.preventDefault();
            const theme = this.getAttribute('data-theme');
            setTheme(theme);
        });
    });
}

function saveJob() {
    const jobData = collectJobData();
    
    // Show saving indicator
    const saveBtn = document.getElementById('saveJob');
    const originalText = saveBtn.innerHTML;
    saveBtn.innerHTML = '<i class="bi bi-check-circle me-1"></i>Saving...';
    saveBtn.disabled = true;

    // Simulate API call
    setTimeout(() => {
        // In real app, send to server
        localStorage.setItem('jobData', JSON.stringify(jobData));
        
        saveBtn.innerHTML = '<i class="bi bi-check-circle me-1"></i>Saved!';
        setTimeout(() => {
            saveBtn.innerHTML = originalText;
            saveBtn.disabled = false;
        }, 2000);

        showAlert('Job saved successfully!', 'success');
    }, 1000);
}

function collectJobData() {
    return {
        title: document.getElementById('jobTitle').value,
        status: document.getElementById('jobStatus').value,
        priority: document.getElementById('jobPriority').value,
        created: document.getElementById('createdDate').value,
        due: document.getElementById('dueDate').value,
        issue: document.getElementById('issueDescription').value,
        notes: document.getElementById('technicianNotes').value,
        customer: {
            name: document.getElementById('customerName').value,
            email: document.getElementById('customerEmail').value,
            phone: document.getElementById('customerPhone').value,
            address: document.getElementById('customerAddress').value
        },
        device: {
            type: document.getElementById('deviceType').value,
            brand: document.getElementById('deviceBrand').value,
            model: document.getElementById('deviceModel').value,
            serial: document.getElementById('deviceSerial').value,
            color: document.getElementById('deviceColor').value,
            condition: document.getElementById('deviceCondition').value
        },
        payment: {
            status: document.getElementById('paymentStatus').value,
            amount: document.getElementById('amountPaid').value,
            method: document.getElementById('paymentMethod').value
        },
        technician: {
            assigned: document.getElementById('assignedTechnician').value,
            hours: document.getElementById('workHours').value,
            qualityCheck: document.getElementById('qualityCheck').checked
        },
        extras: {
            warranty: document.getElementById('warrantyPeriod').value,
            pickupLocation: document.getElementById('pickupLocation').value,
            dataBackup: document.getElementById('dataBackup').checked,
            cleaningService: document.getElementById('cleaningService').checked,
            protectiveCase: document.getElementById('protectiveCase').checked
        }
    };
}

function addLogEntry() {
    const logInput = document.getElementById('newLogEntry');
    const entry = logInput.value.trim();
    
    if (entry) {
        const timeline = document.querySelector('.timeline');
        const now = new Date().toLocaleTimeString();
        
        const logItem = document.createElement('div');
        logItem.className = 'timeline-item';
        logItem.innerHTML = `
            <div class="d-flex justify-content-between">
                <h6 class="mb-1">Manual Entry</h6>
                <small class="text-muted">${now}</small>
            </div>
            <p class="mb-1 text-muted">${entry}</p>
            <small>By: Current User</small>
        `;
        
        timeline.insertBefore(logItem, timeline.firstChild);
        logInput.value = '';
        
        showAlert('Log entry added!', 'success');
    }
}

function uploadFile() {
    // Create file input dynamically
    const fileInput = document.createElement('input');
    fileInput.type = 'file';
    fileInput.multiple = true;
    fileInput.accept = '.jpg,.jpeg,.png,.pdf,.doc,.docx,.zip';
    
    fileInput.onchange = function(e) {
        const files = e.target.files;
        if (files.length > 0) {
            // Simulate file upload
            Array.from(files).forEach(file => {
                simulateFileUpload(file);
            });
        }
    };
    
    fileInput.click();
}

function simulateFileUpload(file) {
    const attachments = document.getElementById('fileAttachments');
    const now = new Date().toLocaleString();
    
    const fileTypeIcon = getFileTypeIcon(file.name);
    const fileSize = (file.size / 1024 / 1024).toFixed(1);
    
    const attachment = document.createElement('div');
    attachment.className = 'file-attachment';
    attachment.innerHTML = `
        <div class="d-flex justify-content-between align-items-center">
            <div class="d-flex align-items-center">
                <i class="${fileTypeIcon} me-3 fs-4"></i>
                <div>
                    <div class="fw-semibold">${file.name}</div>
                    <small class="text-muted">${fileSize} MB • Added ${now}</small>
                </div>
            </div>
            <div class="btn-group btn-group-sm">
                <button class="btn btn-outline-primary"><i class="bi bi-download"></i></button>
                <button class="btn btn-outline-danger"><i class="bi bi-trash"></i></button>
            </div>
        </div>
    `;
    
    attachments.appendChild(attachment);
    showAlert(`File "${file.name}" uploaded successfully!`, 'success');
}

function getFileTypeIcon(filename) {
    const ext = filename.split('.').pop().toLowerCase();
    const icons = {
        'jpg': 'bi bi-file-image text-primary',
        'jpeg': 'bi bi-file-image text-primary',
        'png': 'bi bi-file-image text-primary',
        'pdf': 'bi bi-file-pdf text-danger',
        'doc': 'bi bi-file-word text-primary',
        'docx': 'bi bi-file-word text-primary',
        'zip': 'bi bi-file-zip text-warning'
    };
    return icons[ext] || 'bi bi-file-earmark text-secondary';
}

function createInvoice() {
    // Generate invoice
    showAlert('Invoice created successfully!', 'success');
    // In real app, this would open invoice modal or redirect
}

function duplicateJob() {
    if (confirm('Create a duplicate of this job?')) {
        showAlert('Job duplicated successfully!', 'info');
        // In real app, this would create a copy and redirect
    }
}

function showAlert(message, type) {
    const alert = document.createElement('div');
    alert.className = `alert alert-${type} alert-dismissible fade show`;
    alert.innerHTML = `
        ${message}
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    `;
    
    document.querySelector('.dashboard-content').insertBefore(alert, document.querySelector('.dashboard-content').firstChild);
    
    setTimeout(() => {
        alert.remove();
    }, 5000);
}

// Reuse functions from main script
function toggleFullscreen() {
    if (!document.fullscreenElement) {
        document.documentElement.requestFullscreen();
        document.body.classList.add('fullscreen');
    } else {
        document.exitFullscreen();
        document.body.classList.remove('fullscreen');
    }
}

function setTheme(theme) {
    const html = document.documentElement;
    const darkModeCSS = document.getElementById('dark-mode-css');
    localStorage.setItem('theme', theme);
    
    if (theme === 'dark') {
        html.setAttribute('data-bs-theme', 'dark');
        darkModeCSS.disabled = false;
    } else {
        html.setAttribute('data-bs-theme', 'light');
        darkModeCSS.disabled = true;
    }
}

function loadUserPreferences() {
    const savedTheme = localStorage.getItem('theme') || 'light';
    setTheme(savedTheme);
}