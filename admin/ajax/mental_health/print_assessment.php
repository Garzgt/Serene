<?php
/**
 * Print Mental Health Assessment
 * SERENE System - Admin
 * Full printable page with all database data
 */

session_start();

// Check authentication
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    die('Unauthorized access');
}

require_once '../../../config/db.php';

if (!isset($_GET['assessment_id'])) {
    die('Assessment ID required');
}

$assessment_id = $_GET['assessment_id'];

try {
    // Get full assessment details from database
        // Get full assessment details from database
    $sql = "SELECT 
                mha.*,
                CONCAT(u.first_name, ' ', COALESCE(u.middle_name, ''), ' ', u.last_name) as student_name,
                s.student_number,
                s.course,
                s.year_level,
                s.section,
                s.gender,
                s.date_of_birth,
                u.contact_number,
                u.email as student_email,
                CONCAT(uc.first_name, ' ', COALESCE(uc.middle_name, ''), ' ', uc.last_name) as counselor_name,
                c.position as counselor_position,
                c.specialization as counselor_specialization,
                c.office_location,
                DATE_FORMAT(mha.submitted_at, '%M %d, %Y') as submitted_date,
                DATE_FORMAT(mha.submitted_at, '%h:%i %p') as submitted_time,
                DATE_FORMAT(mha.reviewed_at, '%M %d, %Y at %h:%i %p') as reviewed_at_formatted
            FROM tbl_mental_health_assessments mha
            JOIN tbl_students s ON mha.student_id = s.student_id
            JOIN tbl_users u ON s.user_id = u.user_id
            LEFT JOIN tbl_counselors c ON mha.reviewed_by_counselor = c.counselor_id
            LEFT JOIN tbl_users uc ON c.user_id = uc.user_id
            WHERE mha.assessment_id = ?";

    $stmt = $conn->prepare($sql);
    $stmt->execute([$assessment_id]);
    $assessment = $stmt->fetch();

    if (!$assessment) {
        die('Assessment not found');
    }

} catch (PDOException $e) {
    die('Database error: ' . $e->getMessage());
}

// PHQ-9 Questions
$phq9_questions = [
    1 => "Little interest or pleasure in doing things",
    2 => "Feeling down, depressed, or hopeless",
    3 => "Trouble falling or staying asleep, or sleeping too much",
    4 => "Feeling tired or having little energy",
    5 => "Poor appetite or overeating",
    6 => "Feeling bad about yourself - or that you are a failure or have let yourself or your family down",
    7 => "Trouble concentrating on things, such as reading the newspaper or watching television",
    8 => "Moving or speaking so slowly that other people could have noticed. Or the opposite - being so fidgety or restless that you have been moving around a lot more than usual",
    9 => "Thoughts that you would be better off dead, or of hurting yourself in some way"
];

// GAD-7 Questions
$gad7_questions = [
    1 => "Feeling nervous, anxious, or on edge",
    2 => "Not being able to stop or control worrying",
    3 => "Worrying too much about different things",
    4 => "Trouble relaxing",
    5 => "Being so restless that it is hard to sit still",
    6 => "Becoming easily annoyed or irritable",
    7 => "Feeling afraid, as if something awful might happen"
];

$questions = $assessment['assessment_type'] === 'PHQ-9' ? $phq9_questions : $gad7_questions;
$max_score = $assessment['assessment_type'] === 'PHQ-9' ? 27 : 21;
$response_labels = ['Not at all', 'Several days', 'More than half the days', 'Nearly every day'];

// Severity color coding
$severity_colors = [
    'Minimal' => '#d1e7dd',
    'Mild' => '#cfe2ff',
    'Moderate' => '#fff3cd',
    'Moderately Severe' => '#ffd6a5',
    'Severe' => '#f8d7da'
];
$severity_text_colors = [
    'Minimal' => '#0a3622',
    'Mild' => '#084298',
    'Moderate' => '#997404',
    'Moderately Severe' => '#7a4f01',
    'Severe' => '#842029'
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mental Health Assessment Report - <?= htmlspecialchars($assessment['student_name']) ?></title>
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
        }

        .print-container {
            max-width: 210mm;
            margin: 0 auto;
            padding: 20mm;
            background: white;
        }

        /* Header */
        .report-header {
            text-align: center;
            border-bottom: 3px solid #800000;
            padding-bottom: 1.5rem;
            margin-bottom: 2rem;
        }

        .report-header h1 {
            color: #800000;
            font-size: 1.8rem;
            margin-bottom: 0.5rem;
        }

        .report-header h2 {
            color: #495057;
            font-size: 1.2rem;
            font-weight: 500;
            margin-bottom: 0.3rem;
        }

        .report-header p {
            color: #6c757d;
            font-size: 0.95rem;
        }

        /* Assessment Type Banner */
        .assessment-banner {
            background: linear-gradient(135deg, #800000 0%, #a52a2a 100%);
            color: white;
            padding: 1.5rem;
            border-radius: 8px;
            margin-bottom: 2rem;
            text-align: center;
        }

        .assessment-banner h3 {
            font-size: 1.5rem;
            margin-bottom: 0.5rem;
        }

        .assessment-banner p {
            font-size: 1rem;
            opacity: 0.95;
        }

        /* Section */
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
            border-left: 4px solid #800000;
            margin-bottom: 1rem;
        }

        /* Info Grid */
        .info-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 1rem;
            margin-bottom: 1.5rem;
        }

        .info-item {
            display: flex;
            padding: 0.75rem;
            background: #f8f9fa;
            border-radius: 6px;
        }

        .info-label {
            font-weight: 600;
            color: #495057;
            min-width: 140px;
        }

        .info-value {
            color: #6c757d;
        }

        /* Score Box */
        .score-box {
            background: #800000;
            color: white;
            padding: 2rem;
            border-radius: 12px;
            text-align: center;
            margin: 2rem 0;
        }

        .score-box h2 {
            font-size: 3rem;
            margin-bottom: 0.5rem;
        }

        .score-box p {
            font-size: 1.3rem;
            opacity: 0.95;
        }

        /* Severity Badge */
        .severity-badge {
            display: inline-block;
            padding: 0.5rem 1.5rem;
            border-radius: 25px;
            font-weight: 600;
            font-size: 1rem;
            margin-top: 1rem;
        }

        /* Question Table */
        .questions-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 1rem;
        }

        .questions-table th {
            background: #f8f9fa;
            color: #2c3e50;
            padding: 0.75rem;
            text-align: left;
            border-bottom: 2px solid #dee2e6;
            font-weight: 600;
        }

        .questions-table td {
            padding: 0.75rem;
            border-bottom: 1px solid #dee2e6;
        }

        .questions-table tr:hover {
            background: #f8f9fa;
        }

        .question-number {
            font-weight: 700;
            color: #800000;
            width: 40px;
        }

        .question-text {
            color: #2c3e50;
        }

        .response-score {
            text-align: center;
            font-weight: 700;
            color: #800000;
            font-size: 1.1rem;
            width: 100px;
        }

        .response-text {
            color: #6c757d;
            font-style: italic;
            width: 180px;
        }

        /* Interpretation Box */
        .interpretation-box {
            background: #fff3cd;
            border-left: 4px solid #ffc107;
            padding: 1.5rem;
            margin: 2rem 0;
            border-radius: 6px;
        }

        .interpretation-box h4 {
            color: #997404;
            margin-bottom: 0.75rem;
        }

        .interpretation-box p {
            color: #664d03;
            line-height: 1.8;
        }

        /* Counselor Notes */
        .counselor-notes {
            background: #e7f3ff;
            border-left: 4px solid #0dcaf0;
            padding: 1.5rem;
            border-radius: 6px;
            margin-top: 1.5rem;
        }

        .counselor-notes h4 {
            color: #055160;
            margin-bottom: 0.75rem;
        }

        .counselor-notes p {
            color: #084298;
            line-height: 1.8;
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

        .signatures {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 3rem;
            margin-top: 3rem;
        }

        .signature-box {
            text-align: center;
        }

        .signature-line {
            border-top: 2px solid #2c3e50;
            margin-top: 3rem;
            padding-top: 0.5rem;
            font-weight: 600;
            color: #2c3e50;
        }

        .signature-title {
            color: #6c757d;
            font-size: 0.9rem;
            margin-top: 0.25rem;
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

            .score-box,
            .assessment-banner {
                -webkit-print-color-adjust: exact;
                print-color-adjust: exact;
            }

            .severity-badge {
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

    <button class="print-button no-print" onclick="window.print()">🖨️ Print Report</button>

    <div class="print-container">

        <!-- Header -->
        <div class="report-header">
            <h1>Pamantasan ng Lungsod ng Maynila - Sto. Tomas Campus</h1>
            <h2>Office of Student Affairs - Guidance and Counseling</h2>
            <p>SERENE: Mental Health Monitoring System</p>
        </div>

        <!-- Assessment Type Banner -->
        <div class="assessment-banner">
            <h3><?= htmlspecialchars($assessment['assessment_type']) ?> Assessment</h3>
            <p><?= $assessment['assessment_type'] === 'PHQ-9' ? 'Patient Health Questionnaire - Depression Screening' : 'Generalized Anxiety Disorder Assessment' ?></p>
        </div>

        <!-- Student Information -->
        <div class="section">
            <div class="section-title">📋 Student Information</div>
            <div class="info-grid">
                <div class="info-item">
                    <span class="info-label">Full Name:</span>
                    <span class="info-value"><?= htmlspecialchars($assessment['student_name']) ?></span>
                </div>
                <div class="info-item">
                    <span class="info-label">Student Number:</span>
                    <span class="info-value"><?= htmlspecialchars($assessment['student_number']) ?></span>
                </div>
                <div class="info-item">
                    <span class="info-label">Course & Section:</span>
                    <span class="info-value"><?= htmlspecialchars($assessment['course']) ?> <?= htmlspecialchars($assessment['year_level']) ?>-<?= htmlspecialchars($assessment['section']) ?></span>
                </div>
                <div class="info-item">
                    <span class="info-label">Email:</span>
                    <span class="info-value"><?= htmlspecialchars($assessment['student_email']) ?></span>
                </div>
                <?php if ($assessment['gender']): ?>
                <div class="info-item">
                    <span class="info-label">Gender:</span>
                    <span class="info-value"><?= htmlspecialchars($assessment['gender']) ?></span>
                </div>
                <?php endif; ?>
                <?php if ($assessment['contact_number']): ?>
                <div class="info-item">
                    <span class="info-label">Contact Number:</span>
                    <span class="info-value"><?= htmlspecialchars($assessment['contact_number']) ?></span>
                </div>
                <?php endif; ?>
                <div class="info-item">
                    <span class="info-label">Date Submitted:</span>
                    <span class="info-value"><?= $assessment['submitted_date'] ?> at <?= $assessment['submitted_time'] ?></span>
                </div>
                <div class="info-item">
                    <span class="info-label">Assessment ID:</span>
                    <span class="info-value">#<?= htmlspecialchars($assessment['assessment_id']) ?></span>
                </div>
            </div>
        </div>

        <!-- Score Summary -->
        <div class="score-box">
            <h2><?= $assessment['total_score'] ?> / <?= $max_score ?></h2>
            <p>Total Score</p>
            <div class="severity-badge" style="background: <?= $severity_colors[$assessment['severity_level']] ?>; color: <?= $severity_text_colors[$assessment['severity_level']] ?>;">
                <?= htmlspecialchars($assessment['severity_level']) ?>
            </div>
        </div>

        <!-- Questionnaire Responses -->
        <div class="section">
            <div class="section-title">📝 Questionnaire Responses</div>
            <table class="questions-table">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Question</th>
                        <th>Response</th>
                        <th>Score</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($questions as $num => $question): ?>
                    <tr>
                        <td class="question-number"><?= $num ?></td>
                        <td class="question-text"><?= htmlspecialchars($question) ?></td>
                        <td class="response-text"><?= $response_labels[$assessment['q' . $num]] ?></td>
                        <td class="response-score"><?= $assessment['q' . $num] ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <!-- Interpretation -->
        <div class="interpretation-box">
            <h4>📊 Score Interpretation</h4>
            <p>
                <?php
                if ($assessment['assessment_type'] === 'PHQ-9') {
                    echo "PHQ-9 Score Ranges:<br>";
                    echo "• 0-4: Minimal depression<br>";
                    echo "• 5-9: Mild depression<br>";
                    echo "• 10-14: Moderate depression<br>";
                    echo "• 15-19: Moderately severe depression<br>";
                    echo "• 20-27: Severe depression<br><br>";
                    echo "This student scored <strong>{$assessment['total_score']}</strong>, indicating <strong>{$assessment['severity_level']}</strong> depression symptoms.";
                } else {
                    echo "GAD-7 Score Ranges:<br>";
                    echo "• 0-4: Minimal anxiety<br>";
                    echo "• 5-9: Mild anxiety<br>";
                    echo "• 10-14: Moderate anxiety<br>";
                    echo "• 15-21: Severe anxiety<br><br>";
                    echo "This student scored <strong>{$assessment['total_score']}</strong>, indicating <strong>{$assessment['severity_level']}</strong> anxiety symptoms.";
                }
                ?>
            </p>
        </div>

        <!-- Counselor Information -->
        <?php if ($assessment['counselor_name']): ?>
        <div class="section">
            <div class="section-title">👨‍⚕️ Assigned Counselor</div>
            <div class="info-grid">
                <div class="info-item">
                    <span class="info-label">Counselor Name:</span>
                    <span class="info-value"><?= htmlspecialchars($assessment['counselor_name']) ?></span>
                </div>
                <div class="info-item">
                    <span class="info-label">Position:</span>
                    <span class="info-value"><?= htmlspecialchars($assessment['counselor_position'] ?? 'Guidance Counselor') ?></span>
                </div>
                <?php if ($assessment['counselor_specialization']): ?>
                <div class="info-item">
                    <span class="info-label">Specialization:</span>
                    <span class="info-value"><?= htmlspecialchars($assessment['counselor_specialization']) ?></span>
                </div>
                <?php endif; ?>
                <?php if ($assessment['office_location']): ?>
                <div class="info-item">
                    <span class="info-label">Office Location:</span>
                    <span class="info-value"><?= htmlspecialchars($assessment['office_location']) ?></span>
                </div>
                <?php endif; ?>
            </div>
        </div>
        <?php endif; ?>

        <!-- Counselor Remarks -->
        <?php if ($assessment['counselor_remarks']): ?>
        <div class="counselor-notes">
            <h4>💬 Counselor's Remarks</h4>
            <p><?= nl2br(htmlspecialchars($assessment['counselor_remarks'])) ?></p>
            <?php if ($assessment['reviewed_at_formatted']): ?>
            <p style="margin-top: 1rem; font-size: 0.9rem;"><em>Reviewed on: <?= $assessment['reviewed_at_formatted'] ?></em></p>
            <?php endif; ?>
        </div>
        <?php endif; ?>

        <!-- Signatures -->
        <div class="signatures">
            <div class="signature-box">
                <div class="signature-line">
                    <?= htmlspecialchars($assessment['counselor_name'] ?? '_____________________________') ?>
                </div>
                <div class="signature-title">Guidance Counselor</div>
            </div>
            <div class="signature-box">
                <div class="signature-line">
                    _____________________________
                </div>
                <div class="signature-title">Campus Director</div>
            </div>
        </div>

        <!-- Footer -->
        <div class="report-footer">
            <p><strong>CONFIDENTIAL DOCUMENT</strong></p>
            <p>This mental health assessment report is confidential and intended only for authorized personnel of PamSU - Sto. Tomas Campus Guidance Office.</p>
            <p>Generated on: <?= date('F d, Y \a\t h:i A') ?> | SERENE System v1.0</p>
        </div>

    </div>

    <script>
        // Auto-print on load (optional)
        // window.onload = function() { window.print(); };
    </script>

</body>
</html>