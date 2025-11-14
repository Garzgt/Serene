/**
 * MENTAL HEALTH CHECKER - JavaScript
 */

$(document).ready(function () {
    let currentAssessmentType = null;
    let assessmentData = {};

    // Start Assessment Button
    $('#startAssessmentBtn').on('click', function () {
        $('.mhc-intro-card').slideUp();
        $('#assessmentSelection').slideDown();
    });

    // View History Button
    $('#viewHistoryBtn').on('click', function () {
        loadAssessmentHistory();
        $('.mhc-intro-card').slideUp();
        $('#historySection').slideDown();
    });

    // Back from History
    $('#backFromHistory').on('click', function () {
        $('#historySection').slideUp();
        $('.mhc-intro-card').slideDown();
    });

    // Select Assessment Type
    $('.mhc-assessment-option').on('click', function () {
        currentAssessmentType = $(this).data('type');
        $('#assessmentSelection').slideUp();

        if (currentAssessmentType === 'PHQ-9') {
            $('#phq9Form').slideDown();
        } else {
            $('#gad7Form').slideDown();
        }
    });

    // Cancel PHQ-9
    $('#cancelPhq9').on('click', function () {
        $('#phq9Form').slideUp();
        $('.mhc-intro-card').slideDown();
        $('#phq9Questions')[0].reset();
    });

    // Cancel GAD-7
    $('#cancelGad7').on('click', function () {
        $('#gad7Form').slideUp();
        $('.mhc-intro-card').slideDown();
        $('#gad7Questions')[0].reset();
    });

    // Submit PHQ-9 Form
    $('#phq9Questions').on('submit', function (e) {
        e.preventDefault();

        let totalScore = 0;
        for (let i = 1; i <= 9; i++) {
            totalScore += parseInt($(`input[name="q${i}"]:checked`).val());
        }

        assessmentData = {
            type: 'PHQ-9',
            score: totalScore,
            q1: $('input[name="q1"]:checked').val(),
            q2: $('input[name="q2"]:checked').val(),
            q3: $('input[name="q3"]:checked').val(),
            q4: $('input[name="q4"]:checked').val(),
            q5: $('input[name="q5"]:checked').val(),
            q6: $('input[name="q6"]:checked').val(),
            q7: $('input[name="q7"]:checked').val(),
            q8: $('input[name="q8"]:checked').val(),
            q9: $('input[name="q9"]:checked').val()
        };

        showResults('PHQ-9', totalScore);
        $('#phq9Form').slideUp();
    });

    // Submit GAD-7 Form
    $('#gad7Questions').on('submit', function (e) {
        e.preventDefault();

        let totalScore = 0;
        for (let i = 1; i <= 7; i++) {
            totalScore += parseInt($(`input[name="g${i}"]:checked`).val());
        }

        assessmentData = {
            type: 'GAD-7',
            score: totalScore,
            q1: $('input[name="g1"]:checked').val(),
            q2: $('input[name="g2"]:checked').val(),
            q3: $('input[name="g3"]:checked').val(),
            q4: $('input[name="g4"]:checked').val(),
            q5: $('input[name="g5"]:checked').val(),
            q6: $('input[name="g6"]:checked').val(),
            q7: $('input[name="g7"]:checked').val()
        };

        showResults('GAD-7', totalScore);
        $('#gad7Form').slideUp();
    });

    // Show Results
    function showResults(type, score) {
        $('#scoreNumber').text(score);
        $('#assessmentTypeLabel').text(type + ' Assessment');

        let severity, interpretation;

        if (type === 'PHQ-9') {
            if (score <= 4) {
                severity = 'Minimal';
                interpretation = 'Your responses suggest minimal depression. Continue practicing self-care and maintaining healthy habits.';
            } else if (score <= 9) {
                severity = 'Mild';
                interpretation = 'Your responses suggest mild depression. Consider talking to someone you trust or trying stress-reduction techniques.';
            } else if (score <= 14) {
                severity = 'Moderate';
                interpretation = 'Your responses suggest moderate depression. We recommend consulting with a counselor for support.';
            } else if (score <= 19) {
                severity = 'Moderately Severe';
                interpretation = 'Your responses suggest moderately severe depression. Please consider scheduling an appointment with a counselor.';
            } else {
                severity = 'Severe';
                interpretation = 'Your responses suggest severe depression. We strongly recommend seeking immediate support from a mental health professional.';
            }
        } else { // GAD-7
            if (score <= 4) {
                severity = 'Minimal';
                interpretation = 'Your responses suggest minimal anxiety. Keep up your good coping strategies!';
            } else if (score <= 9) {
                severity = 'Mild';
                interpretation = 'Your responses suggest mild anxiety. Consider relaxation techniques like deep breathing or meditation.';
            } else if (score <= 14) {
                severity = 'Moderate';
                interpretation = 'Your responses suggest moderate anxiety. Speaking with a counselor could be helpful.';
            } else {
                severity = 'Severe';
                interpretation = 'Your responses suggest severe anxiety. Please consider reaching out to a counselor for support.';
            }
        }

        assessmentData.severity = severity;

        const severityClass = 'mhc-severity-' + severity.toLowerCase().replace(' ', '-');
        $('#severityBadge').html(`<span class="${severityClass}">${severity}</span>`);
        $('#scoreInterpretation').text(interpretation);

        $('#resultsSection').slideDown();
    }

    // Save Privately
    $('#savePrivateBtn').on('click', function () {
        saveAssessment(false);
    });

    // Submit a Concern (redirects to submit concern page)
    $('#submitConcernBtn').on('click', function () {
        Swal.fire({
            title: 'Submit a Concern?',
            text: 'You will be redirected to the Submit Concern page to share your thoughts with a counselor.',
            icon: 'question',
            showCancelButton: true,
            confirmButtonColor: '#800000',
            cancelButtonColor: '#6c757d',
            confirmButtonText: 'Yes, continue',
            cancelButtonText: 'Cancel'
        }).then((result) => {
            if (result.isConfirmed) {
                // Save assessment privately first, then redirect
                saveAssessmentBeforeRedirect();
            }
        });
    });

  // Save assessment before redirecting to submit concern
function saveAssessmentBeforeRedirect() {
    $.ajax({
        url: 'ajax/mental_health/save_assessment.php',
        method: 'POST',
        data: {
            ...assessmentData,
            send_to_counselor: 0 // Save privately
        },
        dataType: 'json',
        success: function(response) {
            if (response.success) {
                // Trigger click on the Submit Concern menu item
                $('.menu-item[data-page="submit-concern"]').trigger('click');
            } else {
                Swal.fire({
                    icon: 'error',
                    title: 'Error',
                    text: response.message || 'Failed to save assessment',
                    confirmButtonColor: '#800000'
                });
            }
        },
        error: function() {
            Swal.fire({
                icon: 'error',
                title: 'Error',
                text: 'Failed to save assessment. Please try again.',
                confirmButtonColor: '#800000'
            });
        }
    });
}

    // Save Assessment
    function saveAssessment(sendToCounselor) {
        const btn = sendToCounselor ? $('#sendCounselorBtn') : $('#savePrivateBtn');
        const originalText = btn.html();
        btn.html('<span class="spinner-border spinner-border-sm me-2"></span>Saving...').prop('disabled', true);

        $.ajax({
            url: 'ajax/mental_health/save_assessment.php',
            method: 'POST',
            data: {
                ...assessmentData,
                send_to_counselor: sendToCounselor ? 1 : 0
            },
            dataType: 'json',
            success: function (response) {
                if (response.success) {
                    Swal.fire({
                        icon: 'success',
                        title: 'Assessment Saved!',
                        text: sendToCounselor ?
                            'Your assessment has been sent to the counselor.' :
                            'Your assessment has been saved privately.',
                        confirmButtonColor: '#800000'
                    }).then(() => {
                        // Reset everything
                        $('#resultsSection').slideUp();
                        $('.mhc-intro-card').slideDown();
                        $('#phq9Questions')[0].reset();
                        $('#gad7Questions')[0].reset();
                    });
                } else {
                    Swal.fire({
                        icon: 'error',
                        title: 'Error',
                        text: response.message || 'Failed to save assessment',
                        confirmButtonColor: '#800000'
                    });
                }
            },
            error: function () {
                Swal.fire({
                    icon: 'error',
                    title: 'Error',
                    text: 'Failed to save assessment. Please try again.',
                    confirmButtonColor: '#800000'
                });
            },
            complete: function () {
                btn.html(originalText).prop('disabled', false);
            }
        });
    }

    // Load Assessment History
    function loadAssessmentHistory() {
        $.ajax({
            url: 'ajax/mental_health/get_history.php',
            method: 'GET',
            dataType: 'json',
            success: function (response) {
                if (response.success && response.data.length > 0) {
                    let html = '';
                    response.data.forEach(item => {
                        const severityClass = 'mhc-severity-' + item.severity_level.toLowerCase().replace(' ', '-');
                        html += `
                            <div class="mhc-history-item">
                                <div class="mhc-history-item-header">
                                    <span class="mhc-history-item-title">${item.assessment_type}</span>
                                    <span class="mhc-history-item-date">${item.date}</span>
                                </div>
                                <div class="mhc-history-item-details">
                                    <span>Score: <strong>${item.total_score}</strong></span>
                                    <span class="${severityClass}">${item.severity_level}</span>
                                    ${item.sent_to_counselor ? '<span class="badge bg-info">Sent to Counselor</span>' : ''}
                                </div>
                            </div>
                        `;
                    });
                    $('#historyContent').html(html);
                } else {
                    $('#historyContent').html(`
                        <div class="text-center py-4 text-muted">
                            <i class="fas fa-inbox fa-3x mb-3"></i>
                            <p>No assessment history found</p>
                        </div>
                    `);
                }
            },
            error: function () {
                $('#historyContent').html(`
                    <div class="alert alert-danger">
                        Failed to load history. Please try again.
                    </div>
                `);
            }
        });
    }
});