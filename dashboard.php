<?php
/**
 * Dashboard - Main Employee ID Generator Interface
 * Requires admin authentication
 */

require_once 'config.php';
requireLogin();

// Get admin email for display
$admin_email = $_SESSION['admin_email'] ?? 'Admin';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Employee ID Generator - Dashboard</title>
    <link rel="stylesheet" href="style.css">
    <link rel="icon" type="image/x-icon" href="data:image/svg+xml,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 100 100'><text y='.9em' font-size='90'>🆔</text></svg>">
</head>
<body>
    <div class="dashboard-container">
        <!-- Header -->
        <header class="dashboard-header">
            <div class="dashboard-logo">
                <div class="logo-icon">ID</div>
                <div>
                    <h1>Employee ID Generator</h1>
                    <p>Secure admin portal for generating company IDs</p>
                </div>
            </div>
            <div class="user-info">
                <div class="signed-in-badge">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <path d="M20 21v-2a4 4 0 00-4-4H8a4 4 0 00-4 4v2"/>
                        <circle cx="12" cy="7" r="4"/>
                    </svg>
                    <span>Signed in as Admin</span>
                </div>
                <a href="domains_page.php" class="btn-secondary">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <rect x="3" y="3" width="7" height="7"/>
                        <rect x="14" y="3" width="7" height="7"/>
                        <rect x="14" y="14" width="7" height="7"/>
                        <rect x="3" y="14" width="7" height="7"/>
                    </svg>
                    View Domains
                </a>
                <button class="btn-secondary btn-danger" id="logoutBtn">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <path d="M9 21H5a2 2 0 01-2-2V5a2 2 0 012-2h4"/>
                        <polyline points="16 17 21 12 16 7"/>
                        <line x1="21" y1="12" x2="9" y2="12"/>
                    </svg>
                    Logout
                </button>
            </div>
        </header>

        <!-- Main Content -->
        <main class="dashboard-content">
            <div class="dashboard-grid">
                <!-- Left Column - Employee Form -->
                <div class="card">
                    <h2>Enter Employee Details</h2>
                    <form id="employeeForm">
                        <div class="form-row">
                            <div class="form-group">
                                <label for="fullName">Full Name</label>
                                <div class="input-with-icon">
                                    <svg class="input-icon" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                        <path d="M20 21v-2a4 4 0 00-4-4H8a4 4 0 00-4 4v2"/>
                                        <circle cx="12" cy="7" r="4"/>
                                    </svg>
                                    <input type="text" id="fullName" name="fullName" placeholder="John Doe" required>
                                </div>
                            </div>

                            <div class="form-group">
                                <label for="yearOfJoining">Year of Joining</label>
                                <div class="input-with-icon">
                                    <svg class="input-icon" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                        <rect x="3" y="4" width="18" height="18" rx="2"/>
                                        <line x1="16" y1="2" x2="16" y2="6"/>
                                        <line x1="8" y1="2" x2="8" y2="6"/>
                                        <line x1="3" y1="10" x2="21" y2="10"/>
                                    </svg>
                                    <select id="yearOfJoining" name="yearOfJoining" required>
                                        <option value="">Select year</option>
                                    </select>
                                </div>
                            </div>
                        </div>

                        <div class="form-row">
                            <div class="form-group">
                                <label for="employeeType">Employee Type</label>
                                <div class="input-with-icon">
                                    <svg class="input-icon" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                        <rect x="3" y="4" width="18" height="18" rx="2"/>
                                        <line x1="16" y1="2" x2="16" y2="6"/>
                                        <line x1="8" y1="2" x2="8" y2="6"/>
                                    </svg>
                                    <select id="employeeType" name="employeeType" required>
                                        <option value="">Select type</option>
                                        <option value="P">Permanent (P)</option>
                                        <option value="T">Temporary (T)</option>
                                    </select>
                                </div>
                            </div>

                            <div class="form-group">
                                <label for="domain">Domain</label>
                                <div class="input-with-icon">
                                    <svg class="input-icon" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                        <path d="M21 16V8a2 2 0 00-1-1.73l-7-4a2 2 0 00-2 0l-7 4A2 2 0 003 8v8a2 2 0 001 1.73l7 4a2 2 0 002 0l7-4A2 2 0 0021 16z"/>
                                    </svg>
                                    <select id="domain" name="domain" required>
                                        <option value="">Select domain</option>
                                    </select>
                                </div>
                            </div>
                        </div>

                        <div class="form-group file-upload">
                            <label>Photo</label>
                            <label for="photoUpload" class="upload-btn">
                                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                    <path d="M21 15v4a2 2 0 01-2 2H5a2 2 0 01-2-2v-4"/>
                                    <polyline points="17 8 12 3 7 8"/>
                                    <line x1="12" y1="3" x2="12" y2="15"/>
                                </svg>
                                <span>Upload Photo</span>
                            </label>
                            <input type="file" id="photoUpload" name="photo" accept="image/*" style="display: none;">
                            <span class="upload-status" id="uploadStatus"></span>
                        </div>

                        <div class="generated-id">
                            <span>Generated ID:</span>
                            <strong id="generatedIdDisplay">–</strong>
                        </div>

                        <button type="submit" class="btn-primary" style="margin-top: 20px;" id="generateBtn">
                            <span>Generate ID Card</span>
                            <div class="loader" id="generateLoader"></div>
                        </button>

                        <div class="error-message" id="formError"></div>
                    </form>

                    <!-- Add New Domain Section -->
                    <div style="margin-top: 40px; padding-top: 30px; border-top: 1px solid var(--border-color);">
                        <h2>Add New Domain</h2>
                        <form id="domainForm">
                            <div class="form-row">
                                <div class="form-group">
                                    <label for="domainName">Domain Name</label>
                                    <input type="text" id="domainName" name="domainName" placeholder="e.g., Machine Learning" required style="padding-left: 12px;">
                                </div>
                                <div class="form-group">
                                    <label for="domainId"># ID</label>
                                    <input type="number" id="domainId" name="domainId" placeholder="e.g., 25" required min="1" style="padding-left: 12px;">
                                </div>
                            </div>
                            <button type="submit" class="btn-success">
                                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                    <line x1="12" y1="5" x2="12" y2="19"/>
                                    <line x1="5" y1="12" x2="19" y2="12"/>
                                </svg>
                                Add Domain
                            </button>
                            <div class="error-message" id="domainError"></div>
                        </form>
                        <p style="font-size: 12px; color: var(--text-secondary); margin-top: 10px;">
                            Existing domains: <span id="domainCount" style="font-weight: 600;">0</span>
                        </p>
                    </div>
                </div>

                <!-- Right Column - ID Card Preview -->
                <div>
                    <div class="id-card-preview">
                        <h2>Company Access ID</h2>
                        <div id="idCardContainer">
                            <div class="placeholder-text">
                                Fill the form to generate an ID card
                            </div>
                        </div>
                    </div>

                    <div class="card format-info">
                        <h4>Format</h4>
                        <p>EMPXYYYYD01 — X: T/P, YYYY: year of joining, D: domain id, 01: series</p>
                        <p style="margin-top: 8px;">Domains available: <strong id="domainsAvailable">24</strong></p>
                    </div>
                </div>
            </div>

            <!-- Search and Manage Section -->
            <div class="card search-section">
                <h2>Manage Saved ID Cards</h2>
                <div class="search-box">
                    <svg class="search-icon" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <circle cx="11" cy="11" r="8"/>
                        <path d="M21 21l-4.35-4.35"/>
                    </svg>
                    <input type="text" id="searchInput" placeholder="Search by ID, name, or domain">
                </div>
                <div class="records-list" id="recordsList">
                    <div class="empty-state">No records found.</div>
                </div>
            </div>
        </main>
    </div>

    <script src="script.js"></script>
</body>
</html>