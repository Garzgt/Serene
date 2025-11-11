<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Student Registration - SERENE | PamSU</title>
    
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    
    <!-- Bootstrap Icons -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css" rel="stylesheet">
    
    <!-- Font Awesome -->
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css" rel="stylesheet">
    
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    
    <!-- Main CSS -->
    <link rel="stylesheet" href="../../style.css">
    
    <!-- Register CSS -->
    <link rel="stylesheet" href="register.css">
</head>
<body>

    <div class="register-container">
        <!-- Add this temporarily at the top of the form for testing -->

        <div class="register-wrapper">
            
            <div class="register-card">
                
                <!-- Header -->
                <div class="register-header">
                    <div class="logo-circle mb-3">
                        <i class="fas fa-user-plus"></i>
                    </div>
                    <h1>Student Registration</h1>
                    <p>Create your SERENE account to access mental health support and guidance counseling services</p>
                    <p class="university-badge">
                        <i class="fas fa-university"></i>
                        Pampanga State University - Sto. Tomas Campus
                    </p>
                </div>

                <!-- Body -->
                <div class="register-body">
                    
                    <!-- Alert Messages -->
                    <div id="alertMessage" class="alert-container mb-4" style="display: none;">
                        <div class="alert" role="alert">
                            <i class="fas fa-exclamation-circle me-2"></i>
                            <span id="alertText"></span>
                        </div>
                    </div>

                    <!-- Registration Form -->
                    <form id="registerForm" method="POST" action="../register_process.php">
                        
                        <!-- Account Information -->
                        <div class="section-title">
                            <i class="fas fa-user-circle"></i>
                            <span>Account Information</span>
                        </div>

                        <div class="row g-3 mb-4">
                            <!-- Student Number -->
                            <div class="col-md-6">
                                <label for="student_number" class="form-label">
                                    Student Number <span class="required-mark">*</span>
                                </label>
                                <input 
                                    type="text" 
                                    class="form-control" 
                                    id="student_number" 
                                    name="student_number" 
                                    placeholder="e.g., 2024-12345"
                                    required
                                >
                                <div class="invalid-feedback">Please enter your student number</div>
                                <small class="text-muted">Your official PamSU student number</small>
                            </div>

                            <!-- Email -->
                            <div class="col-md-6">
                                <label for="email" class="form-label">
                                    PamSU Email Address <span class="required-mark">*</span>
                                </label>
                                <div class="input-group">
                                    <input 
                                        type="text" 
                                        class="form-control" 
                                        id="email_username" 
                                        name="email_username" 
                                        placeholder="your.name"
                                        required
                                    >
                                    <span class="input-group-text">@pampangastateu.edu.ph</span>
                                </div>
                                <input type="hidden" id="email" name="email">
                                <div class="invalid-feedback">Please enter your PamSU email username</div>
                                <small class="text-muted">Your official PamSU email only</small>
                            </div>
                        </div>

                        <!-- Personal Information -->
                        <div class="section-title">
                            <i class="fas fa-id-card"></i>
                            <span>Personal Information</span>
                        </div>

                        <div class="row g-3 mb-4">
                            <!-- First Name -->
                            <div class="col-md-4">
                                <label for="first_name" class="form-label">
                                    First Name <span class="required-mark">*</span>
                                </label>
                                <input 
                                    type="text" 
                                    class="form-control" 
                                    id="first_name" 
                                    name="first_name" 
                                    placeholder="Juan"
                                    required
                                >
                                <div class="invalid-feedback">First name is required</div>
                            </div>

                            <!-- Middle Name -->
                            <div class="col-md-4">
                                <label for="middle_name" class="form-label">
                                    Middle Name
                                </label>
                                <input 
                                    type="text" 
                                    class="form-control" 
                                    id="middle_name" 
                                    name="middle_name" 
                                    placeholder="Santos (Optional)"
                                >
                            </div>

                            <!-- Last Name -->
                            <div class="col-md-4">
                                <label for="last_name" class="form-label">
                                    Last Name <span class="required-mark">*</span>
                                </label>
                                <input 
                                    type="text" 
                                    class="form-control" 
                                    id="last_name" 
                                    name="last_name" 
                                    placeholder="Dela Cruz"
                                    required
                                >
                                <div class="invalid-feedback">Last name is required</div>
                            </div>

                            <!-- Gender -->
                            <div class="col-md-6">
                                <label for="gender" class="form-label">Gender</label>
                                <select class="form-control" id="gender" name="gender">
                                    <option value="">Select Gender (Optional)</option>
                                    <option value="Male">Male</option>
                                    <option value="Female">Female</option>
                                    <option value="Other">Other</option>
                                    <option value="Prefer not to say">Prefer not to say</option>
                                </select>
                            </div>

                            <!-- Date of Birth -->
                            <div class="col-md-6">
                                <label for="date_of_birth" class="form-label">Date of Birth</label>
                                <input 
                                    type="date" 
                                    class="form-control" 
                                    id="date_of_birth" 
                                    name="date_of_birth"
                                    max="<?php echo date('Y-m-d', strtotime('-15 years')); ?>"
                                >
                            </div>

                            <!-- Contact Number -->
                            <div class="col-md-12">
                                <label for="contact_number" class="form-label">
                                    Contact Number <span class="required-mark">*</span>
                                </label>
                                <input 
                                    type="tel" 
                                    class="form-control" 
                                    id="contact_number" 
                                    name="contact_number" 
                                    placeholder="09XX XXX XXXX"
                                    maxlength="11"
                                    required
                                >
                                <div class="invalid-feedback">Please enter a valid contact number</div>
                            </div>
                        </div>

                        <!-- Academic Information -->
                        <div class="section-title">
                            <i class="fas fa-graduation-cap"></i>
                            <span>Academic Information</span>
                        </div>

                        <div class="row g-3 mb-4">
                            <!-- Course -->
                            <div class="col-md-12">
                                <label for="course" class="form-label">
                                    Course/Program <span class="required-mark">*</span>
                                </label>
                                <select class="form-control" id="course" name="course" required>
                                    <option value="">Select Course</option>
                                    <option value="BSBA-Marketing">BS Business Administration Major in Marketing</option>
                                    <option value="BSIT">BS Information Technology</option>
                                    <option value="BSEd-GenEd">BS Education Major in General Education</option>
                                    <option value="BSHM">BS Hospitality Management</option>
                                </select>
                                <div class="invalid-feedback">Please select your course</div>
                            </div>

                            <!-- Year Level -->
                            <div class="col-md-6">
                                <label for="year_level" class="form-label">
                                    Year Level <span class="required-mark">*</span>
                                </label>
                                <select class="form-control" id="year_level" name="year_level" required>
                                    <option value="">Select Year Level</option>
                                    <option value="1">1st Year</option>
                                    <option value="2">2nd Year</option>
                                    <option value="3">3rd Year</option>
                                    <option value="4">4th Year</option>
                                    <option value="5">5th Year</option>
                                </select>
                                <div class="invalid-feedback">Year level is required</div>
                            </div>

                            <!-- Section -->
                            <div class="col-md-6">
                                <label for="section" class="form-label">
                                    Section <span class="required-mark">*</span>
                                </label>
                                <input 
                                    type="text" 
                                    class="form-control" 
                                    id="section" 
                                    name="section" 
                                    placeholder="e.g., A, B, 1"
                                    maxlength="10"
                                    required
                                >
                                <div class="invalid-feedback">Section is required</div>
                            </div>
                        </div>

                        <!-- Address Information (Optional) -->
                        <div class="section-title">
                            <i class="fas fa-map-marker-alt"></i>
                            <span>Address (Optional)</span>
                        </div>

                        <div class="row g-3 mb-4">
                            <!-- Full Address -->
                            <div class="col-md-12">
                                <label for="address" class="form-label">Street Address</label>
                                <input 
                                    type="text" 
                                    class="form-control" 
                                    id="address" 
                                    name="address" 
                                    placeholder="House No., Street Name, Barangay"
                                >
                            </div>

                            <!-- City -->
                            <div class="col-md-4">
                                <label for="city" class="form-label">City/Municipality</label>
                                <input 
                                    type="text" 
                                    class="form-control" 
                                    id="city" 
                                    name="city" 
                                    placeholder="Sto. Tomas"
                                >
                            </div>

                            <!-- Province -->
                            <div class="col-md-4">
                                <label for="province" class="form-label">Province</label>
                                <input 
                                    type="text" 
                                    class="form-control" 
                                    id="province" 
                                    name="province" 
                                    placeholder="Pampanga"
                                    value="Pampanga"
                                >
                            </div>

                            <!-- Zip Code -->
                            <div class="col-md-4">
                                <label for="zip_code" class="form-label">Zip Code</label>
                                <input 
                                    type="text" 
                                    class="form-control" 
                                    id="zip_code" 
                                    name="zip_code" 
                                    placeholder="2020"
                                    maxlength="4"
                                >
                            </div>
                        </div>

                        <!-- Emergency Contact (Optional) -->
                        <div class="section-title">
                            <i class="fas fa-phone-alt"></i>
                            <span>Emergency Contact (Optional)</span>
                        </div>

                        <div class="row g-3 mb-4">
                            <!-- Emergency Contact Name -->
                            <div class="col-md-6">
                                <label for="emergency_contact_name" class="form-label">Contact Person Name</label>
                                <input 
                                    type="text" 
                                    class="form-control" 
                                    id="emergency_contact_name" 
                                    name="emergency_contact_name" 
                                    placeholder="Parent/Guardian Name"
                                >
                            </div>

                            <!-- Emergency Contact Number -->
                            <div class="col-md-6">
                                <label for="emergency_contact_number" class="form-label">Contact Number</label>
                                <input 
                                    type="tel" 
                                    class="form-control" 
                                    id="emergency_contact_number" 
                                    name="emergency_contact_number" 
                                    placeholder="09XX XXX XXXX"
                                    maxlength="11"
                                >
                            </div>

                            <!-- Relationship -->
                            <div class="col-md-12">
                                <label for="emergency_contact_relationship" class="form-label">Relationship</label>
                                <input 
                                    type="text" 
                                    class="form-control" 
                                    id="emergency_contact_relationship" 
                                    name="emergency_contact_relationship" 
                                    placeholder="e.g., Mother, Father, Guardian"
                                >
                            </div>
                        </div>

                        <!-- Password -->
                        <div class="section-title">
                            <i class="fas fa-lock"></i>
                            <span>Create Password</span>
                        </div>

                        <div class="row g-3 mb-4">
                            <!-- Password -->
                            <div class="col-md-6">
                                <label for="password" class="form-label">
                                    Password <span class="required-mark">*</span>
                                </label>
                                <div class="password-wrapper">
                                    <input 
                                        type="password" 
                                        class="form-control" 
                                        id="password" 
                                        name="password" 
                                        placeholder="Enter password"
                                        required
                                    >
                                    <button type="button" class="password-toggle" id="togglePassword">
                                        <i class="fas fa-eye"></i>
                                    </button>
                                </div>
                                <div class="password-strength">
                                    <div class="password-strength-bar" id="strengthBar"></div>
                                </div>
                                <div class="password-requirements">
                                    <strong>Password must contain:</strong>
                                    <ul id="passwordReqs">
                                        <li id="req-length"><i class="fas fa-circle"></i> At least 8 characters</li>
                                        <li id="req-uppercase"><i class="fas fa-circle"></i> One uppercase letter</li>
                                        <li id="req-lowercase"><i class="fas fa-circle"></i> One lowercase letter</li>
                                        <li id="req-number"><i class="fas fa-circle"></i> One number</li>
                                    </ul>
                                </div>
                            </div>

                            <!-- Confirm Password -->
                            <div class="col-md-6">
                                <label for="confirm_password" class="form-label">
                                    Confirm Password <span class="required-mark">*</span>
                                </label>
                                <div class="password-wrapper">
                                    <input 
                                        type="password" 
                                        class="form-control" 
                                        id="confirm_password" 
                                        name="confirm_password" 
                                        placeholder="Re-enter password"
                                        required
                                    >
                                    <button type="button" class="password-toggle" id="toggleConfirmPassword">
                                        <i class="fas fa-eye"></i>
                                    </button>
                                </div>
                                <div class="invalid-feedback">Passwords do not match</div>
                            </div>
                        </div>

                        <!-- Terms & Conditions -->
                        <div class="form-check mb-4">
                            <input 
                                class="form-check-input" 
                                type="checkbox" 
                                id="terms" 
                                name="terms" 
                                required
                            >
                            <label class="form-check-label" for="terms">
                                I agree to the <a href="#" data-bs-toggle="modal" data-bs-target="#termsModal">Terms and Conditions</a> 
                                and <a href="#" data-bs-toggle="modal" data-bs-target="#privacyModal">Privacy Policy</a>
                                <span class="required-mark">*</span>
                            </label>
                            <div class="invalid-feedback d-block" id="termsError" style="display: none !important;">
                                You must agree to the terms and conditions
                            </div>
                        </div>

                        <!-- Submit Button -->
                        <button type="submit" class="btn-register-submit" id="registerBtn">
                            <span class="btn-text">
                                <i class="fas fa-user-plus me-2"></i>Create Account
                            </span>
                            <span class="btn-loader" style="display: none;">
                                <i class="fas fa-spinner fa-spin"></i> Creating account...
                            </span>
                        </button>

                    </form>

                    <!-- Back to Login -->
                    <div class="back-to-login">
                        <p>Already have an account? 
                            <a href="../../index.php">
                                <i class="fas fa-sign-in-alt me-1"></i>Login here
                            </a>
                        </p>
                    </div>

                </div>

            </div>

        </div>
    </div>

    <!-- Terms Modal -->
    <div class="modal fade" id="termsModal" tabindex="-1">
        <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">
                        <i class="fas fa-file-contract me-2"></i>Terms and Conditions
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <h6><strong>SERENE System - Terms of Use</strong></h6>
                    <p>By registering for and using the SERENE system, you agree to the following terms:</p>
                    
                    <h6 class="mt-3"><strong>1. Eligibility</strong></h6>
                    <ul>
                        <li>You must be a currently enrolled student at Pampanga State University - Sto. Tomas Campus</li>
                        <li>You must use your official PamSU email address (@pampangastateu.edu.ph)</li>
                        <li>You must provide accurate and complete information</li>
                        <li>You are responsible for maintaining the confidentiality of your account</li>
                    </ul>
                    
                    <h6 class="mt-3"><strong>2. Use of Service</strong></h6>
                    <ul>
                        <li>SERENE is for mental health support and guidance counseling purposes only</li>
                        <li>Information provided should be truthful and accurate</li>
                        <li>Misuse of the system may result in account suspension</li>
                    </ul>
                    
                    <h6 class="mt-3"><strong>3. Privacy & Confidentiality</strong></h6>
                    <ul>
                        <li>Your personal and mental health information is confidential</li>
                        <li>Data is only accessible to authorized counselors and administrators</li>
                        <li>Information may be shared in case of emergency or as required by law</li>
                    </ul>
                    
                    <h6 class="mt-3"><strong>4. User Responsibilities</strong></h6>
                    <ul>
                        <li>Keep your password secure</li>
                        <li>Do not share your account with others</li>
                        <li>Report any security concerns immediately</li>
                        <li>Use respectful language when communicating with counselors</li>
                    </ul>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                </div>
            </div>
        </div>
    </div>

    <!-- Privacy Modal -->
    <div class="modal fade" id="privacyModal" tabindex="-1">
        <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">
                        <i class="fas fa-shield-alt me-2"></i>Privacy Policy
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <h6><strong>Data Collection & Usage</strong></h6>
                    <p>We collect the following information:</p>
                    <ul>
                        <li>Personal information (name, contact details, student number)</li>
                        <li>Academic information (course, year level, section)</li>
                        <li>Mental health assessment results</li>
                        <li>Counseling session records</li>
                        <li>Communication with counselors</li>
                    </ul>
                    
                    <h6 class="mt-3"><strong>How We Use Your Data</strong></h6>
                    <ul>
                        <li>To provide guidance and counseling services</li>
                        <li>To monitor and support your mental health</li>
                        <li>To schedule and manage appointments</li>
                        <li>To generate anonymous statistical reports</li>
                    </ul>
                    
                    <h6 class="mt-3"><strong>Data Protection</strong></h6>
                    <ul>
                        <li>All data is encrypted and stored securely</li>
                        <li>Access is restricted to authorized personnel only</li>
                        <li>Regular security audits are conducted</li>
                        <li>Data is retained only as long as necessary</li>
                    </ul>
                    
                    <h6 class="mt-3"><strong>Your Rights</strong></h6>
                    <ul>
                        <li>Right to access your personal data</li>
                        <li>Right to request data correction</li>
                        <li>Right to request data deletion (subject to legal requirements)</li>
                        <li>Right to file a complaint regarding data handling</li>
                    </ul>
                    
                    <p class="mt-3">
                        <strong>Contact:</strong> For privacy concerns, contact the Guidance Office at 
                        <a href="mailto:guidance@pampangastateu.edu.ph">guidance@pampangastateu.edu.ph</a>
                    </p>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                </div>
            </div>
        </div>
    </div>

    <!-- jQuery -->
    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
    
    <!-- Bootstrap 5 JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    
    <!-- Custom JS -->
    <script src="register.js"></script>
<!-- Add this before </body> tag -->

<!-- Verification Modal -->
<div class="modal fade" id="verificationModal" tabindex="-1" data-bs-backdrop="static" data-bs-keyboard="false">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header bg-maroon text-white">
                <h5 class="modal-title">
                    <i class="fas fa-shield-check me-2"></i>Email Verification
                </h5>
            </div>
            <div class="modal-body text-center">
                <div class="mb-4">
                    <div class="verification-icon">
                        <i class="fas fa-envelope-circle-check"></i>
                    </div>
                    <h5 class="mt-3">Verify Your Email</h5>
                    <p class="text-muted">
                        We've sent a 6-digit verification code to:<br>
                        <strong id="emailDisplay"></strong>
                    </p>
                </div>
                
                <!-- Code Input -->
                <div class="verification-input-group">
                    <input type="text" class="verification-input" maxlength="1" pattern="[0-9]" inputmode="numeric">
                    <input type="text" class="verification-input" maxlength="1" pattern="[0-9]" inputmode="numeric">
                    <input type="text" class="verification-input" maxlength="1" pattern="[0-9]" inputmode="numeric">
                    <input type="text" class="verification-input" maxlength="1" pattern="[0-9]" inputmode="numeric">
                    <input type="text" class="verification-input" maxlength="1" pattern="[0-9]" inputmode="numeric">
                    <input type="text" class="verification-input" maxlength="1" pattern="[0-9]" inputmode="numeric">
                </div>
                
                <!-- Error Message -->
                <div id="verificationError" class="alert alert-danger mt-3" style="display: none;">
                    <i class="fas fa-exclamation-circle me-2"></i>
                    <span id="verificationErrorText"></span>
                </div>
                
                <!-- Timer -->
                <div class="mt-3">
                    <p class="text-muted mb-2">
                        <i class="fas fa-clock me-1"></i>
                        Code expires in: <span id="timer" class="text-danger fw-bold">10:00</span>
                    </p>
                </div>
                
                <!-- Resend Link -->
                <div class="mt-2">
                    <button type="button" class="btn btn-link btn-sm" id="resendCode" disabled>
                        <i class="fas fa-redo me-1"></i>Resend Code
                    </button>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" id="cancelVerification">Cancel</button>
                <button type="button" class="btn btn-maroon" id="verifyBtn">
                    <span class="verify-text">Verify</span>
                    <span class="verify-loader" style="display: none;">
                        <i class="fas fa-spinner fa-spin"></i> Verifying...
                    </span>
                </button>
            </div>
        </div>
    </div>
</div>

<!-- Add this CSS to register.css -->
<style>
.bg-maroon {
    background: linear-gradient(135deg, #800000 0%, #5C0000 100%);
}

.btn-maroon {
    background: linear-gradient(135deg, #800000 0%, #5C0000 100%);
    color: white;
    border: none;
}

.btn-maroon:hover {
    background: linear-gradient(135deg, #5C0000 0%, #800000 100%);
    color: white;
}

.verification-icon {
    width: 100px;
    height: 100px;
    background: rgba(128, 0, 0, 0.1);
    border-radius: 50%;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    font-size: 48px;
    color: #800000;
}

.verification-input-group {
    display: flex;
    gap: 10px;
    justify-content: center;
    margin: 20px 0;
}

.verification-input {
    width: 50px;
    height: 60px;
    text-align: center;
    font-size: 24px;
    font-weight: bold;
    border: 2px solid #dee2e6;
    border-radius: 8px;
    transition: all 0.3s ease;
}

.verification-input:focus {
    outline: none;
    border-color: #800000;
    box-shadow: 0 0 0 3px rgba(128, 0, 0, 0.1);
}

.verification-input.error {
    border-color: #dc3545;
    animation: shake 0.5s;
}

@keyframes shake {
    0%, 100% { transform: translateX(0); }
    10%, 30%, 50%, 70%, 90% { transform: translateX(-5px); }
    20%, 40%, 60%, 80% { transform: translateX(5px); }
}
</style>
</body>
</html>