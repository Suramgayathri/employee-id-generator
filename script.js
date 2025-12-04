// Global variables
let currentEmployee = null;
let domains = [];

// Initialize dashboard
document.addEventListener('DOMContentLoaded', () => {
    loadDomains();
    loadEmployees();
    populateYears();
    setupEventListeners();
});

// Populate year dropdown
function populateYears() {
    const yearSelect = document.getElementById('yearOfJoining');
    const currentYear = new Date().getFullYear();
    
    for (let year = currentYear; year >= currentYear - 50; year--) {
        const option = document.createElement('option');
        option.value = year;
        option.textContent = year;
        yearSelect.appendChild(option);
    }
}

// Setup event listeners
function setupEventListeners() {
    // Logout button
    const logoutBtn = document.getElementById('logoutBtn');
    if (logoutBtn) {
        logoutBtn.addEventListener('click', logout);
    }

    // Photo upload
    const photoUpload = document.getElementById('photoUpload');
    if (photoUpload) {
        photoUpload.addEventListener('change', handlePhotoUpload);
    }

    // Employee form submission
    const employeeForm = document.getElementById('employeeForm');
    if (employeeForm) {
        employeeForm.addEventListener('submit', generateEmployeeId);
    }

    // Domain form submission
    const domainForm = document.getElementById('domainForm');
    if (domainForm) {
        domainForm.addEventListener('submit', addNewDomain);
    }

    // Search input
    const searchInput = document.getElementById('searchInput');
    if (searchInput) {
        searchInput.addEventListener('input', debounce(searchEmployees, 300));
    }
}

// Load domains from database
async function loadDomains() {
    try {
        const response = await fetch('domains.php');
        const data = await response.json();
        
        if (data.success) {
            domains = data.domains;
            populateDomainSelect();
            updateDomainCount(data.total);
        }
    } catch (error) {
        console.error('Error loading domains:', error);
    }
}

// Populate domain select dropdown
function populateDomainSelect() {
    const domainSelect = document.getElementById('domain');
    domainSelect.innerHTML = '<option value="">Select domain</option>';
    
    domains.forEach(domain => {
        const option = document.createElement('option');
        option.value = domain.id;
        option.textContent = `${domain.domain_name} (${domain.id})`;
        domainSelect.appendChild(option);
    });
}

// Update domain count
function updateDomainCount(count) {
    const domainCount = document.getElementById('domainCount');
    const domainsAvailable = document.getElementById('domainsAvailable');
    
    if (domainCount) domainCount.textContent = count;
    if (domainsAvailable) domainsAvailable.textContent = count;
}

// Handle photo upload
function handlePhotoUpload(e) {
    const file = e.target.files[0];
    const uploadStatus = document.getElementById('uploadStatus');
    
    if (file) {
        uploadStatus.innerHTML = `
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <polyline points="20 6 9 17 4 12"/>
            </svg>
            Selected
        `;
    } else {
        uploadStatus.innerHTML = '';
    }
}

// Generate employee ID
async function generateEmployeeId(e) {
    e.preventDefault();
    
    const formError = document.getElementById('formError');
    const generateLoader = document.getElementById('generateLoader');
    const generatedIdDisplay = document.getElementById('generatedIdDisplay');
    
    formError.textContent = '';
    generateLoader.style.display = 'block';
    
    const formData = new FormData();
    formData.append('full_name', document.getElementById('fullName').value);
    formData.append('year_of_joining', document.getElementById('yearOfJoining').value);
    formData.append('employee_type', document.getElementById('employeeType').value);
    formData.append('domain_id', document.getElementById('domain').value);
    
    const photoFile = document.getElementById('photoUpload').files[0];
    if (photoFile) {
        formData.append('photo', photoFile);
    }
    
    try {
        const response = await fetch('generate_employee_id.php', {
            method: 'POST',
            body: formData
        });
        
        const data = await response.json();
        
        if (data.success) {
            currentEmployee = data;
            generatedIdDisplay.textContent = data.employee_id;
            displayIdCard(data);
            loadEmployees();
            
            // Reset form
            document.getElementById('employeeForm').reset();
            document.getElementById('uploadStatus').innerHTML = '';
        } else {
            formError.textContent = data.error || 'Failed to generate ID';
        }
    } catch (error) {
        formError.textContent = 'Connection error. Please try again.';
    } finally {
        generateLoader.style.display = 'none';
    }
}

// Display ID card
function displayIdCard(employee) {
    const container = document.getElementById('idCardContainer');
    
    const photoUrl = employee.photo_path ? employee.photo_path : '';
    const photoElement = photoUrl 
        ? `<img src="${photoUrl}" alt="${employee.full_name}">`
        : `<svg width="40" height="40" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <path d="M20 21v-2a4 4 0 00-4-4H8a4 4 0 00-4 4v2"/>
                <circle cx="12" cy="7" r="4"/>
            </svg>`;
    
    container.innerHTML = `
        <div class="id-card">
            <div class="id-card-header">
                <h3>Company Access ID</h3>
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <polyline points="20 6 9 17 4 12"/>
                </svg>
            </div>
            <div class="id-card-body">
                <div class="employee-photo">${photoElement}</div>
                <div class="employee-details">
                    <div class="detail-row">
                        <div class="detail-label">Employee Name</div>
                        <div class="detail-value">${employee.full_name}</div>
                    </div>
                    <div class="detail-row">
                        <div class="detail-label">Year of Joining</div>
                        <div class="detail-value">${employee.year_of_joining}</div>
                    </div>
                    <div class="detail-row">
                        <div class="detail-label">Type</div>
                        <div class="detail-value">${employee.employee_type}</div>
                    </div>
                    <div class="detail-row">
                        <div class="detail-label">Domain</div>
                        <div class="detail-value">${employee.domain_name} (${employee.domain_id})</div>
                    </div>
                    <div class="detail-row">
                        <div class="detail-label">Employee ID</div>
                        <div class="employee-id-display">${employee.employee_id}</div>
                    </div>
                </div>
            </div>
            <div class="id-card-actions">
                <button class="btn-success" onclick="printIdCard()">Print / Save as PDF</button>
                <button class="btn-secondary" onclick="generateAnother()">Generate Another</button>
            </div>
        </div>
    `;
}

// Print ID card
function printIdCard() {
    window.print();
}

// Generate another ID
function generateAnother() {
    currentEmployee = null;
    document.getElementById('generatedIdDisplay').textContent = '–';
    document.getElementById('idCardContainer').innerHTML = `
        <div class="placeholder-text">Fill the form to generate an ID card</div>
    `;
}

// Add new domain
async function addNewDomain(e) {
    e.preventDefault();
    
    const domainError = document.getElementById('domainError');
    domainError.textContent = '';
    
    const formData = new FormData();
    formData.append('domain_name', document.getElementById('domainName').value);
    formData.append('domain_id', document.getElementById('domainId').value);
    
    try {
        const response = await fetch('domains.php', {
            method: 'POST',
            body: formData
        });
        
        const data = await response.json();
        
        if (data.success) {
            alert('Domain added successfully!');
            document.getElementById('domainForm').reset();
            loadDomains();
        } else {
            domainError.textContent = data.error || 'Failed to add domain';
        }
    } catch (error) {
        domainError.textContent = 'Connection error. Please try again.';
    }
}

// Load employees
async function loadEmployees(searchTerm = '') {
    try {
        const url = searchTerm 
            ? `search_employees.php?search=${encodeURIComponent(searchTerm)}`
            : 'search_employees.php';
        
        const response = await fetch(url);
        const data = await response.json();
        
        if (data.success) {
            displayEmployees(data.employees);
        }
    } catch (error) {
        console.error('Error loading employees:', error);
    }
}

// Display employees list
function displayEmployees(employees) {
    const recordsList = document.getElementById('recordsList');
    
    if (employees.length === 0) {
        recordsList.innerHTML = '<div class="empty-state">No records found.</div>';
        return;
    }
    
    recordsList.innerHTML = employees.map(emp => `
        <div class="record-item">
            <div class="record-info">
                <h4>${emp.employee_id}</h4>
                <p>${emp.full_name} • ${emp.employee_type} • ${emp.domain_name}</p>
            </div>
            <button class="btn-secondary btn-danger" onclick="deleteEmployee('${emp.employee_id}')">
                Delete
            </button>
        </div>
    `).join('');
}

// Search employees
function searchEmployees() {
    const searchTerm = document.getElementById('searchInput').value;
    loadEmployees(searchTerm);
}

// Delete employee
async function deleteEmployee(employeeId) {
    if (!confirm('Are you sure you want to delete this employee record?')) {
        return;
    }
    
    try {
        const response = await fetch('search_employees.php', {
            method: 'DELETE',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded',
            },
            body: `employee_id=${encodeURIComponent(employeeId)}`
        });
        
        const data = await response.json();
        
        if (data.success) {
            loadEmployees();
        } else {
            alert(data.error || 'Failed to delete employee');
        }
    } catch (error) {
        alert('Connection error. Please try again.');
    }
}

// Logout
async function logout() {
    try {
        const response = await fetch('logout.php');
        const data = await response.json();
        
        if (data.success) {
            window.location.href = 'index.html';
        }
    } catch (error) {
        window.location.href = 'index.html';
    }
}

// Debounce helper
function debounce(func, wait) {
    let timeout;
    return function executedFunction(...args) {
        const later = () => {
            clearTimeout(timeout);
            func(...args);
        };
        clearTimeout(timeout);
        timeout = setTimeout(later, wait);
    };
} 