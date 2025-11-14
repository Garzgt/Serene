<?php
/**
 * Print Incident Report
 * SERENE System - Counselor
 * Full printable incident report with all database data
 */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Check authentication
if (!isset($_SESSION['logged_in']) || $_SESSION['role'] !== 'counselor') {
    die('Unauthorized access');
}

require_once '../../../config/db.php';

if (!isset($_GET['incident_id'])) {
    die('Incident ID required');
}

$incident_id = $_GET['incident_id'];

try {
    // Get full incident details from database
    $stmt = $conn->prepare("
        SELECT 
            i.*,
            u.first_name,
            u.last_name,
            u.middle_name,
            u.email,
            u.contact_number,
            s.student_id,
            s.student_number,
            s.course,
            s.year_level,
            s.section,
            s.gender,
            s.date_of_birth,
            CONCAT(uc.first_name, ' ', COALESCE(uc.middle_name, ''), ' ', uc.last_name) as counselor_full_name,
            c.position as counselor_position,
            c.license_number as counselor_license,
            DATE_FORMAT(i.incident_date, '%M %d, %Y') as formatted_date,
            DATE_FORMAT(i.incident_time, '%h:%i %p') as formatted_time,
            DATE_FORMAT(i.created_at, '%M %d, %Y at %h:%i %p') as created_at_formatted
        FROM tbl_incidents i
        INNER JOIN tbl_students s ON i.student_id = s.student_id
        INNER JOIN tbl_users u ON s.user_id = u.user_id
        INNER JOIN tbl_counselors c ON i.counselor_id = c.counselor_id
        INNER JOIN tbl_users uc ON c.user_id = uc.user_id
        WHERE i.incident_id = ?
    ");

    $stmt->execute([$incident_id]);
    $incident = $stmt->fetch();

    if (!$incident) {
        die('Incident report not found');
    }

} catch (PDOException $e) {
    die('Database error: ' . $e->getMessage());
}

// Generate case number
$case_number = 'INC-' . str_pad($incident['incident_id'], 5, '0', STR_PAD_LEFT);

// Category colors
$category_colors = [
    'Critical' => '#dc3545',
    'Major' => '#fd7e14',
    'Moderate' => '#ffc107',
    'Minor' => '#0dcaf0'
];

$category_bg_colors = [
    'Critical' => '#f8d7da',
    'Major' => '#ffe5d0',
    'Moderate' => '#fff3cd',
    'Minor' => '#cff4fc'
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Incident Report - <?= htmlspecialchars($case_number) ?></title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            line-height: 1.6;
            color: #2c3e50;
            background: white;
            padding: 0;
        }

        .print-container {
            max-width: 210mm;
            margin: 0 auto;
            padding: 20mm;
            background: white;
        }

        /* Official Header */
        .report-header {
            text-align: center;
            border-bottom: 4px double #800000;
            padding-bottom: 1.5rem;
            margin-bottom: 2rem;
        }

        .report-header h1 {
            color: #800000;
            font-size: 1.6rem;
            margin-bottom: 0.3rem;
            font-weight: 700;
            text-transform: uppercase;
        }

        .report-header h2 {
            color: #495057;
            font-size: 1.1rem;
            font-weight: 500;
            margin-bottom: 0.3rem;
        }

        .report-header .office {
            color: #6c757d;
            font-size: 0.95rem;
            margin-bottom: 1rem;
        }

        .report-title {
            background: #800000;
            color: white;
            padding: 0.75rem;
            font-size: 1.3rem;
            font-weight: 600;
            margin-top: 1rem;
            letter-spacing: 1px;
        }

        .case-number {
            margin-top: 0.5rem;
            font-size: 1rem;
            color: #495057;
        }

        /* Case Number Badge */
        .case-badge {
            background: #800000;
            color: white;
            padding: 0.5rem 1.5rem;
            display: inline-block;
            border-radius: 25px;
            font-weight: 600;
            margin-top: 1rem;
        }

        /* Section Styling */
        .section {
            margin-bottom: 2rem;
            page-break-inside: avoid;
        }

        .section-title {
            background: #f8f9fa;
            color: #800000;
            padding: 0.75rem 1rem;
            font-size: 1.1rem;
            font-weight: 600;
            border-left: 5px solid #800000;
            margin-bottom: 1rem;
            display: flex;
            align-items: center;
            gap: 0.75rem;
        }

        .section-title i {
            font-size: 1.2rem;
        }

        /* Info Grid */
        .info-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 1rem;
            margin-bottom: 1rem;
        }

        .info-item {
            display: flex;
            padding: 0.75rem;
            background: #f8f9fa;
            border-radius: 6px;
            border-left: 3px solid #800000;
        }

        .info-label {
            font-weight: 700;
            color: #495057;
            min-width: 140px;
        }

        .info-value {
            color: #2c3e50;
            flex: 1;
        }

        /* Category Badge */
        .category-badge {
            display: inline-block;
            padding: 0.5rem 1.5rem;
            border-radius: 25px;
            font-weight: 600;
            font-size: 0.95rem;
        }

        /* Narrative Box */
        .narrative-box {
            background: #fff9e6;
            border-left: 5px solid #ffc107;
            padding: 1.5rem;
            border-radius: 6px;
            margin: 1rem 0;
            line-height: 1.8;
        }

        .narrative-box h4 {
            color: #997404;
            margin-bottom: 0.75rem;
            font-size: 1rem;
        }

        .narrative-content {
            color: #2c3e50;
            white-space: pre-wrap;
            word-wrap: break-word;
        }

        /* Action Box */
        .action-box {
            background: #e7f3ff;
            border-left: 5px solid #0dcaf0;
            padding: 1.5rem;
            border-radius: 6px;
            margin: 1rem 0;
            line-height: 1.8;
        }

        .action-box h4 {
            color: #055160;
            margin-bottom: 0.75rem;
            font-size: 1rem;
        }

        .action-content {
            color: #084298;
            white-space: pre-wrap;
            word-wrap: break-word;
        }

        /* Additional Info Box */
        .info-box {
            background: #f8f9fa;
            border: 1px solid #dee2e6;
            padding: 1.5rem;
            border-radius: 6px;
            margin: 1rem 0;
        }

        .info-box h4 {
            color: #495057;
            margin-bottom: 0.75rem;
            font-size: 1rem;
        }

        /* Signatures */
        .signatures-section {
            margin-top: 4rem;
            page-break-inside: avoid;
        }

        .signatures-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 3rem;
            margin-top: 2rem;
        }

        .signature-box {
            text-align: center;
        }

        .signature-line {
            border-top: 2px solid #2c3e50;
            margin-top: 3.5rem;
            padding-top: 0.5rem;
            font-weight: 600;
            color: #2c3e50;
        }

        .signature-title {
            color: #6c757d;
            font-size: 0.9rem;
            margin-top: 0.25rem;
        }

        .signature-subtitle {
            color: #adb5bd;
            font-size: 0.85rem;
            font-style: italic;
        }

        /* Footer */
        .report-footer {
            margin-top: 3rem;
            padding-top: 1.5rem;
            border-top: 2px solid #dee2e6;
            text-align: center;
            color: #6c757d;
            font-size: 0.9rem;
        }

        .confidential-notice {
            background: #fff3cd;
            border: 2px solid #ffc107;
            padding: 1rem;
            margin-top: 1rem;
            border-radius: 6px;
            font-weight: 600;
            color: #664d03;
        }

        /* Print Styles */
        @media print {
            body {
                margin: 0;
                padding: 0;
            }

            .print-container {
                max-width: 100%;
                padding: 0;
            }

            .section {
                page-break-inside: avoid;
            }

            .report-title,
            .case-badge,
            .category-badge,
            .narrative-box,
            .action-box {
                -webkit-print-color-adjust: exact;
                print-color-adjust: exact;
            }

            @page {
                size: A4 portrait;
                margin: 15mm;
            }

            .no-print {
                display: none !important;
            }
        }

        /* Print Button */
        .print-button {
            position: fixed;
            top: 20px;
            right: 20px;
            background: #800000;
            color: white;
            border: none;
            padding: 1rem 2rem;
            border-radius: 8px;
            font-size: 1rem;
            cursor: pointer;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.15);
            z-index: 1000;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .print-button:hover {
            background: #a52a2a;
        }

        @media print {
            .print-button {
                display: none;
            }
        }
    </style>
</head>
<body>

    <button class="print-button no-print" onclick="window.print()">
        <span>🖨️</span> Print Report
    </button>

    <div class="print-container">

        <!-- Official Header -->
        <div class="report-header">
            <h1>Pamantasan ng Silangan - Sto. Tomas Campus</h1>
            <h2>Office of Student Affairs</h2>
            <p class="office">Guidance and Counseling Services</p>
            <div class="report-title">INCIDENT REPORT FORM</div>
            <div class="case-badge"><?= htmlspecialchars($case_number) ?></div>
            <p class="case-number">Report ID: #<?= htmlspecialchars($incident['incident_id']) ?></p>
        </div>

        <!-- Report Classification -->
        <div class="section">
            <div class="section-title">
                <span>📋</span> Report Classification
            </div>
            <div class="info-grid">
                <div class="info-item">
                    <span class="info-label">Report Status:</span>
                    <span class="info-value"><?= htmlspecialchars($incident['status']) ?></span>
                </div>
                <div class="info-item">
                    <span class="info-label">Severity Category:</span>
                    <span class="info-value">
                        <span class="category-badge" style="background: <?= $category_bg_colors[$incident['incident_category']] ?>; color: <?= $category_colors[$incident['incident_category']] ?>; border: 2px solid <?= $category_colors[$incident['incident_category']] ?>;">
                            <?= htmlspecialchars($incident['incident_category']) ?>
                        </span>
                    </span>
                </div>
                <div class="info-item">
                    <span class="info-label">Date Created:</span>
                    <span class="info-value"><?= $incident['created_at_formatted'] ?></span>
                </div>
                <div class="info-item">
                    <span class="info-label">Confidential:</span>
                    <span class="info-value"><?= $incident['is_confidential'] ? 'Yes' : 'No' ?></span>
                </div>
            </div>
        </div>

        <!-- Student Information -->
        <div class="section">
            <div class="section-title">
                <span>👤</span> Student Information
            </div>
            <div class="info-grid">
                <div class="info-item">
                    <span class="info-label">Full Name:</span>
                    <span class="info-value"><?= htmlspecialchars($incident['first_name'] . ' ' . ($incident['middle_name'] ? $incident['middle_name'] . ' ' : '') . $incident['last_name']) ?></span>
                </div>
                <div class="info-item">
                    <span class="info-label">Student Number:</span>
                    <span class="info-value"><?= htmlspecialchars($incident['student_number']) ?></span>
                </div>
                <div class="info-item">
                    <span class="info-label">Course & Section:</span>
                    <span class="info-value"><?= htmlspecialchars($incident['course'] . ' ' . $incident['year_level'] . '-' . $incident['section']) ?></span>
                </div>
                <div class="info-item">
                    <span class="info-label">Email Address:</span>
                    <span class="info-value"><?= htmlspecialchars($incident['email']) ?></span>
                </div>
                <?php if ($incident['contact_number']): ?>
                <div class="info-item">
                    <span class="info-label">Contact Number:</span>
                    <span class="info-value"><?= htmlspecialchars($incident['contact_number']) ?></span>
                </div>
                <?php endif; ?>
                <?php if ($incident['gender']): ?>
                <div class="info-item">
                    <span class="info-label">Gender:</span>
                    <span class="info-value"><?= htmlspecialchars($incident['gender']) ?></span>
                </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Incident Details -->
        <div class="section">
            <div class="section-title">
                <span>⚠️</span> Incident Information
            </div>
            <div class="info-grid">
                <div class="info-item">
                    <span class="info-label">Date of Incident:</span>
                    <span class="info-value"><?= $incident['formatted_date'] ?></span>
                </div>
                <div class="info-item">
                    <span class="info-label">Time of Incident:</span>
                    <span class="info-value"><?= $incident['formatted_time'] ?? 'Not specified' ?></span>
                </div>
                <div class="info-item">
                    <span class="info-label">Location:</span>
                    <span class="info-value"><?= htmlspecialchars($incident['incident_location'] ?? 'Not specified') ?></span>
                </div>
                <div class="info-item">
                    <span class="info-label">Nature of Concern:</span>
                    <span class="info-value"><strong><?= htmlspecialchars($incident['incident_type']) ?></strong></span>
                </div>
            </div>
        </div>

        <!-- Narrative Report -->
        <div class="section">
            <div class="section-title">
                <span>📝</span> Narrative Report of Concern
            </div>
            <div class="narrative-box">
                <h4>Detailed Description:</h4>
                <div class="narrative-content"><?= nl2br(htmlspecialchars($incident['description'])) ?></div>
            </div>
        </div>

        <!-- Action Taken -->
        <div class="section">
            <div class="section-title">
                <span>✅</span> Action Taken
            </div>
            <div class="action-box">
                <h4>Immediate Response & Intervention:</h4>
                <div class="action-content"><?= nl2br(htmlspecialchars($incident['action_taken'] ?? 'No action recorded')) ?></div>
            </div>
        </div>

        <!-- Witnesses (if any) -->
        <?php if ($incident['witnesses']): ?>
        <div class="section">
            <div class="section-title">
                <span>👥</span> Witnesses
            </div>
            <div class="info-box">
                <h4>Witness Information:</h4>
                <p><?= nl2br(htmlspecialchars($incident['witnesses'])) ?></p>
            </div>
        </div>
        <?php endif; ?>

        <!-- Additional Remarks -->
        <?php if ($incident['remarks']): ?>
        <div class="section">
            <div class="section-title">
                <span>💬</span> Additional Remarks
            </div>
            <div class="info-box">
                <p><?= nl2br(htmlspecialchars($incident['remarks'])) ?></p>
            </div>
        </div>
        <?php endif; ?>

        <!-- Prepared By Section -->
        <div class="section">
            <div class="section-title">
                <span>👨‍⚕️</span> Report Prepared By
            </div>
            <div class="info-grid">
                <div class="info-item">
                    <span class="info-label">Counselor Name:</span>
                    <span class="info-value"><?= htmlspecialchars($incident['counselor_full_name']) ?></span>
                </div>
                <div class="info-item">
                    <span class="info-label">Position:</span>
                    <span class="info-value"><?= htmlspecialchars($incident['counselor_position'] ?? 'Guidance Counselor') ?></span>
                </div>
                <?php if ($incident['counselor_license']): ?>
                <div class="info-item">
                    <span class="info-label">License Number:</span>
                    <span class="info-value"><?= htmlspecialchars($incident['counselor_license']) ?></span>
                </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Signatures -->
        <div class="signatures-section">
            <div class="signatures-grid">
                <div class="signature-box">
                    <div class="signature-line">
                        <?= htmlspecialchars($incident['counselor_full_name']) ?>
                    </div>
                    <div class="signature-title">Signature Over Printed Name</div>
                    <div class="signature-subtitle">Guidance Counselor</div>
                </div>
                <div class="signature-box">
                    <div class="signature-line">
                        _________________________________
                    </div>
                    <div class="signature-title">Noted By</div>
                    <div class="signature-subtitle">Campus Director / Dean</div>
                </div>
            </div>
        </div>

        <!-- Conforme Section (if exists) -->
        <?php if ($incident['conforme_name']): ?>
        <div class="signatures-section">
            <h4 style="color: #800000; margin-bottom: 1rem;">CONFORME:</h4>
            <div class="info-grid">
                <div class="info-item">
                    <span class="info-label">Name:</span>
                    <span class="info-value"><?= htmlspecialchars($incident['conforme_name']) ?></span>
                </div>
                <div class="info-item">
                    <span class="info-label">Contact Number:</span>
                    <span class="info-value"><?= htmlspecialchars($incident['conforme_contact'] ?? 'N/A') ?></span>
                </div>
                <?php if ($incident['conforme_date']): ?>
                <div class="info-item">
                    <span class="info-label">Date:</span>
                    <span class="info-value"><?= date('F d, Y', strtotime($incident['conforme_date'])) ?></span>
                </div>
                <?php endif; ?>
            </div>
        </div>
        <?php endif; ?>

        <!-- Footer -->
        <div class="report-footer">
            <div class="confidential-notice">
                🔒 CONFIDENTIAL DOCUMENT
            </div>
            <p style="margin-top: 1rem;">
                This incident report is confidential and intended only for authorized personnel<br>
                of PamSU - Sto. Tomas Campus Guidance and Counseling Office.
            </p>
            <p style="margin-top: 0.5rem; font-size: 0.85rem;">
                Generated on: <?= date('F d, Y \a\t h:i A') ?> | SERENE System v1.0
            </p>
        </div>

    </div>

</body>
</html>