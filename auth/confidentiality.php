<?php
session_start();

// Check if user is logged in and is a student
if (!isset($_SESSION['logged_in']) || $_SESSION['role'] !== 'student') {
    header('Location: ../index.php');
    exit;
}

// Check if already agreed (shouldn't be here)
if (isset($_SESSION['agreed_to_confidentiality']) && $_SESSION['agreed_to_confidentiality']) {
    header('Location: ../student/dashboard.php');
    exit;
}

$student_name = $_SESSION['full_name'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Confidentiality Agreement - SERENE | PamSU</title>
    
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    
    <!-- Bootstrap Icons -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css" rel="stylesheet">
    
    <!-- Font Awesome -->
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css" rel="stylesheet">
    
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    
    <style>
        :root {
            --maroon: #800000;
            --dark-maroon: #5C0000;
            --light-maroon: #A52A2A;
        }
        
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Poppins', sans-serif;
            background: linear-gradient(135deg, #800000 0%, #5C0000 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }
        
        .confidentiality-container {
            max-width: 900px;
            width: 100%;
            background: white;
            border-radius: 20px;
            overflow: hidden;
            box-shadow: 0 20px 60px rgba(0,0,0,0.3);
        }
        
        .header-section {
            background: linear-gradient(135deg, var(--maroon) 0%, var(--dark-maroon) 100%);
            padding: 40px;
            text-align: center;
            color: white;
        }
        
        .logo-circle {
            width: 100px;
            height: 100px;
            background: rgba(255,255,255,0.2);
            border-radius: 50%;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            margin-bottom: 20px;
        }
        
        .logo-circle i {
            font-size: 48px;
        }
        
        .header-section h1 {
            font-size: 32px;
            font-weight: 600;
            margin-bottom: 10px;
        }
        
        .header-section p {
            opacity: 0.9;
            font-size: 16px;
        }
        
        .content-section {
            padding: 40px;
        }
        
        .welcome-message {
            background: #f8f9fa;
            border-left: 4px solid var(--maroon);
            padding: 20px;
            border-radius: 8px;
            margin-bottom: 30px;
        }
        
        .welcome-message h3 {
            color: var(--maroon);
            font-size: 20px;
            margin-bottom: 10px;
        }
        
        .agreement-box {
            background: white;
            border: 2px solid #e0e0e0;
            border-radius: 12px;
            padding: 30px;
            margin-bottom: 30px;
            max-height: 400px;
            overflow-y: auto;
        }
        
        .agreement-box::-webkit-scrollbar {
            width: 8px;
        }
        
        .agreement-box::-webkit-scrollbar-track {
            background: #f1f1f1;
            border-radius: 10px;
        }
        
        .agreement-box::-webkit-scrollbar-thumb {
            background: var(--maroon);
            border-radius: 10px;
        }
        
        .agreement-box h4 {
            color: var(--maroon);
            font-size: 20px;
            margin-bottom: 20px;
            text-align: center;
        }
        
        .agreement-box h5 {
            color: #333;
            font-size: 16px;
            margin-top: 25px;
            margin-bottom: 15px;
            font-weight: 600;
        }
        
        .agreement-box p,
        .agreement-box li {
            color: #555;
            line-height: 1.8;
            margin-bottom: 15px;
        }
        
        .agreement-box ul {
            padding-left: 25px;
        }
        
        .highlight-box {
            background: #fff3cd;
            border-left: 4px solid #ffc107;
            padding: 15px;
            margin: 20px 0;
            border-radius: 5px;
        }
        
        .checkbox-section {
            background: #f8f9fa;
            padding: 25px;
            border-radius: 10px;
            margin-bottom: 25px;
        }
        
        .form-check {
            display: flex;
            align-items: start;
            gap: 10px;
        }
        
        .form-check-input {
            width: 20px;
            height: 20px;
            margin-top: 2px;
            cursor: pointer;
        }
        
        .form-check-input:checked {
            background-color: var(--maroon);
            border-color: var(--maroon);
        }
        
        .form-check-label {
            cursor: pointer;
            font-size: 16px;
            color: #333;
        }
        
        .btn-section {
            display: flex;
            gap: 15px;
            justify-content: center;
        }
        
        .btn-agree {
            background: linear-gradient(135deg, var(--maroon) 0%, var(--dark-maroon) 100%);
            color: white;
            border: none;
            padding: 14px 40px;
            font-size: 16px;
            font-weight: 500;
            border-radius: 8px;
            cursor: pointer;
            transition: all 0.3s ease;
            display: inline-flex;
            align-items: center;
            gap: 10px;
        }
        
        .btn-agree:hover:not(:disabled) {
            transform: translateY(-2px);
            box-shadow: 0 8px 20px rgba(128,0,0,0.3);
        }
        
        .btn-agree:disabled {
            opacity: 0.5;
            cursor: not-allowed;
        }
        
        .btn-logout {
            background: #6c757d;
            color: white;
            border: none;
            padding: 14px 30px;
            font-size: 16px;
            font-weight: 500;
            border-radius: 8px;
            cursor: pointer;
            transition: all 0.3s ease;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 10px;
        }
        
        .btn-logout:hover {
            background: #5a6268;
            color: white;
            transform: translateY(-2px);
            box-shadow: 0 8px 20px rgba(0,0,0,0.2);
        }
        
        .error-message {
            display: none;
            background: #f8d7da;
            color: #721c24;
            padding: 12px;
            border-radius: 8px;
            margin-bottom: 20px;
            border: 1px solid #f5c6cb;
        }
        
        .spinner {
            display: none;
        }
        
        .loading .spinner {
            display: inline-block;
        }
        
        .loading .btn-text {
            display: none;
        }

        @media (max-width: 768px) {
            .content-section {
                padding: 25px;
            }
            
            .header-section h1 {
                font-size: 24px;
            }
            
            .btn-section {
                flex-direction: column;
            }
            
            .btn-agree, .btn-logout {
                width: 100%;
                justify-content: center;
            }
        }
    </style>
</head>
<body>

    <div class="confidentiality-container">
        <!-- Header -->
        <div class="header-section">
            <div class="logo-circle">
                <i class="fas fa-shield-alt"></i>
            </div>
            <h1>Confidentiality Agreement</h1>
            <p>SERENE Mental Health & Guidance System</p>
        </div>

        <!-- Content -->
        <div class="content-section">
            <!-- Welcome Message -->
            <div class="welcome-message">
                <h3><i class="fas fa-user-circle me-2"></i>Welcome, <?php echo htmlspecialchars($student_name); ?>!</h3>
                <p>Before proceeding to the SERENE system, please read and agree to our confidentiality agreement. This ensures the protection of your privacy and establishes trust in our counseling services.</p>
            </div>

            <!-- Error Message -->
            <div class="error-message" id="errorMessage">
                <i class="fas fa-exclamation-triangle me-2"></i>
                <span id="errorText">An error occurred. Please try again.</span>
            </div>

            <!-- Agreement Content -->
            <div class="agreement-box">
                <h4>SERENE System Confidentiality Statement</h4>
                
                <p>The Guidance and Counseling Office of Pampanga State University - Sto. Tomas Campus is committed to protecting your privacy and maintaining the confidentiality of all information shared through the SERENE system.</p>

                <h5>1. Confidentiality Commitment</h5>
                <p>All personal information, mental health assessments, counseling records, and communications shared within the SERENE system will be kept strictly confidential. Only authorized guidance counselors and administrators with legitimate need will have access to your records.</p>

                <h5>2. Information Collection & Use</h5>
                <ul>
                    <li>Personal information (name, student number, contact details)</li>
                    <li>Mental health assessment results (PHQ-9, GAD-7)</li>
                    <li>Counseling session notes and records</li>
                    <li>Appointment history and communication logs</li>
                </ul>
                <p>This information will be used solely for providing guidance services, monitoring your well-being, and improving our support systems.</p>

                <h5>3. Limits of Confidentiality</h5>
                <p>While we maintain strict confidentiality, there are legal and ethical exceptions where information may be disclosed:</p>
                <ul>
                    <li><strong>Risk of Harm:</strong> If there is immediate danger to yourself or others</li>
                    <li><strong>Legal Requirements:</strong> Court orders or legal obligations</li>
                    <li><strong>Abuse Reports:</strong> Suspected child abuse or neglect</li>
                    <li><strong>Written Consent:</strong> When you provide written permission to share information</li>
                </ul>

                <div class="highlight-box">
                    <strong><i class="fas fa-info-circle me-2"></i>Important Notice:</strong><br>
                    In cases requiring disclosure, we will inform you whenever possible and share only the minimum necessary information.
                </div>

                <h5>4. Your Rights</h5>
                <ul>
                    <li>Request access to your records</li>
                    <li>Correct inaccurate information</li>
                    <li>Withdraw from services at any time</li>
                    <li>File concerns about confidentiality breaches</li>
                </ul>

                <h5>5. Data Security</h5>
                <p>Your data is protected through:</p>
                <ul>
                    <li>Encrypted storage and transmission</li>
                    <li>Secure authentication systems</li>
                    <li>Regular security audits</li>
                    <li>Limited access controls</li>
                </ul>

                <h5>6. Contact Information</h5>
                <p>For questions or concerns about confidentiality, contact:</p>
                <p>
                    <strong>Office of Student Affairs - Guidance Office</strong><br>
                    Email: guidance@pampangastateu.edu.ph<br>
                    Office Hours: Monday-Friday, 8:00 AM - 5:00 PM
                </p>
            </div>

            <!-- Checkbox Agreement -->
            <div class="checkbox-section">
                <div class="form-check">
                    <input class="form-check-input" type="checkbox" id="agreeCheckbox">
                    <label class="form-check-label" for="agreeCheckbox">
                        <strong>I have read, understood, and agree to the SERENE System Confidentiality Agreement.</strong> 
                        I understand the limits of confidentiality and my rights as a user of this system. 
                        I consent to the collection and use of my information as outlined above.
                    </label>
                </div>
            </div>

            <!-- Buttons -->
            <div class="btn-section">
                <button type="button" class="btn-agree" id="agreeBtn" disabled>
                    <span class="btn-text">
                        <i class="fas fa-check-circle"></i>
                        I Agree & Continue
                    </span>
                    <span class="spinner">
                        <i class="fas fa-spinner fa-spin"></i>
                        Processing...
                    </span>
                </button>
                <a href="../auth/logout.php" class="btn-logout">
                    <i class="fas fa-sign-out-alt"></i>
                    Logout
                </a>
            </div>
        </div>
    </div>

    <!-- jQuery -->
    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
    
    <!-- Bootstrap 5 JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    
    <script>
    $(document).ready(function() {
        // Enable/disable agree button based on checkbox
        $('#agreeCheckbox').on('change', function() {
            if ($(this).is(':checked')) {
                $('#agreeBtn').prop('disabled', false);
            } else {
                $('#agreeBtn').prop('disabled', true);
            }
        });

        // Handle agree button click
        $('#agreeBtn').on('click', function() {
            const $btn = $(this);
            
            // Check if already processing
            if ($btn.hasClass('loading')) {
                return;
            }
            
            // Show loading state
            $btn.addClass('loading');
            $btn.prop('disabled', true);
            $('#errorMessage').hide();

            // Send AJAX request
            $.ajax({
                url: 'process_confidentiality.php',
                type: 'POST',
                data: { agree: true },
                dataType: 'json',
                success: function(response) {
                    if (response.success) {
                        // Success - redirect to dashboard
                        window.location.href = '../student/index_student.php';
                    } else {
                        // Show error
                        $('#errorText').text(response.message || 'Failed to process agreement. Please try again.');
                        $('#errorMessage').fadeIn();
                        
                        // Reset button
                        $btn.removeClass('loading');
                        $btn.prop('disabled', false);
                    }
                },
                error: function(xhr, status, error) {
                    console.error('Error:', error);
                    $('#errorText').text('An error occurred. Please try again.');
                    $('#errorMessage').fadeIn();
                    
                    // Reset button
                    $btn.removeClass('loading');
                    $btn.prop('disabled', false);
                }
            });
        });
    });
    </script>

</body>
</html>