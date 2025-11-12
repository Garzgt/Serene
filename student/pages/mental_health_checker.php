<?php
/**
 * Mental Health Checker Page
 * SERENE System - PamSU
 */

require_once '../../config/db.php';

// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Check if user is student
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'student') {
    echo '<div class="alert alert-danger">Unauthorized access</div>';
    exit;
}

$user_id = $_SESSION['user_id'];

// Get student_id
try {
    $stmt = $conn->prepare("SELECT student_id FROM tbl_students WHERE user_id = ?");
    $stmt->execute([$user_id]);
    $student_data = $stmt->fetch();
    
    if (!$student_data) {
        echo '<div class="alert alert-danger m-4">Student record not found</div>';
        exit;
    }
    
    $student_id = $student_data['student_id'];

    // Get last assessment date
    $stmt = $conn->prepare("
        SELECT MAX(submitted_at) as last_assessment 
        FROM tbl_mental_health_assessments 
        WHERE student_id = ?
    ");
    $stmt->execute([$student_id]);
    $last_assessment = $stmt->fetch()['last_assessment'];

} catch (PDOException $e) {
    echo '<div class="alert alert-danger m-4">Database error</div>';
    exit;
}
?>

<!-- Mental Health Checker CSS -->
<link rel="stylesheet" href="style/mental_health_checker.css">

<!-- Mental Health Checker Content -->
<div class="mhc-container">
    
    <!-- Introduction Card -->
    <div class="mhc-intro-card">
        <div class="mhc-intro-content">
            <h4><i class="fas fa-brain"></i>Mental Health Self-Assessment</h4>
            <p>This assessment helps you understand your mental well-being using standardized questionnaires (PHQ-9 for depression and GAD-7 for anxiety). Remember, this is a screening tool, not a diagnosis.</p>
            <?php if ($last_assessment): ?>
            <div class="mhc-last-assessment">
                <i class="fas fa-info-circle"></i>
                Last assessment: <?= date('F j, Y', strtotime($last_assessment)) ?>
            </div>
            <?php endif; ?>
        </div>
        <div class="mhc-intro-actions">
            <button class="mhc-btn mhc-btn-primary" id="startAssessmentBtn">
                <i class="fas fa-clipboard-check me-2"></i>Start Assessment
            </button>
            <button class="mhc-btn mhc-btn-secondary" id="viewHistoryBtn">
                <i class="fas fa-history me-2"></i>View History
            </button>
        </div>
    </div>

    <!-- Assessment Selection -->
    <div class="mhc-selection-card" id="assessmentSelection" style="display: none;">
        <h5>Select Assessment Type</h5>
        <p class="mhc-text-muted">Choose which assessment you'd like to take</p>
        
        <div class="row g-3 mt-2">
            <div class="col-md-6">
                <div class="mhc-assessment-option" data-type="PHQ-9">
                    <div class="mhc-option-icon mhc-icon-primary">
                        <i class="fas fa-cloud-rain"></i>
                    </div>
                    <h6>PHQ-9</h6>
                    <p>Depression Screening</p>
                    <span class="mhc-option-duration"><i class="far fa-clock"></i> 9 questions • 3-5 mins</span>
                </div>
            </div>
            <div class="col-md-6">
                <div class="mhc-assessment-option" data-type="GAD-7">
                    <div class="mhc-option-icon mhc-icon-info">
                        <i class="fas fa-brain"></i>
                    </div>
                    <h6>GAD-7</h6>
                    <p>Anxiety Screening</p>
                    <span class="mhc-option-duration"><i class="far fa-clock"></i> 7 questions • 2-3 mins</span>
                </div>
            </div>
        </div>
    </div>

    <!-- PHQ-9 Assessment Form -->
    <div class="mhc-assessment-form" id="phq9Form" style="display: none;">
        <div class="mhc-form-header">
            <h5>PHQ-9: Patient Health Questionnaire</h5>
            <p>Over the last 2 weeks, how often have you been bothered by any of the following problems?</p>
        </div>

        <form id="phq9Questions">
            <div class="mhc-questions">
                <div class="mhc-question">
                    <label>1. Little interest or pleasure in doing things</label>
                    <div class="mhc-radio-group">
                        <label class="mhc-radio-option"><input type="radio" name="q1" value="0" required> Not at all</label>
                        <label class="mhc-radio-option"><input type="radio" name="q1" value="1"> Several days</label>
                        <label class="mhc-radio-option"><input type="radio" name="q1" value="2"> More than half the days</label>
                        <label class="mhc-radio-option"><input type="radio" name="q1" value="3"> Nearly every day</label>
                    </div>
                </div>

                <div class="mhc-question">
                    <label>2. Feeling down, depressed, or hopeless</label>
                    <div class="mhc-radio-group">
                        <label class="mhc-radio-option"><input type="radio" name="q2" value="0" required> Not at all</label>
                        <label class="mhc-radio-option"><input type="radio" name="q2" value="1"> Several days</label>
                        <label class="mhc-radio-option"><input type="radio" name="q2" value="2"> More than half the days</label>
                        <label class="mhc-radio-option"><input type="radio" name="q2" value="3"> Nearly every day</label>
                    </div>
                </div>

                <div class="mhc-question">
                    <label>3. Trouble falling or staying asleep, or sleeping too much</label>
                    <div class="mhc-radio-group">
                        <label class="mhc-radio-option"><input type="radio" name="q3" value="0" required> Not at all</label>
                        <label class="mhc-radio-option"><input type="radio" name="q3" value="1"> Several days</label>
                        <label class="mhc-radio-option"><input type="radio" name="q3" value="2"> More than half the days</label>
                        <label class="mhc-radio-option"><input type="radio" name="q3" value="3"> Nearly every day</label>
                    </div>
                </div>

                <div class="mhc-question">
                    <label>4. Feeling tired or having little energy</label>
                    <div class="mhc-radio-group">
                        <label class="mhc-radio-option"><input type="radio" name="q4" value="0" required> Not at all</label>
                        <label class="mhc-radio-option"><input type="radio" name="q4" value="1"> Several days</label>
                        <label class="mhc-radio-option"><input type="radio" name="q4" value="2"> More than half the days</label>
                        <label class="mhc-radio-option"><input type="radio" name="q4" value="3"> Nearly every day</label>
                    </div>
                </div>

                <div class="mhc-question">
                    <label>5. Poor appetite or overeating</label>
                    <div class="mhc-radio-group">
                        <label class="mhc-radio-option"><input type="radio" name="q5" value="0" required> Not at all</label>
                        <label class="mhc-radio-option"><input type="radio" name="q5" value="1"> Several days</label>
                        <label class="mhc-radio-option"><input type="radio" name="q5" value="2"> More than half the days</label>
                        <label class="mhc-radio-option"><input type="radio" name="q5" value="3"> Nearly every day</label>
                    </div>
                </div>

                <div class="mhc-question">
                    <label>6. Feeling bad about yourself - or that you are a failure or have let yourself or your family down</label>
                    <div class="mhc-radio-group">
                        <label class="mhc-radio-option"><input type="radio" name="q6" value="0" required> Not at all</label>
                        <label class="mhc-radio-option"><input type="radio" name="q6" value="1"> Several days</label>
                        <label class="mhc-radio-option"><input type="radio" name="q6" value="2"> More than half the days</label>
                        <label class="mhc-radio-option"><input type="radio" name="q6" value="3"> Nearly every day</label>
                    </div>
                </div>

                <div class="mhc-question">
                    <label>7. Trouble concentrating on things, such as reading the newspaper or watching television</label>
                    <div class="mhc-radio-group">
                        <label class="mhc-radio-option"><input type="radio" name="q7" value="0" required> Not at all</label>
                        <label class="mhc-radio-option"><input type="radio" name="q7" value="1"> Several days</label>
                        <label class="mhc-radio-option"><input type="radio" name="q7" value="2"> More than half the days</label>
                        <label class="mhc-radio-option"><input type="radio" name="q7" value="3"> Nearly every day</label>
                    </div>
                </div>

                <div class="mhc-question">
                    <label>8. Moving or speaking so slowly that other people could have noticed? Or the opposite - being so fidgety or restless that you have been moving around a lot more than usual</label>
                    <div class="mhc-radio-group">
                        <label class="mhc-radio-option"><input type="radio" name="q8" value="0" required> Not at all</label>
                        <label class="mhc-radio-option"><input type="radio" name="q8" value="1"> Several days</label>
                        <label class="mhc-radio-option"><input type="radio" name="q8" value="2"> More than half the days</label>
                        <label class="mhc-radio-option"><input type="radio" name="q8" value="3"> Nearly every day</label>
                    </div>
                </div>

                <div class="mhc-question">
                    <label>9. Thoughts that you would be better off dead or of hurting yourself in some way</label>
                    <div class="mhc-radio-group">
                        <label class="mhc-radio-option"><input type="radio" name="q9" value="0" required> Not at all</label>
                        <label class="mhc-radio-option"><input type="radio" name="q9" value="1"> Several days</label>
                        <label class="mhc-radio-option"><input type="radio" name="q9" value="2"> More than half the days</label>
                        <label class="mhc-radio-option"><input type="radio" name="q9" value="3"> Nearly every day</label>
                    </div>
                </div>
            </div>

            <div class="mhc-form-actions">
                <button type="button" class="mhc-btn mhc-btn-secondary" id="cancelPhq9">Cancel</button>
                <button type="submit" class="mhc-btn mhc-btn-primary">Calculate Score</button>
            </div>
        </form>
    </div>

    <!-- GAD-7 Assessment Form -->
    <div class="mhc-assessment-form" id="gad7Form" style="display: none;">
        <div class="mhc-form-header">
            <h5>GAD-7: Generalized Anxiety Disorder Scale</h5>
            <p>Over the last 2 weeks, how often have you been bothered by any of the following problems?</p>
        </div>

        <form id="gad7Questions">
            <div class="mhc-questions">
                <div class="mhc-question">
                    <label>1. Feeling nervous, anxious or on edge</label>
                    <div class="mhc-radio-group">
                        <label class="mhc-radio-option"><input type="radio" name="g1" value="0" required> Not at all</label>
                        <label class="mhc-radio-option"><input type="radio" name="g1" value="1"> Several days</label>
                        <label class="mhc-radio-option"><input type="radio" name="g1" value="2"> More than half the days</label>
                        <label class="mhc-radio-option"><input type="radio" name="g1" value="3"> Nearly every day</label>
                    </div>
                </div>

                <div class="mhc-question">
                    <label>2. Not being able to stop or control worrying</label>
                    <div class="mhc-radio-group">
                        <label class="mhc-radio-option"><input type="radio" name="g2" value="0" required> Not at all</label>
                        <label class="mhc-radio-option"><input type="radio" name="g2" value="1"> Several days</label>
                        <label class="mhc-radio-option"><input type="radio" name="g2" value="2"> More than half the days</label>
                        <label class="mhc-radio-option"><input type="radio" name="g2" value="3"> Nearly every day</label>
                    </div>
                </div>

                <div class="mhc-question">
                    <label>3. Worrying too much about different things</label>
                    <div class="mhc-radio-group">
                        <label class="mhc-radio-option"><input type="radio" name="g3" value="0" required> Not at all</label>
                        <label class="mhc-radio-option"><input type="radio" name="g3" value="1"> Several days</label>
                        <label class="mhc-radio-option"><input type="radio" name="g3" value="2"> More than half the days</label>
                        <label class="mhc-radio-option"><input type="radio" name="g3" value="3"> Nearly every day</label>
                    </div>
                </div>

                <div class="mhc-question">
                    <label>4. Trouble relaxing</label>
                    <div class="mhc-radio-group">
                        <label class="mhc-radio-option"><input type="radio" name="g4" value="0" required> Not at all</label>
                        <label class="mhc-radio-option"><input type="radio" name="g4" value="1"> Several days</label>
                        <label class="mhc-radio-option"><input type="radio" name="g4" value="2"> More than half the days</label>
                        <label class="mhc-radio-option"><input type="radio" name="g4" value="3"> Nearly every day</label>
                    </div>
                </div>

                <div class="mhc-question">
                    <label>5. Being so restless that it is hard to sit still</label>
                    <div class="mhc-radio-group">
                        <label class="mhc-radio-option"><input type="radio" name="g5" value="0" required> Not at all</label>
                        <label class="mhc-radio-option"><input type="radio" name="g5" value="1"> Several days</label>
                        <label class="mhc-radio-option"><input type="radio" name="g5" value="2"> More than half the days</label>
                        <label class="mhc-radio-option"><input type="radio" name="g5" value="3"> Nearly every day</label>
                    </div>
                </div>

                <div class="mhc-question">
                    <label>6. Becoming easily annoyed or irritable</label>
                    <div class="mhc-radio-group">
                        <label class="mhc-radio-option"><input type="radio" name="g6" value="0" required> Not at all</label>
                        <label class="mhc-radio-option"><input type="radio" name="g6" value="1"> Several days</label>
                        <label class="mhc-radio-option"><input type="radio" name="g6" value="2"> More than half the days</label>
                        <label class="mhc-radio-option"><input type="radio" name="g6" value="3"> Nearly every day</label>
                    </div>
                </div>

                <div class="mhc-question">
                    <label>7. Feeling afraid as if something awful might happen</label>
                    <div class="mhc-radio-group">
                        <label class="mhc-radio-option"><input type="radio" name="g7" value="0" required> Not at all</label>
                        <label class="mhc-radio-option"><input type="radio" name="g7" value="1"> Several days</label>
                        <label class="mhc-radio-option"><input type="radio" name="g7" value="2"> More than half the days</label>
                        <label class="mhc-radio-option"><input type="radio" name="g7" value="3"> Nearly every day</label>
                    </div>
                </div>
            </div>

            <div class="mhc-form-actions">
                <button type="button" class="mhc-btn mhc-btn-secondary" id="cancelGad7">Cancel</button>
                <button type="submit" class="mhc-btn mhc-btn-primary">Calculate Score</button>
            </div>
        </form>
    </div>

    <!-- Results Section -->
    <div class="mhc-results-card" id="resultsSection" style="display: none;">
        <div class="mhc-results-header">
            <h5><i class="fas fa-poll me-2"></i>Assessment Results</h5>
        </div>
        <div class="mhc-results-content">
            <div class="mhc-score-display">
                <div class="mhc-score-circle" id="scoreCircle">
                    <span class="mhc-score-number" id="scoreNumber">0</span>
                    <span class="mhc-score-label">Total Score</span>
                </div>
                <div class="mhc-score-details">
                    <h6 id="assessmentTypeLabel">Assessment Type</h6>
                    <div class="mhc-severity-badge" id="severityBadge">
                        <span>Calculating...</span>
                    </div>
                    <p class="mhc-score-interpretation" id="scoreInterpretation"></p>
                </div>
            </div>

            <div class="mhc-action-options">
                <h6>What would you like to do?</h6>
                <div class="row g-3">
                    <div class="col-md-6">
                        <button class="mhc-btn mhc-btn-outline-primary w-100" id="savePrivateBtn">
                            <i class="fas fa-lock me-2"></i>Save Privately
                        </button>
                    </div>
                    <div class="col-md-6">
                        <button class="mhc-btn mhc-btn-primary w-100" id="sendCounselorBtn">
                            <i class="fas fa-paper-plane me-2"></i>Send to Counselor
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- History Section -->
    <div class="mhc-history-card" id="historySection" style="display: none;">
        <div class="mhc-history-header">
            <h5><i class="fas fa-history me-2"></i>Assessment History</h5>
            <button class="mhc-btn mhc-btn-sm mhc-btn-secondary" id="backFromHistory">
                <i class="fas fa-arrow-left me-2"></i>Back
            </button>
        </div>
        <div class="mhc-history-content" id="historyContent">
            <div class="text-center py-4">
                <div class="spinner-border mhc-spinner-maroon" role="status"></div>
                <p class="mt-2">Loading history...</p>
            </div>
        </div>
    </div>

</div>

<!-- Mental Health Checker JavaScript -->
<script src="script/mental_health_checker.js"></script>